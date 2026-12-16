<?php

namespace App\Http\Controllers\Concerns;

use App\Models\MasterDataItem;
use Illuminate\Http\Request;

trait NormalizesLocationData
{
    /**
     * Validation rules for Country -> Destination (city) -> multi-select Location -> State fields.
     */
    protected function locationValidationRules(
        bool $requireLocation,
        bool $requireCity = false,
        bool $requireState = false
    ): array {
        return [
            'country' => ($requireLocation ? 'required' : 'nullable') . '|string|max:255',
            'city' => ($requireCity ? 'required' : 'nullable') . '|string|max:255',
            'state' => ($requireState ? 'required' : 'nullable') . '|string|max:255',
            'location' => [
                $requireLocation ? 'required' : 'nullable',
                function (string $attribute, mixed $value, \Closure $fail) use ($requireLocation) {
                    $parsed = MasterDataItem::parseLocations($value);
                    if ($requireLocation && empty($parsed)) {
                        $fail('Please select at least one location.');
                        return;
                    }
                    foreach ($parsed as $loc) {
                        if (mb_strlen($loc) > 255) {
                            $fail('Each selected location may not exceed 255 characters.');
                            return;
                        }
                    }
                },
            ],
        ];
    }

    /**
     * Normalize multi-select location[] array or comma-separated string into a comma-separated string.
     */
    protected function extractNormalizedLocation(Request $request, ?string $existingLocation = null): string
    {
        if ($request->boolean('location_submitted') || $request->has('location')) {
            $parsed = MasterDataItem::parseLocations($request->input('location'));
            return implode(', ', $parsed);
        }

        return (string) ($existingLocation ?? '');
    }
}
