<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'stock_code',
        'name',
        'unit_price',
        'is_active',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function formattedUnitPrice(): string
    {
        return InvoiceItem::formatMoney($this->unit_price).' VNĐ';

    }

    private static function catalog(): array
    {
        static $catalog;

        return $catalog ??= json_decode(file_get_contents(resource_path('catalog.vi.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function catalogTile(): int
    {
        return self::catalog()[$this->name][1] ?? 40;
    }

    public function statusLabel(): string
    {
        return $this->is_active ? 'Đang bán' : 'Đã ẩn';
    }

    public function displayName(): string
    {
        return self::catalog()[$this->name][0] ?? $this->name;
    }

    public function categoryKey(): string
    {
        $upper = mb_strtoupper((string) $this->name);

        $rules = [
            'personal' => ['KEM', 'BÀN CHẢI', 'KHĂN', 'TOWEL', 'SOAP'],
            'bag' => ['BAG', 'TOTE', 'POUCH', 'TÚI', 'GIỎ'],
            'mug' => ['MUG', 'CUP', 'TRAY', 'PLATE', 'BOWL', 'SPOON', 'CỐC'],
            'lamp' => ['LIGHT', 'LAMP', 'CANDLE', 'LANTERN', 'ĐÈN'],
            'box' => ['BOX', 'TIN', 'CASE', 'CRATE', 'JAR', 'HỘP'],
            'clock' => ['CLOCK', 'KEY RING', 'KEYRING', 'HOOK', 'ĐỒNG HỒ'],
            'gift' => ['CARD', 'RIBBON', 'WRAP', 'GIFT', 'THIỆP'],
        ];

        foreach ($rules as $key => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($upper, $kw)) {
                    return $key;
                }
            }
        }

        return 'home';
    }

    public function categoryLabel(): string
    {
        return match ($this->categoryKey()) {
            'personal' => 'Chăm sóc cá nhân',
            'bag' => 'Túi & giỏ đựng',
            'mug' => 'Cốc & đồ bàn ăn',
            'lamp' => 'Đèn & chiếu sáng',
            'box' => 'Hộp & khay đựng',
            'clock' => 'Đồng hồ & phụ kiện',
            'gift' => 'Thiệp & quà tặng',
            default => 'Gia dụng thiết yếu',
        };
    }

    public function photoPath(): string
    {
        $map = [
            'personal' => 'images/essentials.jpg',
            'bag' => 'images/products/bag.jpg',
            'mug' => 'images/products/mug.jpg',
            'lamp' => 'images/products/lamp.jpg',
            'box' => 'images/products/box.jpg',
            'clock' => 'images/products/clock.jpg',
            'gift' => 'images/products/gift.jpg',
            'home' => 'images/banners/hero-homecare.jpg',
        ];

        $candidate = $map[$this->categoryKey()] ?? 'images/banners/hero-homecare.jpg';

        return file_exists(public_path($candidate))
            ? $candidate
            : 'images/banners/hero-homecare.jpg';
    }

    /**
     * @return list<array{src: string, label: string}>
     */
    public function galleryPaths(): array
    {
        $primary = $this->photoPath();
        $secondary = $this->categoryKey() === 'personal'
            ? 'images/banners/promo-personal.jpg'
            : 'images/banners/hero-homecare.jpg';
        $tertiary = 'images/banners/promo-bundle.jpg';

        return [
            ['src' => asset($primary), 'label' => 'Ảnh sản phẩm chính'],
            ['src' => asset($secondary), 'label' => 'Góc trưng bày thực tế'],
            ['src' => asset($tertiary), 'label' => 'Đóng gói & bảo quản'],
        ];
    }

    /**
     * Deterministic, transparent inventory state for storefront display.
     *
     * @return array{qty: int, level: string, label: string, percent: int}
     */
    public function stockSummary(): array
    {
        if (! $this->is_active) {
            return [
                'qty' => 0,
                'level' => 'out',
                'label' => 'Hết hàng',
                'percent' => 0,
            ];
        }

        $seed = abs(crc32((string) $this->stock_code.'#'.$this->id));
        $bucket = $seed % 10;

        if ($bucket <= 1) {
            $qty = 3 + ($seed % 6); // 3..8 left (low stock)

            return [
                'qty' => $qty,
                'level' => 'low',
                'label' => "Sắp hết · còn {$qty}",
                'percent' => min(100, (int) round(($qty / 50) * 100)),
            ];
        }

        $qty = 18 + ($seed % 65); // 18..82 in stock

        return [
            'qty' => $qty,
            'level' => 'high',
            'label' => "Còn {$qty} sp",
            'percent' => min(100, (int) round(($qty / 85) * 100)),
        ];
    }

    /**
     * @return list<array{code: string, label: string, group: string, badge: string|null}>
     */
    public function variants(): array
    {
        return match ($this->categoryKey()) {
            'personal' => [
                ['code' => 'STD', 'label' => 'Bản tiêu chuẩn (1 cái)', 'group' => 'Quy cách', 'badge' => 'Phổ biến'],
                ['code' => 'DUO', 'label' => 'Combo 2 món tiết kiệm', 'group' => 'Quy cách', 'badge' => 'Tiết kiệm'],
                ['code' => 'FAM', 'label' => 'Bộ gia đình (4 món)', 'group' => 'Quy cách', 'badge' => null],
            ],
            'bag', 'mug', 'clock', 'lamp' => [
                ['code' => 'CRM', 'label' => 'Trắng kem tự nhiên', 'group' => 'Màu sắc', 'badge' => 'Bán chạy'],
                ['code' => 'SGE', 'label' => 'Xanh rêu nhạt', 'group' => 'Màu sắc', 'badge' => null],
                ['code' => 'OAK', 'label' => 'Nâu gỗ ấm', 'group' => 'Màu sắc', 'badge' => null],
            ],
            default => [
                ['code' => 'M', 'label' => 'Cỡ tiêu chuẩn (M)', 'group' => 'Phân loại', 'badge' => 'Phổ biến'],
                ['code' => 'L', 'label' => 'Cỡ lớn (L)', 'group' => 'Phân loại', 'badge' => null],
                ['code' => 'SET', 'label' => 'Set 2 sản phẩm', 'group' => 'Phân loại', 'badge' => 'Gợi ý'],
            ],
        };
    }
}
