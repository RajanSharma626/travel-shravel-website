<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'cancelled'];
    public const MODULES = ['hotels', 'tours'];

    protected $fillable = [
        'booking_code',
        'module',
        'hotel_id',
        'tour_id',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'check_in_date',
        'check_out_date',
        'rooms',
        'adults',
        'children_2_5',
        'children_6_11',
        'infants',
        'room_type',
        'guest_names',
        'subtotal',
        'tax_amount',
        'total_amount',
        'status',
        'source',
        'email_verified_at',
        'phone_verified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'rooms' => 'integer',
            'adults' => 'integer',
            'children_2_5' => 'integer',
            'children_6_11' => 'integer',
            'infants' => 'integer',
            'guest_names' => 'array',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
        ];
    }

    public static function generateCode(string $module): string
    {
        $prefix = $module === 'hotels' ? 'HTL' : 'TUR';

        do {
            $code = $prefix . '-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (self::where('booking_code', $code)->exists());

        return $code;
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
