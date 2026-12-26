@php
    $isEdit = isset($tour) && $tour !== null;

    $highlights = old('highlights', $isEdit ? $tour->highlights ?? [] : []);
    if (!is_array($highlights) || count($highlights) === 0) {
        $highlights = [''];
    }

    $inclusions = old('inclusions', $isEdit ? $tour->inclusions ?? [] : []);
    if (!is_array($inclusions) || count($inclusions) === 0) {
        $inclusions = [''];
    }

    $exclusions = old('exclusions', $isEdit ? $tour->exclusions ?? [] : []);
    if (!is_array($exclusions) || count($exclusions) === 0) {
        $exclusions = [''];
    }

    $itineraries = old('itinerary', $isEdit ? $tour->itinerary ?? [] : []);
    if (!is_array($itineraries) || count($itineraries) === 0) {
        $itineraries = [['title' => '', 'content' => '']];
    }

    $existingImages = array_values(array_filter(old('images', $isEdit ? $tour->images ?? [] : [])));
    $primaryImageValue = old('primary_image', $isEdit ? $tour->primary_image ?? '' : '');

    $pricing = old('pricing_settings', $isEdit ? $tour->pricing_settings ?? [] : []);
    if (!is_array($pricing)) {
        $pricing = [];
    }
    $pricingDefaults = [
        'price_type' => 'by_person',
        'fixed_price' => '',
        'adult_price' => '',
        'child_2_5_price' => '',
        'child_6_11_price' => '',
        'infant_price' => '',
        'disable_adult_booking' => false,
        'disable_child_booking' => false,
        'disable_infant_booking' => false,
        'disable_adult_name_required' => false,
        'disable_children_name_required' => false,
        'disable_infant_name_required' => false,
    ];
    if (!array_key_exists('child_2_5_price', $pricing) && array_key_exists('child_price', $pricing)) {
        $pricing['child_2_5_price'] = $pricing['child_price'];
    }
    $pricing = array_merge($pricingDefaults, $pricing);

    $isActiveChecked = old('title') !== null ? (bool) old('is_active') : ($isEdit ? (bool) $tour->is_active : true);
    $isFeaturedChecked =
        old('title') !== null ? (bool) old('is_featured') : ($isEdit ? (bool) $tour->is_featured : false);

    $formTabs = [
        ['key' => 'general', 'step' => 1, 'label' => 'General Info', 'icon' => 'fa-circle-info'],
        ['key' => 'location', 'step' => 2, 'label' => 'Location', 'icon' => 'fa-location-dot'],
        ['key' => 'pricing', 'step' => 3, 'label' => 'Pricing', 'icon' => 'fa-tags'],
        ['key' => 'features', 'step' => 4, 'label' => 'Features', 'icon' => 'fa-list-check'],
        ['key' => 'itinerary', 'step' => 5, 'label' => 'Itinerary', 'icon' => 'fa-calendar-days'],
        ['key' => 'packages', 'step' => 6, 'label' => 'Packages', 'icon' => 'fa-layer-group'],
        ['key' => 'extras', 'step' => 7, 'label' => 'Extras', 'icon' => 'fa-circle-plus'],
        ['key' => 'gallery', 'step' => 8, 'label' => 'Gallery', 'icon' => 'fa-images'],
        ['key' => 'faq', 'step' => 9, 'label' => 'FAQ', 'icon' => 'fa-circle-question'],
        ['key' => 'seo', 'step' => 10, 'label' => 'SEO', 'icon' => 'fa-magnifying-glass'],
    ];

    $errorTab = null;
    if (
        $errors->hasAny([
            'title',
            'tour_type',
            'tour_type.*',
            'duration_days',
            'duration_nights',
            'min_group_size',
            'group_size',
            'languages',
            'description',
            'early_booking_days',
            'enable_booking',
            'enable_inquiry',
        ])
    ) {
        $errorTab = 'general';
    } elseif ($errors->hasAny(['location', 'city', 'state', 'country', 'map_url'])) {
        $errorTab = 'location';
    } elseif ($errors->hasAny(['price', 'pricing_settings', 'pricing_settings.*', 'availability_json'])) {
        $errorTab = 'pricing';
    } elseif (
        $errors->hasAny(['highlights', 'highlights.*', 'inclusions', 'inclusions.*', 'exclusions', 'exclusions.*'])
    ) {
        $errorTab = 'features';
    } elseif (
        $errors->hasAny([
            'has_flights',
            'flight_details',
            'flight_details.*',
            'itinerary',
            'itinerary.*.title',
            'itinerary.*.content',
            'important_note',
        ])
    ) {
        $errorTab = 'itinerary';
    } elseif ($errors->hasAny(['packages', 'packages.*'])) {
        $errorTab = 'packages';
    } elseif ($errors->hasAny(['extras', 'extras.*'])) {
        $errorTab = 'extras';
    } elseif (
        $errors->hasAny(['images', 'images.*', 'image_files', 'image_files.*', 'primary_image', 'brochure_pdf_file'])
    ) {
        $errorTab = 'gallery';
    } elseif ($errors->hasAny(['faqs', 'faqs.*'])) {
        $errorTab = 'faq';
    } elseif ($errors->hasAny(['slug', 'seo', 'seo.*'])) {
        $errorTab = 'seo';
    }
    $validTabKeys = array_column($formTabs, 'key');
    $requestedTab = $initialTab ?? request('tab', 'general');
    $requestedTab = in_array($requestedTab, $validTabKeys, true) ? $requestedTab : 'general';
    $initialTab = $errorTab ?? $requestedTab;
@endphp

<!-- Floating Toast Notification -->
<div id="tour-toast" role="status" aria-live="polite"
    class="fixed top-5 right-5 z-[999] hidden max-w-sm w-full sm:w-auto bg-white border border-slate-200 shadow-2xl rounded-2xl p-3.5 pr-4 flex items-center gap-3 transition-all duration-300 translate-y-2 opacity-0">
    <div id="tour-toast-icon"
        class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <i class="fa-solid fa-circle-check text-base"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p id="tour-toast-title" class="text-xs font-bold text-slate-900">Saved</p>
        <p id="tour-toast-message" class="text-[11px] text-slate-600 mt-0.5 leading-snug"></p>
    </div>
    <button type="button" onclick="hideTourToast()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer"
        aria-label="Close notification">
        <i class="fa-solid fa-xmark text-xs"></i>
    </button>
</div>

<div class="max-w-5xl mx-auto">
    <!-- Main Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        @if ($errors->any())
            <div class="mx-5 mt-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                <p class="font-bold mb-1 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-exclamation"></i> Please fix the highlighted fields:
                </p>
                <ul class="list-disc pl-5 space-y-0.5 text-[11px]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Connected Tabs Bar -->
        <div class="border-b border-slate-200 bg-slate-50/80 px-4 sm:px-6 pt-3">
            <div class="flex flex-wrap items-center gap-1" role="tablist" aria-label="Tour package sections">
                @foreach ($formTabs as $tab)
                    @php $isActiveTab = $tab['key'] === $initialTab; @endphp
                    <button type="button" role="tab" data-tour-tab="{{ $tab['key'] }}"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        class="tour-tab-btn inline-flex items-center px-4 py-2.5 text-xs whitespace-nowrap transition shrink-0 cursor-pointer rounded-t-lg border-b-2 {{ $isActiveTab ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'text-slate-500 font-semibold border-transparent hover:text-slate-800 hover:bg-slate-100/70' }}">
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Form -->
        <form id="tour-package-form" action="{{ $action }}" method="POST" enctype="multipart/form-data"
            novalidate class="p-5 sm:p-6">
            @csrf
            @if (strtoupper($method ?? 'POST') !== 'POST')
                <input type="hidden" name="_method" id="tour-form-method" value="{{ strtoupper($method) }}">
            @endif
            <input type="hidden" name="active_tab" id="tour-active-tab-input" value="{{ $initialTab }}">
            <input type="hidden" name="step_save" value="1">

            {{-- TAB 1: GENERAL INFORMATION --}}
            <div data-tour-panel="general"
                class="tour-tab-panel space-y-5 {{ $initialTab === 'general' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="title" class="block text-xs font-semibold text-slate-600 mb-1">Tour Package Title
                            <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" id="title"
                            value="{{ old('title', $tour->title ?? '') }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition"
                            placeholder="e.g. Jannat-e-Kashmir (4N Srinagar) - TSP-161">
                        @error('title')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tour Type / Category</label>
                        @php
                            $selectedTourTypes = \App\Models\Tour::parseTourTypes(
                                old('tour_type', $tour->tour_type ?? ''),
                            );
                            $selectedLowerMap = collect($selectedTourTypes)
                                ->mapWithKeys(fn($t) => [mb_strtolower($t) => true])
                                ->all();
                            $tourTypeOptions = [];
                            try {
                                $tourTypeOptions = \App\Models\MasterDataItem::where('category', 'tour_types')
                                    ->where('is_active', true)
                                    ->orderBy('sort_order')
                                    ->orderBy('name')
                                    ->pluck('name')
                                    ->all();
                            } catch (\Throwable $e) {
                                $tourTypeOptions = [];
                            }
                            if (empty($tourTypeOptions)) {
                                $tourTypeOptions = [
                                    'Honeymoon',
                                    'Family Holidays',
                                    'Adventure',
                                    'Group Tour',
                                    'Luxury',
                                    'Pilgrimage',
                                ];
                            }
                            $optionLowerMap = collect($tourTypeOptions)
                                ->mapWithKeys(fn($t) => [mb_strtolower(trim((string) $t)) => true])
                                ->all();
                            $mergedTourTypeOptions = $tourTypeOptions;
                            foreach ($selectedTourTypes as $selType) {
                                if (!isset($optionLowerMap[mb_strtolower($selType)])) {
                                    $mergedTourTypeOptions[] = $selType;
                                    $optionLowerMap[mb_strtolower($selType)] = true;
                                }
                            }
                        @endphp
                        <input type="hidden" name="tour_type_submitted" value="1">
                        <div class="relative" id="tour-type-multi-wrap">
                            <div id="tour-type-multi-trigger" onclick="toggleTourTypeDropdown()" tabindex="0"
                                role="button" aria-haspopup="listbox" aria-expanded="false"
                                onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggleTourTypeDropdown(); }"
                                class="w-full min-h-[38px] px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer flex items-center justify-between gap-2">
                                <div id="tour-type-chips-container"
                                    class="flex flex-wrap items-center gap-1.5 flex-1 min-w-0">
                                    @if (empty($selectedTourTypes))
                                        <span class="text-slate-400">Select Tour Type(s)</span>
                                    @else
                                        @foreach ($selectedTourTypes as $selType)
                                            <span
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-primary border border-blue-200 text-[11px] font-semibold">
                                                <span>{{ $selType }}</span>
                                                <button type="button"
                                                    onclick="event.stopPropagation(); removeTourTypeTag(@json($selType))"
                                                    class="hover:text-rose-600 cursor-pointer leading-none"
                                                    aria-label="Remove {{ $selType }}">
                                                    <i class="fa-solid fa-xmark text-[9px]"></i>
                                                </button>
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                                <i id="tour-type-chevron"
                                    class="fa-solid fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform duration-150"></i>
                            </div>

                            <div id="tour-type-multi-menu"
                                class="hidden absolute z-30 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1.5 space-y-0.5">
                                @foreach ($mergedTourTypeOptions as $typeOption)
                                    @php
                                        $isChecked = isset(
                                            $selectedLowerMap[mb_strtolower(trim((string) $typeOption))],
                                        );
                                    @endphp
                                    <label
                                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg hover:bg-slate-50 cursor-pointer transition text-xs text-slate-700">
                                        <input type="checkbox" name="tour_type[]" value="{{ $typeOption }}"
                                            {{ $isChecked ? 'checked' : '' }} onchange="syncTourTypeMultiUi()"
                                            class="tour-type-checkbox w-3.5 h-3.5 rounded border-slate-300 text-primary focus:ring-primary cursor-pointer">
                                        <span class="font-medium">{{ $typeOption }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @error('tour_type')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                        @error('tour_type.*')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="duration_nights" class="block text-xs font-semibold text-slate-600">Duration
                                Nights</label>
                            <span id="duration-live-hint"
                                class="text-[10px] font-semibold text-primary bg-blue-50 px-2 py-0.5 rounded"></span>
                        </div>
                        <input type="number" name="duration_nights" id="duration_nights"
                            value="{{ old('duration_nights', $tour->duration_nights ?? '') }}" min="0"
                            placeholder="e.g. 4"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('duration_nights')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="duration_days" class="block text-xs font-semibold text-slate-600 mb-1">Duration
                            Days</label>
                        <input type="number" name="duration_days" id="duration_days"
                            value="{{ old('duration_days', $tour->duration_days ?? '') }}" min="0"
                            placeholder="e.g. 5"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('duration_days')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="min_group_size" class="block text-xs font-semibold text-slate-600 mb-1">Minimum
                            Group Size</label>
                        <input type="number" name="min_group_size" id="min_group_size"
                            value="{{ old('min_group_size', $tour->min_group_size ?? '') }}" min="1"
                            placeholder="e.g. 2"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('min_group_size')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="group_size" class="block text-xs font-semibold text-slate-600 mb-1">Max Group Size
                            (Guests)</label>
                        <input type="number" name="group_size" id="group_size"
                            value="{{ old('group_size', $tour->group_size ?? '') }}" min="1"
                            placeholder="e.g. 10"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('group_size')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="languages" class="block text-xs font-semibold text-slate-600 mb-1">Supported
                            Languages</label>
                        <input type="text" name="languages" id="languages"
                            value="{{ old('languages', $tour->languages ?? 'English, Hindi') }}"
                            placeholder="e.g. English, Hindi"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('languages')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Toggles: Active & Featured -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <label
                        class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                        <div>
                            <span class="block text-xs font-bold text-slate-700">Active Status</span>
                            <span class="block text-[10px] text-slate-400">Visible to visitors on the public
                                website</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_active" id="is_active" value="1"
                                {{ $isActiveChecked ? 'checked' : '' }} class="sr-only peer">
                            <div
                                class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary">
                            </div>
                        </div>
                    </label>

                    <label
                        class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                        <div>
                            <span class="block text-xs font-bold text-slate-700">Featured Package</span>
                            <span class="block text-[10px] text-slate-400">Prioritize on homepage &amp; featured
                                sections</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" id="is_featured" value="1"
                                {{ $isFeaturedChecked ? 'checked' : '' }} class="sr-only peer">
                            <div
                                class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500">
                            </div>
                        </div>
                    </label>
                </div>

                @include('admin.partials.booking-inquiry-toggles', ['model' => $tour ?? null])

                {{-- Early Booking Requirement --}}
                @php
                    $earlyBookingVal = old('early_booking_days', $isEdit ? $tour->early_booking_days ?? '' : '');
                    $earlyBookingStr = $earlyBookingVal === null ? '' : (string) $earlyBookingVal;
                @endphp
                <div
                    class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-9 h-9 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-calendar-day text-sm"></i>
                        </div>
                        <div>
                            <label for="early_booking_days" class="block text-xs font-bold text-slate-800">Early
                                Booking</label>
                            <span class="block text-[11px] text-slate-400">Minimum days in advance guests must book
                                before tour date</span>
                        </div>
                    </div>
                    <div class="w-full sm:w-60 shrink-0">
                        <div class="relative">
                            <input type="number" name="early_booking_days" id="early_booking_days"
                                value="{{ $earlyBookingStr }}" min="0" max="365" step="1"
                                placeholder="e.g. 7 (blank = none)"
                                class="w-full pl-3 pr-12 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                            <span
                                class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">Days</span>
                        </div>
                        @error('early_booking_days')
                            <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="description-editor" class="block text-xs font-semibold text-slate-600">Package
                            Description</label>
                        <span id="description-char-count" class="text-[10px] text-slate-400 font-medium">0
                            characters</span>
                    </div>

                    <div
                        class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                        {{-- Rich Editor Toolbar --}}
                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-2 bg-slate-50 border-b border-slate-200"
                            role="toolbar" aria-label="Description formatting">
                            <select id="editor-heading-select"
                                onchange="applyEditorHeading(this.value); this.value='';"
                                class="pl-2.5 pr-7 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 rounded-md focus:outline-none cursor-pointer">
                                <option value="">Format</option>
                                <option value="P">Normal</option>
                                <option value="H2">Heading 2</option>
                                <option value="H3">Heading 3</option>
                            </select>

                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>

                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('bold')"
                                data-cmd="bold" title="Bold"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-bold"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="execDescCmd('italic')" data-cmd="italic" title="Italic"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-italic"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="execDescCmd('underline')" data-cmd="underline" title="Underline"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-underline"></i>
                            </button>

                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>

                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="execDescCmd('insertUnorderedList')" data-cmd="insertUnorderedList"
                                title="Bullet List"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-list-ul"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="execDescCmd('insertOrderedList')" data-cmd="insertOrderedList"
                                title="Numbered List"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-list-ol"></i>
                            </button>

                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>

                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="indentDescriptionBlock(2)"
                                title="Increase Indent (Tab)"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-indent"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="indentDescriptionBlock(-2)"
                                title="Decrease Indent (Shift+Tab)"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-outdent"></i>
                            </button>

                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>

                            <button type="button" onmousedown="event.preventDefault()" onclick="insertEditorLink()"
                                title="Insert Link"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-link"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()"
                                onclick="execDescCmd('removeFormat')" title="Clear Formatting"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-eraser"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('undo')"
                                title="Undo"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-rotate-left"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('redo')"
                                title="Redo"
                                class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-rotate-right"></i>
                            </button>
                        </div>

                        {{-- Contenteditable Area --}}
                        <div class="relative">
                            <div id="description-editor" contenteditable="true" role="textbox" aria-multiline="true"
                                class="min-h-[180px] max-h-[380px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ul_ul]:list-[circle] [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_ol_ol]:list-[lower-alpha] [&_blockquote]:border-l-2 [&_blockquote]:border-primary/40 [&_blockquote]:pl-4 [&_blockquote]:my-2 [&_a]:text-primary [&_a]:underline">
                            </div>
                            <span id="description-placeholder"
                                class="pointer-events-none absolute top-3 left-3.5 text-xs text-slate-400">
                                Describe the tour highlights, experiences, and package overview...
                            </span>
                        </div>
                    </div>

                    <textarea name="description" id="description" class="hidden">{{ old('description', $tour->description ?? '') }}</textarea>
                    @error('description')
                        <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- TAB 2: LOCATION DETAILS --}}
            <div data-tour-panel="location"
                class="tour-tab-panel space-y-5 {{ $initialTab === 'location' ? '' : 'hidden' }}">
                @include('admin.partials.location-fields', [
                    'model' => $tour ?? null,
                    'cityRequired' => true,
                    'includeAddress' => false,
                    'mapUrlPlaceholder' =>
                        'Paste Google Maps embed URL (https://www.google.com/maps/embed?...) or full <iframe> snippet',
                    'mapEmptyText' =>
                        'Select a Location / Destination or paste a Google Maps Embed URL above to preview the map.',
                ])
            </div>

            {{-- TAB 3: PRICING & AVAILABILITY --}}
            <div data-tour-panel="pricing"
                class="tour-tab-panel space-y-5 {{ $initialTab === 'pricing' ? '' : 'hidden' }}">
                @include('admin.partials.availability-tab', [
                    'model' => $tour ?? null,
                    'pricing' => $pricing,
                    'defaultUnavailable' => true,
                ])
            </div>

            {{-- TAB 4: HIGHLIGHTS, INCLUSIONS & EXCLUSIONS --}}
            @php
                $featureEditors = [
                    [
                        'key' => 'highlights',
                        'label' => 'Tour Highlights',
                        'placeholder' => 'Type a highlight and press Enter for the next bullet...',
                        'items' => array_values(array_filter($highlights, fn($v) => trim((string) $v) !== '')),
                    ],
                    [
                        'key' => 'inclusions',
                        'label' => 'Inclusions',
                        'placeholder' => 'Type an inclusion and press Enter for the next bullet...',
                        'items' => array_values(array_filter($inclusions, fn($v) => trim((string) $v) !== '')),
                    ],
                    [
                        'key' => 'exclusions',
                        'label' => 'Exclusions',
                        'placeholder' => 'Type an exclusion and press Enter for the next bullet...',
                        'items' => array_values(array_filter($exclusions, fn($v) => trim((string) $v) !== '')),
                    ],
                ];
            @endphp
            <div data-tour-panel="features"
                class="tour-tab-panel space-y-6 {{ $initialTab === 'features' ? '' : 'hidden' }}">
                @foreach ($featureEditors as $idx => $fe)
                    @if ($idx === 1)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
                    @endif
                    <div class="{{ $idx >= 1 ? 'flex flex-col h-full' : '' }}">
                        <div class="flex items-center justify-between mb-1.5 shrink-0">
                            <label for="{{ $fe['key'] }}-editor"
                                class="block text-xs font-bold text-slate-700">{{ $fe['label'] }}</label>
                        </div>

                        <div
                            class="{{ $idx >= 1 ? 'flex-1 flex flex-col ' : '' }}rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                            {{-- Toolbar --}}
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200 shrink-0">
                                <div class="flex items-center gap-1" role="toolbar"
                                    aria-label="{{ $fe['label'] }} formatting">
                                    <button type="button" onmousedown="event.preventDefault()"
                                        onclick="execFeatureCmd('{{ $fe['key'] }}', 'bold')" title="Bold"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-bold"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()"
                                        onclick="execFeatureCmd('{{ $fe['key'] }}', 'italic')" title="Italic"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-italic"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()"
                                        onclick="execFeatureCmd('{{ $fe['key'] }}', 'underline')"
                                        title="Underline"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-underline"></i>
                                    </button>
                                    <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                                    <button type="button" onmousedown="event.preventDefault()"
                                        onclick="execFeatureCmd('{{ $fe['key'] }}', 'removeFormat')"
                                        title="Clear Formatting"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-eraser"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()"
                                        onclick="execFeatureCmd('{{ $fe['key'] }}', 'undo')" title="Undo"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()"
                                        onclick="execFeatureCmd('{{ $fe['key'] }}', 'redo')" title="Redo"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- Bullet List Contenteditable --}}
                            <div class="relative {{ $idx >= 1 ? 'flex-1 flex flex-col' : '' }}">
                                <div id="{{ $fe['key'] }}-editor" data-feature-key="{{ $fe['key'] }}"
                                    contenteditable="true" role="textbox" aria-multiline="true"
                                    class="feature-list-editor {{ $idx >= 1 ? 'flex-1 ' : '' }}min-h-[130px] max-h-[260px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_li]:leading-relaxed">
                                </div>
                                <span id="{{ $fe['key'] }}-placeholder"
                                    class="pointer-events-none absolute top-3 left-8 text-xs text-slate-400 {{ count($fe['items']) > 0 ? 'hidden' : '' }}">
                                    {{ $fe['placeholder'] }}
                                </span>
                            </div>
                        </div>

                        <div id="{{ $fe['key'] }}-hidden-inputs" class="hidden">
                            @foreach ($fe['items'] as $itemVal)
                                <input type="hidden" name="{{ $fe['key'] }}[]" value="{{ $itemVal }}">
                            @endforeach
                        </div>
                    </div>
                    @if ($idx === 2)
            </div>
            @endif
            @endforeach
    </div>

    {{-- TAB 5: DAY-BY-DAY ITINERARY --}}
    <div data-tour-panel="itinerary"
        class="tour-tab-panel space-y-5 {{ $initialTab === 'itinerary' ? '' : 'hidden' }}">
        {{-- Flights Toggle & Details --}}
        @php
            $hasFlightsChecked = old()
                ? filter_var(old('has_flights'), FILTER_VALIDATE_BOOLEAN)
                : ($isEdit
                    ? (bool) $tour->has_flights
                    : false);
            $flightDetailsList = old('flight_details', $isEdit ? $tour->flight_details ?? [] : []);
            if (!is_array($flightDetailsList)) {
                $flightDetailsList = [];
            }
            $flightDetailsList = array_values($flightDetailsList);
            if (empty($flightDetailsList)) {
                $flightDetailsList = [
                    [
                        'airline' => '',
                        'flight_number' => '',
                        'from' => '',
                        'to' => '',
                        'departure_time' => '',
                        'arrival_time' => '',
                        'baggage' => '',
                    ],
                ];
            }
        @endphp
        <div class="pb-4 border-b border-slate-100 space-y-4">
            <label
                class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 cursor-pointer transition">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-plane-departure text-sm"></i>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-slate-800">Flights</span>
                        <span class="block text-[11px] text-slate-400">Enable to fill flight details for this tour
                            package</span>
                    </div>
                </div>
                <div class="relative inline-flex items-center shrink-0">
                    <input type="hidden" name="has_flights" value="0">
                    <input type="checkbox" name="has_flights" id="has_flights" value="1"
                        onchange="toggleTourFlightDetails()" {{ $hasFlightsChecked ? 'checked' : '' }}
                        class="sr-only peer">
                    <div
                        class="w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary">
                    </div>
                </div>
            </label>

            <div id="tour-flight-details-wrap" class="space-y-3 {{ $hasFlightsChecked ? '' : 'hidden' }}">
                <input type="hidden" name="flight_details_present" id="flight-details-present-input" value="1"
                    {{ $hasFlightsChecked ? '' : 'disabled' }}>
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-plane text-primary text-[11px]"></i> Flight Details
                    </h4>
                    <button type="button" onclick="addTourFlight()"
                        class="px-3 py-1.5 bg-primary text-white hover:bg-blue-700 text-[11px] font-bold rounded-lg inline-flex items-center gap-1 transition shadow-sm cursor-pointer">
                        <i class="fa-solid fa-plus text-[10px]"></i> Add Flight
                    </button>
                </div>

                <div id="tour-flights-container" class="space-y-3">
                    @foreach ($flightDetailsList as $fIdx => $fItem)
                        <div class="tour-flight-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3"
                            id="tour-flight-card-{{ $fIdx }}">
                            <div class="flex items-center justify-between">
                                <span
                                    class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-ticket text-slate-400"></i> Flight <span
                                        class="flight-index">{{ $loop->iteration }}</span>
                                </span>
                                <button type="button"
                                    onclick="removeTourFlight('tour-flight-card-{{ $fIdx }}')"
                                    class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                                    <i class="fa-solid fa-trash-can"></i> Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Airline</label>
                                    <input type="text" name="flight_details[{{ $fIdx }}][airline]"
                                        value="{{ $fItem['airline'] ?? '' }}"
                                        {{ $hasFlightsChecked ? '' : 'disabled' }}
                                        placeholder="e.g. IndiGo / Air India"
                                        class="flight-field flight-airline-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Flight
                                        Number</label>
                                    <input type="text" name="flight_details[{{ $fIdx }}][flight_number]"
                                        value="{{ $fItem['flight_number'] ?? '' }}"
                                        {{ $hasFlightsChecked ? '' : 'disabled' }} placeholder="e.g. 6E-2145"
                                        class="flight-field flight-number-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Cabin /
                                        Baggage</label>
                                    <input type="text" name="flight_details[{{ $fIdx }}][baggage]"
                                        value="{{ $fItem['baggage'] ?? '' }}"
                                        {{ $hasFlightsChecked ? '' : 'disabled' }}
                                        placeholder="e.g. Economy • 15kg Check-in"
                                        class="flight-field flight-baggage-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">From
                                        (Departure)
                                    </label>
                                    <input type="text" name="flight_details[{{ $fIdx }}][from]"
                                        value="{{ $fItem['from'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                        placeholder="e.g. New Delhi (DEL)"
                                        class="flight-field flight-from-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">To
                                        (Arrival)</label>
                                    <input type="text" name="flight_details[{{ $fIdx }}][to]"
                                        value="{{ $fItem['to'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                        placeholder="e.g. Srinagar (SXR)"
                                        class="flight-field flight-to-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label
                                            class="block text-[10px] font-semibold text-slate-500 mb-1">Departure</label>
                                        <input type="text"
                                            name="flight_details[{{ $fIdx }}][departure_time]"
                                            value="{{ $fItem['departure_time'] ?? '' }}"
                                            {{ $hasFlightsChecked ? '' : 'disabled' }} placeholder="08:30 AM"
                                            class="flight-field flight-dep-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-[10px] font-semibold text-slate-500 mb-1">Arrival</label>
                                        <input type="text"
                                            name="flight_details[{{ $fIdx }}][arrival_time]"
                                            value="{{ $fItem['arrival_time'] ?? '' }}"
                                            {{ $hasFlightsChecked ? '' : 'disabled' }} placeholder="10:05 AM"
                                            class="flight-field flight-arr-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="itinerary-container" class="space-y-4">
            @foreach ($itineraries as $idx => $item)
                <div class="itinerary-day-card bg-slate-50 border border-slate-200 rounded-xl p-4 relative transition-colors"
                    id="itinerary-day-{{ $idx }}">
                    <div class="flex items-center justify-between gap-3">
                        <button type="button" onclick="toggleItineraryDay(this.closest('.itinerary-day-card'))"
                            class="flex items-center gap-2 text-left min-w-0 flex-1 cursor-pointer group">
                            <span
                                class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 shrink-0">
                                <i class="fa-solid fa-calendar-day text-slate-400"></i> Day <span
                                    class="day-index">{{ $loop->iteration }}</span>
                            </span>
                            <span
                                class="itinerary-title-preview hidden text-xs font-semibold text-slate-500 truncate">{{ !empty($item['title']) ? '— ' . $item['title'] : '' }}</span>
                        </button>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="toggleItineraryDay(this.closest('.itinerary-day-card'))"
                                class="itinerary-toggle-btn w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer"
                                aria-expanded="true" title="Collapse / Expand">
                                <i
                                    class="fa-solid fa-chevron-up itinerary-toggle-icon text-[11px] transition-transform duration-300 ease-out"></i>
                            </button>
                            <button type="button" onclick="removeItineraryDay('itinerary-day-{{ $idx }}')"
                                class="w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                                title="Remove Day" aria-label="Remove Day">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <div class="itinerary-day-collapse grid" data-expanded="true"
                        style="grid-template-rows: 1fr; margin-top: 0.75rem; opacity: 1; transition: grid-template-rows 280ms cubic-bezier(0.4, 0, 0.2, 1), margin-top 280ms cubic-bezier(0.4, 0, 0.2, 1), opacity 220ms ease;">
                        <div class="overflow-hidden min-h-0">
                            <div class="itinerary-day-body grid grid-cols-1 gap-3 pt-0.5">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Title <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" name="itinerary[{{ $idx }}][title]"
                                        value="{{ $item['title'] ?? '' }}" required
                                        oninput="updateItineraryTitlePreview(this)"
                                        placeholder="e.g. Day {{ $loop->iteration }}: Arrival &amp; Hotel Transfer"
                                        class="itinerary-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Activities
                                        &amp; Description <span class="text-rose-500">*</span></label>
                                    <div class="itinerary-editor-shell border border-slate-200 rounded-xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200">
                                            <select data-itin-block
                                                class="text-[11px] font-semibold text-slate-600 bg-white border border-slate-200 rounded-md px-2 py-1 outline-none cursor-pointer">
                                                <option value="P">Normal</option>
                                                <option value="H3">Subheading</option>
                                                <option value="H4">Section Title</option>
                                            </select>
                                            <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                            <button type="button" data-itin-cmd="bold" title="Bold" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-bold text-[11px]"></i></button>
                                            <button type="button" data-itin-cmd="italic" title="Italic" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-italic text-[11px]"></i></button>
                                            <button type="button" data-itin-cmd="underline" title="Underline" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-underline text-[11px]"></i></button>
                                            <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                            <button type="button" data-itin-cmd="insertUnorderedList" title="Bullet List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ul text-[11px]"></i></button>
                                            <button type="button" data-itin-cmd="insertOrderedList" title="Numbered List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ol text-[11px]"></i></button>
                                            <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                            <button type="button" data-itin-link title="Insert Link" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-link text-[11px]"></i></button>
                                            <button type="button" data-itin-cmd="removeFormat" title="Clear Formatting" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-eraser text-[11px]"></i></button>
                                            <button type="button" data-itin-cmd="undo" title="Undo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-left text-[11px]"></i></button>
                                            <button type="button" data-itin-cmd="redo" title="Redo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-right text-[11px]"></i></button>
                                        </div>
                                        <div class="relative">
                                            <div class="itinerary-content-editor min-h-[115px] max-h-[260px] overflow-y-auto px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h3]:text-sm [&_h3]:font-bold [&_h4]:text-xs [&_h4]:font-bold"
                                                contenteditable="true"></div>
                                            <div class="itinerary-content-placeholder pointer-events-none absolute top-2.5 left-3.5 text-xs text-slate-400">
                                                Describe the itinerary details for this day...
                                            </div>
                                        </div>
                                    </div>
                                    <textarea name="itinerary[{{ $idx }}][content]" rows="3"
                                        class="itinerary-content-input hidden">{{ $item['content'] ?? '' }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex justify-end">
            <button type="button" onclick="addItineraryDay()"
                class="px-3.5 py-2 bg-primary text-white hover:bg-blue-700 text-[11px] font-bold rounded-lg flex items-center gap-1.5 transition shadow-sm cursor-pointer">
                <i class="fa-solid fa-plus"></i> Add Day Detail
            </button>
        </div>

        <!-- Fixed Input: Important Note -->
        <div id="important-note-editor-wrap" class="bg-amber-50/70 border border-amber-200 rounded-xl p-4 space-y-2">
            <label onclick="document.getElementById('important-note-editor')?.focus()"
                class="flex items-center gap-1.5 text-xs font-bold text-amber-900 cursor-pointer">
                <i class="fa-solid fa-circle-exclamation text-amber-600"></i> Important Note
            </label>
            <div
                class="itinerary-editor-shell border border-amber-200 rounded-xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-amber-400/30 focus-within:border-amber-400 transition">
                <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-amber-50/80 border-b border-amber-200">
                    <select data-itin-block
                        class="text-[11px] font-semibold text-amber-900 bg-white border border-amber-200 rounded-md px-2 py-1 outline-none cursor-pointer">
                        <option value="P">Normal</option>
                        <option value="H3">Subheading</option>
                        <option value="H4">Section Title</option>
                    </select>
                    <div class="w-px h-4 bg-amber-200 mx-1"></div>
                    <button type="button" data-itin-cmd="bold" title="Bold"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-bold text-[11px]"></i></button>
                    <button type="button" data-itin-cmd="italic" title="Italic"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-italic text-[11px]"></i></button>
                    <button type="button" data-itin-cmd="underline" title="Underline"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-underline text-[11px]"></i></button>
                    <div class="w-px h-4 bg-amber-200 mx-1"></div>
                    <button type="button" data-itin-cmd="insertUnorderedList" title="Bullet List"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-list-ul text-[11px]"></i></button>
                    <button type="button" data-itin-cmd="insertOrderedList" title="Numbered List"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-list-ol text-[11px]"></i></button>
                    <div class="w-px h-4 bg-amber-200 mx-1"></div>
                    <button type="button" data-itin-link title="Insert Link"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-link text-[11px]"></i></button>
                    <button type="button" data-itin-cmd="removeFormat" title="Clear Formatting"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-eraser text-[11px]"></i></button>
                    <button type="button" data-itin-cmd="undo" title="Undo"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-rotate-left text-[11px]"></i></button>
                    <button type="button" data-itin-cmd="redo" title="Redo"
                        class="w-7 h-7 rounded-md flex items-center justify-center text-amber-900/80 hover:bg-amber-100 transition cursor-pointer"><i
                            class="fa-solid fa-rotate-right text-[11px]"></i></button>
                </div>
                <div class="relative">
                    <div id="important-note-editor"
                        class="itinerary-content-editor min-h-[110px] max-h-[260px] overflow-y-auto px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h3]:text-sm [&_h3]:font-bold [&_h4]:text-xs [&_h4]:font-bold [&_a]:text-primary [&_a]:underline"
                        contenteditable="true"></div>
                    <div
                        class="itinerary-content-placeholder pointer-events-none absolute top-2.5 left-3.5 text-xs text-slate-400">
                        e.g. Carry valid government photo ID, warm clothing recommended, timings subject to weather...
                    </div>
                </div>
            </div>
            <textarea name="important_note" id="important_note" rows="3"
                class="itinerary-content-input hidden">{{ old('important_note', $tour->important_note ?? '') }}</textarea>
            @error('important_note')
                <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- TAB 6: PACKAGES --}}
    <div data-tour-panel="packages"
        class="tour-tab-panel space-y-5 {{ $initialTab === 'packages' ? '' : 'hidden' }}">
        @include('admin.partials.tour-packages-tab', [
            'model' => $tour ?? null,
        ])
    </div>

    {{-- TAB 7: EXTRAS --}}
    <div data-tour-panel="extras" class="tour-tab-panel space-y-5 {{ $initialTab === 'extras' ? '' : 'hidden' }}">
        @include('admin.partials.tour-extras-tab', [
            'model' => $tour ?? null,
        ])
    </div>

    {{-- TAB 7: PHOTO GALLERY --}}
    <div data-tour-panel="gallery" class="tour-tab-panel space-y-5 {{ $initialTab === 'gallery' ? '' : 'hidden' }}">
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Upload New Local Files -->
                <div
                    class="border-2 border-dashed border-slate-200 hover:border-primary/50 transition rounded-xl p-6 bg-slate-50/50 text-center relative cursor-pointer flex flex-col items-center justify-center">
                    <input type="file" name="image_files[]" id="image-files-input" multiple accept="image/*"
                        class="absolute inset-0 opacity-0 cursor-pointer" onchange="handleFileSelect(this)">
                    <div class="space-y-1 pointer-events-none">
                        <i class="fa-solid fa-cloud-arrow-up text-3xl text-slate-400"></i>
                        <p class="text-xs font-bold text-slate-700">Upload New Files</p>
                        <p class="text-[10px] text-slate-400">Drag &amp; drop or click to choose JPEG, PNG, WEBP files.
                        </p>
                    </div>
                </div>

                <!-- Choose Already Uploaded Files on Server -->
                <button type="button" onclick="openServerMediaModal()"
                    class="border-2 border-dashed border-slate-200 hover:border-primary/50 hover:bg-blue-50/30 transition rounded-xl p-6 bg-slate-50/50 text-center flex flex-col items-center justify-center gap-1 cursor-pointer group">
                    <i
                        class="fa-solid fa-folder-open text-3xl text-primary/70 group-hover:text-primary transition"></i>
                    <span class="text-xs font-bold text-slate-700 mt-0.5">Choose Already Uploaded Files</span>
                    <span class="text-[10px] text-slate-400">Browse and select images already saved on the
                        server.</span>
                </button>
            </div>

            <input type="hidden" name="primary_image" id="primary-image-input" value="{{ $primaryImageValue }}">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Gallery &amp; Primary Cover Preview</label>
                <p class="text-[10px] text-slate-400 mb-3"><i class="fa-solid fa-circle-info text-amber-500"></i>
                    Click the gold star (<i class="fa-solid fa-star text-amber-400"></i>) to set the cover image, or
                    the trash icon to remove an image.</p>

                <div id="gallery-preview-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach ($existingImages as $idx => $img)
                        @php
                            $resolvedImg =
                                str_starts_with($img, 'http') || str_starts_with($img, '/') ? $img : asset($img);
                            $isPrimary = $primaryImageValue === $img;
                        @endphp
                        <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm gallery-preview-card saved-gallery-card"
                            id="preview-url-{{ $idx }}" data-primary-key="{{ $img }}"
                            data-image-src="{{ $resolvedImg }}">
                            <input type="hidden" name="images[]" value="{{ $img }}">
                            <img src="{{ $resolvedImg }}" class="w-full h-full object-cover"
                                onerror="this.src='https://placehold.co/600x400?text=Image+Not+Found'">
                            <span
                                class="cover-pill {{ $isPrimary ? '' : 'hidden' }} absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                            <div
                                class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                                <button type="button"
                                    onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)"
                                    class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer"
                                    title="Set as Cover Image">
                                    <i
                                        class="fa-solid fa-star {{ $isPrimary ? 'text-amber-400' : 'text-slate-400 hover:text-amber-400' }}"></i>
                                </button>
                                <button type="button" onclick="removeSavedGalleryImage(this)"
                                    class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer"
                                    title="Remove Image">
                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach

                    <div class="col-span-full py-8 text-center text-slate-400 border border-dashed border-slate-200 rounded-lg bg-slate-50/20"
                        id="empty-gallery-msg" style="{{ count($existingImages) > 0 ? 'display: none;' : '' }}">
                        <i class="fa-regular fa-image text-3xl mb-1.5 text-slate-300 block"></i>
                        No photos added yet. Upload files or choose from server.
                    </div>
                </div>
            </div>

            {{-- Tour Brochure PDF Upload --}}
            @php
                $savedBrochurePath = $isEdit ? $tour->brochure_pdf ?? null : null;
                $savedBrochureName = $savedBrochurePath ? basename($savedBrochurePath) : '';
                $savedBrochureUrl = $savedBrochurePath ? asset('storage/' . ltrim($savedBrochurePath, '/')) : '';
            @endphp
            <div class="pt-5 border-t border-slate-100 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <label for="brochure-pdf-input" class="block text-xs font-bold text-slate-700">Tour Brochure
                            (PDF)</label>
                        <p class="text-[10px] text-slate-400">Upload a downloadable PDF brochure. Visitors can download
                            it on the frontend after submitting the lead form and verifying email &amp; phone OTP.</p>
                    </div>
                </div>

                <input type="hidden" name="remove_brochure_pdf" id="remove-brochure-pdf-input" value="0">

                <div
                    class="border-2 border-dashed border-slate-200 hover:border-primary/50 transition rounded-xl p-5 bg-slate-50/50 text-center relative cursor-pointer">
                    <input type="file" name="brochure_pdf_file" id="brochure-pdf-input"
                        accept="application/pdf,.pdf" class="absolute inset-0 opacity-0 cursor-pointer"
                        onchange="handleBrochurePdfSelect(this)">
                    <div class="space-y-1 pointer-events-none">
                        <i class="fa-regular fa-file-pdf text-2xl text-rose-500"></i>
                        <p class="text-xs font-bold text-slate-700">Upload Brochure PDF</p>
                        <p class="text-[10px] text-slate-400">PDF up to 20 MB</p>
                    </div>
                </div>
                @error('brochure_pdf_file')
                    <p class="text-rose-500 text-[10px]">{{ $message }}</p>
                @enderror

                <div id="brochure-pdf-status-card"
                    class="{{ $savedBrochureName ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-white">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-file-pdf text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p id="brochure-pdf-filename" class="text-xs font-bold text-slate-800 truncate">
                                {{ $savedBrochureName }}</p>
                            <p id="brochure-pdf-subtext" class="text-[10px] text-slate-400">Uploaded brochure PDF</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a id="brochure-pdf-view-link" href="{{ $savedBrochureUrl ?: '#' }}" target="_blank"
                            class="{{ $savedBrochureUrl ? '' : 'hidden' }} px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold transition inline-flex items-center gap-1">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Open
                        </a>
                        <button type="button" onclick="removeSavedBrochurePdf()"
                            class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold transition inline-flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-trash-can text-[10px]"></i> Remove
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 8: FAQs --}}
    <div data-tour-panel="faq" class="tour-tab-panel space-y-5 {{ $initialTab === 'faq' ? '' : 'hidden' }}">
        @include('admin.partials.faq-tab', [
            'model' => $tour ?? null,
            'toastCallback' => 'showTourToast',
        ])
    </div>

    {{-- TAB 9: SEO META TAGS --}}
    <div data-tour-panel="seo" class="tour-tab-panel space-y-5 {{ $initialTab === 'seo' ? '' : 'hidden' }}">
        @include('admin.partials.seo-tab', [
            'model' => $tour ?? null,
            'titleFieldId' => 'title',
            'defaultTitle' => ($tour->title ?? 'Tour Package') . ' - Travel Shravel',
            'slugBaseUrl' => url('/tour'),
            'defaultCanonicalUrl' => !empty($tour?->slug) ? url('/tour/' . $tour->slug) : url('/tour'),
        ])
    </div>

    <!-- Form Action -->
    <div class="border-t border-slate-100 pt-5 mt-6 flex items-center justify-between gap-3">
        <a href="{{ route('admin.tours.index') }}"
            class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition text-center">
            Cancel
        </a>

        <button type="submit" id="tour-save-btn"
            class="{{ $initialTab === 'faq' ? 'hidden ' : '' }}py-2.5 px-7 bg-primary hover:bg-blue-700 active:scale-95 text-white rounded-lg text-xs font-semibold shadow-md transition inline-flex items-center justify-center gap-2 cursor-pointer">
            <i id="tour-save-icon" class="fa-solid fa-check text-[11px]"></i>
            <span id="tour-save-label">Save</span>
        </button>
    </div>
    </form>
</div>
</div>

<!-- Server Media Picker Modal -->
<div id="server-media-modal"
    class="hidden fixed inset-0 z-[1000] bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div
        class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-folder-open text-primary"></i> Choose Uploaded Files from Server
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Select one or more previously uploaded images to include
                    in this tour's gallery.</p>
            </div>
            <button type="button" onclick="closeServerMediaModal()"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div
            class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <i
                    class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="server-media-search" oninput="renderServerMediaGrid()"
                    placeholder="Filter by filename or folder (e.g. tours, hotels)..."
                    class="w-full pl-8 pr-3 py-1.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white">
            </div>
            <button type="button" onclick="loadServerMedia(true)"
                class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer">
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
            <span id="server-media-selected-count" class="text-xs font-semibold text-slate-500">0 files
                selected</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeServerMediaModal()"
                    class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">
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
        const tourTabsOrder = ['general', 'location', 'pricing', 'features', 'itinerary', 'packages', 'extras', 'gallery',
            'faq', 'seo'
        ];
        let currentTourTab = @json($initialTab);

        let itineraryDayCounter = {{ count($itineraries) }};
        let tourFlightCounter = {{ count($flightDetailsList) }};
        let galleryCardCounter = {{ count($existingImages) }};
        let selectedLocalFiles = [];
        let serverMediaFiles = [];
        let serverMediaLoaded = false;
        const serverMediaSelectedUrls = new Set();

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function(ch) {
                return ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                })[ch];
            });
        }

        function goToTourTab(tabKey) {
            if (!tourTabsOrder.includes(tabKey)) return;
            currentTourTab = tabKey;

            const activeTabInput = document.getElementById('tour-active-tab-input');
            if (activeTabInput) activeTabInput.value = tabKey;

            const activeTabClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t',
                'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'
            ];
            const inactiveTabClasses = ['text-slate-500', 'font-semibold', 'border-transparent', 'hover:text-slate-800',
                'hover:bg-slate-100/70'
            ];

            document.querySelectorAll('.tour-tab-btn').forEach(function(btn) {
                const isActive = btn.getAttribute('data-tour-tab') === tabKey;
                btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                activeTabClasses.forEach(c => btn.classList.toggle(c, isActive));
                inactiveTabClasses.forEach(c => btn.classList.toggle(c, !isActive));
            });

            document.querySelectorAll('.tour-tab-panel').forEach(function(panel) {
                panel.classList.toggle('hidden', panel.getAttribute('data-tour-panel') !== tabKey);
            });

            if (tabKey === 'location') {
                updateMapPreviews();
            }
            document.getElementById('tour-save-btn')?.classList.toggle('hidden', tabKey === 'faq');
            window.syncAdminTabQueryParam?.(tabKey);
        }

        const resolvedShortMapCache = {};
        const pendingShortMapLookups = new Set();

        function extractIframeSrc(rawValue) {
            const val = (rawValue || '').trim();
            if (!val) return '';
            const iframeMatch = val.match(/<iframe[^>]+src=["']([^"']+)["']/i);
            if (iframeMatch && iframeMatch[1]) {
                return iframeMatch[1].trim();
            }
            return val;
        }

        function isEmbeddableGoogleUrl(url) {
            return /^https?:\/\/(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)\/maps\/embed/i.test(url) ||
                /^https?:\/\/(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)\/maps\?.*output=embed/i.test(url);
        }

        function convertGoogleUrlClientSide(url) {
            if (isEmbeddableGoogleUrl(url)) return url;

            const pinMatch = url.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);
            if (pinMatch) {
                return `https://maps.google.com/maps?q=${pinMatch[1]},${pinMatch[2]}&z=14&output=embed`;
            }

            const atMatch = url.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
            if (atMatch) {
                return `https://maps.google.com/maps?q=${atMatch[1]},${atMatch[2]}&z=13&output=embed`;
            }

            try {
                const parsed = new URL(url);
                const q = parsed.searchParams.get('q') || parsed.searchParams.get('query');
                if (q) {
                    return `https://maps.google.com/maps?q=${encodeURIComponent(q)}&z=13&output=embed`;
                }
                const placeMatch = parsed.pathname.match(/\/maps\/place\/([^/]+)/i);
                if (placeMatch && placeMatch[1]) {
                    const place = decodeURIComponent(placeMatch[1].replace(/\+/g, ' '));
                    return `https://maps.google.com/maps?q=${encodeURIComponent(place)}&z=13&output=embed`;
                }
            } catch (e) {
                // Ignore malformed URL while typing
            }

            return null;
        }

        async function resolveShortMapUrl(shortUrl) {
            if (pendingShortMapLookups.has(shortUrl)) return;
            pendingShortMapLookups.add(shortUrl);

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(@json(route('admin.tours.resolve-map')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        url: shortUrl
                    }),
                });
                const data = await res.json().catch(() => ({}));
                resolvedShortMapCache[shortUrl] = data.embed_url || false;

                if (data.embed_url) {
                    const mapInput = document.getElementById('map_url');
                    if (mapInput && extractIframeSrc(mapInput.value) === shortUrl) {
                        mapInput.value = data.embed_url;
                    }
                }
            } catch (e) {
                resolvedShortMapCache[shortUrl] = false;
            } finally {
                pendingShortMapLookups.delete(shortUrl);
                updateMapPreviews();
            }
        }

        function buildLocationFallbackMapUrl() {
            const title = document.getElementById('title')?.value.trim() || '';
            const loc = typeof window.getSelectedLocations === 'function' ? window.getSelectedLocations().join(', ') : '';
            const city = document.getElementById('city')?.value.trim() || '';
            const country = document.getElementById('country')?.value.trim() || '';

            const queryParts = [loc, city, country].filter(Boolean);
            const query = queryParts.length ? queryParts.join(', ') : title;
            if (!query) return '';

            return `https://maps.google.com/maps?q=${encodeURIComponent(query)}&t=m&z=12&output=embed&iwloc=near`;
        }

        function resolveMapEmbedInfo() {
            const mapInput = document.getElementById('map_url');
            const rawMap = mapInput ? mapInput.value : '';
            const extracted = extractIframeSrc(rawMap);

            if (mapInput && extracted && extracted !== rawMap.trim()) {
                mapInput.value = extracted;
            }

            if (/^https?:\/\//i.test(extracted)) {
                const converted = convertGoogleUrlClientSide(extracted);
                if (converted) {
                    if (mapInput && converted !== extracted && !isEmbeddableGoogleUrl(extracted)) {
                        mapInput.value = converted;
                    }
                    return {
                        src: converted,
                        mode: 'custom'
                    };
                }

                try {
                    const host = new URL(extracted).hostname.toLowerCase();
                    if (host === 'maps.app.goo.gl' || host === 'goo.gl') {
                        if (Object.prototype.hasOwnProperty.call(resolvedShortMapCache, extracted)) {
                            if (resolvedShortMapCache[extracted]) {
                                return {
                                    src: resolvedShortMapCache[extracted],
                                    mode: 'custom'
                                };
                            }
                            const fallback = buildLocationFallbackMapUrl();
                            return {
                                src: fallback,
                                mode: fallback ? 'fallback_warning' : 'unembeddable'
                            };
                        }
                        resolveShortMapUrl(extracted);
                        const fallback = buildLocationFallbackMapUrl();
                        return {
                            src: fallback,
                            mode: 'resolving'
                        };
                    }
                } catch (e) {
                    // Ignore invalid URL while typing
                }

                const fallback = buildLocationFallbackMapUrl();
                return {
                    src: fallback,
                    mode: fallback ? 'fallback_warning' : 'unembeddable'
                };
            }

            const fallback = buildLocationFallbackMapUrl();
            return fallback ? {
                src: fallback,
                mode: 'auto'
            } : {
                src: '',
                mode: 'empty'
            };
        }

        function applyMapIframe(iframeId, emptyId) {
            const iframe = document.getElementById(iframeId);
            const empty = document.getElementById(emptyId);
            if (!iframe || !empty) return;

            const info = resolveMapEmbedInfo();
            if (info.src) {
                if (iframe.getAttribute('src') !== info.src) {
                    iframe.src = info.src;
                }
                iframe.classList.remove('hidden');
                empty.classList.add('hidden');
            } else {
                iframe.src = 'about:blank';
                iframe.classList.add('hidden');
                empty.classList.remove('hidden');
            }
        }

        function updateMapPreviews() {
            applyMapIframe('location-map-iframe', 'location-map-empty');
        }

        let tourToastTimer = null;

        function showTourToast(message, type = 'success', title = null) {
            const toast = document.getElementById('tour-toast');
            const iconWrap = document.getElementById('tour-toast-icon');
            const titleEl = document.getElementById('tour-toast-title');
            const msgEl = document.getElementById('tour-toast-message');
            if (!toast || !iconWrap || !titleEl || !msgEl) return;

            const isError = type === 'error';
            iconWrap.className = isError ?
                'w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0' :
                'w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0';
            iconWrap.innerHTML = isError ?
                '<i class="fa-solid fa-circle-exclamation text-base"></i>' :
                '<i class="fa-solid fa-circle-check text-base"></i>';

            titleEl.textContent = title || (isError ? 'Validation Error' : 'Saved Successfully');
            msgEl.textContent = message;

            toast.classList.remove('hidden');
            requestAnimationFrame(function() {
                toast.classList.remove('translate-y-2', 'opacity-0');
                toast.classList.add('translate-y-0', 'opacity-100');
            });

            clearTimeout(tourToastTimer);
            tourToastTimer = setTimeout(hideTourToast, 3500);
        }

        function hideTourToast() {
            const toast = document.getElementById('tour-toast');
            if (!toast) return;
            toast.classList.add('translate-y-2', 'opacity-0');
            toast.classList.remove('translate-y-0', 'opacity-100');
            setTimeout(function() {
                toast.classList.add('hidden');
            }, 250);
        }

        function validateTabPanel(tabKey) {
            const panel = document.querySelector(`.tour-tab-panel[data-tour-panel="${tabKey}"]`);
            if (!panel) return true;

            if (tabKey === 'itinerary') {
                syncAllItineraryEditors();
                const cards = Array.from(panel.querySelectorAll('.itinerary-day-card'));
                for (const card of cards) {
                    const titleInput = card.querySelector('.itinerary-title-input');
                    const contentInput = card.querySelector('.itinerary-content-input');
                    const contentEditor = card.querySelector('.itinerary-content-editor');
                    const hasTitle = (titleInput?.value || '').trim() !== '';
                    const hasContent = (contentInput?.value || '').trim() !== '';
                    if (hasTitle && !hasContent) {
                        goToTourTab('itinerary');
                        setItineraryDayExpanded(card, true);
                        (contentEditor || contentInput)?.focus();
                        showTourToast('Please enter Day Activities & Description for this day.', 'error', 'Itinerary Incomplete');
                        return false;
                    }
                    if (!hasTitle && hasContent) {
                        goToTourTab('itinerary');
                        setItineraryDayExpanded(card, true);
                        titleInput.focus();
                        titleInput.reportValidity();
                        return false;
                    }
                }
                return true;
            }

            const requiredInputs = panel.querySelectorAll('input[required], textarea[required], select[required]');
            for (const el of requiredInputs) {
                if (!el.checkValidity()) {
                    goToTourTab(tabKey);
                    el.focus();
                    el.reportValidity();
                    return false;
                }
            }
            if (tabKey === 'location' && typeof window.validateLocationSelection === 'function' && !window
                .validateLocationSelection()) {
                goToTourTab('location');
                document.getElementById('location-multi-trigger')?.focus();
                showTourToast('Please select at least one location.', 'error', 'Location Required');
                return false;
            }
            return true;
        }

        function resolveErrorTab(fieldName) {
            if (['location', 'city', 'state', 'country', 'map_url'].includes(fieldName) || fieldName.startsWith(
                    'location.')) return 'location';
            if (fieldName === 'price' || fieldName.startsWith('pricing_settings') || fieldName === 'availability_json' ||
                fieldName.startsWith('availability')) return 'pricing';
            if (fieldName.startsWith('highlights') || fieldName.startsWith('inclusions') || fieldName.startsWith(
                    'exclusions')) return 'features';
            if (fieldName === 'has_flights' || fieldName.startsWith('flight_details') || fieldName.startsWith(
                    'itinerary') || fieldName === 'important_note') return 'itinerary';
            if (fieldName === 'packages' || fieldName.startsWith('packages.')) return 'packages';
            if (fieldName === 'extras' || fieldName.startsWith('extras.')) return 'extras';
            if (fieldName.startsWith('images') || fieldName.startsWith('image_files') || fieldName === 'primary_image' ||
                fieldName === 'brochure_pdf_file') return 'gallery';
            if (fieldName === 'faqs' || fieldName.startsWith('faqs.')) return 'faq';
            if (fieldName === 'slug' || fieldName.startsWith('seo')) return 'seo';
            return 'general';
        }

        function syncSavedGallery(images, primaryImage) {
            const filesInput = document.getElementById('image-files-input');
            const hadLocalFiles = selectedLocalFiles.length > 0 || (filesInput && filesInput.files && filesInput.files
                .length > 0);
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

        function handleBrochurePdfSelect(input) {
            const file = input?.files?.[0];
            if (!file) return;
            const removeInput = document.getElementById('remove-brochure-pdf-input');
            const card = document.getElementById('brochure-pdf-status-card');
            const nameEl = document.getElementById('brochure-pdf-filename');
            const subEl = document.getElementById('brochure-pdf-subtext');
            const linkEl = document.getElementById('brochure-pdf-view-link');
            if (removeInput) removeInput.value = '0';
            if (nameEl) nameEl.textContent = file.name;
            if (subEl) subEl.textContent = `Ready to upload (${Math.max(1, Math.round(file.size / 1024))} KB)`;
            if (linkEl) linkEl.classList.add('hidden');
            if (card) card.classList.remove('hidden');
        }

        async function removeSavedBrochurePdf() {
            const input = document.getElementById('brochure-pdf-input');
            const removeInput = document.getElementById('remove-brochure-pdf-input');
            const card = document.getElementById('brochure-pdf-status-card');
            const nameEl = document.getElementById('brochure-pdf-filename');
            const linkEl = document.getElementById('brochure-pdf-view-link');
            const confirmed = typeof window.confirmAdminRemove === 'function' ?
                await window.confirmAdminRemove({
                    title: 'Remove Brochure PDF',
                    message: 'Are you sure you want to remove this brochure PDF?',
                    item: nameEl?.textContent?.trim() || '',
                }) :
                window.confirm('Are you sure you want to remove this brochure PDF?');
            if (!confirmed) return;

            if (input) input.value = '';
            if (removeInput) removeInput.value = '1';
            if (nameEl) nameEl.textContent = '';
            if (linkEl) {
                linkEl.href = '#';
                linkEl.classList.add('hidden');
            }
            if (card) card.classList.add('hidden');
        }

        function syncSavedBrochurePdf(pdfName, pdfUrl) {
            const input = document.getElementById('brochure-pdf-input');
            const removeInput = document.getElementById('remove-brochure-pdf-input');
            const card = document.getElementById('brochure-pdf-status-card');
            const nameEl = document.getElementById('brochure-pdf-filename');
            const subEl = document.getElementById('brochure-pdf-subtext');
            const linkEl = document.getElementById('brochure-pdf-view-link');
            if (input) input.value = '';
            if (removeInput) removeInput.value = '0';
            if (pdfName) {
                if (nameEl) nameEl.textContent = pdfName;
                if (subEl) subEl.textContent = 'Uploaded brochure PDF';
                if (linkEl && pdfUrl) {
                    linkEl.href = pdfUrl;
                    linkEl.classList.remove('hidden');
                }
                if (card) card.classList.remove('hidden');
            } else {
                if (nameEl) nameEl.textContent = '';
                if (linkEl) {
                    linkEl.href = '#';
                    linkEl.classList.add('hidden');
                }
                if (card) card.classList.add('hidden');
            }
        }

        function removeElement(id) {
            const el = document.getElementById(id);
            if (el) el.remove();
        }

        function updateItineraryTitlePreview(input) {
            const card = input?.closest('.itinerary-day-card');
            if (!card) return;
            const previewEl = card.querySelector('.itinerary-title-preview');
            if (!previewEl) return;
            const val = String(input.value || '').trim();
            previewEl.textContent = val ? `— ${val}` : '— Untitled Day';
        }

        function setItineraryDayExpanded(card, expanded) {
            if (!card) return;
            const collapseWrap = card.querySelector('.itinerary-day-collapse');
            const toggleBtn = card.querySelector('.itinerary-toggle-btn');
            const icon = card.querySelector('.itinerary-toggle-icon');
            const preview = card.querySelector('.itinerary-title-preview');
            const titleInput = card.querySelector('.itinerary-title-input');

            if (collapseWrap) {
                collapseWrap.dataset.expanded = expanded ? 'true' : 'false';
                collapseWrap.style.gridTemplateRows = expanded ? '1fr' : '0fr';
                collapseWrap.style.marginTop = expanded ? '0.75rem' : '0px';
                collapseWrap.style.opacity = expanded ? '1' : '0';
                collapseWrap.setAttribute('aria-hidden', expanded ? 'false' : 'true');
                collapseWrap.inert = !expanded;
            }
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            if (icon) icon.classList.toggle('rotate-180', !expanded);
            if (preview) {
                const val = String(titleInput?.value || '').trim();
                preview.textContent = val ? `— ${val}` : '— Untitled Day';
                preview.classList.toggle('hidden', expanded);
            }
        }

        function toggleItineraryDay(card) {
            if (!card) return;
            const collapseWrap = card.querySelector('.itinerary-day-collapse');
            const isExpanded = collapseWrap ? collapseWrap.dataset.expanded !== 'false' : true;
            setItineraryDayExpanded(card, !isExpanded);
        }

        function collapseAllItineraryDays() {
            document.querySelectorAll('#itinerary-container .itinerary-day-card').forEach(function(card) {
                setItineraryDayExpanded(card, false);
            });
        }

        function syncItineraryCardEditor(card) {
            if (!card) return;
            const editor = card.querySelector('.itinerary-content-editor');
            const textarea = card.querySelector('.itinerary-content-input');
            const placeholder = card.querySelector('.itinerary-content-placeholder');
            if (!editor || !textarea) return;

            const plainText = (editor.innerText || '').replace(/\u00A0/g, ' ').trim();
            const isEmpty = plainText.length === 0 && !editor.querySelector('ul, ol');
            textarea.value = isEmpty ? '' : sanitizeEditorHtml(editor.innerHTML).trim();
            if (placeholder) {
                placeholder.classList.toggle('hidden', !isEmpty);
            }
        }

        function syncAllItineraryEditors() {
            document.querySelectorAll('#itinerary-container .itinerary-day-card').forEach(function(card) {
                syncItineraryCardEditor(card);
            });
            syncImportantNoteEditor();
        }

        function syncImportantNoteEditor() {
            syncItineraryCardEditor(document.getElementById('important-note-editor-wrap'));
        }

        function initImportantNoteEditor() {
            initItineraryCardEditor(document.getElementById('important-note-editor-wrap'));
        }

        function initItineraryCardEditor(card) {
            if (!card || card.dataset.itinEditorReady === '1') return;
            const editorEl = card.querySelector('.itinerary-content-editor');
            const textarea = card.querySelector('.itinerary-content-input');
            if (!editorEl || !textarea) return;
            card.dataset.itinEditorReady = '1';

            const rawInitial = String(textarea.value || '').trim();
            if (rawInitial) {
                const looksLikeHtml = /<[a-z][\s\S]*>/i.test(rawInitial);
                const normalizedInitial = looksLikeHtml
                    ? rawInitial
                    : escapeHtml(rawInitial).replace(/\r\n|\r|\n/g, '<br>');
                editorEl.innerHTML = sanitizeEditorHtml(normalizedInitial);
            } else {
                editorEl.innerHTML = '';
            }

            editorEl.addEventListener('input', function() {
                syncItineraryCardEditor(card);
            });
            editorEl.addEventListener('blur', function() {
                syncItineraryCardEditor(card);
            });
            editorEl.addEventListener('paste', function(e) {
                const html = e.clipboardData?.getData('text/html');
                if (html) {
                    e.preventDefault();
                    document.execCommand('insertHTML', false, sanitizeEditorHtml(html));
                    syncItineraryCardEditor(card);
                }
            });

            card.querySelectorAll('[data-itin-cmd]').forEach(function(btn) {
                btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
                btn.addEventListener('click', function() {
                    editorEl.focus();
                    document.execCommand(btn.getAttribute('data-itin-cmd'), false, null);
                    syncItineraryCardEditor(card);
                });
            });

            card.querySelector('[data-itin-block]')?.addEventListener('change', function() {
                editorEl.focus();
                document.execCommand('formatBlock', false, `<${this.value}>`);
                syncItineraryCardEditor(card);
            });

            card.querySelector('[data-itin-link]')?.addEventListener('mousedown', function(e) { e.preventDefault(); });
            card.querySelector('[data-itin-link]')?.addEventListener('click', function() {
                const url = prompt('Enter URL (https://... or /path):');
                if (url && (/^https?:\/\//i.test(url.trim()) || url.trim().startsWith('/'))) {
                    editorEl.focus();
                    document.execCommand('createLink', false, url.trim());
                    syncItineraryCardEditor(card);
                }
            });

            syncItineraryCardEditor(card);
        }

        function initAllItineraryEditors() {
            document.querySelectorAll('#itinerary-container .itinerary-day-card').forEach(function(card) {
                initItineraryCardEditor(card);
            });
        }

        function addItineraryDay() {
            collapseAllItineraryDays();

            const container = document.getElementById('itinerary-container');
            const idIndex = itineraryDayCounter++;
            const rowId = `itinerary-day-${idIndex}`;
            const html = `
            <div class="itinerary-day-card bg-slate-50 border border-slate-200 rounded-xl p-4 relative transition-colors" id="${rowId}">
                <div class="flex items-center justify-between gap-3">
                    <button type="button" onclick="toggleItineraryDay(this.closest('.itinerary-day-card'))" class="flex items-center gap-2 text-left min-w-0 flex-1 cursor-pointer group">
                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-calendar-day text-slate-400"></i> Day <span class="day-index">1</span>
                        </span>
                        <span class="itinerary-title-preview hidden text-xs font-semibold text-slate-500 truncate"></span>
                    </button>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="toggleItineraryDay(this.closest('.itinerary-day-card'))"
                            class="itinerary-toggle-btn w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer"
                            aria-expanded="true" title="Collapse / Expand">
                            <i class="fa-solid fa-chevron-up itinerary-toggle-icon text-[11px] transition-transform duration-300 ease-out"></i>
                        </button>
                        <button type="button" onclick="removeItineraryDay('${rowId}')"
                            class="w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                            title="Remove Day" aria-label="Remove Day">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>
                </div>
                <div class="itinerary-day-collapse grid" data-expanded="false" aria-hidden="true"
                    style="grid-template-rows: 0fr; margin-top: 0px; opacity: 0; transition: grid-template-rows 280ms cubic-bezier(0.4, 0, 0.2, 1), margin-top 280ms cubic-bezier(0.4, 0, 0.2, 1), opacity 220ms ease;">
                    <div class="overflow-hidden min-h-0">
                        <div class="itinerary-day-body grid grid-cols-1 gap-3 pt-0.5">
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Title <span class="text-rose-500">*</span></label>
                                <input type="text" name="itinerary[${idIndex}][title]" required oninput="updateItineraryTitlePreview(this)" placeholder="e.g. Day ${idIndex + 1}: Sightseeing"
                                    class="itinerary-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Activities &amp; Description <span class="text-rose-500">*</span></label>
                                <div class="itinerary-editor-shell border border-slate-200 rounded-xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                                    <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200">
                                        <select data-itin-block
                                            class="text-[11px] font-semibold text-slate-600 bg-white border border-slate-200 rounded-md px-2 py-1 outline-none cursor-pointer">
                                            <option value="P">Normal</option>
                                            <option value="H3">Subheading</option>
                                            <option value="H4">Section Title</option>
                                        </select>
                                        <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                        <button type="button" data-itin-cmd="bold" title="Bold" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-bold text-[11px]"></i></button>
                                        <button type="button" data-itin-cmd="italic" title="Italic" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-italic text-[11px]"></i></button>
                                        <button type="button" data-itin-cmd="underline" title="Underline" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-underline text-[11px]"></i></button>
                                        <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                        <button type="button" data-itin-cmd="insertUnorderedList" title="Bullet List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ul text-[11px]"></i></button>
                                        <button type="button" data-itin-cmd="insertOrderedList" title="Numbered List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ol text-[11px]"></i></button>
                                        <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                        <button type="button" data-itin-link title="Insert Link" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-link text-[11px]"></i></button>
                                        <button type="button" data-itin-cmd="removeFormat" title="Clear Formatting" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-eraser text-[11px]"></i></button>
                                        <button type="button" data-itin-cmd="undo" title="Undo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-left text-[11px]"></i></button>
                                        <button type="button" data-itin-cmd="redo" title="Redo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-right text-[11px]"></i></button>
                                    </div>
                                    <div class="relative">
                                        <div class="itinerary-content-editor min-h-[115px] max-h-[260px] overflow-y-auto px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h3]:text-sm [&_h3]:font-bold [&_h4]:text-xs [&_h4]:font-bold"
                                            contenteditable="true"></div>
                                        <div class="itinerary-content-placeholder pointer-events-none absolute top-2.5 left-3.5 text-xs text-slate-400">
                                            Describe the itinerary details for this day...
                                        </div>
                                    </div>
                                </div>
                                <textarea name="itinerary[${idIndex}][content]" rows="3"
                                    class="itinerary-content-input hidden"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
            container.insertAdjacentHTML('beforeend', html);
            reindexDays();

            const newCard = document.getElementById(rowId);
            if (newCard) {
                initItineraryCardEditor(newCard);
                requestAnimationFrame(function() {
                    setItineraryDayExpanded(newCard, true);
                    newCard.querySelector('.itinerary-title-input')?.focus();
                });
            }
        }

        async function removeItineraryDay(id) {
            const card = document.getElementById(id);
            if (!card) return;

            const dayNum = card.querySelector('.day-index')?.textContent?.trim() || '';
            const dayTitle = card.querySelector('.itinerary-title-input')?.value?.trim() || '';
            const itemLabel = dayNum ?
                `Day ${dayNum}${dayTitle ? ' — ' + dayTitle : ''}` :
                (dayTitle || 'This day entry');

            const confirmed = typeof window.confirmDialog === 'function' ?
                await window.confirmDialog({
                    title: 'Remove Itinerary Day',
                    message: 'Are you sure you want to remove this itinerary day detail?',
                    item: itemLabel,
                    type: 'danger',
                    confirmText: 'Yes, Remove',
                    showWarning: false,
                }) :
                window.confirm('Are you sure you want to remove this itinerary day detail?');

            if (!confirmed) return;
            card.remove();
            reindexDays();
        }

        function reindexDays() {
            document.querySelectorAll('#itinerary-container .itinerary-day-card').forEach(function(day, index) {
                const idxEl = day.querySelector('.day-index');
                if (idxEl) idxEl.innerText = index + 1;
            });
        }

        function toggleTourFlightDetails() {
            const checkbox = document.getElementById('has_flights');
            const wrap = document.getElementById('tour-flight-details-wrap');
            const presentInput = document.getElementById('flight-details-present-input');
            if (!checkbox || !wrap) return;

            const enabled = Boolean(checkbox.checked);
            wrap.classList.toggle('hidden', !enabled);
            if (presentInput) presentInput.disabled = !enabled;

            if (enabled && document.querySelectorAll('#tour-flights-container .tour-flight-card').length === 0) {
                addTourFlight();
            }

            document.querySelectorAll('#tour-flights-container .flight-field').forEach(function(input) {
                input.disabled = !enabled;
            });
        }

        function addTourFlight() {
            const container = document.getElementById('tour-flights-container');
            if (!container) return;

            const idx = tourFlightCounter++;
            const cardId = `tour-flight-card-${idx}`;
            const enabled = Boolean(document.getElementById('has_flights')?.checked);
            const disabledAttr = enabled ? '' : 'disabled';

            const html = `
            <div class="tour-flight-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3" id="${cardId}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-ticket text-slate-400"></i> Flight <span class="flight-index"></span>
                    </span>
                    <button type="button" onclick="removeTourFlight('${cardId}')"
                        class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i> Remove
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Airline</label>
                        <input type="text" name="flight_details[${idx}][airline]" ${disabledAttr}
                            placeholder="e.g. IndiGo / Air India"
                            class="flight-field flight-airline-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Flight Number</label>
                        <input type="text" name="flight_details[${idx}][flight_number]" ${disabledAttr}
                            placeholder="e.g. 6E-2145"
                            class="flight-field flight-number-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Cabin / Baggage</label>
                        <input type="text" name="flight_details[${idx}][baggage]" ${disabledAttr}
                            placeholder="e.g. Economy • 15kg Check-in"
                            class="flight-field flight-baggage-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">From (Departure)</label>
                        <input type="text" name="flight_details[${idx}][from]" ${disabledAttr}
                            placeholder="e.g. New Delhi (DEL)"
                            class="flight-field flight-from-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">To (Arrival)</label>
                        <input type="text" name="flight_details[${idx}][to]" ${disabledAttr}
                            placeholder="e.g. Srinagar (SXR)"
                            class="flight-field flight-to-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Departure</label>
                            <input type="text" name="flight_details[${idx}][departure_time]" ${disabledAttr}
                                placeholder="08:30 AM"
                                class="flight-field flight-dep-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Arrival</label>
                            <input type="text" name="flight_details[${idx}][arrival_time]" ${disabledAttr}
                                placeholder="10:05 AM"
                                class="flight-field flight-arr-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                        </div>
                    </div>
                </div>
            </div>
        `;

            container.insertAdjacentHTML('beforeend', html);
            reindexTourFlights();
        }

        async function removeTourFlight(cardId) {
            const el = document.getElementById(cardId);
            if (!el) return;
            const airline = el.querySelector('.flight-airline-input')?.value?.trim() || '';
            const num = el.querySelector('.flight-number-input')?.value?.trim() || '';
            const itemLabel = [airline, num].filter(Boolean).join(' • ');
            const confirmed = typeof window.confirmAdminRemove === 'function' ?
                await window.confirmAdminRemove({
                    title: 'Remove Flight',
                    message: 'Are you sure you want to remove this flight detail?',
                    item: itemLabel,
                }) :
                window.confirm('Are you sure you want to remove this flight detail?');
            if (!confirmed) return;

            el.remove();
            reindexTourFlights();
        }

        function reindexTourFlights() {
            document.querySelectorAll('#tour-flights-container .tour-flight-card').forEach(function(card, index) {
                const idxEl = card.querySelector('.flight-index');
                if (idxEl) idxEl.innerText = index + 1;
            });
        }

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

            // Avoid duplicates
            const exists = Array.from(grid.querySelectorAll('.saved-gallery-card')).some(function(card) {
                return card.dataset.primaryKey === url;
            });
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
                <input type="hidden" name="images[]" value="${safeUrl}">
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

        async function removeSavedGalleryImage(btn) {
            const card = btn.closest('.gallery-preview-card');
            if (!card) return;
            const confirmed = typeof window.confirmAdminRemove === 'function' ?
                await window.confirmAdminRemove({
                    title: 'Remove Gallery Image',
                    message: 'Are you sure you want to remove this image from the gallery?',
                }) :
                window.confirm('Are you sure you want to remove this image from the gallery?');
            if (!confirmed) return;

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
            selectedLocalFiles.forEach(function(file) {
                dt.items.add(file);
            });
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
                const isDup = selectedLocalFiles.some(function(f) {
                    return f.name === file.name && f.size === file.size && f.lastModified === file
                        .lastModified;
                });
                if (!isDup) {
                    selectedLocalFiles.push(file);
                }
            });

            syncLocalFileInput();
            renderLocalFilePreviews();
        }

        async function removeLocalFile(index) {
            const removed = selectedLocalFiles[index];
            const confirmed = typeof window.confirmAdminRemove === 'function' ?
                await window.confirmAdminRemove({
                    title: 'Remove Image',
                    message: 'Are you sure you want to remove this uploaded image?',
                    item: removed?.name || '',
                }) :
                window.confirm('Are you sure you want to remove this uploaded image?');
            if (!confirmed) return;

            selectedLocalFiles.splice(index, 1);
            syncLocalFileInput();

            const primaryInput = document.getElementById('primary-image-input');
            renderLocalFilePreviews();

            if (removed && primaryInput && primaryInput.value === removed.name) {
                const firstSaved = document.querySelector('#gallery-preview-grid .saved-gallery-card');
                if (firstSaved) {
                    setAsPrimary(firstSaved.dataset.primaryKey);
                } else if (selectedLocalFiles.length > 0) {
                    setAsPrimary(selectedLocalFiles[0].name);
                } else {
                    setAsPrimary('');
                }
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
            const modal = document.getElementById('server-media-modal');
            if (modal) modal.classList.add('hidden');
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
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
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
                Array.from(document.querySelectorAll('#gallery-preview-grid .saved-gallery-card')).map(c => c.dataset
                    .primaryKey)
            );

            const filtered = serverMediaFiles.filter(function(file) {
                if (!searchTerm) return true;
                return (file.name || '').toLowerCase().includes(searchTerm) ||
                    (file.folder || '').toLowerCase().includes(searchTerm) ||
                    (file.path || '').toLowerCase().includes(searchTerm);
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
                const borderClass = isSelected ?
                    'ring-2 ring-primary border-primary bg-blue-50/40' :
                    (isAlreadyAdded ? 'border-emerald-300 bg-emerald-50/20 opacity-75' :
                        'border-slate-200 hover:border-primary/60 bg-white');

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
            if (serverMediaSelectedUrls.has(url)) {
                serverMediaSelectedUrls.delete(url);
            } else {
                serverMediaSelectedUrls.add(url);
            }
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
            serverMediaSelectedUrls.forEach(function(url) {
                appendSavedGalleryCard(url);
            });
            checkEmptyGallery();
            closeServerMediaModal();
        }

        function setAsPrimary(value) {
            document.getElementById('primary-image-input').value = value || '';

            document.querySelectorAll('.gallery-preview-card').forEach(function(card) {
                const isMatch = Boolean(value) && card.dataset.primaryKey === value;
                const starIcon = card.querySelector('.select-star-btn i');
                if (starIcon) {
                    starIcon.className = isMatch ? 'fa-solid fa-star text-amber-400' :
                        'fa-solid fa-star text-slate-400 hover:text-amber-400';
                }
                const coverPill = card.querySelector('.cover-pill');
                if (coverPill) {
                    coverPill.classList.toggle('hidden', !isMatch);
                }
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

        function getSelectedTourTypes() {
            return Array.from(document.querySelectorAll('.tour-type-checkbox:checked'))
                .map(cb => String(cb.value || '').trim())
                .filter(Boolean);
        }

        function toggleTourTypeDropdown(forceState) {
            const menu = document.getElementById('tour-type-multi-menu');
            const trigger = document.getElementById('tour-type-multi-trigger');
            const chevron = document.getElementById('tour-type-chevron');
            if (!menu) return;
            const shouldOpen = forceState !== undefined ? Boolean(forceState) : menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !shouldOpen);
            if (trigger) trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            if (chevron) chevron.classList.toggle('rotate-180', shouldOpen);
        }

        function syncTourTypeMultiUi() {
            const container = document.getElementById('tour-type-chips-container');
            if (!container) return;
            const selected = getSelectedTourTypes();
            container.innerHTML = '';

            if (!selected.length) {
                const ph = document.createElement('span');
                ph.className = 'text-slate-400';
                ph.textContent = 'Select Tour Type(s)';
                container.appendChild(ph);
            } else {
                selected.forEach(function(val) {
                    const chip = document.createElement('span');
                    chip.className =
                        'inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-primary border border-blue-200 text-[11px] font-semibold';

                    const text = document.createElement('span');
                    text.textContent = val;

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'hover:text-rose-600 cursor-pointer leading-none';
                    btn.setAttribute('aria-label', 'Remove ' + val);
                    btn.innerHTML = '<i class="fa-solid fa-xmark text-[9px]"></i>';
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        removeTourTypeTag(val);
                    });

                    chip.appendChild(text);
                    chip.appendChild(btn);
                    container.appendChild(chip);
                });
            }
        }

        function removeTourTypeTag(val) {
            const targetLower = String(val || '').trim().toLowerCase();
            document.querySelectorAll('.tour-type-checkbox').forEach(function(cb) {
                if (String(cb.value || '').trim().toLowerCase() === targetLower) {
                    cb.checked = false;
                }
            });
            syncTourTypeMultiUi();
        }

        function updateDurationHint() {
            const days = parseInt(document.getElementById('duration_days')?.value || '0', 10) || 0;
            const nights = parseInt(document.getElementById('duration_nights')?.value || '0', 10) || 0;
            const hintEl = document.getElementById('duration-live-hint');
            if (!hintEl) return;

            if (nights > 0 && days > 0) hintEl.textContent = `${nights}N / ${days}D`;
            else if (nights > 0) hintEl.textContent = `${nights} ${nights === 1 ? 'Night' : 'Nights'}`;
            else if (days > 0) hintEl.textContent = `${days} ${days === 1 ? 'Day' : 'Days'}`;
            else hintEl.textContent = 'Custom';
        }

        // Rich Text Editor helpers
        function sanitizeIndentStyleAttr(styleValue) {
            const allowedProps = [];
            String(styleValue || '').split(';').forEach(function(rule) {
                const colonIdx = rule.indexOf(':');
                if (colonIdx === -1) return;
                const prop = rule.slice(0, colonIdx).trim().toLowerCase();
                const val = rule.slice(colonIdx + 1).trim();
                if ((prop === 'margin-left' || prop === 'padding-left' || prop === 'text-indent') &&
                    /^-?\d+(?:\.\d+)?(?:px|rem|em|pt|%)$/i.test(val)) {
                    allowedProps.push(`${prop}: ${val}`);
                }
            });
            return allowedProps.join('; ');
        }

        function adjustRichBlockIndent(editorEl, deltaRem, syncCallback) {
            if (!editorEl) return;
            editorEl.focus();

            const sel = window.getSelection();
            if (!sel || sel.rangeCount === 0) return;

            let node = sel.anchorNode;
            if (!node || !editorEl.contains(node)) return;
            if (node.nodeType === Node.TEXT_NODE) {
                node = node.parentElement;
            }

            const listItem = node?.closest?.('li');
            if (listItem && editorEl.contains(listItem)) {
                document.execCommand(deltaRem > 0 ? 'indent' : 'outdent', false, null);
                if (typeof syncCallback === 'function') syncCallback();
                return;
            }

            let block = node?.closest?.('p, h2, h3, h4, blockquote, div');
            if (!block || block === editorEl || !editorEl.contains(block)) {
                document.execCommand('formatBlock', false, 'P');
                const updatedSel = window.getSelection();
                let updatedNode = updatedSel?.anchorNode;
                if (updatedNode && updatedNode.nodeType === Node.TEXT_NODE) {
                    updatedNode = updatedNode.parentElement;
                }
                block = updatedNode?.closest?.('p, h2, h3, h4, blockquote, div');
            }

            if (block && block !== editorEl && editorEl.contains(block)) {
                if (block.tagName === 'DIV') {
                    const p = document.createElement('p');
                    while (block.firstChild) p.appendChild(block.firstChild);
                    if (block.style.marginLeft) p.style.marginLeft = block.style.marginLeft;
                    block.replaceWith(p);
                    block = p;
                }
                const currentRaw = block.style.marginLeft || '';
                let currentRem = 0;
                if (currentRaw.endsWith('rem')) {
                    currentRem = parseFloat(currentRaw) || 0;
                } else if (currentRaw.endsWith('px')) {
                    currentRem = (parseFloat(currentRaw) || 0) / 16;
                } else if (currentRaw.endsWith('em')) {
                    currentRem = parseFloat(currentRaw) || 0;
                } else if (currentRaw.endsWith('pt')) {
                    currentRem = ((parseFloat(currentRaw) || 0) * 1.3333) / 16;
                }
                const nextRem = Math.max(0, Math.min(12, Math.round((currentRem + deltaRem) * 10) / 10));
                block.style.marginLeft = nextRem > 0 ? `${nextRem}rem` : '';
                if (!block.getAttribute('style')) {
                    block.removeAttribute('style');
                }
            }

            if (typeof syncCallback === 'function') syncCallback();
        }
        window.sanitizeIndentStyleAttr = sanitizeIndentStyleAttr;
        window.adjustRichBlockIndent = adjustRichBlockIndent;

        function sanitizeEditorHtml(html) {
            const template = document.createElement('template');
            template.innerHTML = html || '';
            const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A',
                'BLOCKQUOTE'
            ]);
            const indentableTags = new Set(['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'UL', 'OL', 'LI']);

            function cleanNode(node) {
                Array.from(node.childNodes).forEach(function(child) {
                    if (child.nodeType === Node.ELEMENT_NODE) {
                        let target = child;
                        if (target.tagName === 'DIV') {
                            const p = document.createElement('p');
                            const safeStyle = sanitizeIndentStyleAttr(target.getAttribute('style'));
                            if (safeStyle) p.setAttribute('style', safeStyle);
                            while (target.firstChild) p.appendChild(target.firstChild);
                            target.replaceWith(p);
                            target = p;
                        }

                        if (!allowedTags.has(target.tagName)) {
                            const textNode = document.createTextNode(target.textContent || '');
                            target.replaceWith(textNode);
                        } else {
                            Array.from(target.attributes).forEach(function(attr) {
                                const name = attr.name.toLowerCase();
                                if (target.tagName === 'A' && name === 'href') {
                                    const val = attr.value.trim();
                                    if (!/^https?:\/\//i.test(val) && !val.startsWith('/')) {
                                        target.removeAttribute(attr.name);
                                    } else {
                                        target.setAttribute('target', '_blank');
                                        target.setAttribute('rel', 'noopener noreferrer');
                                    }
                                } else if (name === 'style' && indentableTags.has(target.tagName)) {
                                    const safeStyle = sanitizeIndentStyleAttr(attr.value);
                                    if (safeStyle) {
                                        target.setAttribute('style', safeStyle);
                                    } else {
                                        target.removeAttribute(attr.name);
                                    }
                                } else if (!(target.tagName === 'A' && (name === 'target' || name ===
                                        'rel'))) {
                                    target.removeAttribute(attr.name);
                                }
                            });
                            cleanNode(target);
                        }
                    }
                });
            }

            cleanNode(template.content);
            return template.innerHTML;
        }

        function syncDescriptionFromEditor() {
            const editor = document.getElementById('description-editor');
            const hiddenTextarea = document.getElementById('description');
            const placeholder = document.getElementById('description-placeholder');
            const charCount = document.getElementById('description-char-count');
            if (!editor || !hiddenTextarea) return;

            const plainText = (editor.innerText || '').replace(/\u00A0/g, ' ').trim();
            const isEmpty = plainText.length === 0 && !editor.querySelector('ul, ol');
            hiddenTextarea.value = isEmpty ? '' : sanitizeEditorHtml(editor.innerHTML).trim();

            if (placeholder) placeholder.classList.toggle('hidden', !isEmpty);
            if (charCount) charCount.textContent = `${plainText.length} characters`;
            updateToolbarStates();
        }

        function updateToolbarStates() {
            document.querySelectorAll('.editor-cmd-btn').forEach(function(btn) {
                const cmd = btn.getAttribute('data-cmd');
                let isActive = false;
                try {
                    isActive = document.queryCommandState(cmd);
                } catch (e) {
                    isActive = false;
                }
                btn.classList.toggle('bg-blue-100', isActive);
                btn.classList.toggle('text-primary', isActive);
                btn.classList.toggle('text-slate-600', !isActive);
            });
        }

        function execDescCmd(cmd, value = null) {
            const editor = document.getElementById('description-editor');
            if (!editor) return;
            editor.focus();
            document.execCommand(cmd, false, value);
            syncDescriptionFromEditor();
        }

        function indentDescriptionBlock(deltaRem) {
            const editor = document.getElementById('description-editor');
            adjustRichBlockIndent(editor, deltaRem, syncDescriptionFromEditor);
        }

        function applyEditorHeading(tag) {
            if (!tag) return;
            execDescCmd('formatBlock', tag);
        }

        function insertEditorLink() {
            const url = window.prompt('Enter URL (https://... or /path):', 'https://');
            if (!url) return;
            const trimmed = url.trim();
            if (!/^https?:\/\//i.test(trimmed) && !trimmed.startsWith('/')) return;
            execDescCmd('createLink', trimmed);
        }

        function initDescriptionEditor() {
            const editor = document.getElementById('description-editor');
            const hiddenTextarea = document.getElementById('description');
            if (!editor || !hiddenTextarea) return;

            const initial = (hiddenTextarea.value || '').trim();
            if (initial) {
                if (/<[a-z][\s\S]*>/i.test(initial)) {
                    editor.innerHTML = sanitizeEditorHtml(initial);
                } else {
                    editor.innerHTML = escapeHtml(initial).replace(/\n/g, '<br>');
                }
            }

            editor.addEventListener('input', syncDescriptionFromEditor);
            editor.addEventListener('keydown', function(e) {
                if (e.key === 'Tab') {
                    e.preventDefault();
                    indentDescriptionBlock(e.shiftKey ? -2 : 2);
                }
            });
            editor.addEventListener('keyup', updateToolbarStates);
            editor.addEventListener('mouseup', updateToolbarStates);
            editor.addEventListener('blur', syncDescriptionFromEditor);
            editor.addEventListener('paste', function(e) {
                e.preventDefault();
                const html = e.clipboardData?.getData('text/html');
                const text = e.clipboardData?.getData('text/plain') || '';
                if (html) {
                    document.execCommand('insertHTML', false, sanitizeEditorHtml(html));
                } else {
                    document.execCommand('insertText', false, text);
                }
                syncDescriptionFromEditor();
            });

            syncDescriptionFromEditor();
        }

        // Feature Rich Always-List Editors (Highlights, Inclusions, Exclusions)
        const featureEditorKeys = ['highlights', 'inclusions', 'exclusions'];

        function sanitizeInlineHtml(html) {
            const template = document.createElement('template');
            template.innerHTML = html || '';
            const allowedInline = new Set(['B', 'STRONG', 'I', 'EM', 'U']);

            function cleanInline(node) {
                Array.from(node.childNodes).forEach(function(child) {
                    if (child.nodeType === Node.ELEMENT_NODE) {
                        if (!allowedInline.has(child.tagName)) {
                            const frag = document.createDocumentFragment();
                            while (child.firstChild) {
                                frag.appendChild(child.firstChild);
                            }
                            cleanInline(frag);
                            child.replaceWith(frag);
                        } else {
                            Array.from(child.attributes).forEach(attr => child.removeAttribute(attr.name));
                            cleanInline(child);
                        }
                    }
                });
            }

            cleanInline(template.content);
            return template.innerHTML.replace(/\u00A0/g, ' ').trim();
        }

        function placeCaretInLi(li, atEnd = true) {
            if (!li) return;
            const selection = window.getSelection();
            if (!selection) return;
            const range = document.createRange();
            range.selectNodeContents(li);
            range.collapse(!atEnd);
            selection.removeAllRanges();
            selection.addRange(range);
        }

        function ensureFeatureListStructure(editor) {
            if (!editor) return null;
            let ul = editor.querySelector('ul');
            if (!ul) {
                ul = document.createElement('ul');
                const strayText = (editor.innerText || '').trim();
                editor.innerHTML = '';
                if (strayText) {
                    strayText.split(/\r?\n/).forEach(function(line) {
                        const cleaned = line.replace(/^[\s•\-*–—]+|^\d+[.)]\s*/, '').trim();
                        if (cleaned) {
                            const li = document.createElement('li');
                            li.textContent = cleaned;
                            ul.appendChild(li);
                        }
                    });
                }
                if (ul.children.length === 0) {
                    const li = document.createElement('li');
                    li.innerHTML = '<br>';
                    ul.appendChild(li);
                }
                editor.appendChild(ul);
                return ul;
            }

            // Convert any stray non-UL nodes back into list items
            Array.from(editor.childNodes).forEach(function(node) {
                if (node === ul) return;
                if (node.nodeType === Node.ELEMENT_NODE && (node.tagName === 'UL' || node.tagName === 'OL')) {
                    Array.from(node.querySelectorAll('li')).forEach(li => ul.appendChild(li));
                    node.remove();
                } else {
                    const txt = (node.textContent || '').replace(/^[\s•\-*–—]+/, '').trim();
                    node.remove();
                    if (txt) {
                        const li = document.createElement('li');
                        li.textContent = txt;
                        ul.appendChild(li);
                        placeCaretInLi(li, true);
                    }
                }
            });

            if (ul.querySelectorAll('li').length === 0) {
                const li = document.createElement('li');
                li.innerHTML = '<br>';
                ul.appendChild(li);
                placeCaretInLi(li, false);
            }

            return ul;
        }

        function syncFeatureEditor(key) {
            const editor = document.getElementById(`${key}-editor`);
            const hiddenWrap = document.getElementById(`${key}-hidden-inputs`);
            const placeholderEl = document.getElementById(`${key}-placeholder`);
            if (!editor || !hiddenWrap) return;

            ensureFeatureListStructure(editor);

            const items = Array.from(editor.querySelectorAll('ul > li')).map(function(li) {
                const plain = (li.innerText || '').replace(/\u00A0/g, ' ').trim();
                if (!plain) return '';
                return sanitizeInlineHtml(li.innerHTML);
            }).filter(Boolean);

            hiddenWrap.innerHTML = '';
            items.forEach(function(val) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `${key}[]`;
                input.value = val;
                hiddenWrap.appendChild(input);
            });

            if (placeholderEl) {
                placeholderEl.classList.toggle('hidden', items.length > 0);
            }
        }

        function syncAllFeatureEditors() {
            featureEditorKeys.forEach(syncFeatureEditor);
        }

        function execFeatureCmd(key, cmd) {
            const editor = document.getElementById(`${key}-editor`);
            if (!editor) return;
            editor.focus();
            ensureFeatureListStructure(editor);
            document.execCommand(cmd, false, null);
            syncFeatureEditor(key);
        }

        function initFeatureListEditors() {
            featureEditorKeys.forEach(function(key) {
                const editor = document.getElementById(`${key}-editor`);
                const hiddenWrap = document.getElementById(`${key}-hidden-inputs`);
                if (!editor || !hiddenWrap) return;

                const existingItems = Array.from(hiddenWrap.querySelectorAll('input')).map(el => el.value).filter(
                    v => v.trim() !== '');
                const ul = document.createElement('ul');
                if (existingItems.length > 0) {
                    existingItems.forEach(function(itemHtml) {
                        let healed = String(itemHtml || '');
                        while (/&amp;amp;/i.test(healed)) {
                            healed = healed.replace(/&amp;amp;/gi, '&amp;');
                        }
                        const li = document.createElement('li');
                        li.innerHTML = sanitizeInlineHtml(healed);
                        ul.appendChild(li);
                    });
                } else {
                    const li = document.createElement('li');
                    li.innerHTML = '<br>';
                    ul.appendChild(li);
                }
                editor.innerHTML = '';
                editor.appendChild(ul);

                editor.addEventListener('focus', function() {
                    const list = ensureFeatureListStructure(editor);
                    const sel = window.getSelection();
                    if (sel && sel.rangeCount > 0 && !editor.contains(sel.anchorNode)) {
                        placeCaretInLi(list.querySelector('li'), true);
                    }
                });

                editor.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const list = ensureFeatureListStructure(editor);
                        const sel = window.getSelection();
                        let currentLi = null;
                        if (sel && sel.anchorNode) {
                            const node = sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode
                                .parentElement : sel.anchorNode;
                            currentLi = node ? node.closest('li') : null;
                        }

                        const newLi = document.createElement('li');
                        if (currentLi && list.contains(currentLi)) {
                            // Split content after caret into the new bullet item
                            const range = sel.getRangeAt(0);
                            const afterRange = range.cloneRange();
                            afterRange.selectNodeContents(currentLi);
                            afterRange.setStart(range.endContainer, range.endOffset);
                            const tailFragment = afterRange.extractContents();
                            if ((tailFragment.textContent || '').trim() !== '') {
                                newLi.appendChild(tailFragment);
                            } else {
                                newLi.innerHTML = '<br>';
                            }
                            if ((currentLi.textContent || '').trim() === '') {
                                currentLi.innerHTML = '<br>';
                            }
                            currentLi.insertAdjacentElement('afterend', newLi);
                        } else {
                            newLi.innerHTML = '<br>';
                            list.appendChild(newLi);
                        }
                        placeCaretInLi(newLi, false);
                        syncFeatureEditor(key);
                    } else if (e.key === 'Backspace') {
                        const list = ensureFeatureListStructure(editor);
                        const lis = list.querySelectorAll('li');
                        if (lis.length === 1 && (lis[0].innerText || '').trim() === '') {
                            e.preventDefault();
                        }
                    }
                });

                editor.addEventListener('paste', function(e) {
                    e.preventDefault();
                    const list = ensureFeatureListStructure(editor);
                    const html = e.clipboardData?.getData('text/html') || '';
                    const text = e.clipboardData?.getData('text/plain') || '';
                    let lines = [];

                    if (html) {
                        const tmp = document.createElement('template');
                        tmp.innerHTML = html;
                        const blocks = tmp.content.querySelectorAll('li, p, div');
                        if (blocks.length > 0) {
                            lines = Array.from(blocks).map(b => sanitizeInlineHtml(b.innerHTML)).filter(
                                Boolean);
                        }
                    }
                    if (lines.length === 0 && text) {
                        lines = text.split(/\r?\n/)
                            .map(l => l.replace(/^[\s•◦▪\-*–—]+|^\d+[.)]\s*/, '').trim())
                            .filter(Boolean)
                            .map(l => escapeHtml(l));
                    }
                    if (lines.length === 0) return;

                    const sel = window.getSelection();
                    let currentLi = null;
                    if (sel && sel.anchorNode) {
                        const node = sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode
                            .parentElement : sel.anchorNode;
                        currentLi = node ? node.closest('li') : null;
                    }

                    let anchorLi = currentLi && list.contains(currentLi) ? currentLi : list
                        .lastElementChild;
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
                    syncFeatureEditor(key);
                });

                editor.addEventListener('input', function() {
                    syncFeatureEditor(key);
                });
                editor.addEventListener('blur', function() {
                    syncFeatureEditor(key);
                });

                syncFeatureEditor(key);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initDescriptionEditor();
            initFeatureListEditors();
            initAllItineraryEditors();
            initImportantNoteEditor();
            const tabButtons = Array.from(document.querySelectorAll('.tour-tab-btn'));
            tabButtons.forEach(function(btn, idx) {
                btn.addEventListener('click', function() {
                    goToTourTab(btn.getAttribute('data-tour-tab'));
                });
                btn.addEventListener('keydown', function(e) {
                    if (e.key === 'ArrowRight') {
                        e.preventDefault();
                        const next = tabButtons[(idx + 1) % tabButtons.length];
                        next.focus();
                        goToTourTab(next.getAttribute('data-tour-tab'));
                    } else if (e.key === 'ArrowLeft') {
                        e.preventDefault();
                        const prev = tabButtons[(idx - 1 + tabButtons.length) % tabButtons.length];
                        prev.focus();
                        goToTourTab(prev.getAttribute('data-tour-tab'));
                    }
                });
            });

            document.getElementById('duration_days')?.addEventListener('input', updateDurationHint);
            document.getElementById('duration_nights')?.addEventListener('input', updateDurationHint);
            updateDurationHint();

            document.addEventListener('click', function(e) {
                const wrap = document.getElementById('tour-type-multi-wrap');
                if (wrap && !wrap.contains(e.target)) {
                    toggleTourTypeDropdown(false);
                }
            });

            let mapPreviewDebounce = null;
            ['map_url', 'city', 'country'].forEach(function(fieldId) {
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

            const form = document.getElementById('tour-package-form');
            const saveBtn = document.getElementById('tour-save-btn');
            const saveIcon = document.getElementById('tour-save-icon');
            const saveLabel = document.getElementById('tour-save-label');

            if (form) {
                form.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    syncDescriptionFromEditor();
                    syncAllFeatureEditors();
                    syncAllItineraryEditors();
                    if (typeof window.syncTourPackagesInputs === 'function') {
                        window.syncTourPackagesInputs();
                    }
                    if (typeof window.syncTourExtrasInputs === 'function') {
                        window.syncTourExtrasInputs();
                    }

                    const tabsToValidate = [currentTourTab];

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

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            if (response.status === 422 && data.errors) {
                                const firstField = Object.keys(data.errors)[0];
                                const firstMessage = data.errors[firstField]?.[0] ||
                                    'Please check your input.';
                                if (firstField) {
                                    goToTourTab(resolveErrorTab(firstField));
                                }
                                showTourToast(firstMessage, 'error');
                            } else {
                                showTourToast(data.message ||
                                    'Unable to save right now. Please try again.', 'error',
                                    'Save Failed');
                            }
                            return;
                        }

                        if (data.tour) {
                            form.action = data.tour.update_url;
                            let methodInput = document.getElementById('tour-form-method');
                            if (!methodInput) {
                                methodInput = document.createElement('input');
                                methodInput.type = 'hidden';
                                methodInput.name = '_method';
                                methodInput.id = 'tour-form-method';
                                form.appendChild(methodInput);
                            }
                            methodInput.value = 'PUT';
                            syncSavedGallery(data.tour.images, data.tour.primary_image);
                            if (Object.prototype.hasOwnProperty.call(data.tour, 'brochure_pdf')) {
                                syncSavedBrochurePdf(data.tour.brochure_pdf_name || '', data.tour
                                    .brochure_pdf_url || '');
                            }
                            if (data.tour.availability) {
                                window.syncSavedAvailability?.(data.tour.availability);
                            }
                            if (data.tour.seo) {
                                window.syncSavedSeoImages?.(data.tour.seo);
                            }
                            if (typeof data.tour.slug === 'string') {
                                window.syncSavedSeoSlug?.(data.tour.slug);
                            }
                        }

                        showTourToast(data.message || 'Saved successfully!', 'success');

                        if (data.tour?.edit_url) {
                            window.history.replaceState(null, '',
                                `${data.tour.edit_url}?tab=${encodeURIComponent(currentTourTab)}`);
                        }

                        if (data.redirect_url) {
                            setTimeout(function() {
                                window.location.href = data.redirect_url;
                            }, 1000);
                        }
                    } catch (err) {
                        showTourToast('Network error while saving. Please try again.', 'error',
                            'Save Failed');
                    } finally {
                        if (saveBtn) saveBtn.disabled = false;
                        if (saveIcon) saveIcon.className = 'fa-solid fa-check text-[11px]';
                        if (saveLabel) saveLabel.textContent = 'Save';
                    }
                });
            }

            goToTourTab(currentTourTab);
            toggleTourFlightDetails();
        });
    </script>
@endpush
