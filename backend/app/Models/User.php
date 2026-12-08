<?php

namespace App\Models;

use App\Enums\EntryRule;
use App\Enums\StaffRole;
use App\Support\Museum;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A staff account: gate scanner, admin or super admin.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role', 'gate_id', 'is_active', 'last_login_at'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => StaffRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function gate(): BelongsTo
    {
        return $this->belongsTo(Gate::class);
    }

    /** Venues this scanner is restricted to. Empty means every venue. */
    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'user_venue_access');
    }

    public function scanEvents(): HasMany
    {
        return $this->hasMany(ScanEvent::class);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === StaffRole::Superadmin;
    }

    /**
     * Scannable venues this user may operate.
     *
     * @return Collection<int, Venue>
     */
    public function allowedVenues(): Collection
    {
        $scannable = Venue::query()->where('entry_rule', '!=', EntryRule::AlwaysOpen->value)
            ->with('rooms')->orderBy('sort_order')->get();

        if ($this->role !== StaffRole::Scanner || $this->venues()->doesntExist()) {
            return $scannable;
        }

        $ids = $this->venues()->pluck('venues.id');

        return $scannable->whereIn('id', $ids)->values();
    }

    public function getInitialsAttribute(): string
    {
        return Museum::initials($this->name);
    }
}
