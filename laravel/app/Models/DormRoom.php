<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'dorm_building_id',
    'room_number',
    'floor_number',
    'capacity',
    'room_type',
    'status',
    'description',
])]
class DormRoom extends Model
{
    protected function casts(): array
    {
        return [
            'floor_number' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function dormBuilding(): BelongsTo
    {
        return $this->belongsTo(DormBuilding::class);
    }

    public function bedSlots(): HasMany
    {
        return $this->hasMany(BedSlot::class);
    }
}
