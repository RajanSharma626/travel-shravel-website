<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesAvailability;
use App\Http\Controllers\Concerns\ManagesBookingInquiryToggles;
use App\Http\Controllers\Concerns\ManagesPricingSettings;
use App\Http\Controllers\Concerns\NormalizesFaqData;
use App\Http\Controllers\Concerns\NormalizesLocationData;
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
    use ManagesBookingInquiryToggles;
    use ManagesPricingSettings;
    use NormalizesFaqData;
    use NormalizesLocationData;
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
            $isFinal = !$request->boolean('step_save');

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Tour Package saved successfully!'
                    : $this->stepSavedMessage($activeTab),
                'tour' => $this->tourJsonPayload($tour),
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
            $isFinal = !$request->boolean('step_save');

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Tour Package updated successfully!'
                    : $this->stepSavedMessage($activeTab),
                'tour' => $this->tourJsonPayload($tour),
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
        $this->prepareNormalizedSlugInput($request);
        $isStepSave = $request->boolean('step_save');
        $activeTab = $request->input('active_tab', 'general');
        $isPartialStep = $isStepSave;

        // Strip completely empty itinerary rows and sanitize rich descriptions before validation
        $rawItinerary = $request->input('itinerary', []);
        $filteredItinerary = [];
        if (is_array($rawItinerary)) {
            foreach ($rawItinerary as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $itemTitle = trim((string) ($item['title'] ?? ''));
                $cleanContent = $this->sanitizeTourRichHtml((string) ($item['content'] ?? ''));

                if ($itemTitle !== '' || $cleanContent !== '') {
                    $filteredItinerary[] = [
                        'title' => $itemTitle,
                        'content' => $cleanContent,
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
            'duration_days' => 'nullable|integer|min:0',
            'duration_nights' => 'nullable|integer|min:0',
            'tour_type' => 'nullable',
            'tour_type.*' => 'nullable|string|max:255',
            'min_group_size' => 'nullable|integer|min:1',
            'group_size' => 'nullable|integer|min:1',
            'languages' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'highlights' => 'nullable|array',
            'inclusions' => 'nullable|array',
            'exclusions' => 'nullable|array',
            'has_flights' => 'nullable|boolean',
            'flight_details' => 'nullable|array',
            'flight_details.*.airline' => 'nullable|string|max:255',
            'flight_details.*.flight_number' => 'nullable|string|max:100',
            'flight_details.*.from' => 'nullable|string|max:255',
            'flight_details.*.to' => 'nullable|string|max:255',
            'flight_details.*.departure_time' => 'nullable|string|max:100',
            'flight_details.*.arrival_time' => 'nullable|string|max:100',
            'flight_details.*.baggage' => 'nullable|string|max:255',
            'early_booking_days' => 'nullable|integer|min:0|max:365',
            'itinerary' => 'nullable|array',
            'itinerary.*.title' => 'required_with:itinerary|string|max:255',
            'itinerary.*.content' => 'required_with:itinerary|string',
            'extras' => 'nullable|array',
            'extras.*.title' => 'nullable|string|max:255',
            'extras.*.country' => 'nullable|string|max:255',
            'extras.*.destination' => 'nullable|string|max:255',
            'extras.*.location' => 'nullable|string|max:255',
            'extras.*.description' => 'nullable|string',
            'extras.*.adult_price' => 'nullable|numeric|min:0',
            'extras.*.child_6_11_price' => 'nullable|numeric|min:0',
            'extras.*.child_2_5_price' => 'nullable|numeric|min:0',
            'extras.*.infant_price' => 'nullable|numeric|min:0',
            'packages' => 'nullable|array',
            'packages.*.name' => 'nullable|string|max:255',
            'packages.*.hotel_category' => 'nullable|string|max:255',
            'packages.*.description' => 'nullable|string',
            'packages.*.adult_price' => 'nullable|numeric|min:0',
            'packages.*.child_6_11_price' => 'nullable|numeric|min:0',
            'packages.*.child_2_5_price' => 'nullable|numeric|min:0',
            'packages.*.infant_price' => 'nullable|numeric|min:0',
            'important_note' => 'nullable|string',
            'images' => 'nullable|array',
            'images.*' => 'nullable|string',
            'primary_image' => 'nullable|string',
            'brochure_pdf_file' => 'nullable|file|mimes:pdf|max:20480',
            'remove_brochure_pdf' => 'nullable|boolean',
            'map_url' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ], $this->locationValidationRules($requireLocation, $requireLocation), $this->pricingSettingsValidationRules(), $this->faqValidationRules(), $this->seoValidationRules('tours', $existingTour?->id), $this->availabilityValidationRules(), $this->bookingInquiryToggleValidationRules()));

        // Ensure non-null column defaults during partial step saves
        $validated['title'] = $validated['title'] ?? $existingTour?->title ?? 'Untitled Tour Package';
        $this->finalizeNormalizedSlug($validated, $existingTour?->slug);
        if ($request->boolean('tour_type_submitted') || $request->has('tour_type')) {
            $parsedTourTypes = Tour::parseTourTypes($request->input('tour_type'));
            $validated['tour_type'] = !empty($parsedTourTypes) ? implode(', ', $parsedTourTypes) : null;
        } else {
            $validated['tour_type'] = $existingTour?->tour_type;
        }
        $validated['pricing_settings'] = $this->extractNormalizedPricingSettings($request, $existingTour?->pricing_settings);
        $validated['availability'] = $this->extractNormalizedAvailability($request, $existingTour?->availability);
        $validated['price'] = $this->deriveBasePriceFromAvailability(
            $validated['availability'],
            $existingTour?->price ?? 0,
            $validated['price'] ?? null
        );
        $validated['agent_price'] = $this->deriveAgentPriceFromAvailability($validated['availability']);
        $validated['location'] = $this->extractNormalizedLocation($request, $existingTour?->location);
        $validated['city'] = $validated['city'] ?? $existingTour?->city;
        $validated['country'] = $validated['country'] ?? $existingTour?->country ?? 'India';
        $validated['duration_days'] = $request->has('duration_days')
            ? (int) ($validated['duration_days'] ?? 0)
            : ($existingTour?->duration_days ?? 0);
        $validated['duration_nights'] = $request->has('duration_nights')
            ? (int) ($validated['duration_nights'] ?? 0)
            : ($existingTour?->duration_nights ?? 0);

        if (!empty($validated['map_url'])) {
            $resolved = $this->convertGoogleMapsToEmbed($validated['map_url']);
            if (!empty($resolved['embed_url'])) {
                $validated['map_url'] = $resolved['embed_url'];
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['is_featured'] = $request->has('is_featured');
        $validated = array_merge($validated, $this->extractBookingInquiryToggles($request, $existingTour));

        $validated['highlights'] = array_values(array_filter($request->input('highlights', [])));
        $validated['inclusions'] = array_values(array_filter($request->input('inclusions', [])));
        $validated['exclusions'] = array_values(array_filter($request->input('exclusions', [])));
        $validated['has_flights'] = $request->has('has_flights')
            ? $request->boolean('has_flights')
            : (bool) ($existingTour?->has_flights ?? false);
        $validated['flight_details'] = $this->extractNormalizedFlightDetails($request, $validated['has_flights'], $existingTour);
        $validated['early_booking_days'] = $request->has('early_booking_days')
            ? ($validated['early_booking_days'] !== null && $validated['early_booking_days'] !== '' ? (int) $validated['early_booking_days'] : null)
            : $existingTour?->early_booking_days;
        $validated['min_group_size'] = $request->has('min_group_size')
            ? ($validated['min_group_size'] !== null && $validated['min_group_size'] !== '' ? (int) $validated['min_group_size'] : null)
            : $existingTour?->min_group_size;
        $validated['images'] = array_values(array_filter($request->input('images', [])));
        $validated['itinerary'] = $filteredItinerary;
        $validated['extras'] = $this->extractNormalizedExtras($request, $existingTour?->extras);
        $validated['packages'] = $this->extractNormalizedPackages($request, $existingTour?->packages);
        $importantNote = $this->sanitizeTourRichHtml((string) ($validated['important_note'] ?? ''));
        $validated['important_note'] = $importantNote !== '' ? $importantNote : null;
        $validated['seo'] = $this->extractNormalizedSeo($request, 'tours/seo');
        $validated['faqs'] = $this->extractNormalizedFaqs($request, $existingTour?->faqs);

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

        $validated['brochure_pdf'] = $this->resolveBrochurePdfUpload($request, $existingTour);

        return $validated;
    }

    private function sanitizeTourRichHtml(string $rawHtml): string
    {
        $allowedTags = '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>';
        $cleanHtml = strip_tags(trim($rawHtml), $allowedTags);
        $cleanHtml = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', (string) $cleanHtml);
        $cleanHtml = trim((string) $cleanHtml);
        $plainText = trim(html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $plainText === '' ? '' : $cleanHtml;
    }

    private function resolveBrochurePdfUpload(Request $request, ?Tour $existingTour = null): ?string
    {
        $currentPdf = $existingTour?->brochure_pdf;

        if ($request->hasFile('brochure_pdf_file') && $request->file('brochure_pdf_file')->isValid()) {
            if (!empty($currentPdf) && Storage::disk('public')->exists($currentPdf)) {
                Storage::disk('public')->delete($currentPdf);
            }
            return $request->file('brochure_pdf_file')->store('tours/brochures', 'public');
        }

        if ($request->boolean('remove_brochure_pdf')) {
            if (!empty($currentPdf) && Storage::disk('public')->exists($currentPdf)) {
                Storage::disk('public')->delete($currentPdf);
            }
            return null;
        }

        return $currentPdf;
    }

    private function extractNormalizedFlightDetails(Request $request, bool $hasFlights, ?Tour $existingTour = null): array
    {
        if (!$hasFlights) {
            return $existingTour?->flight_details ?? [];
        }

        if (!$request->has('flight_details') && !$request->boolean('flight_details_present')) {
            return $existingTour?->flight_details ?? [];
        }

        $rawFlights = $request->input('flight_details', []);
        if (!is_array($rawFlights)) {
            return [];
        }

        $normalized = [];
        foreach ($rawFlights as $flight) {
            if (!is_array($flight)) {
                continue;
            }
            $row = [
                'airline' => trim((string) ($flight['airline'] ?? '')),
                'flight_number' => trim((string) ($flight['flight_number'] ?? '')),
                'from' => trim((string) ($flight['from'] ?? '')),
                'to' => trim((string) ($flight['to'] ?? '')),
                'departure_time' => trim((string) ($flight['departure_time'] ?? '')),
                'arrival_time' => trim((string) ($flight['arrival_time'] ?? '')),
                'baggage' => trim((string) ($flight['baggage'] ?? '')),
            ];
            if (array_filter($row, fn ($v) => $v !== '')) {
                $normalized[] = $row;
            }
        }

        return $normalized;
    }

    /**
     * Normalize custom extra tours from the Extras tab submission.
     */
    private function extractNormalizedExtras(Request $request, ?array $existingExtras = null): array
    {
        if (!$request->boolean('extras_submitted') && !$request->has('extras')) {
            return is_array($existingExtras) ? array_values($existingExtras) : [];
        }

        $rawExtras = $request->input('extras', []);
        if (!is_array($rawExtras)) {
            return [];
        }

        $allowedTags = '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>';
        $normalized = [];

        foreach ($rawExtras as $row) {
            if (!is_array($row)) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $country = trim((string) ($row['country'] ?? ''));
            $destination = trim((string) ($row['destination'] ?? ''));
            $location = trim((string) ($row['location'] ?? ''));

            $rawDescription = trim((string) ($row['description'] ?? ''));
            $cleanDescription = strip_tags($rawDescription, $allowedTags);
            $cleanDescription = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', $cleanDescription);
            $cleanDescription = trim((string) $cleanDescription);
            $plainText = trim(html_entity_decode(strip_tags($cleanDescription), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($plainText === '') {
                $cleanDescription = '';
            }

            $adultPrice = isset($row['adult_price']) && $row['adult_price'] !== '' ? round((float) $row['adult_price'], 2) : null;
            $child611Price = isset($row['child_6_11_price']) && $row['child_6_11_price'] !== '' ? round((float) $row['child_6_11_price'], 2) : null;
            $child25Price = isset($row['child_2_5_price']) && $row['child_2_5_price'] !== '' ? round((float) $row['child_2_5_price'], 2) : null;
            $infantPrice = isset($row['infant_price']) && $row['infant_price'] !== '' ? round((float) $row['infant_price'], 2) : null;
            $agentAdultPrice = isset($row['agent_adult_price']) && $row['agent_adult_price'] !== '' ? round((float) $row['agent_adult_price'], 2) : null;
            $agentChild611Price = isset($row['agent_child_6_11_price']) && $row['agent_child_6_11_price'] !== '' ? round((float) $row['agent_child_6_11_price'], 2) : null;
            $agentChild25Price = isset($row['agent_child_2_5_price']) && $row['agent_child_2_5_price'] !== '' ? round((float) $row['agent_child_2_5_price'], 2) : null;
            $agentInfantPrice = isset($row['agent_infant_price']) && $row['agent_infant_price'] !== '' ? round((float) $row['agent_infant_price'], 2) : null;

            $hasAnyContent = $title !== ''
                || $country !== ''
                || $destination !== ''
                || $location !== ''
                || $cleanDescription !== ''
                || $adultPrice !== null
                || $child611Price !== null
                || $child25Price !== null
                || $infantPrice !== null
                || $agentAdultPrice !== null
                || $agentChild611Price !== null
                || $agentChild25Price !== null
                || $agentInfantPrice !== null;

            if (!$hasAnyContent) {
                continue;
            }

            $normalized[] = [
                'title' => $title,
                'country' => $country,
                'destination' => $destination,
                'location' => $location,
                'description' => $cleanDescription,
                'adult_price' => $adultPrice,
                'child_6_11_price' => $child611Price,
                'child_2_5_price' => $child25Price,
                'infant_price' => $infantPrice,
                'agent_adult_price' => $agentAdultPrice,
                'agent_child_6_11_price' => $agentChild611Price,
                'agent_child_2_5_price' => $agentChild25Price,
                'agent_infant_price' => $agentInfantPrice,
            ];
        }

        return array_values($normalized);
    }

    /**
     * Normalize package tiers from the Package tab submission.
     */
    private function extractNormalizedPackages(Request $request, ?array $existingPackages = null): array
    {
        if (!$request->boolean('packages_submitted') && !$request->has('packages')) {
            return is_array($existingPackages) ? array_values($existingPackages) : [];
        }

        $rawPackages = $request->input('packages', []);
        if (!is_array($rawPackages)) {
            return [];
        }

        $allowedTags = '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>';
        $normalized = [];

        foreach ($rawPackages as $row) {
            if (!is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $hotelCategory = trim((string) ($row['hotel_category'] ?? ''));

            $rawDescription = trim((string) ($row['description'] ?? ''));
            $cleanDescription = strip_tags($rawDescription, $allowedTags);
            $cleanDescription = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', $cleanDescription);
            $cleanDescription = trim((string) $cleanDescription);
            $plainText = trim(html_entity_decode(strip_tags($cleanDescription), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($plainText === '') {
                $cleanDescription = '';
            }

            $adultPrice = isset($row['adult_price']) && $row['adult_price'] !== '' ? round((float) $row['adult_price'], 2) : null;
            $child611Price = isset($row['child_6_11_price']) && $row['child_6_11_price'] !== '' ? round((float) $row['child_6_11_price'], 2) : null;
            $child25Price = isset($row['child_2_5_price']) && $row['child_2_5_price'] !== '' ? round((float) $row['child_2_5_price'], 2) : null;
            $infantPrice = isset($row['infant_price']) && $row['infant_price'] !== '' ? round((float) $row['infant_price'], 2) : null;
            $agentAdultPrice = isset($row['agent_adult_price']) && $row['agent_adult_price'] !== '' ? round((float) $row['agent_adult_price'], 2) : null;
            $agentChild611Price = isset($row['agent_child_6_11_price']) && $row['agent_child_6_11_price'] !== '' ? round((float) $row['agent_child_6_11_price'], 2) : null;
            $agentChild25Price = isset($row['agent_child_2_5_price']) && $row['agent_child_2_5_price'] !== '' ? round((float) $row['agent_child_2_5_price'], 2) : null;
            $agentInfantPrice = isset($row['agent_infant_price']) && $row['agent_infant_price'] !== '' ? round((float) $row['agent_infant_price'], 2) : null;

            $hasAnyContent = $name !== ''
                || $hotelCategory !== ''
                || $cleanDescription !== ''
                || $adultPrice !== null
                || $child611Price !== null
                || $child25Price !== null
                || $infantPrice !== null
                || $agentAdultPrice !== null
                || $agentChild611Price !== null
                || $agentChild25Price !== null
                || $agentInfantPrice !== null;

            if (!$hasAnyContent) {
                continue;
            }

            $normalized[] = [
                'name' => $name !== '' ? $name : 'Package ' . (count($normalized) + 1),
                'hotel_category' => $hotelCategory,
                'description' => $cleanDescription,
                'adult_price' => $adultPrice,
                'child_6_11_price' => $child611Price,
                'child_2_5_price' => $child25Price,
                'infant_price' => $infantPrice,
                'agent_adult_price' => $agentAdultPrice,
                'agent_child_6_11_price' => $agentChild611Price,
                'agent_child_2_5_price' => $agentChild25Price,
                'agent_infant_price' => $agentInfantPrice,
            ];
        }

        return array_values($normalized);
    }

    private function tourJsonPayload(Tour $tour): array
    {
        return [
            'id' => $tour->id,
            'slug' => $tour->slug,
            'tour_type' => $tour->tour_type,
            'tour_types' => $tour->tour_types,
            'edit_url' => route('admin.tours.edit', $tour->id),
            'update_url' => route('admin.tours.update', $tour->id),
            'images' => $tour->images ?? [],
            'primary_image' => $tour->primary_image,
            'pricing_settings' => $tour->pricing_settings ?? [],
            'availability' => $tour->availability ?? [],
            'has_flights' => (bool) $tour->has_flights,
            'flight_details' => $tour->flight_details ?? [],
            'early_booking_days' => $tour->early_booking_days,
            'min_group_size' => $tour->min_group_size,
            'brochure_pdf' => $tour->brochure_pdf,
            'brochure_pdf_name' => $tour->brochure_pdf ? basename($tour->brochure_pdf) : null,
            'brochure_pdf_url' => $tour->brochure_pdf ? asset('storage/' . ltrim($tour->brochure_pdf, '/')) : null,
            'faqs' => $tour->faqs ?? [],
            'extras' => $tour->extras ?? [],
            'packages' => $tour->packages ?? [],
            'seo' => $tour->seo ?? [],
            'enable_booking' => (bool) ($tour->enable_booking ?? true),
            'enable_inquiry' => (bool) ($tour->enable_inquiry ?? true),
        ];
    }

    private function stepSavedMessage(string $tabKey): string
    {
        return match ($tabKey) {
            'general' => 'General information saved successfully.',
            'location' => 'Location details saved successfully.',
            'pricing' => 'Pricing & availability settings saved successfully.',
            'features' => 'Highlights, inclusions & exclusions saved successfully.',
            'itinerary' => 'Day-by-day itinerary saved successfully.',
            'packages' => 'Packages saved successfully.',
            'extras' => 'Extras saved successfully.',
            'gallery' => 'Photo gallery saved successfully.',
            'faq' => 'FAQs saved successfully.',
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
