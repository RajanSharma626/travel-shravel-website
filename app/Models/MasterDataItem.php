<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterDataItem extends Model
{
    protected $fillable = [
        'category',
        'name',
        'code',
        'meta',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Load active destination records (Country -> Destination -> Locations) from MasterDataItem.
     */
    public static function activeDestinations(bool $withFallback = false): array
    {
        $destinations = [];

        try {
            $rows = static::where('category', 'destinations')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            foreach ($rows as $row) {
                $meta = is_array($row->meta) ? $row->meta : [];
                $country = trim((string) ($meta['country'] ?? $row->code ?? ''));
                $city = trim((string) $row->name);
                $locations = is_array($meta['locations'] ?? null)
                    ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $meta['locations'])))
                    : [];

                if ($city !== '') {
                    $destinations[] = [
                        'country' => $country ?: 'India',
                        'city' => $city,
                        'locations' => $locations,
                    ];
                }
            }
        } catch (\Throwable $e) {
            $destinations = [];
        }

        if ($withFallback && empty($destinations)) {
            $destinations = [
                ['country' => 'India', 'city' => 'Srinagar', 'locations' => ['Dal Lake', 'Mughal Gardens', 'Gulmarg', 'Pahalgam', 'Sonamarg']],
                ['country' => 'India', 'city' => 'Manali', 'locations' => ['Near Mall Road', 'Old Manali', 'Solang Valley']],
                ['country' => 'India', 'city' => 'Leh', 'locations' => ['Main Bazaar', 'Nubra Valley', 'Pangong Lake']],
            ];
        }

        return $destinations;
    }

    /**
     * Parse an array, JSON array string, or comma-separated string of locations into a unique list.
     */
    public static function parseLocations(mixed $value): array
    {
        if (is_array($value)) {
            $parts = $value;
        } else {
            $raw = trim((string) ($value ?? ''));
            if ($raw === '') {
                return [];
            }
            $decoded = str_starts_with($raw, '[') ? json_decode($raw, true) : null;
            $parts = is_array($decoded) ? $decoded : explode(',', $raw);
        }

        $cleaned = [];
        $seen = [];
        foreach ($parts as $item) {
            $label = trim((string) $item);
            if ($label === '') {
                continue;
            }
            $key = mb_strtolower($label);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $cleaned[] = $label;
            }
        }

        return $cleaned;
    }
}
