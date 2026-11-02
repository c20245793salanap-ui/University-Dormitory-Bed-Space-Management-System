<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'address', 'floor_count', 'status'])]
class DormBuilding extends Model
{
    protected function casts(): array
    {
        return [
            'floor_count' => 'integer',
        ];
    }

    public function dormRooms(): HasMany
    {
        return $this->hasMany(DormRoom::class);
    }
}
