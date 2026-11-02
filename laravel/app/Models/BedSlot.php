<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['dorm_room_id', 'slot_number', 'status'])]
class BedSlot extends Model
{
    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
        ];
    }

    public function dormRoom(): BelongsTo
    {
        return $this->belongsTo(DormRoom::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(DormContract::class);
    }
}
