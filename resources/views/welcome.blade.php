@extends('layouts.app')

@section('title', 'Travel Shravel - Nothing Unexplored | Complete Travel Solutions for J&K & Beyond')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .flatpickr-calendar { 
            box-shadow: 0 20px 45px rgba(10, 76, 149, 0.12) !important; 
            border: 1px solid #e2e8f0 !important; 
            border-radius: 20px !important; 
            padding: 10px !important; 
        }
        .flatpickr-day.selected, 
        .flatpickr-day.startRange, 
        .flatpickr-day.endRange, 
        .flatpickr-day.selected.inRange, 
        .flatpickr-day.startRange.inRange, 
        .flatpickr-day.endRange.inRange { 
            background: #0A4C95 !important; 
            border-color: #0A4C95 !important; 
        }

        /* Testimonials Slider styling */
        .testimonials-slider .slick-track {
            display: flex !important;
            align-items: stretch;
        }
        .testimonials-slider .slick-slide {
            height: inherit !important;
            display: flex !important;
            outline: none !important;
        }
        .testimonials-slider .slick-slide > div {
            display: flex;
            width: 100%;
            height: 100%;
        }
    </style>
@endpush

@section('content')

    {{-- 1. HERO SECTION (Majestic Dal Lake, Himalayan peaks, Calligraphy & Action Buttons) --}}
    @php
        $heroSlides = [
            [
                'image' => 'https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=85&w=2000',
                'alt' => 'Kashmir Dal Lake & Himalayas',
                'title' => 'Kashmir',
                'subtitle' => 'More than just a destination...',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&q=85&w=2000',
                'alt' => 'Ladakh Himalayan Mountain Passes',
                'title' => 'Ladakh',
                'subtitle' => 'Land of high mountain passes...',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&q=85&w=2000',
                'alt' => 'Alpine Valleys & Meadows',
                'title' => 'Gulmarg',
                'subtitle' => 'Meadows wrapped in alpine beauty...',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1562016600-ece13e8ba570?auto=format&fit=crop&q=85&w=2000',
                'alt' => 'Jammu Scenic Heritage Hills',
                'title' => 'Jammu',
                'subtitle' => 'Heritage, hills and serenity...',
            ],
            [
                'image' => 'https://images.unsplash.com/photo-1506665531195-3566af2b4dfa?auto=format&fit=crop&q=85&w=2000',
                'alt' => 'Exotic Getaways & Coastal Bays',
                'title' => 'Beyond',
                'subtitle' => 'Curated journeys around the world...',
            ],
        ];
    @endphp
    <section class="relative min-h-[580px] sm:min-h-[640px] md:h-[680px] w-full flex items-center overflow-hidden" id="home-hero-section">
        {{-- Panoramic Background Slider --}}
        <div class="absolute inset-0">
            @foreach ($heroSlides as $sIdx => $slide)
                <img src="{{ $slide['image'] }}"
                     alt="{{ $slide['alt'] }}"
                     data-hero-slide="{{ $sIdx }}"
                     class="hero-bg-slide absolute inset-0 w-full h-full object-cover object-center scale-105 transition-opacity duration-1000 {{ $sIdx === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}">
            @endforeach
            {{-- Dark Atmosphere Vignette Gradient --}}
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-900/55 to-slate-900/20"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/40 via-transparent to-black/30"></div>
        </div>

        {{-- Hero Container --}}
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-16 sm:py-20 z-10">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                
                {{-- Left Content --}}
                <div class="max-w-2xl text-left">
                    {{-- Upper Subtitle --}}
                    <p class="text-[10px] sm:text-xs font-bold text-white/90 tracking-[0.22em] uppercase mb-3 drop-shadow flex items-center gap-2">
                        <span class="inline-block w-6 h-0.5 bg-[#0284C7]"></span>
                        TRAVEL AGENT &nbsp;|&nbsp; TOUR OPERATOR &nbsp;|&nbsp; DESTINATION SPECIALIST
                    </p>

                    {{-- Main Headline --}}
                    <h1 class="text-4xl sm:text-5xl md:text-6xl lg:text-[68px] font-extrabold text-white tracking-tight leading-[1.08] drop-shadow-lg mb-4">
                        YOUR JOURNEY.<br>
                        OUR EXPERTISE.
                    </h1>

                    {{-- Subheading --}}
                    <p class="text-sm sm:text-base md:text-lg text-white/90 max-w-xl leading-relaxed drop-shadow-md mb-8 font-normal">
                        Complete Travel Solutions for Jammu, Kashmir, Rest of India and International Destinations.
                    </p>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                        <a href="#destinations-section" 
                           class="bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white px-6 sm:px-7 py-3 sm:py-3.5 rounded-full text-xs sm:text-sm font-semibold shadow-lg shadow-[#0A4C95]/40 transition duration-200 flex items-center gap-2">
                            <span>Explore Destinations</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                        <a href="#b2b-section" 
                           class="bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/60 active:scale-95 text-white px-6 sm:px-7 py-3 sm:py-3.5 rounded-full text-xs sm:text-sm font-semibold transition duration-200">
                            Become Our B2B Partner
                        </a>
                    </div>
                </div>

                {{-- Right Top Calligraphy & Pagination --}}
                <div class="hidden md:flex flex-col items-end justify-between self-stretch py-4">
                    {{-- Script Calligraphy Watermark --}}
                    <div class="text-right transition-opacity duration-500">
                        <span id="hero-slide-title" class="font-script text-white text-4xl lg:text-5xl drop-shadow-lg -rotate-3 block leading-tight">
                            {{ $heroSlides[0]['title'] }}
                        </span>
                        <span id="hero-slide-subtitle" class="font-script text-white/90 text-xl lg:text-2xl drop-shadow block -rotate-3 -mt-1 font-light">
                            {{ $heroSlides[0]['subtitle'] }}
                        </span>
                    </div>

                    {{-- Slider Pagination Indicator --}}
                    <div class="flex items-center gap-3 text-white/90 text-xs font-semibold backdrop-blur-md bg-black/30 border border-white/20 px-3.5 py-1.5 rounded-full shadow-sm">
                        <button type="button" id="hero-prev-btn" aria-label="Previous hero slide" class="hover:text-white transition cursor-pointer px-1"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                        <span id="hero-slide-counter" class="tracking-widest min-w-[34px] text-center">1 / {{ count($heroSlides) }}</span>
                        <button type="button" id="hero-next-btn" aria-label="Next hero slide" class="hover:text-white transition cursor-pointer px-1"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- 2. FLOATING SERVICES STRIP (8 Quick Services) --}}
    <section class="relative z-30 -mt-10 sm:-mt-14 max-w-6xl mx-auto px-4 sm:px-6">
        <div class="bg-white rounded-2xl sm:rounded-3xl shadow-xl border border-slate-100 p-4 sm:p-6">
            <div class="grid grid-cols-4 md:grid-cols-8 gap-3 sm:gap-4 text-center">
                {{-- Service 1: Flights --}}
                <a href="{{ url('/flights') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-plane-departure"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Flights</span>
                </a>
                {{-- Service 2: Trains --}}
                <a href="{{ url('/train') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-train"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Trains</span>
                </a>
                {{-- Service 3: Hotels --}}
                <a href="{{ url('/hotels') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-hotel"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Hotels</span>
                </a>
                {{-- Service 4: Transfers --}}
                <a href="{{ url('/cars') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-car"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Transfers</span>
                </a>
                {{-- Service 5: Tours & Packages --}}
                <a href="{{ url('/tours') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-map-location-dot"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Tours & Packages</span>
                </a>
                {{-- Service 6: Travel Insurance --}}
                <a href="{{ url('/insurance') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-shield-heart"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Travel Insurance</span>
                </a>
                {{-- Service 7: Visa Assistance --}}
                <a href="{{ url('/visa') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-passport"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Visa Assistance</span>
                </a>
                {{-- Service 8: Cruises --}}
                <a href="{{ url('/cruise') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
                    <div class="w-11 h-11 rounded-full bg-blue-50 text-[#0A4C95] group-hover:bg-[#0A4C95] group-hover:text-white transition-all flex items-center justify-center text-base mb-2 shadow-sm">
                        <i class="fa-solid fa-ship"></i>
                    </div>
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-700 group-hover:text-[#0A4C95] transition">Cruises</span>
                </a>
            </div>
        </div>
    </section>

    {{-- 3. SEARCH CARD ("Where do you want to go?") --}}
    @php
        $searchTabs = [
            'hotel' => [
                'label' => 'Hotel',
                'action' => url('/hotels'),
                'cta' => 'Search Hotels',
                'fields' => [
                    [
                        'type' => 'select',
                        'name' => 'search',
                        'label' => 'Location',
                        'icon' => 'fa-solid fa-hotel',
                        'placeholder' => 'Select City / Area',
                        'options' => [
                            'Srinagar' => 'Srinagar, Kashmir',
                            'Gulmarg' => 'Gulmarg, Kashmir',
                            'Pahalgam' => 'Pahalgam, Kashmir',
                            'Jammu' => 'Jammu',
                            'Leh' => 'Leh, Ladakh',
                            'Manali' => 'Manali, Himachal',
                            'Goa' => 'Goa',
                            'Dubai' => 'Dubai, UAE',
                        ],
                    ],
                    [
                        'type' => 'date',
                        'mode' => 'range',
                        'name' => 'dates',
                        'label' => 'Check-in / Out',
                        'icon' => 'fa-regular fa-calendar-days',
                        'placeholder' => 'Select Dates',
                    ],
                    [
                        'type' => 'select',
                        'name' => 'guests',
                        'label' => 'Guests & Rooms',
                        'icon' => 'fa-solid fa-bed',
                        'options' => [
                            '2 Guests, 1 Room' => '2 Guests, 1 Room',
                            '1 Guest, 1 Room' => '1 Guest, 1 Room',
                            '3 Guests, 1 Room' => '3 Guests, 1 Room',
                            '4 Guests, 2 Rooms' => '4 Guests, 2 Rooms',
                            'Family / Group' => 'Family / Group',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'name' => 'stars',
                        'label' => 'Star Rating',
                        'icon' => 'fa-solid fa-star',
                        'placeholder' => 'Any Rating',
                        'options' => [
                            '5' => '5 Star Luxury',
                            '4' => '4 Star Premium',
                            '3' => '3 Star Comfort',
                        ],
                    ],
                ],
            ],
            'flights' => [
                'label' => 'Flights',
                'action' => url('/flights'),
                'cta' => 'Search Flights',
                'fields' => [
                    [
                        'type' => 'text',
                        'name' => 'from',
                        'label' => 'From',
                        'icon' => 'fa-solid fa-plane-departure',
                        'placeholder' => 'Origin City (e.g. Delhi)',
                    ],
                    [
                        'type' => 'text',
                        'name' => 'to',
                        'label' => 'To',
                        'icon' => 'fa-solid fa-plane-arrival',
                        'placeholder' => 'Destination (e.g. Srinagar)',
                    ],
                    [
                        'type' => 'date',
                        'mode' => 'single',
                        'name' => 'departure_date',
                        'label' => 'Departure',
                        'icon' => 'fa-regular fa-calendar-days',
                        'placeholder' => 'Select Date',
                    ],
                    [
                        'type' => 'select',
                        'name' => 'cabin_class',
                        'label' => 'Travellers & Class',
                        'icon' => 'fa-solid fa-user-group',
                        'options' => [
                            '1 Adult, Economy' => '1 Adult, Economy',
                            '2 Adults, Economy' => '2 Adults, Economy',
                            '1 Adult, Business' => '1 Adult, Business',
                            'Family / Group' => 'Family / Group',
                        ],
                    ],
                ],
            ],
            'tour' => [
                'label' => 'Tour',
                'action' => url('/tours'),
                'cta' => 'Search Tours',
                'fields' => [
                    [
                        'type' => 'select',
                        'name' => 'search',
                        'label' => 'Destination',
                        'icon' => 'fa-solid fa-location-dot',
                        'placeholder' => 'Select Destination',
                        'options' => [
                            'Kashmir' => 'Kashmir, J&K',
                            'Jammu' => 'Jammu, J&K',
                            'Ladakh' => 'Ladakh',
                            'Himachal' => 'Himachal Pradesh',
                            'Goa' => 'Goa',
                            'Dubai' => 'Dubai, UAE',
                            'Bali' => 'Bali, Indonesia',
                            'Thailand' => 'Thailand',
                        ],
                    ],
                    [
                        'type' => 'date',
                        'mode' => 'range',
                        'name' => 'dates',
                        'label' => 'Travel Date',
                        'icon' => 'fa-regular fa-calendar-days',
                        'placeholder' => 'Select Dates',
                    ],
                    [
                        'type' => 'select',
                        'name' => 'travellers',
                        'label' => 'Travellers',
                        'icon' => 'fa-solid fa-user-group',
                        'options' => [
                            '2 Adults, 0 Child' => '2 Adults, 0 Child',
                            '1 Adult, 0 Child' => '1 Adult (Solo)',
                            '2 Adults, 1 Child' => '2 Adults, 1 Child',
                            '2 Adults, 2 Children' => '2 Adults, 2 Children',
                            'Family / Group' => 'Family / Group (4+)',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'name' => 'category',
                        'label' => 'Trip Type',
                        'icon' => 'fa-solid fa-compass',
                        'placeholder' => 'Choose Type',
                        'options' => [
                            'Family Holidays' => 'Family Holidays',
                            'Honeymoon Special' => 'Honeymoon Special',
                            'Adventure & Trekking' => 'Adventure & Trekking',
                            'Luxury' => 'Luxury',
                            'Group Tour' => 'Group Tour',
                        ],
                    ],
                ],
            ],
            'activities' => [
                'label' => 'Activities',
                'action' => url('/activities'),
                'cta' => 'Find Activities',
                'fields' => [
                    [
                        'type' => 'select',
                        'name' => 'search',
                        'label' => 'Location',
                        'icon' => 'fa-solid fa-person-hiking',
                        'placeholder' => 'Select Destination',
                        'options' => [
                            'Gulmarg' => 'Gulmarg',
                            'Pahalgam' => 'Pahalgam',
                            'Srinagar' => 'Srinagar',
                            'Sonamarg' => 'Sonamarg',
                            'Ladakh' => 'Ladakh',
                            'Goa' => 'Goa',
                        ],
                    ],
                    [
                        'type' => 'date',
                        'mode' => 'single',
                        'name' => 'activity_date',
                        'label' => 'Activity Date',
                        'icon' => 'fa-regular fa-calendar-days',
                        'placeholder' => 'Select Date',
                    ],
                    [
                        'type' => 'select',
                        'name' => 'participants',
                        'label' => 'Participants',
                        'icon' => 'fa-solid fa-user-group',
                        'options' => [
                            '1 Person' => '1 Person',
                            '2 Persons' => '2 Persons',
                            '3 - 5 Persons' => '3 - 5 Persons',
                            '6+ Group' => '6+ Group',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'name' => 'category',
                        'label' => 'Experience',
                        'icon' => 'fa-solid fa-mountain-sun',
                        'placeholder' => 'All Activities',
                        'options' => [
                            'Adventure' => 'Adventure & Trekking',
                            'Sightseeing' => 'Sightseeing',
                            'Water Sports' => 'Water Sports / Shikara',
                            'Snow Activities' => 'Skiing & Gondola',
                        ],
                    ],
                ],
            ],
            'bus' => [
                'label' => 'Bus',
                'action' => url('/bus'),
                'cta' => 'Search Bus',
                'fields' => [
                    [
                        'type' => 'text',
                        'name' => 'from',
                        'label' => 'From',
                        'icon' => 'fa-solid fa-bus',
                        'placeholder' => 'Departure City (e.g. Jammu)',
                    ],
                    [
                        'type' => 'text',
                        'name' => 'to',
                        'label' => 'To',
                        'icon' => 'fa-solid fa-location-dot',
                        'placeholder' => 'Destination (e.g. Delhi)',
                    ],
                    [
                        'type' => 'date',
                        'mode' => 'single',
                        'name' => 'travel_date',
                        'label' => 'Journey Date',
                        'icon' => 'fa-regular fa-calendar-days',
                        'placeholder' => 'Select Date',
                    ],
                    [
                        'type' => 'select',
                        'name' => 'bus_type',
                        'label' => 'Bus Type',
                        'icon' => 'fa-solid fa-couch',
                        'placeholder' => 'Any Bus Type',
                        'options' => [
                            'AC Sleeper' => 'AC Sleeper',
                            'Volvo AC' => 'Volvo AC',
                            'AC Seater' => 'AC Seater',
                            'Deluxe' => 'Deluxe',
                        ],
                    ],
                ],
            ],
        ];
    @endphp
    <section class="pt-10 pb-16 max-w-6xl mx-auto px-4 sm:px-6" id="main-search-bar">
        <div class="bg-white rounded-3xl shadow-lg border border-slate-100 p-6 sm:p-8">
            {{-- Search Header & Tabs --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Where do you want to go?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Your next adventure is just a few clicks away.</p>
                </div>
                {{-- Category Tabs --}}
                <div class="flex items-center gap-1.5 bg-slate-100/80 p-1 rounded-full self-start lg:self-auto overflow-x-auto max-w-full" role="tablist" aria-label="Search categories">
                    @foreach ($searchTabs as $tabKey => $tab)
                        <button type="button"
                            role="tab"
                            data-tab-target="{{ $tabKey }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            class="search-category-btn px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer {{ $loop->first ? 'bg-[#0A4C95] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ $tab['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Tab Panels --}}
            @foreach ($searchTabs as $tabKey => $tab)
                <form action="{{ $tab['action'] }}" method="GET"
                    data-tab-panel="{{ $tabKey }}"
                    class="search-tab-panel {{ $loop->first ? '' : 'hidden ' }}grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 items-center">
                    @foreach ($tab['fields'] as $field)
                        @if ($field['type'] === 'date')
                            <div class="js-date-picker p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3 cursor-pointer" data-mode="{{ $field['mode'] }}">
                                <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                                    <i class="{{ $field['icon'] }} text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $field['label'] }}</label>
                                    <input type="text" name="{{ $field['name'] }}" placeholder="{{ $field['placeholder'] }}" readonly
                                        class="js-date-input w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 placeholder:text-slate-600 focus:ring-0 cursor-pointer pointer-events-none truncate">
                                </div>
                            </div>
                        @elseif ($field['type'] === 'text')
                            <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                                    <i class="{{ $field['icon'] }} text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $field['label'] }}</label>
                                    <input type="text" name="{{ $field['name'] }}" placeholder="{{ $field['placeholder'] }}"
                                        class="w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 placeholder:text-slate-500 focus:ring-0 truncate">
                                </div>
                            </div>
                        @else
                            <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                                    <i class="{{ $field['icon'] }} text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ $field['label'] }}</label>
                                    <select name="{{ $field['name'] }}" class="w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 focus:ring-0 cursor-pointer">
                                        @if (!empty($field['placeholder']))
                                            <option value="">{{ $field['placeholder'] }}</option>
                                        @endif
                                        @foreach ($field['options'] as $optValue => $optLabel)
                                            <option value="{{ $optValue }}">{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    {{-- Submit Action Button --}}
                    <div>
                        <button type="submit"
                            class="w-full bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white py-4 px-6 rounded-2xl font-bold text-xs sm:text-sm shadow-md shadow-[#0A4C95]/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <span>{{ $tab['cta'] }}</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </div>
                </form>
            @endforeach
        </div>
    </section>

    {{-- 4. WHY TRAVEL SHRAVEL? / COMPLETE TRAVEL PARTNER --}}
    <section class="py-14 sm:py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                
                {{-- Left Text Column --}}
                <div class="lg:col-span-5">
                    <span class="text-xs font-bold text-[#0A4C95] uppercase tracking-wider block mb-2">Why Travel Shravel?</span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight mb-4">
                        More Than a Travel Agency.<br class="hidden sm:inline">
                        Your Complete Travel Partner.
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
                        From flights and hotels to destination experiences, transfers, visas and travel insurance, Travel Shravel brings your complete journey together under one roof.
                    </p>
                    <a href="{{ url('/about-us') }}" 
                       class="inline-flex items-center gap-2 bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white text-xs font-semibold px-6 py-3 rounded-full shadow-md shadow-[#0A4C95]/20 transition">
                        <span>Know More</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                {{-- Right 2x3 Feature Cards Grid --}}
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    {{-- Card 1: B2B Travel Partner --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-user-group text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">B2B Travel Partner</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">Dedicated support for travel agents and industry partners.</p>
                    </div>

                    {{-- Card 2: Destination Experts --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-mountain text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">Destination Experts</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">Deep destination knowledge across Jammu, Kashmir and emerging J&K destinations.</p>
                    </div>

                    {{-- Card 3: Complete Travel Solutions --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-suitcase-rolling text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">Complete Travel Solutions</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">Flights, trains, hotels, transfers, tours, cruises, insurance and visa assistance.</p>
                    </div>

                    {{-- Card 4: Customised Itineraries --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-sliders text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">Customised Itineraries</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">Trips designed around your clients, budget and travel style.</p>
                    </div>

                    {{-- Card 5: Reliable Operations --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-headset text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">Reliable Operations</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">From booking to confirmation and ground coordination.</p>
                    </div>

                    {{-- Card 6: One Point of Contact --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-user-check text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">One Point of Contact</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">Less coordination. More convenience.</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- 5. DISCOVER WHERE YOUR JOURNEY TAKES YOU (Dynamic Tour Packages Showcase) --}}
    @php
        $resolveTourImage = function ($tour) {
            $raw = $tour->primary_image ?: (!empty($tour->images) && is_array($tour->images) ? ($tour->images[0] ?? null) : null);
            if (empty($raw)) {
                return 'https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=85&w=1400';
            }
            return (str_starts_with($raw, 'http') || str_starts_with($raw, '/')) ? $raw : asset($raw);
        };

        $dynamicTours = isset($showcaseTours) ? $showcaseTours : collect();
        $showcaseDestinations = $dynamicTours->isNotEmpty()
            ? $dynamicTours->map(function ($tour) use ($resolveTourImage) {
                $place = $tour->city ?: $tour->location;
                $meta = collect([$place, $tour->duration !== 'Custom' ? $tour->duration : null])->filter()->implode(' • ');
                $cleanDesc = trim(preg_replace('/\s+/', ' ', strip_tags($tour->description ?? '')));

                return [
                    'name' => $tour->title,
                    'meta' => $meta,
                    'description' => $cleanDesc !== ''
                        ? \Illuminate\Support\Str::limit($cleanDesc, 150)
                        : ('Explore ' . ($place ?: $tour->title) . ' with Travel Shravel curated tour packages.'),
                    'image' => $resolveTourImage($tour),
                    'url' => route('tour.detail', $tour->slug),
                    'cta' => 'View Package',
                ];
            })->values()->all()
            : [
                [
                    'name' => 'Kashmir',
                    'meta' => 'Jammu & Kashmir',
                    'description' => 'Kashmir unveils a captivating blend of serene Dal Lake waters, snow-dusted Himalayan peaks, and timeless Mughal gardens.',
                    'image' => 'https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Kashmir',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Jammu',
                    'meta' => 'Jammu & Kashmir',
                    'description' => 'The sacred gateway to the Himalayas, rich with revered shrines, heritage forts, and scenic mountain valleys.',
                    'image' => 'https://images.unsplash.com/photo-1562016600-ece13e8ba570?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Jammu',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Ladakh',
                    'meta' => 'Leh & Pangong',
                    'description' => 'Experience high-altitude adventure across dramatic mountain passes, ancient monasteries, and crystal-clear Pangong waters.',
                    'image' => 'https://images.unsplash.com/photo-1581793745862-99fde7fa73d2?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Ladakh',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Himachal',
                    'meta' => 'Shimla & Manali',
                    'description' => 'Pine-scented hill stations, winding mountain trails, and unforgettable alpine retreats crafted for every traveller.',
                    'image' => 'https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Himachal',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Goa',
                    'meta' => 'Coastal India',
                    'description' => 'Sun-kissed beaches, vibrant coastal culture, heritage architecture, and laid-back tropical celebrations.',
                    'image' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Goa',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Dubai',
                    'meta' => 'UAE',
                    'description' => 'Where futuristic skylines and world-class luxury meet golden desert safaris and unforgettable entertainment.',
                    'image' => 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Dubai',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Bali',
                    'meta' => 'Indonesia',
                    'description' => 'Lush emerald rice terraces, sacred cliffside temples, and tranquil island resorts designed for pure relaxation.',
                    'image' => 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Bali',
                    'cta' => 'Visit Destination',
                ],
                [
                    'name' => 'Thailand',
                    'meta' => 'Southeast Asia',
                    'description' => 'Turquoise island bays, bustling night markets, ornate temples, and warm hospitality across Southeast Asia.',
                    'image' => 'https://images.unsplash.com/photo-1506665531195-3566af2b4dfa?auto=format&fit=crop&q=85&w=1400',
                    'url' => url('/tours') . '?destination=Thailand',
                    'cta' => 'Visit Destination',
                ],
            ];
    @endphp
    <section class="py-14 sm:py-20 bg-white" id="destinations-section">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Header --}}
            <div class="flex items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <span class="text-[11px] font-bold text-[#0A4C95] uppercase tracking-[0.2em] block mb-2">
                        Where Are We Going?
                    </span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight uppercase">
                        Discover Where Your Journey Takes You
                    </h2>
                </div>

                {{-- Prev / Next Controls --}}
                <div class="flex items-center gap-2.5 shrink-0">
                    <button type="button" id="dest-prev-btn" aria-label="Previous tour package" disabled
                        class="w-10 h-10 rounded-full bg-slate-100 hover:bg-[#0A4C95] text-slate-700 hover:text-white disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-slate-100 disabled:hover:text-slate-700 flex items-center justify-center transition cursor-pointer shadow-sm">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </button>
                    <button type="button" id="dest-next-btn" aria-label="Next tour package" @if(count($showcaseDestinations) <= 1) disabled @endif
                        class="w-10 h-10 rounded-full bg-slate-100 hover:bg-[#0A4C95] text-slate-700 hover:text-white disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-slate-100 disabled:hover:text-slate-700 flex items-center justify-center transition cursor-pointer shadow-sm">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>
                </div>
            </div>

            {{-- Expanding Tour Package Cards --}}
            <div class="flex flex-col lg:flex-row gap-3.5 lg:h-[460px]" id="destinations-accordion">
                @foreach ($showcaseDestinations as $index => $dest)
                    @php $isFirst = $index === 0; @endphp
                    <div
                        data-dest-index="{{ $index }}"
                        class="dest-accordion-card group relative overflow-hidden cursor-pointer transition-[flex-grow] duration-500 ease-out h-[340px] sm:h-[400px] lg:h-[460px] rounded-[28px] lg:shrink-0 lg:basis-14 xl:basis-16 {{ $isFirst ? 'is-active lg:grow shadow-xl' : 'hidden lg:block lg:grow-0 shadow-md hover:opacity-95' }}">
                        <img src="{{ $dest['image'] }}"
                             alt="{{ $dest['name'] }}"
                             class="w-full h-full object-cover transition-transform duration-700 {{ $isFirst ? '' : 'group-hover:scale-105' }}">

                        {{-- Gradient Overlay --}}
                        <div class="dest-overlay absolute inset-0 transition-opacity duration-500 {{ $isFirst ? 'bg-gradient-to-t from-slate-950/90 via-slate-900/35 to-transparent' : 'bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-black/20' }}"></div>

                        {{-- Expanded Content (Bottom Row) --}}
                        <div class="dest-expanded-content absolute inset-x-0 bottom-0 p-6 sm:p-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4 transition-opacity duration-300 {{ $isFirst ? 'opacity-100' : 'opacity-0 pointer-events-none' }}">
                            <div class="max-w-lg text-white">
                                @if (!empty($dest['meta']))
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-sky-300 mb-1.5">
                                        <i class="fa-solid fa-location-dot text-[10px]"></i>
                                        {{ $dest['meta'] }}
                                    </span>
                                @endif
                                <h3 class="text-2xl sm:text-3xl font-bold tracking-tight mb-2 line-clamp-2">
                                    {{ $dest['name'] }}
                                </h3>
                                <p class="text-xs sm:text-sm text-white/85 leading-relaxed line-clamp-3">
                                    {{ $dest['description'] }}
                                </p>
                            </div>
                            <a href="{{ $dest['url'] }}"
                               class="inline-flex items-center justify-center gap-2 bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white text-xs font-semibold px-6 py-3 rounded-full shadow-lg transition shrink-0 whitespace-nowrap">
                                <span>{{ $dest['cta'] }}</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>

                        {{-- Collapsed Vertical Label (Bottom-Up Pill Text) --}}
                        <div class="dest-collapsed-label absolute inset-0 flex items-end justify-center pb-6 transition-opacity duration-300 {{ $isFirst ? 'opacity-0 pointer-events-none' : 'opacity-100' }}">
                            <span class="[writing-mode:vertical-rl] rotate-180 text-white text-sm font-semibold tracking-wide whitespace-nowrap drop-shadow max-h-[380px] overflow-hidden text-ellipsis">
                                {{ $dest['name'] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Mobile Tour Package Quick Pills --}}
            <div class="flex lg:hidden items-center gap-2 overflow-x-auto no-scrollbar mt-4 pb-1">
                @foreach ($showcaseDestinations as $index => $dest)
                    <button type="button"
                        data-dest-mobile-index="{{ $index }}"
                        class="dest-mobile-pill px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition shrink-0 cursor-pointer {{ $index === 0 ? 'bg-[#0A4C95] text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $dest['name'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. B2B TRAVEL PARTNER BANNER ("Travel Agents. Meet Your J&K Ground Partner.") --}}
    <section class="py-12 sm:py-16 relative overflow-hidden" id="b2b-section">
        {{-- Mountain Landscape Background --}}
        <div class="absolute inset-0">
            <img src="https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&q=80&w=1800" 
                 alt="Himalayan Mountain Panorama" 
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-[#0A1C36]/85 backdrop-blur-[2px]"></div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 z-10">
            <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-10">
                
                {{-- Handshake Image Card --}}
                <div class="w-full sm:w-80 lg:w-80 xl:w-96 shrink-0">
                    <div class="relative rounded-3xl overflow-hidden shadow-2xl border-2 border-white/20 aspect-[4/3]">
                        <img src="https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&q=80&w=800" 
                             alt="Travel Partner Handshake" 
                             class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>
                    </div>
                </div>

                {{-- Center Content --}}
                <div class="flex-1 text-white">
                    <span class="inline-block px-3 py-1 bg-blue-500/20 border border-blue-400/30 rounded-full text-[10px] font-bold uppercase tracking-wider text-blue-200 mb-2">
                        B2B Travel Partner
                    </span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-tight mb-1">
                        Travel Agents. Meet Your J&K Ground Partner.
                    </h2>
                    <p class="text-xs sm:text-sm text-blue-100 font-medium mb-4">
                        Your Clients. Our Destination Expertise.
                    </p>
                    <p class="text-xs sm:text-sm text-slate-200/90 leading-relaxed mb-6 max-w-2xl">
                        Looking for a dependable B2B travel partner in Jammu & Kashmir? Travel Shravel supports travel agents with customised tour packages, hotels, transportation, activities and destination coordination across J&K.
                    </p>

                    <a href="{{ url('/contact') }}?type=b2b" 
                       class="inline-flex items-center gap-2 bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white px-7 py-3 rounded-full text-xs font-semibold shadow-lg shadow-black/20 border border-white/20 transition">
                        <span>Partner With Us</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                {{-- Right Side Bullet Points --}}
                @php
                    $b2bHighlights = [
                        'B2B Tour Packages',
                        'Hotel Contracts & Bookings',
                        'Transportation & Transfers',
                        'Customised Itineraries',
                        'Destination Support',
                        'Fast Coordination',
                    ];
                @endphp
                <div class="w-full lg:w-72 xl:w-80 shrink-0">
                    <span class="hidden xl:block font-script text-white/40 text-5xl -rotate-3 select-none whitespace-nowrap mb-3">
                        Stronger Together
                    </span>
                    <ul class="space-y-3 bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-5 sm:p-6 text-xs sm:text-sm text-slate-100">
                        @foreach ($b2bHighlights as $item)
                            <li class="flex items-center gap-2.5">
                                <i class="fa-solid fa-circle-check text-blue-400 text-sm shrink-0"></i>
                                <span class="font-medium">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

            </div>
        </div>
    </section>

    {{-- 7. READY TO BOOK PACKAGES (6 Curated Packages) --}}
    <section class="py-14 sm:py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Ready to Book Packages</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Curated experiences. Handpicked for you.</p>
                </div>
                <a href="{{ url('/tours') }}" class="text-[#0A4C95] hover:text-[#083B77] font-semibold text-xs sm:text-sm flex items-center gap-1.5 transition">
                    <span>View All Packages</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            {{-- Packages Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                @php
                    $curatedPackages = [
                        [
                            'title' => 'Kashmir Escape',
                            'duration' => '4N / 5D',
                            'image' => 'https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=80&w=600',
                            'link' => url('/tours') . '?destination=Kashmir'
                        ],
                        [
                            'title' => 'Jewels of Jammu',
                            'duration' => '5N / 6D',
                            'image' => 'https://images.unsplash.com/photo-1562016600-ece13e8ba570?auto=format&fit=crop&q=80&w=600',
                            'link' => url('/tours') . '?destination=Jammu'
                        ],
                        [
                            'title' => 'Bhaderwah Retreat',
                            'duration' => '4N / 5D',
                            'image' => 'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&q=80&w=600',
                            'link' => url('/tours')
                        ],
                        [
                            'title' => 'J&K Family Holiday',
                            'duration' => '6N / 7D',
                            'image' => 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&q=80&w=600',
                            'link' => url('/tours')
                        ],
                        [
                            'title' => 'Ladakh Adventure',
                            'duration' => '7N / 8D',
                            'image' => 'https://images.unsplash.com/photo-1581793745862-99fde7fa73d2?auto=format&fit=crop&q=80&w=600',
                            'link' => url('/tours') . '?destination=Ladakh'
                        ],
                        [
                            'title' => 'Dubai Getaway',
                            'duration' => '5N / 6D',
                            'image' => 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?auto=format&fit=crop&q=80&w=600',
                            'link' => url('/tours') . '?destination=Dubai'
                        ],
                    ];
                @endphp

                @foreach($curatedPackages as $pkg)
                <div class="bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-md border border-slate-100 flex flex-col transition group">
                    {{-- Image with Duration pill --}}
                    <div class="relative h-44 overflow-hidden">
                        <img src="{{ $pkg['image'] }}" alt="{{ $pkg['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute top-2.5 left-2.5 bg-black/60 backdrop-blur-sm text-white px-2.5 py-0.5 rounded-full text-[10px] font-semibold">
                            {{ $pkg['duration'] }}
                        </div>
                    </div>
                    {{-- Card Body --}}
                    <div class="p-3.5 flex flex-col flex-1 justify-between">
                        <h3 class="text-xs font-bold text-slate-800 line-clamp-1 mb-3">{{ $pkg['title'] }}</h3>
                        <a href="{{ $pkg['link'] }}" 
                           class="w-full bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white py-2 rounded-xl text-[11px] font-semibold text-center transition block">
                            View Package →
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. TRAVEL WITH CONFIDENCE (Recognised. Trusted. Committed.) --}}
    <section class="py-10 bg-white border-y border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row items-center justify-between gap-6 lg:gap-8">
                
                {{-- Left Text --}}
                <div class="text-center lg:text-left">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest block">TRAVEL WITH CONFIDENCE</span>
                    <p class="text-sm font-extrabold text-slate-800">Recognised. Trusted. Committed.</p>
                </div>

                {{-- Badges / Accreditations --}}
                <div class="flex flex-wrap items-center justify-center gap-6 sm:gap-10 text-slate-600">
                    {{-- J&K Tourism --}}
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-landmark text-2xl text-[#0A4C95]"></i>
                        <div class="text-left">
                            <span class="block text-[9px] text-slate-400 font-bold uppercase tracking-wider">Registered with</span>
                            <span class="text-xs font-bold text-slate-800">Department of Tourism, J&K</span>
                        </div>
                    </div>

                    <div class="hidden sm:block w-px h-8 bg-slate-200"></div>

                    {{-- IATA --}}
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-plane text-2xl text-[#0A4C95]"></i>
                        <div class="text-left">
                            <span class="block text-[9px] text-slate-400 font-bold uppercase tracking-wider">Designated Services</span>
                            <span class="text-xs font-bold text-slate-800">IATA Standard Compliant</span>
                        </div>
                    </div>

                    <div class="hidden sm:block w-px h-8 bg-slate-200"></div>

                    {{-- Recognised With --}}
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-certificate text-2xl text-[#0A4C95]"></i>
                        <div class="text-left">
                            <span class="block text-[9px] text-slate-400 font-bold uppercase tracking-wider">Recognised / Associated</span>
                            <span class="text-xs font-bold text-slate-800">TNM &bull; Turivanta &bull; MSME</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- 9. TESTIMONIALS ("Travellers Move. Trust Should Move With Them.") --}}
    <section class="py-14 sm:py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                
                {{-- Left Header --}}
                <div class="lg:col-span-4">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight mb-2">
                        Travellers Move.<br>
                        Trust Should Move With Them.
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mb-6">
                        Real stories. Happy travellers. Our biggest motivation.
                    </p>
                    <div class="flex items-center gap-2.5">
                        <button type="button" id="prev-testi" class="w-10 h-10 rounded-full bg-white border border-slate-200 text-slate-700 hover:bg-[#0A4C95] hover:text-white hover:border-[#0A4C95] transition flex items-center justify-center shadow-sm">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <button type="button" id="next-testi" class="w-10 h-10 rounded-full bg-white border border-slate-200 text-slate-700 hover:bg-[#0A4C95] hover:text-white hover:border-[#0A4C95] transition flex items-center justify-center shadow-sm">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                </div>

                {{-- Right Testimonials Grid --}}
                <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    {{-- Review 1 --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex flex-col justify-between">
                        <div>
                            <p class="text-xs text-slate-600 italic leading-relaxed mb-4">
                                "From itinerary planning to hotel and transportation coordination, the entire Kashmir tour experience was smooth."
                            </p>
                            <div class="flex items-center gap-1 text-amber-400 text-xs mb-3">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 pt-2 border-t border-slate-50">
                            <img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&q=80&w=120" alt="Priya S." class="w-8 h-8 rounded-full object-cover">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">Priya Sharma</h4>
                                <span class="text-[10px] text-emerald-600 font-semibold">&bull; Verified Traveller</span>
                            </div>
                        </div>
                    </div>

                    {{-- Review 2 --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex flex-col justify-between">
                        <div>
                            <p class="text-xs text-slate-600 italic leading-relaxed mb-4">
                                "Excellent service, great support and well planned itinerary. Highly recommended for families visiting J&K."
                            </p>
                            <div class="flex items-center gap-1 text-amber-400 text-xs mb-3">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 pt-2 border-t border-slate-50">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&q=80&w=120" alt="Rahul V." class="w-8 h-8 rounded-full object-cover">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">Rahul Verma</h4>
                                <span class="text-[10px] text-emerald-600 font-semibold">&bull; Happy Traveller</span>
                            </div>
                        </div>
                    </div>

                    {{-- Review 3 --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex flex-col justify-between">
                        <div>
                            <p class="text-xs text-slate-600 italic leading-relaxed mb-4">
                                "Professional, responsive and truly understands travel needs. Their B2B coordination made our group seamless."
                            </p>
                            <div class="flex items-center gap-1 text-amber-400 text-xs mb-3">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 pt-2 border-t border-slate-50">
                            <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&q=80&w=120" alt="Amit K." class="w-8 h-8 rounded-full object-cover">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800">Amit Kumar</h4>
                                <span class="text-[10px] text-emerald-600 font-semibold">&bull; Travel Partner</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- 10. TRAVEL STORIES & DESTINATION GUIDES (3 Wide Article Cards) --}}
    <section class="py-14 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Travel Stories & Destination Guides</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Tips, itineraries and insights for your next adventure.</p>
                </div>
                <a href="{{ url('/about-us') }}" class="text-[#0A4C95] hover:text-[#083B77] font-semibold text-xs sm:text-sm flex items-center gap-1.5 transition">
                    <span>Explore Travel Stories</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            {{-- 3 Panoramic Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Story 1 --}}
                <a href="{{ url('/about-us') }}" class="group relative rounded-2xl overflow-hidden h-52 sm:h-60 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=80&w=800" 
                         alt="Best Time to Visit Kashmir" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <span class="text-[10px] uppercase font-bold text-blue-300 tracking-wider block mb-1">Destination Guide</span>
                        <h3 class="text-sm sm:text-base font-bold leading-snug">Best Time to Visit Kashmir?</h3>
                        <p class="text-[11px] text-slate-300 mt-1">Seasonal guide for Dal Lake, Gulmarg & Pahalgam</p>
                    </div>
                </a>

                {{-- Story 2 --}}
                <a href="{{ url('/about-us') }}" class="group relative rounded-2xl overflow-hidden h-52 sm:h-60 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&q=80&w=800" 
                         alt="10 Places to Explore in Jammu" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <span class="text-[10px] uppercase font-bold text-blue-300 tracking-wider block mb-1">Travel Insights</span>
                        <h3 class="text-sm sm:text-base font-bold leading-snug">10 Places to Explore in Jammu</h3>
                        <p class="text-[11px] text-slate-300 mt-1">Hidden valleys, historic temples & scenic heritage</p>
                    </div>
                </a>

                {{-- Story 3 --}}
                <a href="{{ url('/about-us') }}" class="group relative rounded-2xl overflow-hidden h-52 sm:h-60 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1581793745862-99fde7fa73d2?auto=format&fit=crop&q=80&w=800" 
                         alt="Ladakh Road Trip Adventure" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <span class="text-[10px] uppercase font-bold text-blue-300 tracking-wider block mb-1">Adventure Tips</span>
                        <h3 class="text-sm sm:text-base font-bold leading-snug">Ladakh: A Road Trip Adventure</h3>
                        <p class="text-[11px] text-slate-300 mt-1">Scenic mountain passes, monasteries & high altitude lakes</p>
                    </div>
                </a>
            </div>
        </div>
    </section>

    {{-- 11. PRE-FOOTER CTA ("YOUR NEXT JOURNEY STARTS HERE.") --}}
    <section class="py-12 sm:py-16 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-[#F0F7FD] rounded-3xl border border-blue-100 p-8 sm:p-12 relative overflow-hidden">
                
                {{-- Paper airplane watermark --}}
                <div class="absolute top-4 right-6 hidden lg:block text-right pointer-events-none select-none">
                    <span class="font-script text-[#0A4C95]/40 text-4xl block -rotate-3">Nothing Unexplored</span>
                    <i class="fa-solid fa-paper-plane text-[#0A4C95]/30 text-2xl -rotate-12 mt-1"></i>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
                    {{-- Left Text & Buttons --}}
                    <div class="lg:col-span-7">
                        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight mb-2">
                            YOUR NEXT JOURNEY STARTS HERE.
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 mb-6">
                            Tell us where you want to go. We'll help you take it from there.
                        </p>
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="#main-search-bar" 
                               class="bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white px-6 py-3 rounded-full text-xs font-semibold shadow-md shadow-[#0A4C95]/20 transition flex items-center gap-2">
                                <span>Plan My Trip</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                            <a href="{{ url('/contact') }}?type=b2b" 
                               class="bg-white hover:bg-slate-50 border border-[#0A4C95] active:scale-95 text-[#0A4C95] px-6 py-3 rounded-full text-xs font-semibold shadow-sm transition flex items-center gap-2">
                                <span>B2B Enquiry</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Right Contact Channels --}}
                    @php
                        $ctaSiteInfo = $siteInfo ?? \App\Models\SiteSetting::resolved($siteSetting ?? null);
                    @endphp
                    <div class="lg:col-span-5 flex flex-col sm:flex-row lg:flex-col gap-3 text-xs text-slate-700">
                        <a href="tel:{{ $ctaSiteInfo->contact_phone_href }}" class="flex items-center gap-2.5 p-2.5 bg-white/80 rounded-xl border border-blue-100 hover:border-[#0A4C95] transition">
                            <i class="fa-solid fa-phone text-[#0A4C95]"></i>
                            <span class="font-semibold">{{ $ctaSiteInfo->contact_phone }}</span>
                        </a>
                        <a href="mailto:{{ $ctaSiteInfo->contact_email }}" class="flex items-center gap-2.5 p-2.5 bg-white/80 rounded-xl border border-blue-100 hover:border-[#0A4C95] transition">
                            <i class="fa-regular fa-envelope text-[#0A4C95]"></i>
                            <span class="font-semibold">{{ $ctaSiteInfo->contact_email }}</span>
                        </a>
                        <a href="{{ $ctaSiteInfo->website_url }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 p-2.5 bg-white/80 rounded-xl border border-blue-100 hover:border-[#0A4C95] transition">
                            <i class="fa-solid fa-globe text-[#0A4C95]"></i>
                            <span class="font-semibold">{{ $ctaSiteInfo->website_label }}</span>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Search category tab switching
            const tabButtons = document.querySelectorAll('.search-category-btn[data-tab-target]');
            const tabPanels = document.querySelectorAll('.search-tab-panel[data-tab-panel]');
            const activeClasses = ['bg-[#0A4C95]', 'text-white', 'shadow-sm'];
            const inactiveClasses = ['text-slate-600', 'hover:text-slate-900'];

            tabButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const target = btn.getAttribute('data-tab-target');

                    tabButtons.forEach(function(b) {
                        const isActive = b === btn;
                        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        activeClasses.forEach(function(c) { b.classList.toggle(c, isActive); });
                        inactiveClasses.forEach(function(c) { b.classList.toggle(c, !isActive); });
                    });

                    tabPanels.forEach(function(panel) {
                        panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== target);
                    });
                });
            });

            // Flatpickr date pickers across search tabs
            document.querySelectorAll('.js-date-picker').forEach(function(pickerEl) {
                const mode = pickerEl.getAttribute('data-mode') || 'range';
                const inputEl = pickerEl.querySelector('.js-date-input');
                if (!inputEl) return;

                flatpickr(pickerEl, {
                    mode: mode,
                    minDate: "today",
                    dateFormat: "d M Y",
                    onChange: function(selectedDates, dateStr, instance) {
                        if (mode === 'range') {
                            if (selectedDates.length === 1) {
                                inputEl.value = instance.formatDate(selectedDates[0], "d M Y") + " - ...";
                            } else if (selectedDates.length > 1) {
                                inputEl.value = instance.formatDate(selectedDates[0], "d M") + " - " + instance.formatDate(selectedDates[1], "d M Y");
                            } else {
                                inputEl.value = "";
                            }
                        } else {
                            inputEl.value = selectedDates.length ? instance.formatDate(selectedDates[0], "d M Y") : "";
                        }
                    }
                });
            });

            // Destinations expanding accordion showcase
            (function() {
                const cards = Array.from(document.querySelectorAll('.dest-accordion-card'));
                const mobilePills = Array.from(document.querySelectorAll('.dest-mobile-pill'));
                const prevBtn = document.getElementById('dest-prev-btn');
                const nextBtn = document.getElementById('dest-next-btn');
                if (!cards.length) return;

                const activeCardClasses = ['is-active', 'lg:grow', 'shadow-xl'];
                const inactiveCardClasses = ['hidden', 'lg:block', 'lg:grow-0', 'shadow-md', 'hover:opacity-95'];
                const activePillClasses = ['bg-[#0A4C95]', 'text-white', 'shadow-sm'];
                const inactivePillClasses = ['bg-slate-100', 'text-slate-700', 'hover:bg-slate-200'];
                let currentIndex = 0;

                function updateArrowStates() {
                    if (prevBtn) prevBtn.disabled = currentIndex === 0;
                    if (nextBtn) nextBtn.disabled = currentIndex === cards.length - 1;
                }

                function setActiveDestination(index) {
                    currentIndex = Math.max(0, Math.min(index, cards.length - 1));

                    cards.forEach(function(card, idx) {
                        const isActive = idx === currentIndex;
                        activeCardClasses.forEach(function(c) { card.classList.toggle(c, isActive); });
                        inactiveCardClasses.forEach(function(c) { card.classList.toggle(c, !isActive); });

                        const expanded = card.querySelector('.dest-expanded-content');
                        const collapsed = card.querySelector('.dest-collapsed-label');
                        if (expanded) {
                            expanded.classList.toggle('opacity-100', isActive);
                            expanded.classList.toggle('opacity-0', !isActive);
                            expanded.classList.toggle('pointer-events-none', !isActive);
                        }
                        if (collapsed) {
                            collapsed.classList.toggle('opacity-100', !isActive);
                            collapsed.classList.toggle('opacity-0', isActive);
                            collapsed.classList.toggle('pointer-events-none', isActive);
                        }
                    });

                    mobilePills.forEach(function(pill, idx) {
                        const isActive = idx === currentIndex;
                        activePillClasses.forEach(function(c) { pill.classList.toggle(c, isActive); });
                        inactivePillClasses.forEach(function(c) { pill.classList.toggle(c, !isActive); });
                    });

                    updateArrowStates();
                }

                updateArrowStates();

                let hoverIntentTimer = null;

                cards.forEach(function(card, idx) {
                    card.addEventListener('click', function(e) {
                        if (e.target.closest('a')) return;
                        clearTimeout(hoverIntentTimer);
                        setActiveDestination(idx);
                    });

                    card.addEventListener('mouseenter', function() {
                        if (window.matchMedia && !window.matchMedia('(hover: hover)').matches) return;
                        if (idx === currentIndex) return;
                        clearTimeout(hoverIntentTimer);
                        hoverIntentTimer = setTimeout(function() {
                            if (idx !== currentIndex) {
                                setActiveDestination(idx);
                            }
                        }, 80);
                    });

                    card.addEventListener('mouseleave', function() {
                        clearTimeout(hoverIntentTimer);
                    });
                });

                mobilePills.forEach(function(pill, idx) {
                    pill.addEventListener('click', function() {
                        setActiveDestination(idx);
                    });
                });

                if (prevBtn) {
                    prevBtn.addEventListener('click', function() {
                        if (currentIndex > 0) setActiveDestination(currentIndex - 1);
                    });
                }
                if (nextBtn) {
                    nextBtn.addEventListener('click', function() {
                        if (currentIndex < cards.length - 1) setActiveDestination(currentIndex + 1);
                    });
                }
            })();

            // Home Hero Background Slider (Auto + Clickable Controls)
            (function() {
                const heroSlidesMeta = @json($heroSlides);
                const slideEls = Array.from(document.querySelectorAll('.hero-bg-slide'));
                const titleEl = document.getElementById('hero-slide-title');
                const subtitleEl = document.getElementById('hero-slide-subtitle');
                const counterEl = document.getElementById('hero-slide-counter');
                const heroPrev = document.getElementById('hero-prev-btn');
                const heroNext = document.getElementById('hero-next-btn');
                if (!slideEls.length) return;

                let heroIdx = 0;
                let heroTimer = null;

                function showHeroSlide(index) {
                    heroIdx = (index + slideEls.length) % slideEls.length;
                    slideEls.forEach(function(img, i) {
                        const active = i === heroIdx;
                        img.classList.toggle('opacity-100', active);
                        img.classList.toggle('opacity-0', !active);
                        img.classList.toggle('pointer-events-none', !active);
                    });
                    const meta = heroSlidesMeta[heroIdx] || {};
                    if (titleEl && meta.title) titleEl.textContent = meta.title;
                    if (subtitleEl && meta.subtitle) subtitleEl.textContent = meta.subtitle;
                    if (counterEl) counterEl.textContent = `${heroIdx + 1} / ${slideEls.length}`;
                }

                function resetHeroAutoPlay() {
                    if (heroTimer) clearInterval(heroTimer);
                    heroTimer = setInterval(function() {
                        showHeroSlide(heroIdx + 1);
                    }, 5000);
                }

                if (heroPrev) {
                    heroPrev.addEventListener('click', function() {
                        showHeroSlide(heroIdx - 1);
                        resetHeroAutoPlay();
                    });
                }
                if (heroNext) {
                    heroNext.addEventListener('click', function() {
                        showHeroSlide(heroIdx + 1);
                        resetHeroAutoPlay();
                    });
                }

                resetHeroAutoPlay();
            })();
        });
    </script>
@endpush
