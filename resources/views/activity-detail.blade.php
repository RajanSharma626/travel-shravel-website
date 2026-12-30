@extends('layouts.app')

@php
    $activityDefaultTitle = $activity->title . ' - Travel Shravel';
    $activitySeoTitle = trim((string) ($activity->seo['meta_title'] ?? '')) ?: $activityDefaultTitle;
    $activityDefaultImage = $activity->primary_image ?: ($activity->images[0] ?? '');
@endphp

@section('title', $activitySeoTitle)

@push('meta')
    @include('partials.seo-meta', [
        'seoData' => $activity->seo ?? [],
        'defaultTitle' => $activityDefaultTitle,
        'defaultDescription' => $activity->description ?? '',
        'defaultImage' => $activityDefaultImage,
    ])
@endpush

@section('content')
    {{-- Top Header Section --}}
    <section class="bg-gray-50 py-8 border-b border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex mb-6 text-sm text-gray-400">
                <a href="{{ url('/') }}" class="hover:text-navy transition-colors">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ url('/activities') }}" class="hover:text-navy transition-colors">Activities</a>
                <span class="mx-2">/</span>
                <span class="text-navy font-medium">{{ $activity->title }}</span>
            </nav>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div>
                    <h1 class="text-3xl md:text-3xl leading-tight mb-3">{{ $activity->title }}</h1>
                    <div class="flex items-center gap-4">
                        <span class="px-3 py-1 bg-blue-50 text-[#0A4C95] border border-blue-100 text-xs font-semibold rounded-full uppercase tracking-wider">Activity</span>
                        <div class="flex items-center gap-2 text-gray-500 text-sm">
                            <i class="fa-solid fa-location-dot text-[#0A4C95]"></i>
                            <span>{{ $activity->location }}</span>
                        </div>
                        <div class="flex text-amber-400 text-xs ml-2">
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
                    $slides = !empty($activity->images) && is_array($activity->images) 
                        ? array_values(array_filter($activity->images, fn($img) => is_string($img) && trim($img) !== '')) 
                        : [];
                    if (!empty($activity->primary_image) && !in_array($activity->primary_image, $slides)) {
                        array_unshift($slides, $activity->primary_image);
                    }
                    if (empty($slides)) {
                        $slides = ['https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1600&q=80'];
                    }
                @endphp
                {{-- Slides --}}
                @foreach($slides as $index => $slide)
                    <div class="absolute inset-0 transition-opacity duration-1000 {{ $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}" data-slide="{{ $index }}">
                        <img src="{{ $slide }}" alt="{{ $activity->title }} Image {{ $index + 1 }}" class="w-full h-full object-cover">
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
                        <p class="text-md font-semibold">{{ $activity->duration }}</p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-solid fa-ban"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Cancellation</p>
                        <p class="text-md font-semibold">Flexible Policy</p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-solid fa-people-group"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Group Size</p>
                        <p class="text-md font-semibold">Open Group</p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i class="fa-solid fa-language"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Languages</p>
                        <p class="text-md font-semibold">English, Hindi</p>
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
                        <div class="text-gray-600 leading-relaxed text-[15px] [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-navy [&_h2]:mb-3 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-navy [&_h3]:mb-2 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-4 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-4 [&_a]:text-[#0A4C95] [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-[#0A4C95] [&_blockquote]:pl-4 [&_blockquote]:italic">
                            @php
                                $rawDesc = $activity->description ?? '';
                                $hasHtmlTags = $rawDesc !== strip_tags($rawDesc);
                                $safeDesc = strip_tags($rawDesc, '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>');
                                $safeDesc = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', $safeDesc);
                                $safeDesc = preg_replace('/href\s*=\s*(["\'])\s*javascript:.*?\1/i', 'href="#"', $safeDesc);
                            @endphp
                            @if ($hasHtmlTags)
                                {!! $safeDesc !!}
                            @else
                                <p>{!! nl2br(e($rawDesc)) !!}</p>
                            @endif
                        </div>
                    </div>

                    {{-- Highlights --}}
                    @if(!empty($activity->highlights) && is_array($activity->highlights))
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                            <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                            Highlights
                        </h2>
                        <ul class="space-y-4">
                            @foreach($activity->highlights as $index => $highlight)
                            @php
                                $safeHighlight = preg_replace('/<(b|strong|i|em|u)\b[^>]*>/i', '<$1>', strip_tags((string) $highlight, '<b><strong><i><em><u>'));
                            @endphp
                            <li class="bg-gray-50 p-5 rounded-2xl border border-gray-100 flex gap-4 min-w-0">
                                <div class="w-8 h-8 rounded-full bg-navy text-white flex-none flex items-center justify-center text-xs font-bold">{{ sprintf('%02d', $index + 1) }}</div>
                                <p class="text-gray-600 font-medium min-w-0 flex-1 break-words [overflow-wrap:anywhere]">{!! $safeHighlight !!}</p>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    {{-- Included & Excluded --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        @if(!empty($activity->inclusions) && is_array($activity->inclusions))
                        <div class="min-w-0">
                            <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                <span class="w-2 h-8 bg-green-500 rounded-full"></span>
                                Included
                            </h2>
                            <ul class="space-y-4">
                                @foreach($activity->inclusions as $item)
                                    @php
                                        $normalizedItem = (string) $item;
                                        while (stripos($normalizedItem, '&amp;amp;') !== false) {
                                            $normalizedItem = str_ireplace('&amp;amp;', '&amp;', $normalizedItem);
                                        }
                                        $safeItem = preg_replace('/<(b|strong|i|em|u)\b[^>]*>/i', '<$1>', strip_tags($normalizedItem, '<b><strong><i><em><u>'));
                                    @endphp
                                    <li class="flex items-start gap-3 min-w-0">
                                        <i class="fa-solid fa-circle-check text-green-500 mt-1 shrink-0"></i>
                                        <span class="text-gray-600 font-medium min-w-0 flex-1 break-words [overflow-wrap:anywhere]">{!! $safeItem !!}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        @if(!empty($activity->exclusions) && is_array($activity->exclusions))
                        <div class="min-w-0">
                            <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                <span class="w-2 h-8 bg-red-400 rounded-full"></span>
                                Excluded
                            </h2>
                            <ul class="space-y-4">
                                @foreach($activity->exclusions as $item)
                                    @php
                                        $normalizedItem = (string) $item;
                                        while (stripos($normalizedItem, '&amp;amp;') !== false) {
                                            $normalizedItem = str_ireplace('&amp;amp;', '&amp;', $normalizedItem);
                                        }
                                        $safeItem = preg_replace('/<(b|strong|i|em|u)\b[^>]*>/i', '<$1>', strip_tags($normalizedItem, '<b><strong><i><em><u>'));
                                    @endphp
                                    <li class="flex items-start gap-3 min-w-0">
                                        <i class="fa-solid fa-circle-xmark text-red-300 mt-1 shrink-0"></i>
                                        <span class="text-gray-400 font-medium min-w-0 flex-1 break-words [overflow-wrap:anywhere]">{!! $safeItem !!}</span>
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
                        @php
                            $isAgentUser = \App\Models\User::currentUserIsAgent();
                            $activityFallbackPrice = (float) ($activity->display_price ?? 0);
                            $pricing = is_array($activity->pricing_settings ?? null) ? $activity->pricing_settings : [];
                            $priceType = ($pricing['price_type'] ?? 'by_person') === 'fixed' ? 'fixed' : 'by_person';
                            $adultPrice = $activityFallbackPrice;
                            $legacyChildPrice = isset($pricing['child_price']) && $pricing['child_price'] !== '' ? (float) $pricing['child_price'] : 0.0;
                            $child2to5Price = isset($pricing['child_2_5_price']) && $pricing['child_2_5_price'] !== '' ? (float) $pricing['child_2_5_price'] : $legacyChildPrice;
                            $child6to11Price = isset($pricing['child_6_11_price']) && $pricing['child_6_11_price'] !== '' ? (float) $pricing['child_6_11_price'] : $legacyChildPrice;
                            $infantPrice = isset($pricing['infant_price']) && $pricing['infant_price'] !== '' ? (float) $pricing['infant_price'] : 0.0;
                            $fixedPrice = $activityFallbackPrice;
                            $displayBasePrice = $activityFallbackPrice;

                            $disableAdult = !empty($pricing['disable_adult_booking']);
                            $disableChild = !empty($pricing['disable_child_booking']);
                            $disableInfant = !empty($pricing['disable_infant_booking']);
                            $activityAvailability = is_array($activity->availability ?? null) ? $activity->availability : [];
                            $clientPricingConfig = [
                                'price_type' => $priceType,
                                'fixed_price' => $fixedPrice,
                                'adult_price' => $adultPrice,
                                'child_2_5_price' => $child2to5Price,
                                'child_6_11_price' => $child6to11Price,
                                'infant_price' => $infantPrice,
                            ];
                            $showBook = (bool) ($activity->enable_booking ?? true);
                            $showInquiry = (bool) ($activity->enable_inquiry ?? true);
                        @endphp
                        <div class="bg-white rounded-xl border border-gray-100 overflow-hidden" id="booking-widget">
                            {{-- Price Header --}}
                            <div class="bg-navy p-6 text-white">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[13px] opacity-80 mb-1">{{ $priceType === 'fixed' ? 'fixed' : 'from' }} <span class="text-2xl font-semibold ml-1">₹{{ number_format($displayBasePrice, 2) }}</span></p>
                                    @if ($isAgentUser)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 text-[10px] font-bold uppercase tracking-wider shrink-0">Agent Rate</span>
                                    @endif
                                </div>
                            </div>

                            @if ($showBook || $showInquiry)
                            {{-- Tab Switcher --}}
                            <div class="flex border-b border-gray-100">
                                @if ($showBook)
                                    <button onclick="switchTab('book')" id="tab-book" class="flex-1 py-4 text-xs font-bold tracking-widest text-[#0A4C95] border-b-2 border-[#0A4C95] transition-all">BOOK</button>
                                @endif
                                @if ($showInquiry)
                                    <button onclick="switchTab('inquiry')" id="tab-inquiry" class="flex-1 py-4 text-xs font-bold tracking-widest {{ !$showBook ? 'text-[#0A4C95] border-b-2 border-[#0A4C95]' : 'text-gray-400 border-b-2 border-transparent hover:text-gray-600' }} transition-all">INQUIRY</button>
                                @endif
                            </div>
                            @endif

                            @if ($showBook)
                            {{-- Book Tab Content --}}
                            <div id="content-book" class="space-y-0">
                                {{-- Date Selector --}}
                                <div class="p-6 border-b border-gray-100 cursor-pointer group relative" onclick="document.getElementById('travel-date-picker').showPicker()">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 mb-1">Date</p>
                                            <p id="display-date" class="text-[15px] text-navy">{{ date('d/m/Y') }}</p>
                                        </div>
                                        <i class="fa-solid fa-chevron-down text-xs text-gray-400"></i>
                                    </div>
                                    <input type="date" id="travel-date-picker" min="{{ date('Y-m-d') }}" class="absolute inset-0 opacity-0 cursor-pointer pointer-events-none" onchange="updateDate(this.value)">
                                </div>

                                {{-- Counters --}}
                                @if (!$disableAdult || !$disableChild || !$disableInfant)
                                <div class="p-6 space-y-6 border-b border-gray-100">
                                    @if (!$disableAdult)
                                    {{-- Adults --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Adults</p>
                                            <p class="text-[11px] text-gray-400">Age 12+ @if($priceType === 'by_person' && $adultPrice > 0) · ₹{{ number_format($adultPrice, 0) }} @endif</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button type="button" onclick="changeCount('adult', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-adult" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">1</span>
                                            <button type="button" onclick="changeCount('adult', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                    @endif
                                    @if (!$disableChild)
                                    {{-- Children (6-11 yrs) --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Children (6-11y)</p>
                                            <p class="text-[11px] text-gray-400">6 - 11 years @if($priceType === 'by_person' && $child6to11Price > 0) · ₹{{ number_format($child6to11Price, 0) }} @endif</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button type="button" onclick="changeCount('child-6-11', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-child-6-11" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                            <button type="button" onclick="changeCount('child-6-11', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                    {{-- Children (2-5 yrs) --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Children (2-5y)</p>
                                            <p class="text-[11px] text-gray-400">2 - 5 years @if($priceType === 'by_person' && $child2to5Price > 0) · ₹{{ number_format($child2to5Price, 0) }} @endif</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button type="button" onclick="changeCount('child-2-5', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-child-2-5" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                            <button type="button" onclick="changeCount('child-2-5', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                    @endif
                                    @if (!$disableInfant)
                                    {{-- Infant --}}
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900">Infant</p>
                                            <p class="text-[11px] text-gray-400">&lt; 2 years @if($priceType === 'by_person' && $infantPrice > 0) · ₹{{ number_format($infantPrice, 0) }} @endif</p>
                                        </div>
                                        <div class="flex items-center gap-6">
                                            <button type="button" onclick="changeCount('infant', -1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-minus text-xs"></i></button>
                                            <span id="count-infant" class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                            <button type="button" onclick="changeCount('infant', 1)" class="text-gray-400 hover:text-navy"><i class="fa-solid fa-plus text-xs"></i></button>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                @endif

                                {{-- Guest Names --}}
                                <div class="p-6 bg-gray-50/50 space-y-4">
                                    <p class="text-[13px] font-semibold text-gray-700">Lead Traveler {{ empty($pricing['disable_adult_name_required']) ? '*' : '(Optional)' }}</p>
                                    <div class="flex items-center gap-4">
                                        <span class="text-sm text-gray-700 border-b border-gray-200 pb-1 w-8">Mr</span>
                                        <input type="text" placeholder="Full name" class="flex-1 bg-transparent border-b border-gray-200 focus:border-navy outline-none py-1 text-sm text-gray-600 placeholder:text-gray-300 transition-colors">
                                    </div>
                                </div>

                                <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-between text-xs bg-white">
                                    <span class="text-gray-500 font-semibold block">Estimated Total</span>
                                    <span id="booking-estimated-total" class="text-base font-bold text-navy">₹{{ number_format($displayBasePrice, 2) }}</span>
                                </div>

                                {{-- Book Submit --}}
                                <div class="p-6 pb-2">
                                    <button type="button" id="activity-book-submit-btn" class="w-full py-3 bg-navy text-white font-semibold rounded-lg shadow-lg hover:bg-navy/90 disabled:opacity-50 disabled:cursor-not-allowed transition-all uppercase tracking-wider active:scale-95">
                                        BOOK NOW
                                    </button>
                                </div>
                            </div>
                            @endif

                            @if ($showInquiry)
                            {{-- Inquiry Tab Content --}}
                            <div id="content-inquiry" class="{{ !$showBook ? '' : 'hidden ' }}p-8 space-y-6">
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
                            @endif
                            
                            {{-- Bottom Aesthetic Bar --}}
                            <div class="h-1 bg-[#0A4C95]"></div>
                        </div>

                        {{-- Owner / Hosted By --}}
                        <div class="bg-white rounded-[20px] p-8 border border-gray-100 shadow-sm flex items-center gap-6">
                            <div class="w-16 h-16 rounded-full bg-gray-100 overflow-hidden border border-gray-200">
                                <img src="https://ui-avatars.com/api/?name=Travel+Shravel&background=0D1B2A&color=fff&size=64" alt="Host">
                            </div>
                            <div>
                                <p class="text-xs text-gray-400 uppercase tracking-widest font-semibold mb-1">Hosted By</p>
                                <h4 class="text-lg font-bold text-navy">Travel Shravel</h4>
                                <a href="#" class="text-sm text-[#0A4C95] font-semibold mt-1 inline-block hover:underline">Ask a question</a>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- Activity's Location --}}
    <section class="py-16 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                <h2 class="text-2xl font-semibold text-navy">Activity's Location</h2>
                <div class="flex items-center gap-2 text-gray-500 text-sm">
                    <i class="fa-solid fa-location-dot"></i>
                    <span>{{ $activity->location }}</span>
                </div>
            </div>
            <div class="w-full rounded-2xl overflow-hidden shadow-sm border border-gray-100 h-[450px]">
                @if($activity->map_url)
                    <iframe 
                        src="{{ $activity->map_url }}" 
                        width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                @else
                    <iframe 
                        src="https://maps.google.com/maps?q={{ urlencode($activity->title . ' ' . $activity->location) }}&t=m&z=12&output=embed&iwloc=near" 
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
                @php
                    $customFaqs = is_array($activity->faqs ?? null)
                        ? array_values(array_filter($activity->faqs, fn ($f) => is_array($f) && trim((string) ($f['question'] ?? '')) !== '' && trim((string) ($f['answer'] ?? '')) !== ''))
                        : [];

                    $faqs = !empty($customFaqs)
                        ? array_map(fn ($f) => [$f['question'], $f['answer']], $customFaqs)
                        : [
                            ['When and where does the tour start?', 'Guests are requested to report to the starting point in Jammu city center by 8:00 AM. Hotel pickups commence prior to this time.'],
                            ['What should I wear?', 'Comfortable walking shoes and layered clothing are recommended, as weather can change in the hills.'],
                            ['Is food included?', 'Food is not included. However, there are multiple stops at local restaurants where you can purchase lunch.'],
                        ];
                @endphp
                @foreach($faqs as $idx => $faq)
                    <div class="border border-gray-100 rounded-lg overflow-hidden transition-all duration-300">
                        <button onclick="toggleFaq({{ $idx }})" class="w-full p-6 flex items-center justify-between text-left hover:bg-gray-50/50 transition-colors">
                            <div class="flex items-center gap-4">
                                <i class="fa-regular fa-question-circle text-gray-400 text-lg"></i>
                                <span class="font-semibold text-gray-800">{{ $faq[0] }}</span>
                            </div>
                            <i id="faq-icon-{{ $idx }}" class="fa-solid fa-chevron-down text-navy text-xs transition-transform duration-300"></i>
                        </button>
                        <div id="faq-content-{{ $idx }}" class="max-h-0 overflow-hidden transition-all duration-500 ease-in-out bg-gray-50/30">
                            <div class="p-6 pt-0 text-sm text-gray-500 leading-relaxed [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-navy [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-navy [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-[#0A4C95] [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-[#0A4C95] [&_blockquote]:pl-3 [&_blockquote]:italic">
                                @php
                                    $rawFaqAns = (string) $faq[1];
                                    $hasFaqHtml = $rawFaqAns !== strip_tags($rawFaqAns);
                                    $safeFaqAns = strip_tags($rawFaqAns, '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>');
                                    $safeFaqAns = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', $safeFaqAns);
                                    $safeFaqAns = preg_replace('/href\s*=\s*(["\'])\s*javascript:.*?\1/i', 'href="#"', $safeFaqAns);
                                @endphp
                                @if ($hasFaqHtml)
                                    {!! $safeFaqAns !!}
                                @else
                                    <p>{!! nl2br(e($rawFaqAns)) !!}</p>
                                @endif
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
            <div class="bg-white border border-gray-100 rounded-2xl p-8 md:p-12 mb-16 shadow-sm">
                <div class="flex flex-col md:flex-row items-center gap-12">
                    <div class="text-center md:border-r md:border-gray-100 md:pr-12">
                        <div class="text-6xl font-semibold text-[#5D99FF] mb-2">4.5<span class="text-2xl text-gray-300 font-normal">/5</span></div>
                        <div class="text-xl font-semibold text-navy mb-1">Excellent</div>
                        <p class="text-xs text-gray-400">Based on 12 reviews</p>
                    </div>
                    <div class="flex-1 w-full space-y-3">
                        @foreach([['Excellent', 8, '70%'], ['Very Good', 3, '20%'], ['Average', 1, '10%'], ['Poor', 0, '0%'], ['Terrible', 0, '0%']] as $bar)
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
                <p class="text-xs text-gray-400 mb-2">Showing 1 - 3 of 12 in total</p>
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
                                    @foreach(['Service', 'Location', 'Value', 'Guide', 'Overall'] as $cat)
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
    <section class="py-24 bg-gray-50 border-t border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-semibold text-navy mb-12 text-center">Similar Activities</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <x-activity-card 
                    image="https://images.unsplash.com/photo-1617112818585-79b88ef77916?auto=format&fit=crop&q=80&w=800"
                    :featured="true"
                    location="Samba, Jammu and Kashmir, India"
                    title="Day Tour to Mansar Lake"
                    rating="2.6"
                    price="₹1,799.00"
                    duration="6 Hours"
                    link="{{ url('/activity/day-tour-to-mansar-lake') }}"
                />

                <x-activity-card 
                    image="https://images.unsplash.com/photo-1598091383021-15ddea10925d?auto=format&fit=crop&q=80&w=800"
                    :featured="true"
                    location="Jammu, Jammu and Kashmir, India"
                    title="Jammu Local Sightseeing"
                    rating="3.2"
                    price="₹1,149.00"
                    duration="5 Hours"
                    link="{{ url('/activity/jammu-local-sightseeing') }}"
                />

                <x-activity-card 
                    image="https://images.unsplash.com/photo-1579700028741-9457e5b22591?auto=format&fit=crop&q=80&w=800"
                    :featured="false"
                    location="Srinagar, Jammu and Kashmir, India"
                    title="Shikara Ride on Dal Lake"
                    rating="5.0"
                    price="₹999.00"
                    duration="2 Hours"
                    link="{{ url('/activity/shikara-ride-on-dal-lake') }}"
                />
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

        function switchTab(tab) {
            const bookContent = document.getElementById('content-book');
            const inquiryContent = document.getElementById('content-inquiry');
            const bookBtn = document.getElementById('tab-book');
            const inquiryBtn = document.getElementById('tab-inquiry');

            if (tab === 'book') {
                if (bookContent) bookContent.classList.remove('hidden');
                if (inquiryContent) inquiryContent.classList.add('hidden');
                if (bookBtn) {
                    bookBtn.classList.add('text-[#0A4C95]', 'border-[#0A4C95]');
                    bookBtn.classList.remove('text-gray-400', 'border-transparent');
                }
                if (inquiryBtn) {
                    inquiryBtn.classList.remove('text-[#0A4C95]', 'border-[#0A4C95]');
                    inquiryBtn.classList.add('text-gray-400', 'border-transparent');
                }
            } else {
                if (bookContent) bookContent.classList.add('hidden');
                if (inquiryContent) inquiryContent.classList.remove('hidden');
                if (inquiryBtn) {
                    inquiryBtn.classList.add('text-[#0A4C95]', 'border-[#0A4C95]');
                    inquiryBtn.classList.remove('text-gray-400', 'border-transparent');
                }
                if (bookBtn) {
                    bookBtn.classList.remove('text-[#0A4C95]', 'border-[#0A4C95]');
                    bookBtn.classList.add('text-gray-400', 'border-transparent');
                }
            }
        }

        const activityPricingConfig = @json($clientPricingConfig ?? []);
        const activityAvailabilityMap = @json($activityAvailability ?? []);
        const isActivityAgentUser = @json($isAgentUser ?? false);
        const activityFallbackPrice = {{ (float) $activityFallbackPrice }};
        let selectedActivityYmd = '';

        function resolveActivityRoleRate(entry, agentKey, normalKey) {
            if (!entry || typeof entry !== 'object') return null;
            const parseNum = (raw) => (raw !== null && raw !== undefined && raw !== '' && !Number.isNaN(parseFloat(raw)))
                ? parseFloat(raw)
                : null;
            if (isActivityAgentUser && agentKey) {
                const ag = parseNum(entry[agentKey]);
                if (ag !== null) return ag;
            }
            return parseNum(entry[normalKey]);
        }

        function recalculateActivityEstimate() {
            const totalEl = document.getElementById('booking-estimated-total');
            const bookBtn = document.getElementById('activity-book-submit-btn');

            const dayOverride = selectedActivityYmd && activityAvailabilityMap && !Array.isArray(activityAvailabilityMap)
                ? (activityAvailabilityMap[selectedActivityYmd] || null)
                : null;
            const isDateAvailable = !dayOverride || dayOverride.is_available !== false;

            if (bookBtn) {
                bookBtn.disabled = !isDateAvailable;
                bookBtn.innerText = isDateAvailable ? 'BOOK NOW' : 'UNAVAILABLE ON SELECTED DATE';
            }

            if (!totalEl) return;

            const priceType = activityPricingConfig.price_type === 'fixed' ? 'fixed' : 'by_person';
            const adults = parseInt(document.getElementById('count-adult')?.innerText || '0', 10) || 0;
            const child2to5 = parseInt(document.getElementById('count-child-2-5')?.innerText || '0', 10) || 0;
            const child6to11 = parseInt(document.getElementById('count-child-6-11')?.innerText || '0', 10) || 0;
            const infants = parseInt(document.getElementById('count-infant')?.innerText || '0', 10) || 0;

            let subtotal = 0;
            const resolveActivityAdultOverride = (entry) => {
                if (!entry || typeof entry !== 'object') return null;
                const keys = isActivityAgentUser
                    ? ['agent_discount_adult_price', 'agent_adult_price', 'discount_adult_price', 'adult_price']
                    : ['discount_adult_price', 'adult_price'];
                for (const key of keys) {
                    const raw = entry[key];
                    if (raw !== null && raw !== undefined && raw !== '' && parseFloat(raw) > 0) {
                        return parseFloat(raw);
                    }
                }
                return null;
            };
            if (priceType === 'fixed') {
                const overrideFixed = resolveActivityAdultOverride(dayOverride);
                subtotal = overrideFixed !== null ? overrideFixed : (parseFloat(activityPricingConfig.fixed_price ?? activityFallbackPrice) || activityFallbackPrice);
            } else {
                const adultOverride = resolveActivityAdultOverride(dayOverride);
                const aRate = adultOverride !== null ? adultOverride : (parseFloat(activityPricingConfig.adult_price ?? activityFallbackPrice) || 0);
                const c1Override = resolveActivityRoleRate(dayOverride, 'agent_child_2_5_price', 'child_2_5_price');
                const c2Override = resolveActivityRoleRate(dayOverride, 'agent_child_6_11_price', 'child_6_11_price');
                const iOverride = resolveActivityRoleRate(dayOverride, 'agent_infant_price', 'infant_price');
                const c1Rate = c1Override !== null ? c1Override : (parseFloat(activityPricingConfig.child_2_5_price ?? 0) || 0);
                const c2Rate = c2Override !== null ? c2Override : (parseFloat(activityPricingConfig.child_6_11_price ?? 0) || 0);
                const iRate = iOverride !== null ? iOverride : (parseFloat(activityPricingConfig.infant_price ?? 0) || 0);
                subtotal = (adults * aRate) + (child2to5 * c1Rate) + (child6to11 * c2Rate) + (infants * iRate);
            }

            totalEl.innerText = '₹' + subtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function changeCount(type, delta) {
            const el = document.getElementById(`count-${type}`);
            if (!el) return;
            let val = parseInt(el.innerText, 10) || 0;
            let min = (type === 'adult') ? 1 : 0;
            val = Math.max(min, val + delta);
            el.innerText = val;
            recalculateActivityEstimate();
        }

        document.addEventListener('DOMContentLoaded', recalculateActivityEstimate);

        function updateDate(dateStr) {
            if (!dateStr) return;
            selectedActivityYmd = dateStr;
            const [year, month, day] = dateStr.split('-');
            const formattedDate = `${day}/${month}/${year}`;
            document.getElementById('display-date').innerText = formattedDate;
            recalculateActivityEstimate();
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
