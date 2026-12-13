@extends('admin.layout')

@php
    $resolvedPageTitle = match ($moduleScope ?? null) {
        'destinations' => 'Destinations',
        'hotels' => 'Hotels — Master DB',
        'tours' => 'Tours — Master DB',
        default => 'Master Data',
    };
@endphp
@section('title', $resolvedPageTitle)
@section('page_title', $resolvedPageTitle)

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        @if(($moduleScope ?? null) === 'destinations')
            @php
                $destCount = isset($itemsByCategory['destinations']) ? $itemsByCategory['destinations']->count() : 0;
            @endphp
            <div class="border-b border-slate-200 px-5 sm:px-6 py-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center">
                        <i class="fa-solid fa-location-dot text-xs"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <span>Destinations</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-primary">{{ $destCount }}</span>
                        </h3>
                        <p class="text-[11px] text-slate-400">Manage destination cities, countries, and sub-locations</p>
                    </div>
                </div>
            </div>
        @else
            {{-- Tabs Navigation --}}
            <div class="border-b border-slate-200 px-5 sm:px-6 pt-4 overflow-x-auto overflow-y-hidden">
                <div class="flex items-end gap-1 min-w-max" role="tablist" aria-label="Master Data categories">
                    @foreach ($categories as $catKey => $catMeta)
                        @php
                            $isActiveTab = $activeTab === $catKey;
                            $count = isset($itemsByCategory[$catKey]) ? $itemsByCategory[$catKey]->count() : 0;
                        @endphp
                        <button type="button"
                            role="tab"
                            aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                            data-master-tab="{{ $catKey }}"
                            onclick="switchMasterTab('{{ $catKey }}')"
                            class="master-tab-btn px-4 py-2.5 text-xs rounded-t-lg -mb-px whitespace-nowrap transition-all flex items-center gap-2 border-b-2 cursor-pointer {{ $isActiveTab ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'border-transparent text-slate-500 font-semibold hover:text-slate-700' }}">
                            <span>{{ $catMeta['label'] }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $isActiveTab ? 'bg-blue-50 text-primary' : 'bg-slate-100 text-slate-500' }}">
                                {{ $count }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="p-5 sm:p-6">
            @if ($errors->any())
                <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                    <p class="font-bold mb-1">Please fix the following errors:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach ($categories as $catKey => $catMeta)
                @php
                    $items = $itemsByCategory[$catKey] ?? collect();
                    $singularLabel = rtrim($catMeta['label'], 's');
                @endphp
                <div data-master-panel="{{ $catKey }}" class="master-tab-panel space-y-4 {{ $activeTab === $catKey ? '' : 'hidden' }}">
                    {{-- Action Bar --}}
                    <div class="flex items-center justify-end">
                        <button type="button"
                            onclick='openCreateMasterModal(@json($catKey), @json($singularLabel), @json($catMeta))'
                            class="py-2 px-4 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-plus text-[11px]"></i> Add {{ $singularLabel }}
                        </button>
                    </div>

                    {{-- Records Table --}}
                    <div class="border border-slate-200/80 rounded-xl overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200/80 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="py-3 px-4">#</th>
                                    @if ($catKey === 'destinations')
                                        <th class="py-3 px-4">City</th>
                                        <th class="py-3 px-4">Country</th>
                                        <th class="py-3 px-4">Locations</th>
                                    @else
                                        <th class="py-3 px-4">Name</th>
                                        <th class="py-3 px-4">{{ $catMeta['code_label'] }}</th>
                                    @endif
                                    <th class="py-3 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse ($items as $item)
                                    @php
                                        $destMeta = is_array($item->meta) ? $item->meta : [];
                                        $destCountry = $destMeta['country'] ?? $item->code ?? '';
                                        $destLocations = is_array($destMeta['locations'] ?? null) ? $destMeta['locations'] : [];
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition">
                                        <td class="py-3 px-4 text-slate-400 font-semibold w-12">{{ $loop->iteration }}</td>
                                        <td class="py-3 px-4 font-semibold text-slate-800">{{ $item->name }}</td>

                                        @if ($catKey === 'destinations')
                                            <td class="py-3 px-4 text-slate-600">{{ $destCountry ?: '—' }}</td>
                                            <td class="py-3 px-4">
                                                @if (count($destLocations) > 0)
                                                    <div class="flex flex-wrap gap-1">
                                                        @foreach ($destLocations as $loc)
                                                            <span class="px-2 py-0.5 rounded-full bg-blue-50 text-primary border border-blue-100 text-[10px] font-semibold">{{ $loc }}</span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>
                                        @else
                                            <td class="py-3 px-4 text-slate-500">{{ $item->code ?: '—' }}</td>
                                        @endif

                                        <td class="py-3 px-4">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button"
                                                    onclick='openEditMasterModal(@json($item->id), @json($catKey), @json($singularLabel), @json($item->name), @json($item->code ?? ''), {{ $item->is_active ? "true" : "false" }}, @json($catMeta), @json($destCountry), @json($destLocations))'
                                                    class="w-7 h-7 bg-blue-50 hover:bg-primary hover:text-white rounded-lg flex items-center justify-center text-primary transition border border-blue-100 cursor-pointer"
                                                    title="Edit">
                                                    <i class="fa-solid fa-pen text-[10px]"></i>
                                                </button>
                                                <form action="{{ route('admin.master-data.destroy', $item->id) }}" method="POST"
                                                      data-confirm="Are you sure you want to delete this item?"
                                                      data-confirm-title="Delete Master Data"
                                                      data-confirm-btn="Yes, Delete"
                                                      data-confirm-type="danger"
                                                      class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    @if(!empty($moduleScope))
                                                        <input type="hidden" name="module_scope" value="{{ $moduleScope }}">
                                                    @endif
                                                    <button type="submit"
                                                        class="w-7 h-7 bg-rose-50 hover:bg-rose-600 hover:text-white rounded-lg flex items-center justify-center text-rose-600 transition border border-rose-100 cursor-pointer"
                                                        title="Delete">
                                                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $catKey === 'destinations' ? 5 : 4 }}" class="py-10 text-center text-slate-400 text-xs italic">
                                            No {{ strtolower($catMeta['label']) }} added yet. Click &ldquo;Add {{ $singularLabel }}&rdquo; to create one.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Unified Add / Edit Popup Form Modal --}}
<div id="master-form-modal" class="hidden fixed inset-0 z-[1000] bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) closeMasterModal()">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="master-modal-title" class="text-sm font-bold text-slate-900">Add Master Data</h3>
            <button type="button" onclick="closeMasterModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <form id="master-modal-form" method="POST" action="{{ route('admin.master-data.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="master-modal-method" value="POST" disabled>
            <input type="hidden" name="category" id="master-modal-category" value="{{ $activeTab }}">
            @if(!empty($moduleScope))
                <input type="hidden" name="module_scope" value="{{ $moduleScope }}">
            @endif

            {{-- Destination: Country --}}
            <div id="master-modal-country-wrap" class="hidden">
                <label for="master-modal-country" class="block text-xs font-semibold text-slate-700 mb-1.5">Country</label>
                <select name="country" id="master-modal-country" onchange="handleDestinationCountryChange()"
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition cursor-pointer">
                    <option value="">Select country</option>
                    @foreach (config('countries', []) as $countryName)
                        <option value="{{ $countryName }}">{{ $countryName }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Standard Categories: Name* Text Input --}}
            <div id="master-modal-name-wrap">
                <label for="master-modal-name-input" class="block text-xs font-semibold text-slate-700 mb-1.5">Name<span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="master-modal-name-input" required placeholder="Enter name"
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
            </div>

            {{-- Destination: All Cities Dropdown (Filtered by Selected Country) --}}
            <div id="master-modal-city-wrap" class="hidden">
                <label for="master-modal-city-select" class="block text-xs font-semibold text-slate-700 mb-1.5">City<span class="text-rose-500">*</span></label>
                <select name="name" id="master-modal-city-select" required disabled
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition cursor-pointer">
                    <option value="">Select a country first</option>
                </select>
            </div>

            {{-- Standard Categories: Code / Note --}}
            <div id="master-modal-code-wrap">
                <label for="master-modal-code" id="master-modal-code-label" class="block text-xs font-semibold text-slate-700 mb-1.5">Code / Note</label>
                <input type="text" name="code" id="master-modal-code" placeholder=""
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
            </div>

            {{-- Destination: Locations Tag Input --}}
            <div id="master-modal-locations-wrap" class="hidden">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Locations</label>
                <div id="master-modal-locations-box" data-location-tag-box
                     class="border border-slate-200 rounded-xl bg-white p-3 space-y-2 focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                    <div data-tag-list class="hidden flex flex-wrap gap-1.5"></div>
                    <input type="text" data-tag-input
                        placeholder="Type location name and press Comma or Enter to add"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:border-primary transition">
                    <div data-tag-hidden-inputs></div>
                </div>
                <p class="text-[11px] text-slate-500 mt-1.5">Type location names and press Comma or Enter to create tags</p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeMasterModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">Cancel</button>
                <button type="submit" id="master-modal-submit-btn" class="px-5 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition cursor-pointer">Save</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const masterTabActiveClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t', 'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'];
    const masterTabInactiveClasses = ['border-transparent', 'text-slate-500', 'font-semibold', 'hover:text-slate-700'];

    function escapeMasterHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function createLocationTagManager(box) {
        if (!box) return null;
        const listEl = box.querySelector('[data-tag-list]');
        const inputEl = box.querySelector('[data-tag-input]');
        const hiddenEl = box.querySelector('[data-tag-hidden-inputs]');
        let tags = [];

        function render() {
            if (!listEl || !hiddenEl) return;
            listEl.classList.toggle('hidden', tags.length === 0);
            listEl.innerHTML = tags.map(function(tag, idx) {
                return `
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 text-primary border border-blue-200 text-xs font-semibold">
                        <span>${escapeMasterHtml(tag)}</span>
                        <button type="button" data-remove-idx="${idx}" class="text-primary/70 hover:text-rose-600 leading-none cursor-pointer" title="Remove">&times;</button>
                    </span>
                `;
            }).join('');

            hiddenEl.innerHTML = tags.map(function(tag) {
                return `<input type="hidden" name="locations[]" value="${escapeMasterHtml(tag)}">`;
            }).join('');
        }

        function addFromText(raw) {
            const parts = String(raw || '').split(/[\n,]+/);
            let changed = false;
            parts.forEach(function(part) {
                const cleaned = part.trim();
                if (!cleaned) return;
                const exists = tags.some(t => t.toLowerCase() === cleaned.toLowerCase());
                if (!exists) {
                    tags.push(cleaned);
                    changed = true;
                }
            });
            if (changed) render();
        }

        function setTags(nextTags) {
            tags = [];
            (Array.isArray(nextTags) ? nextTags : []).forEach(function(t) {
                addFromText(t);
            });
            if (inputEl) inputEl.value = '';
            render();
        }

        function flushInput() {
            if (inputEl && inputEl.value.trim()) {
                addFromText(inputEl.value);
                inputEl.value = '';
            }
        }

        if (listEl) {
            listEl.addEventListener('click', function(e) {
                const btn = e.target.closest('[data-remove-idx]');
                if (!btn) return;
                const idx = parseInt(btn.getAttribute('data-remove-idx'), 10);
                if (!Number.isNaN(idx)) {
                    tags.splice(idx, 1);
                    render();
                }
            });
        }

        if (inputEl) {
            inputEl.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ',') {
                    e.preventDefault();
                    flushInput();
                } else if (e.key === 'Backspace' && inputEl.value === '' && tags.length > 0) {
                    tags.pop();
                    render();
                }
            });

            inputEl.addEventListener('input', function() {
                if (inputEl.value.includes(',')) {
                    flushInput();
                }
            });

            inputEl.addEventListener('blur', function() {
                flushInput();
            });
        }

        return { setTags, flushInput };
    }

    const modalDestTagManager = createLocationTagManager(document.getElementById('master-modal-locations-box'));

    document.getElementById('master-modal-form')?.addEventListener('submit', function() {
        modalDestTagManager?.flushInput();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMasterModal();
        }
    });

    function switchMasterTab(tabKey) {
        document.querySelectorAll('.master-tab-btn').forEach(function(btn) {
            const isMatch = btn.getAttribute('data-master-tab') === tabKey;
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            masterTabActiveClasses.forEach(c => btn.classList.toggle(c, isMatch));
            masterTabInactiveClasses.forEach(c => btn.classList.toggle(c, !isMatch));
        });

        document.querySelectorAll('.master-tab-panel').forEach(function(panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-master-panel') !== tabKey);
        });

        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabKey);
        window.history.replaceState({}, '', url.toString());
    }

    const citiesByCountryCache = new Map();
    let activeCountryCities = [];
    let cityFetchSeq = 0;

    function configureMasterModalFields(category, catMeta) {
        const isDest = category === 'destinations';
        const nameInput = document.getElementById('master-modal-name-input');
        const citySelect = document.getElementById('master-modal-city-select');

        document.getElementById('master-modal-category').value = category;
        document.getElementById('master-modal-country-wrap').classList.toggle('hidden', !isDest);
        document.getElementById('master-modal-city-wrap').classList.toggle('hidden', !isDest);
        document.getElementById('master-modal-locations-wrap').classList.toggle('hidden', !isDest);
        document.getElementById('master-modal-name-wrap').classList.toggle('hidden', isDest);
        document.getElementById('master-modal-code-wrap').classList.toggle('hidden', isDest);

        if (nameInput) {
            nameInput.disabled = isDest;
            nameInput.placeholder = catMeta?.placeholder || 'Enter name';
        }
        if (citySelect) {
            citySelect.disabled = !isDest;
        }

        document.getElementById('master-modal-code-label').textContent = catMeta?.code_label || 'Code / Note';
        document.getElementById('master-modal-code').placeholder = catMeta?.code_placeholder || '';
    }

    function setCountryDropdownValue(val) {
        const select = document.getElementById('master-modal-country');
        if (!select) return;

        select.querySelectorAll('option[data-custom-country="1"]').forEach(opt => opt.remove());

        const raw = (val || '').trim();
        if (!raw) {
            select.value = '';
            return;
        }

        const matched = Array.from(select.options).find(opt => opt.value.toLowerCase() === raw.toLowerCase());
        if (matched) {
            select.value = matched.value;
            return;
        }

        const customOpt = document.createElement('option');
        customOpt.value = raw;
        customOpt.textContent = raw;
        customOpt.setAttribute('data-custom-country', '1');
        select.appendChild(customOpt);
        select.value = raw;
    }

    function renderCityOptions(preferredCity = '') {
        const select = document.getElementById('master-modal-city-select');
        const country = document.getElementById('master-modal-country')?.value.trim() || '';
        if (!select) return;

        const targetCity = preferredCity || select.value || '';
        select.innerHTML = '';

        if (!country) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Select a country first';
            select.appendChild(opt);
            return;
        }

        const placeholderOpt = document.createElement('option');
        placeholderOpt.value = '';
        placeholderOpt.textContent = activeCountryCities.length > 0 ? 'Select city' : 'No cities available';
        select.appendChild(placeholderOpt);

        const fragment = document.createDocumentFragment();
        let foundMatch = false;
        const targetLower = targetCity.toLowerCase();

        for (const cityName of activeCountryCities) {
            const opt = document.createElement('option');
            opt.value = cityName;
            opt.textContent = cityName;
            if (targetCity && cityName.toLowerCase() === targetLower) {
                opt.selected = true;
                foundMatch = true;
            }
            fragment.appendChild(opt);
        }

        if (targetCity && !foundMatch) {
            const customOpt = document.createElement('option');
            customOpt.value = targetCity;
            customOpt.textContent = targetCity;
            customOpt.selected = true;
            fragment.appendChild(customOpt);
        }

        select.appendChild(fragment);
    }

    async function loadCitiesForCountry(country, selectedCity = '') {
        const select = document.getElementById('master-modal-city-select');
        const reqSeq = ++cityFetchSeq;

        if (!country) {
            activeCountryCities = [];
            renderCityOptions(selectedCity);
            return;
        }

        if (citiesByCountryCache.has(country)) {
            activeCountryCities = citiesByCountryCache.get(country);
            renderCityOptions(selectedCity);
            return;
        }

        if (select) {
            select.innerHTML = '<option value="">Loading cities...</option>';
        }

        try {
            const endpoint = @json(route('admin.master-data.cities')) + '?country=' + encodeURIComponent(country);
            const res = await fetch(endpoint, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (reqSeq !== cityFetchSeq) return;
            activeCountryCities = Array.isArray(data.cities) ? data.cities : [];
            citiesByCountryCache.set(country, activeCountryCities);
        } catch (err) {
            if (reqSeq !== cityFetchSeq) return;
            activeCountryCities = [];
        }

        renderCityOptions(selectedCity);
    }

    function handleDestinationCountryChange() {
        const country = document.getElementById('master-modal-country')?.value.trim() || '';
        loadCitiesForCountry(country, '');
    }

    function openCreateMasterModal(category, singularLabel, catMeta) {
        const modal = document.getElementById('master-form-modal');
        const form = document.getElementById('master-modal-form');
        const methodInput = document.getElementById('master-modal-method');

        form.action = @json(route('admin.master-data.store'));
        methodInput.value = 'POST';
        methodInput.disabled = true;

        configureMasterModalFields(category, catMeta);

        document.getElementById('master-modal-title').textContent = `Add ${singularLabel}`;
        document.getElementById('master-modal-submit-btn').textContent = `Add ${singularLabel}`;
        document.getElementById('master-modal-name-input').value = '';
        setCountryDropdownValue('');
        activeCountryCities = [];
        renderCityOptions('');
        document.getElementById('master-modal-code').value = '';
        modalDestTagManager?.setTags([]);

        modal.classList.remove('hidden');
        setTimeout(() => {
            const focusTarget = category === 'destinations'
                ? document.getElementById('master-modal-country')
                : document.getElementById('master-modal-name-input');
            focusTarget?.focus();
        }, 20);
    }

    function openEditMasterModal(id, category, singularLabel, name, code, isActive, catMeta, destCountry, destLocations) {
        const modal = document.getElementById('master-form-modal');
        const form = document.getElementById('master-modal-form');
        const methodInput = document.getElementById('master-modal-method');
        const baseUpdateUrl = @json(route('admin.master-data.update', ['id' => '__ID__']));

        form.action = baseUpdateUrl.replace('__ID__', String(id));
        methodInput.value = 'PUT';
        methodInput.disabled = false;

        configureMasterModalFields(category, catMeta);

        document.getElementById('master-modal-title').textContent = `Edit ${singularLabel}`;
        document.getElementById('master-modal-submit-btn').textContent = 'Save Changes';
        document.getElementById('master-modal-name-input').value = name || '';
        setCountryDropdownValue(destCountry || '');
        document.getElementById('master-modal-code').value = code || '';
        modalDestTagManager?.setTags(category === 'destinations' && Array.isArray(destLocations) ? destLocations : []);

        if (category === 'destinations') {
            loadCitiesForCountry(destCountry || '', name || '');
        }

        modal.classList.remove('hidden');
    }

    function closeMasterModal() {
        document.getElementById('master-form-modal')?.classList.add('hidden');
    }
</script>
@endpush
@endsection
