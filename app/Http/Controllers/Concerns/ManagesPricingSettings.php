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
        ];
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

        return [
            'price_type' => $priceType,
            'disable_adult_booking' => filter_var($raw['disable_adult_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_child_booking' => filter_var($raw['disable_child_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_infant_booking' => filter_var($raw['disable_infant_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_adult_name_required' => filter_var($raw['disable_adult_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_children_name_required' => filter_var($raw['disable_children_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_infant_name_required' => filter_var($raw['disable_infant_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * Derive the stored base price from the first available adult price in the calendar availability map.
     */
    protected function deriveBasePriceFromAvailability(array $availability, $existingPrice = 0, $explicitPrice = null): float
    {
        $resolveEffective = static function (array $entry): ?float {
            foreach (['discount_adult_price', 'adult_price'] as $key) {
                $val = $entry[$key] ?? null;
                if ($val !== null && $val !== '' && is_numeric($val) && (float) $val > 0) {
                    return (float) $val;
                }
            }
            return null;
        };

        if (!empty($availability)) {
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
        }

        if ($explicitPrice !== null && $explicitPrice !== '') {
            return (float) $explicitPrice;
        }

        return (float) ($existingPrice ?? 0);
    }
}
