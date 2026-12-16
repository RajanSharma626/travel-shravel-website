<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\SiteSetting;
use App\Models\Tour;
use Carbon\Carbon;

class BookingCalculator
{
    private static function entryHasEnteredPrice(array $entry): bool
    {
        foreach (['discount_adult_price', 'adult_price', 'child_2_5_price', 'child_6_11_price', 'infant_price', 'child_price'] as $key) {
            if (isset($entry[$key]) && $entry[$key] !== '' && is_numeric($entry[$key]) && (float) $entry[$key] > 0) {
                return true;
            }
        }

        return false;
    }

    private static function resolveAdultOverride(array $entry): ?float
    {
        $disc = $entry['discount_adult_price'] ?? null;
        if ($disc !== null && $disc !== '' && is_numeric($disc) && (float) $disc > 0) {
            return (float) $disc;
        }
        $adult = $entry['adult_price'] ?? null;
        if ($adult !== null && $adult !== '' && is_numeric($adult)) {
            return (float) $adult;
        }

        return null;
    }

    private static function isEntryAvailable(array $entry): bool
    {
        if (array_key_exists('is_available', $entry) && $entry['is_available'] === false) {
            return false;
        }

        return !empty($entry) && self::entryHasEnteredPrice($entry);
    }

    public static function calculateHotel(
        Hotel $hotel,
        ?string $checkInYmd,
        ?string $checkOutYmd,
        int $rooms = 1,
        int $adults = 1,
        int $children25 = 0,
        int $children611 = 0,
        int $infants = 0,
        ?string $roomType = null
    ): array {
        $pricing = is_array($hotel->pricing_settings) ? $hotel->pricing_settings : [];
        $availability = is_array($hotel->availability) ? $hotel->availability : [];
        $basePrice = (float) $hotel->price;
        $priceType = ($pricing['price_type'] ?? 'fixed') === 'by_person' ? 'by_person' : 'fixed';

        $roomRate = $basePrice;
        $customRoomMatched = false;
        if ($roomType && is_array($hotel->room_types)) {
            foreach ($hotel->room_types as $rt) {
                $title = trim((string) ($rt['title'] ?? $rt['name'] ?? ''));
                if ($title !== '' && strcasecmp($title, trim($roomType)) === 0 && isset($rt['price']) && $rt['price'] !== '') {
                    $roomRate = (float) $rt['price'];
                    $customRoomMatched = true;
                    break;
                }
            }
        }

        $fixedBase = isset($pricing['fixed_price']) && $pricing['fixed_price'] !== ''
            ? (float) $pricing['fixed_price']
            : $roomRate;
        $defaultRate = $customRoomMatched ? $roomRate : $fixedBase;

        $legacyChild = isset($pricing['child_price']) && $pricing['child_price'] !== '' ? (float) $pricing['child_price'] : 0.0;
        $defAdult = isset($pricing['adult_price']) && $pricing['adult_price'] !== '' ? (float) $pricing['adult_price'] : $basePrice;
        $defC25 = isset($pricing['child_2_5_price']) && $pricing['child_2_5_price'] !== '' ? (float) $pricing['child_2_5_price'] : $legacyChild;
        $defC611 = isset($pricing['child_6_11_price']) && $pricing['child_6_11_price'] !== '' ? (float) $pricing['child_6_11_price'] : $legacyChild;
        $defInfant = isset($pricing['infant_price']) && $pricing['infant_price'] !== '' ? (float) $pricing['infant_price'] : 0.0;

        $nights = 1;
        $startDate = null;
        if ($checkInYmd && $checkOutYmd) {
            $cin = Carbon::parse($checkInYmd)->startOfDay();
            $cout = Carbon::parse($checkOutYmd)->startOfDay();
            $nights = max(1, (int) $cin->diffInDays($cout));
            $startDate = $cin;
        } elseif ($checkInYmd) {
            $startDate = Carbon::parse($checkInYmd)->startOfDay();
        }

        $usePersonMode = $priceType === 'by_person' && !$customRoomMatched;
        $subtotal = 0.0;
        $unavailable = false;

        for ($n = 0; $n < $nights; $n++) {
            $ymd = $startDate ? $startDate->copy()->addDays($n)->format('Y-m-d') : null;
            $entry = ($ymd && isset($availability[$ymd]) && is_array($availability[$ymd])) ? $availability[$ymd] : [];

            if (!self::isEntryAvailable($entry)) {
                $unavailable = true;
            }

            $adultOverride = self::resolveAdultOverride($entry);
            $c25Raw = $entry['child_2_5_price'] ?? $entry['child_price'] ?? null;
            $c25Override = $c25Raw !== null && $c25Raw !== '' ? (float) $c25Raw : null;
            $c611Override = isset($entry['child_6_11_price']) && $entry['child_6_11_price'] !== '' ? (float) $entry['child_6_11_price'] : null;
            $infantOverride = isset($entry['infant_price']) && $entry['infant_price'] !== '' ? (float) $entry['infant_price'] : null;

            if ($usePersonMode) {
                $subtotal += ($adults * ($adultOverride ?? $defAdult))
                    + ($children25 * ($c25Override ?? $defC25))
                    + ($children611 * ($c611Override ?? $defC611))
                    + ($infants * ($infantOverride ?? $defInfant));
            } else {
                $subtotal += ($adultOverride ?? $defaultRate) * max(1, $rooms);
            }
        }

        $settings = SiteSetting::getModuleSettings('hotels');
        $taxPercent = max(0.0, (float) ($settings['tax_percent'] ?? 18));
        $taxAmount = round($subtotal * ($taxPercent / 100), 2);
        $totalAmount = round($subtotal + $taxAmount, 2);

        return [
            'available' => !$unavailable,
            'nights' => $nights,
            'subtotal' => round($subtotal, 2),
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    public static function calculateTour(
        Tour $tour,
        ?string $travelYmd,
        int $adults = 1,
        int $children25 = 0,
        int $children611 = 0,
        int $infants = 0
    ): array {
        $pricing = is_array($tour->pricing_settings) ? $tour->pricing_settings : [];
        $availability = is_array($tour->availability) ? $tour->availability : [];
        $fallbackPrice = (float) $tour->price;
        $priceType = ($pricing['price_type'] ?? 'by_person') === 'fixed' ? 'fixed' : 'by_person';

        $entry = ($travelYmd && isset($availability[$travelYmd]) && is_array($availability[$travelYmd])) ? $availability[$travelYmd] : [];

        if ($priceType === 'fixed') {
            $overrideFixed = self::resolveAdultOverride($entry);
            $fixedPrice = isset($pricing['fixed_price']) && $pricing['fixed_price'] !== '' ? (float) $pricing['fixed_price'] : $fallbackPrice;
            $subtotal = $overrideFixed ?? $fixedPrice;
        } else {
            $legacyChild = isset($pricing['child_price']) && $pricing['child_price'] !== '' ? (float) $pricing['child_price'] : 0.0;
            $defAdult = isset($pricing['adult_price']) && $pricing['adult_price'] !== '' ? (float) $pricing['adult_price'] : $fallbackPrice;
            $defC25 = isset($pricing['child_2_5_price']) && $pricing['child_2_5_price'] !== '' ? (float) $pricing['child_2_5_price'] : $legacyChild;
            $defC611 = isset($pricing['child_6_11_price']) && $pricing['child_6_11_price'] !== '' ? (float) $pricing['child_6_11_price'] : $legacyChild;
            $defInfant = isset($pricing['infant_price']) && $pricing['infant_price'] !== '' ? (float) $pricing['infant_price'] : 0.0;

            $aRate = self::resolveAdultOverride($entry) ?? $defAdult;
            $c1Raw = $entry['child_2_5_price'] ?? $entry['child_price'] ?? null;
            $c1Rate = $c1Raw !== null && $c1Raw !== '' ? (float) $c1Raw : $defC25;
            $c2Rate = isset($entry['child_6_11_price']) && $entry['child_6_11_price'] !== '' ? (float) $entry['child_6_11_price'] : $defC611;
            $iRate = isset($entry['infant_price']) && $entry['infant_price'] !== '' ? (float) $entry['infant_price'] : $defInfant;

            $subtotal = ($adults * $aRate) + ($children25 * $c1Rate) + ($children611 * $c2Rate) + ($infants * $iRate);
        }

        $available = self::isEntryAvailable($entry);

        $settings = SiteSetting::getModuleSettings('tours');
        $taxPercent = max(0.0, (float) ($settings['tax_percent'] ?? 0));
        $taxAmount = round($subtotal * ($taxPercent / 100), 2);
        $totalAmount = round($subtotal + $taxAmount, 2);

        return [
            'available' => $available,
            'subtotal' => round($subtotal, 2),
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }
}
