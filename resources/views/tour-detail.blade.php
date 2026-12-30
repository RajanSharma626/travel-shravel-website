@extends('layouts.app')

@php
    $tourDefaultTitle = $tour->title . ' - Travel Shravel';
    $tourSeoTitle = trim((string) ($tour->seo['meta_title'] ?? '')) ?: $tourDefaultTitle;
    $tourDefaultImage = $tour->primary_image ?: $tour->images[0] ?? '';
@endphp

@section('title', $tourSeoTitle)

@push('meta')
    @include('partials.seo-meta', [
        'seoData' => $tour->seo ?? [],
        'defaultTitle' => $tourDefaultTitle,
        'defaultDescription' => $tour->description ?? '',
        'defaultImage' => $tourDefaultImage,
    ])
@endpush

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
                    <div class="flex flex-wrap items-center gap-3">
                        @if (!empty($tour->tour_types))
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($tour->tour_types as $tType)
                                    <span
                                        class="px-3 py-1 bg-blue-50 text-[#0A4C95] border border-blue-100 text-xs font-semibold rounded-full uppercase tracking-wider">{{ $tType }}</span>
                                @endforeach
                            </div>
                        @endif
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
                    <button
                        class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-navy hover:text-white hover:border-navy transition-all"><i
                            class="fa-solid fa-share-nodes"></i></button>
                    <button
                        class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-red-500 hover:text-white hover:border-red-500 transition-all"><i
                            class="fa-regular fa-heart"></i></button>
                </div>
            </div>
        </div>
    </section>

    {{-- Hero Slider --}}
    <section class="py-6 sm:py-10 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="relative rounded-2xl overflow-hidden h-[260px] sm:h-[380px] md:h-[480px] border border-gray-200 group"
                id="hero-slider">
                @php
                    $slides =
                        !empty($tour->images) && is_array($tour->images)
                            ? array_values(
                                array_filter($tour->images, fn($img) => is_string($img) && trim($img) !== ''),
                            )
                            : [];
                    if (!empty($tour->primary_image) && !in_array($tour->primary_image, $slides)) {
                        array_unshift($slides, $tour->primary_image);
                    }
                    if (empty($slides)) {
                        $slides = [
                            'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?auto=format&fit=crop&w=1600&q=80',
                        ];
                    }
                @endphp
                {{-- Slides --}}
                @foreach ($slides as $index => $slide)
                    <div class="absolute inset-0 transition-opacity duration-1000 {{ $index === 0 ? 'opacity-100' : 'opacity-0 pointer-events-none' }}"
                        data-slide="{{ $index }}">
                        <img src="{{ $slide }}" alt="{{ $tour->title }} Image {{ $index + 1 }}"
                            class="w-full h-full object-cover">
                    </div>
                @endforeach

                {{-- Controls --}}
                @if (count($slides) > 1)
                    <div
                        class="absolute inset-0 flex items-center justify-between px-4 sm:px-6 pointer-events-none transition-opacity duration-300">
                        <button onclick="prevSlide()"
                            class="w-10 h-10 rounded-full bg-white/90 backdrop-blur flex items-center justify-center text-navy shadow-sm pointer-events-auto hover:bg-[#0A4C95] hover:text-white transition-all focus:outline-none"
                            aria-label="Previous Slide">
                            <i class="fa-solid fa-chevron-left text-sm"></i>
                        </button>
                        <button onclick="nextSlide()"
                            class="w-10 h-10 rounded-full bg-white/90 backdrop-blur flex items-center justify-center text-navy shadow-sm pointer-events-auto hover:bg-[#0A4C95] hover:text-white transition-all focus:outline-none"
                            aria-label="Next Slide">
                            <i class="fa-solid fa-chevron-right text-sm"></i>
                        </button>
                    </div>

                    {{-- Dots indicator --}}
                    <div class="absolute bottom-6 sm:bottom-8 left-1/2 -translate-x-1/2 flex gap-2 sm:gap-3 z-20">
                        @foreach ($slides as $index => $slide)
                            <div class="w-3 h-3 rounded-full {{ $index === 0 ? 'bg-white' : 'bg-white/40' }} transition-all cursor-pointer"
                                onclick="goToSlide({{ $index }})" id="dot-{{ $index }}"></div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Quick Stats Bar --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-8">
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i
                            class="fa-regular fa-clock"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Duration</p>
                        <p class="text-md font-semibold">
                            @if ($tour->duration_days > 0 && $tour->duration_nights > 0)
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
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i
                            class="fa-solid fa-people-group"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Group Size</p>
                        <p class="text-md font-semibold">
                            @if ($tour->min_group_size && $tour->group_size)
                                {{ $tour->min_group_size }} – {{ $tour->group_size }} People
                            @elseif($tour->min_group_size)
                                Min {{ $tour->min_group_size }} People
                            @elseif($tour->group_size)
                                Max {{ $tour->group_size }} People
                            @else
                                Custom Group
                            @endif
                        </p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i
                            class="fa-solid fa-earth-asia"></i></div>
                    <div>
                        <p class="text-xs text-gray-400 font-bold uppercase tracking-wider mb-0.5">Tour Type</p>
                        <p class="text-md font-semibold">{{ $tour->tour_type ?: 'Custom Tour' }}</p>
                    </div>
                </div>
                <div class="bg-gray-50 p-6 rounded-2xl flex items-center gap-4 border border-gray-100">
                    <div class="w-12 h-12 bg-navy/5 rounded-2xl flex items-center justify-center text-navy text-xl"><i
                            class="fa-solid fa-language"></i></div>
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
                        <div
                            class="text-gray-600 leading-relaxed text-[15px] [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-navy [&_h2]:mb-3 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-navy [&_h3]:mb-2 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-4 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-4 [&_a]:text-[#0A4C95] [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-[#0A4C95] [&_blockquote]:pl-4 [&_blockquote]:italic">
                            @php
                                $rawDesc = $tour->description ?? '';
                                $hasHtmlTags = $rawDesc !== strip_tags($rawDesc);
                                $safeDesc = strip_tags(
                                    $rawDesc,
                                    '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>',
                                );
                                $safeDesc = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', $safeDesc);
                                $safeDesc = preg_replace(
                                    '/href\s*=\s*(["\'])\s*javascript:.*?\1/i',
                                    'href="#"',
                                    $safeDesc,
                                );
                            @endphp
                            @if ($hasHtmlTags)
                                {!! $safeDesc !!}
                            @else
                                <p>{!! nl2br(e($rawDesc)) !!}</p>
                            @endif
                        </div>
                    </div>

                    {{-- Highlights --}}
                    @if (!empty($tour->highlights) && is_array($tour->highlights))
                        <div>
                            <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                                Highlights
                            </h2>
                            <ul class="space-y-4">
                                @foreach ($tour->highlights as $index => $highlight)
                                    @php
                                        $normalizedHighlight = (string) $highlight;
                                        while (stripos($normalizedHighlight, '&amp;amp;') !== false) {
                                            $normalizedHighlight = str_ireplace('&amp;amp;', '&amp;', $normalizedHighlight);
                                        }
                                        $safeHighlight = preg_replace(
                                            '/<(b|strong|i|em|u)\b[^>]*>/i',
                                            '<$1>',
                                            strip_tags($normalizedHighlight, '<b><strong><i><em><u>'),
                                        );
                                    @endphp
                                    <li class="bg-gray-50 p-5 rounded-2xl border border-gray-100 flex gap-4 min-w-0">
                                        <div
                                            class="w-8 h-8 rounded-full bg-navy text-white flex-none flex items-center justify-center text-xs font-bold">
                                            {{ sprintf('%02d', $index + 1) }}</div>
                                        <p class="text-gray-600 font-medium min-w-0 flex-1 break-words [overflow-wrap:anywhere]">{!! $safeHighlight !!}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Tour Packages --}}
                    @php
                        $isAgentUser = \App\Models\User::currentUserIsAgent();
                        $resolveTierAmount = static function (array $row, string $normalKey, string $agentKey) use ($isAgentUser): ?string {
                            if ($isAgentUser && isset($row[$agentKey]) && $row[$agentKey] !== '' && is_numeric($row[$agentKey])) {
                                return (string) $row[$agentKey];
                            }
                            if (isset($row[$normalKey]) && $row[$normalKey] !== '' && is_numeric($row[$normalKey])) {
                                return (string) $row[$normalKey];
                            }
                            return null;
                        };
                        $tourPackagesList =
                            !empty($tour->packages) && is_array($tour->packages)
                                ? array_values(array_filter($tour->packages, fn($p) => is_array($p)))
                                : [];
                    @endphp
                    @if (!empty($tourPackagesList))
                        <div id="tour-packages-section">
                            <h2 class="text-2xl font-semibold text-navy mb-6 flex items-center gap-3">
                                <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                                Package Options
                            </h2>
                            <div class="space-y-4">
                                @foreach ($tourPackagesList as $pIdx => $pkg)
                                    @php
                                        $isSelectedPkg = $pIdx === 0;
                                        $pkgName = trim((string) ($pkg['name'] ?? '')) ?: 'Package ' . ($pIdx + 1);
                                        $pkgHotel = trim((string) ($pkg['hotel_category'] ?? ''));
                                        $safePkgHtml = strip_tags(
                                            (string) ($pkg['description'] ?? ''),
                                            '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>',
                                        );
                                        $pkgPriceRows = [
                                            ['label' => 'Adult', 'val' => $resolveTierAmount($pkg, 'adult_price', 'agent_adult_price')],
                                            ['label' => 'Child (6-11y)', 'val' => $resolveTierAmount($pkg, 'child_6_11_price', 'agent_child_6_11_price')],
                                            ['label' => 'Child (2-5y)', 'val' => $resolveTierAmount($pkg, 'child_2_5_price', 'agent_child_2_5_price')],
                                            ['label' => 'Infant', 'val' => $resolveTierAmount($pkg, 'infant_price', 'agent_infant_price')],
                                        ];
                                        $hasPkgPrices = collect($pkgPriceRows)->contains(
                                            fn($r) => $r['val'] !== null && $r['val'] !== '',
                                        );
                                    @endphp
                                    <div id="tour-package-card-{{ $pIdx }}"
                                        class="tour-package-option-card rounded-2xl border p-5 sm:p-6 transition-all duration-200 space-y-4 {{ $isSelectedPkg ? 'border-[#0A4C95] ring-2 ring-[#0A4C95]/15 bg-blue-50/20 shadow-sm' : 'border-gray-200 bg-gray-50/70 hover:border-gray-300' }}">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="space-y-1.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="text-lg font-bold text-navy">{{ $pkgName }}</h3>
                                                    @if ($pkgHotel !== '')
                                                        <span
                                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white border border-gray-200 text-[11px] font-semibold text-gray-600">
                                                            <i class="fa-solid fa-hotel text-[#0A4C95] text-[10px]"></i>
                                                            {{ $pkgHotel }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <button type="button" id="tour-package-btn-{{ $pIdx }}"
                                                onclick="selectTourPackage({{ $pIdx }})"
                                                class="tour-package-select-btn px-4 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer shrink-0 {{ $isSelectedPkg ? 'bg-[#0A4C95] text-white shadow-sm' : 'bg-white border border-gray-200 text-navy hover:bg-[#0A4C95] hover:text-white' }}">
                                                @if ($isSelectedPkg)
                                                    <i class="fa-solid fa-circle-check"></i> Selected
                                                @else
                                                    Select Package
                                                @endif
                                            </button>
                                        </div>

                                        @if (trim(strip_tags($safePkgHtml)) !== '')
                                            <div
                                                class="prose prose-sm max-w-none text-gray-600 leading-relaxed [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ul_ul]:list-[circle] [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_ol_ol]:list-[lower-alpha] [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-navy [&_h4]:text-sm [&_h4]:font-semibold [&_h4]:text-navy [&_blockquote]:border-l-4 [&_blockquote]:border-[#0A4C95] [&_blockquote]:pl-4 [&_blockquote]:italic [&_a]:text-[#0A4C95] [&_a]:underline">
                                                {!! $safePkgHtml !!}
                                            </div>
                                        @endif

                                        @if ($hasPkgPrices)
                                            <div
                                                class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-3 border-t border-gray-200/70">
                                                @foreach ($pkgPriceRows as $priceRow)
                                                    @if ($priceRow['val'] !== null && $priceRow['val'] !== '')
                                                        <div
                                                            class="bg-white border border-gray-100 rounded-xl px-3.5 py-2.5">
                                                            <p
                                                                class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">
                                                                {{ $priceRow['label'] }}</p>
                                                            <p class="text-sm font-bold text-navy mt-0.5">
                                                                ₹{{ number_format((float) $priceRow['val'], fmod((float) $priceRow['val'], 1) === 0.0 ? 0 : 2) }}
                                                            </p>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Flight Details --}}
                    @if (!empty($tour->has_flights))
                        <div>
                            <h2 class="text-2xl font-semibold text-navy mb-6 flex items-center gap-3">
                                <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                                Flight Details
                            </h2>
                            @if (!empty($tour->flight_details) && is_array($tour->flight_details))
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    @foreach ($tour->flight_details as $flight)
                                        <div class="bg-gray-50 border border-gray-100 rounded-2xl p-5 space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-semibold text-navy flex items-center gap-2 text-sm">
                                                    <i class="fa-solid fa-plane-departure text-[#0A4C95]"></i>
                                                    {{ $flight['airline'] ?: 'Flight Included' }}
                                                </span>
                                                @if (!empty($flight['flight_number']))
                                                    <span
                                                        class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-[#0A4C95] border border-blue-100">{{ $flight['flight_number'] }}</span>
                                                @endif
                                            </div>
                                            @if (!empty($flight['from']) || !empty($flight['to']))
                                                <p class="text-sm font-medium text-gray-700">
                                                    {{ $flight['from'] ?? '' }} @if (!empty($flight['from']) && !empty($flight['to']))
                                                        →
                                                    @endif {{ $flight['to'] ?? '' }}
                                                </p>
                                            @endif
                                            @if (!empty($flight['departure_time']) || !empty($flight['arrival_time']))
                                                <p class="text-xs text-gray-500">
                                                    {{ $flight['departure_time'] ?? '' }} @if (!empty($flight['departure_time']) && !empty($flight['arrival_time']))
                                                        –
                                                    @endif {{ $flight['arrival_time'] ?? '' }}
                                                </p>
                                            @endif
                                            @if (!empty($flight['baggage']))
                                                <p class="text-xs text-[#0A4C95] font-medium">{{ $flight['baggage'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div
                                    class="bg-blue-50/70 border border-blue-100 rounded-2xl p-4 text-sm text-navy font-medium flex items-center gap-2.5">
                                    <i class="fa-solid fa-plane-departure text-[#0A4C95]"></i>
                                    <span>Flights are included in this tour package.</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Itinerary --}}
                    @if (!empty($tour->itinerary) && is_array($tour->itinerary))
                        <div>
                            <div class="flex items-center justify-between mb-8">
                                <h2 class="text-2xl font-semibold text-navy flex items-center gap-3">
                                    <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                                    Itinerary
                                </h2>
                            </div>
                            <div
                                class="space-y-3 relative before:absolute before:left-10 before:top-4 before:bottom-4 before:w-0.5 before:bg-gray-100 before:z-0">
                                @foreach ($tour->itinerary as $i => $day)
                                    <div id="day-card-{{ $i }}"
                                        class="relative z-10 bg-white border border-gray-100 rounded-2xl shadow-sm hover:shadow-md transition-all duration-300 overflow-hidden">
                                        <button type="button" onclick="toggleDay({{ $i }})"
                                            class="w-full p-4 flex items-center justify-between text-left hover:bg-gray-50/50 transition-colors group focus:outline-none cursor-pointer">
                                            <div class="flex items-center gap-4">
                                                <div id="day-num-{{ $i }}"
                                                    class="w-12 h-12 rounded-xl bg-gray-50 text-navy font-bold flex flex-col items-center justify-center text-[10px] uppercase tracking-tighter group-hover:bg-navy group-hover:text-white transition-all shrink-0">
                                                    <span class="opacity-50 leading-none">Day</span>
                                                    <span class="text-base leading-tight">{{ sprintf('%02d', $i + 1) }}</span>
                                                </div>
                                                <h4 class="text-base font-semibold text-navy">{{ $day['title'] ?? '' }}</h4>
                                            </div>
                                            <i class="fa-solid fa-chevron-down text-xs text-gray-400 transition-transform duration-300"
                                                id="day-icon-{{ $i }}"></i>
                                        </button>
                                        <div id="day-content-{{ $i }}"
                                            class="max-h-0 overflow-hidden transition-all duration-300 ease-in-out bg-slate-50/40">
                                            @php
                                                $rawDayContent = (string) ($day['content'] ?? '');
                                                $dayHasHtml = preg_match('/<\s*(p|br|b|strong|i|em|u|ul|ol|li|h2|h3|h4|a|blockquote)\b/i', $rawDayContent) === 1;
                                                $safeDayHtml = $dayHasHtml
                                                    ? preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', strip_tags($rawDayContent, '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>'))
                                                    : nl2br(e($rawDayContent));
                                            @endphp
                                            <div
                                                class="px-4 sm:px-5 py-4 sm:pl-20 border-t border-gray-100 text-sm text-gray-600 leading-relaxed prose prose-sm max-w-none [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ul_ul]:list-[circle] [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_ol_ol]:list-[lower-alpha] [&_h3]:text-sm [&_h3]:font-semibold [&_h3]:text-navy [&_h4]:text-xs [&_h4]:font-semibold [&_h4]:text-navy [&_blockquote]:border-l-2 [&_blockquote]:border-[#0A4C95]/40 [&_blockquote]:pl-3 [&_a]:text-[#0A4C95] [&_a]:underline">
                                                {!! $safeDayHtml !!}
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Important Note --}}
                    @php
                        $rawImportantNote = (string) ($tour->important_note ?? '');
                        $importantNoteHasHtml = preg_match('/<\s*(p|br|b|strong|i|em|u|ul|ol|li|h2|h3|h4|a|blockquote)\b/i', $rawImportantNote) === 1;
                        $safeImportantNoteHtml = $importantNoteHasHtml
                            ? preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', strip_tags($rawImportantNote, '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>'))
                            : nl2br(e($rawImportantNote));
                        $importantNotePlain = trim(html_entity_decode(strip_tags((string) $safeImportantNoteHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    @endphp
                    @if ($importantNotePlain !== '')
                        <div class="bg-amber-50 border border-amber-200 rounded-3xl p-6 sm:p-8 shadow-sm">
                            <h3 class="text-lg font-semibold text-amber-950 flex items-center gap-2.5 mb-3">
                                <i class="fa-solid fa-circle-exclamation text-amber-600"></i>
                                Important Note
                            </h3>
                            <div
                                class="text-amber-900/90 leading-relaxed text-sm sm:text-base space-y-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-amber-950 [&_h4]:text-sm [&_h4]:font-semibold [&_h4]:text-amber-950 [&_a]:text-amber-900 [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:border-amber-400 [&_blockquote]:pl-3 [&_blockquote]:italic">
                                {!! $safeImportantNoteHtml !!}
                            </div>
                        </div>
                    @endif

                    {{-- Included & Excluded --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        @if (!empty($tour->inclusions) && is_array($tour->inclusions))
                            <div class="min-w-0">
                                <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                    <span class="w-2 h-8 bg-green-500 rounded-full"></span>
                                    Included
                                </h2>
                                <ul class="space-y-4">
                                    @foreach ($tour->inclusions as $item)
                                        @php
                                            $normalizedItem = (string) $item;
                                            while (stripos($normalizedItem, '&amp;amp;') !== false) {
                                                $normalizedItem = str_ireplace('&amp;amp;', '&amp;', $normalizedItem);
                                            }
                                            $safeItem = preg_replace(
                                                '/<(b|strong|i|em|u)\b[^>]*>/i',
                                                '<$1>',
                                                strip_tags($normalizedItem, '<b><strong><i><em><u>'),
                                            );
                                        @endphp
                                        <li class="flex items-start gap-3 min-w-0">
                                            <i class="fa-solid fa-circle-check text-green-500 mt-1 shrink-0"></i>
                                            <span class="text-gray-600 font-medium min-w-0 flex-1 break-words [overflow-wrap:anywhere]">{!! $safeItem !!}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if (!empty($tour->exclusions) && is_array($tour->exclusions))
                            <div class="min-w-0">
                                <h2 class="text-2xl font-semibold text-navy mb-8 flex items-center gap-3">
                                    <span class="w-2 h-8 bg-red-400 rounded-full"></span>
                                    Excluded
                                </h2>
                                <ul class="space-y-4">
                                    @foreach ($tour->exclusions as $item)
                                        @php
                                            $normalizedItem = (string) $item;
                                            while (stripos($normalizedItem, '&amp;amp;') !== false) {
                                                $normalizedItem = str_ireplace('&amp;amp;', '&amp;', $normalizedItem);
                                            }
                                            $safeItem = preg_replace(
                                                '/<(b|strong|i|em|u)\b[^>]*>/i',
                                                '<$1>',
                                                strip_tags($normalizedItem, '<b><strong><i><em><u>'),
                                            );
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

                    {{-- Extra Tours & Activities --}}
                    @if (!empty($tour->extras) && is_array($tour->extras))
                        <div>
                            <h2 class="text-2xl font-semibold text-navy mb-6 flex items-center gap-3">
                                <span class="w-2 h-8 bg-[#0A4C95] rounded-full"></span>
                                Extra Tours &amp; Activities
                            </h2>
                            <div class="space-y-4">
                                @foreach ($tour->extras as $extra)
                                    @php
                                        $extraGeo = array_values(
                                            array_filter(
                                                [
                                                    $extra['location'] ?? '',
                                                    $extra['destination'] ?? '',
                                                    $extra['country'] ?? '',
                                                ],
                                                fn($v) => trim((string) $v) !== '',
                                            ),
                                        );
                                        $safeExtraHtml = strip_tags(
                                            (string) ($extra['description'] ?? ''),
                                            '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>',
                                        );
                                        $extraPriceRows = [
                                            ['label' => 'Adult', 'val' => $resolveTierAmount($extra, 'adult_price', 'agent_adult_price')],
                                            ['label' => 'Child (6-11y)', 'val' => $resolveTierAmount($extra, 'child_6_11_price', 'agent_child_6_11_price')],
                                            ['label' => 'Child (2-5y)', 'val' => $resolveTierAmount($extra, 'child_2_5_price', 'agent_child_2_5_price')],
                                            ['label' => 'Infant', 'val' => $resolveTierAmount($extra, 'infant_price', 'agent_infant_price')],
                                        ];
                                        $hasExtraPrices = collect($extraPriceRows)->contains(
                                            fn($p) => $p['val'] !== null && $p['val'] !== '',
                                        );
                                    @endphp
                                    <div class="bg-gray-50 border border-gray-100 rounded-2xl p-5 sm:p-6 space-y-4">
                                        @php
                                            $extraTitle = trim((string) ($extra['title'] ?? ''));
                                        @endphp
                                        @if ($extraTitle !== '' || !empty($extraGeo))
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                @if ($extraTitle !== '')
                                                    <h3 class="text-lg font-bold text-navy">{{ $extraTitle }}</h3>
                                                @endif
                                                @if (!empty($extraGeo))
                                                    <span
                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-xs font-semibold text-[#0A4C95]">
                                                        <i class="fa-solid fa-location-dot text-[11px]"></i>
                                                        {{ implode(', ', $extraGeo) }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif

                                        @if (trim(strip_tags($safeExtraHtml)) !== '')
                                            <div
                                                class="prose prose-sm max-w-none text-gray-600 leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-navy [&_h4]:text-sm [&_h4]:font-semibold [&_h4]:text-navy">
                                                {!! $safeExtraHtml !!}
                                            </div>
                                        @endif

                                        @if ($hasExtraPrices)
                                            <div
                                                class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-gray-200/70">
                                                @foreach ($extraPriceRows as $priceRow)
                                                    @if ($priceRow['val'] !== null && $priceRow['val'] !== '')
                                                        <div
                                                            class="bg-white border border-gray-100 rounded-xl px-3.5 py-2.5">
                                                            <p
                                                                class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">
                                                                {{ $priceRow['label'] }}</p>
                                                            <p class="text-sm font-bold text-navy mt-0.5">
                                                                ₹{{ number_format((float) $priceRow['val'], fmod((float) $priceRow['val'], 1) === 0.0 ? 0 : 2) }}
                                                            </p>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                </div>

                {{-- Right Column (Sidebar Widget) --}}
                <div class="lg:w-1/3">
                    <div class="sticky top-28 space-y-8">

                        {{-- Premium Booking/Inquiry Widget --}}
                        @php
                            $tourFallbackPrice = (float) ($tour->display_price ?? 0);
                            $pricing = is_array($tour->pricing_settings ?? null) ? $tour->pricing_settings : [];
                            $priceType = ($pricing['price_type'] ?? 'by_person') === 'fixed' ? 'fixed' : 'by_person';
                            $adultPrice = $tourFallbackPrice;
                            $legacyChildPrice =
                                isset($pricing['child_price']) && $pricing['child_price'] !== ''
                                    ? (float) $pricing['child_price']
                                    : 0.0;
                            $child2to5Price =
                                isset($pricing['child_2_5_price']) && $pricing['child_2_5_price'] !== ''
                                    ? (float) $pricing['child_2_5_price']
                                    : $legacyChildPrice;
                            $child6to11Price =
                                isset($pricing['child_6_11_price']) && $pricing['child_6_11_price'] !== ''
                                    ? (float) $pricing['child_6_11_price']
                                    : $legacyChildPrice;
                            $infantPrice =
                                isset($pricing['infant_price']) && $pricing['infant_price'] !== ''
                                    ? (float) $pricing['infant_price']
                                    : 0.0;
                            $fixedPrice = $tourFallbackPrice;
                            $displayBasePrice = $tourFallbackPrice;

                            $disableAdult = !empty($pricing['disable_adult_booking']);
                            $disableChild = !empty($pricing['disable_child_booking']);
                            $disableInfant = !empty($pricing['disable_infant_booking']);
                            $earlyBookingDays = max(0, (int) ($tour->early_booking_days ?? 0));
                            $minBookingDateYmd = date('Y-m-d', strtotime('+' . $earlyBookingDays . ' days'));
                            $defaultBookingDisplayDate = date('d/m/Y', strtotime('+' . $earlyBookingDays . ' days'));
                            $tourAvailability = is_array($tour->availability ?? null) ? $tour->availability : [];
                            $clientPricingConfig = [
                                'price_type' => $priceType,
                                'fixed_price' => $fixedPrice,
                                'adult_price' => $adultPrice,
                                'child_2_5_price' => $child2to5Price,
                                'child_6_11_price' => $child6to11Price,
                                'infant_price' => $infantPrice,
                                'adult_discounts' => is_array($pricing['adult_discounts'] ?? null)
                                    ? array_values($pricing['adult_discounts'])
                                    : [],
                            ];
                            $showBook = (bool) ($tour->enable_booking ?? true);
                            $showInquiry = (bool) ($tour->enable_inquiry ?? true);
                            $firstPkgAdultStr = !empty($tourPackagesList[0])
                                ? $resolveTierAmount($tourPackagesList[0], 'adult_price', 'agent_adult_price')
                                : null;
                            $firstPkgAdult = $firstPkgAdultStr !== null ? (float) $firstPkgAdultStr : null;
                            $headerPriceValue = $firstPkgAdult ?? $displayBasePrice;
                        @endphp
                        <div class="bg-white rounded-xl border border-gray-100 overflow-hidden" id="booking-widget">
                            {{-- Price Header --}}
                            <div class="bg-navy p-6 text-white">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[13px] opacity-80">{{ $priceType === 'fixed' ? 'fixed' : 'from' }} <span
                                            id="booking-header-price"
                                            class="text-2xl font-semibold ml-1">₹{{ number_format($headerPriceValue, 2) }}</span>
                                    </p>
                                    @if ($isAgentUser)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 text-[10px] font-bold uppercase tracking-wider shrink-0">Agent Rate</span>
                                    @endif
                                </div>
                            </div>

                            @if ($showBook || $showInquiry)
                                {{-- Tab Switcher --}}
                                <div class="flex border-b border-gray-100">
                                    @if ($showBook)
                                        <button onclick="switchTab('book')" id="tab-book"
                                            class="flex-1 py-4 text-xs font-bold tracking-widest text-[#0A4C95] border-b-2 border-[#0A4C95] transition-all">BOOK</button>
                                    @endif
                                    @if ($showInquiry)
                                        <button onclick="switchTab('inquiry')" id="tab-inquiry"
                                            class="flex-1 py-4 text-xs font-bold tracking-widest {{ !$showBook ? 'text-[#0A4C95] border-b-2 border-[#0A4C95]' : 'text-gray-400 border-b-2 border-transparent hover:text-gray-600' }} transition-all">INQUIRY</button>
                                    @endif
                                </div>
                            @endif

                            @if ($showBook)
                                {{-- Book Tab Content --}}
                                <div id="content-book" class="space-y-0">
                                    @if (!empty($tourPackagesList))
                                        <div class="px-6 py-4 border-b border-gray-100 bg-slate-50/70">
                                            <label for="sidebar-package-select"
                                                class="block text-xs font-semibold text-gray-700 mb-1.5">Selected
                                                Package</label>
                                            <select id="sidebar-package-select" onchange="selectTourPackage(this.value)"
                                                class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs font-semibold text-navy bg-white outline-none focus:ring-2 focus:ring-[#0A4C95]">
                                                @foreach ($tourPackagesList as $pIdx => $pkg)
                                                    @php
                                                        $optName =
                                                            trim((string) ($pkg['name'] ?? '')) ?:
                                                            'Package ' . ($pIdx + 1);
                                                        $optHotel = trim((string) ($pkg['hotel_category'] ?? ''));
                                                        $optPriceRaw = $resolveTierAmount($pkg, 'adult_price', 'agent_adult_price');
                                                        $optPrice = $optPriceRaw !== null
                                                            ? ' · ₹' . number_format((float) $optPriceRaw, 0)
                                                            : '';
                                                    @endphp
                                                    <option value="{{ $pIdx }}"
                                                        {{ $pIdx === 0 ? 'selected' : '' }}>
                                                        {{ $optName }}{{ $optHotel ? ' (' . $optHotel . ')' : '' }}{{ $optPrice }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    {{-- Date Selector --}}
                                    <div class="p-6 border-b border-gray-100 cursor-pointer group relative"
                                        onclick="toggleBookingCalendar()">
                                        <div class="flex justify-between items-center">
                                            <div>
                                                <p class="text-sm font-semibold text-gray-900 mb-1">Date <span
                                                        class="text-rose-500">*</span></p>
                                                <p id="display-date" class="text-[15px] text-navy">
                                                    {{ $defaultBookingDisplayDate }}</p>
                                            </div>
                                            <i id="bcal-toggle-chevron"
                                                class="fa-solid fa-chevron-down text-xs text-gray-400 rotate-180 transition-transform duration-200"></i>
                                        </div>
                                        <input type="date" id="travel-date-picker" min="{{ $minBookingDateYmd }}"
                                            value="{{ $minBookingDateYmd }}" class="hidden"
                                            onchange="updateDate(this.value)">
                                    </div>

                                    {{-- Interactive Availability & Pricing Calendar --}}
                                    @include('partials.booking-calendar', ['module' => 'tours'])

                                    {{-- Counters --}}
                                    @if (!$disableAdult || !$disableChild || !$disableInfant)
                                        <div class="p-6 space-y-6 border-b border-gray-100">
                                            @if (!$disableAdult)
                                                {{-- Adults --}}
                                                <div class="flex justify-between items-center">
                                                    <div>
                                                        <p class="text-sm font-semibold text-gray-900">Adults <span
                                                                class="text-rose-500">*</span></p>
                                                        <p id="sublabel-adult" class="text-[11px] text-gray-400">12 years
                                                            and above @if ($priceType === 'by_person' && $adultPrice > 0)
                                                                · ₹{{ number_format($adultPrice, 0) }}
                                                            @endif
                                                        </p>
                                                        <p id="tour-adult-discount-hint"
                                                            class="hidden text-[11px] font-semibold text-emerald-600 mt-0.5">
                                                        </p>
                                                    </div>
                                                    <div class="flex items-center gap-6">
                                                        <button type="button" onclick="changeCount('adult', -1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-minus text-xs"></i></button>
                                                        <span id="count-adult"
                                                            class="text-[15px] text-navy font-semibold min-w-[12px] text-center">2</span>
                                                        <button type="button" onclick="changeCount('adult', 1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-plus text-xs"></i></button>
                                                    </div>
                                                </div>
                                            @endif
                                            @if (!$disableChild)
                                                {{-- Children (6-11 yrs) --}}
                                                <div class="flex justify-between items-center">
                                                    <div>
                                                        <p class="text-sm font-semibold text-gray-900">Children (6-11y)</p>
                                                        <p id="sublabel-child-6-11" class="text-[11px] text-gray-400">6 -
                                                            11 years @if ($priceType === 'by_person' && $child6to11Price > 0)
                                                                · ₹{{ number_format($child6to11Price, 0) }}
                                                            @endif
                                                        </p>
                                                    </div>
                                                    <div class="flex items-center gap-6">
                                                        <button type="button" onclick="changeCount('child-6-11', -1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-minus text-xs"></i></button>
                                                        <span id="count-child-6-11"
                                                            class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                                        <button type="button" onclick="changeCount('child-6-11', 1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-plus text-xs"></i></button>
                                                    </div>
                                                </div>
                                                {{-- Children (2-5 yrs) --}}
                                                <div class="flex justify-between items-center">
                                                    <div>
                                                        <p class="text-sm font-semibold text-gray-900">Children (2-5y)</p>
                                                        <p id="sublabel-child-2-5" class="text-[11px] text-gray-400">2 - 5
                                                            years @if ($priceType === 'by_person' && $child2to5Price > 0)
                                                                · ₹{{ number_format($child2to5Price, 0) }}
                                                            @endif
                                                        </p>
                                                    </div>
                                                    <div class="flex items-center gap-6">
                                                        <button type="button" onclick="changeCount('child-2-5', -1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-minus text-xs"></i></button>
                                                        <span id="count-child-2-5"
                                                            class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                                        <button type="button" onclick="changeCount('child-2-5', 1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-plus text-xs"></i></button>
                                                    </div>
                                                </div>
                                            @endif
                                            @if (!$disableInfant)
                                                {{-- Infant --}}
                                                <div class="flex justify-between items-center">
                                                    <div>
                                                        <p class="text-sm font-semibold text-gray-900">Infant</p>
                                                        <p id="sublabel-infant" class="text-[11px] text-gray-400">&lt; 2
                                                            years @if ($priceType === 'by_person' && $infantPrice > 0)
                                                                · ₹{{ number_format($infantPrice, 0) }}
                                                            @endif
                                                        </p>
                                                    </div>
                                                    <div class="flex items-center gap-6">
                                                        <button type="button" onclick="changeCount('infant', -1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-minus text-xs"></i></button>
                                                        <span id="count-infant"
                                                            class="text-[15px] text-navy font-semibold min-w-[12px] text-center">0</span>
                                                        <button type="button" onclick="changeCount('infant', 1)"
                                                            class="text-gray-400 hover:text-navy"><i
                                                                class="fa-solid fa-plus text-xs"></i></button>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if (!empty($pricing))
                                        <div class="px-6 py-4 bg-white space-y-2.5">
                                            <div id="tour-price-breakdown"
                                                class="hidden space-y-1.5 pb-2.5 border-b border-gray-100 text-xs"></div>
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="text-gray-500 font-semibold block">Estimated Total</span>
                                                <span id="booking-estimated-total"
                                                    class="text-base font-bold text-navy">₹{{ number_format($displayBasePrice, 2) }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Book Submit --}}
                                    <div class="p-6 pb-2 space-y-2.5">
                                        <div id="tour-booking-validation-alert"
                                            class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium text-center">
                                        </div>
                                        <button type="button" id="tour-book-submit-btn"
                                            onclick="openTourBookingConfirm()"
                                            class="w-full py-3 bg-navy text-white font-semibold rounded-lg shadow-lg hover:bg-navy/90 disabled:opacity-50 disabled:cursor-not-allowed transition-all uppercase tracking-wider active:scale-95 cursor-pointer">
                                            BOOK NOW
                                        </button>
                                    </div>
                                </div>
                            @endif

                            @if ($showInquiry)
                                {{-- Inquiry Tab Content --}}
                                @include('partials.inquiry-tab', [
                                    'module' => 'tours',
                                    'slug' => $tour->slug,
                                    'isActive' => !$showBook,
                                ])
                            @endif

                            {{-- Bottom Aesthetic Bar --}}
                            <div class="h-1 bg-[#0A4C95]"></div>
                        </div>

                        @if (!empty($tour->brochure_pdf))
                            {{-- Tour Brochure PDF Download Card --}}
                            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
                                <div class="flex items-start gap-3.5">
                                    <div
                                        class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-file-pdf text-lg"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-navy">Tour Brochure &amp; Itinerary (PDF)</h4>
                                        <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">Get the complete day-wise
                                            itinerary &amp; package details in PDF format.</p>
                                    </div>
                                </div>
                                <button type="button" onclick="openBrochureLeadModal()"
                                    class="w-full py-3 px-4 bg-[#0A4C95] hover:bg-[#083B77] text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md shadow-[#0A4C95]/20 transition flex items-center justify-center gap-2 cursor-pointer">
                                    <i class="fa-solid fa-download text-xs"></i>
                                    <span>Download Brochure (PDF)</span>
                                </button>
                            </div>
                        @endif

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
                @php
                    $rawMapUrl = trim((string) ($tour->map_url ?? ''));
                    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $rawMapUrl, $iframeMatch)) {
                        $rawMapUrl = trim($iframeMatch[1]);
                    }
                    $isEmbedMap =
                        (bool) preg_match(
                            '#^https?://(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)/maps/embed#i',
                            $rawMapUrl,
                        ) ||
                        (bool) preg_match(
                            '#^https?://(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)/maps\?.*output=embed#i',
                            $rawMapUrl,
                        );

                    $resolvedMapSrc = null;
                    if ($isEmbedMap) {
                        $resolvedMapSrc = $rawMapUrl;
                    } elseif (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $rawMapUrl, $m)) {
                        $resolvedMapSrc =
                            'https://maps.google.com/maps?q=' . $m[1] . ',' . $m[2] . '&z=14&output=embed';
                    } elseif (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $rawMapUrl, $m)) {
                        $resolvedMapSrc =
                            'https://maps.google.com/maps?q=' . $m[1] . ',' . $m[2] . '&z=13&output=embed';
                    } elseif (preg_match('#/maps/place/([^/?]+)#i', $rawMapUrl, $m)) {
                        $resolvedMapSrc =
                            'https://maps.google.com/maps?q=' .
                            urlencode(urldecode(str_replace('+', ' ', $m[1]))) .
                            '&z=13&output=embed';
                    }

                    if (!$resolvedMapSrc) {
                        $fallbackQuery = trim(
                            ($tour->location ?: $tour->title) . ($tour->city ? ', ' . $tour->city : ''),
                        );
                        $resolvedMapSrc =
                            'https://maps.google.com/maps?q=' .
                            urlencode($fallbackQuery) .
                            '&t=m&z=12&output=embed&iwloc=near';
                    }
                @endphp
                <iframe src="{{ $resolvedMapSrc }}" width="100%" height="100%" style="border:0;" allowfullscreen=""
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </section>

    {{-- FAQs Section --}}
    <section class="py-16 bg-white border-t border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-navy mb-8">FAQs</h2>
            <div class="space-y-4">
                @php
                    $customFaqs = is_array($tour->faqs ?? null)
                        ? array_values(
                            array_filter(
                                $tour->faqs,
                                fn($f) => is_array($f) &&
                                    trim((string) ($f['question'] ?? '')) !== '' &&
                                    trim((string) ($f['answer'] ?? '')) !== '',
                            ),
                        )
                        : [];

                    $faqs = !empty($customFaqs)
                        ? array_map(fn($f) => [$f['question'], $f['answer']], $customFaqs)
                        : [
                            ['Cable Car is included in the package?', 'No, Cable Car is not included in the package.'],
                            [
                                'Why sightseeing of Pahalgam is not included in the Package?',
                                'Sightseeing of Pahalgam is not included because it requires a separate local taxi union vehicle which is not part of the standard package price.',
                            ],
                        ];
                @endphp
                @foreach ($faqs as $idx => $faq)
                    <div class="border border-gray-100 rounded-lg overflow-hidden transition-all duration-300">
                        <button onclick="toggleFaq({{ $idx }})"
                            class="w-full p-6 flex items-center justify-between text-left hover:bg-gray-50/50 transition-colors">
                            <div class="flex items-center gap-4">
                                <i class="fa-regular fa-question-circle text-gray-400 text-lg"></i>
                                <span class="font-semibold text-gray-800">{{ $faq[0] }}</span>
                            </div>
                            <i id="faq-icon-{{ $idx }}"
                                class="fa-solid fa-chevron-down text-navy text-xs transition-transform duration-300"></i>
                        </button>
                        <div id="faq-content-{{ $idx }}"
                            class="max-h-0 overflow-hidden transition-all duration-500 ease-in-out bg-gray-50/30">
                            <div
                                class="p-6 pt-0 text-sm text-gray-500 leading-relaxed [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-navy [&_h2]:mb-2 [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-navy [&_h3]:mb-1.5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_a]:text-[#0A4C95] [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-[#0A4C95] [&_blockquote]:pl-3 [&_blockquote]:italic">
                                @php
                                    $rawFaqAns = (string) $faq[1];
                                    $hasFaqHtml = $rawFaqAns !== strip_tags($rawFaqAns);
                                    $safeFaqAns = strip_tags(
                                        $rawFaqAns,
                                        '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4><a><blockquote>',
                                    );
                                    $safeFaqAns = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/i', '', $safeFaqAns);
                                    $safeFaqAns = preg_replace(
                                        '/href\s*=\s*(["\'])\s*javascript:.*?\1/i',
                                        'href="#"',
                                        $safeFaqAns,
                                    );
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
            <div class="bg-white border border-gray-100 rounded-2xl p-8 md:p-12 mb-16">
                <div class="flex flex-col md:flex-row items-center gap-12">
                    <div class="text-center md:border-r md:border-gray-100 md:pr-12">
                        <div class="text-6xl font-semibold text-[#5D99FF] mb-2">5<span
                                class="text-2xl text-gray-300 font-normal">/5</span></div>
                        <div class="text-xl font-semibold text-navy mb-1">Excellent</div>
                        <p class="text-xs text-gray-400">Based on 0 review</p>
                    </div>
                    <div class="flex-1 w-full space-y-3">
                        @foreach ([['Excellent', 1, '100%'], ['Very Good', 0, '0%'], ['Average', 0, '0%'], ['Poor', 0, '0%'], ['Terrible', 0, '0%']] as $bar)
                            <div class="flex items-center gap-4 text-xs font-medium">
                                <span class="w-20 text-gray-500">{{ $bar[0] }}</span>
                                <div class="flex-1 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-gray-200 rounded-full" style="width: {{ $bar[2] }}">
                                    </div>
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
                    <i id="review-chevron"
                        class="fa-solid fa-chevron-down text-gray-400 text-xs transition-transform duration-300"></i>
                </div>

                <div id="review-form-container" class="max-h-0 overflow-hidden transition-all duration-700 ease-in-out">
                    <div class="bg-gray-50/50 rounded-2xl p-8 md:p-12 border border-gray-100">
                        <h4 class="text-xs font-bold tracking-widest text-navy uppercase mb-4">LEAVE A REVIEW</h4>
                        <p class="text-xs text-gray-400 mb-8">Your email address will not be published. Required fields are
                            marked *</p>

                        <form action="#" class="space-y-8">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <input type="text" placeholder="Name *"
                                    class="w-full px-5 py-3.5 bg-white border border-gray-100 rounded-xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-sm transition-all placeholder:text-gray-300">
                                <input type="email" placeholder="Email *"
                                    class="w-full px-5 py-3.5 bg-white border border-gray-100 rounded-xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-sm transition-all placeholder:text-gray-300">
                            </div>
                            <input type="text" placeholder="Title *"
                                class="w-full px-5 py-3.5 bg-white border border-gray-100 rounded-xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-sm transition-all placeholder:text-gray-300">

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                                {{-- Star Ratings --}}
                                <div class="bg-white p-8 rounded-2xl border border-gray-50 space-y-6">
                                    @foreach (['Sleep', 'Location', 'Service', 'Cleanliness', 'Room(s)'] as $cat)
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-semibold text-gray-400">{{ $cat }}</span>
                                            <div class="flex gap-1 text-gray-200 text-sm">
                                                @for ($i = 0; $i < 5; $i++)
                                                    <i
                                                        class="fa-solid fa-star cursor-pointer hover:text-amber-400 transition-colors"></i>
                                                @endfor
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                {{-- Content area --}}
                                <div class="relative">
                                    <textarea placeholder="Content *" rows="8"
                                        class="w-full px-8 py-8 bg-white border border-gray-50 rounded-2xl focus:ring-1 focus:ring-navy focus:border-navy outline-none text-[15px] text-gray-600 transition-all resize-none placeholder:text-gray-300"></textarea>
                                </div>
                            </div>

                            <div class="pt-4">
                                <button type="submit"
                                    class="px-10 py-3.5 bg-[#5D99FF] text-white font-semibold rounded-lg shadow-lg hover:bg-blue-500 transition-all uppercase tracking-wider active:scale-95">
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
                @foreach ([['Ladakh Expedition', '6 Days', '$850', 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=600&q=80', 'Ladakh, India'], ['Goa Sun & Sand', '4 Days', '$420', 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?auto=format&fit=crop&w=600&q=80', 'Goa, India'], ['Kerala Backwaters', '5 Days', '$590', 'https://images.unsplash.com/photo-1602216056096-3b40cc0c9944?auto=format&fit=crop&w=600&q=80', 'Kerala, India']] as $sampleTour)
                    <x-tour-card :title="$sampleTour[0]" :duration="$sampleTour[1]" :price="$sampleTour[2]" :image="$sampleTour[3]"
                        :location="$sampleTour[4]" />
                @endforeach
            </div>
        </div>
    </section>

    <script>
        let currentSlide = 0;
        let slideInterval = null;

        function getSliderData() {
            const slider = document.getElementById('hero-slider');
            if (!slider) return {
                slides: [],
                dots: [],
                total: 0
            };
            const slides = slider.querySelectorAll('[data-slide]');
            const dots = slider.querySelectorAll('[id^="dot-"]');
            return {
                slides,
                dots,
                total: slides.length
            };
        }

        function showSlide(index) {
            const {
                slides,
                dots,
                total
            } = getSliderData();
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
            const {
                total
            } = getSliderData();
            if (total > 1) {
                showSlide(currentSlide + 1);
                resetTimer();
            }
        }

        function prevSlide() {
            const {
                total
            } = getSliderData();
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
            const {
                total
            } = getSliderData();
            if (total > 1) {
                slideInterval = setInterval(function() {
                    const {
                        total: currentTotal
                    } = getSliderData();
                    if (currentTotal > 1) {
                        showSlide(currentSlide + 1);
                    }
                }, 5000);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            resetTimer();
        });

        function setDayExpanded(index, expanded) {
            const card = document.getElementById(`day-card-${index}`);
            const content = document.getElementById(`day-content-${index}`);
            const icon = document.getElementById(`day-icon-${index}`);
            const num = document.getElementById(`day-num-${index}`);
            if (!content) return;

            if (expanded) {
                content.style.maxHeight = content.scrollHeight + "px";
                if (icon) icon.style.transform = 'rotate(180deg)';
                if (card) {
                    card.classList.remove('border-gray-100', 'shadow-sm');
                    card.classList.add('border-[#0A4C95]/40', 'shadow-md');
                }
                if (num) {
                    num.classList.remove('bg-gray-50', 'text-navy');
                    num.classList.add('bg-navy', 'text-white');
                }
            } else {
                content.style.maxHeight = null;
                if (icon) icon.style.transform = 'rotate(0deg)';
                if (card) {
                    card.classList.remove('border-[#0A4C95]/40', 'shadow-md');
                    card.classList.add('border-gray-100', 'shadow-sm');
                }
                if (num) {
                    num.classList.remove('bg-navy', 'text-white');
                    num.classList.add('bg-gray-50', 'text-navy');
                }
            }
        }

        function toggleDay(index) {
            const content = document.getElementById(`day-content-${index}`);
            if (!content) return;

            const isOpen = Boolean(content.style.maxHeight && content.style.maxHeight !== '0px');
            if (isOpen) {
                setDayExpanded(index, false);
                return;
            }

            document.querySelectorAll('[id^="day-content-"]').forEach(function(el) {
                const otherIdx = el.id.replace('day-content-', '');
                if (otherIdx !== String(index)) {
                    setDayExpanded(otherIdx, false);
                }
            });

            setDayExpanded(index, true);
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

        const tourPricingConfig = @json($clientPricingConfig ?? []);
        const tourPackagesConfig = @json($tourPackagesList ?? []);
        const tourAvailabilityMap = @json($tourAvailability ?? []);
        const isTourAgentUser = @json($isAgentUser ?? false);
        const tourFallbackPrice = {{ (float) $tourFallbackPrice }};
        let selectedTourYmd = @json($minBookingDateYmd ?? '');
        let activeTourPackageIndex = Array.isArray(tourPackagesConfig) && tourPackagesConfig.length > 0 ? 0 : -1;

        function resolveTourRoleRate(obj, agentKey, normalKey, legacyKey = null) {
            if (!obj || typeof obj !== 'object') return null;
            const parseNum = (raw) => (raw !== null && raw !== undefined && raw !== '' && !Number.isNaN(parseFloat(raw)))
                ? parseFloat(raw)
                : null;
            if (isTourAgentUser && agentKey) {
                const ag = parseNum(obj[agentKey]);
                if (ag !== null) return ag;
            }
            const nm = parseNum(obj[normalKey]);
            if (nm !== null) return nm;
            return legacyKey ? parseNum(obj[legacyKey]) : null;
        }

        function getActiveTourPackage() {
            if (!Array.isArray(tourPackagesConfig) || activeTourPackageIndex < 0 || activeTourPackageIndex >=
                tourPackagesConfig.length) {
                return null;
            }
            return tourPackagesConfig[activeTourPackageIndex] || null;
        }

        function selectTourPackage(index) {
            const idx = parseInt(index, 10);
            if (Number.isNaN(idx) || idx < 0 || !Array.isArray(tourPackagesConfig) || idx >= tourPackagesConfig.length) {
                return;
            }
            activeTourPackageIndex = idx;

            const sidebarSel = document.getElementById('sidebar-package-select');
            if (sidebarSel && String(sidebarSel.value) !== String(idx)) {
                sidebarSel.value = String(idx);
            }

            document.querySelectorAll('.tour-package-option-card').forEach(function(card, cardIdx) {
                const active = cardIdx === idx;
                card.className =
                    'tour-package-option-card rounded-2xl border p-5 sm:p-6 transition-all duration-200 space-y-4 ' +
                    (
                        active ?
                        'border-[#0A4C95] ring-2 ring-[#0A4C95]/15 bg-blue-50/20 shadow-sm' :
                        'border-gray-200 bg-gray-50/70 hover:border-gray-300'
                    );
            });

            document.querySelectorAll('.tour-package-select-btn').forEach(function(btn, btnIdx) {
                const active = btnIdx === idx;
                btn.className =
                    'tour-package-select-btn px-4 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer shrink-0 ' +
                    (
                        active ?
                        'bg-[#0A4C95] text-white shadow-sm' :
                        'bg-white border border-gray-200 text-navy hover:bg-[#0A4C95] hover:text-white'
                    );
                btn.innerHTML = active ?
                    '<i class="fa-solid fa-circle-check"></i> Selected' :
                    'Select Package';
            });

            const pkg = getActiveTourPackage();
            const headerPriceEl = document.getElementById('booking-header-price');
            if (headerPriceEl) {
                const resolvedPkgAdult = resolveTourRoleRate(pkg, 'agent_adult_price', 'adult_price');
                const pkgAdult = resolvedPkgAdult !== null ? resolvedPkgAdult : tourFallbackPrice;
                headerPriceEl.innerText = '₹' + pkgAdult.toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            recalculateTourEstimate();
        }

        function hasTourEnteredPrice(entry) {
            if (!entry || typeof entry !== 'object') return false;
            const normalKeys = ['discount_adult_price', 'adult_price', 'child_2_5_price', 'child_6_11_price', 'infant_price', 'child_price'];
            const agentKeys = ['agent_discount_adult_price', 'agent_adult_price', 'agent_child_2_5_price', 'agent_child_6_11_price', 'agent_infant_price'];
            const keys = isTourAgentUser ? agentKeys.concat(normalKeys) : normalKeys;
            return keys.some((key) => {
                const raw = entry[key];
                return raw !== null && raw !== undefined && raw !== '' && parseFloat(raw) > 0;
            });
        }

        function resolveTourDayAdultOverride(entry) {
            if (!entry || typeof entry !== 'object') return null;
            const keys = isTourAgentUser
                ? ['agent_discount_adult_price', 'agent_adult_price', 'discount_adult_price', 'adult_price']
                : ['discount_adult_price', 'adult_price'];
            for (const key of keys) {
                const raw = entry[key];
                if (raw !== null && raw !== undefined && raw !== '' && parseFloat(raw) > 0) {
                    return parseFloat(raw);
                }
            }
            return null;
        }

        function isTourDateAvailable(ymd) {
            const dayOverride = ymd && tourAvailabilityMap && !Array.isArray(tourAvailabilityMap) ?
                (tourAvailabilityMap[ymd] || null) :
                null;
            if (!dayOverride || dayOverride.is_available === false) return false;
            return hasTourEnteredPrice(dayOverride);
        }

        function updatePassengerSublabel(id, baseText, unitRate) {
            const el = document.getElementById(id);
            if (!el) return;
            if (unitRate <= 0) {
                el.innerHTML = baseText;
                return;
            }
            const unitStr = '₹' + unitRate.toLocaleString('en-IN', {
                maximumFractionDigits: 0
            });
            el.innerHTML = `${baseText} · ${unitStr}`;
        }

        function formatTourDiscountRuleLabel(rule) {
            if (!rule || typeof rule !== 'object') return '';
            const minA = parseInt(rule.min_adults, 10) || 0;
            const val = parseFloat(rule.discount_value) || 0;
            if (minA < 1 || val <= 0) return '';
            if (rule.discount_type === 'percent') {
                return `${minA}+ Adults (${val}% off)`;
            }
            if (rule.discount_type === 'per_adult') {
                return `${minA}+ Adults (₹${Math.round(val).toLocaleString('en-IN')}/adult off)`;
            }
            return `${minA}+ Adults (₹${Math.round(val).toLocaleString('en-IN')} off)`;
        }

        function resolveTourAdultDiscount(baseSubtotal, adults, dayOverride) {
            const dayRules = Array.isArray(dayOverride?.adult_discounts) ? dayOverride.adult_discounts : [];
            const defRules = Array.isArray(tourPricingConfig?.adult_discounts) ? tourPricingConfig.adult_discounts : [];
            const rules = dayRules.length > 0 ? dayRules : defRules;

            const hintEl = document.getElementById('tour-adult-discount-hint');
            if (hintEl) {
                const labels = rules.map(formatTourDiscountRuleLabel).filter(Boolean);
                if (labels.length > 0) {
                    hintEl.textContent = 'Offer: ' + labels.join(' · ');
                    hintEl.classList.remove('hidden');
                } else {
                    hintEl.textContent = '';
                    hintEl.classList.add('hidden');
                }
            }

            if (baseSubtotal <= 0 || adults < 1 || rules.length === 0) {
                return {
                    amount: 0,
                    rule: null
                };
            }

            let matched = null;
            rules.forEach(function(rule) {
                if (!rule || typeof rule !== 'object') return;
                const minA = parseInt(rule.min_adults, 10) || 0;
                const val = parseFloat(rule.discount_value) || 0;
                if (minA < 1 || val <= 0 || adults < minA) return;
                if (!matched || minA >= (parseInt(matched.min_adults, 10) || 0)) {
                    matched = rule;
                }
            });

            if (!matched) {
                return {
                    amount: 0,
                    rule: null
                };
            }

            const rawVal = parseFloat(matched.discount_value) || 0;
            let disc = 0;
            if (matched.discount_type === 'percent') {
                disc = baseSubtotal * (Math.min(100, rawVal) / 100);
            } else if (matched.discount_type === 'per_adult') {
                disc = adults * rawVal;
            } else {
                disc = rawVal;
            }
            disc = Math.round(Math.min(baseSubtotal, Math.max(0, disc)) * 100) / 100;
            return {
                amount: disc,
                rule: matched
            };
        }

        function recalculateTourEstimate() {
            const totalEl = document.getElementById('booking-estimated-total');
            const breakdownEl = document.getElementById('tour-price-breakdown');
            const bookBtn = document.getElementById('tour-book-submit-btn');

            const dayOverride = selectedTourYmd && tourAvailabilityMap && !Array.isArray(tourAvailabilityMap) ?
                (tourAvailabilityMap[selectedTourYmd] || null) :
                null;
            const isDateAvailable = isTourDateAvailable(selectedTourYmd);

            if (bookBtn) {
                bookBtn.disabled = !isDateAvailable;
                bookBtn.innerText = isDateAvailable ? 'BOOK NOW' : 'UNAVAILABLE ON SELECTED DATE';
            }

            if (!totalEl) return;

            const priceType = tourPricingConfig.price_type === 'fixed' ? 'fixed' : 'by_person';
            const adults = parseInt(document.getElementById('count-adult')?.innerText || '0', 10) || 0;
            const child2to5 = parseInt(document.getElementById('count-child-2-5')?.innerText || '0', 10) || 0;
            const child6to11 = parseInt(document.getElementById('count-child-6-11')?.innerText || '0', 10) || 0;
            const infants = parseInt(document.getElementById('count-infant')?.innerText || '0', 10) || 0;

            const activePkg = getActiveTourPackage();

            let subtotal = 0;
            let breakdownRowsHtml = [];

            if (priceType === 'fixed') {
                const overrideFixed = resolveTourDayAdultOverride(dayOverride);
                const pkgFixed = resolveTourRoleRate(activePkg, 'agent_adult_price', 'adult_price');
                subtotal = pkgFixed !== null ? pkgFixed : (overrideFixed !== null ? overrideFixed : (parseFloat(
                    tourPricingConfig.fixed_price ?? tourFallbackPrice) || tourFallbackPrice));
            } else {
                const adultOverride = resolveTourDayAdultOverride(dayOverride);
                const pkgAdult = resolveTourRoleRate(activePkg, 'agent_adult_price', 'adult_price');
                const pkgC25 = resolveTourRoleRate(activePkg, 'agent_child_2_5_price', 'child_2_5_price');
                const pkgC611 = resolveTourRoleRate(activePkg, 'agent_child_6_11_price', 'child_6_11_price');
                const pkgInf = resolveTourRoleRate(activePkg, 'agent_infant_price', 'infant_price');

                const aRate = pkgAdult !== null ? pkgAdult : (adultOverride !== null ? adultOverride : (parseFloat(
                    tourPricingConfig.adult_price ?? tourFallbackPrice) || 0));
                const c1Day = resolveTourRoleRate(dayOverride, 'agent_child_2_5_price', 'child_2_5_price', 'child_price');
                const c2Day = resolveTourRoleRate(dayOverride, 'agent_child_6_11_price', 'child_6_11_price');
                const iDay = resolveTourRoleRate(dayOverride, 'agent_infant_price', 'infant_price');
                const c1Rate = pkgC25 !== null ? pkgC25 : (c1Day !== null ? c1Day : (parseFloat(tourPricingConfig.child_2_5_price ?? 0) || 0));
                const c2Rate = pkgC611 !== null ? pkgC611 : (c2Day !== null ? c2Day : (parseFloat(tourPricingConfig.child_6_11_price ?? 0) || 0));
                const iRate = pkgInf !== null ? pkgInf : (iDay !== null ? iDay : (parseFloat(tourPricingConfig.infant_price ?? 0) || 0));
                subtotal = (adults * aRate) + (child2to5 * c1Rate) + (child6to11 * c2Rate) + (infants * iRate);

                updatePassengerSublabel('sublabel-adult', '12 years and above', aRate);
                updatePassengerSublabel('sublabel-child-2-5', '2 - 5 years', c1Rate);
                updatePassengerSublabel('sublabel-child-6-11', '6 - 11 years', c2Rate);
                updatePassengerSublabel('sublabel-infant', '&lt; 2 years', iRate);

                const rows = [{
                        label: 'Adults',
                        count: adults,
                        rate: aRate
                    },
                    {
                        label: 'Children (6-11y)',
                        count: child6to11,
                        rate: c2Rate
                    },
                    {
                        label: 'Children (2-5y)',
                        count: child2to5,
                        rate: c1Rate
                    },
                    {
                        label: 'Infant',
                        count: infants,
                        rate: iRate
                    },
                ].filter(r => r.count > 0);

                breakdownRowsHtml = rows.map(r => {
                    const lineTotal = r.count * r.rate;
                    const rateFmt = r.rate.toLocaleString('en-IN', {
                        maximumFractionDigits: 0
                    });
                    const totalFmt = lineTotal.toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                    return `<div class="flex items-center justify-between text-gray-500">
                        <span>${r.label} (${r.count} × ₹${rateFmt})</span>
                        <span class="font-semibold text-navy">₹${totalFmt}</span>
                    </div>`;
                });
            }

            const discountInfo = resolveTourAdultDiscount(subtotal, adults, dayOverride);
            if (discountInfo.amount > 0 && discountInfo.rule) {
                subtotal = Math.max(0, Math.round((subtotal - discountInfo.amount) * 100) / 100);
                const discFmt = discountInfo.amount.toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                const ruleSuffix = discountInfo.rule.discount_type === 'percent' ?
                    ` · ${discountInfo.rule.discount_value}%` : '';
                breakdownRowsHtml.push(`<div class="flex items-center justify-between text-emerald-600 font-semibold">
                    <span>Group Discount (${discountInfo.rule.min_adults}+ Adults${ruleSuffix})</span>
                    <span>-₹${discFmt}</span>
                </div>`);
            }

            if (breakdownEl) {
                if (breakdownRowsHtml.length > 0) {
                    breakdownEl.innerHTML = breakdownRowsHtml.join('');
                    breakdownEl.classList.remove('hidden');
                } else {
                    breakdownEl.innerHTML = '';
                    breakdownEl.classList.add('hidden');
                }
            }

            totalEl.innerText = '₹' + subtotal.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function changeCount(type, delta) {
            const el = document.getElementById(`count-${type}`);
            if (!el) return;
            let val = parseInt(el.innerText, 10) || 0;
            const min = type === 'adult' ? 1 : 0;
            val = Math.max(min, val + delta);
            el.innerText = val;
            recalculateTourEstimate();
        }

        document.addEventListener('DOMContentLoaded', recalculateTourEstimate);

        function updateDate(dateStr) {
            if (!dateStr) return;
            selectedTourYmd = dateStr;
            const [year, month, day] = dateStr.split('-');
            const formattedDate = `${day}/${month}/${year}`;
            document.getElementById('display-date').innerText = formattedDate;
            recalculateTourEstimate();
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

        const tourAdultRequired = {{ $disableAdult ? 'false' : 'true' }};

        function openTourBookingConfirm() {
            const alertEl = document.getElementById('tour-booking-validation-alert');
            if (alertEl) alertEl.classList.add('hidden');

            const travelDate = selectedTourYmd || document.getElementById('travel-date-picker')?.value || '';
            const adults = parseInt(document.getElementById('count-adult')?.innerText || '0', 10) || 0;
            const children25 = parseInt(document.getElementById('count-child-2-5')?.innerText || '0', 10) || 0;
            const children611 = parseInt(document.getElementById('count-child-6-11')?.innerText || '0', 10) || 0;
            const infants = parseInt(document.getElementById('count-infant')?.innerText || '0', 10) || 0;

            const isDateAvailable = isTourDateAvailable(travelDate);

            if (!travelDate || !isDateAvailable) {
                if (alertEl) {
                    alertEl.textContent = !travelDate ? 'Please select a tour date.' :
                        'Selected date is unavailable. Please choose another date.';
                    alertEl.classList.remove('hidden');
                }
                return;
            }
            if (tourAdultRequired && adults < 1) {
                if (alertEl) {
                    alertEl.textContent = 'At least 1 adult is required for booking.';
                    alertEl.classList.remove('hidden');
                }
                return;
            }

            const totalText = document.getElementById('booking-estimated-total')?.innerText ||
                '₹{{ number_format($displayBasePrice, 2) }}';

            const guestParts = [];
            if (adults > 0) guestParts.push(`${adults} ${adults === 1 ? 'Adult' : 'Adults'}`);
            if ((children25 + children611) > 0) {
                const cTotal = children25 + children611;
                guestParts.push(`${cTotal} ${cTotal === 1 ? 'Child' : 'Children'}`);
            }
            if (infants > 0) guestParts.push(`${infants} ${infants === 1 ? 'Infant' : 'Infants'}`);

            const activePkg = getActiveTourPackage();
            const activePkgName = activePkg ? String(activePkg.name || '').trim() : '';

            window.openModuleBookingModal({
                travel_date: travelDate,
                adults: adults,
                children_2_5: children25,
                children_6_11: children611,
                infants: infants,
                package_name: activePkgName || null,
            }, {
                dates: document.getElementById('display-date')?.innerText || travelDate,
                guests: guestParts.join(' · ') || '1 Adult',
                total: totalText,
                packageName: activePkgName || null,
            });
        }
    </script>

    @include('partials.booking-modal', [
        'module' => 'tours',
        'slug' => $tour->slug,
        'itemTitle' => $tour->title,
    ])

    @if (!empty($tour->brochure_pdf))
        @php
            $verifiedDownloadToken = session("tour_pdf_download_token_{$tour->id}");
        @endphp
        {{-- Lead Form & OTP Verification Modal for Brochure Download --}}
        <div id="brochure-lead-modal"
            class="hidden fixed inset-0 z-[1000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            role="dialog" aria-modal="true" aria-labelledby="brochure-modal-title">
            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden">
                <div class="bg-navy px-6 py-4 text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-file-pdf text-rose-400"></i>
                        <h3 id="brochure-modal-title" class="text-sm font-bold">Download Tour Brochure</h3>
                    </div>
                    <button type="button" onclick="closeBrochureLeadModal()"
                        class="w-8 h-8 rounded-lg text-white/70 hover:text-white hover:bg-white/10 flex items-center justify-center transition cursor-pointer"
                        aria-label="Close modal">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div id="brochure-modal-alert" class="hidden p-3 rounded-xl text-xs font-medium"></div>

                    {{-- Step 1: Basic Leads Form --}}
                    <form id="brochure-lead-step1" class="space-y-4" onsubmit="submitBrochureLead(event)">
                        <p class="text-xs text-gray-500 leading-relaxed">
                            Enter your basic details below. We will verify your email &amp; mobile number before starting
                            the PDF download.
                        </p>

                        <div>
                            <label for="lead-name" class="block text-xs font-semibold text-gray-700 mb-1">Full Name <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" id="lead-name" name="name" required placeholder="e.g. Rahul Sharma"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                        </div>

                        <div>
                            <label for="lead-email" class="block text-xs font-semibold text-gray-700 mb-1">Email Address
                                <span class="text-rose-500">*</span></label>
                            <input type="email" id="lead-email" name="email" required
                                placeholder="e.g. rahul@example.com"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                        </div>

                        <div>
                            <label for="lead-phone" class="block text-xs font-semibold text-gray-700 mb-1">Mobile Number
                                <span class="text-rose-500">*</span></label>
                            <input type="tel" id="lead-phone" name="phone" required
                                placeholder="e.g. +91 9876543210"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                        </div>

                        <button type="submit" id="brochure-step1-btn"
                            class="w-full py-3 bg-[#0A4C95] hover:bg-[#083B77] disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                            <span>Continue</span>
                        </button>
                    </form>

                    {{-- Step 2: Verify Email & Mobile OTP --}}
                    <form id="brochure-lead-step2" class="hidden space-y-4" onsubmit="verifyBrochureOtps(event)">
                        <div class="p-3 rounded-xl bg-blue-50/80 border border-blue-100 text-xs text-navy space-y-1">
                            <p class="font-semibold">Verify your Email &amp; Mobile Number</p>
                            <p class="text-[11px] text-gray-600">
                                Email: <span id="brochure-masked-email" class="font-semibold text-navy"></span> • Mobile:
                                <span id="brochure-masked-phone" class="font-semibold text-navy"></span>
                            </p>
                            <p id="brochure-temp-otp-note" class="text-[11px] font-semibold text-[#0A4C95]">
                                Temporary OTP for verification: <span
                                    class="px-1.5 py-0.5 rounded bg-white border border-blue-200 font-bold">1234</span>
                            </p>
                        </div>

                        <div>
                            <label for="lead-email-otp" class="block text-xs font-semibold text-gray-700 mb-1">Email OTP
                                <span class="text-rose-500">*</span></label>
                            <input type="text" id="lead-email-otp" maxlength="10" required
                                placeholder="Enter Email OTP (1234)"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs tracking-widest font-semibold focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                        </div>

                        <div>
                            <label for="lead-phone-otp" class="block text-xs font-semibold text-gray-700 mb-1">Mobile
                                Number OTP <span class="text-rose-500">*</span></label>
                            <input type="text" id="lead-phone-otp" maxlength="10" required
                                placeholder="Enter Mobile OTP (1234)"
                                class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs tracking-widest font-semibold focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                        </div>

                        <div class="flex items-center justify-between text-[11px]">
                            <button type="button" onclick="backToBrochureLeadStep1()"
                                class="text-gray-500 hover:text-navy font-semibold cursor-pointer">
                                <i class="fa-solid fa-arrow-left mr-1"></i> Edit Details
                            </button>
                            <button type="button" onclick="resendBrochureOtps()"
                                class="text-[#0A4C95] hover:underline font-semibold cursor-pointer">
                                Resend OTP
                            </button>
                        </div>

                        <button type="submit" id="brochure-step2-btn"
                            class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-shield-check text-xs"></i>
                            <span>Verify &amp; Download PDF</span>
                        </button>
                    </form>

                    {{-- Step 3: Verified Download Ready --}}
                    <div id="brochure-lead-step3" class="hidden text-center space-y-4 py-2">
                        <div
                            class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto">
                            <i class="fa-solid fa-circle-check text-2xl"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-navy">Verification Complete!</h4>
                            <p class="text-xs text-gray-500 mt-1">Your tour brochure download has started. Click below if
                                it did not begin automatically.</p>
                        </div>
                        <a id="brochure-final-download-link"
                            href="{{ $verifiedDownloadToken ? route('tour.brochure.download', ['slug' => $tour->slug, 'token' => $verifiedDownloadToken]) : '#' }}"
                            class="w-full py-3 px-4 bg-[#0A4C95] hover:bg-[#083B77] text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md transition inline-flex items-center justify-center gap-2">
                            <i class="fa-solid fa-download text-xs"></i>
                            <span>Download Brochure (PDF)</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <script>
            let activeBrochureLeadId = null;
            let verifiedBrochureDownloadUrl = @json(
                $verifiedDownloadToken
                    ? route('tour.brochure.download', ['slug' => $tour->slug, 'token' => $verifiedDownloadToken])
                    : null);
            const brochureLeadStoreUrl = @json(route('tour.brochure.lead.store', $tour->slug));
            const brochureLeadResendUrl = @json(route('tour.brochure.lead.resend', $tour->slug));
            const brochureLeadVerifyUrl = @json(route('tour.brochure.lead.verify', $tour->slug));
            const brochureCsrfToken = @json(csrf_token());

            function showBrochureModalAlert(msg, isError = true) {
                const box = document.getElementById('brochure-modal-alert');
                if (!box) return;
                if (!msg) {
                    box.classList.add('hidden');
                    box.textContent = '';
                    return;
                }
                box.textContent = msg;
                box.className = isError ?
                    'p-3 rounded-xl text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200' :
                    'p-3 rounded-xl text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200';
                box.classList.remove('hidden');
            }

            function setBrochureModalStep(step) {
                ['brochure-lead-step1', 'brochure-lead-step2', 'brochure-lead-step3'].forEach(function(id, idx) {
                    document.getElementById(id)?.classList.toggle('hidden', (idx + 1) !== step);
                });
            }

            function openBrochureLeadModal() {
                showBrochureModalAlert('');
                setBrochureModalStep(verifiedBrochureDownloadUrl ? 3 : 1);
                document.getElementById('brochure-lead-modal')?.classList.remove('hidden');
            }

            function closeBrochureLeadModal() {
                document.getElementById('brochure-lead-modal')?.classList.add('hidden');
            }

            function backToBrochureLeadStep1() {
                showBrochureModalAlert('');
                setBrochureModalStep(1);
            }

            async function submitBrochureLead(e) {
                e.preventDefault();
                showBrochureModalAlert('');
                const btn = document.getElementById('brochure-step1-btn');
                if (btn) btn.disabled = true;

                try {
                    const res = await fetch(brochureLeadStoreUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': brochureCsrfToken,
                        },
                        body: JSON.stringify({
                            name: document.getElementById('lead-name')?.value || '',
                            email: document.getElementById('lead-email')?.value || '',
                            phone: document.getElementById('lead-phone')?.value || '',
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                        showBrochureModalAlert(firstErr || data.message || 'Unable to submit your details.', true);
                        return;
                    }

                    activeBrochureLeadId = data.lead_id;
                    document.getElementById('brochure-masked-email').textContent = data.masked_email || '';
                    document.getElementById('brochure-masked-phone').textContent = data.masked_phone || '';
                    document.getElementById('brochure-temp-otp-note')?.classList.toggle('hidden', !data.using_temp_otp);
                    setBrochureModalStep(2);
                } catch (err) {
                    showBrochureModalAlert('Network error. Please try again.', true);
                } finally {
                    if (btn) btn.disabled = false;
                }
            }

            async function resendBrochureOtps() {
                if (!activeBrochureLeadId) return;
                showBrochureModalAlert('');
                try {
                    const res = await fetch(brochureLeadResendUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': brochureCsrfToken,
                        },
                        body: JSON.stringify({
                            lead_id: activeBrochureLeadId
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    showBrochureModalAlert(data.message || 'OTP codes resent.', !res.ok);
                } catch (err) {
                    showBrochureModalAlert('Unable to resend OTP right now.', true);
                }
            }

            async function verifyBrochureOtps(e) {
                e.preventDefault();
                showBrochureModalAlert('');
                const btn = document.getElementById('brochure-step2-btn');
                if (btn) btn.disabled = true;

                try {
                    const res = await fetch(brochureLeadVerifyUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': brochureCsrfToken,
                        },
                        body: JSON.stringify({
                            lead_id: activeBrochureLeadId,
                            email_otp: document.getElementById('lead-email-otp')?.value || '',
                            phone_otp: document.getElementById('lead-phone-otp')?.value || '',
                        }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.success) {
                        const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                        showBrochureModalAlert(firstErr || data.message || 'Verification failed.', true);
                        return;
                    }

                    verifiedBrochureDownloadUrl = data.download_url;
                    const link = document.getElementById('brochure-final-download-link');
                    if (link) link.href = verifiedBrochureDownloadUrl;
                    setBrochureModalStep(3);
                    if (verifiedBrochureDownloadUrl) {
                        window.location.assign(verifiedBrochureDownloadUrl);
                    }
                } catch (err) {
                    showBrochureModalAlert('Network error during verification. Please try again.', true);
                } finally {
                    if (btn) btn.disabled = false;
                }
            }
        </script>
    @endif
@endsection
