<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\EntitlementState;
use App\Enums\EntryRule;
use App\Enums\Nationality;
use App\Enums\TicketStatus;
use App\Support\Museum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One admission ticket (one barcode) per visitor in a booking. */
class Ticket extends Model
{
    protected $fillable = ['booking_id', 'code', 'short_ref', 'position', 'holder_name', 'category', 'nationality', 'visit_date', 'status'];

    protected function casts(): array
    {
        return [
            'category' => Category::class,
            'nationality' => Nationality::class,
            'status' => TicketStatus::class,
            'visit_date' => 'date:Y-m-d',
            'position' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(TicketEntitlement::class);
    }

    public function roomVisits(): HasMany
    {
        return $this->hasMany(TicketRoomVisit::class);
    }

    public function scanEvents(): HasMany
    {
        return $this->hasMany(ScanEvent::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function getCodeDisplayAttribute(): string
    {
        return Museum::formatCode($this->code);
    }

    /** Re-derive active / partly_used / fully_used from the entitlements. */
    public function refreshStatus(): void
    {
        if (in_array($this->status, [TicketStatus::Cancelled, TicketStatus::Expired], true)) {
            return;
        }

        $scannable = $this->entitlements()->with('venue')->get()
            ->filter(fn (TicketEntitlement $e) => $e->venue->entry_rule !== EntryRule::AlwaysOpen);

        $started = $scannable->contains(fn (TicketEntitlement $e) => $e->state !== EntitlementState::Pending || $e->entered_at !== null);
        $finished = $scannable->isNotEmpty() && $scannable->every(fn (TicketEntitlement $e) => $e->state === EntitlementState::Completed);

        $this->status = match (true) {
            $finished => TicketStatus::FullyUsed,
            $started => TicketStatus::PartlyUsed,
            default => TicketStatus::Active,
        };
        $this->save();
    }
}
