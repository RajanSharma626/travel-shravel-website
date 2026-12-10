<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesAvailability;
use App\Http\Controllers\Concerns\ManagesPricingSettings;
use App\Http\Controllers\Concerns\NormalizesSeoData;
use App\Http\Controllers\Concerns\ResolvesGoogleMaps;
use App\Http\Controllers\Controller;
use App\Models\Tour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminTourController extends Controller
{
    use ManagesAvailability;
    use ManagesPricingSettings;
    use NormalizesSeoData;
    use ResolvesGoogleMaps;
    /**
     * Display a listing of tours.
     */
    public function index(Request $request)
    {
        $query = Tour::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $tours = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('admin.tours.index', compact('tours'));
    }

    /**
     * Show the form for creating a new tour.
     */
    public function create(Request $request)
    {
        $initialTab = $request->query('tab', 'general');
        return view('admin.tours.create', compact('initialTab'));
    }

    /**
     * Store a newly created tour in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->prepareTourData($request);
        $tour = Tour::create($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = $activeTab === 'preview';

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Tour Package saved successfully!'
                    : $this->stepSavedMessage($activeTab),
                'tour' => [
                    'id' => $tour->id,
                    'edit_url' => route('admin.tours.edit', $tour->id),
                    'update_url' => route('admin.tours.update', $tour->id),
                    'images' => $tour->images ?? [],
                    'primary_image' => $tour->primary_image,
                    'pricing_settings' => $tour->pricing_settings ?? [],
                    'availability' => $tour->availability ?? [],
                    'seo' => $tour->seo ?? [],
                ],
                'redirect_url' => $isFinal ? route('admin.tours.index') : null,
            ]);
        }

        return redirect()->route('admin.tours.index')->with('success', 'Tour Package created successfully!');
    }

    /**
     * Show the form for editing the specified tour.
     */
    public function edit(Request $request, $id)
    {
        $tour = Tour::findOrFail($id);
        $initialTab = $request->query('tab', 'general');
        return view('admin.tours.edit', compact('tour', 'initialTab'));
    }

    /**
     * Update the specified tour in storage.
     */
    public function update(Request $request, $id)
    {
        $tour = Tour::findOrFail($id);
        $validated = $this->prepareTourData($request, $tour);
        $tour->update($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = $activeTab === 'preview';

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Tour Package updated successfully!'
                    : $this->stepSavedMessage($activeTab),
                'tour' => [
                    'id' => $tour->id,
                    'edit_url' => route('admin.tours.edit', $tour->id),
                    'update_url' => route('admin.tours.update', $tour->id),
                    'images' => $tour->images ?? [],
                    'primary_image' => $tour->primary_image,
                    'pricing_settings' => $tour->pricing_settings ?? [],
                    'availability' => $tour->availability ?? [],
                    'seo' => $tour->seo ?? [],
                ],
                'redirect_url' => $isFinal ? route('admin.tours.index') : null,
            ]);
        }

        return redirect()->route('admin.tours.index')->with('success', 'Tour Package updated successfully!');
    }

    /**
     * Validate and normalize tour data for both full and step-wise saves.
     */
    private function prepareTourData(Request $request, ?Tour $existingTour = null): array
    {
        $isStepSave = $request->boolean('step_save');
        $activeTab = $request->input('active_tab', 'preview');
        $isPartialStep = $isStepSave && $activeTab !== 'preview';

        // Strip completely empty itinerary rows before validation
        $rawItinerary = $request->input('itinerary', []);
        $filteredItinerary = [];
        if (is_array($rawItinerary)) {
            foreach ($rawItinerary as $item) {
                $itemTitle = trim((string) ($item['title'] ?? ''));
                $itemContent = trim((string) ($item['content'] ?? ''));
                if ($itemTitle !== '' || $itemContent !== '') {
                    $filteredItinerary[] = [
                        'title' => $itemTitle,
                        'content' => $itemContent,
                    ];
                }
            }
        }
        $request->merge(['itinerary' => $filteredItinerary]);

        $requireGeneral = !$isPartialStep || $activeTab === 'general';
        $requireLocation = !$isPartialStep || $activeTab === 'location';

        $validated = $request->validate(array_merge([
            'title' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'price' => 'nullable|numeric|min:0',
            'location' => ($requireLocation ? 'required' : 'nullable') . '|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => ($requireLocation ? 'required' : 'nullable') . '|string|max:255',
            'duration_days' => ($requireGeneral ? 'required' : 'nullable') . '|integer|min:1',
            'duration_nights' => ($requireGeneral ? 'required' : 'nullable') . '|integer|min:0',
            'tour_type' => 'nullable|string|max:255',
            'group_size' => 'nullable|integer|min:1',
            'languages' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'highlights' => 'nullable|array',
            'inclusions' => 'nullable|array',
            'exclusions' => 'nullable|array',
            'itinerary' => 'nullable|array',
            'itinerary.*.title' => 'required_with:itinerary|string|max:255',
            'itinerary.*.content' => 'required_with:itinerary|string',
            'important_note' => 'nullable|string',
            'images' => 'nullable|array',
            'images.*' => 'nullable|string',
            'primary_image' => 'nullable|string',
            'map_url' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ], $this->pricingSettingsValidationRules(), $this->seoValidationRules(), $this->availabilityValidationRules()));

        // Ensure non-null column defaults during partial step saves
        $validated['title'] = $validated['title'] ?? $existingTour?->title ?? 'Untitled Tour Package';
        $validated['pricing_settings'] = $this->extractNormalizedPricingSettings($request, $existingTour?->pricing_settings);
        $validated['price'] = $this->deriveBasePriceFromPricing(
            $validated['pricing_settings'],
            $validated['price'] ?? null,
            $existingTour?->price ?? 0
        );
        $validated['location'] = $validated['location'] ?? $existingTour?->location ?? '';
        $validated['country'] = $validated['country'] ?? $existingTour?->country ?? 'India';
        $validated['duration_days'] = $validated['duration_days'] ?? $existingTour?->duration_days ?? 1;
        $validated['duration_nights'] = $validated['duration_nights'] ?? $existingTour?->duration_nights ?? 0;

        if (!empty($validated['map_url'])) {
            $resolved = $this->convertGoogleMapsToEmbed($validated['map_url']);
            if (!empty($resolved['embed_url'])) {
                $validated['map_url'] = $resolved['embed_url'];
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['is_featured'] = $request->has('is_featured');

        $validated['highlights'] = array_values(array_filter($request->input('highlights', [])));
        $validated['inclusions'] = array_values(array_filter($request->input('inclusions', [])));
        $validated['exclusions'] = array_values(array_filter($request->input('exclusions', [])));
        $validated['images'] = array_values(array_filter($request->input('images', [])));
        $validated['itinerary'] = $filteredItinerary;
        $importantNote = trim((string) ($validated['important_note'] ?? ''));
        $validated['important_note'] = $importantNote !== '' ? $importantNote : null;
        $validated['seo'] = $this->extractNormalizedSeo($request, 'tours/seo');
        $validated['availability'] = $this->extractNormalizedAvailability($request, $existingTour?->availability);

        $primaryInputValue = $request->input('primary_image');
        if (!empty($primaryInputValue) && in_array($primaryInputValue, $validated['images'])) {
            $validated['primary_image'] = $primaryInputValue;
        } else {
            $validated['primary_image'] = null;
        }

        if ($request->hasFile('image_files')) {
            $uploadedImages = [];
            foreach ($request->file('image_files') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('tours', 'public');
                    $fullUrl = asset('storage/' . $path);
                    $uploadedImages[] = $fullUrl;

                    if ($primaryInputValue === $file->getClientOriginalName()) {
                        $validated['primary_image'] = $fullUrl;
                    }
                }
            }
            $validated['images'] = array_merge($validated['images'], $uploadedImages);
        }

        if (empty($validated['primary_image']) && !empty($validated['images'])) {
            $validated['primary_image'] = $validated['images'][0];
        }

        return $validated;
    }

    private function stepSavedMessage(string $tabKey): string
    {
        return match ($tabKey) {
            'general' => 'General information saved successfully.',
            'location' => 'Location details saved successfully.',
            'pricing' => 'Pricing settings saved successfully.',
            'availability' => 'Availability settings saved successfully.',
            'features' => 'Highlights, inclusions & exclusions saved successfully.',
            'itinerary' => 'Day-by-day itinerary saved successfully.',
            'gallery' => 'Photo gallery saved successfully.',
            'seo' => 'SEO meta tags saved successfully.',
            default => 'Tour package saved successfully.',
        };
    }

    /**
     * AJAX endpoint to convert a Google Maps share/short URL into an embeddable iframe URL.
     */
    public function resolveMapUrl(Request $request)
    {
        $request->validate([
            'url' => 'required|string|max:2000',
        ]);

        $result = $this->convertGoogleMapsToEmbed($request->input('url'));

        return response()->json($result);
    }

    /**
     * List image files already uploaded on the server (public storage disk).
     */
    public function serverImages()
    {
        $disk = Storage::disk('public');
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];
        $files = [];

        foreach ($disk->allFiles() as $filePath) {
            $basename = basename($filePath);
            if (str_starts_with($basename, '.')) {
                continue;
            }

            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExtensions, true)) {
                continue;
            }

            $folder = dirname($filePath);
            $files[] = [
                'path' => $filePath,
                'name' => $basename,
                'folder' => $folder === '.' ? 'root' : $folder,
                'url' => asset('storage/' . $filePath),
                'size_kb' => max(1, (int) ceil($disk->size($filePath) / 1024)),
                'modified' => $disk->lastModified($filePath),
            ];
        }

        usort($files, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return response()->json([
            'files' => $files,
        ]);
    }

    /**
     * Remove the specified tour from storage.
     */
    public function destroy($id)
    {
        $tour = Tour::findOrFail($id);
        $tour->delete();

        return redirect()->route('admin.tours.index')->with('success', 'Tour Package deleted successfully!');
    }
}
