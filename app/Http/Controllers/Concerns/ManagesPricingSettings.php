<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ManagesPricingSettings
{
    protected function pricingSettingsValidationRules(): array
    {
        return [
            'pricing_settings' => 'nullable|array',
            'pricing_settings.price_type' => 'nullable|in:by_person,fixed',
            'pricing_settings.fixed_price' => 'nullable|numeric|min:0',
            'pricing_settings.adult_price' => 'nullable|numeric|min:0',
            'pricing_settings.child_2_5_price' => 'nullable|numeric|min:0',
            'pricing_settings.child_6_11_price' => 'nullable|numeric|min:0',
            'pricing_settings.infant_price' => 'nullable|numeric|min:0',
            'pricing_settings.adult_discounts' => 'nullable|array',
            'pricing_settings.adult_discounts.*.min_adults' => 'nullable|integer|min:1|max:500',
            'pricing_settings.adult_discounts.*.discount_type' => 'nullable|in:fixed,per_adult,percent',
            'pricing_settings.adult_discounts.*.discount_value' => 'nullable|numeric|min:0',
        ];
    }

    /**
     * Normalize adult-count discount rules sorted ascending by minimum adults.
     */
    protected function normalizeAdultDiscountRules(mixed $rawRules): array
    {
        if (!is_array($rawRules)) {
            return [];
        }

        $byMinAdults = [];
        foreach ($rawRules as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            $minAdultsRaw = $rule['min_adults'] ?? null;
            $valueRaw = $rule['discount_value'] ?? null;
            if ($minAdultsRaw === null || $minAdultsRaw === '' || !is_numeric($minAdultsRaw)) {
                continue;
            }
            if ($valueRaw === null || $valueRaw === '' || !is_numeric($valueRaw)) {
                continue;
            }
            $minAdults = (int) $minAdultsRaw;
            $discountValue = round((float) $valueRaw, 2);
            if ($minAdults < 1 || $discountValue <= 0) {
                continue;
            }
            $discountType = in_array(($rule['discount_type'] ?? 'fixed'), ['fixed', 'per_adult', 'percent'], true)
                ? (string) $rule['discount_type']
                : 'fixed';
            if ($discountType === 'percent') {
                $discountValue = min(100.0, $discountValue);
            }

            $byMinAdults[$minAdults] = [
                'min_adults' => $minAdults,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
            ];
        }

        ksort($byMinAdults);

        return array_values($byMinAdults);
    }

    protected function extractNormalizedPricingSettings(Request $request, ?array $existing = null): array
    {
        $raw = $request->input('pricing_settings', []);
        $existingArr = is_array($existing) ? $existing : [];
        if (!is_array($raw) || empty($raw)) {
            return $existingArr;
        }

        $priceType = ($raw['price_type'] ?? ($existingArr['price_type'] ?? 'by_person')) === 'fixed'
            ? 'fixed'
            : 'by_person';

        $adultDiscountsSubmitted = filter_var($raw['adult_discounts_submitted'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || array_key_exists('adult_discounts', $raw);
        $adultDiscounts = $adultDiscountsSubmitted
            ? $this->normalizeAdultDiscountRules($raw['adult_discounts'] ?? [])
            : $this->normalizeAdultDiscountRules($existingArr['adult_discounts'] ?? []);

        return [
            'price_type' => $priceType,
            'disable_adult_booking' => filter_var($raw['disable_adult_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_child_booking' => filter_var($raw['disable_child_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_infant_booking' => filter_var($raw['disable_infant_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_adult_name_required' => filter_var($raw['disable_adult_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_children_name_required' => filter_var($raw['disable_children_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_infant_name_required' => filter_var($raw['disable_infant_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'adult_discounts' => $adultDiscounts,
        ];
    }

    /**
     * Scan open calendar availability entries (upcoming dates first) for the first positive price matching $priceKeys.
     */
    private function scanAvailabilityPrice(array $availability, array $priceKeys): ?float
    {
        if (empty($availability)) {
            return null;
        }

        $resolveEffective = static function (array $entry) use ($priceKeys): ?float {
            foreach ($priceKeys as $key) {
                $val = $entry[$key] ?? null;
                if ($val !== null && $val !== '' && is_numeric($val) && (float) $val > 0) {
                    return (float) $val;
                }
            }
            return null;
        };

        ksort($availability);
        $today = date('Y-m-d');

        foreach ($availability as $dateKey => $entry) {
            if (!is_string($dateKey) || $dateKey < $today || !is_array($entry)) {
                continue;
            }
            if (($entry['is_available'] ?? true) === false) {
                continue;
            }
            $effective = $resolveEffective($entry);
            if ($effective !== null) {
                return $effective;
            }
        }

        foreach ($availability as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            if (($entry['is_available'] ?? true) === false) {
                continue;
            }
            $effective = $resolveEffective($entry);
            if ($effective !== null) {
                return $effective;
            }
        }

        return null;
    }

    /**
     * Derive the stored base price from the first available adult price in the calendar availability map.
     */
    protected function deriveBasePriceFromAvailability(array $availability, $existingPrice = 0, $explicitPrice = null): float
    {
        $found = $this->scanAvailabilityPrice($availability, ['discount_adult_price', 'adult_price']);
        if ($found !== null) {
            return $found;
        }

        if ($explicitPrice !== null && $explicitPrice !== '') {
            return (float) $explicitPrice;
        }

        return (float) ($existingPrice ?? 0);
    }

    /**
     * Derive the stored base agent price from the first available agent adult price in calendar availability.
     */
    protected function deriveAgentPriceFromAvailability(array $availability): ?float
    {
        return $this->scanAvailabilityPrice($availability, ['agent_discount_adult_price', 'agent_adult_price']);
    }
}
