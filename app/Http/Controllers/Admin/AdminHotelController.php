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
use App\Models\Hotel;
use Illuminate\Http\Request;

class AdminHotelController extends Controller
{
    use ManagesAvailability;
    use ManagesBookingInquiryToggles;
    use ManagesPricingSettings;
    use NormalizesFaqData;
    use NormalizesLocationData;
    use NormalizesSeoData;
    use ResolvesGoogleMaps;

    /**
     * Display a listing of hotels.
     */
    public function index(Request $request)
    {
        $query = Hotel::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $hotels = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('admin.hotels.index', compact('hotels'));
    }

    /**
     * Show the form for creating a new hotel.
     */
    public function create(Request $request)
    {
        $initialTab = $request->query('tab', 'general');
        return view('admin.hotels.create', compact('initialTab'));
    }

    /**
     * Store a newly created hotel in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->prepareHotelData($request);
        $hotel = Hotel::create($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = !$request->boolean('step_save');

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Hotel created successfully!'
                    : $this->stepSavedMessage($activeTab),
                'hotel' => $this->hotelJsonPayload($hotel),
                'redirect_url' => $isFinal ? route('admin.hotels.index') : null,
            ]);
        }

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel created successfully!');
    }

    /**
     * Show the form for editing the specified hotel.
     */
    public function edit(Request $request, $id)
    {
        $hotel = Hotel::findOrFail($id);
        $initialTab = $request->query('tab', 'general');
        return view('admin.hotels.edit', compact('hotel', 'initialTab'));
    }

    /**
     * Update the specified hotel in storage.
     */
    public function update(Request $request, $id)
    {
        $hotel = Hotel::findOrFail($id);
        $validated = $this->prepareHotelData($request, $hotel);
        $hotel->update($validated);

        if ($request->expectsJson()) {
            $activeTab = $request->input('active_tab', 'general');
            $isFinal = !$request->boolean('step_save');

            return response()->json([
                'success' => true,
                'message' => $isFinal
                    ? 'Hotel updated successfully!'
                    : $this->stepSavedMessage($activeTab),
                'hotel' => $this->hotelJsonPayload($hotel),
                'redirect_url' => $isFinal ? route('admin.hotels.index') : null,
            ]);
        }

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel updated successfully!');
    }

    /**
     * Validate and normalize hotel data for both full and step-wise saves.
     */
    private function prepareHotelData(Request $request, ?Hotel $existingHotel = null): array
    {
        $this->prepareNormalizedSlugInput($request);
        $isStepSave = $request->boolean('step_save');
        $activeTab = $request->input('active_tab', 'general');
        $isPartialStep = $isStepSave;

        $requireGeneral = !$isPartialStep || $activeTab === 'general';
        $requireLocation = !$isPartialStep || $activeTab === 'location';

        $validated = $request->validate(array_merge([
            'name' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'stars' => ($requireGeneral ? 'required' : 'nullable') . '|integer|min:1|max:5',
            'price' => 'nullable|numeric|min:0',
            'address' => ($requireLocation ? 'required' : 'nullable') . '|string|max:255',
            'description' => 'nullable|string',
            'check_in_time' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'check_out_time' => ($requireGeneral ? 'required' : 'nullable') . '|string|max:255',
            'internet' => 'nullable|string|max:255',
            'dining' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'amenities' => 'nullable|array',
            'rooms_selection_submitted' => 'nullable|boolean',
            'selected_room_type_ids' => 'nullable|array',
            'selected_room_type_ids.*' => 'nullable|integer',
            'room_types' => 'nullable|array',
            'hotel_rules' => 'nullable|array',
            'hotel_rules.*.title' => 'nullable|string|max:255',
            'hotel_rules.*.description' => 'nullable|string',
            'existing_images' => 'nullable|array',
            'existing_images.*' => 'nullable|string',
            'primary_image' => 'nullable|string',
            'map_url' => 'nullable|string',
        ], $this->locationValidationRules($requireLocation, $requireLocation, false), $this->pricingSettingsValidationRules(), $this->faqValidationRules(), $this->seoValidationRules('hotels', $existingHotel?->id), $this->availabilityValidationRules(), $this->bookingInquiryToggleValidationRules()));

        // Ensure non-null column defaults during partial step saves
        $validated['name'] = $validated['name'] ?? $existingHotel?->name ?? 'Untitled Hotel';
        $this->finalizeNormalizedSlug($validated, $existingHotel?->slug);
        $validated['stars'] = $validated['stars'] ?? $existingHotel?->stars ?? 3;
        $validated['pricing_settings'] = $this->extractNormalizedPricingSettings($request, $existingHotel?->pricing_settings);
        $validated['availability'] = $this->extractNormalizedAvailability($request, $existingHotel?->availability);
        $validated['price'] = $this->deriveBasePriceFromAvailability(
            $validated['availability'],
            $existingHotel?->price ?? 0,
            $validated['price'] ?? null
        );
        $validated['agent_price'] = $this->deriveAgentPriceFromAvailability($validated['availability']);
        $validated['check_in_time'] = $validated['check_in_time'] ?? $existingHotel?->check_in_time ?? '12:00 PM';
        $validated['check_out_time'] = $validated['check_out_time'] ?? $existingHotel?->check_out_time ?? '11:00 AM';
        $validated['location'] = $this->extractNormalizedLocation($request, $existingHotel?->location);
        $validated['address'] = $validated['address'] ?? $existingHotel?->address ?? '';
        $validated['city'] = $validated['city'] ?? $existingHotel?->city ?? '';
        $validated['state'] = $validated['state'] ?? $existingHotel?->state ?? '';
        $validated['country'] = $validated['country'] ?? $existingHotel?->country ?? 'India';

        if (!empty($validated['map_url'])) {
            $resolved = $this->convertGoogleMapsToEmbed($validated['map_url']);
            if (!empty($resolved['embed_url'])) {
                $validated['map_url'] = $resolved['embed_url'];
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['is_featured'] = $request->has('is_featured');
        $validated = array_merge($validated, $this->extractBookingInquiryToggles($request, $existingHotel));
        $validated['seo'] = $this->extractNormalizedSeo($request, 'hotels/seo');
        $validated['faqs'] = $this->extractNormalizedFaqs($request, $existingHotel?->faqs);

        // Clean amenities
        $validated['amenities'] = array_values(array_filter($request->input('amenities', [])));

        // Process structured hotel rules
        $rawRules = $request->input('hotel_rules', []);
        $processedRules = [];
        if (is_array($rawRules)) {
            foreach ($rawRules as $rule) {
                if (is_array($rule)) {
                    $rTitle = trim((string) ($rule['title'] ?? ''));
                    $rDesc = trim((string) ($rule['description'] ?? ''));
                    if ($rTitle !== '' || $rDesc !== '') {
                        $processedRules[] = [
                            'title' => $rTitle,
                            'description' => $rDesc,
                        ];
                    }
                }
            }
        }
        $validated['hotel_rules'] = !empty($processedRules) ? $processedRules : null;

        // Resolve selected room types from MasterDataItem (Hotels -> Rooms), or preserve direct room_types payloads
        $processedRooms = [];
        if ($request->boolean('rooms_selection_submitted')) {
            $selectedIds = array_values(array_unique(array_filter(
                array_map('intval', is_array($request->input('selected_room_type_ids')) ? $request->input('selected_room_type_ids') : []),
                fn ($id) => $id > 0
            )));
            $activeById = [];
            foreach (\App\Models\MasterDataItem::activeRoomTypes() as $rt) {
                $activeById[(int) $rt['id']] = $rt;
            }
            foreach ($selectedIds as $rtId) {
                if (!isset($activeById[$rtId])) {
                    continue;
                }
                $rt = $activeById[$rtId];
                $processedRooms[] = [
                    'room_type_id' => (int) $rt['id'],
                    'name' => $rt['name'],
                    'price' => $rt['price'] !== null ? (float) $rt['price'] : (float) ($validated['price'] ?? 0),
                    'capacity' => $rt['capacity'] !== '' ? $rt['capacity'] : '2 Adults',
                    'description' => $rt['description'] !== '' ? $rt['description'] : 'Comfortable and spacious room with modern amenities.',
                    'image' => $rt['primary_image'] !== '' ? $rt['primary_image'] : null,
                    'gallery' => $rt['gallery'],
                ];
            }
        } else {
            $rawRoomTypes = $request->input('room_types', []);
            $roomFiles = $request->file('room_type_images', []);

            if (is_array($rawRoomTypes)) {
                foreach ($rawRoomTypes as $idx => $roomData) {
                    if (is_string($roomData)) {
                        if (trim($roomData) !== '') {
                            $processedRooms[] = [
                                'name' => trim($roomData),
                                'price' => (float) ($validated['price'] ?? 0),
                                'capacity' => '2 Adults',
                                'description' => 'Comfortable and spacious room with modern amenities.',
                                'image' => null,
                            ];
                        }
                        continue;
                    }

                    if (empty($roomData['name']) && empty($roomData['price'])) {
                        continue;
                    }

                    $roomGallery = is_array($roomData['gallery'] ?? null)
                        ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $roomData['gallery'])))
                        : [];
                    $existingRoomImage = trim((string) ($roomData['existing_image'] ?? ''));

                    $room = [
                        'name' => $roomData['name'] ?? 'Deluxe Room',
                        'price' => (isset($roomData['price']) && $roomData['price'] !== '') ? (float) $roomData['price'] : (float) ($validated['price'] ?? 0),
                        'capacity' => !empty($roomData['capacity']) ? $roomData['capacity'] : '2 Adults',
                        'description' => $roomData['description'] ?? 'Comfortable and spacious room with modern amenities.',
                        'image' => $existingRoomImage !== '' ? $existingRoomImage : ($roomGallery[0] ?? null),
                        'gallery' => $roomGallery,
                    ];

                    if (isset($roomFiles[$idx]) && $roomFiles[$idx]->isValid()) {
                        $path = $roomFiles[$idx]->store('hotels/rooms', 'public');
                        $uploadedRoomImg = asset('storage/' . $path);
                        $room['image'] = $uploadedRoomImg;
                        array_unshift($room['gallery'], $uploadedRoomImg);
                        $room['gallery'] = array_values(array_unique($room['gallery']));
                    } elseif (!empty($room['image']) && empty($room['gallery'])) {
                        $room['gallery'] = [$room['image']];
                    }

                    $processedRooms[] = $room;
                }
            }
        }
        $validated['room_types'] = $processedRooms;

        // Process gallery images (direct upload & existing / server-picked)
        $existingImages = $request->input('existing_images', []);
        $galleryImages = is_array($existingImages) ? array_values(array_filter($existingImages)) : [];
        $primaryInputValue = $request->input('primary_image');

        if (!empty($primaryInputValue) && in_array($primaryInputValue, $galleryImages, true)) {
            $validated['primary_image'] = $primaryInputValue;
        } else {
            $validated['primary_image'] = null;
        }

        if ($request->hasFile('image_files')) {
            foreach ($request->file('image_files') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('hotels', 'public');
                    $fullUrl = asset('storage/' . $path);
                    $galleryImages[] = $fullUrl;

                    if ($primaryInputValue === $file->getClientOriginalName()) {
                        $validated['primary_image'] = $fullUrl;
                    }
                }
            }
        }
        $validated['images'] = $galleryImages;

        if (empty($validated['primary_image']) && !empty($galleryImages)) {
            $validated['primary_image'] = $galleryImages[0];
        }

        return $validated;
    }

    private function hotelJsonPayload(Hotel $hotel): array
    {
        return [
            'id' => $hotel->id,
            'slug' => $hotel->slug,
            'edit_url' => route('admin.hotels.edit', $hotel->id),
            'update_url' => route('admin.hotels.update', $hotel->id),
            'images' => $hotel->images ?? [],
            'primary_image' => $hotel->primary_image,
            'room_types' => $hotel->room_types ?? [],
            'pricing_settings' => $hotel->pricing_settings ?? [],
            'availability' => $hotel->availability ?? [],
            'faqs' => $hotel->faqs ?? [],
            'seo' => $hotel->seo ?? [],
            'enable_booking' => (bool) ($hotel->enable_booking ?? true),
            'enable_inquiry' => (bool) ($hotel->enable_inquiry ?? true),
        ];
    }

    private function stepSavedMessage(string $tabKey): string
    {
        return match ($tabKey) {
            'general' => 'General information saved successfully.',
            'location' => 'Location details saved successfully.',
            'pricing' => 'Pricing & availability settings saved successfully.',
            'amenities' => 'Amenities & policies saved successfully.',
            'rooms' => 'Room categories saved successfully.',
            'gallery' => 'Photo gallery saved successfully.',
            'faq' => 'FAQs saved successfully.',
            'seo' => 'SEO meta tags saved successfully.',
            default => 'Hotel saved successfully.',
        };
    }

    /**
     * Remove the specified hotel from storage.
     */
    public function destroy($id)
    {
        $hotel = Hotel::findOrFail($id);
        $hotel->delete();

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel deleted successfully!');
    }
}
