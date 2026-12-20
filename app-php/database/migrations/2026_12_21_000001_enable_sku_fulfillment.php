<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_bin';
        if (! Schema::hasTable('skus')) {
            Schema::create('skus', function (Blueprint $t) use ($binary) {
                $t->id();
                $t->foreignId('product_id')->constrained()->restrictOnDelete();
                $t->string('code', 32)->collation($binary)->unique();
                $t->string('label')->nullable();
                $t->string('unit')->nullable();
                $t->json('attributes_json')->nullable();
                $t->decimal('unit_price', 12, 2);
                $t->string('photo_path', 512)->nullable();
                $t->unsignedInteger('stock')->nullable();
                $t->boolean('is_active')->default(true);
                $t->boolean('is_primary')->default(false);
                $t->timestamps();
            });
        }
        // Never infer on-hand inventory from legacy sales, visibility or unverified stock_quantity.
        DB::table('skus')->insertUsing(
            ['id', 'product_id', 'code', 'unit_price', 'is_primary', 'is_active', 'created_at', 'updated_at'],
            DB::table('products as p')->whereNotExists(fn ($q) => $q->selectRaw('1')->from('skus as s')->whereColumn('s.product_id', 'p.id'))
                ->selectRaw('p.id,p.id,p.stock_code,p.unit_price,1,1,p.created_at,p.updated_at')
        );
        if (! Schema::hasColumn('cart_items', 'sku_id')) {
            Schema::table('cart_items', function (Blueprint $t) {
                $t->foreignId('sku_id')->nullable()->constrained()->restrictOnDelete();
                $t->decimal('quoted_price', 12, 2)->nullable();
            });
        }
        DB::table('cart_items')->whereNull('sku_id')->update(['sku_id' => DB::raw('product_id')]);
        if (! Schema::hasIndex('cart_items', ['user_id', 'sku_id'])) {
            Schema::table('cart_items', fn (Blueprint $t) => $t->unique(['user_id', 'sku_id']));
        }
        if (Schema::hasIndex('cart_items', ['user_id', 'product_id'])) {
            Schema::table('cart_items', fn (Blueprint $t) => $t->dropUnique(['user_id', 'product_id']));
        }
        if (! Schema::hasTable('shipping_methods')) {
            Schema::create('shipping_methods', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('province');
                $t->string('ward')->nullable();
                $t->decimal('fee', 12, 2);
                $t->boolean('is_active')->default(false);
                $t->timestamps();
            });
        }
        $existing = Schema::getColumnListing('orders');
        Schema::table('orders', function (Blueprint $t) use ($existing) {
            foreach (['status', 'shipping_status', 'payment_status', 'payment_method', 'recipient_name', 'phone', 'province', 'ward', 'shipping_method', 'tracking_code'] as $column) {
                if (! in_array($column, $existing, true)) {
                    $t->string($column)->nullable();
                }
            }
            foreach (['address', 'note'] as $column) {
                if (! in_array($column, $existing, true)) {
                    $t->text($column)->nullable();
                }
            }
            if (! in_array('shipping_fee', $existing, true)) {
                $t->decimal('shipping_fee', 12, 2)->nullable();
            }
            if (! in_array('checkout_key', $existing, true)) {
                $t->string('checkout_key', 64)->nullable();
            }
        });
        if (! Schema::hasIndex('orders', ['checkout_key'])) {
            Schema::table('orders', fn (Blueprint $t) => $t->unique('checkout_key'));
        }
        if (! Schema::hasColumn('order_items', 'sku_id')) {
            Schema::table('order_items', function (Blueprint $t) {
                $t->foreignId('sku_id')->nullable()->constrained()->restrictOnDelete();
                $t->string('variant_label')->nullable();
                $t->string('unit')->nullable();
                $t->json('attributes_json')->nullable();
            });
        }
        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $t) {
                $t->id();
                $t->foreignId('sku_id')->constrained()->restrictOnDelete();
                $t->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
                $t->foreignId('user_id')->constrained()->restrictOnDelete();
                $t->bigInteger('delta');
                $t->unsignedInteger('stock_before')->nullable();
                $t->unsignedInteger('stock_after');
                $t->text('reason');
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('order_events')) {
            Schema::create('order_events', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained()->restrictOnDelete();
                $t->foreignId('user_id')->constrained()->restrictOnDelete();
                $t->string('status');
                $t->string('shipping_status');
                $t->string('payment_status');
                $t->text('note')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        throw new LogicException('Không tự động xóa kho và đơn hàng. Xem docs/GIAI_DOAN_4.md để phục hồi từ bản sao.');
    }
};
