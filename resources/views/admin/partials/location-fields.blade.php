@php
    $model = $model ?? null;
    $cityRequired = (bool) ($cityRequired ?? true);
    $includeAddress = (bool) ($includeAddress ?? false);
    $mapUrlPlaceholder = $mapUrlPlaceholder ?? 'Paste Google Maps embed URL (https://www.google.com/maps/embed?...) or Google Maps share link';
    $mapEmptyText = $mapEmptyText ?? 'Select a Location / Destination or paste a Google Maps Embed URL above to preview the map.';
    $onChangeCallback = $onChangeCallback ?? '';

    $selectedLocations = \App\Models\MasterDataItem::parseLocations(old('location', $model->location ?? ''));
    $selectedCity = trim((string) old('city', $model->city ?? ''));
    $selectedCountry = trim((string) old('country', $model->country ?? ''));

    $masterDestinations = \App\Models\MasterDataItem::activeDestinations(false);
    $masterCountries = array_values(array_unique(array_filter(array_map(fn ($d) => $d['country'], $masterDestinations))));
    sort($masterCountries, SORT_NATURAL | SORT_FLAG_CASE);

    $hasSelectedCountry = $selectedCountry !== '' && collect($masterCountries)->contains(
        fn ($c) => mb_strtolower($c) === mb_strtolower($selectedCountry)
    );
    if (!$hasSelectedCountry) {
        $selectedCountry = count($masterCountries) === 1 ? $masterCountries[0] : '';
    }
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    {{-- Country (from Destinations module) --}}
    <div>
        <label for="country" class="block text-xs font-semibold text-slate-600 mb-1">Country <span class="text-rose-500">*</span></label>
        <select name="country" id="country" required
            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
            <option value="">{{ empty($masterCountries) ? 'No countries in Destinations module' : 'Select Country' }}</option>
            @foreach ($masterCountries as $countryOpt)
                @php
                    $isCountrySelected = $selectedCountry !== '' && mb_strtolower($countryOpt) === mb_strtolower($selectedCountry);
                @endphp
                <option value="{{ $countryOpt }}" {{ $isCountrySelected ? 'selected' : '' }}>{{ $countryOpt }}</option>
            @endforeach
        </select>
        @error('country') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Destination (city in Destinations module) --}}
    <div>
        <label for="city" class="block text-xs font-semibold text-slate-600 mb-1">
            Destination @if($cityRequired)<span class="text-rose-500">*</span>@endif
        </label>
        <select name="city" id="city" {{ $cityRequired ? 'required' : '' }}
            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
            <option value="">Select Destination</option>
        </select>
        @error('city') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Location (Multi-Select from Destinations module) --}}
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">
            Location <span class="text-rose-500">*</span>
        </label>
        <input type="hidden" name="location_submitted" value="1">
        <div class="relative" id="location-multi-wrap">
            <div id="location-multi-trigger"
                onclick="toggleLocationDropdown()"
                tabindex="0"
                role="button"
                aria-haspopup="listbox"
                aria-expanded="false"
                onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggleLocationDropdown(); }"
                class="w-full min-h-[38px] px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer flex items-center justify-between gap-2">
                <div id="location-chips-container" class="flex flex-wrap items-center gap-1.5 flex-1 min-w-0">
                    <span class="text-slate-400">Select Destination first</span>
                </div>
                <i id="location-chevron" class="fa-solid fa-chevron-down text-[10px] text-slate-400 shrink-0 transition-transform duration-150"></i>
            </div>

            <div id="location-multi-menu" class="hidden absolute z-30 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
                <div id="location-multi-toolbar" class="p-2 border-b border-slate-100 bg-slate-50/70 flex items-center gap-2">
                    <div class="relative flex-1">
                        <i class="fa-solid fa-magnifying-glass text-[10px] text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="location-multi-search" placeholder="Filter locations..."
                            onclick="event.stopPropagation()"
                            class="w-full pl-7 pr-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg outline-none focus:border-primary transition">
                    </div>
                    <button type="button" id="location-multi-clear-btn"
                        onclick="event.stopPropagation(); clearSelectedLocations()"
                        class="hidden px-2 py-1 text-[10px] font-semibold text-rose-600 hover:bg-rose-50 rounded-md transition cursor-pointer shrink-0">
                        Clear
                    </button>
                </div>
                <div id="location-multi-options" class="max-h-56 overflow-y-auto p-1.5 space-y-0.5"></div>
            </div>
        </div>
        @error('location') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
        @error('location.*') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Google Maps Embed URL (placed next to Location) --}}
    <div>
        <label for="map_url" class="block text-xs font-semibold text-slate-600 mb-1">Google Maps Embed URL</label>
        <input type="text" name="map_url" id="map_url" value="{{ old('map_url', $model->map_url ?? '') }}"
            placeholder="{{ $mapUrlPlaceholder }}"
            class="w-full min-h-[38px] px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
        @error('map_url') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
    </div>

    @if ($includeAddress)
        <div class="md:col-span-2">
            <label for="address" class="block text-xs font-semibold text-slate-600 mb-1">Full Street Address <span class="text-rose-500">*</span></label>
            <input type="text" name="address" id="address" value="{{ old('address', $model->address ?? '') }}" required placeholder="e.g. 123 Boulevard Road, Dal Lake"
                class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
            @error('address') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
        </div>
    @endif

    {{-- Map Preview --}}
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
                <span>{{ $mapEmptyText }}</span>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const masterDestinationsData = @json($masterDestinations);
    const initialLocationCity = @json($selectedCity);
    const initialSelectedLocations = @json($selectedLocations);
    const locationPreviewCallbackName = @json($onChangeCallback);
    let locationMapPreviewTimer = null;

    function populateSelectWithList(selectEl, placeholder, items, preferredValue) {
        if (!selectEl) return;
        const target = (preferredValue || '').trim();
        const targetLower = target.toLowerCase();

        selectEl.innerHTML = '';
        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = placeholder;
        selectEl.appendChild(placeholderOpt);

        items.forEach(function(item) {
            const opt = document.createElement('option');
            opt.value = item;
            opt.textContent = item;
            if (target && item.toLowerCase() === targetLower) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });
    }

    function getSelectedLocations() {
        const seen = new Set();
        const result = [];
        document.querySelectorAll('#location-multi-options .location-checkbox:checked').forEach(function(cb) {
            const val = String(cb.value || '').trim();
            if (!val) return;
            const key = val.toLowerCase();
            if (!seen.has(key)) {
                seen.add(key);
                result.push(val);
            }
        });
        return result;
    }
    window.getSelectedLocations = getSelectedLocations;

    function validateLocationSelection() {
        const trigger = document.getElementById('location-multi-trigger');
        const hasSelection = getSelectedLocations().length > 0;
        if (trigger) {
            trigger.classList.toggle('border-rose-400', !hasSelection);
            trigger.classList.toggle('ring-2', !hasSelection);
            trigger.classList.toggle('ring-rose-200', !hasSelection);
        }
        return hasSelection;
    }
    window.validateLocationSelection = validateLocationSelection;

    function toggleLocationDropdown(forceState) {
        const menu = document.getElementById('location-multi-menu');
        const trigger = document.getElementById('location-multi-trigger');
        const chevron = document.getElementById('location-chevron');
        if (!menu) return;

        const shouldOpen = forceState !== undefined ? Boolean(forceState) : menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !shouldOpen);
        if (trigger) trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        if (chevron) chevron.classList.toggle('rotate-180', shouldOpen);

        if (shouldOpen) {
            const searchInput = document.getElementById('location-multi-search');
            if (searchInput && !searchInput.classList.contains('hidden')) {
                setTimeout(() => searchInput.focus(), 10);
            }
        }
    }

    function notifyLocationSelectionChanged() {
        if (locationPreviewCallbackName && typeof window[locationPreviewCallbackName] === 'function') {
            window[locationPreviewCallbackName]();
        }
        if (typeof window.updateMapPreviews === 'function') {
            clearTimeout(locationMapPreviewTimer);
            locationMapPreviewTimer = setTimeout(window.updateMapPreviews, 200);
        }
    }

    function syncLocationMultiUi() {
        const container = document.getElementById('location-chips-container');
        const trigger = document.getElementById('location-multi-trigger');
        const clearBtn = document.getElementById('location-multi-clear-btn');
        const countryVal = document.getElementById('country')?.value.trim() || '';
        const cityVal = document.getElementById('city')?.value.trim() || '';
        if (!container) return;

        const selected = getSelectedLocations();
        container.innerHTML = '';

        if (!selected.length) {
            const ph = document.createElement('span');
            ph.className = 'text-slate-400';
            if (!countryVal) ph.textContent = 'Select Country first';
            else if (!cityVal) ph.textContent = 'Select Destination first';
            else ph.textContent = 'Select Location(s)';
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
                    removeLocationTag(val);
                });

                chip.appendChild(text);
                chip.appendChild(btn);
                container.appendChild(chip);
            });
        }

        if (clearBtn) {
            clearBtn.classList.toggle('hidden', selected.length === 0);
        }
        if (trigger && selected.length > 0) {
            trigger.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
        }

        notifyLocationSelectionChanged();
    }

    function removeLocationTag(val) {
        const targetLower = String(val || '').trim().toLowerCase();
        document.querySelectorAll('#location-multi-options .location-checkbox').forEach(function(cb) {
            if (String(cb.value || '').trim().toLowerCase() === targetLower) {
                cb.checked = false;
            }
        });
        syncLocationMultiUi();
    }

    function clearSelectedLocations() {
        document.querySelectorAll('#location-multi-options .location-checkbox').forEach(function(cb) {
            cb.checked = false;
        });
        syncLocationMultiUi();
    }

    function filterLocationCheckboxList() {
        const query = (document.getElementById('location-multi-search')?.value || '').trim().toLowerCase();
        const rows = document.querySelectorAll('#location-multi-options .location-option-row');
        let visibleCount = 0;

        rows.forEach(function(row) {
            const labelText = (row.getAttribute('data-location-label') || '').toLowerCase();
            const isMatch = !query || labelText.includes(query);
            row.classList.toggle('hidden', !isMatch);
            if (isMatch) visibleCount++;
        });

        const noMatchEl = document.getElementById('location-multi-no-match');
        if (noMatchEl) {
            noMatchEl.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        }
    }

    function refreshDestinationOptions(preferredCity, preferredLocations) {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        if (!countrySelect || !citySelect) return;

        const selectedCountry = countrySelect.value.trim().toLowerCase();
        if (!selectedCountry) {
            populateSelectWithList(citySelect, 'Select Country first', [], '');
            refreshLocationOptions([]);
            return;
        }

        const matchingDestinations = masterDestinationsData.filter(function(d) {
            return (d.country || '').trim().toLowerCase() === selectedCountry;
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
        const placeholderText = uniqueCities.length > 0 ? 'Select Destination' : 'No destinations in Destinations module';
        populateSelectWithList(citySelect, placeholderText, uniqueCities, targetCity);

        refreshLocationOptions(preferredLocations);
    }

    function refreshLocationOptions(preferredLocations) {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        const optionsContainer = document.getElementById('location-multi-options');
        const toolbar = document.getElementById('location-multi-toolbar');
        const searchInput = document.getElementById('location-multi-search');
        if (!countrySelect || !citySelect || !optionsContainer) return;

        const selectedCountry = countrySelect.value.trim().toLowerCase();
        const selectedCityRaw = citySelect.value.trim();
        const selectedCity = selectedCityRaw.toLowerCase();

        const hasPreferred = Array.isArray(preferredLocations);
        const desiredSelection = hasPreferred ? preferredLocations : getSelectedLocations();
        const desiredLowerSet = new Set(desiredSelection.map(v => String(v || '').trim().toLowerCase()).filter(Boolean));

        const uniqueLocs = [];
        const locSeen = new Set();
        let emptyMessage = '';

        if (!selectedCountry) {
            emptyMessage = 'Please select a Country first.';
        } else if (!selectedCity) {
            emptyMessage = 'Please select a Destination first.';
        } else {
            const scopedDestinations = masterDestinationsData.filter(function(d) {
                const matchCountry = (d.country || '').trim().toLowerCase() === selectedCountry;
                const matchCity = (d.city || '').trim().toLowerCase() === selectedCity;
                return matchCountry && matchCity;
            });

            scopedDestinations.forEach(function(d) {
                (d.locations || []).forEach(function(loc) {
                    const cleaned = String(loc || '').trim();
                    if (cleaned && !locSeen.has(cleaned.toLowerCase())) {
                        locSeen.add(cleaned.toLowerCase());
                        uniqueLocs.push(cleaned);
                    }
                });
            });

            if (uniqueLocs.length === 0) {
                emptyMessage = 'No locations added for this destination in Destinations module.';
            }
        }

        if (searchInput) {
            searchInput.value = '';
        }
        if (toolbar) {
            toolbar.classList.toggle('hidden', uniqueLocs.length === 0);
        }

        optionsContainer.innerHTML = '';

        if (uniqueLocs.length === 0) {
            const msg = document.createElement('p');
            msg.className = 'px-3 py-3 text-[11px] text-slate-400 text-center italic';
            msg.textContent = emptyMessage || 'No locations available for this destination.';
            optionsContainer.appendChild(msg);
        } else {
            uniqueLocs.forEach(function(loc) {
                const label = document.createElement('label');
                label.className = 'location-option-row flex items-center gap-2.5 px-2.5 py-2 rounded-lg hover:bg-slate-50 cursor-pointer transition text-xs text-slate-700';
                label.setAttribute('data-location-label', loc);

                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = 'location[]';
                checkbox.value = loc;
                checkbox.checked = desiredLowerSet.has(loc.toLowerCase());
                checkbox.className = 'location-checkbox w-3.5 h-3.5 rounded border-slate-300 text-primary focus:ring-primary cursor-pointer';
                checkbox.addEventListener('change', syncLocationMultiUi);

                const span = document.createElement('span');
                span.className = 'font-medium';
                span.textContent = loc;

                label.appendChild(checkbox);
                label.appendChild(span);
                optionsContainer.appendChild(label);
            });

            const noMatch = document.createElement('p');
            noMatch.id = 'location-multi-no-match';
            noMatch.className = 'hidden px-3 py-2.5 text-[11px] text-slate-400 text-center italic';
            noMatch.textContent = 'No matching locations found.';
            optionsContainer.appendChild(noMatch);
        }

        syncLocationMultiUi();
    }

    function initMasterLocationDropdowns() {
        const countrySelect = document.getElementById('country');
        const citySelect = document.getElementById('city');
        const searchInput = document.getElementById('location-multi-search');
        if (!countrySelect || !citySelect) return;

        refreshDestinationOptions(initialLocationCity, initialSelectedLocations);

        countrySelect.addEventListener('change', function() {
            refreshDestinationOptions('', []);
        });

        citySelect.addEventListener('change', function() {
            refreshLocationOptions([]);
        });

        if (searchInput) {
            searchInput.addEventListener('input', filterLocationCheckboxList);
        }

        document.addEventListener('click', function(e) {
            const wrap = document.getElementById('location-multi-wrap');
            if (wrap && !wrap.contains(e.target)) {
                toggleLocationDropdown(false);
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                toggleLocationDropdown(false);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initMasterLocationDropdowns);
</script>
@endpush
