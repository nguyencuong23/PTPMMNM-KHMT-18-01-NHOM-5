<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductFormTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_product_import_is_atomic_and_preserves_unspecified_fields(): void
    {
        $this->actingAs(User::factory()->create(['is_owner' => true]));
        $product = Product::factory()->hidden()->create(['stock_code' => 'OLD']);
        $product->skus()->update(['stock' => 7]);
        $import = fn ($csv) => $this->post('/admin/products/import', [
            'file' => UploadedFile::fake()->createWithContent('items.csv', $csv),
        ]);
        $header = "stock_code,name,unit_price\n";
        foreach (['0', '1.234', '10000000000'] as $price) {
            $import($header."NEW,Test,10\nOLD,Updated,$price")->assertSessionHas('error');
            $this->assertDatabaseCount('products', 1);
        }
        $import($header.'OLD,Updated,12.50')->assertSessionHas('status');
        $this->assertFalse($product->refresh()->is_active);
        $this->assertSame(7, $product->skus()->first()->stock);
        $this->assertSame('12.50', $product->unit_price);
        $import("stock_code,name,unit_price,is_active,stock_quantity\nOLD,New,10,,0")->assertSessionHas('status');
        $this->assertSame(0, $product->skus()->first()->stock);
        $this->assertFalse($product->is_active);
    }

    public function test_guests_and_customers_cannot_access_product_management(): void
    {
        $product = Product::create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải đánh răng',
            'unit_price' => '20000',
        ]);

        $this->get('/admin/products')->assertRedirect(route('login'));
        $this->get('/admin/products/create')->assertRedirect(route('login'));
        $this->post('/admin/products', [
            'stock_code' => 'KDR-01',
            'name' => 'Kem đánh răng',
            'unit_price' => '30000',
        ])->assertRedirect(route('login'));
        $this->get("/admin/products/{$product->id}/edit")->assertRedirect(route('login'));
        $this->put("/admin/products/{$product->id}", [
            'name' => 'Tên khác',
            'unit_price' => '99000',
        ])->assertRedirect(route('login'));
        $this->patch("/admin/products/{$product->id}", [
            'name' => 'Tên khác',
            'unit_price' => '99000',
        ])->assertRedirect(route('login'));

        $customer = User::factory()->create(['is_owner' => false]);

        $this->actingAs($customer)->get('/admin/products')->assertForbidden();
        $this->actingAs($customer)->get('/admin/products/create')->assertForbidden();
        $this->actingAs($customer)->post('/admin/products', [
            'stock_code' => 'KDR-01',
            'name' => 'Kem đánh răng',
            'unit_price' => '30000',
        ])->assertForbidden();
        $this->actingAs($customer)->get("/admin/products/{$product->id}/edit")->assertForbidden();
        $this->actingAs($customer)->put("/admin/products/{$product->id}", [
            'name' => 'Tên khác',
            'unit_price' => '99000',
        ])->assertForbidden();
        $this->actingAs($customer)->patch("/admin/products/{$product->id}", [
            'name' => 'Tên khác',
            'unit_price' => '99000',
        ])->assertForbidden();

        $this->assertDatabaseCount('products', 1);
        $this->assertSame('Bàn chải đánh răng', $product->fresh()->name);
        $this->assertSame('20000.00', $product->fresh()->unit_price);
    }

    public function test_create_and_edit_use_shared_form_view_with_readonly_stock_code_on_edit(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::create([
            'stock_code' => 'BC-MEM-01',
            'name' => 'Bàn chải lông mềm',
            'unit_price' => '25000.50',
        ]);

        $createPage = $this->actingAs($owner)->get(route('admin.products.create'));
        $createPage->assertOk()
            ->assertViewIs('admin.products.form')
            ->assertSee('Thêm sản phẩm')
            ->assertSee('novalidate')
            ->assertSee('name="stock_code"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="unit_price"', false)
            ->assertDontSee('name="_method"', false)
            ->assertDontSee('autofocus')
            ->assertDontSee('aria-invalid');

        $editPage = $this->actingAs($owner)->get(route('admin.products.edit', $product));
        $editPage->assertOk()
            ->assertViewIs('admin.products.form')
            ->assertSee('Sửa sản phẩm')
            ->assertSee('novalidate')
            ->assertSee('BC-MEM-01')
            ->assertDontSee('name="stock_code"', false)
            ->assertSee('value="Bàn chải lông mềm"', false)
            ->assertSee('value="25000.50"', false)
            ->assertSee('value="PUT"', false);

        $this->actingAs($owner)->get('/admin/products/999999/edit')->assertNotFound();
        $this->actingAs($owner)->put('/admin/products/999999', [
            'name' => 'Không tồn tại',
            'unit_price' => '10000',
        ])->assertNotFound();
    }

    public function test_owner_can_create_product_defaulting_to_active_and_see_result_on_list(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $response = $this->actingAs($owner)->post(route('admin.products.store'), [
            'stock_code' => 'KDR-01',
            'name' => 'Kem đánh răng bạc hà',
            'unit_price' => '32000',
            'is_active' => false,
        ]);

        $response->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã thêm sản phẩm thành công.');

        $product = Product::where('stock_code', 'KDR-01')->firstOrFail();
        $this->assertSame('Kem đánh răng bạc hà', $product->name);
        $this->assertSame('32000.00', $product->unit_price);
        $this->assertTrue($product->is_active);

        $this->actingAs($owner)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('<p role="status">Đã thêm sản phẩm thành công.</p>', false)
            ->assertSee('KDR-01')
            ->assertSee('Kem đánh răng bạc hà')
            ->assertSee('32.000 VNĐ')
            ->assertSee('Đang bán');
    }

    public function test_owner_can_update_name_and_price_while_stock_code_and_status_remain_unchanged(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải cũ',
            'unit_price' => '18000',
            'is_active' => false,
        ]);

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'stock_code' => 'CHANGED-CODE',
            'name' => 'Bàn chải tre mới',
            'unit_price' => '24500.50',
            'is_active' => true,
        ])->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('status', 'Đã cập nhật sản phẩm thành công.');

        $product->refresh();
        $this->assertSame('BC-01', $product->stock_code);
        $this->assertSame('Bàn chải tre mới', $product->name);
        $this->assertSame('24500.50', $product->unit_price);
        $this->assertFalse($product->is_active);

        $this->actingAs($owner)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('<p role="status">Đã cập nhật sản phẩm thành công.</p>', false)
            ->assertSee('BC-01')
            ->assertSee('Bàn chải tre mới')
            ->assertSee('24.500,50 VNĐ')
            ->assertDontSee('CHANGED-CODE');

        $this->actingAs($owner)->patch(route('admin.products.update', $product), [
            'stock_code' => '@@@INVALID@@@',
            'name' => 'Bàn chải tre cao cấp',
            'unit_price' => '29000',
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('BC-01', $product->stock_code);
        $this->assertSame('Bàn chải tre cao cấp', $product->name);
        $this->assertSame('29000.00', $product->unit_price);
    }

    public function test_create_validation_displays_error_toast_inline_messages_and_preserves_input(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        Product::create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải',
            'unit_price' => '20000',
        ]);
        $createUrl = route('admin.products.create');

        $this->actingAs($owner)->from($createUrl)->post(route('admin.products.store'), [])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors([
                'stock_code' => 'Nhập mã hàng.',
                'name' => 'Nhập tên sản phẩm, tối đa 255 ký tự.',
                'unit_price' => 'Nhập đơn giá sản phẩm.',
            ]);

        $emptyPage = $this->actingAs($owner)->get($createUrl)->assertOk()
            ->assertSee('<p role="alert">Vui lòng kiểm tra các trường được báo lỗi.</p>', false)
            ->assertSee('<small class="error" id="stock_code-error" role="alert">Nhập mã hàng.</small>', false)
            ->assertSee('<small class="error" id="name-error" role="alert">Nhập tên sản phẩm, tối đa 255 ký tự.</small>', false)
            ->assertSee('<small class="error" id="unit_price-error" role="alert">Nhập đơn giá sản phẩm.</small>', false);

        foreach (['stock_code', 'name', 'unit_price'] as $field) {
            $this->assertMatchesRegularExpression(
                '/id="'.$field.'"[^>]*aria-invalid="true"[^>]*aria-describedby="[^"]*'.$field.'-error"/',
                $emptyPage->getContent(),
            );
        }
        $this->assertMatchesRegularExpression('/<input id="stock_code"[^>]*\bautofocus\b/', $emptyPage->getContent());
        $this->assertSame(1, substr_count($emptyPage->getContent(), 'autofocus'));

        $this->actingAs($owner)->from($createUrl)->post(route('admin.products.store'), [
            'stock_code' => 'BC-01',
            'name' => 'Sản phẩm trùng mã',
            'unit_price' => '-50',
        ])->assertRedirect($createUrl)
            ->assertSessionHasErrors([
                'stock_code' => 'Mã hàng đã được sử dụng.',
                'unit_price' => 'Đơn giá phải lớn hơn 0.',
            ]);

        $this->actingAs($owner)->get($createUrl)->assertOk()
            ->assertSee('value="BC-01"', false)
            ->assertSee('value="Sản phẩm trùng mã"', false)
            ->assertSee('value="-50"', false)
            ->assertSee('Mã hàng đã được sử dụng.')
            ->assertSee('Đơn giá phải lớn hơn 0.');

        $this->actingAs($owner)->from($createUrl)->post(route('admin.products.store'), [
            'stock_code' => 'MA CO DAU!',
            'name' => 'Sản phẩm lỗi mã',
            'unit_price' => '20,5',
        ])->assertSessionHasErrors([
            'stock_code' => 'Mã hàng tối đa 32 ký tự, chỉ dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.',
            'unit_price' => 'Đơn giá phải là số.',
        ]);

        $this->actingAs($owner)->from($createUrl)->post(route('admin.products.store'), [
            'stock_code' => 'SP-MOI',
            'name' => 'Sản phẩm lẻ quá 2 số',
            'unit_price' => '15000.125',
        ])->assertSessionHasErrors([
            'unit_price' => 'Đơn giá có tối đa 2 chữ số thập phân, dùng dấu chấm để ngăn phần thập phân.',
        ]);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_edit_validation_keeps_cleared_input_blank_and_handles_array_inputs_and_xss_safely(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::create([
            'stock_code' => 'BC-02',
            'name' => 'Bàn chải gốc',
            'unit_price' => '20000',
        ]);
        $editUrl = route('admin.products.edit', $product);

        $this->actingAs($owner)->from($editUrl)->put(route('admin.products.update', $product), [
            'name' => '',
            'unit_price' => '0',
        ])->assertRedirect($editUrl)
            ->assertSessionHasErrors([
                'name' => 'Nhập tên sản phẩm, tối đa 255 ký tự.',
                'unit_price' => 'Đơn giá phải lớn hơn 0.',
            ]);

        $invalidEditPage = $this->actingAs($owner)->get($editUrl)->assertOk()
            ->assertSee('<p role="alert">Vui lòng kiểm tra các trường được báo lỗi.</p>', false)
            ->assertSee('BC-02')
            ->assertDontSee('value="Bàn chải gốc"', false)
            ->assertSee('value="0"', false)
            ->assertSee('Nhập tên sản phẩm, tối đa 255 ký tự.')
            ->assertSee('Đơn giá phải lớn hơn 0.');

        $this->assertMatchesRegularExpression('/<input id="name"[^>]*\bautofocus\b/', $invalidEditPage->getContent());

        $createUrl = route('admin.products.create');
        $this->actingAs($owner)->from($createUrl)->post(route('admin.products.store'), [
            'stock_code' => ['bad'],
            'name' => ['bad'],
            'unit_price' => ['bad'],
        ])->assertRedirect($createUrl)->assertSessionHasErrors(['stock_code', 'name', 'unit_price']);
        $this->actingAs($owner)->get($createUrl)->assertOk();

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'name' => 'Kem <script>alert(1)</script>',
            'unit_price' => '22000',
        ])->assertRedirect(route('admin.products.index'));

        $this->actingAs($owner)->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee(e('Kem <script>alert(1)</script>'), false);

        $this->actingAs($owner)->get($editUrl)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('value="'.e('Kem <script>alert(1)</script>').'"', false);
    }

    public function test_invalid_edit_input_stays_with_the_product_and_form_that_submitted_it(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $first = Product::factory()->create(['stock_code' => 'BC-01']);
        $second = Product::factory()->create([
            'stock_code' => 'XP-01',
            'name' => 'Xà phòng',
            'unit_price' => '12000',
        ]);
        $firstEdit = route('admin.products.edit', ['product' => $first, 'q' => 'BC']);
        $secondEdit = route('admin.products.edit', ['product' => $second, 'q' => 'XP']);

        $this->actingAs($owner)->from($firstEdit)->put(route('admin.products.update', $first), [
            'name' => 'Bàn chải chưa lưu',
            'unit_price' => '0',
            'return_q' => 'BC',
        ])->assertRedirect($firstEdit)->assertSessionHasErrors('unit_price');

        $this->get($secondEdit)
            ->assertOk()
            ->assertSee('value="Xà phòng"', false)
            ->assertSee('value="12000.00"', false)
            ->assertSee('name="return_q" value="XP"', false)
            ->assertDontSee('Bàn chải chưa lưu')
            ->assertDontSee('Đơn giá phải lớn hơn 0.')
            ->assertDontSee('Vui lòng kiểm tra các trường được báo lỗi.');

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('Bàn chải chưa lưu')
            ->assertDontSee('Đơn giá phải lớn hơn 0.');

        $this->get($firstEdit)
            ->assertOk()
            ->assertSee('value="Bàn chải chưa lưu"', false)
            ->assertSee('name="return_q" value="BC"', false)
            ->assertSee('Đơn giá phải lớn hơn 0.')
            ->assertSee('Vui lòng kiểm tra các trường được báo lỗi.');
    }

    public function test_edit_form_preserves_valid_return_params_across_validation_failure_and_ignores_invalid_values(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $product = Product::create([
            'stock_code' => 'BC-09',
            'name' => 'Bàn chải mềm',
            'unit_price' => '21000',
        ]);

        $editUrl = route('admin.products.edit', [
            'product' => $product,
            'status' => 'active',
            'q' => '  Bàn chải  ',
            'page' => 2,
        ]);

        $this->actingAs($owner)->get($editUrl)
            ->assertOk()
            ->assertSee('name="return_status" value="active"', false)
            ->assertSee('name="return_q" value="Bàn chải"', false)
            ->assertSee('name="return_page" value="2"', false);

        $this->actingAs($owner)->from($editUrl)->put(route('admin.products.update', $product), [
            'name' => '',
            'unit_price' => '0',
            'return_status' => 'invalid',
            'return_q' => '   ',
            'return_page' => '2.5',
        ])->assertRedirect($editUrl)
            ->assertSessionHasErrors(['name', 'unit_price']);

        $this->actingAs($owner)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertDontSee('name="return_status"', false)
            ->assertDontSee('name="return_q"', false)
            ->assertDontSee('name="return_page"', false);

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'name' => 'Bàn chải mềm mới',
            'unit_price' => '23000',
            'return_status' => 'active',
            'return_q' => 'Bàn chải',
            'return_page' => '2',
        ])->assertRedirect(route('admin.products.index', [
            'status' => 'active',
            'q' => 'Bàn chải',
            'page' => 2,
        ]));
    }

    public function test_create_rejects_duplicate_stock_code_case_insensitively(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        Product::create([
            'stock_code' => 'BC-01',
            'name' => 'Bàn chải đánh răng lông mềm',
            'unit_price' => '20000',
        ]);
        $createUrl = route('admin.products.create');

        foreach (['bc-01', 'Bc-01'] as $duplicateCode) {
            $this->actingAs($owner)->from($createUrl)->post(route('admin.products.store'), [
                'stock_code' => $duplicateCode,
                'name' => 'Bàn chải chữ thường',
                'unit_price' => '15000',
            ])->assertRedirect($createUrl)
                ->assertSessionHasErrors([
                    'stock_code' => 'Mã hàng đã được sử dụng.',
                ]);
        }

        $this->assertDatabaseCount('products', 1);
    }

    public function test_create_normalizes_stock_code_to_uppercase(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $this->actingAs($owner)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('autocapitalize="characters"', false);

        $this->actingAs($owner)
            ->post(route('admin.products.store'), [
                'stock_code' => 'bc-99',
                'name' => 'Bàn chải chuẩn hoa',
                'unit_price' => '18000',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'stock_code' => 'BC-99',
            'name' => 'Bàn chải chuẩn hoa',
        ]);
    }

    public function test_category_and_image_url_are_saved_validated_and_used_by_product_helpers(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);
        $kitchen = Category::create(['code' => 'NB', 'name' => 'Nhà bếp', 'slug' => 'nha-bep']);
        $decor = Category::create(['code' => 'DTT', 'name' => 'Đồ trang trí', 'slug' => 'do-trang-tri']);

        $this->actingAs($owner)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('data-category-search', false)
            ->assertSee('NB — Nhà bếp')
            ->assertSee('DTT — Đồ trang trí');

        $this->actingAs($owner)->post(route('admin.products.store'), [
            'stock_code' => 'SP-IMG',
            'name' => 'Cốc sứ',
            'category_id' => $kitchen->id,
            'image_url' => 'javascript:alert(1)',
            'unit_price' => '45000',
        ])->assertSessionHasErrors('image_url');

        $this->actingAs($owner)->post(route('admin.products.store'), [
            'stock_code' => 'SP-IMG',
            'name' => 'Cốc sứ',
            'category_id' => $kitchen->id,
            'image_url' => 'https://example.com/cup.jpg',
            'unit_price' => '45000',
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('stock_code', 'SP-IMG')->firstOrFail();
        $this->assertSame('Nhà bếp', $product->categoryLabel());
        $this->assertSame('https://example.com/cup.jpg', $product->photoPath());

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'name' => 'Cốc sứ trắng',
            'category_id' => $decor->id,
            'image_url' => 'images/products/mug.jpg',
            'unit_price' => '49000',
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('Đồ trang trí', $product->categoryLabel());
        $this->assertSame('images/products/mug.jpg', $product->photoPath());
    }

    public function test_image_upload_validates_type_requires_cloudinary_config_and_saves_url_on_create_and_update(): void
    {
        $owner = User::factory()->create(['is_owner' => true]);

        $this->actingAs($owner)->post(route('admin.products.store'), [
            'stock_code' => 'SP-CLD',
            'name' => 'Bình giữ nhiệt',
            'unit_price' => '150000',
            'image' => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('image');

        config([
            'services.cloudinary.cloud_name' => '',
            'services.cloudinary.api_key' => '',
            'services.cloudinary.api_secret' => '',
        ]);

        // Minimal valid 1x1 PNG so tests don't require the GD extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        $this->actingAs($owner)->post(route('admin.products.store'), [
            'stock_code' => 'SP-CLD',
            'name' => 'Bình giữ nhiệt',
            'unit_price' => '150000',
            'image' => UploadedFile::fake()->createWithContent('cup.png', $png),
        ])->assertSessionHasErrors(['image' => 'Chưa cấu hình Cloudinary trong tệp .env.']);

        $this->assertDatabaseMissing('products', ['stock_code' => 'SP-CLD']);

        config([
            'services.cloudinary.cloud_name' => 'demo-cloud',
            'services.cloudinary.api_key' => 'demo-key',
            'services.cloudinary.api_secret' => 'demo-secret',
            'services.cloudinary.folder' => 'CCTV_Shopping',
        ]);

        Http::fakeSequence('https://api.cloudinary.com/v1_1/demo-cloud/image/upload')
            ->push(['secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1/products/first.webp'])
            ->push(['secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v2/products/second.webp']);

        $this->actingAs($owner)->post(route('admin.products.store'), [
            'stock_code' => 'SP-CLD',
            'name' => 'Bình giữ nhiệt',
            'unit_price' => '150000',
            'image' => UploadedFile::fake()->createWithContent('first.png', $png),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('stock_code', 'SP-CLD')->firstOrFail();
        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/v1/products/first.webp', $product->image_url);

        $this->actingAs($owner)->put(route('admin.products.update', $product), [
            'name' => 'Bình giữ nhiệt mới',
            'unit_price' => '160000',
            'image' => UploadedFile::fake()->createWithContent('second.png', $png),
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame('https://res.cloudinary.com/demo-cloud/image/upload/v2/products/second.webp', $product->image_url);

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.cloudinary.com/v1_1/demo-cloud/image/upload') {
                return false;
            }
            $fields = collect($request->data())->pluck('contents', 'name')->all();

            return ($fields['api_key'] ?? '') === 'demo-key'
                && ($fields['folder'] ?? '') === 'CCTV_Shopping/product_images'
                && is_numeric($fields['timestamp'] ?? null)
                && strlen((string) ($fields['signature'] ?? '')) === 40;
        });
    }
}
