<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TourLead extends Model
{
    use HasFactory;

    protected $fillable = [
        'tour_id',
        'name',
        'email',
        'phone',
        'email_otp',
        'phone_otp',
        'email_verified_at',
        'phone_verified_at',
        'download_token',
        'download_count',
        'downloaded_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'downloaded_at' => 'datetime',
            'download_count' => 'integer',
        ];
    }

    public function tour()
    {
        return $this->belongsTo(Tour::class);
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null && $this->phone_verified_at !== null;
    }
}
