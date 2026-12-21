<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    public function scopeMatchingSearch(Builder $query, string $term): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        return $query->where(fn ($q) => $q->matchingName($term)
            ->orWhereHas('skus', fn ($sku) => $sku->whereRaw("LOWER(code) LIKE LOWER(?) ESCAPE '!'", [$pattern])));
    }

    public function scopeMatchingName(Builder $query, string $term): Builder
    {
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $translated = array_keys(array_filter(self::catalog(), fn ($entry) => mb_stripos($entry[0], $term) !== false));

        return $query->where(function ($q) use ($pattern, $translated) {
            $q->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            if ($translated) {
                $q->orWhereIn('name', $translated);
            }
        });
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
        return self::translateName($this->name);
    }

    public static function translateName(string $name): string
    {
        return self::catalog()[$name][0] ?? $name;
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

    protected static function booted(): void
    {
        static::created(function (Product $product): void {
            $product->skus()->create(['code' => $product->stock_code, 'unit_price' => $product->unit_price, 'is_primary' => true]);
        });
        static::updated(function (Product $product): void {
            if ($product->wasChanged('unit_price')) {
                $product->skus()->where('is_primary', true)->update(['unit_price' => $product->unit_price]);
            }
        });
    }

    public function skus(): HasMany
    {
        return $this->hasMany(Sku::class)->chaperone();
    }

    public function catalogPrice(): string
    {
        $prices = $this->skus->where('is_active', true)->where('unit_price', '>', 0)->pluck('unit_price');
        if ($prices->isEmpty()) {
            return $this->skus->contains('is_active', true) ? 'Chưa có giá bán' : 'Ngừng kinh doanh';
        }
        $low = InvoiceItem::formatMoney($prices->min());
        $high = InvoiceItem::formatMoney($prices->max());

        return ($low === $high ? $low : $low.' – '.$high).' VNĐ';
    }

    public function setPrimaryStock(int $quantity, int $actor, string $reason): void
    {
        $sku = $this->skus()->where('is_primary', true)->lockForUpdate()->firstOrFail();
        $before = $sku->stock;
        if ($before === $quantity) {
            return;
        }
        $sku->stock = $quantity;
        $sku->stock_is_demo = false;
        $sku->save();
        DB::table('stock_movements')->insert([
            'sku_id' => $sku->id, 'user_id' => $actor, 'reason' => $reason,
            'stock_before' => $before, 'stock_after' => $quantity, 'delta' => $quantity - ($before ?? 0),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function stockSummary(): array
    {
        $active = $this->skus->where('is_active', true);
        if (! $this->is_active || $active->isEmpty()) {
            return ['qty' => null, 'level' => 'inactive', 'label' => 'Ngừng kinh doanh'];
        }
        if ($active->count() === 1) {
            return $active->first()->stockSummary();
        }
        if ($active->contains(fn (Sku $sku) => $sku->sellable())) {
            return ['qty' => null, 'level' => 'high', 'label' => 'Còn hàng'];
        }
        if ($active->containsStrict('stock', null)) {
            return ['qty' => null, 'level' => 'unknown', 'label' => 'Chưa xác định tồn'];
        }

        return $active->sortByDesc('stock')->first()->stockSummary();
    }
}
