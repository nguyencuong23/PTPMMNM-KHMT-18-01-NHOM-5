<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class UserAddress extends Model
{
    public const MAX_PER_USER = 3;

    protected $fillable = [
        'user_id',
        'recipient_name',
        'phone',
        'province',
        'ward',
        'address',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function saveForUser(User $user, array $data, ?self $editing = null, bool $makeDefault = false): ?self
    {
        return DB::transaction(function () use ($user, $data, $editing, $makeDefault) {
            if ($editing === null && $user->addresses()->lockForUpdate()->count() >= self::MAX_PER_USER) {
                return null;
            }

            $payload = [
                'recipient_name' => trim((string) $data['recipient_name']),
                'phone' => trim((string) $data['phone']),
                'province' => trim((string) $data['province']),
                'ward' => trim((string) $data['ward']),
                'address' => trim((string) $data['address']),
            ];

            if ($editing === null) {
                $isDefault = $makeDefault || ! $user->addresses()->exists();
            } else {
                // Keep at least one default address when editing the current default.
                $isDefault = $editing->is_default || $makeDefault;
            }

            if ($isDefault) {
                $query = $user->addresses();
                if ($editing !== null) {
                    $query->where('id', '!=', $editing->id);
                }
                $query->update(['is_default' => false]);
            }

            $payload['is_default'] = $isDefault;

            if ($editing === null) {
                return $user->addresses()->create($payload);
            }

            $editing->update($payload);

            return $editing->refresh();
        });
    }

    public static function setDefault(User $user, self $address): void
    {
        DB::transaction(function () use ($user, $address) {
            $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }

    public static function deleteForUser(User $user, self $address): void
    {
        DB::transaction(function () use ($user, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $replacement = $user->addresses()->latest('id')->first();
                if ($replacement) {
                    $replacement->update(['is_default' => true]);
                }
            }
        });
    }

    public static function saveDefaultFromCheckout(User $user, array $data): bool
    {
        return DB::transaction(function () use ($user, $data) {
            $existing = $user->addresses()
                ->where('recipient_name', trim((string) $data['recipient_name']))
                ->where('phone', trim((string) $data['phone']))
                ->where('province', trim((string) $data['province']))
                ->where('ward', trim((string) $data['ward']))
                ->where('address', trim((string) $data['address']))
                ->first();

            if ($existing) {
                self::setDefault($user, $existing);

                return true;
            }

            if ($user->addresses()->lockForUpdate()->count() >= self::MAX_PER_USER) {
                return false;
            }

            self::saveForUser($user, $data, null, true);

            return true;
        });
    }
}
