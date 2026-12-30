<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\SiteSetting;
use App\Models\Tour;
use Carbon\Carbon;

class BookingCalculator
{
    private static function entryHasEnteredPrice(array $entry, bool $isAgent = false): bool
    {
        $normalKeys = ['discount_adult_price', 'adult_price', 'child_2_5_price', 'child_6_11_price', 'infant_price', 'child_price'];
        $agentKeys = ['agent_discount_adult_price', 'agent_adult_price', 'agent_child_2_5_price', 'agent_child_6_11_price', 'agent_infant_price'];
        $keys = $isAgent ? array_merge($agentKeys, $normalKeys) : $normalKeys;

        foreach ($keys as $key) {
            if (isset($entry[$key]) && $entry[$key] !== '' && is_numeric($entry[$key]) && (float) $entry[$key] > 0) {
                return true;
            }
        }

        return false;
    }

    private static function resolveAdultOverride(array $entry, bool $isAgent = false): ?float
    {
        if ($isAgent) {
            $agentDisc = $entry['agent_discount_adult_price'] ?? null;
            if ($agentDisc !== null && $agentDisc !== '' && is_numeric($agentDisc) && (float) $agentDisc > 0) {
                return (float) $agentDisc;
            }
            $agentAdult = $entry['agent_adult_price'] ?? null;
            if ($agentAdult !== null && $agentAdult !== '' && is_numeric($agentAdult) && (float) $agentAdult > 0) {
                return (float) $agentAdult;
            }
        }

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

    private static function resolveDateChildRate(array $entry, string $normalKey, ?string $legacyKey, string $agentKey, bool $isAgent): ?float
    {
        if ($isAgent) {
            $agentVal = $entry[$agentKey] ?? null;
            if ($agentVal !== null && $agentVal !== '' && is_numeric($agentVal)) {
                return (float) $agentVal;
            }
        }

        $raw = $entry[$normalKey] ?? ($legacyKey ? ($entry[$legacyKey] ?? null) : null);
        if ($raw !== null && $raw !== '' && is_numeric($raw)) {
            return (float) $raw;
        }

        return null;
    }

    private static function resolvePackageRate(?array $package, string $normalKey, string $agentKey, bool $isAgent): ?float
    {
        if (!$package) {
            return null;
        }
        if ($isAgent && isset($package[$agentKey]) && $package[$agentKey] !== '' && is_numeric($package[$agentKey])) {
            return (float) $package[$agentKey];
        }
        if (isset($package[$normalKey]) && $package[$normalKey] !== '' && is_numeric($package[$normalKey])) {
            return (float) $package[$normalKey];
        }

        return null;
    }

    private static function isEntryAvailable(array $entry, bool $isAgent = false): bool
    {
        if (array_key_exists('is_available', $entry) && $entry['is_available'] === false) {
            return false;
        }

        return !empty($entry) && self::entryHasEnteredPrice($entry, $isAgent);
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
        ?string $roomType = null,
        bool $isAgent = false
    ): array {
        $pricing = is_array($hotel->pricing_settings) ? $hotel->pricing_settings : [];
        $availability = is_array($hotel->availability) ? $hotel->availability : [];
        $basePrice = ($isAgent && $hotel->agent_price !== null && (float) $hotel->agent_price > 0)
            ? (float) $hotel->agent_price
            : (float) $hotel->price;
        $priceType = ($pricing['price_type'] ?? 'fixed') === 'by_person' ? 'by_person' : 'fixed';

        $roomRate = $basePrice;
        $customRoomMatched = false;
        $resolvedRoomTypes = \App\Models\MasterDataItem::resolveHotelRooms(is_array($hotel->room_types) ? $hotel->room_types : []);
        if ($roomType && !empty($resolvedRoomTypes)) {
            foreach ($resolvedRoomTypes as $rt) {
                $title = trim((string) ($rt['title'] ?? $rt['name'] ?? ''));
                if ($title !== '' && strcasecmp($title, trim($roomType)) === 0) {
                    $rtAgent = $isAgent && isset($rt['agent_price']) && $rt['agent_price'] !== '' && (float) $rt['agent_price'] > 0
                        ? (float) $rt['agent_price']
                        : null;
                    $rtNormal = isset($rt['price']) && $rt['price'] !== '' ? (float) $rt['price'] : null;
                    $picked = $rtAgent ?? $rtNormal;
                    if ($picked !== null) {
                        $roomRate = $picked;
                        $customRoomMatched = true;
                        break;
                    }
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
        $nightSubtotals = [];
        $unavailable = false;

        for ($n = 0; $n < $nights; $n++) {
            $ymd = $startDate ? $startDate->copy()->addDays($n)->format('Y-m-d') : null;
            $entry = ($ymd && isset($availability[$ymd]) && is_array($availability[$ymd])) ? $availability[$ymd] : [];

            if (!self::isEntryAvailable($entry, $isAgent)) {
                $unavailable = true;
            }

            $adultOverride = self::resolveAdultOverride($entry, $isAgent);
            $c25Override = self::resolveDateChildRate($entry, 'child_2_5_price', 'child_price', 'agent_child_2_5_price', $isAgent);
            $c611Override = self::resolveDateChildRate($entry, 'child_6_11_price', null, 'agent_child_6_11_price', $isAgent);
            $infantOverride = self::resolveDateChildRate($entry, 'infant_price', null, 'agent_infant_price', $isAgent);

            if ($usePersonMode) {
                $nightSub = ($adults * ($adultOverride ?? $defAdult))
                    + ($children25 * ($c25Override ?? $defC25))
                    + ($children611 * ($c611Override ?? $defC611))
                    + ($infants * ($infantOverride ?? $defInfant));
            } else {
                $nightSub = ($adultOverride ?? $defaultRate) * max(1, $rooms);
            }

            $subtotal += $nightSub;
            $nightSubtotals[] = $nightSub;
        }

        $settings = SiteSetting::getModuleSettings('hotels');
        $firstNightEntry = ($startDate && isset($availability[$startDate->format('Y-m-d')]) && is_array($availability[$startDate->format('Y-m-d')]))
            ? $availability[$startDate->format('Y-m-d')]
            : [];
        $discountInfo = self::calculateAdultDiscount($subtotal, $adults, $firstNightEntry, $pricing);
        $subtotalAfterDiscount = max(0.0, round($subtotal - $discountInfo['amount'], 2));

        $discountRatio = $subtotal > 0 ? ($subtotalAfterDiscount / $subtotal) : 1.0;
        $taxAmount = 0.0;
        $roomDivisor = max(1, $rooms);
        foreach ($nightSubtotals as $nightSub) {
            $discountedNightSub = $nightSub * $discountRatio;
            $nightRoomTariff = $discountedNightSub / $roomDivisor;
            $nightTaxPercent = SiteSetting::resolveHotelTaxPercent($nightRoomTariff, $settings);
            $taxAmount += $discountedNightSub * ($nightTaxPercent / 100);
        }
        $taxAmount = round($taxAmount, 2);
        $taxPercent = $subtotalAfterDiscount > 0
            ? round(($taxAmount / $subtotalAfterDiscount) * 100, 2)
            : SiteSetting::resolveHotelTaxPercent($usePersonMode ? $defAdult : $defaultRate, $settings);
        $totalAmount = round($subtotalAfterDiscount + $taxAmount, 2);

        return [
            'available' => !$unavailable,
            'nights' => $nights,
            'discount_amount' => $discountInfo['amount'],
            'discount_rule' => $discountInfo['rule'],
            'subtotal' => round($subtotalAfterDiscount, 2),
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
        int $infants = 0,
        ?string $packageName = null,
        bool $isAgent = false
    ): array {
        $pricing = is_array($tour->pricing_settings) ? $tour->pricing_settings : [];
        $availability = is_array($tour->availability) ? $tour->availability : [];
        $fallbackPrice = ($isAgent && $tour->agent_price !== null && (float) $tour->agent_price > 0)
            ? (float) $tour->agent_price
            : (float) $tour->price;
        $priceType = ($pricing['price_type'] ?? 'by_person') === 'fixed' ? 'fixed' : 'by_person';

        $matchedPackage = null;
        if ($packageName !== null && trim($packageName) !== '' && is_array($tour->packages)) {
            $needle = trim($packageName);
            foreach ($tour->packages as $pkg) {
                $pkgTitle = trim((string) ($pkg['name'] ?? ''));
                if ($pkgTitle !== '' && strcasecmp($pkgTitle, $needle) === 0) {
                    $matchedPackage = $pkg;
                    break;
                }
            }
        }

        $entry = ($travelYmd && isset($availability[$travelYmd]) && is_array($availability[$travelYmd])) ? $availability[$travelYmd] : [];

        if ($priceType === 'fixed') {
            $overrideFixed = self::resolveAdultOverride($entry, $isAgent);
            $fixedPrice = isset($pricing['fixed_price']) && $pricing['fixed_price'] !== '' ? (float) $pricing['fixed_price'] : $fallbackPrice;
            $pkgFixed = self::resolvePackageRate($matchedPackage, 'adult_price', 'agent_adult_price', $isAgent);
            $subtotal = $pkgFixed ?? ($overrideFixed ?? $fixedPrice);
        } else {
            $legacyChild = isset($pricing['child_price']) && $pricing['child_price'] !== '' ? (float) $pricing['child_price'] : 0.0;
            $defAdult = isset($pricing['adult_price']) && $pricing['adult_price'] !== '' ? (float) $pricing['adult_price'] : $fallbackPrice;
            $defC25 = isset($pricing['child_2_5_price']) && $pricing['child_2_5_price'] !== '' ? (float) $pricing['child_2_5_price'] : $legacyChild;
            $defC611 = isset($pricing['child_6_11_price']) && $pricing['child_6_11_price'] !== '' ? (float) $pricing['child_6_11_price'] : $legacyChild;
            $defInfant = isset($pricing['infant_price']) && $pricing['infant_price'] !== '' ? (float) $pricing['infant_price'] : 0.0;

            $aRate = self::resolvePackageRate($matchedPackage, 'adult_price', 'agent_adult_price', $isAgent)
                ?? (self::resolveAdultOverride($entry, $isAgent) ?? $defAdult);

            $c1Rate = self::resolvePackageRate($matchedPackage, 'child_2_5_price', 'agent_child_2_5_price', $isAgent)
                ?? (self::resolveDateChildRate($entry, 'child_2_5_price', 'child_price', 'agent_child_2_5_price', $isAgent) ?? $defC25);

            $c2Rate = self::resolvePackageRate($matchedPackage, 'child_6_11_price', 'agent_child_6_11_price', $isAgent)
                ?? (self::resolveDateChildRate($entry, 'child_6_11_price', null, 'agent_child_6_11_price', $isAgent) ?? $defC611);

            $iRate = self::resolvePackageRate($matchedPackage, 'infant_price', 'agent_infant_price', $isAgent)
                ?? (self::resolveDateChildRate($entry, 'infant_price', null, 'agent_infant_price', $isAgent) ?? $defInfant);

            $subtotal = ($adults * $aRate) + ($children25 * $c1Rate) + ($children611 * $c2Rate) + ($infants * $iRate);
        }

        $available = self::isEntryAvailable($entry, $isAgent);
        $discountInfo = self::calculateAdultDiscount($subtotal, $adults, $entry, $pricing);
        $subtotalAfterDiscount = max(0.0, round($subtotal - $discountInfo['amount'], 2));

        $settings = SiteSetting::getModuleSettings('tours');
        $taxPercent = max(0.0, (float) ($settings['tax_percent'] ?? 0));
        $taxAmount = round($subtotalAfterDiscount * ($taxPercent / 100), 2);
        $totalAmount = round($subtotalAfterDiscount + $taxAmount, 2);

        return [
            'available' => $available,
            'discount_amount' => $discountInfo['amount'],
            'discount_rule' => $discountInfo['rule'],
            'subtotal' => round($subtotalAfterDiscount, 2),
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Resolve day-wise or default adult-count discount tier for a booking subtotal.
     */
    public static function calculateAdultDiscount(float $subtotal, int $adults, array $dayEntry = [], array $pricingSettings = []): array
    {
        if ($subtotal <= 0 || $adults < 1) {
            return ['amount' => 0.0, 'rule' => null];
        }

        $dayRules = isset($dayEntry['adult_discounts']) && is_array($dayEntry['adult_discounts'])
            ? $dayEntry['adult_discounts']
            : [];
        $defaultRules = isset($pricingSettings['adult_discounts']) && is_array($pricingSettings['adult_discounts'])
            ? $pricingSettings['adult_discounts']
            : [];

        $rules = !empty($dayRules) ? $dayRules : $defaultRules;
        if (empty($rules)) {
            return ['amount' => 0.0, 'rule' => null];
        }

        $matched = null;
        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            $minAdults = isset($rule['min_adults']) ? (int) $rule['min_adults'] : 0;
            $value = isset($rule['discount_value']) ? (float) $rule['discount_value'] : 0.0;
            if ($minAdults < 1 || $value <= 0 || $adults < $minAdults) {
                continue;
            }
            if ($matched === null || $minAdults >= (int) $matched['min_adults']) {
                $matched = [
                    'min_adults' => $minAdults,
                    'discount_type' => in_array(($rule['discount_type'] ?? 'fixed'), ['fixed', 'per_adult', 'percent'], true)
                        ? (string) $rule['discount_type']
                        : 'fixed',
                    'discount_value' => $value,
                ];
            }
        }

        if ($matched === null) {
            return ['amount' => 0.0, 'rule' => null];
        }

        $amount = match ($matched['discount_type']) {
            'percent' => $subtotal * (min(100.0, $matched['discount_value']) / 100.0),
            'per_adult' => $adults * $matched['discount_value'],
            default => $matched['discount_value'],
        };

        $amount = round(min($subtotal, max(0.0, $amount)), 2);

        return [
            'amount' => $amount,
            'rule' => $matched,
        ];
    }
}
