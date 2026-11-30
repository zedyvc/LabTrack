<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingStudent extends Model
{
    protected $fillable = ['lab_booking_id', 'student_name', 'equipment_id'];

    protected function casts(): array
    {
        return [
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'booking_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(LabBooking::class, 'lab_booking_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
