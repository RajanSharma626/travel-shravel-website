@extends('admin.layout')

@php
    $resolvedPageTitle = match ($moduleScope ?? null) {
        'destinations' => 'Destinations',
        'hotel_rooms' => 'Hotels — Rooms',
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
        @elseif(($moduleScope ?? null) === 'hotel_rooms')
            @php
                $roomTypeCount = isset($itemsByCategory['room_types']) ? $itemsByCategory['room_types']->count() : 0;
            @endphp
            <div class="border-b border-slate-200 px-5 sm:px-6 py-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center">
                        <i class="fa-solid fa-door-open text-xs"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <span>Room Types</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-primary">{{ $roomTypeCount }}</span>
                        </h3>
                        <p class="text-[11px] text-slate-400">Add reusable hotel room types first, then select them when adding or editing hotels</p>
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
                                    @elseif ($catKey === 'room_types')
                                        <th class="py-3 px-4">Room Type</th>
                                        <th class="py-3 px-4">Price / Night</th>
                                        <th class="py-3 px-4">Capacity</th>
                                        <th class="py-3 px-4">Description</th>
                                        <th class="py-3 px-4">Gallery</th>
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
                                        $itemMeta = is_array($item->meta) ? $item->meta : [];
                                        $destCountry = $itemMeta['country'] ?? $item->code ?? '';
                                        $destLocations = is_array($itemMeta['locations'] ?? null) ? $itemMeta['locations'] : [];
                                        $roomPrice = isset($itemMeta['price']) && $itemMeta['price'] !== '' ? (float) $itemMeta['price'] : null;
                                        $roomAgentPrice = isset($itemMeta['agent_price']) && $itemMeta['agent_price'] !== '' ? (float) $itemMeta['agent_price'] : null;
                                        $roomCapacity = trim((string) ($itemMeta['capacity'] ?? $item->code ?? ''));
                                        $roomDesc = trim((string) ($itemMeta['description'] ?? ''));
                                        $roomGallery = is_array($itemMeta['gallery'] ?? null) ? array_values(array_filter($itemMeta['gallery'])) : [];
                                    @endphp
                                    <tr class="hover:bg-slate-50/60 transition">
                                        <td class="py-3 px-4 text-slate-400 font-semibold w-12">{{ $loop->iteration }}</td>
                                        <td class="py-3 px-4 font-semibold text-slate-800">
                                            @if ($catKey === 'room_types')
                                                <div class="flex items-center gap-2.5">
                                                    <div class="w-10 h-8 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                                                        @if (!empty($roomGallery[0]))
                                                            <img src="{{ $roomGallery[0] }}" alt="{{ $item->name }}" class="w-full h-full object-cover">
                                                        @else
                                                            <i class="fa-solid fa-door-open text-slate-300 text-xs"></i>
                                                        @endif
                                                    </div>
                                                    <span>{{ $item->name }}</span>
                                                </div>
                                            @else
                                                {{ $item->name }}
                                            @endif
                                        </td>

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
                                        @elseif ($catKey === 'room_types')
                                            <td class="py-3 px-4 font-semibold text-slate-700 whitespace-nowrap">
                                                {{ $roomPrice !== null ? '₹' . number_format($roomPrice, fmod($roomPrice, 1) === 0.0 ? 0 : 2) : '—' }}
                                                @if ($roomAgentPrice !== null && $roomAgentPrice > 0)
                                                    <span class="block text-[10px] font-semibold text-amber-700 mt-0.5">
                                                        Agent: ₹{{ number_format($roomAgentPrice, fmod($roomAgentPrice, 1) === 0.0 ? 0 : 2) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $roomCapacity !== '' ? $roomCapacity : '—' }}</td>
                                            <td class="py-3 px-4 text-slate-500 max-w-xs">
                                                @php
                                                    $roomDescPlain = trim(html_entity_decode(strip_tags($roomDesc), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                                                @endphp
                                                <p class="line-clamp-2 text-[11px]">{{ $roomDescPlain !== '' ? $roomDescPlain : '—' }}</p>
                                            </td>
                                            <td class="py-3 px-4 whitespace-nowrap">
                                                @if (count($roomGallery) > 0)
                                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-primary border border-blue-100 text-[10px] font-semibold">
                                                        {{ count($roomGallery) }} {{ count($roomGallery) === 1 ? 'photo' : 'photos' }}
                                                    </span>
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
                                                    onclick='openEditMasterModal(@json($item->id), @json($catKey), @json($singularLabel), @json($item->name), @json($item->code ?? ''), {{ $item->is_active ? "true" : "false" }}, @json($catMeta), @json($destCountry), @json($destLocations), @json($itemMeta))'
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
                                        <td colspan="{{ $catKey === 'destinations' ? 5 : ($catKey === 'room_types' ? 7 : 4) }}" class="py-10 text-center text-slate-400 text-xs italic">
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
    <div id="master-modal-dialog" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
            <h3 id="master-modal-title" class="text-sm font-bold text-slate-900">Add Master Data</h3>
            <button type="button" onclick="closeMasterModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <form id="master-modal-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.master-data.store') }}" class="p-5 space-y-4 overflow-y-auto">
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

            {{-- Room Types: Price, Agent Price, Capacity, Description, Gallery --}}
            <div id="master-modal-room-fields-wrap" class="hidden space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label for="master-modal-room-price" class="block text-xs font-semibold text-slate-700 mb-1.5">Price / Night (₹)</label>
                        <input type="number" step="0.01" min="0" name="price" id="master-modal-room-price" placeholder="e.g. 4500"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
                    </div>
                    <div>
                        <label for="master-modal-room-agent-price" class="block text-xs font-semibold text-amber-800 mb-1.5">Agent Price / Night (₹)</label>
                        <input type="number" step="0.01" min="0" name="agent_price" id="master-modal-room-agent-price" placeholder="Optional (same as normal)"
                            class="w-full px-3.5 py-2.5 border border-amber-200 bg-amber-50/30 rounded-lg text-xs outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition">
                    </div>
                    <div>
                        <label for="master-modal-room-capacity" class="block text-xs font-semibold text-slate-700 mb-1.5">Capacity</label>
                        <input type="text" name="capacity" id="master-modal-room-capacity" placeholder="e.g. 2 Adults, 1 Child"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
                    </div>
                </div>

                <div>
                    <label onclick="document.getElementById('master-modal-room-desc-editor')?.focus()" class="block text-xs font-semibold text-slate-700 mb-1.5 cursor-pointer">Room Description</label>
                    <div class="border border-slate-200 rounded-xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                        <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200">
                            <select data-room-block
                                class="text-[11px] font-semibold text-slate-600 bg-white border border-slate-200 rounded-md px-2 py-1 outline-none cursor-pointer">
                                <option value="P">Normal</option>
                                <option value="H3">Subheading</option>
                                <option value="H4">Section Title</option>
                            </select>
                            <div class="w-px h-4 bg-slate-200 mx-1"></div>
                            <button type="button" data-room-cmd="bold" title="Bold" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-bold text-[11px]"></i></button>
                            <button type="button" data-room-cmd="italic" title="Italic" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-italic text-[11px]"></i></button>
                            <button type="button" data-room-cmd="underline" title="Underline" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-underline text-[11px]"></i></button>
                            <div class="w-px h-4 bg-slate-200 mx-1"></div>
                            <button type="button" data-room-cmd="insertUnorderedList" title="Bullet List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ul text-[11px]"></i></button>
                            <button type="button" data-room-cmd="insertOrderedList" title="Numbered List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ol text-[11px]"></i></button>
                            <button type="button" data-room-indent="2" title="Increase Indent (Tab)" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-indent text-[11px]"></i></button>
                            <button type="button" data-room-indent="-2" title="Decrease Indent (Shift+Tab)" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-outdent text-[11px]"></i></button>
                            <div class="w-px h-4 bg-slate-200 mx-1"></div>
                            <button type="button" data-room-link title="Insert Link" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-link text-[11px]"></i></button>
                            <button type="button" data-room-cmd="removeFormat" title="Clear Formatting" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-eraser text-[11px]"></i></button>
                            <button type="button" data-room-cmd="undo" title="Undo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-left text-[11px]"></i></button>
                            <button type="button" data-room-cmd="redo" title="Redo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-right text-[11px]"></i></button>
                        </div>
                        <div class="relative">
                            <div id="master-modal-room-desc-editor"
                                class="min-h-[120px] max-h-[240px] overflow-y-auto px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed outline-none [&_p]:mb-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-1.5 [&_h3]:text-sm [&_h3]:font-bold [&_h4]:text-xs [&_h4]:font-bold [&_blockquote]:border-l-2 [&_blockquote]:border-primary/40 [&_blockquote]:pl-3 [&_a]:text-primary [&_a]:underline"
                                contenteditable="true"></div>
                            <div id="master-modal-room-desc-placeholder"
                                class="pointer-events-none absolute top-2.5 left-3.5 text-xs text-slate-400">
                                Describe bed type, room size, view, balcony, bathroom amenities...
                            </div>
                        </div>
                    </div>
                    <textarea name="description" id="master-modal-room-description" rows="3" class="hidden"></textarea>
                </div>

                <div>
                    <label for="master-modal-room-gallery-files" class="block text-xs font-semibold text-slate-700 mb-1.5">Room Gallery</label>
                    <div class="border-2 border-dashed border-slate-200 hover:border-primary/50 transition rounded-xl p-4 bg-slate-50/50 text-center relative cursor-pointer">
                        <input type="file" name="room_gallery_files[]" id="master-modal-room-gallery-files" multiple accept="image/*"
                            onchange="handleRoomTypeGallerySelect(this)"
                            class="absolute inset-0 opacity-0 cursor-pointer">
                        <div class="space-y-1 pointer-events-none">
                            <i class="fa-solid fa-images text-2xl text-slate-400"></i>
                            <p class="text-xs font-semibold text-slate-700">Click or drop room images</p>
                            <p class="text-[10px] text-slate-400">Supports multiple JPEG, PNG, WEBP photos</p>
                        </div>
                    </div>
                    <div id="master-modal-room-gallery-hidden"></div>
                    <div id="master-modal-room-gallery-grid" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 mt-3 hidden"></div>
                </div>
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
        syncRoomDescriptionEditor();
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

    let roomTypeExistingGallery = [];
    let roomTypeSelectedFiles = [];

    function sanitizeRoomIndentStyle(styleValue) {
        const allowed = [];
        String(styleValue || '').split(';').forEach(function(rule) {
            const idx = rule.indexOf(':');
            if (idx === -1) return;
            const prop = rule.slice(0, idx).trim().toLowerCase();
            const val = rule.slice(idx + 1).trim();
            if ((prop === 'margin-left' || prop === 'padding-left' || prop === 'text-indent') &&
                /^-?\d+(?:\.\d+)?(?:px|rem|em|pt|%)$/i.test(val)) {
                allowed.push(`${prop}: ${val}`);
            }
        });
        return allowed.join('; ');
    }

    function sanitizeRoomDescriptionHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A', 'BLOCKQUOTE']);
        const indentableTags = new Set(['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'UL', 'OL', 'LI']);

        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    let target = child;
                    if (target.tagName === 'DIV') {
                        const p = document.createElement('p');
                        const safeStyle = sanitizeRoomIndentStyle(target.getAttribute('style'));
                        if (safeStyle) p.setAttribute('style', safeStyle);
                        while (target.firstChild) p.appendChild(target.firstChild);
                        target.replaceWith(p);
                        target = p;
                    }
                    if (!allowedTags.has(target.tagName)) {
                        target.replaceWith(document.createTextNode(target.textContent || ''));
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
                                const safeStyle = sanitizeRoomIndentStyle(attr.value);
                                if (safeStyle) target.setAttribute('style', safeStyle);
                                else target.removeAttribute(attr.name);
                            } else if (!(target.tagName === 'A' && (name === 'target' || name === 'rel'))) {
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

    function syncRoomDescriptionEditor() {
        const editor = document.getElementById('master-modal-room-desc-editor');
        const textarea = document.getElementById('master-modal-room-description');
        const placeholder = document.getElementById('master-modal-room-desc-placeholder');
        if (!editor || !textarea) return;

        const plainText = (editor.innerText || '').replace(/\u00A0/g, ' ').trim();
        const isEmpty = plainText.length === 0 && !editor.querySelector('ul, ol');
        textarea.value = isEmpty ? '' : sanitizeRoomDescriptionHtml(editor.innerHTML).trim();
        if (placeholder) placeholder.classList.toggle('hidden', !isEmpty);
    }

    function setRoomDescriptionEditorContent(raw) {
        const editor = document.getElementById('master-modal-room-desc-editor');
        if (!editor) return;
        const val = String(raw || '').trim();
        if (!val) {
            editor.innerHTML = '';
        } else {
            const looksLikeHtml = /<[a-z][\s\S]*>/i.test(val);
            editor.innerHTML = sanitizeRoomDescriptionHtml(looksLikeHtml ? val : escapeMasterHtml(val).replace(/\r\n|\r|\n/g, '<br>'));
        }
        syncRoomDescriptionEditor();
    }

    function adjustRoomDescriptionIndent(deltaRem) {
        const editor = document.getElementById('master-modal-room-desc-editor');
        if (!editor) return;
        editor.focus();
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return;
        let node = sel.anchorNode;
        if (!node || !editor.contains(node)) return;
        if (node.nodeType === Node.TEXT_NODE) node = node.parentElement;

        if (node?.closest?.('li')) {
            document.execCommand(deltaRem > 0 ? 'indent' : 'outdent', false, null);
            syncRoomDescriptionEditor();
            return;
        }
        let block = node?.closest?.('p, h2, h3, h4, blockquote, div');
        if (!block || block === editor || !editor.contains(block)) {
            document.execCommand('formatBlock', false, 'P');
            let uNode = window.getSelection()?.anchorNode;
            if (uNode && uNode.nodeType === Node.TEXT_NODE) uNode = uNode.parentElement;
            block = uNode?.closest?.('p, h2, h3, h4, blockquote, div');
        }
        if (block && block !== editor && editor.contains(block)) {
            const curr = parseFloat(block.style.marginLeft || '0') || 0;
            const next = Math.max(0, Math.min(12, Math.round((curr + deltaRem) * 10) / 10));
            block.style.marginLeft = next > 0 ? `${next}rem` : '';
            if (!block.getAttribute('style')) block.removeAttribute('style');
        }
        syncRoomDescriptionEditor();
    }

    (function initRoomDescriptionEditorEvents() {
        const wrap = document.getElementById('master-modal-room-fields-wrap');
        const editor = document.getElementById('master-modal-room-desc-editor');
        if (!wrap || !editor || editor.dataset.ready === '1') return;
        editor.dataset.ready = '1';

        editor.addEventListener('input', syncRoomDescriptionEditor);
        editor.addEventListener('blur', syncRoomDescriptionEditor);
        editor.addEventListener('keydown', function(e) {
            if (e.key === 'Tab') {
                e.preventDefault();
                adjustRoomDescriptionIndent(e.shiftKey ? -2 : 2);
            }
        });
        editor.addEventListener('paste', function(e) {
            const html = e.clipboardData?.getData('text/html');
            if (html) {
                e.preventDefault();
                document.execCommand('insertHTML', false, sanitizeRoomDescriptionHtml(html));
                syncRoomDescriptionEditor();
            }
        });
        wrap.querySelectorAll('[data-room-cmd]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
            btn.addEventListener('click', function() {
                editor.focus();
                document.execCommand(btn.getAttribute('data-room-cmd'), false, null);
                syncRoomDescriptionEditor();
            });
        });
        wrap.querySelectorAll('[data-room-indent]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
            btn.addEventListener('click', function() {
                adjustRoomDescriptionIndent(parseFloat(btn.getAttribute('data-room-indent') || '0') || 0);
            });
        });
        wrap.querySelector('[data-room-block]')?.addEventListener('change', function() {
            editor.focus();
            document.execCommand('formatBlock', false, `<${this.value}>`);
            syncRoomDescriptionEditor();
        });
        wrap.querySelector('[data-room-link]')?.addEventListener('mousedown', function(e) { e.preventDefault(); });
        wrap.querySelector('[data-room-link]')?.addEventListener('click', function() {
            const url = prompt('Enter URL (https://... or /path):');
            if (url && (/^https?:\/\//i.test(url.trim()) || url.trim().startsWith('/'))) {
                editor.focus();
                document.execCommand('createLink', false, url.trim());
                syncRoomDescriptionEditor();
            }
        });
    })();

    function syncRoomTypeGalleryInputs() {
        const hiddenWrap = document.getElementById('master-modal-room-gallery-hidden');
        const fileInput = document.getElementById('master-modal-room-gallery-files');
        if (hiddenWrap) {
            hiddenWrap.innerHTML = roomTypeExistingGallery.map(function(url) {
                return `<input type="hidden" name="existing_gallery[]" value="${escapeMasterHtml(url)}">`;
            }).join('');
        }
        if (fileInput) {
            const dt = new DataTransfer();
            roomTypeSelectedFiles.forEach(file => dt.items.add(file));
            fileInput.files = dt.files;
        }
    }

    function renderRoomTypeGalleryGrid() {
        const grid = document.getElementById('master-modal-room-gallery-grid');
        if (!grid) return;

        syncRoomTypeGalleryInputs();

        const hasAny = roomTypeExistingGallery.length > 0 || roomTypeSelectedFiles.length > 0;
        grid.classList.toggle('hidden', !hasAny);
        if (!hasAny) {
            grid.innerHTML = '';
            return;
        }

        const savedHtml = roomTypeExistingGallery.map(function(url, idx) {
            return `
                <div class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-video bg-slate-50">
                    <img src="${escapeMasterHtml(url)}" class="w-full h-full object-cover">
                    <button type="button" onclick="removeRoomTypeExistingPhoto(${idx})"
                        class="absolute top-1 right-1 w-6 h-6 rounded-full bg-white/90 hover:bg-rose-50 text-rose-600 flex items-center justify-center shadow-sm cursor-pointer" title="Remove Photo">
                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                    </button>
                </div>
            `;
        }).join('');

        grid.innerHTML = savedHtml;

        roomTypeSelectedFiles.forEach(function(file, idx) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const card = document.createElement('div');
                card.className = 'relative group rounded-lg overflow-hidden border border-blue-200 aspect-video bg-slate-50';
                card.innerHTML = `
                    <img src="${e.target.result}" class="w-full h-full object-cover">
                    <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-slate-900/70 text-white text-[8px] font-bold uppercase">New</span>
                    <button type="button" onclick="removeRoomTypeNewPhoto(${idx})"
                        class="absolute top-1 right-1 w-6 h-6 rounded-full bg-white/90 hover:bg-rose-50 text-rose-600 flex items-center justify-center shadow-sm cursor-pointer" title="Remove Photo">
                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                    </button>
                `;
                grid.appendChild(card);
            };
            reader.readAsDataURL(file);
        });
    }

    function handleRoomTypeGallerySelect(input) {
        const files = input?.files;
        if (!files || files.length === 0) return;
        Array.from(files).forEach(function(file) {
            const dup = roomTypeSelectedFiles.some(f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
            if (!dup) roomTypeSelectedFiles.push(file);
        });
        renderRoomTypeGalleryGrid();
    }

    async function removeRoomTypeExistingPhoto(index) {
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({ title: 'Remove Photo', message: 'Are you sure you want to remove this room photo?' })
            : window.confirm('Are you sure you want to remove this room photo?');
        if (!confirmed) return;
        roomTypeExistingGallery.splice(index, 1);
        renderRoomTypeGalleryGrid();
    }

    async function removeRoomTypeNewPhoto(index) {
        const file = roomTypeSelectedFiles[index];
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({ title: 'Remove Photo', message: 'Are you sure you want to remove this selected photo?', item: file?.name || '' })
            : window.confirm('Are you sure you want to remove this selected photo?');
        if (!confirmed) return;
        roomTypeSelectedFiles.splice(index, 1);
        renderRoomTypeGalleryGrid();
    }

    function configureMasterModalFields(category, catMeta) {
        const isDest = category === 'destinations';
        const isRoomType = category === 'room_types';
        const dialog = document.getElementById('master-modal-dialog');
        const nameInput = document.getElementById('master-modal-name-input');
        const citySelect = document.getElementById('master-modal-city-select');
        const roomPriceInput = document.getElementById('master-modal-room-price');
        const roomAgentPriceInput = document.getElementById('master-modal-room-agent-price');
        const roomCapInput = document.getElementById('master-modal-room-capacity');
        const roomDescInput = document.getElementById('master-modal-room-description');

        if (dialog) {
            dialog.classList.toggle('max-w-2xl', isRoomType);
            dialog.classList.toggle('max-w-lg', !isRoomType);
        }

        document.getElementById('master-modal-category').value = category;
        document.getElementById('master-modal-country-wrap').classList.toggle('hidden', !isDest);
        document.getElementById('master-modal-city-wrap').classList.toggle('hidden', !isDest);
        document.getElementById('master-modal-locations-wrap').classList.toggle('hidden', !isDest);
        document.getElementById('master-modal-name-wrap').classList.toggle('hidden', isDest);
        document.getElementById('master-modal-code-wrap').classList.toggle('hidden', isDest || isRoomType);
        document.getElementById('master-modal-room-fields-wrap').classList.toggle('hidden', !isRoomType);

        if (nameInput) {
            nameInput.disabled = isDest;
            nameInput.placeholder = catMeta?.placeholder || 'Enter name';
        }
        if (citySelect) {
            citySelect.disabled = !isDest;
        }
        const codeInput = document.getElementById('master-modal-code');
        if (codeInput) codeInput.disabled = isDest || isRoomType;
        if (roomPriceInput) roomPriceInput.disabled = !isRoomType;
        if (roomAgentPriceInput) roomAgentPriceInput.disabled = !isRoomType;
        if (roomCapInput) roomCapInput.disabled = !isRoomType;
        if (roomDescInput) roomDescInput.disabled = !isRoomType;

        document.getElementById('master-modal-code-label').textContent = catMeta?.code_label || 'Code / Note';
        if (codeInput) codeInput.placeholder = catMeta?.code_placeholder || '';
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
        document.getElementById('master-modal-room-price').value = '';
        document.getElementById('master-modal-room-agent-price').value = '';
        document.getElementById('master-modal-room-capacity').value = '2 Adults';
        setRoomDescriptionEditorContent('');
        roomTypeExistingGallery = [];
        roomTypeSelectedFiles = [];
        renderRoomTypeGalleryGrid();
        modalDestTagManager?.setTags([]);

        modal.classList.remove('hidden');
        setTimeout(() => {
            const focusTarget = category === 'destinations'
                ? document.getElementById('master-modal-country')
                : document.getElementById('master-modal-name-input');
            focusTarget?.focus();
        }, 20);
    }

    function openEditMasterModal(id, category, singularLabel, name, code, isActive, catMeta, destCountry, destLocations, itemMeta) {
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

        const metaObj = itemMeta && typeof itemMeta === 'object' ? itemMeta : {};
        document.getElementById('master-modal-room-price').value = metaObj.price !== undefined && metaObj.price !== null ? metaObj.price : '';
        document.getElementById('master-modal-room-agent-price').value = metaObj.agent_price !== undefined && metaObj.agent_price !== null ? metaObj.agent_price : '';
        document.getElementById('master-modal-room-capacity').value = metaObj.capacity || code || '';
        setRoomDescriptionEditorContent(metaObj.description || '');
        roomTypeExistingGallery = Array.isArray(metaObj.gallery) ? metaObj.gallery.filter(Boolean) : [];
        roomTypeSelectedFiles = [];
        renderRoomTypeGalleryGrid();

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
