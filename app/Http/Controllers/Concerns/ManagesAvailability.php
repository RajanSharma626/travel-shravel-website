<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ManagesAvailability
{
    protected function availabilityValidationRules(): array
    {
        return [
            'availability_json' => 'nullable|string',
        ];
    }

    protected function extractNormalizedAvailability(Request $request, ?array $existing = null): array
    {
        if (!$request->has('availability_json')) {
            return is_array($existing) ? $existing : [];
        }

        $rawJson = trim((string) $request->input('availability_json', ''));
        if ($rawJson === '') {
            return [];
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            return is_array($existing) ? $existing : [];
        }

        $today = date('Y-m-d');
        $normalized = [];
        if (is_array($existing)) {
            foreach ($existing as $existingDate => $existingEntry) {
                if (is_string($existingDate) && $existingDate < $today && is_array($existingEntry)) {
                    $normalized[$existingDate] = $existingEntry;
                }
            }
        }

        foreach ($decoded as $dateKey => $entry) {
            if (!is_string($dateKey) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateKey, $m)) {
                continue;
            }
            if ($dateKey < $today || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || !is_array($entry)) {
                continue;
            }

            $normalizePrice = static function ($value): ?float {
                if ($value === null || $value === '') {
                    return null;
                }
                if (!is_numeric($value)) {
                    return null;
                }
                return max(0.0, (float) $value);
            };

            $normalizeAdultDiscounts = static function ($rawRules): array {
                if (!is_array($rawRules)) {
                    return [];
                }
                $byMin = [];
                foreach ($rawRules as $rule) {
                    if (!is_array($rule)) {
                        continue;
                    }
                    $minRaw = $rule['min_adults'] ?? null;
                    $valRaw = $rule['discount_value'] ?? null;
                    if ($minRaw === null || $minRaw === '' || !is_numeric($minRaw)) {
                        continue;
                    }
                    if ($valRaw === null || $valRaw === '' || !is_numeric($valRaw)) {
                        continue;
                    }
                    $minAdults = (int) $minRaw;
                    $val = round((float) $valRaw, 2);
                    if ($minAdults < 1 || $val <= 0) {
                        continue;
                    }
                    $type = in_array(($rule['discount_type'] ?? 'fixed'), ['fixed', 'per_adult', 'percent'], true)
                        ? (string) $rule['discount_type']
                        : 'fixed';
                    if ($type === 'percent') {
                        $val = min(100.0, $val);
                    }
                    $byMin[$minAdults] = [
                        'min_adults' => $minAdults,
                        'discount_type' => $type,
                        'discount_value' => $val,
                    ];
                }
                ksort($byMin);
                return array_values($byMin);
            };

            $normalizedEntry = [
                'is_available' => array_key_exists('is_available', $entry)
                    ? filter_var($entry['is_available'], FILTER_VALIDATE_BOOLEAN)
                    : true,
                'adult_price' => $normalizePrice($entry['adult_price'] ?? null),
                'discount_adult_price' => $normalizePrice($entry['discount_adult_price'] ?? null),
                'child_2_5_price' => $normalizePrice($entry['child_2_5_price'] ?? null),
                'child_6_11_price' => $normalizePrice($entry['child_6_11_price'] ?? null),
                'infant_price' => $normalizePrice($entry['infant_price'] ?? null),
                'agent_adult_price' => $normalizePrice($entry['agent_adult_price'] ?? null),
                'agent_discount_adult_price' => $normalizePrice($entry['agent_discount_adult_price'] ?? null),
                'agent_child_2_5_price' => $normalizePrice($entry['agent_child_2_5_price'] ?? null),
                'agent_child_6_11_price' => $normalizePrice($entry['agent_child_6_11_price'] ?? null),
                'agent_infant_price' => $normalizePrice($entry['agent_infant_price'] ?? null),
            ];

            $dayDiscounts = $normalizeAdultDiscounts($entry['adult_discounts'] ?? []);
            if (!empty($dayDiscounts)) {
                $normalizedEntry['adult_discounts'] = $dayDiscounts;
            }

            $normalized[$dateKey] = $normalizedEntry;
        }

        ksort($normalized);

        return $normalized;
    }
}
