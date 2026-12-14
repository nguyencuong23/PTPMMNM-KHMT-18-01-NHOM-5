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
}
