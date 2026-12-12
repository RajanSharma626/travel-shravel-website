<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'hotel_settings' => 'array',
            'tour_settings' => 'array',
        ];
    }

    public static function moduleDefaults(string $module): array
    {
        if ($module === 'hotels') {
            return [
                'tax_percent' => 18,
                'default_check_in_time' => '12:00 PM',
                'default_check_out_time' => '11:00 AM',
                'default_booking_status' => 'pending',
                'allow_online_booking' => true,
                'allow_inquiries' => true,
                'booking_confirmation_note' => 'Thank you for booking with TravelShravel. Our team will share your hotel voucher shortly.',
            ];
        }

        return [
            'tax_percent' => 0,
            'default_early_booking_days' => 0,
            'default_booking_status' => 'pending',
            'allow_online_booking' => true,
            'allow_inquiries' => true,
            'require_brochure_otp' => true,
            'booking_confirmation_note' => 'Thank you for booking your tour with TravelShravel. Our travel coordinator will contact you shortly.',
        ];
    }

    public static function getModuleSettings(string $module): array
    {
        $setting = self::first();
        $column = $module === 'hotels' ? 'hotel_settings' : 'tour_settings';
        $saved = $setting ? ($setting->{$column} ?? []) : [];

        return array_merge(self::moduleDefaults($module), is_array($saved) ? $saved : []);
    }
}
