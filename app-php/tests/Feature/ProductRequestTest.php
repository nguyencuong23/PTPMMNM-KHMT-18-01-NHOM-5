<?php

namespace Tests\Feature;

use App\Http\Requests\ProductRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ProductRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_creation_requires_a_unique_stock_code(): void
    {
        $request = ProductRequest::create('/admin/products', 'POST');
        $details = ['name' => 'Bàn chải', 'unit_price' => '20000'];
        $product = $details + ['stock_code' => 'DEMO-BC'];

        $missing = Validator::make($details, $request->rules(), $request->messages());
        $this->assertSame('Nhập mã hàng.', $missing->errors()->first('stock_code'));
        $this->assertTrue(Validator::make($product, $request->rules())->passes());

        DB::table('products')->insert($product);

        $duplicate = Validator::make($product, $request->rules(), $request->messages());
        $this->assertSame('Mã hàng đã được sử dụng.', $duplicate->errors()->first('stock_code'));
    }

    public function test_update_validates_details_and_ignores_stock_code(): void
    {
        foreach (['PUT', 'PATCH'] as $method) {
            $request = ProductRequest::create('/admin/products/1', $method);
            $details = ['name' => 'Bàn chải mềm', 'unit_price' => '25000.50'];
            $submitted = $details + ['stock_code' => 'CHANGED', 'is_active' => false];

            $valid = Validator::make($submitted, $request->rules(), $request->messages());
            $this->assertSame($details, $valid->validated());

            $invalid = Validator::make(['unit_price' => 'abc'] + $submitted, $request->rules(), $request->messages());
            $this->assertSame('Đơn giá phải là số.', $invalid->errors()->first('unit_price'));
        }
    }

    public function test_unit_price_rejects_scientific_notation_and_non_standard_numeric_formats(): void
    {
        $request = ProductRequest::create('/admin/products', 'POST');
        $base = ['stock_code' => 'BC-01', 'name' => 'Bàn chải'];

        foreach (['1e5', '+20000', '20000.', '.5', '20,5'] as $invalidNumber) {
            $validator = Validator::make($base + ['unit_price' => $invalidNumber], $request->rules(), $request->messages());
            $this->assertSame('Đơn giá phải là số.', $validator->errors()->first('unit_price'), "Failed for: {$invalidNumber}");
        }

        foreach (['0', '-50'] as $nonPositive) {
            $validator = Validator::make($base + ['unit_price' => $nonPositive], $request->rules(), $request->messages());
            $this->assertSame('Đơn giá phải lớn hơn 0.', $validator->errors()->first('unit_price'), "Failed for: {$nonPositive}");
        }

        $tooManyDecimals = Validator::make($base + ['unit_price' => '15000.125'], $request->rules(), $request->messages());
        $this->assertSame(
            'Đơn giá có tối đa 2 chữ số thập phân, dùng dấu chấm để ngăn phần thập phân.',
            $tooManyDecimals->errors()->first('unit_price')
        );
    }
}
