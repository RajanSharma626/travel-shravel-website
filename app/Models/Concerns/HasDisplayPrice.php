<?php

namespace App\Models\Concerns;

trait HasDisplayPrice
{
    /**
     * Resolve the effective adult price from an availability entry,
     * preferring positive discount_adult_price over adult_price.
     */
    protected static function resolveEntryEffectiveAdultPrice(array $entry): ?float
    {
        foreach (['discount_adult_price', 'adult_price'] as $key) {
            $val = $entry[$key] ?? null;
            if ($val !== null && $val !== '' && is_numeric($val) && (float) $val > 0) {
                return (float) $val;
            }
        }

        return null;
    }

    /**
     * Resolve the display price from the first available upcoming effective adult price in availability,
     * falling back to the earliest entered effective adult price or stored base price.
     */
    public function getDisplayPriceAttribute(): float
    {
        $availability = is_array($this->availability ?? null) ? $this->availability : [];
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
                $effective = static::resolveEntryEffectiveAdultPrice($entry);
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
                $effective = static::resolveEntryEffectiveAdultPrice($entry);
                if ($effective !== null) {
                    return $effective;
                }
            }
        }

        return (float) ($this->price ?? 0);
    }
}
