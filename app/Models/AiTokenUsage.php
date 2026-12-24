<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTokenUsage extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'vibot_tokens',
        'vibot_api_tokens',
        'voice_tokens',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'vibot_tokens' => 'integer',
            'vibot_api_tokens' => 'integer',
            'voice_tokens' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
