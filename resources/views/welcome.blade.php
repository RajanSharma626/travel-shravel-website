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
    <section class="relative min-h-[580px] sm:min-h-[640px] md:h-[680px] w-full flex items-center overflow-hidden">
        {{-- Panoramic Background Image --}}
        <div class="absolute inset-0">
            <img src="https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=85&w=2000" 
                 alt="Kashmir Dal Lake & Himalayas" 
                 class="w-full h-full object-cover object-center scale-105 transition-transform duration-1000">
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
                        Complete Travel Solutions for Jammu & Kashmir, India and International Destinations.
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
                    <div class="text-right">
                        <span class="font-script text-white text-4xl lg:text-5xl drop-shadow-lg -rotate-3 block leading-tight">
                            Kashmir
                        </span>
                        <span class="font-script text-white/90 text-xl lg:text-2xl drop-shadow block -rotate-3 -mt-1 font-light">
                            More than just a destination...
                        </span>
                    </div>

                    {{-- Slider Pagination Indicator --}}
                    <div class="flex items-center gap-3 text-white/90 text-xs font-semibold backdrop-blur-md bg-black/30 border border-white/20 px-3.5 py-1.5 rounded-full shadow-sm">
                        <button type="button" class="hover:text-white transition"><i class="fa-solid fa-chevron-left text-[10px]"></i></button>
                        <span class="tracking-widest">1 / 5</span>
                        <button type="button" class="hover:text-white transition"><i class="fa-solid fa-chevron-right text-[10px]"></i></button>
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
                <a href="{{ url('/hotel-search-layout') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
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
                <a href="{{ url('/tour') }}" class="group flex flex-col items-center p-2 rounded-xl hover:bg-blue-50/60 transition">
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
    <section class="pt-10 pb-16 max-w-6xl mx-auto px-4 sm:px-6" id="main-search-bar">
        <div class="bg-white rounded-3xl shadow-lg border border-slate-100 p-6 sm:p-8">
            {{-- Search Header & Tabs --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Where do you want to go?</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Your next adventure is just a few clicks away.</p>
                </div>
                {{-- Category Tabs --}}
                <div class="flex items-center gap-1.5 bg-slate-100/80 p-1 rounded-full self-start lg:self-auto overflow-x-auto max-w-full">
                    <button type="button" class="search-category-btn px-4 py-1.5 rounded-full text-xs font-semibold bg-[#0A4C95] text-white shadow-sm transition">Holidays</button>
                    <a href="{{ url('/hotel-search-layout') }}" class="search-category-btn px-4 py-1.5 rounded-full text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Hotels</a>
                    <a href="{{ url('/flights') }}" class="search-category-btn px-4 py-1.5 rounded-full text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Flights</a>
                    <a href="{{ url('/cars') }}" class="search-category-btn px-4 py-1.5 rounded-full text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Transfers</a>
                    <a href="{{ url('/contact') }}?type=b2b" class="search-category-btn px-4 py-1.5 rounded-full text-xs font-semibold text-slate-600 hover:text-slate-900 transition">B2B Enquiry</a>
                </div>
            </div>

            {{-- Search Form Row --}}
            <form action="{{ url('/tours') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4 items-center">
                {{-- Field 1: Destination --}}
                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-location-dot text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Destination</label>
                        <select name="destination" class="w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 focus:ring-0 cursor-pointer">
                            <option value="">Select Destination</option>
                            <option value="Kashmir">Kashmir, J&K</option>
                            <option value="Jammu">Jammu, J&K</option>
                            <option value="Ladakh">Ladakh</option>
                            <option value="Himachal">Himachal Pradesh</option>
                            <option value="Goa">Goa</option>
                            <option value="Dubai">Dubai, UAE</option>
                            <option value="Bali">Bali, Indonesia</option>
                            <option value="Thailand">Thailand</option>
                        </select>
                    </div>
                </div>

                {{-- Field 2: Travel Date --}}
                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3 cursor-pointer" id="date-range-picker">
                    <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                        <i class="fa-regular fa-calendar-days text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Travel Date</label>
                        <input type="text" id="travel-dates-input" placeholder="Select Dates" readonly 
                               class="w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 focus:ring-0 cursor-pointer pointer-events-none truncate">
                    </div>
                </div>

                {{-- Field 3: Travellers --}}
                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-user-group text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Travellers</label>
                        <select name="travellers" class="w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 focus:ring-0 cursor-pointer">
                            <option value="2 Adults, 0 Child">2 Adults, 0 Child</option>
                            <option value="1 Adult, 0 Child">1 Adult (Solo)</option>
                            <option value="2 Adults, 1 Child">2 Adults, 1 Child</option>
                            <option value="2 Adults, 2 Children">2 Adults, 2 Children</option>
                            <option value="Family / Group">Family / Group (4+)</option>
                        </select>
                    </div>
                </div>

                {{-- Field 4: Trip Type --}}
                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-100/60 text-[#0A4C95] flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-compass text-sm"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Trip Type</label>
                        <select name="trip_type" class="w-full bg-transparent border-none p-0 text-xs font-semibold text-slate-800 focus:ring-0 cursor-pointer">
                            <option value="">Choose Type</option>
                            <option value="Family Holidays">Family Holidays</option>
                            <option value="Honeymoon Special">Honeymoon Special</option>
                            <option value="Adventure & Trekking">Adventure & Trekking</option>
                            <option value="Luxury & B2B">Luxury & B2B</option>
                            <option value="Group Tour">Group Tour</option>
                        </select>
                    </div>
                </div>

                {{-- Field 5: Submit Action Button --}}
                <div>
                    <button type="submit" 
                            class="w-full bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white py-4 px-6 rounded-2xl font-bold text-xs sm:text-sm shadow-md shadow-[#0A4C95]/20 transition flex items-center justify-center gap-2">
                        <span>Plan My Journey</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </div>
            </form>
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

                    {{-- Card 2: J&K Destination Experts --}}
                    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0A4C95] flex items-center justify-center mb-3">
                            <i class="fa-solid fa-mountain text-sm"></i>
                        </div>
                        <h3 class="text-xs font-bold text-slate-900 mb-1.5">J&K Destination Experts</h3>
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

    {{-- 5. DISCOVER WHERE YOUR JOURNEY TAKES YOU (Destinations Grid) --}}
    <section class="py-14 sm:py-20 bg-white" id="destinations-section">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Header --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 sm:mb-10">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Discover Where Your Journey Takes You</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">From snow-capped mountains to tropical beaches — explore the world with Travel Shravel.</p>
                </div>
                <a href="{{ url('/tours') }}" class="text-[#0A4C95] hover:text-[#083B77] font-semibold text-xs sm:text-sm flex items-center gap-1.5 transition">
                    <span>Explore All Destinations</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            {{-- 8 Portrait Cards Grid --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 sm:gap-4">
                {{-- Dest 1: Kashmir --}}
                <a href="{{ url('/tours') }}?destination=Kashmir" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1595815771614-ade9d652a65d?auto=format&fit=crop&q=80&w=600" 
                         alt="Kashmir" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Kashmir</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Paradise beyond expectations</p>
                    </div>
                </a>

                {{-- Dest 2: Jammu --}}
                <a href="{{ url('/tours') }}?destination=Jammu" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1562016600-ece13e8ba570?auto=format&fit=crop&q=80&w=600" 
                         alt="Jammu" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Jammu</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">The gateway to the Himalayas</p>
                    </div>
                </a>

                {{-- Dest 3: Ladakh --}}
                <a href="{{ url('/tours') }}?destination=Ladakh" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1581793745862-99fde7fa73d2?auto=format&fit=crop&q=80&w=600" 
                         alt="Ladakh" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Ladakh</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Adventure at altitude</p>
                    </div>
                </a>

                {{-- Dest 4: Himachal --}}
                <a href="{{ url('/tours') }}?destination=Himachal" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?auto=format&fit=crop&q=80&w=600" 
                         alt="Himachal" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Himachal</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Mountains, Moments, Memories</p>
                    </div>
                </a>

                {{-- Dest 5: Goa --}}
                <a href="{{ url('/tours') }}?destination=Goa" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?auto=format&fit=crop&q=80&w=600" 
                         alt="Goa" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Goa</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Sun, Sand, Celebration</p>
                    </div>
                </a>

                {{-- Dest 6: Dubai --}}
                <a href="{{ url('/tours') }}?destination=Dubai" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1512453979798-5ea266f8880c?auto=format&fit=crop&q=80&w=600" 
                         alt="Dubai" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Dubai</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Luxury meets adventure</p>
                    </div>
                </a>

                {{-- Dest 7: Bali --}}
                <a href="{{ url('/tours') }}?destination=Bali" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&q=80&w=600" 
                         alt="Bali" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Bali</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Tropical escapes reimagined</p>
                    </div>
                </a>

                {{-- Dest 8: Thailand --}}
                <a href="{{ url('/tours') }}?destination=Thailand" class="group relative rounded-2xl overflow-hidden h-60 sm:h-72 shadow-sm hover:shadow-lg transition">
                    <img src="https://images.unsplash.com/photo-1506665531195-3566af2b4dfa?auto=format&fit=crop&q=80&w=600" 
                         alt="Thailand" class="w-full h-full object-cover group-hover:scale-110 transition duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/30 to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-white">
                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wide leading-tight">Thailand</h3>
                        <p class="text-[9px] text-slate-300 mt-0.5 line-clamp-1">Your perfect Asian gateway</p>
                    </div>
                </a>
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
            <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-12">
                
                {{-- Handshake Image Card --}}
                <div class="w-full sm:w-80 lg:w-96 shrink-0">
                    <div class="relative rounded-3xl overflow-hidden shadow-2xl border-2 border-white/20 aspect-[4/3]">
                        <img src="https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&q=80&w=800" 
                             alt="Travel Partner Handshake" 
                             class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>
                    </div>
                </div>

                {{-- Center Content & Checklists --}}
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
                    <p class="text-xs text-slate-200/90 leading-relaxed mb-6 max-w-2xl">
                        Looking for a dependable B2B travel partner in Jammu & Kashmir? Travel Shravel supports travel agents with customised tour packages, hotels, transportation, activities and destination coordination across J&K.
                    </p>

                    {{-- Checklist Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mb-6 text-xs text-slate-100">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-blue-400 text-sm"></i>
                            <span>B2B Tour Packages</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-blue-400 text-sm"></i>
                            <span>Hotel Contracts & Bookings</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-blue-400 text-sm"></i>
                            <span>Transportation & Transfers</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-blue-400 text-sm"></i>
                            <span>Customised Itineraries</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-blue-400 text-sm"></i>
                            <span>Destination Support</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-blue-400 text-sm"></i>
                            <span>Fast Coordination</span>
                        </div>
                    </div>

                    <a href="{{ url('/contact') }}?type=b2b" 
                       class="inline-flex items-center gap-2 bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white px-7 py-3 rounded-full text-xs font-semibold shadow-lg shadow-black/20 border border-white/20 transition">
                        <span>Partner With Us</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>

                {{-- Far Right Script Calligraphy --}}
                <div class="hidden xl:block text-right self-center">
                    <span class="font-script text-white/40 text-6xl block -rotate-6 select-none whitespace-nowrap">
                        Stronger Together
                    </span>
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
                    <div class="lg:col-span-5 flex flex-col sm:flex-row lg:flex-col gap-3 text-xs text-slate-700">
                        <a href="tel:+919086421601" class="flex items-center gap-2.5 p-2.5 bg-white/80 rounded-xl border border-blue-100 hover:border-[#0A4C95] transition">
                            <i class="fa-solid fa-phone text-[#0A4C95]"></i>
                            <span class="font-semibold">+91 9086 421 601</span>
                        </a>
                        <a href="mailto:info@travelshravel.com" class="flex items-center gap-2.5 p-2.5 bg-white/80 rounded-xl border border-blue-100 hover:border-[#0A4C95] transition">
                            <i class="fa-regular fa-envelope text-[#0A4C95]"></i>
                            <span class="font-semibold">info@travelshravel.com</span>
                        </a>
                        <a href="https://www.travelshravel.com" target="_blank" class="flex items-center gap-2.5 p-2.5 bg-white/80 rounded-xl border border-blue-100 hover:border-[#0A4C95] transition">
                            <i class="fa-solid fa-globe text-[#0A4C95]"></i>
                            <span class="font-semibold">www.travelshravel.com</span>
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
            // Flatpickr range picker for travel dates
            flatpickr("#date-range-picker", {
                mode: "range",
                minDate: "today",
                dateFormat: "d M Y",
                onChange: function(selectedDates, dateStr, instance) {
                    if (selectedDates.length === 1) {
                        document.getElementById('travel-dates-input').value = instance.formatDate(selectedDates[0], "d M Y") + " - ...";
                    } else if (selectedDates.length > 1) {
                        document.getElementById('travel-dates-input').value = instance.formatDate(selectedDates[0], "d M") + " - " + instance.formatDate(selectedDates[1], "d M Y");
                    } else {
                        document.getElementById('travel-dates-input').value = "";
                    }
                }
            });
        });
    </script>
@endpush
