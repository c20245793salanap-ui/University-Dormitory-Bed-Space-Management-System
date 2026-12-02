<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_number',
    'first_name',
    'last_name',
    'email',
    'phone',
    'course',
    'year_level',
    'status',
])]
class Student extends Model
{
    public function dormContracts(): HasMany
    {
        return $this->hasMany(DormContract::class);
    }
}
