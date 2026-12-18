<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VibotMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'attachments',
        'tool_action_summary',
    ];

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'tool_action_summary' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(VibotConversation::class, 'conversation_id');
    }
}
