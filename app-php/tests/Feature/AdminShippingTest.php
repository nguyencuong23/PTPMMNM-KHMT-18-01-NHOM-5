<?php

namespace Tests\Feature;

use App\DeliveryAreas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_shipping_filters_by_name_area_fee_and_status(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $provinces = array_keys(DeliveryAreas::all());
        $provinceA = $provinces[0];
        $provinceB = $provinces[1] ?? $provinces[0];

        DB::table('shipping_methods')->insert([
            [
                'name' => 'Giao nhanh nội thành',
                'province' => $provinceA,
                'ward' => 'Phường Ba Đình',
                'fee' => 15000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Giao tiết kiệm',
                'province' => $provinceA,
                'ward' => 'Phường Tây Hồ',
                'fee' => 30000,
                'is_active' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Giao liên tỉnh',
                'province' => $provinceB,
                'ward' => null,
                'fee' => 50000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($owner);

        $this->get(route('admin.shipping.index'))
            ->assertOk()
            ->assertSee('data-standalone-range', false)
            ->assertSee('data-range-max="50000"', false)
            ->assertSee('Giao nhanh nội thành')
            ->assertSee('Giao tiết kiệm')
            ->assertSee('Giao liên tỉnh');

        $this->get(route('admin.shipping.index', ['name' => 'tiết kiệm']))
            ->assertOk()
            ->assertSee('Giao tiết kiệm')
            ->assertDontSee('Giao nhanh nội thành')
            ->assertDontSee('Giao liên tỉnh');

        $this->get(route('admin.shipping.index', ['province' => $provinceB]))
            ->assertOk()
            ->assertSee('Giao liên tỉnh')
            ->assertDontSee('Giao nhanh nội thành')
            ->assertDontSee('Giao tiết kiệm');

        $this->get(route('admin.shipping.index', ['ward' => 'Tây Hồ']))
            ->assertOk()
            ->assertSee('Giao tiết kiệm')
            ->assertDontSee('Giao nhanh nội thành')
            ->assertDontSee('Giao liên tỉnh');

        $this->get(route('admin.shipping.index', ['fee_min' => 20000, 'fee_max' => 40000]))
            ->assertOk()
            ->assertSee('Giao tiết kiệm')
            ->assertDontSee('Giao nhanh nội thành')
            ->assertDontSee('Giao liên tỉnh');

        $this->get(route('admin.shipping.index', ['is_active' => '0']))
            ->assertOk()
            ->assertSee('Giao tiết kiệm')
            ->assertDontSee('Giao nhanh nội thành')
            ->assertDontSee('Giao liên tỉnh');

        $this->get(route('admin.shipping.index', ['is_active' => '1']))
            ->assertOk()
            ->assertSee('Giao nhanh nội thành')
            ->assertSee('Giao liên tỉnh')
            ->assertDontSee('Giao tiết kiệm');

        $this->get(route('admin.shipping.index', ['fee_min' => 40000, 'fee_max' => 10000]))
            ->assertOk()
            ->assertSee('Giao nhanh nội thành')
            ->assertSee('Giao tiết kiệm')
            ->assertDontSee('Giao liên tỉnh');
    }
}
