<?php

namespace App\Models;

use App\Enums\TransferRequestStatus;
use App\Enums\UrgencyLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BloodTransferRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'spd_number',
        'requesting_facility_id',
        'target_udd_facility_id',
        'requested_by',
        'urgency_level',
        'needed_at',
        'clinical_purpose',
        'request_notes',
        'status',
        'submitted_at',
        'cancelled_at',
        'cancellation_reason',
        'authorized_by',
        'authorized_at',
        'authorization_notes',
        'coolbox_seal_number',
        'courier_name',
        'departure_temperature_c',
        'dispatched_at',
        'received_by',
        'received_at',
        'arrival_temperature_c',
        'seal_intact',
        'cold_chain_excursion',
        'receipt_notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $transfer): void {
            if (empty($transfer->spd_number)) {
                $transfer->spd_number = self::generateUniqueSpdNumber();
            }

            if (empty($transfer->submitted_at)) {
                $transfer->submitted_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'urgency_level' => UrgencyLevel::class,
            'needed_at' => 'datetime',
            'status' => TransferRequestStatus::class,
            'submitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'authorized_at' => 'datetime',
            'departure_temperature_c' => 'float',
            'dispatched_at' => 'datetime',
            'received_at' => 'datetime',
            'arrival_temperature_c' => 'float',
            'seal_intact' => 'boolean',
            'cold_chain_excursion' => 'boolean',
        ];
    }

    public static function generateUniqueSpdNumber(): string
    {
        do {
            $code = 'SPD-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('spd_number', $code)->exists());

        return $code;
    }

    public function requestingFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'requesting_facility_id');
    }

    public function targetUddFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'target_udd_facility_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BloodTransferItem::class, 'blood_transfer_request_id');
    }

    public function scopeForRequestingFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('requesting_facility_id', $facilityId);
    }

    public function scopeForTargetUdd(Builder $query, int $facilityId): Builder
    {
        return $query->where('target_udd_facility_id', $facilityId);
    }

    public function scopePendingAuthorization(Builder $query): Builder
    {
        return $query->where('status', TransferRequestStatus::SUBMITTED->value);
    }

    public function canBeCancelledByBdrs(): bool
    {
        return $this->status === TransferRequestStatus::SUBMITTED;
    }

    public function canBeDispatchedByUdd(): bool
    {
        return in_array($this->status, [
            TransferRequestStatus::SUBMITTED,
            TransferRequestStatus::AUTHORIZED,
        ], true);
    }

    public function canBeReceivedByBdrs(): bool
    {
        return $this->status === TransferRequestStatus::IN_TRANSIT;
    }

    public function getTotalBagsRequestedAttribute(): int
    {
        return (int) $this->items->sum('quantity_requested');
    }

    public function getTotalBagsApprovedAttribute(): int
    {
        return (int) $this->items->sum('quantity_approved');
    }

    public function getTotalBagsReceivedAttribute(): int
    {
        return (int) $this->items->sum('quantity_received_ok');
    }
}
