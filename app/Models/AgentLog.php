<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentLog extends Model
{
    protected $fillable = [
        'user_id',
        'trigger_source',
        'user_prompt',
        'tools_called',
        'agent_response',
        'execution_status',
    ];

    protected function casts(): array
    {
        return [
            'tools_called' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
