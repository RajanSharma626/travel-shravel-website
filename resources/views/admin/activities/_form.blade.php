@php
    $isEdit = isset($activity) && $activity !== null;

    $highlights = old('highlights', $isEdit ? ($activity->highlights ?? []) : []);
    $highlights = is_array($highlights) ? array_values(array_filter(array_map(fn($v) => trim((string) $v), $highlights))) : [];

    $inclusions = old('inclusions', $isEdit ? ($activity->inclusions ?? []) : []);
    $inclusions = is_array($inclusions) ? array_values(array_filter(array_map(fn($v) => trim((string) $v), $inclusions))) : [];

    $exclusions = old('exclusions', $isEdit ? ($activity->exclusions ?? []) : []);
    $exclusions = is_array($exclusions) ? array_values(array_filter(array_map(fn($v) => trim((string) $v), $exclusions))) : [];

    $existingImages = old('images', $isEdit ? ($activity->images ?? []) : []);
    $existingImages = is_array($existingImages) ? array_values(array_filter($existingImages)) : [];
    $primaryImageValue = old('primary_image', $isEdit ? ($activity->primary_image ?? ($existingImages[0] ?? '')) : '');

    $isActiveChecked = old() ? (bool) old('is_active') : ($isEdit ? (bool) $activity->is_active : true);
    $isFeaturedChecked = old() ? (bool) old('is_featured') : ($isEdit ? (bool) $activity->is_featured : false);

    $activityPricing = is_array($isEdit ? ($activity->pricing_settings ?? null) : null) ? $activity->pricing_settings : [];

    $formTabs = [
        ['key' => 'general', 'label' => 'General Info'],
        ['key' => 'location', 'label' => 'Location'],
        ['key' => 'pricing', 'label' => 'Pricing'],
        ['key' => 'availability', 'label' => 'Availability'],
        ['key' => 'features', 'label' => 'Features'],
        ['key' => 'gallery', 'label' => 'Gallery'],
        ['key' => 'seo', 'label' => 'SEO'],
        ['key' => 'preview', 'label' => 'Preview & Publish'],
    ];

    $errorTab = null;
    if ($errors->hasAny(['title', 'duration', 'group_size', 'languages', 'cancellation_policy', 'description'])) {
        $errorTab = 'general';
    } elseif ($errors->hasAny(['country', 'city', 'location', 'state', 'map_url'])) {
        $errorTab = 'location';
    } elseif ($errors->hasAny(['price', 'pricing_settings', 'pricing_settings.*'])) {
        $errorTab = 'pricing';
    } elseif ($errors->hasAny(['availability_json'])) {
        $errorTab = 'availability';
    } elseif ($errors->hasAny(['highlights', 'highlights.*', 'inclusions', 'inclusions.*', 'exclusions', 'exclusions.*'])) {
        $errorTab = 'features';
    } elseif ($errors->hasAny(['images', 'images.*', 'image_files', 'image_files.*', 'primary_image'])) {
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
<div id="activity-toast"
     role="status"
     aria-live="polite"
     class="fixed top-5 right-5 z-[999] hidden max-w-sm w-full sm:w-auto bg-white border border-slate-200 shadow-2xl rounded-2xl p-3.5 pr-4 flex items-center gap-3 transition-all duration-300 translate-y-2 opacity-0">
    <div id="activity-toast-icon" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <i class="fa-solid fa-circle-check text-base"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p id="activity-toast-title" class="text-xs font-bold text-slate-900">Saved</p>
        <p id="activity-toast-message" class="text-[11px] text-slate-500 mt-0.5 leading-snug"></p>
    </div>
    <button type="button" onclick="hideActivityToast()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition cursor-pointer" aria-label="Dismiss notification">
        <i class="fa-solid fa-xmark text-xs"></i>
    </button>
</div>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        {{-- Tabs Navigation --}}
        <div class="border-b border-slate-200 px-5 sm:px-6 pt-4 overflow-x-auto overflow-y-hidden">
            <div class="flex items-end gap-1 min-w-max" role="tablist" aria-label="Activity creation steps">
                @foreach ($formTabs as $tab)
                    @php
                        $isActiveTab = $initialTab === $tab['key'];
                    @endphp
                    <button type="button"
                        role="tab"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        data-activity-tab="{{ $tab['key'] }}"
                        class="activity-tab-btn px-4 py-2.5 text-xs rounded-t-lg -mb-px whitespace-nowrap transition-all flex items-center gap-2 border-b-2 cursor-pointer {{ $isActiveTab ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'border-transparent text-slate-500 font-semibold hover:text-slate-700' }}">
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <form id="activity-form" action="{{ $action }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6">
            @csrf
            @if ($method === 'PUT')
                <input type="hidden" name="_method" id="activity-form-method-override" value="PUT">
            @endif
            <input type="hidden" name="active_tab" id="activity-active-tab-input" value="{{ $initialTab }}">
            <input type="hidden" name="step_save" value="1">

            <div id="activity-ajax-errors" class="hidden mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                <p class="font-bold mb-1">Please check the form for errors:</p>
                <ul id="activity-ajax-errors-list" class="list-disc pl-4 space-y-0.5"></ul>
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
            <div data-activity-panel="general" class="activity-tab-panel space-y-5 {{ $initialTab === 'general' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="title" class="block text-xs font-semibold text-slate-600 mb-1">Activity Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title', $activity->title ?? '') }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition"
                            placeholder="e.g. Paragliding Tandem Flight in Solang Valley">
                        @error('title') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="duration" class="block text-xs font-semibold text-slate-600 mb-1">Duration <span class="text-rose-500">*</span></label>
                        <input type="text" name="duration" id="duration" value="{{ old('duration', $activity->duration ?? '1 Hour') }}" required
                            placeholder="e.g. 2 Hours, Half Day"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('duration') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="group_size" class="block text-xs font-semibold text-slate-600 mb-1">Max Group Size</label>
                        <input type="number" name="group_size" id="group_size" value="{{ old('group_size', $activity->group_size ?? '') }}" min="1" placeholder="e.g. 12"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('group_size') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="languages" class="block text-xs font-semibold text-slate-600 mb-1">Supported Languages</label>
                        <input type="text" name="languages" id="languages" value="{{ old('languages', $activity->languages ?? 'English, Hindi') }}" placeholder="e.g. English, Hindi"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('languages') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="cancellation_policy" class="block text-xs font-semibold text-slate-600 mb-1">Cancellation Policy</label>
                        <input type="text" name="cancellation_policy" id="cancellation_policy" value="{{ old('cancellation_policy', $activity->cancellation_policy ?? 'Free cancellation up to 24 hours before start') }}"
                            placeholder="e.g. Free cancellation up to 24 hours before start"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('cancellation_policy') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Toggles: Active & Featured -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                        <div>
                            <span class="block text-xs font-bold text-slate-700">Active Status</span>
                            <span class="block text-[10px] text-slate-400">Visible to visitors on the public website</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_active" id="is_active" value="1" {{ $isActiveChecked ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                        </div>
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                        <div>
                            <span class="block text-xs font-bold text-slate-700">Featured Activity</span>
                            <span class="block text-[10px] text-slate-400">Prioritize on homepage &amp; featured listings</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" id="is_featured" value="1" {{ $isFeaturedChecked ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                        </div>
                    </label>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="description-editor" class="block text-xs font-semibold text-slate-600">Activity Description</label>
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
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('bold')" title="Bold" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-bold"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('italic')" title="Italic" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-italic"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('underline')" title="Underline" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-underline"></i></button>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('insertUnorderedList')" title="Bullet List" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-list-ul"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('insertOrderedList')" title="Numbered List" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-list-ol"></i></button>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertEditorLink()" title="Insert Link" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-link"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('removeFormat')" title="Clear Formatting" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-eraser"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('undo')" title="Undo" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-rotate-left"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('redo')" title="Redo" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-rotate-right"></i></button>
                        </div>

                        <div class="relative">
                            <div id="description-editor"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 class="min-h-[180px] max-h-[380px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline"></div>
                            <span id="description-placeholder" class="pointer-events-none absolute top-3 left-3.5 text-xs text-slate-400">
                                Describe the experience, safety briefing, timings, and highlights...
                            </span>
                        </div>
                    </div>

                    <textarea name="description" id="description" class="hidden">{{ old('description', $activity->description ?? '') }}</textarea>
                    @error('description') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- TAB 2: LOCATION DETAILS --}}
            @php
                $selectedLocation = trim((string) old('location', $activity->location ?? ''));
                $selectedCity = trim((string) old('city', $activity->city ?? ''));
                $selectedCountry = trim((string) old('country', $activity->country ?? ''));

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
                        ['country' => 'India', 'city' => 'Manali', 'locations' => ['Solang Valley', 'Rohtang Pass', 'Old Manali']],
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
            <div data-activity-panel="location" class="activity-tab-panel space-y-5 {{ $initialTab === 'location' ? '' : 'hidden' }}">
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
                        <label for="city" class="block text-xs font-semibold text-slate-600 mb-1">City</label>
                        <select name="city" id="city"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="">Select City</option>
                            @if ($selectedCity !== '')
                                <option value="{{ $selectedCity }}" selected>{{ $selectedCity }}</option>
                            @endif
                        </select>
                        @error('city') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="location" class="block text-xs font-semibold text-slate-600 mb-1">Location Area / Label <span class="text-rose-500">*</span></label>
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
                        <label for="state" class="block text-xs font-semibold text-slate-600 mb-1">State / Province</label>
                        <input type="text" name="state" id="state" value="{{ old('state', $activity->state ?? '') }}" placeholder="e.g. Himachal Pradesh"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('state') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="map_url" class="block text-xs font-semibold text-slate-600 mb-1">Google Maps Embed URL</label>
                        <textarea name="map_url" id="map_url" rows="2" placeholder="Paste Google Maps embed URL (https://www.google.com/maps/embed?...) or Google Maps share link"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ old('map_url', $activity->map_url ?? '') }}</textarea>
                        @error('map_url') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <span class="block text-xs font-semibold text-slate-600 mb-2">Map Preview</span>
                        <div id="location-map-preview-wrap" class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative">
                            <iframe id="location-map-iframe" src="about:blank" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="hidden w-full h-full"></iframe>
                            <div id="location-map-empty" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                                <i class="fa-solid fa-map-location-dot text-2xl text-slate-300 mb-2"></i>
                                <span>Select a Location / City or paste a Google Maps Embed URL above to preview the map.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: PRICING SETTINGS --}}
            <div data-activity-panel="pricing" class="activity-tab-panel space-y-5 {{ $initialTab === 'pricing' ? '' : 'hidden' }}">
                @include('admin.partials.pricing-tab', [
                    'model' => $activity ?? null,
                    'pricing' => $activityPricing,
                ])
            </div>

            {{-- TAB 4: AVAILABILITY CALENDAR & DATE PRICING --}}
            <div data-activity-panel="availability" class="activity-tab-panel space-y-5 {{ $initialTab === 'availability' ? '' : 'hidden' }}">
                @include('admin.partials.availability-tab', [
                    'model' => $activity ?? null,
                    'defaultAdultPrice' => ($activityPricing['price_type'] ?? 'by_person') === 'fixed'
                        ? ($activityPricing['fixed_price'] ?? ($activity->price ?? ''))
                        : ($activityPricing['adult_price'] ?? ($activity->price ?? '')),
                    'defaultChild2to5Price' => $activityPricing['child_2_5_price'] ?? '',
                    'defaultChild6to11Price' => $activityPricing['child_6_11_price'] ?? '',
                    'defaultInfantPrice' => $activityPricing['infant_price'] ?? '',
                ])
            </div>

            {{-- TAB 5: HIGHLIGHTS, INCLUSIONS & EXCLUSIONS --}}
            @php
                $featureEditors = [
                    [
                        'key' => 'highlights',
                        'label' => 'Activity Highlights',
                        'placeholder' => 'e.g. Tandem flight with certified pilot, GoPro video option...',
                        'badgeClass' => 'bg-blue-50 text-primary border-blue-200',
                        'items' => $highlights,
                    ],
                    [
                        'key' => 'inclusions',
                        'label' => 'Inclusions',
                        'placeholder' => 'e.g. Safety harness & helmet, Certified instructor...',
                        'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'items' => $inclusions,
                    ],
                    [
                        'key' => 'exclusions',
                        'label' => 'Exclusions',
                        'placeholder' => 'e.g. Personal expenses, Hotel pick-up...',
                        'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'items' => $exclusions,
                    ],
                ];
            @endphp
            <div data-activity-panel="features" class="activity-tab-panel space-y-6 {{ $initialTab === 'features' ? '' : 'hidden' }}">
                @foreach ($featureEditors as $fe)
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="{{ $fe['key'] }}-editor" class="block text-xs font-bold text-slate-700">{{ $fe['label'] }}</label>
                            <span id="{{ $fe['key'] }}-item-count" class="text-[10px] font-semibold px-2 py-0.5 rounded-full border {{ $fe['badgeClass'] }}">
                                {{ count($fe['items']) }} {{ count($fe['items']) === 1 ? 'item' : 'items' }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                            <div class="flex items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="{{ $fe['label'] }} formatting">
                                <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'bold')" title="Bold" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-bold"></i></button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'italic')" title="Italic" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-italic"></i></button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'underline')" title="Underline" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-underline"></i></button>
                                <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                                <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'removeFormat')" title="Clear Formatting" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-eraser"></i></button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'undo')" title="Undo" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-rotate-left"></i></button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'redo')" title="Redo" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-rotate-right"></i></button>
                            </div>

                            <div class="relative">
                                <div id="{{ $fe['key'] }}-editor"
                                     data-feature-key="{{ $fe['key'] }}"
                                     contenteditable="true"
                                     role="textbox"
                                     aria-multiline="true"
                                     class="feature-list-editor min-h-[120px] max-h-[260px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_li]:leading-relaxed"><ul>@forelse ($fe['items'] as $item)<li>{!! preg_replace('/<(b|strong|i|em|u)\b[^>]*>/i', '<$1>', strip_tags((string) $item, '<b><strong><i><em><u>')) !!}</li>@empty<li><br></li>@endforelse</ul></div>
                                <span id="{{ $fe['key'] }}-placeholder" class="pointer-events-none absolute top-3 left-8 text-xs text-slate-400 {{ count($fe['items']) > 0 ? 'hidden' : '' }}">
                                    {{ $fe['placeholder'] }}
                                </span>
                            </div>
                        </div>

                        <div id="{{ $fe['key'] }}-hidden-inputs">
                            @foreach ($fe['items'] as $item)
                                <input type="hidden" name="{{ $fe['key'] }}[]" value="{{ $item }}">
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- TAB 4: PHOTO GALLERY --}}
            <div data-activity-panel="gallery" class="activity-tab-panel space-y-5 {{ $initialTab === 'gallery' ? '' : 'hidden' }}">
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
                                    <input type="hidden" name="images[]" value="{{ $img }}">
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

            {{-- TAB 5: SEO META TAGS --}}
            <div data-activity-panel="seo" class="activity-tab-panel space-y-5 {{ $initialTab === 'seo' ? '' : 'hidden' }}">
                @include('admin.partials.seo-tab', [
                    'model' => $activity ?? null,
                    'titleFieldId' => 'title',
                    'defaultTitle' => ($activity->title ?? 'Activity') . ' - Travel Shravel',
                    'defaultCanonicalUrl' => !empty($activity?->slug) ? url('/activities/' . $activity->slug) : url('/activities'),
                ])
            </div>

            {{-- TAB 6: PREVIEW & PUBLISH --}}
            <div data-activity-panel="preview" class="activity-tab-panel space-y-5 {{ $initialTab === 'preview' ? '' : 'hidden' }}">
                <div class="pb-4 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2 mb-2.5">
                        <span id="preview-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                        <span id="preview-featured-badge" class="hidden px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">Featured</span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-primary border border-blue-100">Activity</span>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                        <div>
                            <h2 id="preview-title" class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight">Untitled Activity</h2>
                            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-primary"></i>
                                <span id="preview-location-full">Location not specified</span>
                            </p>
                        </div>
                        <div class="bg-blue-50/70 border border-blue-100 rounded-xl px-4 py-2.5 text-left md:text-right shrink-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Price / Person</span>
                            <span id="preview-price" class="text-xl font-extrabold text-primary">₹0.00</span>
                        </div>
                    </div>
                </div>

                <div class="relative rounded-2xl overflow-hidden h-56 sm:h-72 bg-slate-100 border border-slate-200">
                    <img id="preview-cover-img" src="https://images.unsplash.com/photo-1533130061792-64b345e4a833?auto=format&fit=crop&w=1200&q=80" alt="Activity Cover Preview" class="w-full h-full object-cover">
                    <div id="preview-cover-badge" class="absolute top-3 left-3 bg-slate-900/70 backdrop-blur-sm text-white text-[10px] font-semibold px-3 py-1 rounded-full">
                        Primary Cover Preview
                    </div>
                </div>

                <div id="preview-thumbs" class="hidden grid grid-cols-4 sm:grid-cols-6 gap-2"></div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Duration</span>
                        <span id="preview-duration" class="text-xs font-bold text-slate-800 mt-0.5 block">1 Hour</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Group Size</span>
                        <span id="preview-group-size" class="text-xs font-bold text-slate-800 mt-0.5 block">Custom Group</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Languages</span>
                        <span id="preview-languages" class="text-xs font-bold text-slate-800 mt-0.5 block">English, Hindi</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Cancellation</span>
                        <span id="preview-cancellation" class="text-xs font-bold text-slate-800 mt-0.5 block truncate">Flexible</span>
                    </div>
                </div>

                {{-- Pricing Summary --}}
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Pricing Summary</h5>
                        <button type="button" onclick="goToActivityTab('pricing')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Pricing</button>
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

                {{-- Calendar Availability Summary --}}
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Calendar Availability</h5>
                        <button type="button" onclick="goToActivityTab('availability')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Availability</button>
                    </div>
                    <div id="preview-availability-summary" class="text-xs text-slate-600 bg-slate-50 p-3 rounded-xl border border-slate-200/70">Default availability across all dates.</div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Overview</h5>
                        <button type="button" onclick="goToActivityTab('general')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Info</button>
                    </div>
                    <div id="preview-description" class="text-xs text-slate-600 leading-relaxed [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline">No description entered yet.</div>
                </div>

                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                        <div class="flex items-center justify-between mb-2.5">
                            <h5 class="text-xs font-bold text-primary uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-sparkles"></i> Highlights
                            </h5>
                            <button type="button" onclick="goToActivityTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                        </div>
                        <ul id="preview-highlights" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs text-slate-600"></ul>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                            <div class="flex items-center justify-between mb-2.5">
                                <h5 class="text-xs font-bold text-emerald-600 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check"></i> Inclusions
                                </h5>
                                <button type="button" onclick="goToActivityTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                            </div>
                            <ul id="preview-inclusions" class="space-y-1.5 text-xs text-slate-600"></ul>
                        </div>
                        <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                            <div class="flex items-center justify-between mb-2.5">
                                <h5 class="text-xs font-bold text-rose-600 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-xmark"></i> Exclusions
                                </h5>
                                <button type="button" onclick="goToActivityTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                            </div>
                            <ul id="preview-exclusions" class="space-y-1.5 text-xs text-slate-600"></ul>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Activity Location Map</h5>
                        <button type="button" onclick="goToActivityTab('location')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Location</button>
                    </div>
                    <div class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative">
                        <iframe id="preview-map-iframe" src="about:blank" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="hidden w-full h-full"></iframe>
                        <div id="preview-map-empty" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                            <i class="fa-solid fa-map-location-dot text-2xl text-slate-300 mb-2"></i>
                            <span>No location or map embed URL entered yet.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Action -->
            <div class="border-t border-slate-100 pt-5 mt-6 flex items-center justify-between gap-3">
                <a href="{{ route('admin.activities.index') }}" class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition text-center">
                    Cancel
                </a>

                <button type="submit" id="activity-save-btn"
                    class="py-2.5 px-7 bg-primary hover:bg-blue-700 active:scale-95 text-white rounded-lg text-xs font-semibold shadow-md transition inline-flex items-center justify-center gap-2 cursor-pointer">
                    <i id="activity-save-icon" class="fa-solid fa-check text-[11px]"></i>
                    <span id="activity-save-label">Save</span>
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
                <p class="text-[11px] text-slate-400 mt-0.5">Select one or more previously uploaded images to include in this activity's gallery.</p>
            </div>
            <button type="button" onclick="closeServerMediaModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="server-media-search" oninput="renderServerMediaGrid()" placeholder="Filter by filename or folder..."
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
                <button type="button" onclick="closeServerMediaModal()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">Cancel</button>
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
    const activityTabsOrder = ['general', 'location', 'pricing', 'availability', 'features', 'gallery', 'seo', 'preview'];
    let currentActivityTab = @json($initialTab);
    const savedActivityPrice = {{ (float) ($activity->price ?? 0) }};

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

    function goToActivityTab(tabKey) {
        if (!activityTabsOrder.includes(tabKey)) return;
        currentActivityTab = tabKey;

        const activeTabInput = document.getElementById('activity-active-tab-input');
        if (activeTabInput) activeTabInput.value = tabKey;

        const activeTabClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t', 'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'];
        const inactiveTabClasses = ['border-transparent', 'text-slate-500', 'font-semibold', 'hover:text-slate-700'];

        document.querySelectorAll('.activity-tab-btn').forEach(function(btn) {
            const isMatch = btn.getAttribute('data-activity-tab') === tabKey;
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            activeTabClasses.forEach(c => btn.classList.toggle(c, isMatch));
            inactiveTabClasses.forEach(c => btn.classList.toggle(c, !isMatch));
        });

        document.querySelectorAll('.activity-tab-panel').forEach(function(panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-activity-panel') !== tabKey);
        });

        if (tabKey === 'location') {
            updateMapPreviews();
        } else if (tabKey === 'preview') {
            renderActivityPreview();
        }
        window.syncAdminTabQueryParam?.(tabKey);
    }

    let activityToastTimer = null;
    function showActivityToast(message, type = 'success', title = null) {
        const toast = document.getElementById('activity-toast');
        const iconWrap = document.getElementById('activity-toast-icon');
        const titleEl = document.getElementById('activity-toast-title');
        const msgEl = document.getElementById('activity-toast-message');
        if (!toast) return;

        clearTimeout(activityToastTimer);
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

        activityToastTimer = setTimeout(hideActivityToast, 3500);
    }

    function hideActivityToast() {
        const toast = document.getElementById('activity-toast');
        if (!toast) return;
        toast.classList.add('translate-y-2', 'opacity-0');
        toast.classList.remove('translate-y-0', 'opacity-100');
        setTimeout(() => toast.classList.add('hidden'), 250);
    }

    // Google Maps Live Preview
    const resolveMapEndpoint = @json(route('admin.tours.resolve-map'));
    const resolvedMapCache = new Map();
    let resolveMapAbort = null;

    function extractDirectGoogleMapsEmbedUrl(raw) {
        const trimmed = (raw || '').trim();
        if (!trimmed) return null;

        let candidate = trimmed;
        const iframeMatch = trimmed.match(/<iframe[^>]+src=["']([^"']+)["']/i);
        if (iframeMatch && iframeMatch[1]) candidate = iframeMatch[1].trim();

        try {
            const url = new URL(candidate);
            const host = url.hostname.toLowerCase();
            if (!['http:', 'https:'].includes(url.protocol)) return null;
            const isGoogleHost = /(^|\.)google\.[a-z.]+$/.test(host) || /^maps\.google\.[a-z.]+$/.test(host);
            if (!isGoogleHost) return null;
            if (url.pathname.includes('/maps/embed') || url.searchParams.get('output') === 'embed') return candidate;

            const coordBangMatch = candidate.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);
            if (coordBangMatch) return `https://maps.google.com/maps?q=${coordBangMatch[1]},${coordBangMatch[2]}&z=14&output=embed`;
            const coordAtMatch = candidate.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
            if (coordAtMatch) return `https://maps.google.com/maps?q=${coordAtMatch[1]},${coordAtMatch[2]}&z=13&output=embed`;
            const qParam = url.searchParams.get('q') || url.searchParams.get('query');
            if (qParam) return `https://maps.google.com/maps?q=${encodeURIComponent(qParam)}&z=13&output=embed`;
            const placeMatch = url.pathname.match(/\/maps\/place\/([^/]+)/i);
            if (placeMatch && placeMatch[1]) {
                return `https://maps.google.com/maps?q=${encodeURIComponent(decodeURIComponent(placeMatch[1].replace(/\+/g, ' ')))}&z=13&output=embed`;
            }
        } catch (err) {
            return null;
        }
        return null;
    }

    function applyMapEmbedUrl(embedUrl) {
        [
            { iframeId: 'location-map-iframe', emptyId: 'location-map-empty' },
            { iframeId: 'preview-map-iframe', emptyId: 'preview-map-empty' },
        ].forEach(function(pair) {
            const iframe = document.getElementById(pair.iframeId);
            const empty = document.getElementById(pair.emptyId);
            if (!iframe || !empty) return;
            if (embedUrl) {
                if (iframe.getAttribute('src') !== embedUrl) iframe.setAttribute('src', embedUrl);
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
            const csrfToken = document.querySelector('#activity-form input[name="_token"]')?.value || '';
            const res = await fetch(resolveMapEndpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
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
        const panel = document.querySelector(`[data-activity-panel="${tabKey}"]`);
        if (!panel) return true;
        const requiredInputs = panel.querySelectorAll('input[required], textarea[required], select[required]');
        for (const el of requiredInputs) {
            if (!el.checkValidity()) {
                goToActivityTab(tabKey);
                el.focus();
                el.reportValidity();
                return false;
            }
        }
        return true;
    }

    function resolveErrorTab(fieldName) {
        if (['country', 'city', 'location', 'state', 'map_url'].includes(fieldName)) return 'location';
        if (fieldName === 'price' || fieldName.startsWith('pricing_settings')) return 'pricing';
        if (fieldName === 'availability_json' || fieldName.startsWith('availability')) return 'availability';
        if (fieldName.startsWith('highlights') || fieldName.startsWith('inclusions') || fieldName.startsWith('exclusions')) return 'features';
        if (fieldName.startsWith('images') || fieldName.startsWith('image_files') || fieldName === 'primary_image') return 'gallery';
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
        (images || []).forEach(url => appendSavedGalleryCard(url));
        checkEmptyGallery();
        if (primaryImage) setAsPrimary(primaryImage);
    }

    function renderActivityPreview() {
        syncAllFeatureEditors();
        const title = document.getElementById('title')?.value.trim() || '';
        const pricingMode = document.getElementById('pricing_price_type')?.value || 'by_person';
        const fixedPriceVal = document.getElementById('pricing_fixed_price')?.value || '';
        const adultPriceVal = document.getElementById('pricing_adult_price')?.value || '';
        const child2to5Val = document.getElementById('pricing_child_2_5_price')?.value || '';
        const child6to11Val = document.getElementById('pricing_child_6_11_price')?.value || '';
        const infantPriceVal = document.getElementById('pricing_infant_price')?.value || '';
        const derivedRaw = pricingMode === 'fixed' ? fixedPriceVal : adultPriceVal;
        const priceVal = derivedRaw !== '' ? (parseFloat(derivedRaw) || 0) : savedActivityPrice;
        const duration = document.getElementById('duration')?.value.trim() || '1 Hour';
        const groupSize = document.getElementById('group_size')?.value.trim() || '';
        const languages = document.getElementById('languages')?.value.trim() || 'English, Hindi';
        const cancellation = document.getElementById('cancellation_policy')?.value.trim() || 'Flexible';
        const isActive = document.getElementById('is_active')?.checked ?? true;
        const isFeatured = document.getElementById('is_featured')?.checked ?? false;
        const description = document.getElementById('description')?.value.trim() || '';

        const loc = document.getElementById('location')?.value.trim() || '';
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
        document.getElementById('preview-title').textContent = title || 'Untitled Activity';
        document.getElementById('preview-price').textContent = '₹' + priceVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const locationParts = [loc, city, state, country].filter(Boolean);
        document.getElementById('preview-location-full').textContent = locationParts.length ? locationParts.join(' • ') : 'Location not specified';

        document.getElementById('preview-duration').textContent = duration;
        document.getElementById('preview-group-size').textContent = groupSize ? `Max ${groupSize} People` : 'Custom Group';
        document.getElementById('preview-languages').textContent = languages;
        document.getElementById('preview-cancellation').textContent = cancellation;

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

        const availPreviewEl = document.getElementById('preview-availability-summary');
        if (availPreviewEl && typeof window.getAvailabilitySummary === 'function') {
            const s = window.getAvailabilitySummary();
            availPreviewEl.textContent = s.total > 0
                ? `${s.total} custom date(s) configured (${s.open} available, ${s.closed} unavailable).`
                : 'Default availability across all dates.';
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

        function fillList(selector, targetId, iconHtml, emptyMsg) {
            const values = Array.from(document.querySelectorAll(selector)).map(el => el.value.trim()).filter(Boolean);
            const target = document.getElementById(targetId);
            if (!target) return;
            target.innerHTML = values.length
                ? values.map(v => `<li class="flex items-start gap-2">${iconHtml}<span>${sanitizeInlineHtml(v)}</span></li>`).join('')
                : `<li class="text-slate-400 italic">${emptyMsg}</li>`;
        }

        fillList('#highlights-hidden-inputs input', 'preview-highlights', '<i class="fa-solid fa-check text-primary mt-0.5 text-[10px]"></i>', 'No highlights added.');
        fillList('#inclusions-hidden-inputs input', 'preview-inclusions', '<i class="fa-solid fa-plus text-emerald-500 mt-0.5 text-[10px]"></i>', 'No inclusions added.');
        fillList('#exclusions-hidden-inputs input', 'preview-exclusions', '<i class="fa-solid fa-minus text-rose-500 mt-0.5 text-[10px]"></i>', 'No exclusions added.');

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
                thumbsEl.innerHTML = previewCards.map(c => `<div class="rounded-lg overflow-hidden aspect-video bg-white ${c === primaryCard ? 'ring-2 ring-primary' : 'border border-slate-200'}"><img src="${escapeHtml(c.dataset.imageSrc)}" class="w-full h-full object-cover"></div>`).join('');
            } else {
                thumbsEl.classList.add('hidden');
                thumbsEl.innerHTML = '';
            }
        } else {
            coverImgEl.src = 'https://images.unsplash.com/photo-1533130061792-64b345e4a833?auto=format&fit=crop&w=1200&q=80';
            coverBadgeEl.textContent = 'Default Placeholder (No Photos Added Yet)';
            thumbsEl.classList.add('hidden');
            thumbsEl.innerHTML = '';
        }

        updateMapPreviews();
    }

    // Gallery + Server Media Picker helpers
    function resolveClientImageSrc(url) {
        if (!url) return '';
        if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('/') || url.startsWith('data:')) return url;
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
        const safeUrl = escapeHtml(url);
        const safeSrc = escapeHtml(resolveClientImageSrc(url));

        const html = `
            <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm gallery-preview-card saved-gallery-card"
                 id="preview-saved-${id}" data-primary-key="${safeUrl}" data-image-src="${safeSrc}">
                <input type="hidden" name="images[]" value="${safeUrl}">
                <img src="${safeSrc}" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/600x400?text=Image+Not+Found'">
                <span class="cover-pill ${isPrimary ? '' : 'hidden'} absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                    <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                        <i class="fa-solid fa-star ${isPrimary ? 'text-amber-400' : 'text-slate-400 hover:text-amber-400'}"></i>
                    </button>
                    <button type="button" onclick="removeSavedGalleryImage(this)" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                    </button>
                </div>
            </div>
        `;
        if (emptyMsg) emptyMsg.insertAdjacentHTML('beforebegin', html);
        else grid.insertAdjacentHTML('beforeend', html);

        if (!document.getElementById('primary-image-input').value) setAsPrimary(url);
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
                const safeName = escapeHtml(file.name);
                const html = `
                    <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm preview-local-file gallery-preview-card"
                         id="preview-local-${index}" data-primary-key="${safeName}" data-image-src="${e.target.result}">
                        <img src="${e.target.result}" class="w-full h-full object-cover">
                        <span class="cover-pill ${isPrimary ? '' : 'hidden'} absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                            <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                                <i class="fa-solid fa-star ${isPrimary ? 'text-amber-400' : 'text-slate-400 hover:text-amber-400'}"></i>
                            </button>
                            <button type="button" onclick="removeLocalFile(${index})" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                                <i class="fa-solid fa-trash-can text-[11px]"></i>
                            </button>
                        </div>
                        <span class="absolute bottom-1 right-1 bg-slate-900/60 text-white text-[7px] font-bold uppercase px-1.5 py-0.5 rounded tracking-wide backdrop-blur-sm">New Upload</span>
                    </div>
                `;
                if (emptyMsg) emptyMsg.insertAdjacentHTML('beforebegin', html);
                else grid.insertAdjacentHTML('beforeend', html);
                if (!document.getElementById('primary-image-input').value) setAsPrimary(file.name);
            };
            reader.readAsDataURL(file);
        });
    }

    function handleFileSelect(input) {
        const files = input.files;
        if (!files || files.length === 0) return;
        Array.from(files).forEach(function(file) {
            if (!selectedLocalFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified)) {
                selectedLocalFiles.push(file);
            }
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
            const res = await fetch(@json(route('admin.tours.server-images')), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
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

        const existingSet = new Set(Array.from(document.querySelectorAll('#gallery-preview-grid .saved-gallery-card')).map(c => c.dataset.primaryKey));
        const filtered = serverMediaFiles.filter(file => !searchTerm || (file.name || '').toLowerCase().includes(searchTerm) || (file.folder || '').toLowerCase().includes(searchTerm));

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
            const borderClass = isSelected ? 'ring-2 ring-primary border-primary bg-blue-50/40' : (isAlreadyAdded ? 'border-emerald-300 bg-emerald-50/20 opacity-75' : 'border-slate-200 hover:border-primary/60 bg-white');
            return `
                <button type="button" onclick="toggleServerMediaSelection('${safeUrl}')"
                    class="group text-left rounded-xl border ${borderClass} overflow-hidden transition flex flex-col cursor-pointer relative shadow-xs">
                    <div class="aspect-video w-full bg-slate-100 relative overflow-hidden">
                        <img src="${safeUrl}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200" loading="lazy">
                        <span class="absolute top-1.5 left-1.5 bg-slate-900/65 text-white text-[9px] font-semibold px-1.5 py-0.5 rounded backdrop-blur-xs">${escapeHtml(file.folder)}</span>
                        ${isSelected ? '<span class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-primary text-white flex items-center justify-center shadow"><i class="fa-solid fa-check text-[10px]"></i></span>' : ''}
                        ${!isSelected && isAlreadyAdded ? '<span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[8px] font-bold uppercase shadow">In Gallery</span>' : ''}
                    </div>
                    <div class="p-2 flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-slate-700 truncate">${escapeHtml(file.name)}</span>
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
            if (starIcon) starIcon.className = isMatch ? 'fa-solid fa-star text-amber-400' : 'fa-solid fa-star text-slate-400 hover:text-amber-400';
            const coverPill = card.querySelector('.cover-pill');
            if (coverPill) coverPill.classList.toggle('hidden', !isMatch);
        });
    }

    function checkEmptyGallery() {
        const grid = document.getElementById('gallery-preview-grid');
        const emptyMsg = document.getElementById('empty-gallery-msg');
        if (grid.querySelectorAll('.gallery-preview-card').length === 0) {
            if (emptyMsg) emptyMsg.style.display = 'block';
            document.getElementById('primary-image-input').value = '';
        } else if (emptyMsg) {
            emptyMsg.style.display = 'none';
        }
    }

    // Rich Description & Always-List Feature Editors
    function sanitizeEditorHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A', 'BLOCKQUOTE']);
        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    if (!allowedTags.has(child.tagName)) {
                        child.replaceWith(document.createTextNode(child.textContent || ''));
                    } else {
                        Array.from(child.attributes).forEach(function(attr) {
                            const name = attr.name.toLowerCase();
                            if (child.tagName === 'A' && name === 'href') {
                                const val = (attr.value || '').trim();
                                if (!/^https?:\/\//i.test(val) && !val.startsWith('/') && !val.startsWith('#')) child.removeAttribute(attr.name);
                                else { child.setAttribute('target', '_blank'); child.setAttribute('rel', 'noopener noreferrer'); }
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
            editor.innerHTML = /<[a-z][\s\S]*>/i.test(initial)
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
            document.execCommand('insertHTML', false, html ? sanitizeEditorHtml(html) : escapeHtml(text).replace(/\n/g, '<br>'));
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

    function applyEditorHeading(tag) { if (tag) execDescCmd('formatBlock', tag); }

    function insertEditorLink() {
        const url = window.prompt('Enter URL (https://...)');
        if (!url) return;
        const trimmed = url.trim();
        if (!/^https?:\/\//i.test(trimmed)) {
            showActivityToast('Please enter a valid http:// or https:// URL.', 'error', 'Invalid URL');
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
        if (li.childNodes.length === 1 && li.firstChild.nodeName === 'BR') range.setStartBefore(li.firstChild);
        else { range.selectNodeContents(li); range.collapse(!atEnd); }
        sel.removeAllRanges();
        sel.addRange(range);
    }

    function ensureFeatureListStructure(editor) {
        if (!editor) return null;
        let list = editor.querySelector('ul');
        if (!list) {
            const rawLines = (editor.innerText || '').split(/\n+/).map(s => s.trim()).filter(Boolean);
            list = document.createElement('ul');
            if (rawLines.length === 0) {
                const li = document.createElement('li'); li.innerHTML = '<br>'; list.appendChild(li);
            } else {
                rawLines.forEach(line => { const li = document.createElement('li'); li.textContent = line; list.appendChild(li); });
            }
            editor.innerHTML = '';
            editor.appendChild(list);
        } else {
            Array.from(editor.childNodes).forEach(function(node) {
                if (node === list) return;
                if (node.nodeType === Node.TEXT_NODE) {
                    if (node.textContent.trim()) { const li = document.createElement('li'); li.textContent = node.textContent.trim(); list.appendChild(li); }
                    node.remove();
                } else if (node.nodeType === Node.ELEMENT_NODE) {
                    const txt = (node.innerText || '').trim();
                    if (txt) { const li = document.createElement('li'); li.innerHTML = sanitizeInlineHtml(node.innerHTML) || escapeHtml(txt); list.appendChild(li); }
                    node.remove();
                }
            });
            if (list.querySelectorAll('li').length === 0) { const li = document.createElement('li'); li.innerHTML = '<br>'; list.appendChild(li); }
        }
        return list;
    }

    function syncFeatureEditor(key) {
        const editor = document.getElementById(`${key}-editor`);
        const hiddenWrap = document.getElementById(`${key}-hidden-inputs`);
        const placeholder = document.getElementById(`${key}-placeholder`);
        const countEl = document.getElementById(`${key}-item-count`);
        if (!editor || !hiddenWrap) return;

        const list = ensureFeatureListStructure(editor);
        const items = [];
        Array.from(list.querySelectorAll('li')).forEach(function(li) {
            if ((li.innerText || '').replace(/\u200B/g, '').trim().length === 0) return;
            const cleanHtml = sanitizeInlineHtml(li.innerHTML);
            if (cleanHtml) items.push(cleanHtml);
        });

        hiddenWrap.innerHTML = items.map(val => `<input type="hidden" name="${key}[]" value="${escapeHtml(val)}">`).join('');
        if (placeholder) placeholder.classList.toggle('hidden', items.length > 0);
        if (countEl) countEl.textContent = `${items.length} ${items.length === 1 ? 'item' : 'items'}`;
    }

    function syncAllFeatureEditors() {
        ['highlights', 'inclusions', 'exclusions'].forEach(syncFeatureEditor);
    }

    function execFeatureCmd(key, command) {
        const editor = document.getElementById(`${key}-editor`);
        if (!editor) return;
        editor.focus();
        ensureFeatureListStructure(editor);
        document.execCommand(command, false, null);
        syncFeatureEditor(key);
    }

    function initFeatureListEditors() {
        ['highlights', 'inclusions', 'exclusions'].forEach(function(key) {
            const editor = document.getElementById(`${key}-editor`);
            if (!editor) return;
            ensureFeatureListStructure(editor);

            editor.addEventListener('keydown', function(e) {
                const list = ensureFeatureListStructure(editor);
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const sel = window.getSelection();
                    const currentLi = sel?.anchorNode ? (sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode.parentElement : sel.anchorNode)?.closest('li') : null;
                    const newLi = document.createElement('li');
                    newLi.innerHTML = '<br>';
                    if (currentLi && list.contains(currentLi) && sel.rangeCount > 0) {
                        const range = sel.getRangeAt(0);
                        const afterRange = range.cloneRange();
                        afterRange.setEndAfter(currentLi.lastChild || currentLi);
                        const tmp = document.createElement('div');
                        tmp.appendChild(afterRange.extractContents());
                        const tail = sanitizeInlineHtml(tmp.innerHTML);
                        if (!sanitizeInlineHtml(currentLi.innerHTML)) currentLi.innerHTML = '<br>';
                        if (tail) newLi.innerHTML = tail;
                        currentLi.insertAdjacentElement('afterend', newLi);
                        placeCaretInLi(newLi, false);
                    } else {
                        list.appendChild(newLi);
                        placeCaretInLi(newLi, false);
                    }
                    syncFeatureEditor(key);
                } else if (e.key === 'Backspace') {
                    const lis = list.querySelectorAll('li');
                    if (lis.length <= 1 && (lis[0]?.innerText || '').replace(/\u200B/g, '').trim().length === 0) {
                        e.preventDefault();
                        if (lis[0]) { lis[0].innerHTML = '<br>'; placeCaretInLi(lis[0], false); }
                    }
                }
            });

            editor.addEventListener('paste', function(e) {
                e.preventDefault();
                const list = ensureFeatureListStructure(editor);
                const html = e.clipboardData?.getData('text/html') || '';
                const plain = e.clipboardData?.getData('text/plain') || '';
                let lines = [];
                if (html) {
                    const tmp = document.createElement('template');
                    tmp.innerHTML = html;
                    const els = tmp.content.querySelectorAll('li, p, div');
                    if (els.length > 0) lines = Array.from(els).map(el => sanitizeInlineHtml(el.innerHTML)).filter(s => s.replace(/<[^>]+>/g, '').trim().length > 0);
                }
                if (lines.length === 0) lines = plain.split(/\r?\n/).map(s => escapeHtml(s.trim())).filter(Boolean);
                if (lines.length === 0) return;

                const sel = window.getSelection();
                const currentLi = sel?.anchorNode ? (sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode.parentElement : sel.anchorNode)?.closest('li') : null;
                let anchorLi = currentLi && list.contains(currentLi) ? currentLi : list.lastElementChild;
                lines.forEach(function(lineHtml, idx) {
                    if (idx === 0 && anchorLi && (anchorLi.innerText || '').trim() === '') {
                        anchorLi.innerHTML = lineHtml;
                    } else {
                        const li = document.createElement('li'); li.innerHTML = lineHtml;
                        if (anchorLi) anchorLi.insertAdjacentElement('afterend', li); else list.appendChild(li);
                        anchorLi = li;
                    }
                });
                placeCaretInLi(anchorLi, true);
                syncFeatureEditor(key);
            });

            editor.addEventListener('input', () => syncFeatureEditor(key));
            editor.addEventListener('blur', () => syncFeatureEditor(key));
            syncFeatureEditor(key);
        });
    }

    // Master Data Location Dropdowns
    const masterDestinationsData = @json($masterDestinations);
    const initialActivityCity = @json($selectedCity);
    const initialActivityLocation = @json($selectedLocation);

    function populateSelectWithList(selectEl, placeholder, items, preferredValue) {
        if (!selectEl) return;
        const target = (preferredValue || '').trim();
        const targetLower = target.toLowerCase();
        selectEl.innerHTML = '';
        const ph = document.createElement('option'); ph.value = ''; ph.textContent = placeholder; selectEl.appendChild(ph);

        let matched = false;
        items.forEach(function(item) {
            const opt = document.createElement('option'); opt.value = item; opt.textContent = item;
            if (target && item.toLowerCase() === targetLower) { opt.selected = true; matched = true; }
            selectEl.appendChild(opt);
        });
        if (target && !matched) {
            const customOpt = document.createElement('option'); customOpt.value = target; customOpt.textContent = target; customOpt.selected = true;
            selectEl.appendChild(customOpt);
        }
    }

    function refreshCityAndLocationOptions(preferredCity, preferredLocation) {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        if (!countrySelect || !citySelect) return;

        const selectedCountry = countrySelect.value.trim().toLowerCase();
        const matchingDestinations = masterDestinationsData.filter(d => !selectedCountry || (d.country || '').trim().toLowerCase() === selectedCountry);
        const uniqueCities = [];
        const citySeen = new Set();
        matchingDestinations.forEach(function(d) {
            const c = (d.city || '').trim();
            if (c && !citySeen.has(c.toLowerCase())) { citySeen.add(c.toLowerCase()); uniqueCities.push(c); }
        });
        uniqueCities.sort((a, b) => a.localeCompare(b));
        populateSelectWithList(citySelect, 'Select City', uniqueCities, preferredCity !== undefined ? preferredCity : citySelect.value);
        refreshLocationOptions(preferredLocation);
    }

    function refreshLocationOptions(preferredLocation) {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        const locationSelect = document.getElementById('location');
        if (!countrySelect || !citySelect || !locationSelect) return;

        const selectedCountry = countrySelect.value.trim().toLowerCase();
        const selectedCity = citySelect.value.trim().toLowerCase();
        const scoped = masterDestinationsData.filter(d => (!selectedCountry || (d.country || '').trim().toLowerCase() === selectedCountry) && (!selectedCity || (d.city || '').trim().toLowerCase() === selectedCity));

        const uniqueLocs = [];
        const locSeen = new Set();
        scoped.forEach(d => (d.locations || []).forEach(function(loc) {
            const cleaned = (loc || '').trim();
            if (cleaned && !locSeen.has(cleaned.toLowerCase())) { locSeen.add(cleaned.toLowerCase()); uniqueLocs.push(cleaned); }
        }));
        if (uniqueLocs.length === 0 && citySelect.value.trim()) uniqueLocs.push(citySelect.value.trim());

        populateSelectWithList(locationSelect, 'Select Location', uniqueLocs, preferredLocation !== undefined ? preferredLocation : locationSelect.value);
    }

    function initMasterLocationDropdowns() {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        if (!countrySelect || !citySelect) return;
        refreshCityAndLocationOptions(initialActivityCity, initialActivityLocation);
        countrySelect.addEventListener('change', () => refreshCityAndLocationOptions('', ''));
        citySelect.addEventListener('change', () => refreshLocationOptions(''));
    }

    document.addEventListener('DOMContentLoaded', function() {
        initDescriptionEditor();
        initFeatureListEditors();
        initMasterLocationDropdowns();

        const tabButtons = Array.from(document.querySelectorAll('.activity-tab-btn'));
        tabButtons.forEach(function(btn, idx) {
            btn.addEventListener('click', () => goToActivityTab(btn.getAttribute('data-activity-tab')));
            btn.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight') { e.preventDefault(); const n = tabButtons[(idx + 1) % tabButtons.length]; n.focus(); goToActivityTab(n.getAttribute('data-activity-tab')); }
                else if (e.key === 'ArrowLeft') { e.preventDefault(); const p = tabButtons[(idx - 1 + tabButtons.length) % tabButtons.length]; p.focus(); goToActivityTab(p.getAttribute('data-activity-tab')); }
            });
        });

        let mapPreviewDebounce = null;
        ['map_url', 'location', 'city', 'state', 'country'].forEach(function(fieldId) {
            const el = document.getElementById(fieldId);
            if (!el) return;
            ['input', 'change'].forEach(evt => el.addEventListener(evt, function() {
                clearTimeout(mapPreviewDebounce);
                mapPreviewDebounce = setTimeout(updateMapPreviews, 350);
            }));
        });
        updateMapPreviews();

        const form = document.getElementById('activity-form');
        const saveBtn = document.getElementById('activity-save-btn');
        const saveIcon = document.getElementById('activity-save-icon');
        const saveLabel = document.getElementById('activity-save-label');

        if (form) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                syncDescriptionFromEditor();
                syncAllFeatureEditors();

                const tabsToValidate = currentActivityTab === 'preview' ? ['general', 'location'] : [currentActivityTab];
                for (const tabKey of tabsToValidate) {
                    if (!validateTabPanel(tabKey)) return false;
                }

                if (saveBtn) saveBtn.disabled = true;
                if (saveIcon) saveIcon.className = 'fa-solid fa-circle-notch fa-spin text-[11px]';
                if (saveLabel) saveLabel.textContent = 'Saving...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: new FormData(form),
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        const errWrap = document.getElementById('activity-ajax-errors');
                        const errList = document.getElementById('activity-ajax-errors-list');
                        if (errWrap && errList && data.errors) {
                            const messages = [];
                            let firstField = null;
                            Object.entries(data.errors).forEach(function([field, msgs]) {
                                if (!firstField) firstField = field;
                                (msgs || []).forEach(m => messages.push(m));
                            });
                            errList.innerHTML = messages.map(m => `<li>${escapeHtml(m)}</li>`).join('');
                            errWrap.classList.remove('hidden');
                            if (firstField) goToActivityTab(resolveErrorTab(firstField));
                        }
                        showActivityToast(data.message || 'Please check the highlighted fields.', 'error', 'Could Not Save');
                        return;
                    }

                    document.getElementById('activity-ajax-errors')?.classList.add('hidden');

                    if (data.activity) {
                        if (data.activity.update_url) {
                            form.action = data.activity.update_url;
                            let methodInput = document.getElementById('activity-form-method-override');
                            if (!methodInput) {
                                methodInput = document.createElement('input');
                                methodInput.type = 'hidden'; methodInput.name = '_method'; methodInput.id = 'activity-form-method-override';
                                form.prepend(methodInput);
                            }
                            methodInput.value = 'PUT';
                        }
                        if (Array.isArray(data.activity.images)) syncSavedGallery(data.activity.images, data.activity.primary_image || '');
                        if (data.activity.availability !== undefined) window.syncSavedAvailability?.(data.activity.availability);
                        if (data.activity.seo) window.syncSavedSeoImages?.(data.activity.seo);
                    }

                    showActivityToast(data.message || 'Changes saved successfully.', 'success');

                    if (data.redirect_url) {
                        setTimeout(() => { window.location.href = data.redirect_url; }, 650);
                        return;
                    }

                    const curIdx = activityTabsOrder.indexOf(currentActivityTab);
                    if (curIdx >= 0 && curIdx < activityTabsOrder.length - 1) {
                        const nextTab = activityTabsOrder[curIdx + 1];
                        if (data.activity?.edit_url) window.history.replaceState({}, '', `${data.activity.edit_url}?tab=${encodeURIComponent(nextTab)}`);
                        goToActivityTab(nextTab);
                    }
                } catch (err) {
                    showActivityToast('Network or server error while saving.', 'error', 'Save Failed');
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
