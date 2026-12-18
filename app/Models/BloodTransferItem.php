<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodTransferItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'blood_transfer_request_id', 'blood_type', 'rhesus', 'component_type',
        'quantity_requested', 'quantity_approved', 'quantity_received_ok', 'quantity_rejected_damaged',
        'assigned_barcodes', 'item_notes',
    ];

    protected function casts(): array
    {
        return [
            'blood_type' => BloodType::class, 'rhesus' => Rhesus::class, 'component_type' => BloodComponent::class,
            'quantity_requested' => 'integer', 'quantity_approved' => 'integer',
            'quantity_received_ok' => 'integer', 'quantity_rejected_damaged' => 'integer',
            'assigned_barcodes' => 'array',
        ];
    }

    public function transferRequest(): BelongsTo
    {
        return $this->belongsTo(BloodTransferRequest::class, 'blood_transfer_request_id');
    }

    public function getBloodGroupLabelAttribute(): string
    {
        $bt = $this->blood_type instanceof BloodType ? $this->blood_type->value : (string) $this->blood_type;
        $rh = $this->rhesus instanceof Rhesus ? $this->rhesus->value : (string) $this->rhesus;

        return $bt.$rh;
    }

    public function getPendingFulfillmentCountAttribute(): int
    {
        return max(0, (int) $this->quantity_requested - (int) $this->quantity_approved);
    }
}
