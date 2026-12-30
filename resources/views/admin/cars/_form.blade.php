@php
    $isEdit = isset($car) && $car !== null && $car->exists;
    $action = $action ?? ($isEdit ? route('admin.cars.update', $car->id) : route('admin.cars.store'));
    $method = $method ?? ($isEdit ? 'PUT' : 'POST');

    $currentCategory = old('category', $isEdit ? ($car->category ?? 'Sedan') : 'Sedan');
    $currentTransmission = old('transmission', $isEdit ? ($car->transmission ?? 'Manual') : 'Manual');

    $featuresList = old('features', $isEdit ? ($car->features ?? []) : []);
    $featuresList = is_array($featuresList)
        ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $featuresList)))
        : [];

    $existingImages = old('images', $isEdit ? ($car->images ?? []) : []);
    $existingImages = is_array($existingImages)
        ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $existingImages)))
        : [];

    if ($isEdit && !empty($car->primary_image) && !in_array($car->primary_image, $existingImages, true)) {
        array_unshift($existingImages, $car->primary_image);
    }

    $primaryImageValue = old('primary_image', $isEdit ? ($car->primary_image ?? ($existingImages[0] ?? '')) : '');

    $isActiveChecked = old() ? (bool) old('is_active') : ($isEdit ? (bool) $car->is_active : true);
    $isFeaturedChecked = old() ? (bool) old('is_featured') : ($isEdit ? (bool) $car->is_featured : false);

    $formTabs = [
        ['key' => 'general', 'label' => 'General Info'],
        ['key' => 'specs', 'label' => 'Specs'],
        ['key' => 'features', 'label' => 'Features'],
        ['key' => 'gallery', 'label' => 'Gallery'],
        ['key' => 'seo', 'label' => 'SEO'],
        ['key' => 'preview', 'label' => 'Preview & Publish'],
    ];

    $errorTab = null;
    if ($errors->hasAny(['name', 'category', 'price', 'agent_price', 'description'])) {
        $errorTab = 'general';
    } elseif ($errors->hasAny(['passengers', 'transmission', 'bags', 'doors', 'map_url'])) {
        $errorTab = 'specs';
    } elseif ($errors->hasAny(['features', 'features.*'])) {
        $errorTab = 'features';
    } elseif ($errors->hasAny(['images', 'images.*', 'image_files', 'image_files.*', 'primary_image'])) {
        $errorTab = 'gallery';
    } elseif ($errors->hasAny(['slug', 'seo', 'seo.*'])) {
        $errorTab = 'seo';
    }

    $validTabKeys = array_column($formTabs, 'key');
    $requestedTab = $activeTab ?? $initialTab ?? request('tab', 'general');
    $requestedTab = in_array($requestedTab, $validTabKeys, true) ? $requestedTab : 'general';
    $initialTab = $errorTab ?? $requestedTab;
@endphp

<!-- Floating Toast Notification -->
<div id="car-toast"
     role="status"
     aria-live="polite"
     class="fixed top-5 right-5 z-[999] hidden max-w-sm w-full sm:w-auto bg-white border border-slate-200 shadow-2xl rounded-2xl p-3.5 pr-4 flex items-center gap-3 transition-all duration-300 translate-y-2 opacity-0">
    <div id="car-toast-icon" class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <i class="fa-solid fa-circle-check text-base"></i>
    </div>
    <div class="flex-1 min-w-0">
        <p id="car-toast-title" class="text-xs font-bold text-slate-900">Saved</p>
        <p id="car-toast-message" class="text-[11px] text-slate-500 mt-0.5 leading-snug"></p>
    </div>
    <button type="button" onclick="hideCarToast()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition cursor-pointer" aria-label="Dismiss notification">
        <i class="fa-solid fa-xmark text-xs"></i>
    </button>
</div>

<div class="max-w-5xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        {{-- Tabs Navigation --}}
        <div class="border-b border-slate-200 px-5 sm:px-6 pt-4 overflow-x-auto overflow-y-hidden">
            <div class="flex items-end gap-1 min-w-max" role="tablist" aria-label="Car creation steps">
                @foreach ($formTabs as $tab)
                    @php
                        $isActiveTab = $initialTab === $tab['key'];
                    @endphp
                    <button type="button"
                        role="tab"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        data-car-tab="{{ $tab['key'] }}"
                        class="car-tab-btn px-4 py-2.5 text-xs rounded-t-lg -mb-px whitespace-nowrap transition-all flex items-center gap-2 border-b-2 cursor-pointer {{ $isActiveTab ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'border-transparent text-slate-500 font-semibold hover:text-slate-700' }}">
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <form id="car-form" action="{{ $action }}" method="POST" enctype="multipart/form-data" class="p-5 sm:p-6">
            @csrf
            @if ($method === 'PUT')
                <input type="hidden" name="_method" id="car-form-method-override" value="PUT">
            @endif
            <input type="hidden" name="active_tab" id="car-active-tab-input" value="{{ $initialTab }}">
            <input type="hidden" name="step_save" value="1">

            <div id="car-ajax-errors" class="hidden mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                <p class="font-bold mb-1">Please check the form for errors:</p>
                <ul id="car-ajax-errors-list" class="list-disc pl-4 space-y-0.5"></ul>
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

            {{-- TAB 1: GENERAL INFO --}}
            <div data-car-panel="general" class="car-tab-panel space-y-5 {{ $initialTab === 'general' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="name" class="block text-xs font-semibold text-slate-600 mb-1">Vehicle Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $car->name ?? '') }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition"
                            placeholder="e.g. Toyota Innova Crysta">
                        @error('name') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-xs font-semibold text-slate-600 mb-1">Category <span class="text-rose-500">*</span></label>
                        <select name="category" id="category" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            @foreach (['Sedan', 'SUVs', 'MUV', 'Minivans', 'Hatchback'] as $cat)
                                <option value="{{ $cat }}" {{ $currentCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="price" class="block text-xs font-semibold text-slate-600 mb-1">Price Per Day (INR) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold">₹</span>
                            <input type="number" step="0.01" name="price" id="price" value="{{ old('price', $car->price ?? '0.00') }}" required min="0"
                                class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        </div>
                        @error('price') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="agent_price" class="block text-xs font-semibold text-amber-800 mb-1">Agent Price Per Day (INR) <span class="text-[10px] font-normal text-slate-400">(Optional)</span></label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-amber-600 font-bold">₹</span>
                            <input type="number" step="0.01" name="agent_price" id="agent_price" value="{{ old('agent_price', $car->agent_price ?? '') }}" min="0"
                                placeholder="Same as Normal"
                                class="w-full pl-7 pr-3 py-2 border border-amber-200 bg-amber-50/30 rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        @error('agent_price') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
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
                            <span class="block text-xs font-bold text-slate-700">Featured Vehicle</span>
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
                        <label for="description-editor" class="block text-xs font-semibold text-slate-600">Description</label>
                        <span id="description-char-count" class="text-[10px] text-slate-400 font-medium">0 characters</span>
                    </div>

                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-2 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="Description formatting">
                            <select id="editor-heading-select" onchange="applyEditorHeading(this.value); this.value='';"
                                class="pl-2.5 pr-7 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 rounded-md focus:outline-none cursor-pointer">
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
                                Describe vehicle comfort, suitability, driver policies, fuel/toll inclusions, and ideal routes...
                            </span>
                        </div>
                    </div>

                    <textarea name="description" id="description" class="hidden">{{ old('description', $car->description ?? '') }}</textarea>
                    @error('description') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- TAB 2: SPECS & PICKUP MAP --}}
            <div data-car-panel="specs" class="car-tab-panel space-y-5 {{ $initialTab === 'specs' ? '' : 'hidden' }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="passengers" class="block text-xs font-semibold text-slate-600 mb-1">Passengers <span class="text-rose-500">*</span></label>
                        <input type="number" min="1" name="passengers" id="passengers" value="{{ old('passengers', $car->passengers ?? 4) }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('passengers') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="transmission" class="block text-xs font-semibold text-slate-600 mb-1">Transmission <span class="text-rose-500">*</span></label>
                        <select name="transmission" id="transmission" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                            <option value="Manual" {{ $currentTransmission === 'Manual' ? 'selected' : '' }}>Manual</option>
                            <option value="Automatic" {{ $currentTransmission === 'Automatic' ? 'selected' : '' }}>Automatic</option>
                        </select>
                        @error('transmission') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="bags" class="block text-xs font-semibold text-slate-600 mb-1">Luggage / Bags <span class="text-rose-500">*</span></label>
                        <input type="number" min="0" name="bags" id="bags" value="{{ old('bags', $car->bags ?? 2) }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('bags') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="doors" class="block text-xs font-semibold text-slate-600 mb-1">Doors <span class="text-rose-500">*</span></label>
                        <input type="number" min="1" name="doors" id="doors" value="{{ old('doors', $car->doors ?? 4) }}" required
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        @error('doors') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label for="map_url" class="block text-xs font-semibold text-slate-600 mb-1">Pickup Location / Google Maps Embed URL</label>
                        <textarea name="map_url" id="map_url" rows="2" placeholder="Paste Google Maps embed URL (https://www.google.com/maps/embed?...) or Google Maps share link"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ old('map_url', $car->map_url ?? '') }}</textarea>
                        @error('map_url') <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <span class="block text-xs font-semibold text-slate-600 mb-2">Map Preview</span>
                        <div id="location-map-preview-wrap" class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative">
                            <iframe id="location-map-iframe" src="about:blank" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="hidden w-full h-full"></iframe>
                            <div id="location-map-empty" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                                <i class="fa-solid fa-map-location-dot text-2xl text-slate-300 mb-2"></i>
                                <span>Paste a Google Maps link or Embed URL above to preview the pickup location map.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: VEHICLE FEATURES --}}
            <div data-car-panel="features" class="car-tab-panel space-y-6 {{ $initialTab === 'features' ? '' : 'hidden' }}">
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="features-editor" class="block text-xs font-bold text-slate-700">Vehicle Features</label>
                        <span id="features-item-count" class="text-[10px] font-semibold px-2 py-0.5 rounded-full border bg-blue-50 text-primary border-blue-200">
                            {{ count($featuresList) }} {{ count($featuresList) === 1 ? 'item' : 'items' }}
                        </span>
                    </div>

                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                        <div class="flex items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="Vehicle Features formatting">
                            <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('features', 'bold')" title="Bold" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-bold"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('features', 'italic')" title="Italic" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-italic"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('features', 'underline')" title="Underline" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-underline"></i></button>
                            <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('features', 'removeFormat')" title="Clear Formatting" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-eraser"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('features', 'undo')" title="Undo" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-rotate-left"></i></button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="execFeatureCmd('features', 'redo')" title="Redo" class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer"><i class="fa-solid fa-rotate-right"></i></button>
                        </div>

                        <div class="relative">
                            <div id="features-editor"
                                 data-feature-key="features"
                                 contenteditable="true"
                                 role="textbox"
                                 aria-multiline="true"
                                 class="feature-list-editor min-h-[160px] max-h-[320px] overflow-y-auto px-3.5 py-3 text-xs text-slate-700 leading-relaxed outline-none [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_li]:leading-relaxed"><ul>@forelse ($featuresList as $item)<li>{!! preg_replace('/<(b|strong|i|em|u)\b[^>]*>/i', '<$1>', strip_tags((string) $item, '<b><strong><i><em><u>')) !!}</li>@empty<li><br></li>@endforelse</ul></div>
                            <span id="features-placeholder" class="pointer-events-none absolute top-3 left-8 text-xs text-slate-400 {{ count($featuresList) > 0 ? 'hidden' : '' }}">
                                e.g. Dual AC Climate Control, ABS &amp; Dual Airbags, Roof Carrier, GPS Navigation...
                            </span>
                        </div>
                    </div>

                    <div id="features-hidden-inputs">
                        @foreach ($featuresList as $item)
                            <input type="hidden" name="features[]" value="{{ $item }}">
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- TAB 4: PHOTO GALLERY --}}
            <div data-car-panel="gallery" class="car-tab-panel space-y-5 {{ $initialTab === 'gallery' ? '' : 'hidden' }}">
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
            <div data-car-panel="seo" class="car-tab-panel space-y-5 {{ $initialTab === 'seo' ? '' : 'hidden' }}">
                @include('admin.partials.seo-tab', [
                    'model' => $car ?? null,
                    'titleFieldId' => 'name',
                    'defaultTitle' => ($car->name ?? 'Vehicle') . ' - Travel Shravel',
                    'slugBaseUrl' => url('/car'),
                    'defaultCanonicalUrl' => !empty($car?->slug) ? url('/car/' . $car->slug) : url('/car'),
                ])
            </div>

            {{-- TAB 6: PREVIEW & PUBLISH --}}
            <div data-car-panel="preview" class="car-tab-panel space-y-5 {{ $initialTab === 'preview' ? '' : 'hidden' }}">
                <div class="pb-4 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-2 mb-2.5">
                        <span id="preview-status-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                        <span id="preview-featured-badge" class="hidden px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">Featured</span>
                        <span id="preview-category-badge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-primary border border-blue-100">Sedan</span>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                        <div>
                            <h2 id="preview-name" class="text-xl sm:text-2xl font-extrabold text-slate-900 leading-tight">Untitled Vehicle</h2>
                            <p id="preview-transmission-line" class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-car-side text-primary"></i>
                                <span id="preview-subline">Manual • 4 Passengers</span>
                            </p>
                        </div>
                        <div class="bg-blue-50/70 border border-blue-100 rounded-xl px-4 py-2.5 text-left md:text-right shrink-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Rate / Day</span>
                            <span id="preview-price" class="text-xl font-extrabold text-primary">₹0.00</span>
                        </div>
                    </div>
                </div>

                <div class="relative rounded-2xl overflow-hidden h-56 sm:h-72 bg-slate-100 border border-slate-200">
                    <img id="preview-cover-img" src="https://placehold.co/1200x600?text=No+Vehicle+Cover+Selected" alt="Vehicle Cover Preview" class="w-full h-full object-cover">
                    <div id="preview-cover-badge" class="absolute top-3 left-3 bg-slate-900/70 backdrop-blur-sm text-white text-[10px] font-semibold px-3 py-1 rounded-full">
                        Primary Cover Preview
                    </div>
                </div>

                <div id="preview-thumbs" class="hidden grid grid-cols-4 sm:grid-cols-6 gap-2"></div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Passengers</span>
                        <span id="preview-passengers" class="text-xs font-bold text-slate-800 mt-0.5 block">4 Seats</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Transmission</span>
                        <span id="preview-transmission" class="text-xs font-bold text-slate-800 mt-0.5 block">Manual</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Luggage</span>
                        <span id="preview-bags" class="text-xs font-bold text-slate-800 mt-0.5 block">2 Bags</span>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Doors</span>
                        <span id="preview-doors" class="text-xs font-bold text-slate-800 mt-0.5 block">4 Doors</span>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Overview</h5>
                        <button type="button" onclick="goToCarTab('general')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Info</button>
                    </div>
                    <div id="preview-description" class="text-xs text-slate-600 leading-relaxed [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-primary [&_a]:underline">No description entered yet.</div>
                </div>

                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200/70">
                        <div class="flex items-center justify-between mb-2.5">
                            <h5 class="text-xs font-bold text-primary uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-check-double"></i> Vehicle Features
                            </h5>
                            <button type="button" onclick="goToCarTab('features')" class="text-[10px] font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                        </div>
                        <ul id="preview-features" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs text-slate-600"></ul>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Pickup Location Map</h5>
                        <button type="button" onclick="goToCarTab('specs')" class="text-[11px] font-semibold text-primary hover:underline cursor-pointer">Edit Map</button>
                    </div>
                    <div class="w-full h-64 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 relative">
                        <iframe id="preview-map-iframe" src="about:blank" width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="hidden w-full h-full"></iframe>
                        <div id="preview-map-empty" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 text-xs p-4 text-center">
                            <i class="fa-solid fa-map-location-dot text-2xl text-slate-300 mb-2"></i>
                            <span>No pickup map embed URL entered yet.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Action -->
            <div class="border-t border-slate-100 pt-5 mt-6 flex items-center justify-between gap-3">
                <a href="{{ route('admin.cars.index') }}" class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition text-center">
                    Cancel
                </a>

                <button type="submit" id="car-save-btn"
                    class="py-2.5 px-7 bg-primary hover:bg-blue-700 active:scale-95 text-white rounded-lg text-xs font-semibold shadow-md transition inline-flex items-center justify-center gap-2 cursor-pointer">
                    <i id="car-save-icon" class="fa-solid fa-check text-[11px]"></i>
                    <span id="car-save-label">Save</span>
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
                <p class="text-[11px] text-slate-400 mt-0.5">Select one or more previously uploaded images to include in this vehicle's gallery.</p>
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
    const carTabsOrder = ['general', 'specs', 'features', 'gallery', 'seo', 'preview'];
    let currentCarTab = @json($initialTab);

    let galleryCardCounter = {{ count($existingImages) }};
    let selectedLocalFiles = [];
    let toastTimer = null;

    let serverMediaFiles = [];
    let serverMediaLoaded = false;
    let selectedServerPaths = new Set();

    const activeTabClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t', 'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'];
    const inactiveTabClasses = ['border-transparent', 'text-slate-500', 'font-semibold', 'hover:text-slate-700'];

    function goToCarTab(tabKey) {
        if (!carTabsOrder.includes(tabKey)) return;
        currentCarTab = tabKey;

        const hiddenTabInput = document.getElementById('car-active-tab-input');
        if (hiddenTabInput) hiddenTabInput.value = tabKey;

        document.querySelectorAll('.car-tab-btn').forEach(function(btn) {
            const isActive = btn.getAttribute('data-car-tab') === tabKey;
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive) {
                btn.classList.remove(...inactiveTabClasses);
                btn.classList.add(...activeTabClasses);
            } else {
                btn.classList.remove(...activeTabClasses);
                btn.classList.add(...inactiveTabClasses);
            }
        });

        document.querySelectorAll('.car-tab-panel').forEach(function(panel) {
            panel.classList.toggle('hidden', panel.getAttribute('data-car-panel') !== tabKey);
        });

        if (tabKey === 'specs') updateMapPreviews();
        if (tabKey === 'seo' && typeof window.updateSeoLivePreview === 'function') window.updateSeoLivePreview();
        if (tabKey === 'preview') renderCarPreview();
        window.syncAdminTabQueryParam?.(tabKey);
    }

    function showCarToast(title, message, isError = false) {
        const toast = document.getElementById('car-toast');
        const icon = document.getElementById('car-toast-icon');
        const titleEl = document.getElementById('car-toast-title');
        const msgEl = document.getElementById('car-toast-message');
        if (!toast) return;

        titleEl.textContent = title;
        msgEl.textContent = message;
        icon.className = isError
            ? 'w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0'
            : 'w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0';
        icon.innerHTML = isError
            ? '<i class="fa-solid fa-circle-exclamation text-base"></i>'
            : '<i class="fa-solid fa-circle-check text-base"></i>';

        toast.classList.remove('hidden');
        requestAnimationFrame(() => toast.classList.remove('translate-y-2', 'opacity-0'));

        clearTimeout(toastTimer);
        toastTimer = setTimeout(hideCarToast, 3500);
    }

    function hideCarToast() {
        const toast = document.getElementById('car-toast');
        if (!toast) return;
        toast.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => toast.classList.add('hidden'), 250);
    }

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function sanitizeInlineHtml(html) {
        const allowed = new Set(['B', 'STRONG', 'I', 'EM', 'U']);
        const template = document.createElement('template');
        template.innerHTML = String(html || '');
        (function clean(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    clean(child);
                    if (child.tagName === 'BR') {
                        child.remove();
                    } else if (!allowed.has(child.tagName)) {
                        const frag = document.createDocumentFragment();
                        while (child.firstChild) frag.appendChild(child.firstChild);
                        child.replaceWith(frag);
                    } else {
                        Array.from(child.attributes).forEach(attr => child.removeAttribute(attr.name));
                    }
                }
            });
        })(template.content);
        return template.innerHTML.trim();
    }

    function sanitizeEditorHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowed = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'A']);

        (function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    if (!allowed.has(child.tagName)) {
                        const replacement = (child.tagName === 'DIV' || child.tagName === 'H1') ? document.createElement('p') : document.createDocumentFragment();
                        while (child.firstChild) replacement.appendChild(child.firstChild);
                        cleanNode(replacement);
                        child.replaceWith(replacement);
                        return;
                    }
                    Array.from(child.attributes).forEach(function(attr) {
                        if (child.tagName === 'A' && attr.name.toLowerCase() === 'href') {
                            const href = attr.value.trim();
                            if (!/^https?:\/\//i.test(href) && !href.startsWith('mailto:') && !href.startsWith('/')) {
                                child.removeAttribute('href');
                            }
                        } else {
                            child.removeAttribute(attr.name);
                        }
                    });
                    if (child.tagName === 'A' && child.hasAttribute('href')) {
                        child.setAttribute('target', '_blank');
                        child.setAttribute('rel', 'noopener noreferrer');
                    }
                    cleanNode(child);
                }
            });
        })(template.content);

        return template.innerHTML;
    }

    /* ---------- RICH DESCRIPTION ---------- */
    function updateDescriptionCharCount() {
        const editor = document.getElementById('description-editor');
        const counter = document.getElementById('description-char-count');
        const placeholder = document.getElementById('description-placeholder');
        const textarea = document.getElementById('description');
        if (!editor || !textarea) return;

        const text = (editor.innerText || '').replace(/\u200B/g, '').trim();
        if (counter) counter.textContent = `${text.length} characters`;
        if (placeholder) placeholder.classList.toggle('hidden', text.length > 0);
        textarea.value = text.length > 0 ? sanitizeEditorHtml(editor.innerHTML) : '';
    }

    function execDescCmd(cmd, value = null) {
        const editor = document.getElementById('description-editor');
        if (!editor) return;
        editor.focus();
        document.execCommand(cmd, false, value);
        updateDescriptionCharCount();
    }

    function applyEditorHeading(tag) {
        if (!tag) return;
        const editor = document.getElementById('description-editor');
        if (!editor) return;
        editor.focus();
        document.execCommand('formatBlock', false, `<${tag}>`);
        updateDescriptionCharCount();
    }

    function insertEditorLink() {
        const url = prompt('Enter full URL (https://...)');
        if (!url) return;
        const trimmed = url.trim();
        if (!/^https?:\/\//i.test(trimmed)) {
            showCarToast('Invalid Link', 'Please enter a URL starting with http:// or https://.', true);
            return;
        }
        execDescCmd('createLink', trimmed);
    }

    function initDescriptionEditor() {
        const editor = document.getElementById('description-editor');
        const textarea = document.getElementById('description');
        if (!editor || !textarea) return;

        const initialVal = (textarea.value || '').trim();
        if (initialVal) {
            const hasHtml = /<[a-z][\s\S]*>/i.test(initialVal);
            editor.innerHTML = hasHtml
                ? sanitizeEditorHtml(initialVal)
                : initialVal.split(/\n{2,}/).map(p => `<p>${escapeHtml(p).replace(/\n/g, '<br>')}</p>`).join('');
        }
        updateDescriptionCharCount();
        editor.addEventListener('input', updateDescriptionCharCount);
        editor.addEventListener('blur', updateDescriptionCharCount);
        editor.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text/plain');
            document.execCommand('insertText', false, text);
            updateDescriptionCharCount();
        });
    }

    /* ---------- ALWAYS-LIST BULLET EDITOR (FEATURES) ---------- */
    function ensureFeatureListStructure(editor) {
        let list = editor.querySelector('ul');
        if (!list) {
            editor.innerHTML = '<ul><li><br></li></ul>';
            list = editor.querySelector('ul');
        }
        Array.from(editor.children).forEach(function(child) {
            if (child !== list) {
                const text = child.textContent.trim();
                if (text) {
                    const li = document.createElement('li');
                    li.textContent = text;
                    list.appendChild(li);
                }
                child.remove();
            }
        });
        if (list.children.length === 0) {
            const li = document.createElement('li');
            li.innerHTML = '<br>';
            list.appendChild(li);
        }
        return list;
    }

    function syncFeatureEditor(key) {
        const editor = document.getElementById(`${key}-editor`);
        const hiddenContainer = document.getElementById(`${key}-hidden-inputs`);
        const placeholder = document.getElementById(`${key}-placeholder`);
        const badge = document.getElementById(`${key}-item-count`);
        if (!editor || !hiddenContainer) return;

        const list = ensureFeatureListStructure(editor);
        const items = [];
        list.querySelectorAll('li').forEach(function(li) {
            const text = (li.innerText || '').replace(/\u200B/g, '').trim();
            if (text.length > 0) {
                const safeHtml = sanitizeInlineHtml(li.innerHTML);
                items.push(safeHtml || escapeHtml(text));
            }
        });

        hiddenContainer.innerHTML = '';
        items.forEach(function(item) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `${key}[]`;
            input.value = item;
            hiddenContainer.appendChild(input);
        });

        if (placeholder) {
            const anyText = (editor.innerText || '').replace(/\u200B/g, '').trim().length > 0;
            placeholder.classList.toggle('hidden', anyText);
        }
        if (badge) badge.textContent = `${items.length} ${items.length === 1 ? 'item' : 'items'}`;
    }

    function execFeatureCmd(key, cmd) {
        const editor = document.getElementById(`${key}-editor`);
        if (!editor) return;
        editor.focus();
        ensureFeatureListStructure(editor);
        document.execCommand(cmd, false, null);
        syncFeatureEditor(key);
    }

    function placeCaretInLi(li, toEnd = false) {
        const sel = window.getSelection();
        const range = document.createRange();
        if (toEnd && li.lastChild) {
            range.selectNodeContents(li);
            range.collapse(false);
        } else {
            range.setStart(li, 0);
            range.collapse(true);
        }
        sel.removeAllRanges();
        sel.addRange(range);
    }

    function initFeatureListEditor() {
        const key = 'features';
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
    }

    /* ---------- MAP PREVIEW ---------- */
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
        if (!rawMapUrl) {
            applyMapEmbedUrl(null);
            return;
        }

        const directEmbed = extractDirectGoogleMapsEmbedUrl(rawMapUrl);
        if (directEmbed) {
            applyMapEmbedUrl(directEmbed);
            return;
        }

        if (resolvedMapCache.has(rawMapUrl)) {
            applyMapEmbedUrl(resolvedMapCache.get(rawMapUrl) || null);
            return;
        }

        if (resolveMapAbort) resolveMapAbort.abort();
        resolveMapAbort = new AbortController();

        try {
            const csrfToken = document.querySelector('#car-form input[name="_token"]')?.value || '';
            const res = await fetch(resolveMapEndpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ url: rawMapUrl }),
                signal: resolveMapAbort.signal,
            });
            const data = await res.json();
            const resolvedEmbed = data?.embed_url || null;
            resolvedMapCache.set(rawMapUrl, resolvedEmbed);
            applyMapEmbedUrl(resolvedEmbed);
        } catch (err) {
            if (err.name === 'AbortError') return;
            applyMapEmbedUrl(null);
        }
    }

    /* ---------- GALLERY & SERVER MEDIA LIBRARY ---------- */
    function resolveAssetUrl(path) {
        if (!path) return '';
        if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) return path;
        return `/${path}`;
    }

    function checkEmptyGallery() {
        const emptyMsg = document.getElementById('empty-gallery-msg');
        const grid = document.getElementById('gallery-preview-grid');
        if (!emptyMsg || !grid) return;
        const cards = grid.querySelectorAll('.gallery-preview-card');
        emptyMsg.style.display = cards.length === 0 ? 'block' : 'none';
    }

    function setAsPrimary(primaryKey) {
        if (!primaryKey) return;
        document.getElementById('primary-image-input').value = primaryKey;

        document.querySelectorAll('#gallery-preview-grid .gallery-preview-card').forEach(function(card) {
            const isMatch = card.dataset.primaryKey === primaryKey;
            const starIcon = card.querySelector('.select-star-btn i');
            const coverPill = card.querySelector('.cover-pill');
            if (starIcon) {
                starIcon.classList.toggle('text-amber-400', isMatch);
                starIcon.classList.toggle('text-slate-400', !isMatch);
                starIcon.classList.toggle('hover:text-amber-400', !isMatch);
            }
            if (coverPill) coverPill.classList.toggle('hidden', !isMatch);
        });
    }

    function ensurePrimarySelection() {
        const currentPrimary = document.getElementById('primary-image-input')?.value || '';
        const cards = Array.from(document.querySelectorAll('#gallery-preview-grid .gallery-preview-card'));
        const hasMatch = cards.some(c => c.dataset.primaryKey === currentPrimary);
        if (!hasMatch) {
            if (cards.length > 0) setAsPrimary(cards[0].dataset.primaryKey);
            else document.getElementById('primary-image-input').value = '';
        }
    }

    function appendSavedGalleryCard(rawPath) {
        const grid = document.getElementById('gallery-preview-grid');
        const emptyMsg = document.getElementById('empty-gallery-msg');
        if (!grid) return;

        const existingCard = Array.from(grid.querySelectorAll('.gallery-preview-card'))
            .find(c => c.dataset.primaryKey === rawPath);
        if (existingCard) return;

        const resolvedSrc = resolveAssetUrl(rawPath);
        const cardId = `preview-saved-${galleryCardCounter++}`;
        const card = document.createElement('div');
        card.id = cardId;
        card.className = 'relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm gallery-preview-card saved-gallery-card';
        card.dataset.primaryKey = rawPath;
        card.dataset.imageSrc = resolvedSrc;

        card.innerHTML = `
            <input type="hidden" name="images[]" value="${escapeHtml(rawPath)}">
            <img src="${escapeHtml(resolvedSrc)}" class="w-full h-full object-cover" onerror="this.src='https://placehold.co/600x400?text=Image+Not+Found'">
            <span class="cover-pill hidden absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                    <i class="fa-solid fa-star text-slate-400 hover:text-amber-400"></i>
                </button>
                <button type="button" onclick="removeSavedGalleryImage(this)" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                </button>
            </div>
        `;

        grid.insertBefore(card, emptyMsg);
        checkEmptyGallery();
        ensurePrimarySelection();
    }

    async function removeSavedGalleryImage(btn) {
        const card = btn.closest('.gallery-preview-card');
        if (!card) return;
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({
                title: 'Remove Gallery Image',
                message: 'Are you sure you want to remove this image from the gallery?',
            })
            : window.confirm('Are you sure you want to remove this image from the gallery?');
        if (!confirmed) return;

        card.remove();
        checkEmptyGallery();
        ensurePrimarySelection();
    }

    function syncFileInput() {
        const input = document.getElementById('image-files-input');
        if (!input) return;
        const dt = new DataTransfer();
        selectedLocalFiles.forEach(item => dt.items.add(item.file));
        input.files = dt.files;
    }

    function handleFileSelect(input) {
        const files = Array.from(input.files || []);
        if (!files.length) return;
        const grid = document.getElementById('gallery-preview-grid');
        const emptyMsg = document.getElementById('empty-gallery-msg');

        files.forEach(function(file) {
            if (!file.type.startsWith('image/')) return;
            const localId = `local-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
            const primaryKey = `local:${localId}`;
            const objectUrl = URL.createObjectURL(file);

            selectedLocalFiles.push({ id: localId, file, objectUrl, primaryKey });

            const card = document.createElement('div');
            card.className = 'relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-white shadow-sm gallery-preview-card local-gallery-card';
            card.dataset.primaryKey = primaryKey;
            card.dataset.imageSrc = objectUrl;
            card.dataset.localId = localId;

            card.innerHTML = `
                <img src="${escapeHtml(objectUrl)}" class="w-full h-full object-cover">
                <span class="cover-pill hidden absolute top-1.5 left-1.5 bg-amber-400 text-slate-900 text-[8px] font-extrabold uppercase px-1.5 py-0.5 rounded shadow-sm z-10">Cover</span>
                <span class="absolute bottom-1.5 left-1.5 bg-slate-900/70 text-white text-[8px] font-bold uppercase px-1.5 py-0.5 rounded z-10">New Upload</span>
                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2 z-10">
                    <button type="button" onclick="setAsPrimary(this.closest('.gallery-preview-card').dataset.primaryKey)" class="w-7 h-7 bg-white/90 backdrop-blur rounded-full flex items-center justify-center shadow-sm select-star-btn cursor-pointer" title="Set as Cover Image">
                        <i class="fa-solid fa-star text-slate-400 hover:text-amber-400"></i>
                    </button>
                    <button type="button" onclick="removeLocalFile('${localId}', this)" class="w-7 h-7 bg-white/90 hover:bg-rose-50 backdrop-blur rounded-full flex items-center justify-center shadow-sm text-rose-500 hover:text-rose-600 cursor-pointer" title="Remove Image">
                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                    </button>
                </div>
            `;
            grid.insertBefore(card, emptyMsg);
        });

        syncFileInput();
        checkEmptyGallery();
        ensurePrimarySelection();
    }

    async function removeLocalFile(localId, btn) {
        const idx = selectedLocalFiles.findIndex(item => item.id === localId);
        const itemName = idx !== -1 ? (selectedLocalFiles[idx].file?.name || '') : '';
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({
                title: 'Remove Image',
                message: 'Are you sure you want to remove this uploaded image?',
                item: itemName,
            })
            : window.confirm('Are you sure you want to remove this uploaded image?');
        if (!confirmed) return;

        if (idx !== -1) {
            URL.revokeObjectURL(selectedLocalFiles[idx].objectUrl);
            selectedLocalFiles.splice(idx, 1);
            syncFileInput();
        }
        const card = btn.closest('.gallery-preview-card');
        if (card) card.remove();
        checkEmptyGallery();
        ensurePrimarySelection();
    }

    function openServerMediaModal() {
        const modal = document.getElementById('server-media-modal');
        if (!modal) return;
        selectedServerPaths.clear();
        updateServerMediaSelectionCount();
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        loadServerMedia(false);
    }

    function closeServerMediaModal() {
        const modal = document.getElementById('server-media-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    async function loadServerMedia(forceRefresh = false) {
        if (serverMediaLoaded && !forceRefresh) {
            renderServerMediaGrid();
            return;
        }
        const loading = document.getElementById('server-media-loading');
        const empty = document.getElementById('server-media-empty');
        const grid = document.getElementById('server-media-grid');

        loading.classList.remove('hidden');
        empty.classList.add('hidden');
        grid.classList.add('hidden');

        try {
            const res = await fetch(@json(route('admin.tours.server-images')), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            serverMediaFiles = Array.isArray(data?.images) ? data.images : [];
            serverMediaLoaded = true;
            renderServerMediaGrid();
        } catch (err) {
            loading.classList.add('hidden');
            empty.classList.remove('hidden');
        }
    }

    function renderServerMediaGrid() {
        const loading = document.getElementById('server-media-loading');
        const empty = document.getElementById('server-media-empty');
        const grid = document.getElementById('server-media-grid');
        const searchVal = (document.getElementById('server-media-search')?.value || '').trim().toLowerCase();

        loading.classList.add('hidden');

        const existingPaths = new Set(
            Array.from(document.querySelectorAll('#gallery-preview-grid input[name="images[]"]')).map(el => el.value)
        );
        const filtered = serverMediaFiles.filter(item =>
            !searchVal || (item.name || '').toLowerCase().includes(searchVal) || (item.path || '').toLowerCase().includes(searchVal)
        );

        if (!filtered.length) {
            grid.classList.add('hidden');
            empty.classList.remove('hidden');
            return;
        }

        empty.classList.add('hidden');
        grid.classList.remove('hidden');
        grid.innerHTML = '';

        filtered.forEach(function(item) {
            const isSelected = selectedServerPaths.has(item.path);
            const alreadyAdded = existingPaths.has(item.path);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `relative group rounded-xl overflow-hidden border text-left transition cursor-pointer ${
                isSelected ? 'border-primary ring-2 ring-primary/30' : 'border-slate-200 hover:border-slate-300'
            }`;
            btn.onclick = function() {
                if (selectedServerPaths.has(item.path)) selectedServerPaths.delete(item.path);
                else selectedServerPaths.add(item.path);
                renderServerMediaGrid();
                updateServerMediaSelectionCount();
            };

            btn.innerHTML = `
                <div class="aspect-video bg-slate-100 relative overflow-hidden">
                    <img src="${escapeHtml(item.url || resolveAssetUrl(item.path))}" class="w-full h-full object-cover" loading="lazy">
                    ${isSelected ? '<span class="absolute top-2 right-2 w-6 h-6 rounded-full bg-primary text-white flex items-center justify-center text-[11px] shadow"><i class="fa-solid fa-check"></i></span>' : ''}
                    ${alreadyAdded ? '<span class="absolute top-2 left-2 px-1.5 py-0.5 rounded bg-slate-900/75 text-white text-[9px] font-bold">In Gallery</span>' : ''}
                </div>
                <div class="p-2 bg-white">
                    <p class="text-[11px] font-semibold text-slate-700 truncate">${escapeHtml(item.name || item.path)}</p>
                </div>
            `;
            grid.appendChild(btn);
        });
    }

    function updateServerMediaSelectionCount() {
        const countEl = document.getElementById('server-media-selected-count');
        const confirmBtn = document.getElementById('server-media-confirm-btn');
        const count = selectedServerPaths.size;
        if (countEl) countEl.textContent = `${count} ${count === 1 ? 'file' : 'files'} selected`;
        if (confirmBtn) confirmBtn.disabled = count === 0;
    }

    function addSelectedServerMedia() {
        selectedServerPaths.forEach(path => appendSavedGalleryCard(path));
        closeServerMediaModal();
    }

    function syncSavedGallery(images, primaryImage) {
        const filesInput = document.getElementById('image-files-input');
        const hadLocalFiles = selectedLocalFiles.length > 0 || (filesInput && filesInput.files && filesInput.files.length > 0);
        if (!hadLocalFiles) return;

        selectedLocalFiles.forEach(item => {
            if (item.objectUrl) URL.revokeObjectURL(item.objectUrl);
        });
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

    /* ---------- PREVIEW ---------- */
    function renderCarPreview() {
        syncFeatureEditor('features');
        updateDescriptionCharCount();

        const name = document.getElementById('name')?.value.trim() || '';
        const category = document.getElementById('category')?.value || 'Sedan';
        const priceVal = parseFloat(document.getElementById('price')?.value || '0') || 0;
        const passengers = document.getElementById('passengers')?.value || '4';
        const transmission = document.getElementById('transmission')?.value || 'Manual';
        const bags = document.getElementById('bags')?.value || '2';
        const doors = document.getElementById('doors')?.value || '4';
        const isActive = document.getElementById('is_active')?.checked ?? true;
        const isFeatured = document.getElementById('is_featured')?.checked ?? false;
        const description = document.getElementById('description')?.value.trim() || '';

        const statusBadge = document.getElementById('preview-status-badge');
        if (statusBadge) {
            statusBadge.textContent = isActive ? 'Active' : 'Draft (Inactive)';
            statusBadge.className = isActive
                ? 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200'
                : 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200';
        }

        document.getElementById('preview-featured-badge').classList.toggle('hidden', !isFeatured);
        document.getElementById('preview-category-badge').textContent = category;
        document.getElementById('preview-name').textContent = name || 'Untitled Vehicle';
        document.getElementById('preview-subline').textContent = `${transmission} • ${passengers} Passengers • ${bags} Bags`;
        document.getElementById('preview-price').textContent = '₹' + priceVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        document.getElementById('preview-passengers').textContent = `${passengers} Seats`;
        document.getElementById('preview-transmission').textContent = transmission;
        document.getElementById('preview-bags').textContent = `${bags} Bags`;
        document.getElementById('preview-doors').textContent = `${doors} Doors`;

        const descEl = document.getElementById('preview-description');
        if (descEl) {
            if (!description) {
                descEl.innerHTML = '<span class="text-slate-400 italic">No description entered yet.</span>';
            } else {
                const hasHtml = /<[a-z][\s\S]*>/i.test(description);
                descEl.innerHTML = hasHtml ? sanitizeEditorHtml(description) : escapeHtml(description).replace(/\n/g, '<br>');
            }
        }

        const featureValues = Array.from(document.querySelectorAll('#features-hidden-inputs input')).map(el => el.value.trim()).filter(Boolean);
        const featuresEl = document.getElementById('preview-features');
        if (featuresEl) {
            featuresEl.innerHTML = featureValues.length
                ? featureValues.map(v => `<li class="flex items-start gap-2"><i class="fa-solid fa-check text-primary mt-0.5 text-[10px]"></i><span>${sanitizeInlineHtml(v)}</span></li>`).join('')
                : '<li class="text-slate-400 italic">No features added yet.</li>';
        }

        const previewCards = Array.from(document.querySelectorAll('#gallery-preview-grid .gallery-preview-card'));
        const primaryKey = document.getElementById('primary-image-input')?.value || '';
        const coverImgEl = document.getElementById('preview-cover-img');
        const coverBadgeEl = document.getElementById('preview-cover-badge');
        const thumbsEl = document.getElementById('preview-thumbs');

        if (previewCards.length > 0) {
            const primaryCard = previewCards.find(c => c.dataset.primaryKey === primaryKey) || previewCards[0];
            coverImgEl.src = primaryCard.dataset.imageSrc;
            coverBadgeEl.textContent = `${previewCards.length} ${previewCards.length === 1 ? 'Photo' : 'Photos'} • Primary Cover`;

            if (previewCards.length > 1) {
                thumbsEl.innerHTML = '';
                previewCards.forEach(function(card) {
                    const isMain = card === primaryCard;
                    const div = document.createElement('div');
                    div.className = `rounded-lg overflow-hidden aspect-video border-2 ${isMain ? 'border-amber-400 ring-2 ring-amber-400/20' : 'border-slate-200'} bg-slate-100`;
                    div.innerHTML = `<img src="${escapeHtml(card.dataset.imageSrc)}" class="w-full h-full object-cover" alt="Thumbnail preview">`;
                    thumbsEl.appendChild(div);
                });
                thumbsEl.classList.remove('hidden');
            } else {
                thumbsEl.classList.add('hidden');
            }
        } else {
            coverImgEl.src = 'https://placehold.co/1200x600?text=No+Vehicle+Cover+Selected';
            coverBadgeEl.textContent = 'Default Placeholder (No Gallery Photos Yet)';
            thumbsEl.classList.add('hidden');
        }

        updateMapPreviews();
    }

    /* ---------- VALIDATION & AJAX SAVE ---------- */
    function validateTabPanel(tabKey) {
        const panel = document.querySelector(`[data-car-panel="${tabKey}"]`);
        if (!panel) return true;
        const requiredInputs = panel.querySelectorAll('input[required], textarea[required], select[required]');
        for (const el of requiredInputs) {
            if (!el.checkValidity()) {
                goToCarTab(tabKey);
                el.focus();
                el.reportValidity();
                return false;
            }
        }
        return true;
    }

    function resolveErrorTab(fieldName) {
        const key = String(fieldName || '').split('.')[0];
        if (['passengers', 'transmission', 'bags', 'doors', 'map_url'].includes(key)) return 'specs';
        if (key === 'features') return 'features';
        if (['images', 'image_files', 'primary_image'].includes(key)) return 'gallery';
        if (['slug', 'seo', 'seo_og_image_file', 'seo_twitter_image_file'].includes(key)) return 'seo';
        return 'general';
    }

    document.addEventListener('DOMContentLoaded', function() {
        initDescriptionEditor();
        initFeatureListEditor();
        ensurePrimarySelection();

        const tabButtons = Array.from(document.querySelectorAll('.car-tab-btn'));
        tabButtons.forEach(function(btn, idx) {
            btn.addEventListener('click', () => goToCarTab(btn.getAttribute('data-car-tab')));
            btn.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    const n = tabButtons[(idx + 1) % tabButtons.length];
                    n.focus();
                    goToCarTab(n.getAttribute('data-car-tab'));
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    const p = tabButtons[(idx - 1 + tabButtons.length) % tabButtons.length];
                    p.focus();
                    goToCarTab(p.getAttribute('data-car-tab'));
                }
            });
        });

        let mapPreviewDebounce = null;
        document.getElementById('map_url')?.addEventListener('input', function() {
            clearTimeout(mapPreviewDebounce);
            mapPreviewDebounce = setTimeout(updateMapPreviews, 350);
        });
        document.getElementById('map_url')?.addEventListener('change', updateMapPreviews);
        updateMapPreviews();

        const form = document.getElementById('car-form');
        const saveBtn = document.getElementById('car-save-btn');
        const saveIcon = document.getElementById('car-save-icon');
        const saveLabel = document.getElementById('car-save-label');
        const ajaxErrorBox = document.getElementById('car-ajax-errors');
        const ajaxErrorList = document.getElementById('car-ajax-errors-list');

        if (!form) return;

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            updateDescriptionCharCount();
            syncFeatureEditor('features');

            const isFinalTab = currentCarTab === 'preview';
            if (isFinalTab) {
                if (!validateTabPanel('general') || !validateTabPanel('specs')) return;
            } else if (!validateTabPanel(currentCarTab)) {
                return;
            }

            ajaxErrorBox?.classList.add('hidden');
            if (ajaxErrorList) ajaxErrorList.innerHTML = '';

            if (saveBtn) saveBtn.disabled = true;
            if (saveIcon) saveIcon.className = 'fa-solid fa-circle-notch fa-spin text-[11px]';
            if (saveLabel) saveLabel.textContent = 'Saving...';

            const stepInput = form.querySelector('input[name="step_save"]');
            if (stepInput) stepInput.value = isFinalTab ? '0' : '1';

            try {
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: formData,
                });

                const contentType = res.headers.get('content-type') || '';
                const data = contentType.includes('application/json') ? await res.json() : null;

                if (!res.ok) {
                    if (res.status === 422 && data?.errors) {
                        const fieldNames = Object.keys(data.errors);
                        if (fieldNames.length) goToCarTab(resolveErrorTab(fieldNames[0]));

                        if (ajaxErrorList && ajaxErrorBox) {
                            Object.values(data.errors).flat().forEach(function(msg) {
                                const li = document.createElement('li');
                                li.textContent = msg;
                                ajaxErrorList.appendChild(li);
                            });
                            ajaxErrorBox.classList.remove('hidden');
                        }
                        showCarToast('Validation Error', Object.values(data.errors).flat()[0] || 'Please check the highlighted fields.', true);
                    } else {
                        showCarToast('Save Failed', data?.message || 'An unexpected error occurred while saving.', true);
                    }
                    return;
                }

                if (data?.car) {
                    if (Array.isArray(data.car.images)) {
                        syncSavedGallery(data.car.images, data.car.primary_image || '');
                    }
                    if (typeof data.car.map_url === 'string' && data.car.map_url.trim() !== '') {
                        const mapInput = document.getElementById('map_url');
                        if (mapInput) mapInput.value = data.car.map_url;
                        updateMapPreviews();
                    }
                    if (data.car.seo && typeof window.syncSavedSeoImages === 'function') {
                        window.syncSavedSeoImages(data.car.seo);
                    }
                    if (typeof data.car.slug === 'string') {
                        window.syncSavedSeoSlug?.(data.car.slug);
                    }
                }

                if (isFinalTab && data?.redirect_url) {
                    showCarToast('Vehicle Saved', data?.message || 'Vehicle saved successfully.');
                    setTimeout(() => { window.location.href = data.redirect_url; }, 350);
                    return;
                }

                const idx = carTabsOrder.indexOf(currentCarTab);
                const nextTab = carTabsOrder[idx + 1] || currentCarTab;

                if (data?.redirect_url && !document.getElementById('car-form-method-override')) {
                    const targetUrl = new URL(data.redirect_url, window.location.origin);
                    targetUrl.searchParams.set('tab', nextTab);
                    showCarToast('Saved', data?.message || 'Section saved successfully.');
                    setTimeout(() => { window.location.href = targetUrl.toString(); }, 300);
                    return;
                }

                showCarToast('Saved', data?.message || 'Section saved successfully.');
                if (idx >= 0 && idx < carTabsOrder.length - 1) {
                    goToCarTab(nextTab);
                }
            } catch (err) {
                showCarToast('Network Error', 'Could not reach the server. Please try again.', true);
            } finally {
                if (saveBtn) saveBtn.disabled = false;
                if (saveIcon) saveIcon.className = 'fa-solid fa-check text-[11px]';
                if (saveLabel) saveLabel.textContent = 'Save';
            }
        });
    });
</script>
@endpush
