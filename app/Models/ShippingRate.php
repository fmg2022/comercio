<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = [
        'name',
        'description',
        'min_distance',
        'max_distance',
        'cost',
        'is_active',
        'valid_from',
        'valid_until'
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        if ($this->valid_from->isFuture()) {
            return 'upcoming';
        }

        if ($this->valid_until && $this->valid_until->isPast()) {
            return 'expired';
        }

        return 'active';
    }

    // Relationships
    public function shippings()
    {
        return $this->hasMany(Shipping::class);
    }
}
