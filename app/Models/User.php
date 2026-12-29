<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'avatar_path',
        'plan',
        'plan_expires_at',
        'phone_number',
        'phone_verified_at',
        'password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'plan_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return ($this->role ?? 'user') === 'admin';
    }

    public function effectivePlan(): string
    {
        $plan = mb_strtolower((string) ($this->plan ?? 'free'));
        if (! in_array($plan, ['pro', 'ultra'], true)) {
            return 'free';
        }

        if ($this->plan_expires_at !== null && ! $this->plan_expires_at->isFuture()) {
            return 'free';
        }

        return $plan;
    }

    public function isPro(): bool
    {
        return $this->effectivePlan() === 'pro';
    }

    public function isUltra(): bool
    {
        return $this->effectivePlan() === 'ultra';
    }

    public function isPaidPlan(): bool
    {
        return in_array($this->effectivePlan(), ['pro', 'ultra'], true);
    }

    public function canUseVisionUpload(): bool
    {
        return $this->isAdmin() || $this->isPaidPlan();
    }

    public function canUseWhatsappBot(): bool
    {
        return $this->isAdmin() || $this->isPaidPlan();
    }

    public function canExportTeamReport(): bool
    {
        return $this->isAdmin() || $this->isPaidPlan();
    }

    public function getMaxTeams(): ?int
    {
        if ($this->isAdmin() || $this->isUltra()) {
            return null;
        }

        return $this->isPro() ? 5 : 1;
    }

    public function aiTokenUsages(): HasMany
    {
        return $this->hasMany(AiTokenUsage::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function getInitialsAttribute(): string
    {
        $initials = mb_strtoupper(mb_substr(Str::initials((string) $this->name, true), 0, 2));

        return $initials !== '' ? $initials : 'V';
    }

    public function healthProfile(): HasOne
    {
        return $this->hasOne(HealthProfile::class);
    }

    public function healthAssessments(): HasMany
    {
        return $this->hasMany(HealthAssessment::class);
    }

    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class);
    }

    public function gymRecommendations(): HasMany
    {
        return $this->hasMany(GymRecommendation::class);
    }

    public function activeSchedules(): HasMany
    {
        return $this->hasMany(ActiveSchedule::class);
    }

    public function agentLogs(): HasMany
    {
        return $this->hasMany(AgentLog::class);
    }

    public function workTasks(): HasMany
    {
        return $this->hasMany(WorkTask::class);
    }

    public function vibotConversations(): HasMany
    {
        return $this->hasMany(VibotConversation::class);
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members')
            ->withPivot(['id', 'role', 'joined_at'])
            ->withTimestamps();
    }

    public function activeTeam(): ?Team
    {
        return $this->teams()->orderByDesc('team_members.joined_at')->first();
    }
}
