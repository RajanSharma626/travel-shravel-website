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
        if (!is_array($raw) || empty($raw)) {
            return is_array($existing) ? $existing : [];
        }

        $priceType = ($raw['price_type'] ?? 'by_person') === 'fixed' ? 'fixed' : 'by_person';

        return [
            'price_type' => $priceType,
            'fixed_price' => isset($raw['fixed_price']) && $raw['fixed_price'] !== '' ? (float) $raw['fixed_price'] : null,
            'adult_price' => isset($raw['adult_price']) && $raw['adult_price'] !== '' ? (float) $raw['adult_price'] : null,
            'child_2_5_price' => isset($raw['child_2_5_price']) && $raw['child_2_5_price'] !== '' ? (float) $raw['child_2_5_price'] : null,
            'child_6_11_price' => isset($raw['child_6_11_price']) && $raw['child_6_11_price'] !== '' ? (float) $raw['child_6_11_price'] : null,
            'infant_price' => isset($raw['infant_price']) && $raw['infant_price'] !== '' ? (float) $raw['infant_price'] : null,
            'disable_adult_booking' => filter_var($raw['disable_adult_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_child_booking' => filter_var($raw['disable_child_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_infant_booking' => filter_var($raw['disable_infant_booking'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_adult_name_required' => filter_var($raw['disable_adult_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_children_name_required' => filter_var($raw['disable_children_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'disable_infant_name_required' => filter_var($raw['disable_infant_name_required'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    protected function deriveBasePriceFromPricing(array $pricingSettings, $explicitPrice = null, $existingPrice = 0, bool $resetWhenCleared = false): float
    {
        $derived = ($pricingSettings['price_type'] ?? 'by_person') === 'fixed'
            ? ($pricingSettings['fixed_price'] ?? null)
            : ($pricingSettings['adult_price'] ?? null);

        if ($derived !== null) {
            return (float) $derived;
        }

        if ($explicitPrice !== null && $explicitPrice !== '') {
            return (float) $explicitPrice;
        }

        if ($resetWhenCleared) {
            return 0.0;
        }

        return (float) ($existingPrice ?? 0);
    }
}
