<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterDataItem;
use Illuminate\Http\Request;

class AdminMasterDataController extends Controller
{
    public const CATEGORIES = [
        'tour_types' => [
            'label' => 'Tour Types',
            'placeholder' => 'e.g. Honeymoon, Adventure, Family Holidays',
            'code_label' => 'Short Code / Tag',
            'code_placeholder' => 'e.g. HNM',
        ],
        'destinations' => [
            'label' => 'Destinations',
            'placeholder' => 'e.g. Srinagar, Gulmarg, Leh Ladakh',
            'code_label' => 'State / Region',
            'code_placeholder' => 'e.g. Jammu & Kashmir',
        ],
    ];

    public function index(Request $request, ?string $moduleScope = null)
    {
        $this->seedDefaultsIfEmpty();

        $allowedScopes = ['hotels', 'tours', 'destinations'];
        $moduleScope = in_array($moduleScope, $allowedScopes, true)
            ? $moduleScope
            : (in_array($request->query('module_scope'), $allowedScopes, true) ? $request->query('module_scope') : null);

        $categories = self::CATEGORIES;
        if ($moduleScope === 'destinations' || $moduleScope === 'hotels') {
            $categories = array_intersect_key($categories, array_flip(['destinations']));
        } else {
            // Move Destinations out of Master Data (and Tours Master DB) into its own section
            $categories = array_intersect_key($categories, array_flip(['tour_types']));
        }

        $firstCat = array_key_first($categories) ?? 'tour_types';
        $requestedTab = $request->query('tab', $firstCat);
        $activeTab = array_key_exists($requestedTab, $categories) ? $requestedTab : $firstCat;

        $itemsByCategory = MasterDataItem::orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy('category');

        return view('admin.master-data.index', compact('categories', 'activeTab', 'itemsByCategory', 'moduleScope'));
    }

    public function cities(Request $request)
    {
        $country = trim((string) $request->query('country', ''));
        if ($country === '') {
            return response()->json(['cities' => []]);
        }

        $indexPath = storage_path('app/geo/country_index.json');
        if (!is_file($indexPath)) {
            return response()->json(['cities' => []]);
        }

        $index = json_decode((string) file_get_contents($indexPath), true);
        $iso = is_array($index) ? ($index[mb_strtolower($country)] ?? null) : null;

        if (!$iso || !preg_match('/^[A-Z]{2}$/', (string) $iso)) {
            return response()->json(['cities' => []]);
        }

        $citiesPath = storage_path("app/geo/cities/{$iso}.json");
        if (!is_file($citiesPath)) {
            return response()->json(['cities' => []]);
        }

        $cities = json_decode((string) file_get_contents($citiesPath), true);

        return response()->json([
            'cities' => is_array($cities) ? $cities : [],
        ]);
    }

    public function store(Request $request)
    {
        $validCategories = implode(',', array_keys(self::CATEGORIES));

        $validated = $request->validate([
            'category' => "required|string|in:{$validCategories}",
            'name' => 'required|string|max:120',
            'code' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:120',
            'locations' => 'nullable|array',
            'locations.*' => 'nullable|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);

        $maxOrder = (int) MasterDataItem::where('category', $validated['category'])->max('sort_order');

        $isDestination = $validated['category'] === 'destinations';
        $country = trim((string) ($validated['country'] ?? ''));
        $locations = $this->normalizeLocations($request->input('locations', []));

        MasterDataItem::create([
            'category' => $validated['category'],
            'name' => trim($validated['name']),
            'code' => $isDestination ? ($country ?: null) : (trim((string) ($validated['code'] ?? '')) ?: null),
            'meta' => $isDestination ? [
                'country' => $country ?: null,
                'locations' => $locations,
            ] : null,
            'sort_order' => $maxOrder + 1,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return $this->redirectAfterMutation($request, $validated['category'])
            ->with('success', self::CATEGORIES[$validated['category']]['label'] . ' item added successfully.');
    }

    public function update(Request $request, $id)
    {
        $item = MasterDataItem::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:120',
            'locations' => 'nullable|array',
            'locations.*' => 'nullable|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);

        $isDestination = $item->category === 'destinations';
        $country = trim((string) ($validated['country'] ?? ''));
        $locations = $this->normalizeLocations($request->input('locations', []));

        $item->update([
            'name' => trim($validated['name']),
            'code' => $isDestination ? ($country ?: null) : (trim((string) ($validated['code'] ?? '')) ?: null),
            'meta' => $isDestination ? [
                'country' => $country ?: null,
                'locations' => $locations,
            ] : $item->meta,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $item->is_active,
        ]);

        return $this->redirectAfterMutation($request, $item->category)
            ->with('success', 'Master data item updated successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $item = MasterDataItem::findOrFail($id);
        $category = $item->category;
        $item->delete();

        return $this->redirectAfterMutation($request, $category)
            ->with('success', 'Master data item removed successfully.');
    }

    private function redirectAfterMutation(Request $request, string $category)
    {
        $moduleScope = $request->input('module_scope');
        if ($moduleScope === 'destinations') {
            return redirect()->route('admin.destinations.index');
        }
        if ($moduleScope === 'hotels') {
            return redirect()->route('admin.hotels.master-db', ['tab' => $category]);
        }
        if ($moduleScope === 'tours') {
            return redirect()->route('admin.tours.master-db', ['tab' => $category]);
        }

        return redirect()->route('admin.master-data.index', ['tab' => $category]);
    }

    private function normalizeLocations($rawLocations): array
    {
        if (!is_array($rawLocations)) {
            return [];
        }

        $seen = [];
        $result = [];
        foreach ($rawLocations as $loc) {
            $cleaned = trim((string) $loc);
            if ($cleaned === '') {
                continue;
            }
            $key = mb_strtolower($cleaned);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $cleaned;
            }
        }

        return $result;
    }

    private function seedDefaultsIfEmpty(): void
    {
        if (MasterDataItem::exists()) {
            return;
        }

        $defaults = [
            'tour_types' => [
                ['name' => 'Honeymoon', 'code' => 'HNM'],
                ['name' => 'Family Holidays', 'code' => 'FAM'],
                ['name' => 'Adventure', 'code' => 'ADV'],
                ['name' => 'Group Tour', 'code' => 'GRP'],
                ['name' => 'Luxury', 'code' => 'LUX'],
                ['name' => 'Pilgrimage', 'code' => 'PLG'],
            ],
            'destinations' => [
                [
                    'name' => 'Kashmir',
                    'code' => 'India',
                    'meta' => ['country' => 'India', 'locations' => ['Srinagar', 'Gulmarg', 'Pahalgam', 'Sonamarg']],
                ],
                [
                    'name' => 'Ladakh',
                    'code' => 'India',
                    'meta' => ['country' => 'India', 'locations' => ['Leh', 'Nubra Valley', 'Pangong Lake']],
                ],
                [
                    'name' => 'Himachal Pradesh',
                    'code' => 'India',
                    'meta' => ['country' => 'India', 'locations' => ['Shimla', 'Manali', 'Dharamshala']],
                ],
            ],
        ];

        $now = now();
        $rows = [];
        foreach ($defaults as $category => $entries) {
            foreach ($entries as $idx => $entry) {
                $rows[] = [
                    'category' => $category,
                    'name' => $entry['name'],
                    'code' => $entry['code'],
                    'meta' => isset($entry['meta']) ? json_encode($entry['meta']) : null,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        MasterDataItem::insert($rows);
    }
}
