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

    public static function siteDefaults(): array
    {
        return [
            'contact_phone' => '+91 9086 421 601',
            'contact_email' => 'info@travelshravel.com',
            'website_url' => 'https://www.travelshravel.com',
            'address' => 'Akalpur Sarora Road, Near Tagore College, Jammu, Jammu and Kashmir, India - 180002',
            'location_url' => 'https://maps.google.com/maps?q=32.737197799182695%2C%2074.77650185258123&t=m&z=12&output=embed&iwloc=near',
        ];
    }

    public static function resolved(?self $setting = null): object
    {
        $setting = $setting ?? self::first();
        $defaults = self::siteDefaults();

        $phone = trim((string) ($setting?->contact_phone ?: $defaults['contact_phone']));
        $phoneHref = preg_replace('/[^0-9+]/', '', $phone) ?: '+919086421601';
        $email = trim((string) ($setting?->contact_email ?: $defaults['contact_email']));

        $rawWebsite = trim((string) ($setting?->website_url ?: $defaults['website_url']));
        if ($rawWebsite !== '' && !preg_match('#^https?://#i', $rawWebsite)) {
            $rawWebsite = 'https://' . ltrim($rawWebsite, '/');
        }
        $websiteHost = parse_url($rawWebsite, PHP_URL_HOST) ?: 'www.travelshravel.com';
        $address = trim((string) ($setting?->address ?: $defaults['address']));
        $rawLocation = trim((string) ($setting?->location_url ?: ''));
        $mapEmbedUrl = self::resolveMapEmbedUrl($rawLocation, $address) ?: $defaults['location_url'];

        $allSocials = [
            ['key' => 'facebook', 'label' => 'Facebook', 'icon' => 'fa-facebook-f', 'url' => trim((string) ($setting?->facebook_url ?? '')), 'hideMobile' => false],
            ['key' => 'instagram', 'label' => 'Instagram', 'icon' => 'fa-instagram', 'url' => trim((string) ($setting?->instagram_url ?? '')), 'hideMobile' => false],
            ['key' => 'linkedin', 'label' => 'LinkedIn', 'icon' => 'fa-linkedin-in', 'url' => trim((string) ($setting?->linkedin_url ?? '')), 'hideMobile' => false],
            ['key' => 'youtube', 'label' => 'YouTube', 'icon' => 'fa-youtube', 'url' => trim((string) ($setting?->youtube_url ?? '')), 'hideMobile' => true],
            ['key' => 'twitter', 'label' => 'Twitter', 'icon' => 'fa-x-twitter', 'url' => trim((string) ($setting?->twitter_url ?? '')), 'hideMobile' => true],
        ];

        $configuredSocials = array_values(array_filter($allSocials, fn ($s) => $s['url'] !== ''));
        $socials = count($configuredSocials) > 0
            ? $configuredSocials
            : array_slice($allSocials, 0, 4);

        return (object) [
            'contact_phone' => $phone,
            'contact_phone_href' => $phoneHref,
            'contact_email' => $email,
            'website_url' => $rawWebsite,
            'website_label' => $websiteHost,
            'address' => $address,
            'location_url' => $rawLocation ?: $defaults['location_url'],
            'map_embed_url' => $mapEmbedUrl,
            'socials' => $socials,
            'has_configured_socials' => count($configuredSocials) > 0,
        ];
    }

    protected static function resolveMapEmbedUrl(string $rawLocation, string $address): ?string
    {
        if ($rawLocation === '') {
            return $address !== ''
                ? 'https://maps.google.com/maps?q=' . urlencode($address) . '&t=m&z=13&output=embed&iwloc=near'
                : null;
        }

        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $rawLocation, $m)) {
            $rawLocation = trim($m[1]);
        }

        if (preg_match('#^https?://(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)/maps(/embed|\?.*output=embed)#i', $rawLocation)) {
            return $rawLocation;
        }

        if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $rawLocation, $coords)) {
            return "https://maps.google.com/maps?q={$coords[1]},{$coords[2]}&t=m&z=13&output=embed&iwloc=near";
        }

        return 'https://maps.google.com/maps?q=' . urlencode($address !== '' ? $address : $rawLocation) . '&t=m&z=13&output=embed&iwloc=near';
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
