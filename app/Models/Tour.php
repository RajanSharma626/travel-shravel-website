<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayPrice;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tour extends Model
{
    use HasDisplayPrice;
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'location',
        'city',
        'state',
        'country',
        'price',
        'agent_price',
        'pricing_settings',
        'availability',
        'duration_days',
        'duration_nights',
        'tour_type',
        'min_group_size',
        'group_size',
        'languages',
        'primary_image',
        'images',
        'highlights',
        'itinerary',
        'extras',
        'packages',
        'important_note',
        'inclusions',
        'exclusions',
        'has_flights',
        'flight_details',
        'early_booking_days',
        'brochure_pdf',
        'is_active',
        'is_featured',
        'enable_booking',
        'enable_inquiry',
        'map_url',
        'seo',
        'faqs',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically generate slug on create
        static::creating(function ($tour) {
            if (empty($tour->slug)) {
                $tour->slug = Str::slug($tour->title);
                // Ensure slug is unique
                $slug = $tour->slug;
                $count = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $tour->slug . '-' . $count;
                    $count++;
                }
                $tour->slug = $slug;
            }
        });

        // Automatically generate slug on update if title changed
        static::updating(function ($tour) {
            if ($tour->isDirty('title') && !$tour->isDirty('slug')) {
                $tour->slug = Str::slug($tour->title);
                $slug = $tour->slug;
                $count = 2;
                while (static::where('slug', $slug)->where('id', '!=', $tour->id)->exists()) {
                    $slug = $tour->slug . '-' . $count;
                    $count++;
                }
                $tour->slug = $slug;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'highlights' => 'array',
            'itinerary' => 'array',
            'extras' => 'array',
            'packages' => 'array',
            'inclusions' => 'array',
            'exclusions' => 'array',
            'has_flights' => 'boolean',
            'flight_details' => 'array',
            'early_booking_days' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'enable_booking' => 'boolean',
            'enable_inquiry' => 'boolean',
            'seo' => 'array',
            'faqs' => 'array',
            'price' => 'decimal:2',
            'agent_price' => 'decimal:2',
            'pricing_settings' => 'array',
            'availability' => 'array',
            'duration_days' => 'integer',
            'duration_nights' => 'integer',
            'min_group_size' => 'integer',
            'group_size' => 'integer',
        ];
    }

    /**
     * Parse stored comma-separated or array tour types into a unique list.
     */
    public static function parseTourTypes($value): array
    {
        if (is_array($value)) {
            $parts = $value;
        } else {
            $raw = trim((string) ($value ?? ''));
            if ($raw === '') {
                return [];
            }
            $decoded = str_starts_with($raw, '[') ? json_decode($raw, true) : null;
            $parts = is_array($decoded) ? $decoded : explode(',', $raw);
        }

        $cleaned = [];
        $seen = [];
        foreach ($parts as $item) {
            $label = trim((string) $item);
            if ($label === '') {
                continue;
            }
            $key = mb_strtolower($label);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $cleaned[] = $label;
            }
        }

        return $cleaned;
    }

    public function getTourTypesAttribute(): array
    {
        return self::parseTourTypes($this->tour_type);
    }

    /**
     * Get the formatted duration attribute.
     */
    public function getDurationAttribute(): string
    {
        if ($this->duration_days > 0 && $this->duration_nights > 0) {
            return "{$this->duration_days} Days / {$this->duration_nights} Nights";
        }
        if ($this->duration_days > 0) {
            return $this->duration_days . ' ' . ($this->duration_days == 1 ? 'Day' : 'Days');
        }
        if ($this->duration_nights > 0) {
            return $this->duration_nights . ' ' . ($this->duration_nights == 1 ? 'Night' : 'Nights');
        }
        return 'Custom';
    }

    public function leads()
    {
        return $this->hasMany(TourLead::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function inquiries()
    {
        return $this->hasMany(ModuleInquiry::class);
    }
}

