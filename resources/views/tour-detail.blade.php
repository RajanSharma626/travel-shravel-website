@extends('layouts.app')

@section('title', $tour->title . ' - Travel Shravel')

@section('content')
    {{-- Top Header Section --}}
    <section class="bg-gray-50 py-8 border-b border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex mb-6 text-sm text-gray-400">
                <a href="{{ url('/') }}" class="hover:text-navy transition-colors">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ url('/tours') }}" class="hover:text-navy transition-colors">Tours</a>
                <span class="mx-2">/</span>
                <span class="text-navy font-medium">{{ $tour->title }}</span>
            </nav>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div>
                    <h1 class="text-3xl md:text-3xl leading-tight mb-3">{{ $tour->title }}</h1>
                    <div class="flex items-center gap-4">
                        <span class="px-3 py-1 bg-blue-50 text-[#0A4C95] border border-blue-100 text-xs font-semibold rounded-full uppercase tracking-wider">{{ $tour->tour_type }}</span>
                        <div class="flex text-amber-400 text-xs">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <span class="text-gray-400 text-sm">(0 Reviews)</span>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-navy hover:text-white hover:border-navy transition-all"><i class="fa-solid fa-share-nodes"></i></button>
                    <button class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-red-500 hover:text-white hover:border-red-500 transition-all"><i class="fa-regular fa-heart"></i></button>
                </div>
            </div>
        </div>
    </section>

    {{-- Hero Slider --}}
    <section class="py-6 sm:py-10 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="relative rounded-2xl overflow-hidden h-[260px] sm:h-[380px] md:h-[480px] border border-gray-200 group" id="hero-slider">
                @php
                    $slides = !empty($tour->images) && is_array($tour->images) 
                        ? array_values(array_filter($tour->images, fn($img) => is_string($img) && trim($img) !== '')) 
                        : [];
                    if (!empty($tour->primary_image) && !in_array($tour->primary_image, $slides)) {
                        array_unshift($slides, $tour->primary_image);
                    }
                    if (empty($slides)) {
                        $slides = ['https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=1600&q=80'];
                    }
                @endphp
                {{-- Slides --}}
                @foreach($slides as $index => $slide)
                    <div class="absolute inset-0 transition-opacity duration-1000 {{ $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}" data-slide="{{ $index }}">
                        <img src="{{ $slide }}" alt="{{ $tour->title }} Image {{ $index + 1 }}" class="w-full h-full object-cover">
                    </div>
                @endforeach

                {{-- Controls --}}
                @if(count($slides) > 1)
                <div class="absolute inset-0 flex items-center justify-between px-4 sm:px-6 pointer-events-none transition-opacity duration-300">
                    <button onclick="prevSlide()" class="w-10 h-10 rounded-full bg-white/90 backdrop-blur flex items-center justify-center text-navy shadow-sm pointer-events-auto hover:bg-[#0A4C95] hover:text-white transition-all focus:outline-none" aria-label="Previous Slide">
                        <i class="fa-solid fa-chevron-left text-sm"></i>
                    </button>
                    <button onclick="nextSlide()" class="w-10 h-10 rounded-full bg-white/90 backdrop-blur flex items-center justify-center text-navy shadow-sm pointer-events-auto hover:bg-[#0A4C95] hover:text-white transition-all focus:outline-none" aria-label="Next Slide">
                        <i class="fa-solid fa-chevron-right text-sm"></i>
                    </button>
                </div>

                {{-- Dots indicator --}}
                <div class="absolute bottom-6 sm:bottom-8 left-1/2 -translate-x-1/2 flex gap-2 sm:gap-3 z-20">
                    @foreach($slides as $index => $slide)
                        <div class="w-3 h-3 rounded-full {{ $index === 0 ? 'bg-white' : 'bg-white/40' }} transition-all cursor-pointer" onclick="goToSlide({{ $index }})" id="dot-{{ $index }}"></div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Quick Stats Bar --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-regular fa-clock"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Duration</p>
                        <p class="text-md font-semibold">
                            @if($tour->duration_days > 0 && $tour->duration_nights > 0)
                                {{ $tour->duration_days }} Days / {{ $tour->duration_nights }} Nights
                            @elseif($tour->duration_days > 0)
                                {{ $tour->duration_days }} {{ Str::plural('Day', $tour->duration_days) }}
                            @elseif($tour->duration_nights > 0)
                                {{ $tour->duration_nights }} {{ Str::plural('Night', $tour->duration_nights) }}
                            @else
                                {{ $tour->duration ?? 'Custom' }}
                            @endif
                        </p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-solid fa-people-group"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Group Size</p>
                        <p class="text-md font-semibold">{{ $tour->group_size ? 'Max ' . $tour->group_size . ' People' : 'Custom Group' }}</p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-solid fa-earth-asia"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Tour Type</p>
                        <p class="text-md font-semibold">{{ $tour->tour_type ?: 'Custom Tour' }}</p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-solid fa-language"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Languages</p>
                        <p class="text-md font-semibold">{{ $tour->languages ?: 'English, Hindi' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Content Section --}}
    <section class="py-12 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row gap-16">
                
                {{-- Left Column (Details) --}}
                <div class="lg:w-2/3 space-y-16">
                    
                    {{-- Description --}}
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-6 flex items-center gap-3">
                            <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                            Description
                        </h2>
                        <div class="text-gray-600 leading-relaxed text-[15px] space-y-6">
                            <p>{!! nl2br(e($tour->description)) !!}</p>
                        </div>
                    </div>

                    {{-- Highlights --}}
                    @if(!empty($tour->highlights) && is_array($tour->highlights))
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                            <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                            Highlights
                        </h2>
                        <ul class="space-y-4">
                            @foreach($tour->highlights as $index => $highlight)
                            <li class="bg-gray-50 p-5 rounded-2xl border border-gray-100 flex gap-4">
                                <div class="w-8 h-8 rounded-full bg-navy text-white flex-none flex items-center justify-center text-xs font-bold">{{ sprintf('%02d', $index + 1) }}</div>
                                <p class="text-gray-600 font-medium">{{ $highlight }}</p>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    {{-- Itinerary --}}
                    @if(!empty($tour->itinerary) && is_array($tour->itinerary))
                    <div>
                        <div class="flex items-center justify-between mb-8">
                            <h2 class="text-2xl font-semibold text-navy flex items-center gap-3">
                                <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                                Itinerary
                            </h2>
                        </div>
                        <div class="space-y-4 relative before:absolute before:left-8 before:top-4 before:bottom-4 before:w-0.5 before:bg-gray-100 before:z-0">
                            @foreach($tour->itinerary as $i => $day)
                                <div class="relative z-10">
                                    <button onclick="toggleDay({{ $i }})" class="w-full bg-white border border-gray-100 rounded-3xl p-6 flex items-center justify-between hover:shadow-lg transition-all text-left shadow-sm group">
                                        <div class="flex items-center gap-6">
                                            <div id="day-num-{{ $i }}" class="w-16 h-16 rounded-2xl bg-gray-50 text-navy font-bold flex flex-col items-center justify-center text-xs uppercase tracking-tighter group-hover:bg-navy group-hover:text-white transition-all">
                                                <span class="opacity-50">Day</span>
                                                <span class="text-xl">{{ sprintf('%02d', $i + 1) }}</span>
                                            </div>
                                            <h4 class="text-lg font-semibold">{{ $day['title'] ?? '' }}</h4>
                                        </div>
                                        <i class="fa-solid fa-chevron-down text-gray-300 transition-transform duration-300" id="day-icon-{{ $i }}"></i>
                                    </button>
                                    <div id="day-content-{{ $i }}" class="max-h-0 overflow-hidden transition-all duration-300 ease-in-out pl-24">
                                        <div class="p-8 text-gray-500 leading-relaxed border-l-2 border-[#0A4C95]/20 ml-2">
                                            {!! nl2br(e($day['content'] ?? '')) !!}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Included & Excluded --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        @if(!empty($tour->inclusions) && is_array($tour->inclusions))
                        <div>
                            <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                <span class="w-2 h-8 bg-green-500 rounded-full"></span>
                                Included
                            </h2>
                            <ul class="space-y-4">
                                @foreach($tour->inclusions as $item)
                                    <li class="flex items-start gap-3">
                                        <i class="fa-solid fa-circle-check text-green-500 mt-1"></i>
                                        <span class="text-gray-600 font-medium">{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        @if(!empty($tour->exclusions) && is_array($tour->exclusions))
                        <div>
                            <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                <span class="w-2 h-8 bg-red-400 rounded-full"></span>
                                Excluded
                            </h2>
                            <ul class="space-y-4">
                                @foreach($tour->exclusions as $item)
                                    <li class="flex items-start gap-3">
                                        <i class="fa-solid fa-circle-xmark text-red-300 mt-1"></i>
                                        <span class="text-gray-400 font-medium">{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>

                </div>

                {{-- Right Column (Sidebar Widget) --}}
                <div class="lg:w-1/3">
                    <div class="sticky top-28 space-y-8">
                        
                        {{-- Premium Booking/Inquiry Widget --}}
                        <div class="bg-white rounded-xl border border-gray-100 overflow-hidden" id="booking-widget">
                            {{-- Price Header --}}
                            <div class="bg-navy p-6 text-white">
                                <p class="text-[13px] opacity-80 mb-1">from <span class="text-2xl font-semibold ml-1">₹{{ number_format($tour->price, 2) }}</span></p>
                            </div>

                            {{-- Tab Switcher --}}
                            <div class="flex border-b border-gray-100">
                                <button onclick="switchTab('book')" id="tab-book" class="flex-1 py-4 text-xs font-bold tracking-widest text-[#0A4C95] border-b-2 border-[#0A4C95] transition-all">BOOK</button>
                                <button onclick="switchTab('inquiry')" id="tab-inquiry" class="flex-1 py-4 text-xs font-bold tracking-widest text-gray-400 border-b-2 border-transparent hover:text-gray-600 transition-all">INQUIRY</button>
                            </div>

                            {{-- Book Tab Content --}}
                            <div id="content-book" class="space-y-0">
                                {{-- Date Selector --}}
                                <div class="p-6 border-b border-gray-100 cursor-pointer group relative" onclick="document.getElementById('travel-date-picker').showPicker()">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 mb-1">Date</p>
                                            <p id="display-date" class="text-[15px] text-navy">14/04/2026</p>
                                        </div>
                                        <i class="fa-solid fa-chevron-down text-xs text-gray-400"></i>
                                    </div>
                                    <input type="date" id="travel-date-picker" class="absolute inset-0 opacity-0 cursor-pointer pointer-events-none" onchange="updateDate(this.value)">
                                </div>

                                {{-- Counters --}}
                                <div class="p-6 space-y-6 border-b border-gray-100">
                                    {{-- Adults --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Adults</p>
                                            <p class="text-[11px] text-gray-400">12 years and above</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button onclick="changeCount('adult', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-adult" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">2</span>
                                            <button onclick="changeCount('adult', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                    {{-- Children --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Children</p>
                                            <p class="text-[11px] text-gray-400">3 - 11 years</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button onclick="changeCount('child', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-child" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                            <button onclick="changeCount('child', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                    {{-- Infant --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Infant</p>
                                            <p class="text-[11px] text-gray-400">< 2 years</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button onclick="changeCount('infant', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-infant" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                            <button onclick="changeCount('infant', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Guest Names --}}
                                <div class="p-6 bg-gray-50/50 space-y-4">
                                    <p class="text-[13px] font-semibold text-gray-700">Guest Name *</p>
                                    <div class="flex items-center gap-4">
                                        <span class="text-sm text-gray-700 border-b border-gray-200 pb-1 w-8">Mr</span>
                                        <input type="text" placeholder="Guest name" class="flex-1 bg-transparent border-b border-gray-200 focus:border-navy outline-none py-1 text-sm text-gray-600 placeholder:text-gray-300 transition-colors">
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <span class="text-sm text-gray-700 border-b border-gray-200 pb-1 w-8">Mr</span>
                                        <input type="text" placeholder="Guest name" class="flex-1 bg-transparent border-b border-gray-200 focus:border-navy outline-none py-1 text-sm text-gray-600 placeholder:text-gray-300 transition-colors">
                                    </div>
                                </div>

                                {{-- Book Submit --}}
                                <div class="p-6 pb-2">
                                    <button class="w-full py-3 bg-navy text-white font-semibold rounded-lg shadow-lg hover:bg-navy/90 transition-all uppercase tracking-wider active:scale-95">
                                        BOOK NOW
                                    </button>
                                </div>
                            </div>

                            {{-- Inquiry Tab Content --}}
                            <div id="content-inquiry" class="hidden p-8 space-y-6">
                                <div class="space-y-4">
                                    <div class="relative">
                                        <p class="text-[11px] text-gray-400 mb-1">Name *</p>
                                        <input type="text" class="w-full bg-transparent border-b border-gray-200 focus:border-[#0A4C95] outline-none py-2 text-[15px] text-gray-700">
                                    </div>
                                    <div class="relative">
                                        <p class="text-[11px] text-gray-400 mb-1">Email *</p>
                                        <input type="email" class="w-full bg-transparent border-b border-gray-200 focus:border-[#0A4C95] outline-none py-2 text-[15px] text-gray-700">
                                    </div>
                                    <div class="relative">
                                        <p class="text-[11px] text-gray-400 mb-1">Phone *</p>
                                        <input type="tel" class="w-full bg-transparent border-b border-gray-200 focus:border-[#0A4C95] outline-none py-2 text-[15px] text-gray-700">
                                    </div>
                                    <div class="relative">
                                        <p class="text-[11px] text-gray-400 mb-1">Note *</p>
                                        <textarea rows="1" class="w-full bg-transparent border-b border-gray-200 focus:border-[#0A4C95] outline-none py-2 text-[15px] text-gray-700 resize-none"></textarea>
                                    </div>
                                </div>
                                <div class="flex justify-center pt-4">
                                    <button class="w-full py-3 bg-[#0A4C95] hover:bg-[#083B77] text-white font-semibold rounded-xl shadow-lg shadow-[#0A4C95]/20 transition-all uppercase tracking-widest active:scale-95">
                                        SEND
                                    </button>
                                </div>
                            </div>
                            
                            {{-- Bottom Aesthetic Bar --}}
                            <div class="h-1 bg-[#0A4C95]"></div>
                        </div>

                        {{-- Why Choose Us --}}
                        <div class="bg-gray-50 rounded-[40px] p-8 border border-gray-100 border-dashed">
                            <h4 class="text-lg font-bold text-navy mb-6">Tour Information</h4>
                            <ul class="space-y-4">
                                <li class="flex items-center gap-3 text-sm text-gray-500">
                                    <i class="fa-solid fa-headset text-[#0A4C95]"></i>
                                    <span>24/7 Dedicated Support</span>
                                </li>
                                <li class="flex items-center gap-3 text-sm text-gray-500">
                                    <i class="fa-solid fa-shield-halved text-[#0A4C95]"></i>
                                    <span>Secure Payment Gateway</span>
                                </li>
                                <li class="flex items-center gap-3 text-sm text-gray-500">
                                    <i class="fa-solid fa-calendar-check text-[#0A4C95]"></i>
                                    <span>Flexible Cancellation</span>
                                </li>
                            </ul>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- Tour's Location --}}
    <section class="py-16 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                <h2 class="text-2xl font-semibold text-navy">Tour's Location</h2>
                <div class="flex items-center gap-2 text-gray-500 text-sm">
                    <i class="fa-solid fa-location-dot"></i>
                    <span>{{ $tour->location }}</span>
                </div>
            </div>
            <div class="w-full rounded-2xl overflow-hidden shadow-sm border border-gray-100 h-[450px]">
                @if($tour->map_url)
                    <iframe 
                        src="{{ $tour->map_url }}" 
                        width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                @else
                    <iframe 
                        src="https://maps.google.com/maps?q={{ urlencode($tour->title . ' ' . $tour->location) }}&t=m&z=12&output=embed&iwloc=near" 
                        width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                @endif
            </div>
        </div>
    </section>

    {{-- FAQs Section --}}
    <section class="py-16 bg-white border-t border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-navy mb-8">FAQs</h2>
            <div class="space-y-4">
                @foreach([['Cable Car is included in the package?', 'No, Cable Car is not included in the package.'], ['Why sightseeing of Pahalgam is not included in the Package?', 'Sightseeing of Pahalgam is not included because it requires a separate local taxi union vehicle which is not part of the standard package price.']] as $idx => $faq)
                    <div class="border border-gray-100 rounded-lg overflow-hidden transition-all duration-300">
                        <button onclick="toggleFaq({{ $idx }})" class="w-full p-6 flex items-center justify-between text-left hover:bg-gray-50/50 transition-colors">
                            <div class="flex items-center gap-4">
                                <i class="fa-regular fa-question-circle text-gray-400 text-lg"></i>
                                <span class="font-semibold text-gray-800">{{ $faq[0] }}</span>
                            </div>
                            <i id="faq-icon-{{ $idx }}" class="fa-solid fa-chevron-down text-navy text-xs transition-transform duration-300"></i>
                        </button>
                        <div id="faq-content-{{ $idx }}" class="max-h-0 overflow-hidden transition-all duration-500 ease-in-out bg-gray-50/30">
                            <div class="p-6 pt-0 text-sm text-gray-500 leading-relaxed">
                                {{ $faq[1] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Reviews Section --}}
    <section class="py-16 bg-white border-t border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-navy mb-12">Reviews</h2>
            
            {{-- Review Summary Card --}}
            <div class="bg-white border border-gray-100 rounded-2xl p-8 md:p-12 mb-16">
                <div class="flex flex-col md:flex-row items-center gap-12">
                    <div class="text-center md:border-r md:border-gray-100 md:pr-12">
                        <div class="text-6xl font-semibold text-[#5D99FF] mb-2">5<span class="text-2xl text-gray-300 font-normal">/5</span></div>
                        <div class="text-xl font-semibold text-navy mb-1">Excellent</div>
                        <p class="text-xs text-gray-400">Based on 0 review</p>
                    </div>
                    <div class="flex-1 w-full space-y-3">
                        @foreach([['Excellent', 1, '100%'], ['Very Good', 0, '0%'], ['Average', 0, '0%'], ['Poor', 0, '0%'], ['Terrible', 0, '0%']] as $bar)
                            <div class="flex items-center gap-4 text-xs font-medium">
                                <span class="w-20 text-gray-500">{{ $bar[0] }}</span>
                                <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gray-200 rounded-full" style="width: {{ $bar[2] }}"></div>
                                </div>
                                <span class="w-4 text-gray-400 text-right">{{ $bar[1] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Write a Review Form --}}
            <div>
                <p class="text-xs text-gray-400 mb-2">Showing 1 - 0 of 0 in total</p>
                <div class="flex items-center gap-2 cursor-pointer mb-8 group" onclick="toggleReviewForm()">
                    <h3 class="text-lg font-semibold text-navy">Write a review</h3>
                    <i id="review-chevron" class="fa-solid fa-chevron-down text-gray-400 text-xs transition-transform duration-300"></i>
                </div>
                
                <div id="review-form-container" class="max-h-0 overflow-hidden transition-all duration-700 ease-in-out">
                    <div class="bg-gray-50/50 rounded-2xl p-8 md:p-12 border border-gray-100">
                        <h4 class="text-xs font-bold tracking-widest text-navy uppercase mb-4">LEAVE A REVIEW</h4>
                        <p class="text-xs text-gray-400 mb-8">Your email address will not be published. Required fields are marked *</p>

                        <form action="#" class="space-y-8">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <input type="text" placeholder="Name *" class="w-full px-5 py-3.5 bg-white border border-gray-100 rounded-xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-sm transition-all placeholder:text-gray-300">
                                <input type="email" placeholder="Email *" class="w-full px-5 py-3.5 bg-white border border-gray-100 rounded-xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-sm transition-all placeholder:text-gray-300">
                            </div>
                            <input type="text" placeholder="Title *" class="w-full px-5 py-3.5 bg-white border border-gray-100 rounded-xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-sm transition-all placeholder:text-gray-300">
                            
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                                {{-- Star Ratings --}}
                                <div class="bg-white p-8 rounded-2xl border border-gray-50 space-y-6">
                                    @foreach(['Sleep', 'Location', 'Service', 'Cleanliness', 'Room(s)'] as $cat)
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-semibold text-gray-400">{{ $cat }}</span>
                                            <div class="flex gap-1 text-gray-200 text-sm">
                                                @for($i=0; $i<5; $i++)
                                                    <i class="fa-solid fa-star cursor-pointer hover:text-amber-400 transition-colors"></i>
                                                @endfor
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                {{-- Content area --}}
                                <div class="relative">
                                    <textarea placeholder="Content *" rows="8" class="w-full px-8 py-8 bg-white border border-gray-50 rounded-2xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-[15px] text-gray-600 transition-all resize-none placeholder:text-gray-300"></textarea>
                                </div>
                            </div>

                            <div class="pt-4">
                                <button type="submit" class="px-10 py-3.5 bg-[#5D99FF] text-white font-semibold rounded-lg shadow-lg hover:bg-blue-500 transition-all uppercase tracking-wider active:scale-95">
                                    POST REVIEW
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- You Might Also Like --}}
    <section class="py-24 bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-semibold text-navy mb-12 text-center">You Might Also Like</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                @foreach([
                    ['Ladakh Expedition', '6 Days', '$850', 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=600&q=80', 'Ladakh, India'], 
                    ['Goa Sun & Sand', '4 Days', '$420', 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?auto=format&fit=crop&w=600&q=80', 'Goa, India'], 
                    ['Kerala Backwaters', '5 Days', '$590', 'https://images.unsplash.com/photo-1602216056096-3b40cc0c9944?auto=format&fit=crop&w=600&q=80', 'Kerala, India']
                ] as $tour)
                    <x-tour-card 
                        :title="$tour[0]"
                        :duration="$tour[1]"
                        :price="$tour[2]"
                        :image="$tour[3]"
                        :location="$tour[4]"
                    />
                @endforeach
            </div>
        </div>
    </section>

    <script>
        let currentSlide = 0;
        let slideInterval = null;

        function getSliderData() {
            const slider = document.getElementById('hero-slider');
            if (!slider) return { slides: [], dots: [], total: 0 };
            const slides = slider.querySelectorAll('[data-slide]');
            const dots = slider.querySelectorAll('[id^="dot-"]');
            return { slides, dots, total: slides.length };
        }

        function showSlide(index) {
            const { slides, dots, total } = getSliderData();
            if (total === 0) return;

            currentSlide = (index + total) % total;

            slides.forEach((slide, i) => {
                if (i === currentSlide) {
                    slide.style.opacity = '1';
                    slide.classList.remove('pointer-events-none');
                } else {
                    slide.style.opacity = '0';
                    slide.classList.add('pointer-events-none');
                }
            });

            dots.forEach((dot, i) => {
                dot.classList.toggle('bg-white', i === currentSlide);
                dot.classList.toggle('bg-white/40', i !== currentSlide);
            });
        }

        function nextSlide() {
            const { total } = getSliderData();
            if (total > 1) {
                showSlide(currentSlide + 1);
                resetTimer();
            }
        }

        function prevSlide() {
            const { total } = getSliderData();
            if (total > 1) {
                showSlide(currentSlide - 1);
                resetTimer();
            }
        }

        function goToSlide(index) {
            showSlide(index);
            resetTimer();
        }

        function resetTimer() {
            if (slideInterval) {
                clearInterval(slideInterval);
                slideInterval = null;
            }
            const { total } = getSliderData();
            if (total > 1) {
                slideInterval = setInterval(function() {
                    const { total: currentTotal } = getSliderData();
                    if (currentTotal > 1) {
                        showSlide(currentSlide + 1);
                    }
                }, 5000);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            resetTimer();
        });

        function toggleDay(index) {
            const content = document.getElementById(`day-content-${index}`);
            const icon = document.getElementById(`day-icon-${index}`);
            const num = document.getElementById(`day-num-${index}`);
            
            if (content.style.maxHeight) {
                content.style.maxHeight = null;
                icon.style.transform = 'rotate(0deg)';
                num.classList.remove('bg-navy', 'text-white');
                num.classList.add('bg-gray-50', 'text-navy');
            } else {
                content.style.maxHeight = content.scrollHeight + "px";
                icon.style.transform = 'rotate(180deg)';
                num.classList.remove('bg-gray-50', 'text-navy');
                num.classList.add('bg-navy', 'text-white');
            }
        }

        function toggleAllItineraries() {
            for (let i = 0; i < 5; i++) {
                const content = document.getElementById(`day-content-${i}`);
                if (!content.style.maxHeight) {
                    toggleDay(i);
                }
            }
        }

        function switchTab(tab) {
            const bookContent = document.getElementById('content-book');
            const inquiryContent = document.getElementById('content-inquiry');
            const bookBtn = document.getElementById('tab-book');
            const inquiryBtn = document.getElementById('tab-inquiry');

            if (tab === 'book') {
                bookContent.classList.remove('hidden');
                inquiryContent.classList.add('hidden');
                bookBtn.classList.add('text-[#0A4C95]', 'border-[#0A4C95]');
                bookBtn.classList.remove('text-gray-400', 'border-transparent');
                inquiryBtn.classList.remove('text-[#0A4C95]', 'border-[#0A4C95]');
                inquiryBtn.classList.add('text-gray-400', 'border-transparent');
            } else {
                bookContent.classList.add('hidden');
                inquiryContent.classList.remove('hidden');
                inquiryBtn.classList.add('text-[#0A4C95]', 'border-[#0A4C95]');
                inquiryBtn.classList.remove('text-gray-400', 'border-transparent');
                bookBtn.classList.remove('text-[#0A4C95]', 'border-[#0A4C95]');
                bookBtn.classList.add('text-gray-400', 'border-transparent');
            }
        }

        function changeCount(type, delta) {
            const el = document.getElementById(`count-${type}`);
            let val = parseInt(el.innerText);
            val = Math.max(0, val + delta);
            el.innerText = val;
        }

        function updateDate(dateStr) {
            if (!dateStr) return;
            const [year, month, day] = dateStr.split('-');
            const formattedDate = `${day}/${month}/${year}`;
            document.getElementById('display-date').innerText = formattedDate;
        }

        function toggleFaq(index) {
            const content = document.getElementById(`faq-content-${index}`);
            const icon = document.getElementById(`faq-icon-${index}`);
            
            if (content.style.maxHeight && content.style.maxHeight !== '0px') {
                content.style.maxHeight = '0px';
                icon.style.transform = 'rotate(0deg)';
            } else {
                content.style.maxHeight = content.scrollHeight + "px";
                icon.style.transform = 'rotate(180deg)';
            }
        }

        function toggleReviewForm() {
            const container = document.getElementById('review-form-container');
            const icon = document.getElementById('review-chevron');
            
            if (container.style.maxHeight && container.style.maxHeight !== '0px') {
                container.style.maxHeight = '0px';
                icon.style.transform = 'rotate(0deg)';
            } else {
                container.style.maxHeight = container.scrollHeight + "px";
                icon.style.transform = 'rotate(180deg)';
            }
        }
    </script>
@endsection
