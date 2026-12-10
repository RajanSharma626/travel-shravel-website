@php
    $isEdit = isset($hotel) && $hotel !== null;

    $rawAmenities = old('amenities', $isEdit ? ($hotel->amenities ?? []) : []);
    $amenitiesList = [];
    if (is_array($rawAmenities)) {
        foreach ($rawAmenities as $am) {
            $val = is_array($am) ? ($am['name'] ?? ($am['title'] ?? '')) : (string) $am;
            if (trim($val) !== '') {
                $amenitiesList[] = trim($val);
            }
        }
    }

    $roomTypes = old('room_types', $isEdit ? ($hotel->room_types ?? []) : [
        ['name' => 'Deluxe Room', 'price' => '3999', 'capacity' => '2 Adults', 'description' => 'Comfortable room with garden/mountain views and modern amenities.'],
    ]);
    if (!is_array($roomTypes)) {
        $roomTypes = [];
    }

    $checkInTimeVal = old('check_in_time', $isEdit ? ($hotel->check_in_time ?? '12:00 PM') : '12:00 PM');
    $checkOutTimeVal = old('check_out_time', $isEdit ? ($hotel->check_out_time ?? '11:00 AM') : '11:00 AM');
    $defaultCoreRules = \App\Models\Hotel::defaultHotelRules($checkInTimeVal, $checkOutTimeVal);
    $coreRules = $isEdit ? $hotel->core_rules : $defaultCoreRules;
    $customRules = old('hotel_rules')
        ? array_slice(old('hotel_rules'), 2)
        : ($isEdit ? $hotel->custom_rules : []);
    $checkInDesc = old('hotel_rules.0.description', $coreRules[0]['description'] ?? "From {$checkInTimeVal}.");
    $checkOutDesc = old('hotel_rules.1.description', $coreRules[1]['description'] ?? "Until {$checkOutTimeVal}.");

    $existingImages = old('existing_images', $isEdit ? ($hotel->images ?? []) : []);
    $existingImages = is_array($existingImages) ? array_values(array_filter($existingImages)) : [];
    $primaryImageValue = old('primary_image', $isEdit ? ($hotel->primary_image ?? ($existingImages[0] ?? '')) : '');

    $isActiveChecked = old() ? old('is_active') : ($isEdit ? $hotel->is_active : true);
    $isFeaturedChecked = old() ? old('is_featured') : ($isEdit ? $hotel->is_featured : false);

    $hotelPricing = is_array($isEdit ? ($hotel->pricing_settings ?? null) : null) ? $hotel->pricing_settings : [];

    $formTabs = [
        ['key' => 'general', 'label' => 'General Info'],
        ['key' => 'location', 'label' => 'Location'],
        ['key' => 'pricing', 'label' => 'Pricing'],
        ['key' => 'amenities', 'label' => 'Amenities & Policies'],
        ['key' => 'rooms', 'label' => 'Rooms'],
        ['key' => 'availability', 'label' => 'Availability'],
        ['key' => 'gallery', 'label' => 'Gallery'],
        ['key' => 'seo', 'label' => 'SEO'],
        ['key' => 'preview', 'label' => 'Preview & Publish'],
    ];

    $errorTab = null;
    if ($errors->hasAny(['name', 'stars', 'check_in_time', 'check_out_time', 'internet', 'dining', 'description'])) {
        $errorTab = 'general';
    } elseif ($errors->hasAny(['country', 'city', 'location', 'state', 'address', 'map_url'])) {
        $errorTab = 'location';
    } elseif ($errors->hasAny(['price', 'pricing_settings', 'pricing_settings.*'])) {
        $errorTab = 'pricing';
    } elseif ($errors->hasAny(['amenities', 'amenities.*', 'hotel_rules', 'hotel_rules.*.title', 'hotel_rules.*.description'])) {
        $errorTab = 'amenities';
    } elseif ($errors->hasAny(['room_types', 'room_types.*', 'room_type_images', 'room_type_images.*'])) {
        $errorTab = 'rooms';
    } elseif ($errors->hasAny(['availability_json'])) {
        $errorTab = 'availability';
    } elseif ($errors->hasAny(['existing_images', 'existing_images.*', 'image_files', 'image_files.*', 'primary_image'])) {
        $errorTab = 'gallery';
    } elseif ($errors->hasAny(['seo', 'seo.*'])) {
        $errorTab = 'seo';
    }
    $validTabKeys = array_column($formTabs, 'key');
    $requestedTab = $initialTab ?? request('tab', 'general');
    $requestedTab = in_array($requestedTab, $validTabKeys, true) ? $requestedTab : 'general';
    $initialTab = $errorTab ?? $requestedTab;
@endphp

<!-- Floating Toast Notification -->
<div id="hotel-toast"
     role="status"
     aria-live="polite"
     class="fixed top-5 right-5 z-[999] hidden max-w-sm w-full sm:w-auto bg-white border border-slate-200 shadow-2xl rounded-2xl p-3.5 pr-4 flex items-center gap-3 transition-all duration-300 translate-y-2 opacity-0">
    <div id="hotel-toast-icon" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <i class="fa-solid fa-circle-check text-base"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p id="hotel-toast-title" class="text-xs font-bold text-slate-900">Saved</p>
        <p id="hotel-toast-message" class="text-[11px] text-slate-500 mt-0.5 leading-snug"></p>
    </div>
    <button type="button" onclick="hideHotelToast()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition cursor-pointer" aria-label="Dismiss notification">
        <i class="fa-solid fa-xmark text-xs"></i>
    </button>
</div>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        {{-- Tabs Navigation --}}
        <div class="border-b border-slate-200 px-5 sm:px-6 pt-4 overflow-x-auto overflow-y-hidden">
            <div class="flex items-end gap-1 min-w-max" role="tablist" aria-label="Hotel creation steps">
                @foreach ($formTabs as $tab)
                    @php
                        $isActiveTab = $initialTab === $tab['key'];
                    @endphp
                    <button type="button"
                        role="tab"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        data-hotel-tab="{{ $tab['key'] }}"
                        class="hotel-tab-btn px-4 py-2.5 text-xs rounded-t-lg -mb-px whitespace-nowrap transition-all flex items-center gap-2 border-b-2 cursor-pointer {{ $isActiveTab ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'border-transparent text-slate-500 font-semibold hover:text-slate-700' }}">
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <form id="hotel-property-form" action="{{ $action }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6">
            @csrf
            @if ($method === 'PUT')
                <input type="hidden" name="_method" id="hotel-form-method-override" value="PUT">
            @endif
            <input type="hidden" name="active_tab" id="hotel-active-tab-input" value="{{ $initialTab }}">
            <input type="hidden" name="step_save" value="1">

            {{-- Validation Errors Summary --}}
            <div id="hotel-ajax-errors" class="hidden mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                <p class="font-bold mb-1">Please check the form for errors:</p>
                <ul id="hotel-ajax-errors-list" class="list-disc pl-4 space-y-0.5"></ul>
            </div>

            @if ($errors->any())
                <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                    <p class="font-bold mb-1">Please check the form for errors:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- TAB 1: GENERAL INFORMATION --}}
            <div data-hotel-panel="general" class="hotel-tab-panel space-y-5 {{ $initialTab === 'general' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-600 mb-1">Hotel Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $hotel->name ?? '') }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition"
                            placeholder="e.g. The Himalayan River View Resort">
                        @error('name') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="stars" class="block text-xs font-semibold text-slate-600 mb-1">Star Rating <span class="text-rose-500">*</span></label>
                        @php $currentStars = (string) old('stars', $hotel->stars ?? 3); @endphp
                        <select name="stars" id="stars" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="1" {{ $currentStars === '1' ? 'selected' : '' }}>★ 1 Star</option>
                            <option value="2" {{ $currentStars === '2' ? 'selected' : '' }}>★★ 2 Stars</option>
                            <option value="3" {{ $currentStars === '3' ? 'selected' : '' }}>★★★ 3 Stars</option>
                            <option value="4" {{ $currentStars === '4' ? 'selected' : '' }}>★★★★ 4 Stars</option>
                            <option value="5" {{ $currentStars === '5' ? 'selected' : '' }}>★★★★★ 5 Stars (Luxury)</option>
                        </select>
                        @error('stars') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="check_in_time" class="block text-xs font-semibold text-slate-600 mb-1">Check-in Time <span class="text-rose-500">*</span></label>
                        <input type="text" name="check_in_time" id="check_in_time" value="{{ $checkInTimeVal }}" required placeholder="e.g. 12:00 PM" oninput="updateRuleTimings()"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('check_in_time') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="check_out_time" class="block text-xs font-semibold text-slate-600 mb-1">Check-out Time <span class="text-rose-500">*</span></label>
                        <input type="text" name="check_out_time" id="check_out_time" value="{{ $checkOutTimeVal }}" required placeholder="e.g. 11:00 AM" oninput="updateRuleTimings()"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('check_out_time') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="internet" class="block text-xs font-semibold text-slate-600 mb-1">Internet Facility</label>
                        @php $internetVal = (string) old('internet', $isEdit ? ($hotel->internet ?? '1') : '1'); @endphp
                        <select name="internet" id="internet"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="1" {{ $internetVal === '1' ? 'selected' : '' }}>Yes (Free Wi-Fi Available)</option>
                            <option value="0" {{ $internetVal === '0' ? 'selected' : '' }}>No (Wi-Fi Not Available)</option>
                        </select>
                        @error('internet') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="dining" class="block text-xs font-semibold text-slate-600 mb-1">Dining Option</label>
                        @php $diningVal = (string) old('dining', $isEdit ? ($hotel->dining ?? '1') : '1'); @endphp
                        <select name="dining" id="dining"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="1" {{ $diningVal === '1' ? 'selected' : '' }}>Yes (Dining Available)</option>
                            <option value="0" {{ $diningVal === '0' ? 'selected' : '' }}>No (Dining Not Available)</option>
                        </select>
                        @error('dining') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Toggles: Active & Featured -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                        <div>
                            <span class="block text-xs font-bold text-slate-700">Active Listing</span>
                            <span class="block text-[10px] text-slate-400">Visible to visitors on the public website</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_active" id="is_active" value="1" {{ $isActiveChecked ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                        </div>
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                        <div>
                            <span class="block text-xs font-bold text-slate-700">Featured Hotel</span>
                            <span class="block text-[10px] text-slate-400">Prioritize on homepage &amp; featured deals</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" id="is_featured" value="1" {{ $isFeaturedChecked ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                        </div>
                    </label>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="description-editor" class="block text-xs font-semibold text-slate-600">Hotel Description</label>
                        <span id="description-char-count" class="text-[10px] text-slate-400 font-medium">0 characters</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-2 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="Description formatting">
                            <select id="editor-heading-select" onchange="applyEditorHeading(this.value); this.value='';"
                                class="px-2 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 rounded-md focus:outline-none cursor-pointer">
                                <option value="">Format</option>
                                <option value="P">Normal</option>
                                <option value="H2">Heading 2</option>
                                <option value="H3">Heading 3</option>
                            </select>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('bold')" title="Bold"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-bold"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('italic')" title="Italic"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-italic"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('underline')" title="Underline"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-underline"></i>
                            </button>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('insertUnorderedList')" title="Bullet List"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-list-ul"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('insertOrderedList')" title="Numbered List"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-list-ol"></i>
                            </button>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertEditorLink()" title="Insert Link"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-link"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('removeFormat')" title="Clear Formatting"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-eraser"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('undo')" title="Undo"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('redo')" title="Redo"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-rotate-right"></i>
                            </button>
                        </div>

                        <div class="relative">
                            <div id="description-editor"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 class="min-h-[180px] max-h-[380px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline"></div>
                            <span id="description-placeholder" class="pointer-events-none absolute top-3 left-3.5 text-xs text-slate-400">
                                Describe the hotel ambiance, views, signature experiences, and hospitality...
                            </span>
                        </div>
                    </div>

                    <textarea name="description" id="description" class="hidden">{{ old('description', $hotel->description ?? '') }}</textarea>
                    @error('description') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- TAB 2: LOCATION DETAILS --}}
            @php
                $selectedLocation = trim((string) old('location', $hotel->location ?? ''));
                $selectedCity = trim((string) old('city', $hotel->city ?? ''));
                $selectedCountry = trim((string) old('country', $hotel->country ?? ''));

                $masterDestinations = [];
                try {
                    $masterRows = \App\Models\MasterDataItem::where('category', 'destinations')
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get();

                    foreach ($masterRows as $row) {
                        $meta = is_array($row->meta) ? $row->meta : [];
                        $cName = trim((string) ($meta['country'] ?? $row->code ?? ''));
                        $cityName = trim((string) $row->name);
                        $locs = is_array($meta['locations'] ?? null)
                            ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $meta['locations'])))
                            : [];
                        if ($cityName !== '') {
                            $masterDestinations[] = [
                                'country' => $cName ?: 'India',
                                'city' => $cityName,
                                'locations' => $locs,
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    $masterDestinations = [];
                }

                if (empty($masterDestinations)) {
                    $masterDestinations = [
                        ['country' => 'India', 'city' => 'Srinagar', 'locations' => ['Dal Lake', 'Mughal Gardens', 'Gulmarg', 'Pahalgam', 'Sonamarg']],
                        ['country' => 'India', 'city' => 'Manali', 'locations' => ['Near Mall Road', 'Old Manali', 'Solang Valley']],
                        ['country' => 'India', 'city' => 'Leh', 'locations' => ['Main Bazaar', 'Nubra Valley', 'Pangong Lake']],
                    ];
                }

                $masterCountries = array_values(array_unique(array_filter(array_map(fn ($d) => $d['country'], $masterDestinations))));
                sort($masterCountries, SORT_NATURAL | SORT_FLAG_CASE);
                if ($selectedCountry === '' && count($masterCountries) === 1) {
                    $selectedCountry = $masterCountries[0];
                }
                $hasSelectedCountry = $selectedCountry !== '' && collect($masterCountries)->contains(
                    fn ($c) => mb_strtolower($c) === mb_strtolower($selectedCountry)
                );
            @endphp
            <div data-hotel-panel="location" class="hotel-tab-panel space-y-5 {{ $initialTab === 'location' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="country" class="block text-xs font-semibold text-slate-600 mb-1">Country <span class="text-rose-500">*</span></label>
                        <select name="country" id="country" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="">Select Country</option>
                            @foreach ($masterCountries as $countryOpt)
                                @php
                                    $isCountrySelected = $selectedCountry !== '' && mb_strtolower($countryOpt) === mb_strtolower($selectedCountry);
                                @endphp
                                <option value="{{ $countryOpt }}" {{ $isCountrySelected ? 'selected' : '' }}>{{ $countryOpt }}</option>
                            @endforeach
                            @if ($selectedCountry !== '' && !$hasSelectedCountry)
                                <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
                            @endif
                        </select>
                        @error('country') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="city" class="block text-xs font-semibold text-slate-600 mb-1">City <span class="text-rose-500">*</span></label>
                        <select name="city" id="city" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="">Select City</option>
                            @if ($selectedCity !== '')
                                <option value="{{ $selectedCity }}" selected>{{ $selectedCity }}</option>
                            @endif
                        </select>
                        @error('city') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="location" class="block text-xs font-semibold text-slate-600 mb-1">Location Area / Landmark <span class="text-rose-500">*</span></label>
                        <select name="location" id="location" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="">Select Location</option>
                            @if ($selectedLocation !== '')
                                <option value="{{ $selectedLocation }}" selected>{{ $selectedLocation }}</option>
                            @endif
                        </select>
                        @error('location') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="state" class="block text-xs font-semibold text-slate-600 mb-1">State / Province <span class="text-rose-500">*</span></label>
                        <input type="text" name="state" id="state" value="{{ old('state', $hotel->state ?? '') }}" required placeholder="e.g. Jammu & Kashmir"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('state') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="address" class="block text-xs font-semibold text-slate-600 mb-1">Full Street Address <span class="text-rose-500">*</span></label>
                        <input type="text" name="address" id="address" value="{{ old('address', $hotel->address ?? '') }}" required placeholder="e.g. 123 Boulevard Road, Dal Lake"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('address') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="map_url" class="block text-xs font-semibold text-slate-600 mb-1">Google Maps Embed URL</label>
                        <textarea name="map_url" id="map_url" rows="2" placeholder="Paste Google Maps embed URL (https://www.google.com/maps/embed?...) or Google Maps share link"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ old('map_url', $hotel->map_url ?? '') }}</textarea>
                        @error('map_url') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <span class="block text-xs font-semibold text-slate-600 mb-2">Map Preview</span>
                        <div id="location-map-preview-wrap" class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative">
                            <iframe id="location-map-iframe"
                                src="about:blank"
                                width="100%"
                                height="100%"
                                style="border:0;"
                                allowfullscreen=""
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                class="hidden w-full h-full"></iframe>
                            <div id="location-map-empty" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                                <i class="fa-solid fa-map-location-dot text-2xl text-slate-300 mb-2"></i>
                                <span>Select a Location / City or paste a Google Maps Embed URL above to preview the map.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: PRICING SETTINGS --}}
            <div data-hotel-panel="pricing" class="hotel-tab-panel space-y-5 {{ $initialTab === 'pricing' ? '' : 'hidden' }}">
                @include('admin.partials.pricing-tab', [
                    'model' => $hotel ?? null,
                    'pricing' => $hotelPricing,
                ])
            </div>

            {{-- TAB 4: AMENITIES & POLICIES --}}
            <div data-hotel-panel="amenities" class="hotel-tab-panel space-y-6 {{ $initialTab === 'amenities' ? '' : 'hidden' }}">
                {{-- Amenities Always-List Rich Editor --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="amenities-editor" class="block text-xs font-bold text-slate-700">Amenities &amp; Facilities</label>
                        <span id="amenities-item-count" class="text-[10px] font-semibold px-2 py-0.5 rounded-full border bg-blue-50 text-primary border-blue-200">
                            {{ count($amenitiesList) }} {{ count($amenitiesList) === 1 ? 'item' : 'items' }}
                        </span>
                    </div>

                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                        <div class="flex items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="Amenities formatting">
                            <button type="button" onmousedown="event.preventDefault()" onclick="execAmenitiesCmd('bold')" title="Bold"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-bold"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execAmenitiesCmd('italic')" title="Italic"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-italic"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execAmenitiesCmd('underline')" title="Underline"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-underline"></i>
                            </button>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execAmenitiesCmd('removeFormat')" title="Clear Formatting"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-eraser"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execAmenitiesCmd('undo')" title="Undo"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execAmenitiesCmd('redo')" title="Redo"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-rotate-right"></i>
                            </button>
                        </div>

                        <div class="relative">
                            <div id="amenities-editor"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 class="min-h-[140px] max-h-[280px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_li]:leading-relaxed"><ul>@forelse ($amenitiesList as $item)<li>{!! preg_replace('/<(b|strong|i|em|u)\b[^>]*>/i', '<$1>', strip_tags((string) $item, '<b><strong><i><em><u>')) !!}</li>@empty<li><br></li>@endforelse</ul></div>
                            <span id="amenities-placeholder" class="pointer-events-none absolute top-3 left-8 text-xs text-slate-400 {{ count($amenitiesList) > 0 ? 'hidden' : '' }}">
                                e.g. Free High-Speed Wi-Fi, Swimming Pool, Multi-Cuisine Restaurant...
                            </span>
                        </div>
                    </div>

                    <div id="amenities-hidden-inputs">
                        @foreach ($amenitiesList as $item)
                            <input type="hidden" name="amenities[]" value="{{ $item }}">
                        @endforeach
                    </div>
                </div>

                {{-- Hotel Rules & Policies --}}
                <div class="space-y-4 pt-2 border-t border-slate-100">
                    <div class="p-4 bg-slate-50/80 border border-slate-200/80 rounded-xl space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                            <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-clock text-primary text-xs"></i> Check-in &amp; Check-out Rules
                            </span>
                            <button type="button" onclick="resetCoreRuleDescriptions()" class="text-[11px] font-semibold text-primary hover:underline transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-rotate text-[10px]"></i> Sync Timings
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            <div>
                                <label for="core-rule-checkin" class="block text-[11px] font-semibold text-slate-600 mb-1">1. Check-in Policy</label>
                                <input type="hidden" name="hotel_rules[0][title]" value="Check-in">
                                <textarea id="core-rule-checkin" name="hotel_rules[0][description]" rows="2" placeholder="e.g. From 12:00 PM."
                                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">{{ $checkInDesc }}</textarea>
                            </div>
                            <div>
                                <label for="core-rule-checkout" class="block text-[11px] font-semibold text-slate-600 mb-1">2. Check-out Policy</label>
                                <input type="hidden" name="hotel_rules[1][title]" value="Check-out">
                                <textarea id="core-rule-checkout" name="hotel_rules[1][description]" rows="2" placeholder="e.g. Until 11:00 AM."
                                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">{{ $checkOutDesc }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center flex-wrap gap-1.5">
                                <span class="text-[11px] font-semibold text-slate-600 mr-1">Quick Rules:</span>
                                <button type="button" onclick="addCustomRule('Cancellation', 'Free cancellation up to 48 hours before check-in.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-md text-[10px] font-semibold transition cursor-pointer">+ Cancellation</button>
                                <button type="button" onclick="addCustomRule('Pets', 'Pets are not allowed on the hotel premises.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-md text-[10px] font-semibold transition cursor-pointer">+ Pets</button>
                                <button type="button" onclick="addCustomRule('Accepted Payment', 'Credit/Debit Cards, Net Banking, UPI, and Cash accepted.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-md text-[10px] font-semibold transition cursor-pointer">+ Accepted Payment</button>
                                <button type="button" onclick="addCustomRule('Smoking', 'Smoking is prohibited inside rooms and indoor areas.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-md text-[10px] font-semibold transition cursor-pointer">+ Smoking</button>
                            </div>
                            <button type="button" onclick="addCustomRule()" class="px-3 py-1.5 bg-primary text-white hover:bg-blue-700 text-[11px] font-bold rounded-lg flex items-center gap-1 transition shadow-sm cursor-pointer">
                                <i class="fa-solid fa-plus"></i> Add Custom Rule
                            </button>
                        </div>

                        <div id="custom-rules-container" class="space-y-3">
                            @forelse ($customRules as $cIdx => $customRule)
                                @php
                                    $cTitle = is_array($customRule) ? ($customRule['title'] ?? '') : '';
                                    $cDesc = is_array($customRule) ? ($customRule['description'] ?? '') : (string) $customRule;
                                    $cNumber = $cIdx + 2;
                                @endphp
                                <div class="custom-rule-card p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2.5 relative" id="custom-rule-row-{{ $cNumber }}">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                            <i class="fa-solid fa-list-check text-slate-400"></i> Custom Rule #<span class="custom-rule-index">{{ $loop->iteration }}</span>
                                        </span>
                                        <button type="button" onclick="removeCustomRule('custom-rule-row-{{ $cNumber }}')" class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                                            <i class="fa-solid fa-trash-can"></i> Remove
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Rule Title <span class="text-rose-500">*</span></label>
                                            <input type="text" name="hotel_rules[{{ $cNumber }}][title]" value="{{ $cTitle }}" required placeholder="e.g. Smoking Policy"
                                                class="custom-rule-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Rule Description <span class="text-rose-500">*</span></label>
                                            <textarea name="hotel_rules[{{ $cNumber }}][description]" rows="2" required placeholder="Detailed terms and instructions..."
                                                class="custom-rule-desc-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">{{ $cDesc }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div id="no-custom-rules-msg" class="p-4 bg-slate-50/50 border border-dashed border-slate-200 rounded-xl text-center text-xs text-slate-400">
                                    No custom rules added yet. Click &ldquo;Add Custom Rule&rdquo; or use a quick rule above.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 4: ROOMS --}}
            <div data-hotel-panel="rooms" class="hotel-tab-panel space-y-5 {{ $initialTab === 'rooms' ? '' : 'hidden' }}">
                <div class="flex justify-end">
                    <button type="button" onclick="addRoomType()" class="px-3 py-1.5 bg-primary text-white hover:bg-blue-700 text-[11px] font-bold rounded-lg flex items-center gap-1 transition shadow-sm cursor-pointer">
                        <i class="fa-solid fa-plus"></i> Add Room Category
                    </button>
                </div>

                <div id="room-types-container" class="space-y-4">
                    @foreach ($roomTypes as $idx => $room)
                        @php
                            $rName = is_array($room) ? ($room['name'] ?? '') : (string) $room;
                            $rPrice = is_array($room) && isset($room['price']) ? $room['price'] : '';
                            $rCapacity = is_array($room) && isset($room['capacity']) ? $room['capacity'] : '2 Adults';
                            $rDesc = is_array($room) && isset($room['description']) ? $room['description'] : '';
                            $rImg = is_array($room) ? ($room['existing_image'] ?? ($room['image'] ?? '')) : '';
                        @endphp
                        <div class="room-type-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3 relative" id="room-card-{{ $idx }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-door-open text-slate-400"></i> Room Category #<span class="room-index">{{ $loop->iteration }}</span>
                                </span>
                                <button type="button" onclick="removeRoomType('room-card-{{ $idx }}')" class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                                    <i class="fa-solid fa-trash-can"></i> Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Room Name <span class="text-rose-500">*</span></label>
                                    <input type="text" name="room_types[{{ $idx }}][name]" value="{{ $rName }}" required placeholder="e.g. Deluxe Room"
                                        class="room-name-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Price / Night (₹) <span class="text-rose-500">*</span></label>
                                    <input type="number" step="0.01" min="0" name="room_types[{{ $idx }}][price]" value="{{ $rPrice }}" required placeholder="e.g. 3999"
                                        class="room-price-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Guests / Capacity</label>
                                    <input type="text" name="room_types[{{ $idx }}][capacity]" value="{{ $rCapacity }}" placeholder="e.g. 2 Adults"
                                        class="room-capacity-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Bed &amp; Feature Details</label>
                                    <input type="text" name="room_types[{{ $idx }}][description]" value="{{ $rDesc }}" placeholder="e.g. 1 King Bed, Mountain View"
                                        class="room-desc-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Room Photo</label>
                                    <div class="flex items-center gap-3">
                                        <div class="w-16 h-11 rounded-lg bg-white border border-slate-200 overflow-hidden flex items-center justify-center shrink-0" id="room-preview-box-{{ $idx }}">
                                            @if ($rImg)
                                                <img src="{{ $rImg }}" class="w-full h-full object-cover">
                                            @else
                                                <i class="fa-regular fa-image text-slate-300 text-base"></i>
                                            @endif
                                        </div>
                                        <input type="hidden" name="room_types[{{ $idx }}][existing_image]" value="{{ $rImg }}" class="room-existing-image-input">
                                        <input type="file" name="room_type_images[{{ $idx }}]" accept="image/*" onchange="previewRoomImage(this, {{ $idx }})"
                                            class="room-file-input text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 transition cursor-pointer">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- TAB 6: AVAILABILITY CALENDAR & DATE PRICING --}}
            <div data-hotel-panel="availability" class="hotel-tab-panel space-y-5 {{ $initialTab === 'availability' ? '' : 'hidden' }}">
                @include('admin.partials.availability-tab', [
                    'model' => $hotel ?? null,
                    'defaultAdultPrice' => ($hotelPricing['price_type'] ?? 'by_person') === 'fixed'
                        ? ($hotelPricing['fixed_price'] ?? ($hotel->price ?? ''))
                        : ($hotelPricing['adult_price'] ?? ($hotel->price ?? '')),
                    'defaultChild2to5Price' => $hotelPricing['child_2_5_price'] ?? '',
                    'defaultChild6to11Price' => $hotelPricing['child_6_11_price'] ?? '',
                    'defaultInfantPrice' => $hotelPricing['infant_price'] ?? '',
                ])
            </div>

            {{-- TAB 6: PHOTO GALLERY --}}
            <div data-hotel-panel="gallery" class="hotel-tab-panel space-y-5 {{ $initialTab === 'gallery' ? '' : 'hidden' }}">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="border-2 border-dashed border-slate-200 hover:border-primary/50 transition rounded-xl p-6 bg-slate-50/50 text-center relative cursor-pointer flex flex-col items-center justify-center">
                            <input type="file" name="image_files[]" id="image-files-input" multiple accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="handleFileSelect(this)">
                            <div class="space-y-1 pointer-events-none">
                                <i class="fa-solid fa-cloud-arrow-up text-3xl text-slate-400"></i>
                                <p class="text-xs font-bold text-slate-700">Upload New Files</p>
                                <p class="text-[10px] text-slate-400">Drag &amp; drop or click to choose JPEG, PNG, WEBP files.</p>
                            </div>
                        </div>

                        <button type="button" onclick="openServerMediaModal()"
                            class="border-2 border-dashed border-slate-200 hover:border-primary/50 hover:bg-blue-50/30 transition rounded-xl p-6 bg-slate-50/50 text-center flex flex-col items-center justify-center gap-1 cursor-pointer group">
                            <i class="fa-solid fa-folder-open text-3xl text-primary/70 group-hover:text-primary transition"></i>
                            <span class="text-xs font-bold text-slate-700 mt-0.5">Choose Already Uploaded Files</span>
                            <span class="text-[10px] text-slate-400">Browse and select images already saved on the server.</span>
                        </button>
                    </div>

                    <input type="hidden" name="primary_image" id="primary-image-input" value="{{ $primaryImageValue }}">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Gallery &amp; Primary Cover Preview</label>
                        <p class="text-[10px] text-slate-400 mb-3"><i class="fa-solid fa-circle-info text-amber-500"></i> Click the gold star (<i class="fa-solid fa-star text-amber-400"></i>) to set the cover image, or the trash icon to remove an image.</p>

                        <div id="gallery-preview-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                            @foreach ($existingImages as $idx => $img)
                                @php
                                    $resolvedImg = (str_starts_with($img, 'http') || str_starts_with($img, '/')) ? $img : asset($img);
                                    $isPrimary = $primaryImageValue === $img;
                                @endphp
                                <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm gallery-preview-card saved-gallery-card"
                                     id="preview-saved-{{ $idx }}"
                                     data-primary-key="{{ $img }}"
                                     data-image-src="{{ $resolvedImg }}">
                                    <input type="hidden" name="existing_images[]" value="{{ $img }}">
                                    <img src="{{ $resolvedImg }}" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/600x400?text=Image+Not+Found'">
                                    <span class="cover-pill {{ $isPrimary ? '' : 'hidden' }} absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                                        <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                                            <i class="fa-solid fa-star {{ $isPrimary ? 'text-amber-400' : 'text-slate-400 hover:text-amber-400' }}"></i>
                                        </button>
                                        <button type="button" onclick="removeSavedGalleryImage(this)" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach

                            <div class="col-span-full py-8 text-center text-slate-400 border border-dashed border-slate-200 rounded-lg bg-slate-50/20" id="empty-gallery-msg" style="{{ count($existingImages) > 0 ? 'display: none;' : '' }}">
                                <i class="fa-regular fa-image text-3xl mb-1.5 text-slate-300 block"></i>
                                No photos added yet. Upload files or choose from server.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 6: SEO META TAGS --}}
            <div data-hotel-panel="seo" class="hotel-tab-panel space-y-5 {{ $initialTab === 'seo' ? '' : 'hidden' }}">
                @include('admin.partials.seo-tab', [
                    'model' => $hotel ?? null,
                    'titleFieldId' => 'name',
                    'defaultTitle' => ($hotel->name ?? 'Hotel') . ' - Travel Shravel',
                    'defaultCanonicalUrl' => !empty($hotel?->slug) ? url('/hotels/' . $hotel->slug) : url('/hotels'),
                ])
            </div>

            {{-- TAB 7: PREVIEW & PUBLISH --}}
            <div data-hotel-panel="preview" class="hotel-tab-panel space-y-5 {{ $initialTab === 'preview' ? '' : 'hidden' }}">
                <div class="pb-4 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2 mb-2.5">
                        <span id="preview-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                        <span id="preview-featured-badge" class="hidden px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">Featured</span>
                        <span id="preview-stars-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-primary border border-blue-100">★★★ 3 Stars</span>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                        <div>
                            <h2 id="preview-title" class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight">Untitled Hotel</h2>
                            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-primary"></i>
                                <span id="preview-location-full">Location not specified</span>
                            </p>
                        </div>
                        <div class="bg-blue-50/70 border border-blue-100 rounded-xl px-4 py-2.5 text-left md:text-right shrink-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Base Price / Night</span>
                            <span id="preview-price" class="text-xl font-extrabold text-primary">₹0.00</span>
                        </div>
                    </div>
                </div>

                <div class="relative rounded-2xl overflow-hidden h-56 sm:h-72 bg-slate-100 border border-slate-200">
                    <img id="preview-cover-img" src="https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80" alt="Hotel Cover Preview" class="w-full h-full object-cover">
                    <div id="preview-cover-badge" class="absolute top-3 left-3 bg-slate-900/70 backdrop-blur-sm text-white text-[10px] font-semibold px-3 py-1 rounded-full">
                        Primary Cover Preview
                    </div>
                </div>

                <div id="preview-thumbs" class="hidden grid grid-cols-4 sm:grid-cols-6 gap-2"></div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Check-in</span>
                        <span id="preview-checkin" class="text-xs font-bold text-slate-800 mt-0.5 block">12:00 PM</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Check-out</span>
                        <span id="preview-checkout" class="text-xs font-bold text-slate-800 mt-0.5 block">11:00 AM</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Internet</span>
                        <span id="preview-internet" class="text-xs font-bold text-slate-800 mt-0.5 block">Free Wi-Fi</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Dining</span>
                        <span id="preview-dining" class="text-xs font-bold text-slate-800 mt-0.5 block">Available</span>
                    </div>
                </div>

                {{-- Pricing Summary (from Pricing Tab) --}}
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Pricing Summary</h5>
                        <button type="button" onclick="goToHotelTab('pricing')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Pricing</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/70">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Pricing Mode</span>
                            <span id="preview-pricing-mode" class="text-xs font-bold text-slate-800 mt-0.5 block">Price by person</span>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/70">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Adult / Child (2-5y) / Child (6-11y) / Infant</span>
                            <span id="preview-pricing-rates" class="text-xs font-bold text-slate-800 mt-0.5 block">-</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Overview</h5>
                        <button type="button" onclick="goToHotelTab('general')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Info</button>
                    </div>
                    <div id="preview-description" class="text-xs text-slate-600 leading-relaxed [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline">No description entered yet.</div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                        <div class="flex items-center justify-between mb-2.5">
                            <h5 class="text-xs font-bold text-primary uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-bell-concierge"></i> Amenities
                            </h5>
                            <button type="button" onclick="goToHotelTab('amenities')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                        </div>
                        <ul id="preview-amenities" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs text-slate-600"></ul>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Room Categories</h5>
                        <button type="button" onclick="goToHotelTab('rooms')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Rooms</button>
                    </div>
                    <div id="preview-rooms" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Calendar Availability</h5>
                        <button type="button" onclick="goToHotelTab('availability')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Availability</button>
                    </div>
                    <div id="preview-availability-summary" class="text-xs text-slate-600 bg-slate-50 p-3 rounded-xl border border-slate-200/70">Default availability across all dates.</div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Hotel Rules &amp; Policies</h5>
                        <button type="button" onclick="goToHotelTab('amenities')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Rules</button>
                    </div>
                    <div id="preview-rules" class="space-y-2"></div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Hotel Location Map</h5>
                        <button type="button" onclick="goToHotelTab('location')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Location</button>
                    </div>
                    <div class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative">
                        <iframe id="preview-map-iframe"
                            src="about:blank"
                            width="100%"
                            height="100%"
                            style="border:0;"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            class="hidden w-full h-full"></iframe>
                        <div id="preview-map-empty" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                            <i class="fa-solid fa-map-location-dot text-2xl text-slate-300 mb-2"></i>
                            <span>No location or map embed URL entered yet.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Action -->
            <div class="border-t border-slate-100 pt-5 mt-6 flex items-center justify-between gap-3">
                <a href="{{ route('admin.hotels.index') }}" class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition text-center">
                    Cancel
                </a>

                <button type="submit" id="hotel-save-btn"
                    class="py-2.5 px-7 bg-primary hover:bg-blue-700 active:scale-95 text-white rounded-lg text-xs font-semibold shadow-md transition inline-flex items-center justify-center gap-2 cursor-pointer">
                    <i id="hotel-save-icon" class="fa-solid fa-check text-[11px]"></i>
                    <span id="hotel-save-label">Save</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Server Media Picker Modal -->
<div id="server-media-modal" class="hidden fixed inset-0 z-[1000] bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) closeServerMediaModal()">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-folder-open text-primary"></i> Choose Uploaded Files from Server
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Select one or more previously uploaded images to include in this hotel's gallery.</p>
            </div>
            <button type="button" onclick="closeServerMediaModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="server-media-search" oninput="renderServerMediaGrid()" placeholder="Filter by filename or folder (e.g. hotels, tours)..."
                    class="w-full pl-8 pr-3 py-1.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
            </div>
            <button type="button" onclick="loadServerMedia(true)" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer">
                <i class="fa-solid fa-rotate-right text-[11px]"></i> Refresh
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5">
            <div id="server-media-loading" class="py-12 text-center text-slate-400 text-xs">
                <i class="fa-solid fa-circle-notch fa-spin text-2xl text-primary mb-2 block"></i>
                Loading uploaded images from server...
            </div>
            <div id="server-media-empty" class="hidden py-12 text-center text-slate-400 text-xs">
                <i class="fa-regular fa-images text-3xl text-slate-300 mb-2 block"></i>
                No uploaded images found on the server yet. Upload local files first to build your library.
            </div>
            <div id="server-media-grid" class="hidden grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5"></div>
        </div>

        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-3">
            <span id="server-media-selected-count" class="text-xs font-semibold text-slate-500">0 files selected</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeServerMediaModal()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="server-media-confirm-btn" onclick="addSelectedServerMedia()" disabled
                    class="px-5 py-2 bg-primary hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed text-white rounded-lg text-xs font-semibold shadow-sm transition cursor-pointer">
                    Add Selected
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const hotelTabsOrder = ['general', 'location', 'pricing', 'amenities', 'rooms', 'availability', 'gallery', 'seo', 'preview'];
    let currentHotelTab = @json($initialTab);
    const savedHotelPrice = {{ (float) ($hotel->price ?? 0) }};

    let customRuleCounter = {{ count($customRules) + 2 }};
    let roomCounter = {{ count($roomTypes) }};
    let galleryCardCounter = {{ count($existingImages) }};
    let selectedLocalFiles = [];
    let serverMediaFiles = [];
    let serverMediaLoaded = false;
    const serverMediaSelectedUrls = new Set();

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function goToHotelTab(tabKey) {
        if (!hotelTabsOrder.includes(tabKey)) return;
        currentHotelTab = tabKey;

        const activeTabInput = document.getElementById('hotel-active-tab-input');
        if (activeTabInput) activeTabInput.value = tabKey;

        const activeTabClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t', 'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'];
        const inactiveTabClasses = ['border-transparent', 'text-slate-500', 'font-semibold', 'hover:text-slate-700'];

        document.querySelectorAll('.hotel-tab-btn').forEach(function(btn) {
            const isMatch = btn.getAttribute('data-hotel-tab') === tabKey;
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            activeTabClasses.forEach(c => btn.classList.toggle(c, isMatch));
            inactiveTabClasses.forEach(c => btn.classList.toggle(c, !isMatch));
        });

        document.querySelectorAll('.hotel-tab-panel').forEach(function(panel) {
            const isMatch = panel.getAttribute('data-hotel-panel') === tabKey;
            panel.classList.toggle('hidden', !isMatch);
        });

        if (tabKey === 'location') {
            updateMapPreviews();
        } else if (tabKey === 'preview') {
            renderHotelPreview();
        }
        window.syncAdminTabQueryParam?.(tabKey);
    }

    // Toast notification helpers
    let hotelToastTimer = null;

    function showHotelToast(message, type = 'success', title = null) {
        const toast = document.getElementById('hotel-toast');
        const iconWrap = document.getElementById('hotel-toast-icon');
        const titleEl = document.getElementById('hotel-toast-title');
        const msgEl = document.getElementById('hotel-toast-message');
        if (!toast) return;

        clearTimeout(hotelToastTimer);
        if (type === 'error') {
            iconWrap.className = 'w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0';
            iconWrap.innerHTML = '<i class="fa-solid fa-circle-exclamation text-base"></i>';
            titleEl.textContent = title || 'Validation Error';
        } else {
            iconWrap.className = 'w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0';
            iconWrap.innerHTML = '<i class="fa-solid fa-circle-check text-base"></i>';
            titleEl.textContent = title || 'Saved Successfully';
        }

        msgEl.textContent = message || '';
        toast.classList.remove('hidden');
        requestAnimationFrame(function() {
            toast.classList.remove('translate-y-2', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');
        });

        hotelToastTimer = setTimeout(hideHotelToast, 3500);
    }

    function hideHotelToast() {
        const toast = document.getElementById('hotel-toast');
        if (!toast) return;
        toast.classList.add('translate-y-2', 'opacity-0');
        toast.classList.remove('translate-y-0', 'opacity-100');
        setTimeout(() => toast.classList.add('hidden'), 250);
    }

    // Google Maps Live Embed Preview
    const resolveMapEndpoint = @json(route('admin.tours.resolve-map'));
    const resolvedMapCache = new Map();
    let resolveMapAbort = null;

    function extractDirectGoogleMapsEmbedUrl(raw) {
        const trimmed = (raw || '').trim();
        if (!trimmed) return null;

        let candidate = trimmed;
        const iframeMatch = trimmed.match(/<iframe[^>]+src=["']([^"']+)["']/i);
        if (iframeMatch && iframeMatch[1]) {
            candidate = iframeMatch[1].trim();
        }

        try {
            const url = new URL(candidate);
            const host = url.hostname.toLowerCase();
            if (!['http:', 'https:'].includes(url.protocol)) return null;

            const isGoogleHost = /(^|\.)google\.[a-z.]+$/.test(host) || /^maps\.google\.[a-z.]+$/.test(host);
            if (!isGoogleHost) return null;

            if (url.pathname.includes('/maps/embed') || url.searchParams.get('output') === 'embed') {
                return candidate;
            }

            const coordBangMatch = candidate.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);
            if (coordBangMatch) {
                return `https://maps.google.com/maps?q=${coordBangMatch[1]},${coordBangMatch[2]}&z=14&output=embed`;
            }

            const coordAtMatch = candidate.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
            if (coordAtMatch) {
                return `https://maps.google.com/maps?q=${coordAtMatch[1]},${coordAtMatch[2]}&z=13&output=embed`;
            }

            const qParam = url.searchParams.get('q') || url.searchParams.get('query');
            if (qParam) {
                return `https://maps.google.com/maps?q=${encodeURIComponent(qParam)}&z=13&output=embed`;
            }

            const placeMatch = url.pathname.match(/\/maps\/place\/([^/]+)/i);
            if (placeMatch && placeMatch[1]) {
                const place = decodeURIComponent(placeMatch[1].replace(/\+/g, ' '));
                return `https://maps.google.com/maps?q=${encodeURIComponent(place)}&z=13&output=embed`;
            }
        } catch (err) {
            return null;
        }

        return null;
    }

    function applyMapEmbedUrl(embedUrl) {
        const pairs = [
            { iframeId: 'location-map-iframe', emptyId: 'location-map-empty' },
            { iframeId: 'preview-map-iframe', emptyId: 'preview-map-empty' },
        ];

        pairs.forEach(function(pair) {
            const iframe = document.getElementById(pair.iframeId);
            const empty = document.getElementById(pair.emptyId);
            if (!iframe || !empty) return;

            if (embedUrl) {
                if (iframe.getAttribute('src') !== embedUrl) {
                    iframe.setAttribute('src', embedUrl);
                }
                iframe.classList.remove('hidden');
                empty.classList.add('hidden');
            } else {
                iframe.setAttribute('src', 'about:blank');
                iframe.classList.add('hidden');
                empty.classList.remove('hidden');
            }
        });
    }

    async function updateMapPreviews() {
        const rawMapUrl = document.getElementById('map_url')?.value.trim() || '';
        const fallbackQuery = [
            document.getElementById('name')?.value.trim() || '',
            document.getElementById('location')?.value.trim() || '',
            document.getElementById('city')?.value.trim() || '',
            document.getElementById('state')?.value.trim() || '',
            document.getElementById('country')?.value.trim() || '',
        ].filter(Boolean).join(', ');

        if (!rawMapUrl) {
            applyMapEmbedUrl(fallbackQuery ? `https://maps.google.com/maps?q=${encodeURIComponent(fallbackQuery)}&z=12&output=embed` : null);
            return;
        }

        const directEmbed = extractDirectGoogleMapsEmbedUrl(rawMapUrl);
        if (directEmbed) {
            applyMapEmbedUrl(directEmbed);
            return;
        }

        if (resolvedMapCache.has(rawMapUrl)) {
            const cachedEmbed = resolvedMapCache.get(rawMapUrl);
            applyMapEmbedUrl(cachedEmbed || (fallbackQuery ? `https://maps.google.com/maps?q=${encodeURIComponent(fallbackQuery)}&z=12&output=embed` : null));
            return;
        }

        if (resolveMapAbort) resolveMapAbort.abort();
        resolveMapAbort = new AbortController();

        try {
            const csrfToken = document.querySelector('#hotel-property-form input[name="_token"]')?.value || '';
            const res = await fetch(resolveMapEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ url: rawMapUrl }),
                signal: resolveMapAbort.signal,
            });
            const data = await res.json();
            const resolvedEmbed = data?.embed_url || null;
            resolvedMapCache.set(rawMapUrl, resolvedEmbed);
            applyMapEmbedUrl(resolvedEmbed || (fallbackQuery ? `https://maps.google.com/maps?q=${encodeURIComponent(fallbackQuery)}&z=12&output=embed` : null));
        } catch (err) {
            if (err.name === 'AbortError') return;
            applyMapEmbedUrl(fallbackQuery ? `https://maps.google.com/maps?q=${encodeURIComponent(fallbackQuery)}&z=12&output=embed` : null);
        }
    }

    function validateTabPanel(tabKey) {
        const panel = document.querySelector(`[data-hotel-panel="${tabKey}"]`);
        if (!panel) return true;

        if (tabKey === 'rooms') {
            const cards = Array.from(panel.querySelectorAll('.room-type-card'));
            for (const card of cards) {
                const nameEl = card.querySelector('.room-name-input');
                const priceEl = card.querySelector('.room-price-input');
                if (nameEl && !nameEl.value.trim()) {
                    goToHotelTab('rooms');
                    nameEl.focus();
                    nameEl.reportValidity();
                    return false;
                }
                if (priceEl && (priceEl.value === '' || parseFloat(priceEl.value) < 0)) {
                    goToHotelTab('rooms');
                    priceEl.focus();
                    priceEl.reportValidity();
                    return false;
                }
            }
            return true;
        }

        const requiredInputs = panel.querySelectorAll('input[required], textarea[required], select[required]');
        for (const el of requiredInputs) {
            if (!el.checkValidity()) {
                goToHotelTab(tabKey);
                el.focus();
                el.reportValidity();
                return false;
            }
        }
        return true;
    }

    function resolveErrorTab(fieldName) {
        if (['country', 'city', 'location', 'state', 'address', 'map_url'].includes(fieldName)) return 'location';
        if (fieldName === 'price' || fieldName.startsWith('pricing_settings')) return 'pricing';
        if (fieldName.startsWith('amenities') || fieldName.startsWith('hotel_rules')) return 'amenities';
        if (fieldName.startsWith('room_types') || fieldName.startsWith('room_type_images')) return 'rooms';
        if (fieldName === 'availability_json' || fieldName.startsWith('availability')) return 'availability';
        if (fieldName.startsWith('existing_images') || fieldName.startsWith('image_files') || fieldName === 'primary_image') return 'gallery';
        if (fieldName.startsWith('seo')) return 'seo';
        return 'general';
    }

    function syncSavedGallery(images, primaryImage) {
        const filesInput = document.getElementById('image-files-input');
        const hadLocalFiles = selectedLocalFiles.length > 0 || (filesInput && filesInput.files && filesInput.files.length > 0);
        if (!hadLocalFiles) return;

        selectedLocalFiles = [];
        serverMediaLoaded = false;
        if (filesInput) filesInput.value = '';
        const previewGrid = document.getElementById('gallery-preview-grid');
        if (!previewGrid) return;

        previewGrid.querySelectorAll('.gallery-preview-card').forEach(el => el.remove());
        document.getElementById('primary-image-input').value = primaryImage || '';
        (images || []).forEach(function(url) {
            appendSavedGalleryCard(url);
        });
        checkEmptyGallery();
        if (primaryImage) setAsPrimary(primaryImage);
    }

    function syncSavedRooms(savedRooms) {
        if (!Array.isArray(savedRooms)) return;
        const cards = Array.from(document.querySelectorAll('#room-types-container .room-type-card'));
        cards.forEach(function(card, idx) {
            const fileInput = card.querySelector('.room-file-input');
            const existingInput = card.querySelector('.room-existing-image-input');
            if (savedRooms[idx] && savedRooms[idx].image && existingInput) {
                existingInput.value = savedRooms[idx].image;
            }
            if (fileInput) fileInput.value = '';
        });
    }

    function renderHotelPreview() {
        const name = document.getElementById('name')?.value.trim() || '';
        const stars = parseInt(document.getElementById('stars')?.value || '3', 10) || 3;
        const pricingMode = document.getElementById('pricing_price_type')?.value || 'by_person';
        const fixedPriceVal = document.getElementById('pricing_fixed_price')?.value || '';
        const adultPriceVal = document.getElementById('pricing_adult_price')?.value || '';
        const child2to5Val = document.getElementById('pricing_child_2_5_price')?.value || '';
        const child6to11Val = document.getElementById('pricing_child_6_11_price')?.value || '';
        const infantPriceVal = document.getElementById('pricing_infant_price')?.value || '';
        const derivedRaw = pricingMode === 'fixed' ? fixedPriceVal : adultPriceVal;
        const priceVal = derivedRaw !== '' ? (parseFloat(derivedRaw) || 0) : savedHotelPrice;
        const checkIn = document.getElementById('check_in_time')?.value.trim() || '12:00 PM';
        const checkOut = document.getElementById('check_out_time')?.value.trim() || '11:00 AM';
        const internet = document.getElementById('internet')?.value === '1' ? 'Free Wi-Fi' : 'No Wi-Fi';
        const dining = document.getElementById('dining')?.value === '1' ? 'Available' : 'Not Available';
        const isActive = document.getElementById('is_active')?.checked ?? true;
        const isFeatured = document.getElementById('is_featured')?.checked ?? false;
        const description = document.getElementById('description')?.value.trim() || '';

        const loc = document.getElementById('location')?.value.trim() || '';
        const address = document.getElementById('address')?.value.trim() || '';
        const city = document.getElementById('city')?.value.trim() || '';
        const state = document.getElementById('state')?.value.trim() || '';
        const country = document.getElementById('country')?.value.trim() || '';

        const statusBadge = document.getElementById('preview-status-badge');
        if (statusBadge) {
            statusBadge.textContent = isActive ? 'Active' : 'Draft (Inactive)';
            statusBadge.className = isActive
                ? 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200'
                : 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200';
        }

        document.getElementById('preview-featured-badge').classList.toggle('hidden', !isFeatured);
        document.getElementById('preview-stars-badge').textContent = `${'★'.repeat(stars)} ${stars} ${stars === 1 ? 'Star' : 'Stars'}`;
        document.getElementById('preview-title').textContent = name || 'Untitled Hotel';
        document.getElementById('preview-price').textContent = '₹' + priceVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const locationParts = [address, loc, city, state, country].filter(Boolean);
        document.getElementById('preview-location-full').textContent = locationParts.length ? locationParts.join(' • ') : 'Location not specified';

        document.getElementById('preview-checkin').textContent = checkIn;
        document.getElementById('preview-checkout').textContent = checkOut;
        document.getElementById('preview-internet').textContent = internet;
        document.getElementById('preview-dining').textContent = dining;

        const modeEl = document.getElementById('preview-pricing-mode');
        const ratesEl = document.getElementById('preview-pricing-rates');
        if (modeEl) modeEl.textContent = pricingMode === 'fixed' ? 'Fixed' : 'Price by person';
        if (ratesEl) {
            if (pricingMode === 'fixed') {
                ratesEl.textContent = fixedPriceVal ? `Fixed ₹${Number(fixedPriceVal).toLocaleString('en-IN')}` : `₹${priceVal.toLocaleString('en-IN')}`;
            } else {
                const a = adultPriceVal !== '' ? `A: ₹${Number(adultPriceVal).toLocaleString('en-IN')}` : null;
                const c1 = child2to5Val !== '' ? `C(2-5y): ₹${Number(child2to5Val).toLocaleString('en-IN')}` : null;
                const c2 = child6to11Val !== '' ? `C(6-11y): ₹${Number(child6to11Val).toLocaleString('en-IN')}` : null;
                const i = infantPriceVal !== '' ? `I: ₹${Number(infantPriceVal).toLocaleString('en-IN')}` : null;
                ratesEl.textContent = [a, c1, c2, i].filter(Boolean).join(' • ') || 'Not specified';
            }
        }

        const descEl = document.getElementById('preview-description');
        if (descEl) {
            if (!description) {
                descEl.innerHTML = '<span class="text-slate-400 italic">No description entered yet.</span>';
            } else {
                const hasHtml = /<[a-z][\s\S]*>/i.test(description);
                descEl.innerHTML = hasHtml ? sanitizeEditorHtml(description) : escapeHtml(description).replace(/\n/g, '<br>');
            }
        }

        // Amenities
        const amenityValues = Array.from(document.querySelectorAll('#amenities-hidden-inputs input'))
            .map(el => el.value.trim())
            .filter(Boolean);
        const amenitiesTarget = document.getElementById('preview-amenities');
        if (!amenityValues.length) {
            amenitiesTarget.innerHTML = '<li class="text-slate-400 italic">No amenities added yet.</li>';
        } else {
            amenitiesTarget.innerHTML = amenityValues.map(v => `<li class="flex items-start gap-2"><i class="fa-solid fa-check text-primary mt-0.5 text-[10px]"></i><span>${sanitizeInlineHtml(v)}</span></li>`).join('');
        }

        // Rooms
        const roomCards = Array.from(document.querySelectorAll('#room-types-container .room-type-card'));
        const roomsTarget = document.getElementById('preview-rooms');
        const filledRooms = roomCards.map(function(card) {
            const previewImg = card.querySelector('[id^="room-preview-box-"] img')?.src || '';
            return {
                name: card.querySelector('.room-name-input')?.value.trim() || '',
                price: card.querySelector('.room-price-input')?.value.trim() || '',
                capacity: card.querySelector('.room-capacity-input')?.value.trim() || '2 Adults',
                description: card.querySelector('.room-desc-input')?.value.trim() || '',
                image: previewImg,
            };
        }).filter(r => r.name || r.price);

        if (!filledRooms.length) {
            roomsTarget.innerHTML = '<p class="text-xs text-slate-400 italic col-span-full">No room categories added yet.</p>';
        } else {
            roomsTarget.innerHTML = filledRooms.map(function(r) {
                const formattedPrice = '₹' + (parseFloat(r.price || '0') || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                return `
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start gap-3">
                        ${r.image ? `<img src="${escapeHtml(r.image)}" class="w-16 h-14 rounded-lg object-cover shrink-0 border border-slate-200">` : ''}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h6 class="text-xs font-bold text-slate-800 truncate">${escapeHtml(r.name || 'Room')}</h6>
                                <span class="text-xs font-extrabold text-primary shrink-0">${formattedPrice}</span>
                            </div>
                            <p class="text-[10px] text-slate-500 mt-0.5">${escapeHtml(r.capacity)}</p>
                            ${r.description ? `<p class="text-[11px] text-slate-600 mt-1 line-clamp-2">${escapeHtml(r.description)}</p>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Availability Summary in Preview tab
        const availPreviewEl = document.getElementById('preview-availability-summary');
        if (availPreviewEl && typeof window.getAvailabilitySummary === 'function') {
            const s = window.getAvailabilitySummary();
            availPreviewEl.textContent = s.total > 0
                ? `${s.total} custom date(s) configured (${s.open} available, ${s.closed} unavailable).`
                : 'Default availability across all dates.';
        }

        // Collapsible Hotel Rules & Policies
        const rulesList = [
            { title: 'Check-in', desc: document.getElementById('core-rule-checkin')?.value.trim() || '' },
            { title: 'Check-out', desc: document.getElementById('core-rule-checkout')?.value.trim() || '' },
        ];
        document.querySelectorAll('#custom-rules-container .custom-rule-card').forEach(function(card) {
            const t = card.querySelector('.custom-rule-title-input')?.value.trim() || '';
            const d = card.querySelector('.custom-rule-desc-input')?.value.trim() || '';
            if (t || d) rulesList.push({ title: t || 'Policy', desc: d });
        });
        const rulesTarget = document.getElementById('preview-rules');
        const filledRules = rulesList.filter(r => r.title && r.desc);
        if (!filledRules.length) {
            rulesTarget.innerHTML = '<p class="text-xs text-slate-400 italic">No rules configured yet.</p>';
        } else {
            rulesTarget.innerHTML = filledRules.map(function(rule, idx) {
                return `
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden">
                        <button type="button"
                            onclick="togglePreviewRule(${idx})"
                            aria-expanded="false"
                            aria-controls="preview-rule-body-${idx}"
                            id="preview-rule-btn-${idx}"
                            class="w-full px-3.5 py-3 flex items-center justify-between gap-3 text-left hover:bg-slate-100/70 transition cursor-pointer">
                            <h6 class="text-xs font-bold text-slate-900 truncate min-w-0">${escapeHtml(rule.title)}</h6>
                            <i id="preview-rule-chevron-${idx}" class="fa-solid fa-chevron-down text-[11px] text-slate-400 transition-transform duration-200 shrink-0"></i>
                        </button>
                        <div id="preview-rule-body-${idx}" class="hidden px-3.5 pb-3.5 pt-2 border-t border-slate-200/70 bg-white">
                            <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">${escapeHtml(rule.desc)}</p>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Gallery & Cover Image
        const previewCards = Array.from(document.querySelectorAll('#gallery-preview-grid .gallery-preview-card'));
        const primaryKey = document.getElementById('primary-image-input')?.value || '';
        const coverImgEl = document.getElementById('preview-cover-img');
        const coverBadgeEl = document.getElementById('preview-cover-badge');
        const thumbsEl = document.getElementById('preview-thumbs');

        if (previewCards.length > 0) {
            const primaryCard = previewCards.find(c => c.dataset.primaryKey === primaryKey) || previewCards[0];
            coverImgEl.src = primaryCard.dataset.imageSrc;
            coverBadgeEl.textContent = primaryCard.dataset.primaryKey === primaryKey ? 'Primary Cover Image' : 'Cover Image (Auto First)';

            if (previewCards.length > 1) {
                thumbsEl.classList.remove('hidden');
                thumbsEl.innerHTML = previewCards.map(function(c) {
                    const activeRing = c === primaryCard ? 'ring-2 ring-primary' : 'border border-slate-200';
                    return `<div class="rounded-lg overflow-hidden aspect-video bg-white ${activeRing}"><img src="${escapeHtml(c.dataset.imageSrc)}" class="w-full h-full object-cover"></div>`;
                }).join('');
            } else {
                thumbsEl.classList.add('hidden');
                thumbsEl.innerHTML = '';
            }
        } else {
            coverImgEl.src = 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80';
            coverBadgeEl.textContent = 'Default Placeholder (No Photos Added Yet)';
            thumbsEl.classList.add('hidden');
            thumbsEl.innerHTML = '';
        }

        updateMapPreviews();
    }

    function togglePreviewRule(idx) {
        const body = document.getElementById(`preview-rule-body-${idx}`);
        const chevron = document.getElementById(`preview-rule-chevron-${idx}`);
        const btn = document.getElementById(`preview-rule-btn-${idx}`);
        if (!body) return;

        const isHidden = body.classList.contains('hidden');
        body.classList.toggle('hidden', !isHidden);
        if (chevron) chevron.classList.toggle('rotate-180', isHidden);
        if (btn) btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    }

    // Rules management
    function updateRuleTimings() {
        const inTime = document.getElementById('check_in_time')?.value.trim() || '12:00 PM';
        const outTime = document.getElementById('check_out_time')?.value.trim() || '11:00 AM';
        const inDesc = document.getElementById('core-rule-checkin');
        const outDesc = document.getElementById('core-rule-checkout');

        if (inDesc && /^From\s+.*\.?$/i.test(inDesc.value.trim())) {
            inDesc.value = `From ${inTime}.`;
        }
        if (outDesc && /^Until\s+.*\.?$/i.test(outDesc.value.trim())) {
            outDesc.value = `Until ${outTime}.`;
        }
    }

    function resetCoreRuleDescriptions() {
        const inTime = document.getElementById('check_in_time')?.value.trim() || '12:00 PM';
        const outTime = document.getElementById('check_out_time')?.value.trim() || '11:00 AM';
        const inDesc = document.getElementById('core-rule-checkin');
        const outDesc = document.getElementById('core-rule-checkout');
        if (inDesc) inDesc.value = `From ${inTime}.`;
        if (outDesc) outDesc.value = `Until ${outTime}.`;
    }

    function addCustomRule(title = '', desc = '') {
        const emptyMsg = document.getElementById('no-custom-rules-msg');
        if (emptyMsg) emptyMsg.remove();

        const container = document.getElementById('custom-rules-container');
        const idIndex = customRuleCounter++;
        const rowId = `custom-rule-row-${idIndex}`;
        const html = `
            <div class="custom-rule-card p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2.5 relative" id="${rowId}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                        <i class="fa-solid fa-list-check text-slate-400"></i> Custom Rule #<span class="custom-rule-index">1</span>
                    </span>
                    <button type="button" onclick="removeCustomRule('${rowId}')" class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i> Remove
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Rule Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="hotel_rules[${idIndex}][title]" value="${escapeHtml(title)}" required placeholder="e.g. Smoking Policy"
                            class="custom-rule-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Rule Description <span class="text-rose-500">*</span></label>
                        <textarea name="hotel_rules[${idIndex}][description]" rows="2" required placeholder="Detailed terms and instructions..."
                            class="custom-rule-desc-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">${escapeHtml(desc)}</textarea>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        reindexCustomRules();
    }

    function removeCustomRule(rowId) {
        document.getElementById(rowId)?.remove();
        reindexCustomRules();
        const container = document.getElementById('custom-rules-container');
        if (container && container.querySelectorAll('.custom-rule-card').length === 0) {
            container.innerHTML = '<div id="no-custom-rules-msg" class="p-4 bg-slate-50/50 border border-dashed border-slate-200 rounded-xl text-center text-xs text-slate-400">No custom rules added yet. Click &ldquo;Add Custom Rule&rdquo; or use a quick rule above.</div>';
        }
    }

    function reindexCustomRules() {
        document.querySelectorAll('#custom-rules-container .custom-rule-card').forEach(function(card, idx) {
            const el = card.querySelector('.custom-rule-index');
            if (el) el.textContent = idx + 1;
        });
    }

    // Room Categories management
    function addRoomType() {
        const container = document.getElementById('room-types-container');
        const idIndex = roomCounter++;
        const cardId = `room-card-${idIndex}`;
        const defaultPrice = document.getElementById('price')?.value || '3999';
        const html = `
            <div class="room-type-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3 relative" id="${cardId}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-door-open text-slate-400"></i> Room Category #<span class="room-index">1</span>
                    </span>
                    <button type="button" onclick="removeRoomType('${cardId}')" class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i> Remove
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Room Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="room_types[${idIndex}][name]" required placeholder="e.g. Executive Suite"
                            class="room-name-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Price / Night (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="room_types[${idIndex}][price]" value="${escapeHtml(defaultPrice)}" required placeholder="e.g. 5999"
                            class="room-price-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Guests / Capacity</label>
                        <input type="text" name="room_types[${idIndex}][capacity]" value="2 Adults" placeholder="e.g. 2 Adults"
                            class="room-capacity-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Bed &amp; Feature Details</label>
                        <input type="text" name="room_types[${idIndex}][description]" placeholder="e.g. King Bed, Private Balcony"
                            class="room-desc-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Room Photo</label>
                        <div class="flex items-center gap-3">
                            <div class="w-16 h-11 rounded-lg bg-white border border-slate-200 overflow-hidden flex items-center justify-center shrink-0" id="room-preview-box-${idIndex}">
                                <i class="fa-regular fa-image text-slate-300 text-base"></i>
                            </div>
                            <input type="hidden" name="room_types[${idIndex}][existing_image]" value="" class="room-existing-image-input">
                            <input type="file" name="room_type_images[${idIndex}]" accept="image/*" onchange="previewRoomImage(this, ${idIndex})"
                                class="room-file-input text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[10px] file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 transition cursor-pointer">
                        </div>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        reindexRooms();
    }

    function removeRoomType(cardId) {
        document.getElementById(cardId)?.remove();
        reindexRooms();
    }

    function reindexRooms() {
        document.querySelectorAll('#room-types-container .room-type-card').forEach(function(card, idx) {
            const el = card.querySelector('.room-index');
            if (el) el.textContent = idx + 1;
        });
    }

    function previewRoomImage(input, idx) {
        const box = document.getElementById(`room-preview-box-${idx}`);
        if (!box) return;
        const file = input.files && input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            box.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
        };
        reader.readAsDataURL(file);
    }

    // Gallery & Server Media Picker
    function resolveClientImageSrc(url) {
        if (!url) return '';
        if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('/') || url.startsWith('data:')) {
            return url;
        }
        return '/' + url.replace(/^\/+/, '');
    }

    function appendSavedGalleryCard(url) {
        const grid = document.getElementById('gallery-preview-grid');
        const emptyMsg = document.getElementById('empty-gallery-msg');
        if (!grid || !url) return;

        const exists = Array.from(grid.querySelectorAll('.saved-gallery-card')).some(card => card.dataset.primaryKey === url);
        if (exists) return;

        if (emptyMsg) emptyMsg.style.display = 'none';

        const id = galleryCardCounter++;
        const primaryValue = document.getElementById('primary-image-input').value;
        const isPrimary = (url === primaryValue);
        const starClass = isPrimary ? 'text-amber-400' : 'text-slate-400 hover:text-amber-400';
        const safeUrl = escapeHtml(url);
        const safeSrc = escapeHtml(resolveClientImageSrc(url));

        const html = `
            <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm gallery-preview-card saved-gallery-card"
                 id="preview-saved-${id}"
                 data-primary-key="${safeUrl}"
                 data-image-src="${safeSrc}">
                <input type="hidden" name="existing_images[]" value="${safeUrl}">
                <img src="${safeSrc}" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/600x400?text=Image+Not+Found'">
                <span class="cover-pill ${isPrimary ? '' : 'hidden'} absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                    <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                        <i class="fa-solid fa-star ${starClass}"></i>
                    </button>
                    <button type="button" onclick="removeSavedGalleryImage(this)" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                    </button>
                </div>
            </div>
        `;
        if (emptyMsg) {
            emptyMsg.insertAdjacentHTML('beforebegin', html);
        } else {
            grid.insertAdjacentHTML('beforeend', html);
        }

        if (!document.getElementById('primary-image-input').value) {
            setAsPrimary(url);
        }
    }

    function removeSavedGalleryImage(btn) {
        const card = btn.closest('.gallery-preview-card');
        if (!card) return;
        const removedKey = card.dataset.primaryKey;
        card.remove();

        const primaryInput = document.getElementById('primary-image-input');
        if (primaryInput && primaryInput.value === removedKey) {
            const nextCard = document.querySelector('#gallery-preview-grid .gallery-preview-card');
            setAsPrimary(nextCard ? nextCard.dataset.primaryKey : '');
        }
        checkEmptyGallery();
    }

    function syncLocalFileInput() {
        const input = document.getElementById('image-files-input');
        if (!input) return;
        const dt = new DataTransfer();
        selectedLocalFiles.forEach(file => dt.items.add(file));
        input.files = dt.files;
    }

    function renderLocalFilePreviews() {
        const grid = document.getElementById('gallery-preview-grid');
        const emptyMsg = document.getElementById('empty-gallery-msg');
        if (!grid) return;

        document.querySelectorAll('.preview-local-file').forEach(el => el.remove());

        if (selectedLocalFiles.length === 0) {
            checkEmptyGallery();
            return;
        }

        if (emptyMsg) emptyMsg.style.display = 'none';
        const primaryValue = document.getElementById('primary-image-input').value;

        selectedLocalFiles.forEach(function(file, index) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const isPrimary = (file.name === primaryValue);
                const starClass = isPrimary ? 'text-amber-400' : 'text-slate-400 hover:text-amber-400';
                const safeName = escapeHtml(file.name);

                const html = `
                    <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm preview-local-file gallery-preview-card"
                         id="preview-local-${index}"
                         data-primary-key="${safeName}"
                         data-image-src="${e.target.result}">
                        <img src="${e.target.result}" class="w-full h-full object-cover">
                        <span class="cover-pill ${isPrimary ? '' : 'hidden'} absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                            <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                                <i class="fa-solid fa-star ${starClass}"></i>
                            </button>
                            <button type="button" onclick="removeLocalFile(${index})" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                            </button>
                        </div>
                        <span class="absolute bottom-1 right-1 bg-slate-900/60 text-white text-[7px] font-bold uppercase px-1.5 py-0.5 rounded tracking-wide backdrop-blur-sm">New Upload</span>
                    </div>
                `;
                if (emptyMsg) {
                    emptyMsg.insertAdjacentHTML('beforebegin', html);
                } else {
                    grid.insertAdjacentHTML('beforeend', html);
                }

                if (!document.getElementById('primary-image-input').value) {
                    setAsPrimary(file.name);
                }
            };
            reader.readAsDataURL(file);
        });
    }

    function handleFileSelect(input) {
        const files = input.files;
        if (!files || files.length === 0) return;

        Array.from(files).forEach(function(file) {
            const isDup = selectedLocalFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
            if (!isDup) selectedLocalFiles.push(file);
        });

        syncLocalFileInput();
        renderLocalFilePreviews();
    }

    function removeLocalFile(index) {
        const removed = selectedLocalFiles[index];
        selectedLocalFiles.splice(index, 1);
        syncLocalFileInput();

        const primaryInput = document.getElementById('primary-image-input');
        renderLocalFilePreviews();

        if (removed && primaryInput && primaryInput.value === removed.name) {
            const firstSaved = document.querySelector('#gallery-preview-grid .saved-gallery-card');
            if (firstSaved) setAsPrimary(firstSaved.dataset.primaryKey);
            else if (selectedLocalFiles.length > 0) setAsPrimary(selectedLocalFiles[0].name);
            else setAsPrimary('');
        }
    }

    function openServerMediaModal() {
        const modal = document.getElementById('server-media-modal');
        if (!modal) return;
        serverMediaSelectedUrls.clear();
        updateServerMediaCount();
        modal.classList.remove('hidden');
        loadServerMedia(!serverMediaLoaded);
    }

    function closeServerMediaModal() {
        document.getElementById('server-media-modal')?.classList.add('hidden');
    }

    async function loadServerMedia(fetchFresh = false) {
        const loadingEl = document.getElementById('server-media-loading');
        const emptyEl = document.getElementById('server-media-empty');
        const gridEl = document.getElementById('server-media-grid');

        if (!fetchFresh && serverMediaLoaded) {
            renderServerMediaGrid();
            return;
        }

        if (loadingEl) loadingEl.classList.remove('hidden');
        if (emptyEl) emptyEl.classList.add('hidden');
        if (gridEl) gridEl.classList.add('hidden');

        try {
            const res = await fetch(@json(route('admin.tours.server-images')), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            serverMediaFiles = Array.isArray(data.files) ? data.files : [];
            serverMediaLoaded = true;
        } catch (err) {
            serverMediaFiles = [];
        } finally {
            if (loadingEl) loadingEl.classList.add('hidden');
            renderServerMediaGrid();
        }
    }

    function renderServerMediaGrid() {
        const emptyEl = document.getElementById('server-media-empty');
        const gridEl = document.getElementById('server-media-grid');
        const searchTerm = (document.getElementById('server-media-search')?.value || '').trim().toLowerCase();
        if (!gridEl || !emptyEl) return;

        const existingSet = new Set(
            Array.from(document.querySelectorAll('#gallery-preview-grid .saved-gallery-card')).map(c => c.dataset.primaryKey)
        );

        const filtered = serverMediaFiles.filter(function(file) {
            if (!searchTerm) return true;
            return (file.name || '').toLowerCase().includes(searchTerm)
                || (file.folder || '').toLowerCase().includes(searchTerm)
                || (file.path || '').toLowerCase().includes(searchTerm);
        });

        if (filtered.length === 0) {
            gridEl.innerHTML = '';
            gridEl.classList.add('hidden');
            emptyEl.classList.remove('hidden');
            return;
        }

        emptyEl.classList.add('hidden');
        gridEl.classList.remove('hidden');
        gridEl.innerHTML = filtered.map(function(file) {
            const isAlreadyAdded = existingSet.has(file.url);
            const isSelected = serverMediaSelectedUrls.has(file.url);
            const safeUrl = escapeHtml(file.url);
            const safeName = escapeHtml(file.name);
            const safeFolder = escapeHtml(file.folder);
            const borderClass = isSelected
                ? 'ring-2 ring-primary border-primary bg-blue-50/40'
                : (isAlreadyAdded ? 'border-emerald-300 bg-emerald-50/20 opacity-75' : 'border-slate-200 hover:border-primary/60 bg-white');

            return `
                <button type="button"
                    onclick="toggleServerMediaSelection('${safeUrl}')"
                    class="group text-left rounded-xl border ${borderClass} overflow-hidden transition flex flex-col cursor-pointer relative shadow-xs">
                    <div class="aspect-video w-full bg-slate-100 relative overflow-hidden">
                        <img src="${safeUrl}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200" loading="lazy">
                        <span class="absolute top-1.5 left-1.5 bg-slate-900/65 text-white text-[9px] font-semibold px-1.5 py-0.5 rounded backdrop-blur-xs">${safeFolder}</span>
                        ${isSelected ? '<span class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-primary text-white flex items-center justify-center shadow"><i class="fa-solid fa-check text-[10px]"></i></span>' : ''}
                        ${!isSelected && isAlreadyAdded ? '<span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[8px] font-bold uppercase shadow">In Gallery</span>' : ''}
                    </div>
                    <div class="p-2 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-slate-700 truncate">${safeName}</span>
                        <span class="text-[10px] text-slate-400 shrink-0">${file.size_kb} KB</span>
                    </div>
                </button>
            `;
        }).join('');
    }

    function toggleServerMediaSelection(url) {
        if (!url) return;
        if (serverMediaSelectedUrls.has(url)) serverMediaSelectedUrls.delete(url);
        else serverMediaSelectedUrls.add(url);
        updateServerMediaCount();
        renderServerMediaGrid();
    }

    function updateServerMediaCount() {
        const countEl = document.getElementById('server-media-selected-count');
        const btnEl = document.getElementById('server-media-confirm-btn');
        const n = serverMediaSelectedUrls.size;
        if (countEl) countEl.textContent = `${n} ${n === 1 ? 'file' : 'files'} selected`;
        if (btnEl) btnEl.disabled = n === 0;
    }

    function addSelectedServerMedia() {
        serverMediaSelectedUrls.forEach(url => appendSavedGalleryCard(url));
        checkEmptyGallery();
        closeServerMediaModal();
    }

    function setAsPrimary(value) {
        document.getElementById('primary-image-input').value = value || '';

        document.querySelectorAll('.gallery-preview-card').forEach(function(card) {
            const isMatch = Boolean(value) && card.dataset.primaryKey === value;
            const starIcon = card.querySelector('.select-star-btn i');
            if (starIcon) {
                starIcon.className = isMatch ? 'fa-solid fa-star text-amber-400' : 'fa-solid fa-star text-slate-400 hover:text-amber-400';
            }
            const coverPill = card.querySelector('.cover-pill');
            if (coverPill) coverPill.classList.toggle('hidden', !isMatch);
        });
    }

    function checkEmptyGallery() {
        const grid = document.getElementById('gallery-preview-grid');
        const emptyMsg = document.getElementById('empty-gallery-msg');
        const cards = grid.querySelectorAll('.gallery-preview-card');

        if (cards.length === 0) {
            if (emptyMsg) emptyMsg.style.display = 'block';
            document.getElementById('primary-image-input').value = '';
        } else {
            if (emptyMsg) emptyMsg.style.display = 'none';
        }
    }

    // Rich Text Editor & Always-List Amenities Editor helpers
    function sanitizeEditorHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A', 'BLOCKQUOTE']);

        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    if (!allowedTags.has(child.tagName)) {
                        const textNode = document.createTextNode(child.textContent || '');
                        child.replaceWith(textNode);
                    } else {
                        Array.from(child.attributes).forEach(function(attr) {
                            const name = attr.name.toLowerCase();
                            if (child.tagName === 'A' && name === 'href') {
                                const val = (attr.value || '').trim();
                                if (!/^https?:\/\//i.test(val) && !val.startsWith('/') && !val.startsWith('#')) {
                                    child.removeAttribute(attr.name);
                                } else {
                                    child.setAttribute('target', '_blank');
                                    child.setAttribute('rel', 'noopener noreferrer');
                                }
                            } else if (!(child.tagName === 'A' && (name === 'target' || name === 'rel'))) {
                                child.removeAttribute(attr.name);
                            }
                        });
                        cleanNode(child);
                    }
                }
            });
        }

        cleanNode(template.content);
        return template.innerHTML;
    }

    function syncDescriptionFromEditor() {
        const editor = document.getElementById('description-editor');
        const textarea = document.getElementById('description');
        const placeholder = document.getElementById('description-placeholder');
        const countEl = document.getElementById('description-char-count');
        if (!editor || !textarea) return;

        const textOnly = (editor.innerText || '').replace(/\u200B/g, '').trim();
        const isEmpty = textOnly.length === 0;

        textarea.value = isEmpty ? '' : editor.innerHTML.trim();
        if (placeholder) placeholder.classList.toggle('hidden', !isEmpty);
        if (countEl) countEl.textContent = `${textOnly.length} ${textOnly.length === 1 ? 'character' : 'characters'}`;
    }

    function initDescriptionEditor() {
        const editor = document.getElementById('description-editor');
        const textarea = document.getElementById('description');
        if (!editor || !textarea) return;

        const initial = (textarea.value || '').trim();
        if (initial) {
            const hasHtml = /<[a-z][\s\S]*>/i.test(initial);
            editor.innerHTML = hasHtml
                ? sanitizeEditorHtml(initial)
                : escapeHtml(initial).split(/\n{2,}/).map(p => `<p>${p.replace(/\n/g, '<br>')}</p>`).join('');
        }

        syncDescriptionFromEditor();

        editor.addEventListener('input', syncDescriptionFromEditor);
        editor.addEventListener('blur', syncDescriptionFromEditor);
        editor.addEventListener('paste', function(e) {
            e.preventDefault();
            const html = e.clipboardData?.getData('text/html');
            const text = e.clipboardData?.getData('text/plain') || '';
            if (html) {
                document.execCommand('insertHTML', false, sanitizeEditorHtml(html));
            } else {
                document.execCommand('insertHTML', false, escapeHtml(text).replace(/\n/g, '<br>'));
            }
            syncDescriptionFromEditor();
        });
    }

    function execDescCmd(command, value = null) {
        const editor = document.getElementById('description-editor');
        if (!editor) return;
        editor.focus();
        document.execCommand(command, false, value);
        syncDescriptionFromEditor();
    }

    function applyEditorHeading(tag) {
        if (!tag) return;
        execDescCmd('formatBlock', tag);
    }

    function insertEditorLink() {
        const editor = document.getElementById('description-editor');
        if (!editor) return;
        const url = window.prompt('Enter URL (https://...)');
        if (!url) return;
        const trimmed = url.trim();
        if (!/^https?:\/\//i.test(trimmed)) {
            showHotelToast('Please enter a valid http:// or https:// URL.', 'error', 'Invalid URL');
            return;
        }
        execDescCmd('createLink', trimmed);
    }

    function sanitizeInlineHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedInline = new Set(['B', 'STRONG', 'I', 'EM', 'U']);

        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    cleanNode(child);
                    if (!allowedInline.has(child.tagName)) {
                        const frag = document.createDocumentFragment();
                        while (child.firstChild) frag.appendChild(child.firstChild);
                        child.replaceWith(frag);
                    } else {
                        Array.from(child.attributes).forEach(attr => child.removeAttribute(attr.name));
                    }
                }
            });
        }

        cleanNode(template.content);
        return template.innerHTML.replace(/&nbsp;/gi, ' ').trim();
    }

    function placeCaretInLi(li, atEnd = true) {
        if (!li) return;
        const range = document.createRange();
        const sel = window.getSelection();
        if (li.childNodes.length === 1 && li.firstChild.nodeName === 'BR') {
            range.setStartBefore(li.firstChild);
        } else {
            range.selectNodeContents(li);
            range.collapse(!atEnd);
        }
        sel.removeAllRanges();
        sel.addRange(range);
    }

    function ensureAmenitiesListStructure(editor) {
        if (!editor) return null;
        let list = editor.querySelector('ul');
        if (!list) {
            const rawLines = (editor.innerText || '')
                .split(/\n+/)
                .map(s => s.trim())
                .filter(Boolean);
            list = document.createElement('ul');
            if (rawLines.length === 0) {
                const li = document.createElement('li');
                li.innerHTML = '<br>';
                list.appendChild(li);
            } else {
                rawLines.forEach(function(line) {
                    const li = document.createElement('li');
                    li.textContent = line;
                    list.appendChild(li);
                });
            }
            editor.innerHTML = '';
            editor.appendChild(list);
        } else {
            Array.from(editor.childNodes).forEach(function(node) {
                if (node === list) return;
                if (node.nodeType === Node.TEXT_NODE) {
                    if (node.textContent.trim()) {
                        const li = document.createElement('li');
                        li.textContent = node.textContent.trim();
                        list.appendChild(li);
                    }
                    node.remove();
                } else if (node.nodeType === Node.ELEMENT_NODE) {
                    const txt = (node.innerText || '').trim();
                    if (txt) {
                        const li = document.createElement('li');
                        li.innerHTML = sanitizeInlineHtml(node.innerHTML) || escapeHtml(txt);
                        list.appendChild(li);
                    }
                    node.remove();
                }
            });

            if (list.querySelectorAll('li').length === 0) {
                const li = document.createElement('li');
                li.innerHTML = '<br>';
                list.appendChild(li);
            }
        }
        return list;
    }

    function syncAmenitiesEditor() {
        const editor = document.getElementById('amenities-editor');
        const hiddenWrap = document.getElementById('amenities-hidden-inputs');
        const placeholder = document.getElementById('amenities-placeholder');
        const countEl = document.getElementById('amenities-item-count');
        if (!editor || !hiddenWrap) return;

        const list = ensureAmenitiesListStructure(editor);
        const items = [];
        Array.from(list.querySelectorAll('li')).forEach(function(li) {
            const text = (li.innerText || '').replace(/\u200B/g, '').trim();
            if (text.length === 0) return;
            const cleanHtml = sanitizeInlineHtml(li.innerHTML);
            if (cleanHtml) items.push(cleanHtml);
        });

        hiddenWrap.innerHTML = items.map(function(val) {
            return `<input type="hidden" name="amenities[]" value="${escapeHtml(val)}">`;
        }).join('');

        const hasItems = items.length > 0;
        if (placeholder) placeholder.classList.toggle('hidden', hasItems);
        if (countEl) countEl.textContent = `${items.length} ${items.length === 1 ? 'item' : 'items'}`;
    }

    function execAmenitiesCmd(command) {
        const editor = document.getElementById('amenities-editor');
        if (!editor) return;
        editor.focus();
        ensureAmenitiesListStructure(editor);
        document.execCommand(command, false, null);
        syncAmenitiesEditor();
    }

    function initAmenitiesEditor() {
        const editor = document.getElementById('amenities-editor');
        if (!editor) return;

        ensureAmenitiesListStructure(editor);

        editor.addEventListener('keydown', function(e) {
            const list = ensureAmenitiesListStructure(editor);

            if (e.key === 'Enter') {
                e.preventDefault();
                const sel = window.getSelection();
                let currentLi = null;
                if (sel && sel.anchorNode) {
                    const node = sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode.parentElement : sel.anchorNode;
                    currentLi = node ? node.closest('li') : null;
                }

                const newLi = document.createElement('li');
                newLi.innerHTML = '<br>';

                if (currentLi && list.contains(currentLi) && sel && sel.rangeCount > 0) {
                    const range = sel.getRangeAt(0);
                    const afterRange = range.cloneRange();
                    afterRange.setEndAfter(currentLi.lastChild || currentLi);
                    const tailFrag = afterRange.extractContents();
                    const tailTmp = document.createElement('div');
                    tailTmp.appendChild(tailFrag);
                    const cleanedTail = sanitizeInlineHtml(tailTmp.innerHTML);

                    if (!sanitizeInlineHtml(currentLi.innerHTML)) {
                        currentLi.innerHTML = '<br>';
                    }
                    if (cleanedTail) {
                        newLi.innerHTML = cleanedTail;
                    }
                    currentLi.insertAdjacentElement('afterend', newLi);
                    placeCaretInLi(newLi, false);
                } else {
                    list.appendChild(newLi);
                    placeCaretInLi(newLi, false);
                }
                syncAmenitiesEditor();
            } else if (e.key === 'Backspace') {
                const lis = list.querySelectorAll('li');
                if (lis.length <= 1) {
                    const onlyLi = lis[0];
                    const text = (onlyLi?.innerText || '').replace(/\u200B/g, '').trim();
                    if (text.length === 0) {
                        e.preventDefault();
                        if (onlyLi) {
                            onlyLi.innerHTML = '<br>';
                            placeCaretInLi(onlyLi, false);
                        }
                    }
                }
            }
        });

        editor.addEventListener('paste', function(e) {
            e.preventDefault();
            const list = ensureAmenitiesListStructure(editor);
            const html = e.clipboardData?.getData('text/html') || '';
            const plain = e.clipboardData?.getData('text/plain') || '';

            let lines = [];
            if (html) {
                const tmp = document.createElement('template');
                tmp.innerHTML = html;
                const liEls = tmp.content.querySelectorAll('li, p, div');
                if (liEls.length > 0) {
                    lines = Array.from(liEls)
                        .map(el => sanitizeInlineHtml(el.innerHTML))
                        .filter(s => s.replace(/<[^>]+>/g, '').trim().length > 0);
                }
            }
            if (lines.length === 0) {
                lines = plain.split(/\r?\n/).map(s => escapeHtml(s.trim())).filter(Boolean);
            }
            if (lines.length === 0) return;

            const sel = window.getSelection();
            let currentLi = null;
            if (sel && sel.anchorNode) {
                const node = sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode.parentElement : sel.anchorNode;
                currentLi = node ? node.closest('li') : null;
            }

            let anchorLi = currentLi && list.contains(currentLi) ? currentLi : list.lastElementChild;
            lines.forEach(function(lineHtml, idx) {
                if (idx === 0 && anchorLi && (anchorLi.innerText || '').trim() === '') {
                    anchorLi.innerHTML = lineHtml;
                } else {
                    const li = document.createElement('li');
                    li.innerHTML = lineHtml;
                    if (anchorLi) {
                        anchorLi.insertAdjacentElement('afterend', li);
                    } else {
                        list.appendChild(li);
                    }
                    anchorLi = li;
                }
            });
            placeCaretInLi(anchorLi, true);
            syncAmenitiesEditor();
        });

        editor.addEventListener('input', syncAmenitiesEditor);
        editor.addEventListener('blur', syncAmenitiesEditor);
        syncAmenitiesEditor();
    }

    // Master Data Cascading Location Dropdowns
    const masterDestinationsData = @json($masterDestinations);
    const initialHotelCity = @json($selectedCity);
    const initialHotelLocation = @json($selectedLocation);

    function populateSelectWithList(selectEl, placeholder, items, preferredValue) {
        if (!selectEl) return;
        const target = (preferredValue || '').trim();
        const targetLower = target.toLowerCase();

        selectEl.innerHTML = '';
        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = placeholder;
        selectEl.appendChild(placeholderOpt);

        let matched = false;
        items.forEach(function(item) {
            const opt = document.createElement('option');
            opt.value = item;
            opt.textContent = item;
            if (target && item.toLowerCase() === targetLower) {
                opt.selected = true;
                matched = true;
            }
            selectEl.appendChild(opt);
        });

        if (target && !matched) {
            const customOpt = document.createElement('option');
            customOpt.value = target;
            customOpt.textContent = target;
            customOpt.selected = true;
            selectEl.appendChild(customOpt);
        }
    }

    function refreshCityAndLocationOptions(preferredCity, preferredLocation) {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        const locationSelect = document.getElementById('location');
        if (!countrySelect || !citySelect || !locationSelect) return;

        const selectedCountry = countrySelect.value.trim().toLowerCase();
        const matchingDestinations = masterDestinationsData.filter(function(d) {
            return !selectedCountry || (d.country || '').trim().toLowerCase() === selectedCountry;
        });

        const uniqueCities = [];
        const citySeen = new Set();
        matchingDestinations.forEach(function(d) {
            const c = (d.city || '').trim();
            if (c && !citySeen.has(c.toLowerCase())) {
                citySeen.add(c.toLowerCase());
                uniqueCities.push(c);
            }
        });
        uniqueCities.sort((a, b) => a.localeCompare(b));

        const targetCity = preferredCity !== undefined ? preferredCity : citySelect.value;
        populateSelectWithList(citySelect, 'Select City', uniqueCities, targetCity);

        refreshLocationOptions(preferredLocation);
    }

    function refreshLocationOptions(preferredLocation) {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        const locationSelect = document.getElementById('location');
        if (!countrySelect || !citySelect || !locationSelect) return;

        const selectedCountry = countrySelect.value.trim().toLowerCase();
        const selectedCity = citySelect.value.trim().toLowerCase();

        const scopedDestinations = masterDestinationsData.filter(function(d) {
            const matchCountry = !selectedCountry || (d.country || '').trim().toLowerCase() === selectedCountry;
            const matchCity = !selectedCity || (d.city || '').trim().toLowerCase() === selectedCity;
            return matchCountry && matchCity;
        });

        const uniqueLocs = [];
        const locSeen = new Set();
        scopedDestinations.forEach(function(d) {
            (d.locations || []).forEach(function(loc) {
                const cleaned = (loc || '').trim();
                if (cleaned && !locSeen.has(cleaned.toLowerCase())) {
                    locSeen.add(cleaned.toLowerCase());
                    uniqueLocs.push(cleaned);
                }
            });
        });

        if (uniqueLocs.length === 0 && citySelect.value.trim()) {
            uniqueLocs.push(citySelect.value.trim());
        }

        const targetLoc = preferredLocation !== undefined ? preferredLocation : locationSelect.value;
        populateSelectWithList(locationSelect, 'Select Location', uniqueLocs, targetLoc);
    }

    function initMasterLocationDropdowns() {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        if (!countrySelect || !citySelect) return;

        refreshCityAndLocationOptions(initialHotelCity, initialHotelLocation);

        countrySelect.addEventListener('change', function() {
            refreshCityAndLocationOptions('', '');
        });

        citySelect.addEventListener('change', function() {
            refreshLocationOptions('');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        initDescriptionEditor();
        initAmenitiesEditor();
        initMasterLocationDropdowns();

        const tabButtons = Array.from(document.querySelectorAll('.hotel-tab-btn'));
        tabButtons.forEach(function(btn, idx) {
            btn.addEventListener('click', function() {
                goToHotelTab(btn.getAttribute('data-hotel-tab'));
            });
            btn.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    const next = tabButtons[(idx + 1) % tabButtons.length];
                    next.focus();
                    goToHotelTab(next.getAttribute('data-hotel-tab'));
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    const prev = tabButtons[(idx - 1 + tabButtons.length) % tabButtons.length];
                    prev.focus();
                    goToHotelTab(prev.getAttribute('data-hotel-tab'));
                }
            });
        });

        let mapPreviewDebounce = null;
        ['map_url', 'location', 'city', 'state', 'country', 'name'].forEach(function(fieldId) {
            const el = document.getElementById(fieldId);
            if (!el) return;
            ['input', 'change'].forEach(function(evtName) {
                el.addEventListener(evtName, function() {
                    clearTimeout(mapPreviewDebounce);
                    mapPreviewDebounce = setTimeout(updateMapPreviews, 350);
                });
            });
        });
        updateMapPreviews();

        const form = document.getElementById('hotel-property-form');
        const saveBtn = document.getElementById('hotel-save-btn');
        const saveIcon = document.getElementById('hotel-save-icon');
        const saveLabel = document.getElementById('hotel-save-label');

        if (form) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                syncDescriptionFromEditor();
                syncAmenitiesEditor();

                const tabsToValidate = currentHotelTab === 'preview'
                    ? ['general', 'location', 'rooms']
                    : [currentHotelTab];

                for (const tabKey of tabsToValidate) {
                    if (!validateTabPanel(tabKey)) {
                        return false;
                    }
                }

                if (saveBtn) saveBtn.disabled = true;
                if (saveIcon) saveIcon.className = 'fa-solid fa-circle-notch fa-spin text-[11px]';
                if (saveLabel) saveLabel.textContent = 'Saving...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        const errWrap = document.getElementById('hotel-ajax-errors');
                        const errList = document.getElementById('hotel-ajax-errors-list');
                        if (errWrap && errList && data.errors) {
                            const messages = [];
                            let firstField = null;
                            Object.entries(data.errors).forEach(function([field, msgs]) {
                                if (!firstField) firstField = field;
                                (msgs || []).forEach(m => messages.push(m));
                            });
                            errList.innerHTML = messages.map(m => `<li>${escapeHtml(m)}</li>`).join('');
                            errWrap.classList.remove('hidden');
                            if (firstField) goToHotelTab(resolveErrorTab(firstField));
                        }
                        showHotelToast(data.message || 'Please check the highlighted fields.', 'error', 'Could Not Save');
                        return;
                    }

                    document.getElementById('hotel-ajax-errors')?.classList.add('hidden');

                    if (data.hotel) {
                        if (data.hotel.update_url) {
                            form.action = data.hotel.update_url;
                            let methodInput = document.getElementById('hotel-form-method-override');
                            if (!methodInput) {
                                methodInput = document.createElement('input');
                                methodInput.type = 'hidden';
                                methodInput.name = '_method';
                                methodInput.id = 'hotel-form-method-override';
                                form.prepend(methodInput);
                            }
                            methodInput.value = 'PUT';
                        }
                        if (Array.isArray(data.hotel.images)) {
                            syncSavedGallery(data.hotel.images, data.hotel.primary_image || '');
                        }
                        if (Array.isArray(data.hotel.room_types)) {
                            syncSavedRooms(data.hotel.room_types);
                        }
                        if (data.hotel.availability) {
                            window.syncSavedAvailability?.(data.hotel.availability);
                        }
                        if (data.hotel.seo) {
                            window.syncSavedSeoImages?.(data.hotel.seo);
                        }
                    }

                    showHotelToast(data.message || 'Changes saved successfully.', 'success');

                    if (data.redirect_url) {
                        setTimeout(function() {
                            window.location.href = data.redirect_url;
                        }, 650);
                        return;
                    }

                    const curIdx = hotelTabsOrder.indexOf(currentHotelTab);
                    if (curIdx >= 0 && curIdx < hotelTabsOrder.length - 1) {
                        const nextTab = hotelTabsOrder[curIdx + 1];
                        if (data.hotel && data.hotel.edit_url) {
                            window.history.replaceState({}, '', `${data.hotel.edit_url}?tab=${encodeURIComponent(nextTab)}`);
                        }
                        goToHotelTab(nextTab);
                    }
                } catch (err) {
                    showHotelToast('Network or server error while saving.', 'error', 'Save Failed');
                } finally {
                    if (saveBtn) saveBtn.disabled = false;
                    if (saveIcon) saveIcon.className = 'fa-solid fa-check text-[11px]';
                    if (saveLabel) saveLabel.textContent = 'Save';
                }
            });
        }
    });
</script>
@endpush
