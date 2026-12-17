<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $fillable = [
        'name',
        'category',
        'invite_code',
        'max_members',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'max_members' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class)->orderByRaw("CASE role WHEN 'leader' THEN 0 ELSE 1 END")->orderBy('joined_at');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members')
            ->withPivot(['id', 'role', 'joined_at'])
            ->withTimestamps();
    }

    public function isFull(): bool
    {
        if ($this->max_members === null) {
            return false;
        }

        $count = $this->members_count ?? $this->members()->count();

        return $count >= $this->max_members;
    }

    public static function normalizedInviteCode(string $code): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', trim($code)) ?? '');
    }

    public static function generateUniqueInviteCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $first = '';
            $second = '';
            for ($i = 0; $i < 4; $i++) {
                $first .= $alphabet[random_int(0, $maxIndex)];
                $second .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = $first.'-'.$second;
        } while (self::query()->where('invite_code', $code)->exists());

        return $code;
    }
}
