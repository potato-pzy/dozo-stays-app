<?php

namespace App\Models;

use App\Concerns\HasMedia;
use App\Concerns\SerializesDatesWithTimezone;
use App\Enums\TenantApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantApplication extends Model
{
    use HasFactory, HasMedia, SerializesDatesWithTimezone;

    protected $fillable = [
        'uuid',
        'access_token',
        'property_id',
        'unit_type_id',
        'name',
        'phone',
        'email',
        'id_card_number',
        'emergency_contact_name',
        'emergency_contact_phone',
        'notes',
        'amount',
        'currency',
        'status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'converted_tenant_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unitType(): BelongsTo
    {
        return $this->belongsTo(UnitType::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function convertedTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'converted_tenant_id');
    }

    public function receipt(): ?Media
    {
        return $this->media()->where('collection', 'receipts')->orderBy('id')->first();
    }

    public function hasReceipt(): bool
    {
        return $this->media()->where('collection', 'receipts')->exists();
    }

    public function reference(): string
    {
        return 'APP-'.strtoupper(substr(str_replace('-', '', $this->uuid), 0, 8));
    }
}
