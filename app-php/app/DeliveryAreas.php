<?php

namespace App;

use Illuminate\Validation\Rule;

class DeliveryAreas
{
    public static function all(): array
    {
        static $areas;

        return $areas ??= json_decode(file_get_contents(resource_path('vietnam-wards.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function province(string $name): string
    {
        $short = preg_replace('/^(?:thành phố|tỉnh|tp\.?)\s+/iu', '', trim($name));
        foreach (self::all() as $province => $wards) {
            if (mb_strtolower($province) === mb_strtolower($short)) {
                return $province;
            }
        }

        return $name;
    }

    public static function rules(mixed $province, bool $requireWard): array
    {
        $areas = self::all();

        return [
            'province' => ['required', 'string', Rule::in(array_keys($areas))],
            'ward' => [$requireWard ? 'required' : 'nullable', 'string', Rule::in(is_string($province) ? ($areas[$province] ?? []) : [])],
        ];
    }

    public const MESSAGES = [
        'province.in' => 'Chọn tỉnh/thành phố trong danh sách.',
        'ward.in' => 'Chọn phường/xã thuộc tỉnh/thành phố đã chọn.',
    ];
}
