<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayPrice;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Hotel extends Model
{
    use HasDisplayPrice;
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'stars',
        'location',
        'address',
        'city',
        'state',
        'country',
        'price',
        'agent_price',
        'pricing_settings',
        'primary_image',
        'images',
        'amenities',
        'check_in_time',
        'check_out_time',
        'internet',
        'dining',
        'room_types',
        'hotel_rules',
        'is_active',
        'is_featured',
        'enable_booking',
        'enable_inquiry',
        'map_url',
        'seo',
        'faqs',
        'availability',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically generate slug on create
        static::creating(function ($hotel) {
            if (empty($hotel->slug)) {
                $hotel->slug = Str::slug($hotel->name);
                // Ensure slug is unique
                $slug = $hotel->slug;
                $count = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $hotel->slug . '-' . $count;
                    $count++;
                }
                $hotel->slug = $slug;
            }
        });

        // Automatically generate slug on update if name changed
        static::updating(function ($hotel) {
            if ($hotel->isDirty('name') && !$hotel->isDirty('slug')) {
                $hotel->slug = Str::slug($hotel->name);
                $slug = $hotel->slug;
                $count = 2;
                while (static::where('slug', $slug)->where('id', '!=', $hotel->id)->exists()) {
                    $slug = $hotel->slug . '-' . $count;
                    $count++;
                }
                $hotel->slug = $slug;
            }
        });
    }

    public const CORE_RULE_TITLES = [
        'Check-in',
        'Check-out',
    ];

    /**
     * Get default set of hotel rules (Check-in and Check-out times only).
     */
    public static function defaultHotelRules(?string $checkInTime = '12:00 PM', ?string $checkOutTime = '11:00 AM'): array
    {
        $inTime = $checkInTime ?: '12:00 PM';
        $outTime = $checkOutTime ?: '11:00 AM';

        return [
            [
                'title' => 'Check-in',
                'description' => "From {$inTime}.",
            ],
            [
                'title' => 'Check-out',
                'description' => "Until {$outTime}.",
            ],
        ];
    }

    /**
     * Get the core rules (Check-in and Check-out) with saved descriptions or defaults.
     */
    public function getCoreRulesAttribute(): array
    {
        $defaults = self::defaultHotelRules($this->check_in_time, $this->check_out_time);
        $saved = $this->hotel_rules;

        if (empty($saved) || !is_array($saved)) {
            return $defaults;
        }

        // Map saved rules by lowercase title
        $savedMap = [];
        foreach ($saved as $rule) {
            if (is_array($rule) && !empty($rule['title'])) {
                $savedMap[strtolower(trim($rule['title']))] = $rule['description'] ?? '';
            }
        }

        $coreRules = [];
        foreach ($defaults as $defaultRule) {
            $key = strtolower(trim($defaultRule['title']));
            $coreRules[] = [
                'title' => $defaultRule['title'],
                'description' => isset($savedMap[$key]) ? $savedMap[$key] : $defaultRule['description'],
            ];
        }

        return $coreRules;
    }

    /**
     * Get custom (non-core) rules.
     */
    public function getCustomRulesAttribute(): array
    {
        $saved = $this->hotel_rules;
        if (empty($saved) || !is_array($saved)) {
            return [];
        }

        $coreKeys = array_map('strtolower', self::CORE_RULE_TITLES);
        $custom = [];

        foreach ($saved as $rule) {
            if (is_array($rule)) {
                $title = trim($rule['title'] ?? '');
                $desc = trim($rule['description'] ?? '');
                if ($title !== '' && !in_array(strtolower($title), $coreKeys)) {
                    $custom[] = [
                        'title' => $title,
                        'description' => $desc,
                    ];
                }
            }
        }

        return $custom;
    }

    /**
     * Accessor to get formatted rules with fallback to default rules.
     */
    public function getFormattedRulesAttribute(): array
    {
        $core = $this->core_rules;
        $custom = $this->custom_rules;

        return array_merge($core, $custom);
    }

    /**
     * Determine if internet is available.
     */
    public function getHasInternetAttribute(): bool
    {
        $val = strtolower(trim((string)$this->internet));
        if ($val === '0' || $val === 'no' || $val === 'false' || $val === 'off' || $val === 'not_available') {
            return false;
        }
        return true;
    }

    /**
     * Determine if dining is available.
     */
    public function getHasDiningAttribute(): bool
    {
        $val = strtolower(trim((string)$this->dining));
        if ($val === '0' || $val === 'no' || $val === 'false' || $val === 'off' || $val === 'not_available') {
            return false;
        }
        return true;
    }

    /**
     * Get dynamic internet display text (Free Wi-Fi Available / Wi-Fi Not Available).
     */
    public function getInternetDisplayAttribute(): string
    {
        return $this->has_internet ? 'Free Wi-Fi Available' : 'Wi-Fi Not Available';
    }

    /**
     * Get dynamic dining display text (Dining Available / Dining Not Available).
     */
    public function getDiningDisplayAttribute(): string
    {
        return $this->has_dining ? 'Dining Available' : 'Dining Not Available';
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'amenities' => 'array',
            'room_types' => 'array',
            'hotel_rules' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'enable_booking' => 'boolean',
            'enable_inquiry' => 'boolean',
            'seo' => 'array',
            'faqs' => 'array',
            'availability' => 'array',
            'price' => 'decimal:2',
            'agent_price' => 'decimal:2',
            'pricing_settings' => 'array',
        ];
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
