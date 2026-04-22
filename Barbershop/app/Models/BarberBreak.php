<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BarberBreak extends Model
{
    use HasFactory;

    protected $fillable = [
        'barber_id',
        'title',
        'start_at',
        'end_at',
        'recurring',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'recurring' => 'boolean',
        ];
    }

    public function barber()
    {
        return $this->belongsTo(Barber::class);
    }
}
