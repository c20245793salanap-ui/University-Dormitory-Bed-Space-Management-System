<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'bed_slot_id',
    'start_date',
    'end_date',
    'monthly_rate',
    'security_deposit',
    'total_paid',
    'status',
    'notes',
])]
class DormContract extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rate' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'total_paid' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function bedSlot(): BelongsTo
    {
        return $this->belongsTo(BedSlot::class);
    }
}
