<?php

namespace App\Models;

use App\Services\AdminCounts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'slug',
        'image_url',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public static function nextCode(): string
    {
        $existing = array_fill_keys(
            static::pluck('code')->map(fn ($c): string => strtoupper((string) $c))->all(),
            true
        );
        $n = 1;
        while (isset($existing[sprintf('DM%02d', $n)])) {
            $n++;
        }

        return sprintf('DM%02d', $n);
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'danh-muc';
        $base = mb_substr($base, 0, 110);
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $suffixStr = '-'.$suffix;
            $slug = mb_substr($base, 0, 120 - strlen($suffixStr)).$suffixStr;
            $suffix++;
        }

        return $slug;
    }

    public static function findOrCreateByName(string $name): self
    {
        $trimmed = mb_substr(trim($name), 0, 100);
        $lower = mb_strtolower($trimmed, 'UTF-8');
        $existing = static::query()->get()->first(
            fn (self $category): bool => mb_strtolower($category->name, 'UTF-8') === $lower
        );
        if ($existing !== null) {
            return $existing;
        }

        return static::create([
            'name' => $trimmed,
            'slug' => static::uniqueSlug($trimmed),
        ]);
    }

    protected static function booted(): void
    {
        static::creating(function (Category $category): void {
            $category->code = is_string($category->code) && trim($category->code) !== ''
                ? strtoupper(trim($category->code))
                : static::nextCode();

            if (! is_string($category->slug) || trim($category->slug) === '') {
                $category->slug = static::uniqueSlug($category->name);
            }
        });

        static::updating(function (Category $category): void {
            if (is_string($category->code)) {
                $category->code = strtoupper(trim($category->code));
            }
        });

        static::created(fn () => AdminCounts::invalidate(self::class));
        static::deleted(fn () => AdminCounts::invalidate(self::class));
    }
}
