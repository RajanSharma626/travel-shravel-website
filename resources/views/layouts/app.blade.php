<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Laravel'))</title>

    <link rel="icon" type="image/png" href="/assets/img/favicons/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicons/favicon.svg" />
    <link rel="shortcut icon" href="/assets/img/favicons/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/favicons/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Travel Shravel" />
    <link rel="manifest" href="/assets/img/favicons/site.webmanifest" />

    @stack('meta')

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @stack('styles')
    {{-- Google Fonts - Poppins & Caveat Script --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,400&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap"
        rel="stylesheet">

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    {{-- Slick Slider --}}
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css" />
</head>

<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 font-sans antialiased">
    {{-- Top Ribbon Bar (Patti) --}}
    @php
        $ribbonSetting = $siteSetting ?? null;
        $ribbonPhone = !empty($ribbonSetting?->contact_phone) ? $ribbonSetting->contact_phone : '+91 9086 421 601';
        $ribbonPhoneHref = preg_replace('/[^0-9+]/', '', $ribbonPhone);
        $ribbonEmail = !empty($ribbonSetting?->contact_email) ? $ribbonSetting->contact_email : 'info@travelshravel.com';
    @endphp
    <div class="bg-gradient-to-r from-[#08182D] via-[#0A4C95] to-[#08182D] text-white text-xs sm:text-sm border-b border-white/10 relative z-[60]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-2.5 flex items-center justify-between gap-3">
            {{-- Left: Contact Info --}}
            <div class="flex items-center gap-3.5 sm:gap-5 min-w-0">
                <a href="tel:{{ $ribbonPhoneHref }}" class="inline-flex items-center gap-2 text-white/95 hover:text-sky-200 transition-colors whitespace-nowrap">
                    <i class="fa-solid fa-phone text-xs sm:text-sm text-sky-300"></i>
                    <span class="font-medium">{{ $ribbonPhone }}</span>
                </a>
                <span class="hidden sm:inline-block h-3.5 w-px bg-white/20"></span>
                <a href="mailto:{{ $ribbonEmail }}" class="hidden sm:inline-flex items-center gap-2 text-white/90 hover:text-sky-200 transition-colors truncate">
                    <i class="fa-regular fa-envelope text-xs sm:text-sm text-sky-300"></i>
                    <span>{{ $ribbonEmail }}</span>
                </a>
            </div>

            {{-- Right: Socials --}}
            <div class="flex items-center gap-3 shrink-0">
                <div class="flex items-center gap-3.5">
                    @php
                        $ribbonSocials = [
                            ['url' => $ribbonSetting?->facebook_url, 'label' => 'Facebook', 'icon' => 'fa-facebook-f', 'hideMobile' => false],
                            ['url' => $ribbonSetting?->instagram_url, 'label' => 'Instagram', 'icon' => 'fa-instagram', 'hideMobile' => false],
                            ['url' => $ribbonSetting?->linkedin_url, 'label' => 'LinkedIn', 'icon' => 'fa-linkedin-in', 'hideMobile' => false],
                            ['url' => $ribbonSetting?->youtube_url, 'label' => 'YouTube', 'icon' => 'fa-youtube', 'hideMobile' => true],
                        ];
                    @endphp
                    @foreach ($ribbonSocials as $social)
                        <a href="{{ !empty($social['url']) ? $social['url'] : '#' }}"
                           @if (!empty($social['url'])) target="_blank" rel="noopener noreferrer" @endif
                           aria-label="{{ $social['label'] }}"
                           class="{{ $social['hideMobile'] ? 'hidden sm:inline-block ' : '' }}text-white/85 hover:text-white transition-colors">
                            <i class="fa-brands {{ $social['icon'] }} text-sm sm:text-[15px]"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Modern Clean Navbar matching reference --}}
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-100 shadow-sm sticky top-0 z-50">
        <nav class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="Main navigation">
            <div class="flex items-center justify-between gap-4 py-2">
                {{-- Left: Logo & Desktop Navigation --}}
                <div class="flex items-center gap-6 xl:gap-10">
                    {{-- Logo Section --}}
                    <div class="flex flex-shrink-0 items-center">
                        <a href="{{ url('/') }}" class="flex items-center gap-2 group">
                            <img src="{{ asset('assets/img/logo-travel-shravel.png') }}" alt="Travel Shravel"
                                class="h-9 sm:h-10 w-auto object-contain transition-transform duration-300 group-hover:scale-105">
                        </a>
                    </div>

                    {{-- Desktop Navigation --}}
                    @php
                        $navLinks = [
                            ['label' => 'HOME', 'url' => url('/'), 'active' => Request::is('/')],
                            ['label' => 'FLIGHTS', 'url' => url('/flights'), 'active' => Request::is('flights')],
                            ['label' => 'HOTEL', 'url' => url('/hotel-search-layout'), 'active' => Request::is('hotel*')],
                            ['label' => 'TRAIN', 'url' => url('/train'), 'active' => Request::is('train*')],
                            ['label' => 'TOUR', 'url' => url('/tour'), 'active' => Request::is('tour*')],
                            ['label' => 'ACTIVITIES', 'url' => url('/activities'), 'active' => Request::is('activities*')],
                            ['label' => 'CAR', 'url' => url('/cars'), 'active' => Request::is('car*')],
                        ];
                        $moreLinks = [
                            ['label' => 'Bus', 'url' => url('/bus'), 'active' => Request::is('bus*')],
                            ['label' => 'Cruise', 'url' => url('/cruise'), 'active' => Request::is('cruise*')],
                            ['label' => 'Insurance', 'url' => url('/insurance'), 'active' => Request::is('insurance*')],
                            ['label' => 'Visa', 'url' => url('/visa'), 'active' => Request::is('visa*')],
                        ];
                        $moreActive = collect($moreLinks)->contains('active', true);
                    @endphp
                    <div class="hidden lg:flex lg:items-center lg:gap-x-6 xl:gap-x-7">
                        @foreach ($navLinks as $link)
                            <a href="{{ $link['url'] }}"
                                class="text-[13px] font-semibold tracking-wider transition-colors {{ $link['active'] ? 'text-[#0A4C95]' : 'text-slate-700 hover:text-[#0A4C95]' }}">
                                {{ $link['label'] }}
                            </a>
                        @endforeach

                        {{-- More Dropdown --}}
                        <div class="relative group">
                            <button type="button"
                                class="flex items-center gap-1.5 text-[13px] font-semibold tracking-wider transition-colors py-2 cursor-pointer {{ $moreActive ? 'text-[#0A4C95]' : 'text-slate-700 group-hover:text-[#0A4C95]' }}">
                                <span>MORE</span>
                                <i class="fa-solid fa-chevron-down text-[11px] text-slate-400 group-hover:text-[#0A4C95] transition-transform duration-200 group-hover:rotate-180"></i>
                            </button>
                            <div class="invisible absolute top-full left-0 w-44 opacity-0 translate-y-2 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-200 z-50 pt-2">
                                <div class="bg-white shadow-xl rounded-2xl border border-slate-100 overflow-hidden py-1.5">
                                    @foreach ($moreLinks as $subLink)
                                        <a href="{{ $subLink['url'] }}"
                                            class="block px-4 py-2.5 text-[13px] font-medium transition-colors {{ $subLink['active'] ? 'bg-slate-50 text-[#0A4C95] font-semibold' : 'text-slate-700 hover:bg-slate-50 hover:text-[#0A4C95]' }}">
                                            {{ $subLink['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Side Actions --}}
                <div class="flex items-center gap-3">
                    {{-- Auth Dropdown / Login --}}
                    @auth
                        <div class="relative">
                            <button id="profile-dropdown-btn" class="flex items-center gap-2 px-3.5 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[13px] font-semibold transition cursor-pointer">
                                <i class="fa-solid fa-circle-user text-base text-[#0A4C95]"></i>
                                <span>{{ explode(' ', trim(Auth::user()->name))[0] }}</span>
                                <i id="profile-dropdown-arrow" class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200"></i>
                            </button>
                            <div id="profile-dropdown-menu" class="invisible absolute top-full right-0 mt-2 w-44 opacity-0 translate-y-2 transition-all duration-200 z-50">
                                <div class="bg-white shadow-xl rounded-2xl border border-slate-100 overflow-hidden py-1">
                                    <a href="{{ route('profile') }}" class="block px-4 py-2.5 text-[13px] font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#0A4C95] border-b border-slate-50">
                                        <i class="fa-regular fa-user mr-2 text-slate-400"></i> My Profile
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}" class="block">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-2.5 text-[13px] font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                             <i class="fa-solid fa-arrow-right-from-bracket mr-2"></i> Logout
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ url('/login') }}"
                           class="hidden sm:inline-flex items-center gap-2 bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white text-[13px] font-semibold px-5 py-2 rounded-full shadow-sm shadow-[#0A4C95]/20 transition duration-150">
                            <i class="fa-regular fa-user text-xs"></i>
                            <span>Login</span>
                        </a>
                    @endauth

                    {{-- Mobile Hamburger --}}
                    <button type="button" id="mobile-menu-toggle-btn"
                        class="lg:hidden inline-flex items-center justify-center rounded-xl p-2 text-slate-700 hover:bg-slate-100 transition focus:outline-none"
                        aria-label="Open mobile menu">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </nav>
    </header>

    {{-- Mobile Sidebar Drawer --}}
    <div id="mobile-sidebar-container" class="fixed inset-0 z-[100] lg:hidden invisible pointer-events-none transition-all duration-300">
        <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300"></div>

        <div id="mobile-sidebar" class="fixed top-0 left-0 bottom-0 w-[320px] max-w-[85vw] bg-white text-slate-900 shadow-2xl flex flex-col z-10 -translate-x-full transition-transform duration-300 ease-in-out border-r border-slate-200">
            <div class="flex items-center justify-between px-5 h-18 border-b border-slate-100 shrink-0">
                <a href="{{ url('/') }}">
                    <img src="{{ asset('assets/img/logo-travel-shravel.png') }}" alt="Travel Shravel" class="h-9 w-auto object-contain">
                </a>
                <button type="button" id="mobile-sidebar-close-btn"
                    class="h-9 w-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition focus:outline-none"
                    aria-label="Close mobile menu">
                    <i class="fa-solid fa-xmark text-base"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto py-4 px-4 space-y-1">
                @foreach (array_merge($navLinks, array_map(fn($item) => ['label' => strtoupper($item['label']), 'url' => $item['url'], 'active' => $item['active']], $moreLinks)) as $mobileLink)
                    <a href="{{ $mobileLink['url'] }}"
                        class="flex items-center px-4 py-2.5 rounded-xl text-xs tracking-wider {{ $mobileLink['active'] ? 'bg-blue-50 text-[#0A4C95] font-bold' : 'font-semibold text-slate-700 hover:bg-slate-50' }}">
                        {{ $mobileLink['label'] }}
                    </a>
                @endforeach
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 shrink-0">
                @auth
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-slate-800">{{ Auth::user()->name }}</span>
                        <a href="{{ route('profile') }}" class="text-[11px] text-[#0A4C95] font-semibold">Profile</a>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full py-2 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold">Logout</button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ url('/login') }}" class="py-2.5 text-center bg-white border border-slate-200 text-slate-700 rounded-xl text-xs font-bold">Login</a>
                        <a href="{{ url('/register') }}" class="py-2.5 text-center bg-[#0A4C95] text-white rounded-xl text-xs font-bold">Sign Up</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    {{-- Main content --}}
    <main class="flex-1 w-full">
        @yield('content')
    </main>

    @if (!Route::is('login') && !Route::is('register') && !Route::is('password.request'))
        @if (!Route::is('profile*'))
            {{-- Recognised By Section --}}
            <section class="py-12 bg-gray-50 overflow-hidden">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 class="text-xl font-bold text-[#0A192F] mb-10 border-l-4 border-[#0A4C95] pl-4">Recognised By</h2>
    
                    <div class="logo-carousel">
                        @php
                            $partners = \App\Models\Partner::where('is_active', true)->orderBy('created_at', 'asc')->get();
                        @endphp

                        @foreach($partners as $partner)
                        <div class="px-8 outline-none">
                            <img src="{{ str_starts_with($partner->image_url, 'http') ? $partner->image_url : asset($partner->image_url) }}"
                                alt="{{ $partner->name }}"
                                class="h-10 w-auto grayscale opacity-60 hover:grayscale-0 hover:opacity-100 transition-all duration-300 mx-auto object-contain">
                        </div>
                        @endforeach
                    </div>
                </div>
            </section>
    
        @endif
    
        {{-- Modern Footer matching reference design --}}
        <footer class="bg-[#08182D] text-white pt-14 pb-8 border-t border-slate-800">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-8 lg:gap-6 pb-12 border-b border-white/10">
                    
                    {{-- Column 1: Brand & Logo --}}
                    <div class="sm:col-span-2 lg:col-span-1">
                        <a href="{{ url('/') }}" class="inline-block mb-2">
                            <img src="{{ asset('assets/img/logo-travel-shravel.png') }}" alt="Travel Shravel" class="h-10 w-auto object-contain brightness-0 invert">
                        </a>
                        <p class="font-script text-white/80 text-xl mb-3">Nothing Unexplored</p>
                        <p class="text-xs text-slate-400 leading-relaxed pr-2">
                            Complete travel solutions for Jammu & Kashmir, Ladakh, Pan India and international destinations.
                        </p>
                    </div>

                    {{-- Column 2: Destinations --}}
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">Destinations</h4>
                        <ul class="space-y-2 text-xs text-slate-400">
                            <li><a href="{{ url('/tours') }}?destination=Kashmir" class="hover:text-white transition">Kashmir</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Jammu" class="hover:text-white transition">Jammu</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Ladakh" class="hover:text-white transition">Ladakh</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Himachal" class="hover:text-white transition">Himachal</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Goa" class="hover:text-white transition">Goa</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Kerala" class="hover:text-white transition">Kerala</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Dubai" class="hover:text-white transition">Dubai</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Bali" class="hover:text-white transition">Bali</a></li>
                            <li><a href="{{ url('/tours') }}?destination=Thailand" class="hover:text-white transition">Thailand</a></li>
                            <li><a href="{{ url('/tours') }}" class="hover:text-white transition">Australia & Europe</a></li>
                        </ul>
                    </div>

                    {{-- Column 3: Travel Services --}}
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">Travel Services</h4>
                        <ul class="space-y-2 text-xs text-slate-400">
                            <li><a href="{{ url('/flights') }}" class="hover:text-white transition">Flight Booking</a></li>
                            <li><a href="{{ url('/train') }}" class="hover:text-white transition">Train Booking</a></li>
                            <li><a href="{{ url('/hotels') }}" class="hover:text-white transition">Hotel Booking</a></li>
                            <li><a href="{{ url('/cars') }}" class="hover:text-white transition">Taxi Booking</a></li>
                            <li><a href="{{ url('/tours') }}" class="hover:text-white transition">Tour Packages</a></li>
                            <li><a href="{{ url('/insurance') }}" class="hover:text-white transition">Travel Insurance</a></li>
                            <li><a href="{{ url('/visa') }}" class="hover:text-white transition">Visa Assistance</a></li>
                            <li><a href="{{ url('/cruise') }}" class="hover:text-white transition">Cruise Booking</a></li>
                            <li><a href="{{ url('/contact') }}" class="hover:text-white transition">Corporate Travel</a></li>
                            <li><a href="{{ url('/contact') }}" class="hover:text-white transition">Customised Holidays</a></li>
                        </ul>
                    </div>

                    {{-- Column 4: For Travel Partners --}}
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">For Travel Partners</h4>
                        <ul class="space-y-2 text-xs text-slate-400">
                            <li><a href="{{ url('/contact') }}?type=b2b" class="hover:text-white transition">B2B Travel Solutions</a></li>
                            <li><a href="{{ url('/tours') }}" class="hover:text-white transition">J&K B2B Packages</a></li>
                            <li><a href="{{ url('/contact') }}?type=b2b" class="hover:text-white transition">Partner With Us</a></li>
                            <li><a href="{{ url('/contact') }}?type=agent" class="hover:text-white transition">Agent Enquiry</a></li>
                        </ul>
                    </div>

                    {{-- Column 5: Company --}}
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">Company</h4>
                        <ul class="space-y-2 text-xs text-slate-400">
                            <li><a href="{{ url('/about-us') }}" class="hover:text-white transition">About Us</a></li>
                            <li><a href="{{ url('/contact') }}" class="hover:text-white transition">Contact</a></li>
                            <li><a href="{{ url('/about-us') }}" class="hover:text-white transition">Travel Blog</a></li>
                            <li><a href="{{ url('/reviews') }}" class="hover:text-white transition">Testimonials</a></li>
                            <li><a href="{{ url('/terms-conditions') }}" class="hover:text-white transition">Terms & Conditions</a></li>
                            <li><a href="{{ url('/privacy-policy') }}" class="hover:text-white transition">Privacy Policy</a></li>
                            <li><a href="{{ url('/refund-policy') }}" class="hover:text-white transition">Refund Policy</a></li>
                        </ul>
                    </div>

                </div>

                {{-- Bottom Bar --}}
                <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                    <p>© {{ date('Y') }} Travel Shravel. All Rights Reserved.</p>
                    <div class="flex items-center gap-4">
                        <span class="text-slate-500 font-medium">Follow Us:</span>
                        <a href="#" class="hover:text-white transition"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="hover:text-white transition"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="hover:text-white transition"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#" class="hover:text-white transition"><i class="fa-brands fa-x-twitter"></i></a>
                    </div>
                </div>
            </div>
        </footer>

        {{-- Scripts --}}
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof $ !== 'undefined' && $.fn.slick) {
                    $('.logo-carousel').slick({
                        slidesToShow: 5,
                        slidesToScroll: 1,
                        autoplay: true,
                        autoplaySpeed: 2000,
                        speed: 800,
                        infinite: true,
                        arrows: false,
                        dots: false,
                        pauseOnHover: true,
                        responsive: [{
                                breakpoint: 1024,
                                settings: {
                                    slidesToShow: 4
                                }
                            },
                            {
                                breakpoint: 768,
                                settings: {
                                    slidesToShow: 3
                                }
                            },
                            {
                                breakpoint: 480,
                                settings: {
                                    slidesToShow: 2
                                }
                            }
                        ]
                    });
                }

                // Profile Dropdown Toggle Logic
                (function() {
                    const btn = document.getElementById('profile-dropdown-btn');
                    const menu = document.getElementById('profile-dropdown-menu');
                    const arrow = document.getElementById('profile-dropdown-arrow');

                    if (btn && menu) {
                        btn.addEventListener('click', function(e) {
                            e.stopPropagation();
                            const isOpen = !menu.classList.contains('invisible');
                            if (isOpen) {
                                closeDropdown();
                            } else {
                                openDropdown();
                            }
                        });

                        document.addEventListener('click', function(e) {
                            if (!menu.contains(e.target) && !btn.contains(e.target)) {
                                closeDropdown();
                            }
                        });

                        function openDropdown() {
                            menu.classList.remove('invisible', 'opacity-0', 'translate-y-2');
                            menu.classList.add('opacity-100', 'translate-y-0');
                            if (arrow) arrow.classList.add('rotate-180');
                        }

                        function closeDropdown() {
                            menu.classList.add('invisible', 'opacity-0', 'translate-y-2');
                            menu.classList.remove('opacity-100', 'translate-y-0');
                            if (arrow) arrow.classList.remove('rotate-180');
                        }
                    }
                })();

                // Mobile Sidebar Drawer Logic
                (function() {
                    const openBtn = document.getElementById('mobile-menu-toggle-btn');
                    const closeBtn = document.getElementById('mobile-sidebar-close-btn');
                    const container = document.getElementById('mobile-sidebar-container');
                    const backdrop = document.getElementById('mobile-sidebar-backdrop');
                    const sidebar = document.getElementById('mobile-sidebar');

                    function openSidebar() {
                        if (!container || !sidebar || !backdrop) return;
                        container.classList.remove('invisible', 'pointer-events-none');
                        void container.offsetWidth;
                        backdrop.classList.remove('opacity-0');
                        backdrop.classList.add('opacity-100');
                        sidebar.classList.remove('-translate-x-full');
                        sidebar.classList.add('translate-x-0');
                        document.body.style.overflow = 'hidden';
                    }

                    function closeSidebar() {
                        if (!container || !sidebar || !backdrop) return;
                        backdrop.classList.remove('opacity-100');
                        backdrop.classList.add('opacity-0');
                        sidebar.classList.remove('translate-x-0');
                        sidebar.classList.add('-translate-x-full');
                        document.body.style.overflow = '';
                        setTimeout(function() {
                            container.classList.add('invisible', 'pointer-events-none');
                        }, 300);
                    }

                    if (openBtn) openBtn.addEventListener('click', openSidebar);
                    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
                    if (backdrop) backdrop.addEventListener('click', closeSidebar);

                    document.addEventListener('keydown', function(e) {
                        if (e.key === 'Escape' && container && !container.classList.contains('invisible')) {
                            closeSidebar();
                        }
                    });
                })();
            });
        </script>
    @endif
    @stack('scripts')
</body>

</html>
