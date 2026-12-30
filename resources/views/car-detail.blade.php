@extends('layouts.app')

@php
    $seoTitle = !empty($car->seo['meta_title'] ?? null)
        ? $car->seo['meta_title']
        : ($car->name . ' - Travel Shravel');
@endphp

@section('title', $seoTitle)

@push('meta')
    @include('partials.seo-meta', [
        'seo' => $car->seo ?? [],
        'defaultTitle' => $car->name . ' - Travel Shravel',
        'defaultDescription' => \Illuminate\Support\Str::limit(strip_tags((string) ($car->description ?? '')), 160),
        'defaultImage' => $car->primary_image ?: ($car->images[0] ?? null),
        'defaultType' => 'product',
        'defaultUrl' => url()->current(),
    ])
@endpush

@section('content')
    {{-- Top Header Section --}}
    <section class="bg-gray-50 py-8 border-b border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="flex mb-6 text-sm text-gray-400">
                <a href="{{ url('/') }}" class="hover:text-navy transition-colors">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ url('/cars') }}" class="hover:text-navy transition-colors">Cars</a>
                <span class="mx-2">/</span>
                <span class="text-navy font-medium">{{ $car->name }}</span>
            </nav>
            
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div>
                    <h1 class="text-3xl md:text-3xl leading-tight mb-2">{{ $car->name }}</h1>
                    <div class="flex items-center gap-4">
                        <div class="flex text-amber-400 text-xs">
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <span class="text-gray-400 text-sm hover:text-navy cursor-pointer transition-colors hover:underline">View 0 reviews</span>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-navy hover:text-white hover:border-navy transition-all"><i class="fa-solid fa-share-nodes"></i></button>
                    <button class="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center text-gray-600 hover:bg-red-500 hover:text-white hover:border-red-500 transition-all"><i class="fa-regular fa-heart"></i></button>
                </div>
            </div>
            
            @if(!empty($car->features) && is_array($car->features))
            <div class="flex flex-wrap items-center gap-6 mt-6">
                @foreach($car->features as $feature)
                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <i class="fa-solid fa-check text-[#0A4C95]"></i>
                    <span>{!! strip_tags((string) $feature, '<b><strong><i><em><u>') !!}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </section>

    {{-- Main Content Section --}}
    <section class="py-12 bg-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row gap-16">
                
                {{-- Left Column (Details) --}}
                <div class="lg:w-2/3 space-y-16">
                    
                    {{-- Hero Image --}}
                    <div class="relative bg-gray-50 rounded-2xl overflow-hidden h-[260px] sm:h-[340px] md:h-[400px] border border-gray-100 flex items-center justify-center p-4 sm:p-8 group">
                        <img src="{{ $car->primary_image ?: (!empty($car->images) && is_array($car->images) ? $car->images[0] : 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=1600&q=80') }}" 
                            alt="{{ $car->name }}" class="max-w-full max-h-full object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-700">
                        
                        <div class="absolute top-6 right-6 flex flex-col gap-3">
                            <button class="w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-gray-500 hover:text-navy transition-colors"><i class="fa-solid fa-share"></i></button>
                            <button class="w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center text-gray-500 hover:text-red-500 transition-colors"><i class="fa-regular fa-heart"></i></button>
                        </div>
                    </div>
                    
                    {{-- Description --}}
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-6 flex items-center gap-3 border-b border-gray-100 pb-4">
                            Description
                            <i class="fa-solid fa-chevron-up text-xs text-gray-400 ml-auto"></i>
                        </h2>
                        @php
                            $carDesc = (string) ($car->description ?? '');
                            $isRichDesc = preg_match('/<\s*(p|div|br|ul|ol|li|h[1-6]|strong|b|em|i|u|a)\b/i', $carDesc);
                            $safeCarDesc = $isRichDesc
                                ? preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', strip_tags($carDesc, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><a>'))
                                : nl2br(e($carDesc));
                            $safeCarDesc = preg_replace('/href\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', 'href="#"', $safeCarDesc);
                        @endphp
                        <div class="text-gray-600 leading-relaxed text-[15px] space-y-4 prose prose-sm max-w-none">
                            {!! $safeCarDesc !!}
                        </div>
                    </div>

                    {{-- Pickup Features --}}
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-6 flex items-center gap-3 border-b border-gray-100 pb-4">
                            Specifications
                            <i class="fa-solid fa-chevron-up text-xs text-gray-400 ml-auto"></i>
                        </h2>
                        
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                            <div class="flex items-center gap-3 text-gray-600">
                                <i class="fa-solid fa-users text-xl text-navy w-6"></i>
                                <span class="font-medium">{{ $car->passengers }} Pax</span>
                            </div>
                            <div class="flex items-center gap-3 text-gray-600">
                                <i class="fa-solid fa-gear text-xl text-navy w-6"></i>
                                <span class="font-medium">{{ $car->transmission }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-gray-600">
                                <i class="fa-solid fa-briefcase text-xl text-navy w-6"></i>
                                <span class="font-medium">{{ $car->bags }} Bags</span>
                            </div>
                            <div class="flex items-center gap-3 text-gray-600">
                                <i class="fa-solid fa-door-open text-xl text-navy w-6"></i>
                                <span class="font-medium">{{ $car->doors }} Doors</span>
                            </div>
                        </div>
                    </div>

                    {{-- Car's Location --}}
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-6">Car's Location</h2>
                        <div class="w-full rounded-2xl overflow-hidden shadow-sm border border-gray-100 h-[300px]">
                            @if($car->map_url)
                                <iframe 
                                    src="{{ $car->map_url }}" 
                                    width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            @else
                                <iframe 
                                    src="https://maps.google.com/maps?q={{ urlencode($car->name) }}&t=m&z=10&output=embed&iwloc=near" 
                                    width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                                </iframe>
                            @endif
                        </div>
                    </div>

                    {{-- Reviews Section --}}
                    <div>
                        <h2 class="text-2xl font-semibold text-navy mb-8">Reviews</h2>
                        
                        {{-- Review Summary Card --}}
                        <div class="bg-white border border-gray-100 rounded-2xl p-8 mb-8 shadow-sm">
                            <div class="flex flex-col md:flex-row items-center gap-12">
                                <div class="text-center md:border-r md:border-gray-100 md:pr-12">
                                    <div class="text-5xl font-semibold text-[#0A4C95] mb-2">0<span class="text-2xl text-gray-300 font-normal">/5</span></div>
                                    <div class="text-lg font-semibold text-navy mb-1">Not Rated</div>
                                    <p class="text-[11px] text-gray-400">Based on 0 review</p>
                                </div>
                                <div class="flex-1 w-full space-y-2">
                                    @foreach([['Excellent', 0, '0%'], ['Very Good', 0, '0%'], ['Average', 0, '0%'], ['Poor', 0, '0%'], ['Terrible', 0, '0%']] as $bar)
                                        <div class="flex items-center gap-4 text-xs font-medium">
                                            <span class="w-20 text-gray-500">{{ $bar[0] }}</span>
                                            <div class="flex-1 h-1 bg-gray-100 rounded-full overflow-hidden">
                                                <div class="h-full bg-gray-200 rounded-full" style="width: {{ $bar[2] }}"></div>
                                            </div>
                                            <span class="w-4 text-gray-400 text-right">{{ $bar[1] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <p class="text-xs text-gray-400 mb-2 border-b border-gray-100 pb-4">Showing 1 - 0 of 0 in total</p>
                        <div class="flex items-center gap-2 cursor-pointer mt-6 group">
                            <h3 class="text-[15px] font-semibold text-navy">Write a review</h3>
                            <i class="fa-solid fa-chevron-down text-gray-400 text-[10px] transition-transform duration-300 group-hover:text-navy"></i>
                        </div>
                    </div>

                </div>

                {{-- Right Column (Sidebar Widget) --}}
                <div class="lg:w-1/3">
                    <div class="sticky top-28 space-y-8">
                        
                        {{-- Booking Widget --}}
                        <div class="bg-white rounded-xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
                            {{-- Price Header --}}
                            @php
                                $isAgentUser = \App\Models\User::currentUserIsAgent();
                            @endphp
                            <div class="bg-[#0A4C95] p-6 text-white">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[13px] opacity-90 mb-1">from <span class="text-2xl font-bold ml-1">₹{{ number_format($car->display_price, 2) }}</span> /day</p>
                                    @if ($isAgentUser && $car->agent_price !== null && (float) $car->agent_price > 0)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 text-[10px] font-bold uppercase tracking-wider">Agent Rate</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Tab Switcher --}}
                            <div class="flex border-b border-gray-100 bg-white">
                                <button class="flex-1 py-4 text-[11px] font-bold tracking-widest text-[#0A4C95] border-b-2 border-[#0A4C95]">BOOK</button>
                                <button class="flex-1 py-4 text-[11px] font-bold tracking-widest text-gray-400 border-b-2 border-transparent hover:text-gray-600">INQUIRY</button>
                            </div>

                            {{-- Book Tab Content --}}
                            <div class="p-6 space-y-4">
                                {{-- Dates --}}
                                <div class="border border-gray-200 rounded-lg p-3 relative cursor-pointer hover:border-gray-300 transition-colors">
                                    <p class="text-[11px] text-gray-400 mb-1 font-semibold">Pick Up Date</p>
                                    <p class="text-sm text-navy font-medium">17/05/2026</p>
                                    <input type="date" class="absolute inset-0 opacity-0 cursor-pointer">
                                </div>
                                <div class="border border-gray-200 rounded-lg p-3 relative cursor-pointer hover:border-gray-300 transition-colors">
                                    <p class="text-[11px] text-gray-400 mb-1 font-semibold">Drop Off Date</p>
                                    <p class="text-sm text-navy font-medium">18/05/2026</p>
                                    <input type="date" class="absolute inset-0 opacity-0 cursor-pointer">
                                </div>

                                {{-- Times --}}
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="border border-gray-200 rounded-lg p-3 relative cursor-pointer hover:border-gray-300 transition-colors">
                                        <p class="text-[11px] text-gray-400 mb-1 font-semibold">Pick Up Time</p>
                                        <p class="text-sm text-navy font-medium">10:00 AM</p>
                                        <input type="time" class="absolute inset-0 opacity-0 cursor-pointer">
                                    </div>
                                    <div class="border border-gray-200 rounded-lg p-3 relative cursor-pointer hover:border-gray-300 transition-colors">
                                        <p class="text-[11px] text-gray-400 mb-1 font-semibold">Drop Off Time</p>
                                        <p class="text-sm text-navy font-medium">10:00 AM</p>
                                        <input type="time" class="absolute inset-0 opacity-0 cursor-pointer">
                                    </div>
                                </div>

                                <button class="w-full mt-4 py-3.5 bg-[#0A4C95] hover:bg-[#083B77] text-white font-semibold rounded-xl shadow-lg shadow-[#0A4C95]/20 transition-all text-sm tracking-wide active:scale-95">
                                    BOOK NOW
                                </button>
                            </div>
                        </div>

                        {{-- Owner Widget --}}
                        <div class="bg-white rounded-xl p-6 border border-gray-100 shadow-sm flex items-center gap-4">
                            <div class="w-14 h-14 rounded-lg bg-navy flex items-center justify-center text-white font-bold text-xl">
                                TS
                            </div>
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase tracking-widest font-bold mb-1">Owner</p>
                                <h4 class="text-[15px] font-bold text-navy">Travel Shravel</h4>
                                <p class="text-xs text-gray-500 mt-0.5">Member Since Nov 2023</p>
                            </div>
                        </div>
                        <button class="w-full py-3.5 bg-white hover:bg-gray-50 text-[#0A4C95] border border-[#0A4C95]/30 font-semibold rounded-xl shadow-sm transition-all text-sm tracking-wide">
                            Ask a question
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- You Might Also Like --}}
    <section class="py-24 bg-gray-50 border-t border-gray-100">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-navy mb-10 text-center">You might also like</h2>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                
                <x-car-card 
                    image="https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&q=80&w=800"
                    :featured="true"
                    type="MUV"
                    title="Toyota Innova Crysta"
                    pax="6"
                    transmission="manual"
                    bags="3"
                    doors="4"
                    price="₹6,000.00"
                    link="{{ url('/car/toyota-innova-crysta') }}"
                />

                <x-car-card 
                    image="https://images.unsplash.com/photo-1552519507-da3b142c6e3d?auto=format&fit=crop&q=80&w=800"
                    :featured="true"
                    type="Sedan"
                    title="Toyota Etios"
                    pax="4"
                    transmission="manual"
                    bags="0"
                    doors="0"
                    price="₹3,500.00"
                    link="{{ url('/car/toyota-etios') }}"
                />

            </div>
        </div>
    </section>

@endsection
