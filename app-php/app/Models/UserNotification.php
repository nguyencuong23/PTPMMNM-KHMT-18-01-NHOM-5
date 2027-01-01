<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'title',
        'body',
        'action_url',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function formattedCreatedAt(): string
    {
        return $this->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') ?? '';
    }

    public function safeActionUrl(): ?string
    {
        if (! is_string($this->action_url)) {
            return null;
        }

        $url = trim($this->action_url);
        if ($url === '' || ! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        return $url;
    }

    public function tone(): string
    {
        return match ($this->type) {
            'order_completed', 'cancel_approved', 'payment_paid' => 'success',
            'order_cancelled', 'cancel_rejected', 'order_delivery_failed' => 'danger',
            'order_shipping', 'tracking_updated', 'payment_refunded' => 'accent',
            default => 'primary',
        };
    }
}
