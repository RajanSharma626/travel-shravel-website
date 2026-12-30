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
     * Load active hotel room types from MasterDataItem.
     */
    public static function activeRoomTypes(): array
    {
        try {
            return static::where('category', 'room_types')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(function ($row) {
                    $meta = is_array($row->meta) ? $row->meta : [];
                    $gallery = is_array($meta['gallery'] ?? null)
                        ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $meta['gallery'])))
                        : [];
                    $price = isset($meta['price']) && $meta['price'] !== '' && is_numeric($meta['price'])
                        ? round((float) $meta['price'], 2)
                        : null;
                    $agentPrice = isset($meta['agent_price']) && $meta['agent_price'] !== '' && is_numeric($meta['agent_price'])
                        ? round((float) $meta['agent_price'], 2)
                        : null;

                    return [
                        'id' => $row->id,
                        'name' => trim((string) $row->name),
                        'price' => $price,
                        'agent_price' => $agentPrice,
                        'capacity' => trim((string) ($meta['capacity'] ?? $row->code ?? '')),
                        'description' => trim((string) ($meta['description'] ?? '')),
                        'gallery' => $gallery,
                        'primary_image' => $gallery[0] ?? '',
                    ];
                })
                ->filter(fn ($row) => $row['name'] !== '')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Resolve a hotel's stored room_types array against live Room Types data.
     */
    public static function resolveHotelRooms(?array $storedRooms): array
    {
        if (!is_array($storedRooms) || empty($storedRooms)) {
            return [];
        }

        $activeRooms = self::activeRoomTypes();
        $byId = [];
        $byName = [];
        foreach ($activeRooms as $rt) {
            $byId[(int) $rt['id']] = $rt;
            $byName[mb_strtolower($rt['name'])] = $rt;
        }

        $resolved = [];
        foreach ($storedRooms as $room) {
            if (is_string($room)) {
                $rName = trim($room);
                if ($rName === '') {
                    continue;
                }
                $live = $byName[mb_strtolower($rName)] ?? null;
                $resolved[] = $live ? [
                    'room_type_id' => $live['id'],
                    'name' => $live['name'],
                    'price' => $live['price'],
                    'agent_price' => $live['agent_price'],
                    'capacity' => $live['capacity'],
                    'description' => $live['description'],
                    'image' => $live['primary_image'] ?: null,
                    'gallery' => $live['gallery'],
                ] : ['name' => $rName];
                continue;
            }

            if (!is_array($room)) {
                continue;
            }

            $rtId = isset($room['room_type_id']) && $room['room_type_id'] !== '' ? (int) $room['room_type_id'] : null;
            $rName = trim((string) ($room['name'] ?? ''));
            $live = ($rtId && isset($byId[$rtId]))
                ? $byId[$rtId]
                : ($rName !== '' ? ($byName[mb_strtolower($rName)] ?? null) : null);

            if ($live) {
                $resolved[] = [
                    'room_type_id' => $live['id'],
                    'name' => $live['name'],
                    'price' => $live['price'] !== null ? $live['price'] : (isset($room['price']) && $room['price'] !== '' ? (float) $room['price'] : null),
                    'agent_price' => $live['agent_price'] !== null ? $live['agent_price'] : (isset($room['agent_price']) && $room['agent_price'] !== '' ? (float) $room['agent_price'] : null),
                    'capacity' => $live['capacity'] !== '' ? $live['capacity'] : trim((string) ($room['capacity'] ?? '2 Adults')),
                    'description' => $live['description'] !== '' ? $live['description'] : trim((string) ($room['description'] ?? '')),
                    'image' => $live['primary_image'] ?: ($room['image'] ?? null),
                    'gallery' => !empty($live['gallery']) ? $live['gallery'] : (is_array($room['gallery'] ?? null) ? $room['gallery'] : []),
                ];
            } else {
                $resolved[] = $room;
            }
        }

        return $resolved;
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
