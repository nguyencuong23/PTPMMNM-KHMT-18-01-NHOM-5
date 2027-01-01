<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'chat_conversation_id',
        'role',
        'content',
        'product_ids',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_ids' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ChatConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    public function formattedCreatedAt(): string
    {
        return $this->created_at?->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m') ?? '';
    }
}
