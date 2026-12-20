<?php

// Run against a separately migrated local MySQL/MariaDB integration-test database.
// PHASE4_TEST_DATABASE=test_db php tests/checkout-race.php
use App\Cart;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function check(bool $condition, string $detail): void
{
    if (! $condition) {
        throw new RuntimeException($detail);
    }
}

$database = getenv('PHASE4_TEST_DATABASE');
check(is_string($database) && preg_match('/^[a-zA-Z0-9_]*test[a-zA-Z0-9_]*$/i', $database), 'Supply a separate PHASE4_TEST_DATABASE containing "test".');
check(in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost', '::1'], true), 'Use a loopback DB_HOST.');
config([
    'database.default' => 'mysql', 'database.connections.mysql.url' => null,
    'database.connections.mysql.unix_socket' => '', 'database.connections.mysql.database' => $database,
]);
DB::purge('mysql');
check(DB::selectOne('SELECT DATABASE() AS name')->name === $database, 'Unexpected database.');

function awaitBarrier(string $path): void
{
    $deadline = microtime(true) + 25;
    while (! is_file($path)) {
        check(microtime(true) < $deadline, 'Barrier timeout.');
        usleep(10000);
        clearstatcache(true, $path);
    }
}

if (($argv[1] ?? '') === 'worker') {
    [, , $dir, $number, $userId, $methodId, $key] = $argv;
    $user = User::findOrFail($userId);
    $priced = Cart::price($user);
    check($priced['available'], 'Fixture cart unavailable before barrier.');
    $fields = [
        'checkout_key' => $key, 'version' => $priced['version'], 'recipient_name' => 'Kiểm thử',
        'phone' => '0900000000', 'province' => 'Test', 'ward' => 'Test', 'address' => 'Test',
        'shipping_method_id' => $methodId, 'payment_method' => 'cod', 'quoted_fee' => '0.00',
    ];
    touch($dir.'/ready'.$number);
    awaitBarrier($dir.'/go');
    try {
        echo json_encode(['code' => app(CheckoutService::class)->place($user, $fields)], JSON_THROW_ON_ERROR);
    } catch (ValidationException $e) {
        check(isset($e->errors()['version']), 'Unexpected validation failure.');
        echo json_encode(['conflict' => true], JSON_THROW_ON_ERROR);
    }
    exit;
}

function exercise(bool $replay): void
{
    $dir = sys_get_temp_dir().'/checkout-race-'.Str::uuid();
    check(mkdir($dir, 0700), 'Cannot create synchronization directory.');
    $users = $processes = [];
    $product = $method = null;
    try {
        $product = Product::factory()->create();
        $sku = DB::table('skus')->insertGetId([
            'product_id' => $product->id, 'code' => 'RACE-'.Str::random(12),
            'stock' => 1, 'unit_price' => '100.00', 'is_active' => true,
        ]);
        $method = DB::table('shipping_methods')->insertGetId([
            'name' => 'Race test', 'province' => 'Test', 'ward' => null, 'fee' => 0, 'is_active' => true,
        ]);
        foreach (range(1, $replay ? 1 : 2) as $i) {
            $user = User::factory()->create();
            $users[] = $user->id;
            DB::table('cart_items')->insert(['user_id' => $user->id, 'sku_id' => $sku, 'product_id' => $product->id, 'quoted_price' => '100.00', 'quantity' => 1]);
        }
        $key = (string) Str::uuid();
        foreach ([0, 1] as $index) {
            $process = new Process([
                PHP_BINARY, __FILE__, 'worker', $dir, (string) $index, (string) ($users[$index] ?? $users[0]),
                (string) $method, $replay ? $key : (string) Str::uuid(),
            ]);
            $process->setTimeout(40);
            $process->start();
            $processes[] = $process;
        }
        awaitBarrier($dir.'/ready0');
        awaitBarrier($dir.'/ready1');
        touch($dir.'/go');
        $results = [];
        foreach ($processes as $process) {
            $process->wait();
            check($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
            $results[] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        }
        $codes = array_column($results, 'code');
        check(count($codes) === ($replay ? 2 : 1) && count(array_unique($codes)) === 1, 'Unexpected race result.');
        $order = DB::table('orders')->whereIn('user_id', $users)->sole();
        check($order->order_code === $codes[0], 'Workers did not return the persisted receipt.');
        check(DB::table('order_items')->where('order_id', $order->id)->count() === 1, 'Unexpected order lines.');
        check(DB::table('stock_movements')->where('sku_id', $sku)->count() === 1, 'Unexpected stock movement count.');
        check((int) DB::table('skus')->where('id', $sku)->value('stock') === 0, 'Incorrect final stock.');
        check(DB::table('cart_items')->whereIn('user_id', $users)->count() === ($replay ? 0 : 1), 'Unexpected remaining cart.');
        echo ($replay ? 'same checkout key' : 'competing last item').": passed\n";
    } finally {
        foreach ($processes as $process) {
            if ($process->isRunning()) {
                $process->stop();
            }
        }
        DB::transaction(function () use ($users, $product, $method) {
            $ids = DB::table('orders')->whereIn('user_id', $users)->pluck('id');
            foreach (['order_events', 'stock_movements', 'order_items'] as $table) {
                DB::table($table)->whereIn('order_id', $ids)->delete();
            }
            DB::table('orders')->whereIn('id', $ids)->delete();
            DB::table('cart_items')->whereIn('user_id', $users)->delete();
            if ($product) {
                DB::table('skus')->where('product_id', $product->id)->delete();
                DB::table('products')->where('id', $product->id)->delete();
            }
            if ($method) {
                DB::table('shipping_methods')->where('id', $method)->delete();
            }
            DB::table('users')->whereIn('id', $users)->delete();
        });
        foreach (['go', 'ready0', 'ready1'] as $file) {
            if (is_file($dir.'/'.$file)) {
                unlink($dir.'/'.$file);
            }
        }
        rmdir($dir);
    }
}

exercise(false);
exercise(true);
