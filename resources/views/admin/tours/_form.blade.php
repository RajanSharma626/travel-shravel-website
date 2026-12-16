@php
    $isEdit = isset($tour) && $tour !== null;

    $highlights = old('highlights', $isEdit ? ($tour->highlights ?? []) : []);
    if (!is_array($highlights) || count($highlights) === 0) {
        $highlights = [''];
    }

    $inclusions = old('inclusions', $isEdit ? ($tour->inclusions ?? []) : []);
    if (!is_array($inclusions) || count($inclusions) === 0) {
        $inclusions = [''];
    }

    $exclusions = old('exclusions', $isEdit ? ($tour->exclusions ?? []) : []);
    if (!is_array($exclusions) || count($exclusions) === 0) {
        $exclusions = [''];
    }

    $itineraries = old('itinerary', $isEdit ? ($tour->itinerary ?? []) : []);
    if (!is_array($itineraries) || count($itineraries) === 0) {
        $itineraries = [['title' => '', 'content' => '']];
    }

    $existingImages = array_values(array_filter(old('images', $isEdit ? ($tour->images ?? []) : [])));
    $primaryImageValue = old('primary_image', $isEdit ? ($tour->primary_image ?? '') : '');

    $pricing = old('pricing_settings', $isEdit ? ($tour->pricing_settings ?? []) : []);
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
    $isFeaturedChecked = old('title') !== null ? (bool) old('is_featured') : ($isEdit ? (bool) $tour->is_featured : false);

    $formTabs = [
        ['key' => 'general', 'step' => 1, 'label' => 'General Info', 'icon' => 'fa-circle-info'],
        ['key' => 'location', 'step' => 2, 'label' => 'Location', 'icon' => 'fa-location-dot'],
        ['key' => 'pricing', 'step' => 3, 'label' => 'Pricing', 'icon' => 'fa-tags'],
        ['key' => 'availability', 'step' => 4, 'label' => 'Availability', 'icon' => 'fa-calendar-check'],
        ['key' => 'features', 'step' => 5, 'label' => 'Features', 'icon' => 'fa-list-check'],
        ['key' => 'itinerary', 'step' => 6, 'label' => 'Itinerary', 'icon' => 'fa-calendar-days'],
        ['key' => 'gallery', 'step' => 7, 'label' => 'Gallery', 'icon' => 'fa-images'],
        ['key' => 'seo', 'step' => 8, 'label' => 'SEO', 'icon' => 'fa-magnifying-glass'],
        ['key' => 'preview', 'step' => 9, 'label' => 'Preview & Publish', 'icon' => 'fa-eye'],
    ];

    $errorTab = null;
    if ($errors->hasAny(['title', 'tour_type', 'tour_type.*', 'duration_days', 'duration_nights', 'min_group_size', 'group_size', 'languages', 'description', 'early_booking_days'])) {
        $errorTab = 'general';
    } elseif ($errors->hasAny(['location', 'city', 'state', 'country', 'map_url'])) {
        $errorTab = 'location';
    } elseif ($errors->hasAny(['price', 'pricing_settings', 'pricing_settings.*'])) {
        $errorTab = 'pricing';
    } elseif ($errors->hasAny(['availability_json'])) {
        $errorTab = 'availability';
    } elseif ($errors->hasAny(['highlights', 'highlights.*', 'inclusions', 'inclusions.*', 'exclusions', 'exclusions.*', 'has_flights', 'flight_details', 'flight_details.*'])) {
        $errorTab = 'features';
    } elseif ($errors->hasAny(['itinerary', 'itinerary.*.title', 'itinerary.*.content', 'important_note'])) {
        $errorTab = 'itinerary';
    } elseif ($errors->hasAny(['images', 'images.*', 'image_files', 'image_files.*', 'primary_image', 'brochure_pdf_file'])) {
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
<div id="tour-toast"
     role="status"
     aria-live="polite"
     class="fixed top-5 right-5 z-[999] hidden max-w-sm w-full sm:w-auto bg-white border border-slate-200 shadow-2xl rounded-2xl p-3.5 pr-4 flex items-center gap-3 transition-all duration-300 translate-y-2 opacity-0">
    <div id="tour-toast-icon" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <i class="fa-solid fa-circle-check text-base"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p id="tour-toast-title" class="text-xs font-bold text-slate-900">Saved</p>
        <p id="tour-toast-message" class="text-[11px] text-slate-600 mt-0.5 leading-snug"></p>
    </div>
    <button type="button" onclick="hideTourToast()" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer" aria-label="Close notification">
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
                    <button type="button"
                        role="tab"
                        data-tour-tab="{{ $tab['key'] }}"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        class="tour-tab-btn inline-flex items-center px-4 py-2.5 text-xs whitespace-nowrap transition shrink-0 cursor-pointer rounded-t-lg border-b-2 {{ $isActiveTab ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'text-slate-500 font-semibold border-transparent hover:text-slate-800 hover:bg-slate-100/70' }}">
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Form -->
        <form id="tour-package-form" action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate class="p-5 sm:p-6">
            @csrf
            @if (strtoupper($method ?? 'POST') !== 'POST')
                <input type="hidden" name="_method" id="tour-form-method" value="{{ strtoupper($method) }}">
            @endif
            <input type="hidden" name="active_tab" id="tour-active-tab-input" value="{{ $initialTab }}">
            <input type="hidden" name="step_save" value="1">

            {{-- TAB 1: GENERAL INFORMATION --}}
            <div data-tour-panel="general" class="tour-tab-panel space-y-5 {{ $initialTab === 'general' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="title" class="block text-xs font-semibold text-slate-600 mb-1">Tour Package Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title', $tour->title ?? '') }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition"
                            placeholder="e.g. Jannat-e-Kashmir (4N Srinagar) - TSP-161">
                        @error('title') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tour Type / Category</label>
                        @php
                            $selectedTourTypes = \App\Models\Tour::parseTourTypes(old('tour_type', $tour->tour_type ?? ''));
                            $selectedLowerMap = collect($selectedTourTypes)->mapWithKeys(fn ($t) => [mb_strtolower($t) => true])->all();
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
                                $tourTypeOptions = ['Honeymoon', 'Family Holidays', 'Adventure', 'Group Tour', 'Luxury', 'Pilgrimage'];
                            }
                            $optionLowerMap = collect($tourTypeOptions)->mapWithKeys(fn ($t) => [mb_strtolower(trim((string) $t)) => true])->all();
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
                            <div id="tour-type-multi-trigger"
                                onclick="toggleTourTypeDropdown()"
                                tabindex="0"
                                role="button"
                                aria-haspopup="listbox"
                                aria-expanded="false"
                                onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggleTourTypeDropdown(); }"
                                class="w-full min-h-[38px] px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer flex items-center justify-between gap-2">
                                <div id="tour-type-chips-container" class="flex flex-wrap items-center gap-1.5 flex-1 min-w-0">
                                    @if (empty($selectedTourTypes))
                                        <span class="text-slate-400">Select Tour Type(s)</span>
                                    @else
                                        @foreach ($selectedTourTypes as $selType)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-primary border border-blue-200 text-[11px] font-semibold">
                                                <span>{{ $selType }}</span>
                                                <button type="button" onclick="event.stopPropagation(); removeTourTypeTag(@json($selType))" class="hover:text-rose-600 cursor-pointer leading-none" aria-label="Remove {{ $selType }}">
                                                    <i class="fa-solid fa-xmark text-[9px]"></i>
                                                </button>
                                            </span>
                                        @endforeach
                                    @endif
                                </div>
                                <i id="tour-type-chevron" class="fa-solid fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform duration-150"></i>
                            </div>

                            <div id="tour-type-multi-menu" class="hidden absolute z-30 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg max-h-60 overflow-y-auto p-1.5 space-y-0.5">
                                @foreach ($mergedTourTypeOptions as $typeOption)
                                    @php
                                        $isChecked = isset($selectedLowerMap[mb_strtolower(trim((string) $typeOption))]);
                                    @endphp
                                    <label class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg hover:bg-slate-50 cursor-pointer transition text-xs text-slate-700">
                                        <input type="checkbox"
                                            name="tour_type[]"
                                            value="{{ $typeOption }}"
                                            {{ $isChecked ? 'checked' : '' }}
                                            onchange="syncTourTypeMultiUi()"
                                            class="tour-type-checkbox w-3.5 h-3.5 rounded border-slate-300 text-primary focus:ring-primary cursor-pointer">
                                        <span class="font-medium">{{ $typeOption }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @error('tour_type') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                        @error('tour_type.*') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="duration_nights" class="block text-xs font-semibold text-slate-600">Duration Nights</label>
                            <span id="duration-live-hint" class="text-[10px] font-semibold text-primary bg-blue-50 px-2 py-0.5 rounded"></span>
                        </div>
                        <input type="number" name="duration_nights" id="duration_nights" value="{{ old('duration_nights', $tour->duration_nights ?? '') }}" min="0" placeholder="e.g. 4"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('duration_nights') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="duration_days" class="block text-xs font-semibold text-slate-600 mb-1">Duration Days</label>
                        <input type="number" name="duration_days" id="duration_days" value="{{ old('duration_days', $tour->duration_days ?? '') }}" min="0" placeholder="e.g. 5"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('duration_days') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="min_group_size" class="block text-xs font-semibold text-slate-600 mb-1">Minimum Group Size</label>
                        <input type="number" name="min_group_size" id="min_group_size" value="{{ old('min_group_size', $tour->min_group_size ?? '') }}" min="1" placeholder="e.g. 2"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('min_group_size') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="group_size" class="block text-xs font-semibold text-slate-600 mb-1">Max Group Size (Guests)</label>
                        <input type="number" name="group_size" id="group_size" value="{{ old('group_size', $tour->group_size ?? '') }}" min="1" placeholder="e.g. 10"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('group_size') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="languages" class="block text-xs font-semibold text-slate-600 mb-1">Supported Languages</label>
                        <input type="text" name="languages" id="languages" value="{{ old('languages', $tour->languages ?? 'English, Hindi') }}" placeholder="e.g. English, Hindi"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('languages') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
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
                            <span class="block text-xs font-bold text-slate-700">Featured Package</span>
                            <span class="block text-[10px] text-slate-400">Prioritize on homepage &amp; featured sections</span>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" id="is_featured" value="1" {{ $isFeaturedChecked ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                        </div>
                    </label>
                </div>

                {{-- Early Booking Requirement --}}
                @php
                    $earlyBookingVal = old('early_booking_days', $isEdit ? ($tour->early_booking_days ?? '') : '');
                    $earlyBookingStr = $earlyBookingVal === null ? '' : (string) $earlyBookingVal;
                @endphp
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-calendar-day text-sm"></i>
                        </div>
                        <div>
                            <label for="early_booking_days" class="block text-xs font-bold text-slate-800">Early Booking</label>
                            <span class="block text-[11px] text-slate-400">Minimum days in advance guests must book before tour date</span>
                        </div>
                    </div>
                    <div class="w-full sm:w-60 shrink-0">
                        <div class="relative">
                            <input type="number" name="early_booking_days" id="early_booking_days"
                                value="{{ $earlyBookingStr }}" min="0" max="365" step="1" placeholder="e.g. 7 (blank = none)"
                                class="w-full pl-3 pr-12 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">Days</span>
                        </div>
                        @error('early_booking_days') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="description-editor" class="block text-xs font-semibold text-slate-600">Package Description</label>
                        <span id="description-char-count" class="text-[10px] text-slate-400 font-medium">0 characters</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                        {{-- Rich Editor Toolbar --}}
                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-2 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="Description formatting">
                            <select id="editor-heading-select" onchange="applyEditorHeading(this.value); this.value='';"
                                class="px-2 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 rounded-md focus:outline-none cursor-pointer">
                                <option value="">Format</option>
                                <option value="P">Normal</option>
                                <option value="H2">Heading 2</option>
                                <option value="H3">Heading 3</option>
                            </select>

                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>

                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('bold')" data-cmd="bold" title="Bold"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-bold"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('italic')" data-cmd="italic" title="Italic"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-italic"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('underline')" data-cmd="underline" title="Underline"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-underline"></i>
                            </button>

                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>

                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('insertUnorderedList')" data-cmd="insertUnorderedList" title="Bullet List"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                <i class="fa-solid fa-list-ul"></i>
                            </button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execDescCmd('insertOrderedList')" data-cmd="insertOrderedList" title="Numbered List"
                                class="editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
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

                        {{-- Contenteditable Area --}}
                        <div class="relative">
                            <div id="description-editor"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 class="min-h-[180px] max-h-[380px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline"></div>
                            <span id="description-placeholder" class="pointer-events-none absolute top-3 left-3.5 text-xs text-slate-400">
                                Describe the tour highlights, experiences, and package overview...
                            </span>
                        </div>
                    </div>

                    <textarea name="description" id="description" class="hidden">{{ old('description', $tour->description ?? '') }}</textarea>
                    @error('description') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- TAB 2: LOCATION DETAILS --}}
            @php
                $selectedLocation = trim((string) old('location', $tour->location ?? ''));
                $selectedCity = trim((string) old('city', $tour->city ?? ''));
                $selectedCountry = trim((string) old('country', $tour->country ?? ''));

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
                        ['country' => 'India', 'city' => 'Srinagar', 'locations' => ['Dal Lake', 'Gulmarg', 'Pahalgam', 'Sonamarg']],
                        ['country' => 'India', 'city' => 'Leh', 'locations' => ['Nubra Valley', 'Pangong Lake']],
                        ['country' => 'India', 'city' => 'Manali', 'locations' => ['Solang Valley', 'Rohtang Pass']],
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
            <div data-tour-panel="location" class="tour-tab-panel space-y-5 {{ $initialTab === 'location' ? '' : 'hidden' }}">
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
                        <input type="text" name="state" id="state" value="{{ old('state', $tour->state ?? '') }}" placeholder="e.g. Jammu & Kashmir"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('state') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="map_url" class="block text-xs font-semibold text-slate-600 mb-1">Google Maps Embed URL</label>
                        <textarea name="map_url" id="map_url" rows="2" placeholder="Paste Google Maps embed URL (https://www.google.com/maps/embed?...) or full <iframe> snippet"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ old('map_url', $tour->map_url ?? '') }}</textarea>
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
                                <span>Enter a Location / City or paste a Google Maps Embed URL above to preview the map.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: PRICING SETTINGS --}}
            <div data-tour-panel="pricing" class="tour-tab-panel space-y-5 {{ $initialTab === 'pricing' ? '' : 'hidden' }}">
                @include('admin.partials.pricing-tab', [
                    'model' => $tour ?? null,
                    'pricing' => $pricing,
                ])
            </div>

            {{-- TAB 4: AVAILABILITY CALENDAR & DATE PRICING --}}
            <div data-tour-panel="availability" class="tour-tab-panel space-y-5 {{ $initialTab === 'availability' ? '' : 'hidden' }}">
                @include('admin.partials.availability-tab', [
                    'model' => $tour ?? null,
                    'defaultUnavailable' => true,
                    'defaultAdultPrice' => ($pricing['price_type'] ?? 'by_person') === 'fixed'
                        ? ($pricing['fixed_price'] ?? ($tour->price ?? ''))
                        : ($pricing['adult_price'] ?? ($tour->price ?? '')),
                    'defaultChild2to5Price' => $pricing['child_2_5_price'] ?? '',
                    'defaultChild6to11Price' => $pricing['child_6_11_price'] ?? '',
                    'defaultInfantPrice' => $pricing['infant_price'] ?? '',
                ])
            </div>

            {{-- TAB 5: HIGHLIGHTS, INCLUSIONS & EXCLUSIONS --}}
            @php
                $featureEditors = [
                    [
                        'key' => 'highlights',
                        'label' => 'Tour Highlights',
                        'badgeClass' => 'bg-blue-50 text-primary border-blue-100',
                        'placeholder' => 'Type a highlight and press Enter for the next bullet...',
                        'items' => array_values(array_filter($highlights, fn($v) => trim((string) $v) !== '')),
                    ],
                    [
                        'key' => 'inclusions',
                        'label' => 'Inclusions',
                        'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        'placeholder' => 'Type an inclusion and press Enter for the next bullet...',
                        'items' => array_values(array_filter($inclusions, fn($v) => trim((string) $v) !== '')),
                    ],
                    [
                        'key' => 'exclusions',
                        'label' => 'Exclusions',
                        'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-100',
                        'placeholder' => 'Type an exclusion and press Enter for the next bullet...',
                        'items' => array_values(array_filter($exclusions, fn($v) => trim((string) $v) !== '')),
                    ],
                ];
            @endphp
            <div data-tour-panel="features" class="tour-tab-panel space-y-6 {{ $initialTab === 'features' ? '' : 'hidden' }}">
                @foreach ($featureEditors as $fe)
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="{{ $fe['key'] }}-editor" class="block text-xs font-bold text-slate-700">{{ $fe['label'] }}</label>
                            <span id="{{ $fe['key'] }}-item-count" class="text-[10px] font-semibold px-2 py-0.5 rounded-full border {{ $fe['badgeClass'] }}">
                                {{ count($fe['items']) }} {{ count($fe['items']) === 1 ? 'item' : 'items' }}
                            </span>
                        </div>

                        <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                            {{-- Toolbar --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200">
                                <div class="flex items-center gap-1" role="toolbar" aria-label="{{ $fe['label'] }} formatting">
                                    <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'bold')" title="Bold"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-bold"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'italic')" title="Italic"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-italic"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'underline')" title="Underline"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-underline"></i>
                                    </button>
                                    <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'removeFormat')" title="Clear Formatting"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-eraser"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'undo')" title="Undo"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('{{ $fe['key'] }}', 'redo')" title="Redo"
                                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                                        <i class="fa-solid fa-rotate-right"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- Bullet List Contenteditable --}}
                            <div class="relative">
                                <div id="{{ $fe['key'] }}-editor"
                                     data-feature-key="{{ $fe['key'] }}"
                                     contenteditable="true"
                                     role="textbox"
                                     aria-multiline="true"
                                     class="feature-list-editor min-h-[130px] max-h-[260px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_li]:leading-relaxed"></div>
                                <span id="{{ $fe['key'] }}-placeholder" class="pointer-events-none absolute top-3 left-8 text-xs text-slate-400 {{ count($fe['items']) > 0 ? 'hidden' : '' }}">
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
                @endforeach

                {{-- Flights Toggle & Details --}}
                @php
                    $hasFlightsChecked = old() ? filter_var(old('has_flights'), FILTER_VALIDATE_BOOLEAN) : ($isEdit ? (bool) $tour->has_flights : false);
                    $flightDetailsList = old('flight_details', $isEdit ? ($tour->flight_details ?? []) : []);
                    if (!is_array($flightDetailsList)) {
                        $flightDetailsList = [];
                    }
                    $flightDetailsList = array_values($flightDetailsList);
                    if (empty($flightDetailsList)) {
                        $flightDetailsList = [['airline' => '', 'flight_number' => '', 'from' => '', 'to' => '', 'departure_time' => '', 'arrival_time' => '', 'baggage' => '']];
                    }
                @endphp
                <div class="pt-4 border-t border-slate-100 space-y-4">
                    <label class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 cursor-pointer transition">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-plane-departure text-sm"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Flights</span>
                                <span class="block text-[11px] text-slate-400">Enable to fill flight details for this tour package</span>
                            </div>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="hidden" name="has_flights" value="0">
                            <input type="checkbox" name="has_flights" id="has_flights" value="1" onchange="toggleTourFlightDetails()"
                                {{ $hasFlightsChecked ? 'checked' : '' }} class="sr-only peer">
                            <div class="w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                        </div>
                    </label>

                    <div id="tour-flight-details-wrap" class="space-y-3 {{ $hasFlightsChecked ? '' : 'hidden' }}">
                        <input type="hidden" name="flight_details_present" id="flight-details-present-input" value="1" {{ $hasFlightsChecked ? '' : 'disabled' }}>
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
                                <div class="tour-flight-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3" id="tour-flight-card-{{ $fIdx }}">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                            <i class="fa-solid fa-ticket text-slate-400"></i> Flight <span class="flight-index">{{ $loop->iteration }}</span>
                                        </span>
                                        <button type="button" onclick="removeTourFlight('tour-flight-card-{{ $fIdx }}')"
                                            class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1 cursor-pointer">
                                            <i class="fa-solid fa-trash-can"></i> Remove
                                        </button>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Airline</label>
                                            <input type="text" name="flight_details[{{ $fIdx }}][airline]" value="{{ $fItem['airline'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                placeholder="e.g. IndiGo / Air India"
                                                class="flight-field flight-airline-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Flight Number</label>
                                            <input type="text" name="flight_details[{{ $fIdx }}][flight_number]" value="{{ $fItem['flight_number'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                placeholder="e.g. 6E-2145"
                                                class="flight-field flight-number-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">Cabin / Baggage</label>
                                            <input type="text" name="flight_details[{{ $fIdx }}][baggage]" value="{{ $fItem['baggage'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                placeholder="e.g. Economy • 15kg Check-in"
                                                class="flight-field flight-baggage-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">From (Departure)</label>
                                            <input type="text" name="flight_details[{{ $fIdx }}][from]" value="{{ $fItem['from'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                placeholder="e.g. New Delhi (DEL)"
                                                class="flight-field flight-from-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-1">To (Arrival)</label>
                                            <input type="text" name="flight_details[{{ $fIdx }}][to]" value="{{ $fItem['to'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                placeholder="e.g. Srinagar (SXR)"
                                                class="flight-field flight-to-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Departure</label>
                                                <input type="text" name="flight_details[{{ $fIdx }}][departure_time]" value="{{ $fItem['departure_time'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                    placeholder="08:30 AM"
                                                    class="flight-field flight-dep-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Arrival</label>
                                                <input type="text" name="flight_details[{{ $fIdx }}][arrival_time]" value="{{ $fItem['arrival_time'] ?? '' }}" {{ $hasFlightsChecked ? '' : 'disabled' }}
                                                    placeholder="10:05 AM"
                                                    class="flight-field flight-arr-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 4: DAY-BY-DAY ITINERARY --}}
            <div data-tour-panel="itinerary" class="tour-tab-panel space-y-5 {{ $initialTab === 'itinerary' ? '' : 'hidden' }}">
                <div class="flex justify-end">
                    <button type="button" onclick="addItineraryDay()" class="px-3 py-1.5 bg-primary text-white hover:bg-blue-700 text-[11px] font-bold rounded-lg flex items-center gap-1 transition shadow-sm">
                        <i class="fa-solid fa-plus"></i> Add Day Detail
                    </button>
                </div>

                <div id="itinerary-container" class="space-y-4">
                    @foreach ($itineraries as $idx => $item)
                        <div class="itinerary-day-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3 relative" id="itinerary-day-{{ $idx }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-calendar-day text-slate-400"></i> Day <span class="day-index">{{ $loop->iteration }}</span>
                                </span>
                                <button type="button" onclick="removeItineraryDay('itinerary-day-{{ $idx }}')" class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1">
                                    <i class="fa-solid fa-trash-can"></i> Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 gap-3">
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Title <span class="text-rose-500">*</span></label>
                                    <input type="text" name="itinerary[{{ $idx }}][title]" value="{{ $item['title'] ?? '' }}" required
                                        placeholder="e.g. Day {{ $loop->iteration }}: Arrival &amp; Hotel Transfer"
                                        class="itinerary-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Activities &amp; Description <span class="text-rose-500">*</span></label>
                                    <textarea name="itinerary[{{ $idx }}][content]" required rows="3" placeholder="Describe the itinerary details for this day..."
                                        class="itinerary-content-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">{{ $item['content'] ?? '' }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Fixed Input: Important Note -->
                <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-4 space-y-2">
                    <label for="important_note" class="flex items-center gap-1.5 text-xs font-bold text-amber-900">
                        <i class="fa-solid fa-circle-exclamation text-amber-600"></i> Important Note
                    </label>
                    <textarea name="important_note" id="important_note" rows="3"
                        placeholder="e.g. Carry valid government photo ID, warm clothing recommended, timings subject to weather..."
                        class="w-full px-3 py-2 border border-amber-200 rounded-lg text-xs text-slate-700 outline-none focus:ring-2 focus:ring-amber-400/30 focus:border-amber-400 transition bg-white">{{ old('important_note', $tour->important_note ?? '') }}</textarea>
                    @error('important_note') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- TAB 5: PHOTO GALLERY --}}
            <div data-tour-panel="gallery" class="tour-tab-panel space-y-5 {{ $initialTab === 'gallery' ? '' : 'hidden' }}">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Upload New Local Files -->
                        <div class="border-2 border-dashed border-slate-200 hover:border-primary/50 transition rounded-xl p-6 bg-slate-50/50 text-center relative cursor-pointer flex flex-col items-center justify-center">
                            <input type="file" name="image_files[]" id="image-files-input" multiple accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="handleFileSelect(this)">
                            <div class="space-y-1 pointer-events-none">
                                <i class="fa-solid fa-cloud-arrow-up text-3xl text-slate-400"></i>
                                <p class="text-xs font-bold text-slate-700">Upload New Files</p>
                                <p class="text-[10px] text-slate-400">Drag &amp; drop or click to choose JPEG, PNG, WEBP files.</p>
                            </div>
                        </div>

                        <!-- Choose Already Uploaded Files on Server -->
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
                                     id="preview-url-{{ $idx }}"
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

                    {{-- Tour Brochure PDF Upload --}}
                    @php
                        $savedBrochurePath = $isEdit ? ($tour->brochure_pdf ?? null) : null;
                        $savedBrochureName = $savedBrochurePath ? basename($savedBrochurePath) : '';
                        $savedBrochureUrl = $savedBrochurePath ? asset('storage/' . ltrim($savedBrochurePath, '/')) : '';
                    @endphp
                    <div class="pt-5 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <label for="brochure-pdf-input" class="block text-xs font-bold text-slate-700">Tour Brochure (PDF)</label>
                                <p class="text-[10px] text-slate-400">Upload a downloadable PDF brochure. Visitors can download it on the frontend after submitting the lead form and verifying email &amp; phone OTP.</p>
                            </div>
                        </div>

                        <input type="hidden" name="remove_brochure_pdf" id="remove-brochure-pdf-input" value="0">

                        <div class="border-2 border-dashed border-slate-200 hover:border-primary/50 transition rounded-xl p-5 bg-slate-50/50 text-center relative cursor-pointer">
                            <input type="file" name="brochure_pdf_file" id="brochure-pdf-input" accept="application/pdf,.pdf" class="absolute inset-0 opacity-0 cursor-pointer" onchange="handleBrochurePdfSelect(this)">
                            <div class="space-y-1 pointer-events-none">
                                <i class="fa-regular fa-file-pdf text-2xl text-rose-500"></i>
                                <p class="text-xs font-bold text-slate-700">Upload Brochure PDF</p>
                                <p class="text-[10px] text-slate-400">PDF up to 20 MB</p>
                            </div>
                        </div>
                        @error('brochure_pdf_file') <p class="text-rose-500 text-[10px]">{{ $message }}</p> @enderror

                        <div id="brochure-pdf-status-card" class="{{ $savedBrochureName ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-white">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-file-pdf text-sm"></i>
                                </div>
                                <div class="min-w-0">
                                    <p id="brochure-pdf-filename" class="text-xs font-bold text-slate-800 truncate">{{ $savedBrochureName }}</p>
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

            {{-- TAB 6: SEO META TAGS --}}
            <div data-tour-panel="seo" class="tour-tab-panel space-y-5 {{ $initialTab === 'seo' ? '' : 'hidden' }}">
                @include('admin.partials.seo-tab', [
                    'model' => $tour ?? null,
                    'titleFieldId' => 'title',
                    'defaultTitle' => ($tour->title ?? 'Tour Package') . ' - Travel Shravel',
                    'defaultCanonicalUrl' => !empty($tour?->slug) ? url('/tours/' . $tour->slug) : url('/tours'),
                ])
            </div>

            {{-- TAB 7: PREVIEW & PUBLISH --}}
            <div data-tour-panel="preview" class="tour-tab-panel space-y-5 {{ $initialTab === 'preview' ? '' : 'hidden' }}">
                <!-- Top Breadcrumb & Title Header -->
                <div class="pb-4 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2 mb-2.5">
                        <span id="preview-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                        <span id="preview-featured-badge" class="hidden px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">Featured</span>
                        <span id="preview-type-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-primary border border-blue-100">Tour Package</span>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                        <div>
                            <h2 id="preview-title" class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight">Untitled Tour Package</h2>
                            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-location-dot text-primary"></i>
                                <span id="preview-location-full">Location not specified</span>
                            </p>
                        </div>
                        <div class="bg-blue-50/70 border border-blue-100 rounded-xl px-4 py-2.5 text-left md:text-right shrink-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Starting Price</span>
                            <span id="preview-price" class="text-xl font-extrabold text-primary">₹0.00</span>
                        </div>
                    </div>
                </div>

                <!-- Cover Photo & Gallery Strip -->
                <div class="relative rounded-2xl overflow-hidden h-56 sm:h-72 bg-slate-100 border border-slate-200">
                    <img id="preview-cover-img" src="https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=1200&q=80" alt="Tour Cover Preview" class="w-full h-full object-cover">
                    <div id="preview-cover-badge" class="absolute top-3 left-3 bg-slate-900/70 backdrop-blur-sm text-white text-[10px] font-semibold px-3 py-1 rounded-full">
                        Primary Cover Preview
                    </div>
                </div>

                <div id="preview-thumbs" class="hidden grid grid-cols-4 sm:grid-cols-6 gap-2"></div>

                <!-- Quick Stats -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Duration</span>
                        <span id="preview-duration" class="text-xs font-bold text-slate-800 mt-0.5 block">1 Day</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Group Size</span>
                        <span id="preview-group-size" class="text-xs font-bold text-slate-800 mt-0.5 block">Custom Group</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Tour Type</span>
                        <span id="preview-tour-type" class="text-xs font-bold text-slate-800 mt-0.5 block">Custom Tour</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Languages</span>
                        <span id="preview-languages" class="text-xs font-bold text-slate-800 mt-0.5 block">English, Hindi</span>
                    </div>
                </div>

                <!-- Pricing Overview (from Pricing Tab) -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Pricing Summary</h5>
                        <button type="button" onclick="goToTourTab('pricing')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Pricing</button>
                    </div>
                    <div id="preview-pricing-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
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

                <!-- Availability Overview -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Calendar Availability</h5>
                        <button type="button" onclick="goToTourTab('availability')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Availability</button>
                    </div>
                    <div id="preview-availability-summary" class="text-xs text-slate-600 bg-slate-50 p-3 rounded-xl border border-slate-200/70">Unavailable by default until per-date amounts are entered.</div>
                </div>

                <!-- Description -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Overview</h5>
                        <button type="button" onclick="goToTourTab('general')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Info</button>
                    </div>
                    <div id="preview-description" class="text-xs text-slate-600 leading-relaxed [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline">No description entered yet.</div>
                </div>

                <!-- Highlights, Inclusions, Exclusions -->
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <!-- Highlights (Full Width Row) -->
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                        <div class="flex items-center justify-between mb-2.5">
                            <h5 class="text-xs font-bold text-primary uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-sparkles"></i> Highlights
                            </h5>
                            <button type="button" onclick="goToTourTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                        </div>
                        <ul id="preview-highlights" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs text-slate-600"></ul>
                    </div>

                    <!-- Inclusions & Exclusions (Side-by-Side Row) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                            <div class="flex items-center justify-between mb-2.5">
                                <h5 class="text-xs font-bold text-emerald-600 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check"></i> Inclusions
                                </h5>
                                <button type="button" onclick="goToTourTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                            </div>
                            <ul id="preview-inclusions" class="space-y-1.5 text-xs text-slate-600"></ul>
                        </div>
                        <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                            <div class="flex items-center justify-between mb-2.5">
                                <h5 class="text-xs font-bold text-rose-600 uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-xmark"></i> Exclusions
                                </h5>
                                <button type="button" onclick="goToTourTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                            </div>
                            <ul id="preview-exclusions" class="space-y-1.5 text-xs text-slate-600"></ul>
                        </div>
                    </div>

                    <!-- Flights Preview -->
                    <div id="preview-flights-wrap" class="hidden bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                        <div class="flex items-center justify-between mb-2.5">
                            <h5 class="text-xs font-bold text-primary uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-plane-departure"></i> Flights Included
                            </h5>
                            <button type="button" onclick="goToTourTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                        </div>
                        <div id="preview-flights-list" class="grid grid-cols-1 md:grid-cols-2 gap-2.5 text-xs text-slate-600"></div>
                    </div>

                    <!-- Early Booking Preview -->
                    <div id="preview-early-booking-wrap" class="hidden bg-slate-50/70 p-4 rounded-xl border border-slate-200/70 flex items-center justify-between gap-3">
                        <div>
                            <h5 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-calendar-day text-primary"></i> Early Booking
                            </h5>
                            <p id="preview-early-booking-text" class="text-xs text-slate-600 mt-1"></p>
                        </div>
                        <button type="button" onclick="goToTourTab('general')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                    </div>

                    <!-- Brochure PDF Preview -->
                    <div id="preview-brochure-wrap" class="hidden bg-slate-50/70 p-4 rounded-xl border border-slate-200/70 flex items-center justify-between gap-3">
                        <div>
                            <h5 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-file-pdf text-rose-500"></i> Tour Brochure (PDF)
                            </h5>
                            <p id="preview-brochure-name" class="text-xs text-slate-600 mt-1"></p>
                        </div>
                        <button type="button" onclick="goToTourTab('gallery')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                    </div>
                </div>

                <!-- Itinerary -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Day-by-Day Itinerary</h5>
                        <button type="button" onclick="goToTourTab('itinerary')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Itinerary</button>
                    </div>
                    <div id="preview-itinerary" class="space-y-2.5"></div>
                    <div id="preview-important-note-wrap" class="hidden mt-3 p-3.5 rounded-xl bg-amber-50 border border-amber-200">
                        <p class="text-[11px] font-bold text-amber-900 uppercase tracking-wider flex items-center gap-1.5 mb-1">
                            <i class="fa-solid fa-circle-exclamation text-amber-600"></i> Important Note
                        </p>
                        <p id="preview-important-note" class="text-xs text-amber-900/90 leading-relaxed whitespace-pre-line"></p>
                    </div>
                </div>

                <!-- Location Map -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Tour's Location Map</h5>
                        <button type="button" onclick="goToTourTab('location')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Location</button>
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
                <a href="{{ route('admin.tours.index') }}" class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition text-center">
                    Cancel
                </a>

                <button type="submit" id="tour-save-btn"
                    class="py-2.5 px-7 bg-primary hover:bg-blue-700 active:scale-95 text-white rounded-lg text-xs font-semibold shadow-md transition inline-flex items-center justify-center gap-2 cursor-pointer">
                    <i id="tour-save-icon" class="fa-solid fa-check text-[11px]"></i>
                    <span id="tour-save-label">Save</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Server Media Picker Modal -->
<div id="server-media-modal" class="hidden fixed inset-0 z-[1000] bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-folder-open text-primary"></i> Choose Uploaded Files from Server
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Select one or more previously uploaded images to include in this tour's gallery.</p>
            </div>
            <button type="button" onclick="closeServerMediaModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" id="server-media-search" oninput="renderServerMediaGrid()" placeholder="Filter by filename or folder (e.g. tours, hotels)..."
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
    const tourTabsOrder = ['general', 'location', 'pricing', 'availability', 'features', 'itinerary', 'gallery', 'seo', 'preview'];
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
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function goToTourTab(tabKey) {
        if (!tourTabsOrder.includes(tabKey)) return;
        currentTourTab = tabKey;

        const activeTabInput = document.getElementById('tour-active-tab-input');
        if (activeTabInput) activeTabInput.value = tabKey;

        const activeTabClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t', 'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'];
        const inactiveTabClasses = ['text-slate-500', 'font-semibold', 'border-transparent', 'hover:text-slate-800', 'hover:bg-slate-100/70'];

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
        } else if (tabKey === 'preview') {
            renderTourPreview();
        }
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
        return /^https?:\/\/(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)\/maps\/embed/i.test(url)
            || /^https?:\/\/(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)\/maps\?.*output=embed/i.test(url);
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
                body: JSON.stringify({ url: shortUrl }),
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
        const loc = document.getElementById('location')?.value.trim() || '';
        const city = document.getElementById('city')?.value.trim() || '';
        const state = document.getElementById('state')?.value.trim() || '';
        const country = document.getElementById('country')?.value.trim() || '';

        const queryParts = [loc, city, state, country].filter(Boolean);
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
                return { src: converted, mode: 'custom' };
            }

            try {
                const host = new URL(extracted).hostname.toLowerCase();
                if (host === 'maps.app.goo.gl' || host === 'goo.gl') {
                    if (Object.prototype.hasOwnProperty.call(resolvedShortMapCache, extracted)) {
                        if (resolvedShortMapCache[extracted]) {
                            return { src: resolvedShortMapCache[extracted], mode: 'custom' };
                        }
                        const fallback = buildLocationFallbackMapUrl();
                        return { src: fallback, mode: fallback ? 'fallback_warning' : 'unembeddable' };
                    }
                    resolveShortMapUrl(extracted);
                    const fallback = buildLocationFallbackMapUrl();
                    return { src: fallback, mode: 'resolving' };
                }
            } catch (e) {
                // Ignore invalid URL while typing
            }

            const fallback = buildLocationFallbackMapUrl();
            return { src: fallback, mode: fallback ? 'fallback_warning' : 'unembeddable' };
        }

        const fallback = buildLocationFallbackMapUrl();
        return fallback ? { src: fallback, mode: 'auto' } : { src: '', mode: 'empty' };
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
        applyMapIframe('preview-map-iframe', 'preview-map-empty');
    }

    let tourToastTimer = null;
    function showTourToast(message, type = 'success', title = null) {
        const toast = document.getElementById('tour-toast');
        const iconWrap = document.getElementById('tour-toast-icon');
        const titleEl = document.getElementById('tour-toast-title');
        const msgEl = document.getElementById('tour-toast-message');
        if (!toast || !iconWrap || !titleEl || !msgEl) return;

        const isError = type === 'error';
        iconWrap.className = isError
            ? 'w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0'
            : 'w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0';
        iconWrap.innerHTML = isError
            ? '<i class="fa-solid fa-circle-exclamation text-base"></i>'
            : '<i class="fa-solid fa-circle-check text-base"></i>';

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
            const cards = Array.from(panel.querySelectorAll('.itinerary-day-card'));
            for (const card of cards) {
                const titleInput = card.querySelector('.itinerary-title-input');
                const contentInput = card.querySelector('.itinerary-content-input');
                const hasTitle = (titleInput?.value || '').trim() !== '';
                const hasContent = (contentInput?.value || '').trim() !== '';
                if (hasTitle && !hasContent) {
                    goToTourTab('itinerary');
                    contentInput.focus();
                    contentInput.reportValidity();
                    return false;
                }
                if (!hasTitle && hasContent) {
                    goToTourTab('itinerary');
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
        return true;
    }

    function resolveErrorTab(fieldName) {
        if (['location', 'city', 'state', 'country', 'map_url'].includes(fieldName)) return 'location';
        if (fieldName.startsWith('pricing_settings')) return 'pricing';
        if (fieldName === 'availability_json' || fieldName.startsWith('availability')) return 'availability';
        if (fieldName.startsWith('highlights') || fieldName.startsWith('inclusions') || fieldName.startsWith('exclusions') || fieldName === 'has_flights' || fieldName.startsWith('flight_details')) return 'features';
        if (fieldName.startsWith('itinerary') || fieldName === 'important_note') return 'itinerary';
        if (fieldName.startsWith('images') || fieldName.startsWith('image_files') || fieldName === 'primary_image' || fieldName === 'brochure_pdf_file') return 'gallery';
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

    function removeSavedBrochurePdf() {
        const input = document.getElementById('brochure-pdf-input');
        const removeInput = document.getElementById('remove-brochure-pdf-input');
        const card = document.getElementById('brochure-pdf-status-card');
        const nameEl = document.getElementById('brochure-pdf-filename');
        const linkEl = document.getElementById('brochure-pdf-view-link');
        if (input) input.value = '';
        if (removeInput) removeInput.value = '1';
        if (nameEl) nameEl.textContent = '';
        if (linkEl) { linkEl.href = '#'; linkEl.classList.add('hidden'); }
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
            if (linkEl && pdfUrl) { linkEl.href = pdfUrl; linkEl.classList.remove('hidden'); }
            if (card) card.classList.remove('hidden');
        } else {
            if (nameEl) nameEl.textContent = '';
            if (linkEl) { linkEl.href = '#'; linkEl.classList.add('hidden'); }
            if (card) card.classList.add('hidden');
        }
    }

    function renderTourPreview() {
        const title = document.getElementById('title')?.value.trim() || '';
        const pricingModeVal = document.getElementById('pricing_price_type')?.value || 'by_person';
        const fixedPriceRaw = document.getElementById('pricing_fixed_price')?.value || '';
        const adultPriceRaw = document.getElementById('pricing_adult_price')?.value || '';
        const priceVal = parseFloat(pricingModeVal === 'fixed' ? (fixedPriceRaw || '0') : (adultPriceRaw || '0')) || 0;
        const tourType = getSelectedTourTypes().join(', ');
        const days = parseInt(document.getElementById('duration_days')?.value || '0', 10) || 0;
        const nights = parseInt(document.getElementById('duration_nights')?.value || '0', 10) || 0;
        const minGroupSize = document.getElementById('min_group_size')?.value.trim() || '';
        const groupSize = document.getElementById('group_size')?.value.trim() || '';
        const languages = document.getElementById('languages')?.value.trim() || 'English, Hindi';
        const isActive = document.getElementById('is_active')?.checked ?? true;
        const isFeatured = document.getElementById('is_featured')?.checked ?? false;
        const description = document.getElementById('description')?.value.trim() || '';

        const loc = document.getElementById('location')?.value.trim() || '';
        const city = document.getElementById('city')?.value.trim() || '';
        const state = document.getElementById('state')?.value.trim() || '';
        const country = document.getElementById('country')?.value.trim() || '';

        // Status badge
        const statusBadge = document.getElementById('preview-status-badge');
        if (statusBadge) {
            if (isActive) {
                statusBadge.textContent = 'Active';
                statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200';
            } else {
                statusBadge.textContent = 'Draft (Inactive)';
                statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200';
            }
        }

        document.getElementById('preview-featured-badge').classList.toggle('hidden', !isFeatured);
        document.getElementById('preview-type-badge').textContent = tourType || 'Tour Package';
        document.getElementById('preview-title').textContent = title || 'Untitled Tour Package';
        document.getElementById('preview-price').textContent = '₹' + priceVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const locationParts = [loc, city, state, country].filter(Boolean);
        document.getElementById('preview-location-full').textContent = locationParts.length ? locationParts.join(' • ') : 'Location not specified';

        let durationText = 'Custom';
        if (days > 0 && nights > 0) durationText = `${days} Days / ${nights} Nights`;
        else if (days > 0) durationText = `${days} ${days === 1 ? 'Day' : 'Days'}`;
        else if (nights > 0) durationText = `${nights} ${nights === 1 ? 'Night' : 'Nights'}`;

        document.getElementById('preview-duration').textContent = durationText;
        let groupSizeText = 'Custom Group';
        if (minGroupSize && groupSize) groupSizeText = `${minGroupSize} – ${groupSize} People`;
        else if (minGroupSize) groupSizeText = `Min ${minGroupSize} People`;
        else if (groupSize) groupSizeText = `Max ${groupSize} People`;
        document.getElementById('preview-group-size').textContent = groupSizeText;
        document.getElementById('preview-tour-type').textContent = tourType || 'Custom Tour';
        document.getElementById('preview-languages').textContent = languages || 'English, Hindi';

        // Pricing summary in Preview tab
        const pricingMode = document.getElementById('pricing_price_type')?.value || 'by_person';
        const fixedPriceVal = document.getElementById('pricing_fixed_price')?.value || '';
        const adultPriceVal = document.getElementById('pricing_adult_price')?.value || '';
        const child2to5Val = document.getElementById('pricing_child_2_5_price')?.value || '';
        const child6to11Val = document.getElementById('pricing_child_6_11_price')?.value || '';
        const infantPriceVal = document.getElementById('pricing_infant_price')?.value || '';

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
                : 'Unavailable by default until per-date amounts are entered.';
        }

        const previewDescEl = document.getElementById('preview-description');
        if (!description) {
            previewDescEl.innerHTML = '<span class="text-slate-400 italic">No description entered yet.</span>';
        } else if (/<[a-z][\s\S]*>/i.test(description)) {
            previewDescEl.innerHTML = sanitizeEditorHtml(description);
        } else {
            previewDescEl.innerHTML = escapeHtml(description).replace(/\n/g, '<br>');
        }

        syncAllFeatureEditors();

        // Lists: Highlights, Inclusions, Exclusions
        function fillPreviewList(inputSelector, targetId, iconHtml, emptyMsg) {
            const values = Array.from(document.querySelectorAll(inputSelector))
                .map(el => el.value.trim())
                .filter(Boolean);
            const target = document.getElementById(targetId);
            if (!values.length) {
                target.innerHTML = `<li class="text-slate-400 italic">${emptyMsg}</li>`;
                return;
            }
            target.innerHTML = values.map(v => `<li class="flex items-start gap-2">${iconHtml}<span>${sanitizeInlineHtml(v)}</span></li>`).join('');
        }

        fillPreviewList('#highlights-hidden-inputs input', 'preview-highlights', '<i class="fa-solid fa-check text-primary mt-0.5 text-[10px]"></i>', 'No highlights added.');
        fillPreviewList('#inclusions-hidden-inputs input', 'preview-inclusions', '<i class="fa-solid fa-plus text-emerald-500 mt-0.5 text-[10px]"></i>', 'No inclusions added.');
        fillPreviewList('#exclusions-hidden-inputs input', 'preview-exclusions', '<i class="fa-solid fa-minus text-rose-500 mt-0.5 text-[10px]"></i>', 'No exclusions added.');

        // Flights Preview
        const hasFlights = Boolean(document.getElementById('has_flights')?.checked);
        const flightsWrap = document.getElementById('preview-flights-wrap');
        const flightsListEl = document.getElementById('preview-flights-list');
        if (flightsWrap && flightsListEl) {
            flightsWrap.classList.toggle('hidden', !hasFlights);
            if (hasFlights) {
                const cards = Array.from(document.querySelectorAll('#tour-flights-container .tour-flight-card')).map(card => ({
                    airline: card.querySelector('.flight-airline-input')?.value.trim() || '',
                    flightNumber: card.querySelector('.flight-number-input')?.value.trim() || '',
                    from: card.querySelector('.flight-from-input')?.value.trim() || '',
                    to: card.querySelector('.flight-to-input')?.value.trim() || '',
                    departure: card.querySelector('.flight-dep-input')?.value.trim() || '',
                    arrival: card.querySelector('.flight-arr-input')?.value.trim() || '',
                    baggage: card.querySelector('.flight-baggage-input')?.value.trim() || '',
                })).filter(f => f.airline || f.flightNumber || f.from || f.to || f.departure || f.arrival || f.baggage);

                if (!cards.length) {
                    flightsListEl.innerHTML = '<p class="text-slate-400 italic col-span-full">Flights enabled (no flight segments filled yet).</p>';
                } else {
                    flightsListEl.innerHTML = cards.map(f => {
                        const routeText = [f.from, f.to].filter(Boolean).join(' → ');
                        const timeText = [f.departure, f.arrival].filter(Boolean).join(' – ');
                        const titleText = [f.airline, f.flightNumber].filter(Boolean).join(' • ') || 'Flight Segment';
                        return `
                            <div class="bg-white border border-slate-200/80 rounded-lg p-3 space-y-1">
                                <p class="font-bold text-slate-800 text-xs">${escapeHtml(titleText)}</p>
                                ${routeText ? `<p class="text-[11px] text-slate-600">${escapeHtml(routeText)}</p>` : ''}
                                ${timeText ? `<p class="text-[10px] text-slate-400">${escapeHtml(timeText)}</p>` : ''}
                                ${f.baggage ? `<p class="text-[10px] text-primary font-semibold">${escapeHtml(f.baggage)}</p>` : ''}
                            </div>
                        `;
                    }).join('');
                }
            }
        }

        // Early Booking Preview
        const earlyBookingVal = document.getElementById('early_booking_days')?.value || '';
        const earlyBookingWrap = document.getElementById('preview-early-booking-wrap');
        const earlyBookingText = document.getElementById('preview-early-booking-text');
        if (earlyBookingWrap && earlyBookingText) {
            const ebDays = parseInt(earlyBookingVal, 10);
            if (earlyBookingVal !== '' && Number.isFinite(ebDays) && ebDays > 0) {
                earlyBookingText.textContent = `Minimum ${ebDays} ${ebDays === 1 ? 'day' : 'days'} advance booking required.`;
                earlyBookingWrap.classList.remove('hidden');
            } else {
                earlyBookingWrap.classList.add('hidden');
            }
        }

        const brochureWrap = document.getElementById('preview-brochure-wrap');
        const brochureName = document.getElementById('preview-brochure-name');
        const currentPdfName = document.getElementById('brochure-pdf-filename')?.textContent.trim() || '';
        if (brochureWrap && brochureName) {
            if (currentPdfName) {
                brochureName.textContent = currentPdfName;
                brochureWrap.classList.remove('hidden');
            } else {
                brochureWrap.classList.add('hidden');
            }
        }

        // Itinerary
        const dayCards = Array.from(document.querySelectorAll('#itinerary-container .itinerary-day-card'));
        const itineraryTarget = document.getElementById('preview-itinerary');
        const filledDays = dayCards.map(function(card, i) {
            return {
                day: i + 1,
                title: card.querySelector('.itinerary-title-input')?.value.trim() || '',
                content: card.querySelector('.itinerary-content-input')?.value.trim() || ''
            };
        }).filter(d => d.title || d.content);

        if (!filledDays.length) {
            itineraryTarget.innerHTML = '<p class="text-xs text-slate-400 italic">No itinerary days added yet.</p>';
        } else {
            itineraryTarget.innerHTML = filledDays.map(function(d, idx) {
                const rawTitle = d.title || 'Untitled Day';
                const dayPrefixMatch = rawTitle.match(/^(day\s*\d+)\s*[:\-–]?\s*(.*)$/i);
                const dayLabel = dayPrefixMatch ? `${dayPrefixMatch[1].replace(/\s+/g, ' ')}:` : `Day ${d.day}:`;
                const titleOnly = dayPrefixMatch ? (dayPrefixMatch[2] || '') : rawTitle;
                return `
                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden">
                        <button type="button"
                            onclick="togglePreviewItineraryDay(${idx})"
                            aria-expanded="false"
                            aria-controls="preview-itinerary-body-${idx}"
                            id="preview-itinerary-btn-${idx}"
                            class="w-full px-3.5 py-3 flex items-center justify-between gap-3 text-left hover:bg-slate-100/70 transition cursor-pointer">
                            <h6 class="text-xs truncate min-w-0">
                                <span class="font-bold text-slate-900">${escapeHtml(dayLabel)}</span>${titleOnly ? ` <span class="font-normal text-slate-600">${escapeHtml(titleOnly)}</span>` : ''}
                            </h6>
                            <i id="preview-itinerary-chevron-${idx}" class="fa-solid fa-chevron-down text-[11px] text-slate-400 transition-transform duration-200 shrink-0"></i>
                        </button>
                        <div id="preview-itinerary-body-${idx}" class="hidden px-3.5 pb-3.5 pt-2 border-t border-slate-200/70 bg-white">
                            <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">${escapeHtml(d.content)}</p>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Important Note
        const importantNoteVal = document.getElementById('important_note')?.value.trim() || '';
        const importantNoteWrap = document.getElementById('preview-important-note-wrap');
        const importantNoteEl = document.getElementById('preview-important-note');
        if (importantNoteWrap && importantNoteEl) {
            if (importantNoteVal) {
                importantNoteEl.textContent = importantNoteVal;
                importantNoteWrap.classList.remove('hidden');
            } else {
                importantNoteEl.textContent = '';
                importantNoteWrap.classList.add('hidden');
            }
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
            coverImgEl.src = 'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=1200&q=80';
            coverBadgeEl.textContent = 'Default Placeholder (No Photos Added Yet)';
            thumbsEl.classList.add('hidden');
            thumbsEl.innerHTML = '';
        }

        updateMapPreviews();
    }

    function togglePreviewItineraryDay(idx) {
        const body = document.getElementById(`preview-itinerary-body-${idx}`);
        const chevron = document.getElementById(`preview-itinerary-chevron-${idx}`);
        const btn = document.getElementById(`preview-itinerary-btn-${idx}`);
        if (!body) return;

        const isHidden = body.classList.contains('hidden');
        body.classList.toggle('hidden', !isHidden);
        if (chevron) chevron.classList.toggle('rotate-180', isHidden);
        if (btn) btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    }

    function removeElement(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function addItineraryDay() {
        const container = document.getElementById('itinerary-container');
        const idIndex = itineraryDayCounter++;
        const rowId = `itinerary-day-${idIndex}`;
        const html = `
            <div class="itinerary-day-card bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3 relative" id="${rowId}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-calendar-day text-slate-400"></i> Day <span class="day-index">1</span>
                    </span>
                    <button type="button" onclick="removeItineraryDay('${rowId}')" class="text-rose-500 hover:text-rose-700 text-xs font-semibold flex items-center gap-1">
                        <i class="fa-solid fa-trash-can"></i> Remove
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="itinerary[${idIndex}][title]" required placeholder="e.g. Day ${idIndex + 1}: Sightseeing"
                            class="itinerary-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-slate-500 mb-1">Day Activities &amp; Description <span class="text-rose-500">*</span></label>
                        <textarea name="itinerary[${idIndex}][content]" required rows="3" placeholder="Describe the itinerary details for this day..."
                            class="itinerary-content-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white"></textarea>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        reindexDays();
    }

    function removeItineraryDay(id) {
        removeElement(id);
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

    function removeTourFlight(cardId) {
        const el = document.getElementById(cardId);
        if (el) el.remove();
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
                return f.name === file.name && f.size === file.size && f.lastModified === file.lastModified;
            });
            if (!isDup) {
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
                starIcon.className = isMatch ? 'fa-solid fa-star text-amber-400' : 'fa-solid fa-star text-slate-400 hover:text-amber-400';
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
                chip.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 text-primary border border-blue-200 text-[11px] font-semibold';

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

        if (typeof renderTourPreview === 'function') {
            renderTourPreview();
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
                                const val = attr.value.trim();
                                if (!/^https?:\/\//i.test(val) && !val.startsWith('/')) {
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
        const countEl = document.getElementById(`${key}-item-count`);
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

        if (countEl) {
            countEl.textContent = `${items.length} ${items.length === 1 ? 'item' : 'items'}`;
        }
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

            const existingItems = Array.from(hiddenWrap.querySelectorAll('input')).map(el => el.value).filter(v => v.trim() !== '');
            const ul = document.createElement('ul');
            if (existingItems.length > 0) {
                existingItems.forEach(function(itemHtml) {
                    const li = document.createElement('li');
                    li.innerHTML = /<[a-z][\s\S]*>/i.test(itemHtml) ? sanitizeInlineHtml(itemHtml) : escapeHtml(itemHtml);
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
                        const node = sel.anchorNode.nodeType === Node.TEXT_NODE ? sel.anchorNode.parentElement : sel.anchorNode;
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
                        lines = Array.from(blocks).map(b => sanitizeInlineHtml(b.innerHTML)).filter(Boolean);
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

    const masterDestinationsData = @json($masterDestinations);
    const initialTourCity = @json($selectedCity);
    const initialTourLocation = @json($selectedLocation);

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

        refreshCityAndLocationOptions(initialTourCity, initialTourLocation);

        countrySelect.addEventListener('change', function() {
            refreshCityAndLocationOptions('', '');
        });

        citySelect.addEventListener('change', function() {
            refreshLocationOptions('');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        initDescriptionEditor();
        initFeatureListEditors();
        initMasterLocationDropdowns();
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
        ['map_url', 'location', 'city', 'state', 'country'].forEach(function(fieldId) {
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

                const tabsToValidate = currentTourTab === 'preview'
                    ? ['general', 'location', 'itinerary']
                    : [currentTourTab];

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
                            const firstMessage = data.errors[firstField]?.[0] || 'Please check your input.';
                            if (firstField) {
                                goToTourTab(resolveErrorTab(firstField));
                            }
                            showTourToast(firstMessage, 'error');
                        } else {
                            showTourToast(data.message || 'Unable to save right now. Please try again.', 'error', 'Save Failed');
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
                            syncSavedBrochurePdf(data.tour.brochure_pdf_name || '', data.tour.brochure_pdf_url || '');
                        }
                        if (data.tour.availability) {
                            window.syncSavedAvailability?.(data.tour.availability);
                        }
                        if (data.tour.seo) {
                            window.syncSavedSeoImages?.(data.tour.seo);
                        }
                    }

                    showTourToast(data.message || 'Saved successfully!', 'success');

                    if (data.tour?.edit_url && currentTourTab !== 'preview') {
                        window.history.replaceState(null, '', `${data.tour.edit_url}?tab=${encodeURIComponent(currentTourTab)}`);
                    }

                    if (data.redirect_url) {
                        setTimeout(function() {
                            window.location.href = data.redirect_url;
                        }, 1000);
                    }
                } catch (err) {
                    showTourToast('Network error while saving. Please try again.', 'error', 'Save Failed');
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
