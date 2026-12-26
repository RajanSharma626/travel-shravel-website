<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Portal') - Travel Shravel</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F8FAFC;
        }
        /* Custom scrollbar for premium feel */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
        @media (min-width: 768px) {
            .admin-sidebar-flyout {
                position: fixed;
                z-index: 60;
                min-width: 185px;
                margin-left: 0 !important;
                padding: 0.5rem !important;
                border-radius: 0.75rem;
                border: 1px solid rgba(51, 65, 85, 0.85);
                box-shadow: 0 20px 35px -10px rgba(15, 23, 42, 0.55);
            }
            .admin-sidebar-flyout::before {
                content: '';
                position: absolute;
                top: 0;
                bottom: 0;
                left: -14px;
                width: 14px;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="h-screen overflow-hidden">

    <!-- Main Container -->
    <div class="h-screen flex flex-col md:flex-row overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-full md:w-56 h-auto md:h-full bg-slateDark text-white flex flex-col z-30 transition-all duration-300 flex-shrink-0 overflow-y-auto">
            <!-- Sidebar Header / Logo -->
            <div class="h-[60px] shrink-0 px-4 border-b border-slate-800 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                    <img src="{{ asset('assets/img/logo-travel-shravel.png') }}" alt="Travel Shravel" class="h-6 w-auto object-contain">
                    <div>
                        <h1 class="font-extrabold text-xs tracking-tight text-white uppercase">Travel Shravel</h1>
                        <span class="text-[9px] text-slate-400 font-semibold tracking-wider uppercase block">Admin Portal</span>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-2.5 py-4 space-y-1">
                @php
                    $route = Request::route()->getName();
                @endphp
                <a href="{{ route('admin.dashboard') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ $route === 'admin.dashboard' ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-chart-line text-base {{ $route === 'admin.dashboard' ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Dashboard</span>
                </a>
                <a href="{{ route('admin.train-inquiries.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.train-inquiries') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-train text-base {{ str_starts_with($route, 'admin.train-inquiries') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Train Inquiries</span>
                </a>
                <a href="{{ route('admin.bus-inquiries.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.bus-inquiries') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-bus text-base {{ str_starts_with($route, 'admin.bus-inquiries') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Bus Inquiries</span>
                </a>
                <a href="{{ route('admin.cruise-inquiries.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.cruise-inquiries') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-ship text-base {{ str_starts_with($route, 'admin.cruise-inquiries') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Cruise Inquiries</span>
                </a>
                <a href="{{ route('admin.insurance-inquiries.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.insurance-inquiries') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-shield-heart text-base {{ str_starts_with($route, 'admin.insurance-inquiries') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Insurance Inquiries</span>
                </a>
                @php
                    $isHotelGroup = str_starts_with($route, 'admin.hotels')
                        || str_starts_with($route, 'admin.hotel-bookings')
                        || str_starts_with($route, 'admin.hotel-leads');
                    $isTourGroup = str_starts_with($route, 'admin.tours')
                        || str_starts_with($route, 'admin.tour-bookings')
                        || str_starts_with($route, 'admin.tour-inquiries')
                        || str_starts_with($route, 'admin.tour-leads');
                @endphp

                {{-- Hotels Flyout Submenu --}}
                <div class="space-y-1 relative"
                     data-submenu-container="hotels"
                     data-submenu-active="{{ $isHotelGroup ? '1' : '0' }}"
                     onmouseenter="hoverOpenAdminSubmenu('hotels')"
                     onmouseleave="hoverCloseAdminSubmenu('hotels')">
                    <button type="button" id="submenu-trigger-hotels" onclick="toggleAdminSubmenu('hotels')"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition duration-200 group cursor-pointer {{ $isHotelGroup ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <span class="flex items-center gap-2.5">
                            <i class="fa-solid fa-hotel text-base {{ $isHotelGroup ? '' : 'group-hover:scale-105 transition' }}"></i>
                            <span class="font-medium text-xs">Hotels</span>
                        </span>
                        <i id="submenu-chevron-hotels" class="fa-solid fa-chevron-right text-[10px] transition-transform duration-200"></i>
                    </button>
                    <div id="submenu-list-hotels" class="hidden admin-sidebar-flyout bg-slateDark pl-4 md:pl-2 ml-4 md:ml-0 border-l md:border border-slate-700/70 space-y-0.5">
                        <a href="{{ route('admin.hotel-bookings.index') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ str_starts_with($route, 'admin.hotel-bookings') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-calendar-check text-[11px] w-3.5 text-center"></i>
                            <span>Bookings</span>
                        </a>
                        <a href="{{ route('admin.hotels.index') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ in_array($route, ['admin.hotels.index', 'admin.hotels.create', 'admin.hotels.edit'], true) ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-list-check text-[11px] w-3.5 text-center"></i>
                            <span>Manage</span>
                        </a>
                        <a href="{{ route('admin.hotels.rooms') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ $route === 'admin.hotels.rooms' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-door-open text-[11px] w-3.5 text-center"></i>
                            <span>Rooms</span>
                        </a>
                        <a href="{{ route('admin.hotels.master-db') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ $route === 'admin.hotels.master-db' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-database text-[11px] w-3.5 text-center"></i>
                            <span>Master DB</span>
                        </a>
                        <a href="{{ route('admin.hotels.settings') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ $route === 'admin.hotels.settings' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-sliders text-[11px] w-3.5 text-center"></i>
                            <span>Setting</span>
                        </a>
                    </div>
                </div>

                {{-- Tours Flyout Submenu --}}
                <div class="space-y-1 relative"
                     data-submenu-container="tours"
                     data-submenu-active="{{ $isTourGroup ? '1' : '0' }}"
                     onmouseenter="hoverOpenAdminSubmenu('tours')"
                     onmouseleave="hoverCloseAdminSubmenu('tours')">
                    <button type="button" id="submenu-trigger-tours" onclick="toggleAdminSubmenu('tours')"
                        class="w-full flex items-center justify-between px-3 py-2 rounded-lg transition duration-200 group cursor-pointer {{ $isTourGroup ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                        <span class="flex items-center gap-2.5">
                            <i class="fa-solid fa-map-location-dot text-base {{ $isTourGroup ? '' : 'group-hover:scale-105 transition' }}"></i>
                            <span class="font-medium text-xs">Tours</span>
                        </span>
                        <i id="submenu-chevron-tours" class="fa-solid fa-chevron-right text-[10px] transition-transform duration-200"></i>
                    </button>
                    <div id="submenu-list-tours" class="hidden admin-sidebar-flyout bg-slateDark pl-4 md:pl-2 ml-4 md:ml-0 border-l md:border border-slate-700/70 space-y-0.5">
                        <a href="{{ route('admin.tour-bookings.index') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ str_starts_with($route, 'admin.tour-bookings') || str_starts_with($route, 'admin.tour-leads') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-calendar-check text-[11px] w-3.5 text-center"></i>
                            <span>Bookings</span>
                        </a>
                        <a href="{{ route('admin.tours.index') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ in_array($route, ['admin.tours.index', 'admin.tours.create', 'admin.tours.edit'], true) ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-list-check text-[11px] w-3.5 text-center"></i>
                            <span>Manage</span>
                        </a>
                        <a href="{{ route('admin.tours.master-db') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ $route === 'admin.tours.master-db' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-database text-[11px] w-3.5 text-center"></i>
                            <span>Master DB</span>
                        </a>
                        <a href="{{ route('admin.tours.settings') }}"
                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-[11px] font-medium transition {{ $route === 'admin.tours.settings' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/80' }}">
                            <i class="fa-solid fa-sliders text-[11px] w-3.5 text-center"></i>
                            <span>Setting</span>
                        </a>
                    </div>
                </div>
                <a href="{{ route('admin.activities.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.activities') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-person-hiking text-base {{ str_starts_with($route, 'admin.activities') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Activities</span>
                </a>
                <a href="{{ route('admin.cars.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.cars') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-car text-base {{ str_starts_with($route, 'admin.cars') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Cars</span>
                </a>
                <a href="{{ route('admin.faqs.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.faqs') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-circle-question text-base {{ str_starts_with($route, 'admin.faqs') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">FAQs</span>
                </a>
                <a href="{{ route('admin.partners.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.partners') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-handshake text-base {{ str_starts_with($route, 'admin.partners') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Partners</span>
                </a>
                <a href="{{ route('admin.destinations.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.destinations') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-location-dot text-base {{ str_starts_with($route, 'admin.destinations') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Destinations</span>
                </a>
                <a href="{{ route('admin.master-data.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.master-data') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-database text-base {{ str_starts_with($route, 'admin.master-data') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Master Data</span>
                </a>
                <a href="{{ route('admin.settings') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ str_starts_with($route, 'admin.settings') ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-gear text-base {{ str_starts_with($route, 'admin.settings') ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Settings</span>
                </a>
                <a href="{{ route('admin.users') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition duration-200 group {{ $route === 'admin.users' ? 'bg-primary text-white shadow-md shadow-primary/20' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-users text-base {{ $route === 'admin.users' ? '' : 'group-hover:scale-105 transition' }}"></i>
                    <span class="font-medium text-xs">Users</span>
                </a>
                <a href="/" target="_blank"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white transition duration-200">
                    <i class="fa-solid fa-globe text-base"></i>
                    <span class="font-medium text-xs">Go to Site</span>
                </a>
            </nav>

            <!-- Sidebar Footer / Admin Session Profile -->
            <div class="p-3 border-t border-slate-800 bg-slate-900/50">
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-primary to-secondary flex items-center justify-center font-bold text-white text-xs shadow-sm">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}
                    </div>
                    <div class="overflow-hidden">
                        <p class="font-semibold text-xs truncate">{{ Auth::user()->name ?? 'Administrator' }}</p>
                        <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email ?? 'admin@travel.com' }}</p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" 
                      data-confirm="Are you sure you want to log out of the admin panel?" 
                      data-confirm-title="Confirm Logout" 
                      data-confirm-btn="Yes, Log Out" 
                      data-confirm-type="warning"
                      data-confirm-warning="Your active session will be ended.">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-1.5 py-1.5 px-3 bg-slate-800 hover:bg-rose-900/40 hover:text-rose-400 text-slate-300 rounded-lg transition duration-200 font-medium text-[10px]">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Body Panel -->
        <main class="flex-1 flex flex-col min-w-0 h-full overflow-y-auto">
            <!-- Top Navbar -->
            <header class="h-[60px] shrink-0 bg-white border-b border-slate-200 px-4 flex items-center justify-between sticky top-0 z-20">
                <div class="flex items-center gap-3">
                    <h2 class="text-base font-bold text-slate-800">@yield('page_title', 'Overview')</h2>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Date badge -->
                    <div class="hidden sm:flex items-center gap-1.5 px-2 py-1 bg-slate-100 text-slate-600 rounded-md text-[10px] font-semibold">
                        <i class="fa-regular fa-calendar-days"></i>
                        <span>{{ date('F j, Y') }}</span>
                    </div>

                    <!-- Profile Dropdown -->
                    <div class="flex items-center gap-2">
                        <div class="text-right hidden sm:block">
                            <span class="block text-xs font-semibold text-slate-800">{{ Auth::user()->name }}</span>
                            <span class="block text-[9px] font-bold text-primary uppercase tracking-wider">Admin Access</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <div class="flex-1 p-4 md:p-5">
                <!-- Notifications/Alerts -->
                @if (session('success'))
                    <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg flex items-center gap-2.5 shadow-sm animate-fade-in">
                        <i class="fa-solid fa-circle-check text-emerald-500 text-base"></i>
                        <p class="text-xs font-medium">{{ session('success') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg flex items-center gap-2.5 shadow-sm animate-fade-in">
                        <i class="fa-solid fa-circle-xmark text-rose-500 text-base"></i>
                        <p class="text-xs font-medium">{{ session('error') }}</p>
                    </div>
                @endif

                @yield('content')
            </div>

            <!-- Footer -->
            <footer class="bg-white border-t border-slate-200 py-2.5 px-4 text-center text-slate-400 text-[10px] font-medium">
                &copy; {{ date('Y') }} Travel Shravel. All rights reserved. Secure Portal.
            </footer>
        </main>
    </div>

    <!-- Reusable Custom Confirmation Modal -->
    @include('admin.partials.confirm-modal')

    <script>
        (function() {
            const closeTimers = {};
            const openTimers = {};
            const submenuOpen = {};

            function isDesktopViewport() {
                return window.innerWidth >= 768;
            }

            function clearGroupTimers(group) {
                if (openTimers[group]) {
                    clearTimeout(openTimers[group]);
                    openTimers[group] = null;
                }
                if (closeTimers[group]) {
                    clearTimeout(closeTimers[group]);
                    closeTimers[group] = null;
                }
            }

            function closeAllOtherSubmenus(activeGroup) {
                document.querySelectorAll('[data-submenu-container]').forEach(function(container) {
                    const g = container.getAttribute('data-submenu-container');
                    if (g && g !== activeGroup) {
                        clearGroupTimers(g);
                        submenuOpen[g] = false;
                        renderAdminSubmenu(g, false);
                    }
                });
            }

            function positionFlyoutSubmenu(group) {
                const list = document.getElementById('submenu-list-' + group);
                const trigger = document.getElementById('submenu-trigger-' + group);
                if (!list || !trigger) return;

                if (!isDesktopViewport()) {
                    list.style.left = '';
                    list.style.top = '';
                    return;
                }

                const triggerRect = trigger.getBoundingClientRect();
                const aside = trigger.closest('aside');
                const asideRect = aside ? aside.getBoundingClientRect() : triggerRect;
                const flyoutHeight = list.offsetHeight || 160;
                const maxTop = Math.max(8, window.innerHeight - flyoutHeight - 8);
                const top = Math.min(Math.max(8, triggerRect.top), maxTop);

                list.style.left = (asideRect.right + 6) + 'px';
                list.style.top = top + 'px';
            }

            function renderAdminSubmenu(group, isOpen) {
                const list = document.getElementById('submenu-list-' + group);
                const chevron = document.getElementById('submenu-chevron-' + group);
                if (!list) return;

                if (isOpen) {
                    closeAllOtherSubmenus(group);
                    list.style.visibility = 'hidden';
                    list.classList.remove('hidden');
                    list.classList.add('block');
                    positionFlyoutSubmenu(group);
                    list.style.visibility = '';
                } else {
                    list.classList.add('hidden');
                    list.classList.remove('block');
                }

                if (chevron) chevron.classList.toggle('translate-x-0.5', isOpen);
            }

            window.hoverOpenAdminSubmenu = function(group) {
                if (!isDesktopViewport()) return;
                if (closeTimers[group]) {
                    clearTimeout(closeTimers[group]);
                    closeTimers[group] = null;
                }
                if (submenuOpen[group]) return;

                if (openTimers[group]) clearTimeout(openTimers[group]);
                openTimers[group] = setTimeout(function() {
                    openTimers[group] = null;
                    submenuOpen[group] = true;
                    renderAdminSubmenu(group, true);
                }, 80);
            };

            window.hoverCloseAdminSubmenu = function(group) {
                if (!isDesktopViewport()) return;
                if (openTimers[group]) {
                    clearTimeout(openTimers[group]);
                    openTimers[group] = null;
                }
                if (!submenuOpen[group]) return;

                if (closeTimers[group]) clearTimeout(closeTimers[group]);
                closeTimers[group] = setTimeout(function() {
                    closeTimers[group] = null;
                    submenuOpen[group] = false;
                    renderAdminSubmenu(group, false);
                }, 130);
            };

            window.toggleAdminSubmenu = function(group) {
                clearGroupTimers(group);
                const next = !submenuOpen[group];
                submenuOpen[group] = next;
                renderAdminSubmenu(group, next);
            };

            document.addEventListener('click', function(e) {
                if (!e.target.closest('[data-submenu-container]')) {
                    closeAllOtherSubmenus(null);
                }
            });

            window.addEventListener('resize', function() {
                Object.keys(submenuOpen).forEach(function(g) {
                    if (submenuOpen[g]) positionFlyoutSubmenu(g);
                });
            });

            const asideEl = document.querySelector('aside');
            if (asideEl) {
                asideEl.addEventListener('scroll', function() {
                    Object.keys(submenuOpen).forEach(function(g) {
                        if (submenuOpen[g]) positionFlyoutSubmenu(g);
                    });
                });
            }
        })();

        window.syncAdminTabQueryParam = function(tabKey) {
            if (!tabKey) return;
            try {
                const url = new URL(window.location.href);
                if (url.searchParams.get('tab') !== tabKey) {
                    url.searchParams.set('tab', tabKey);
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (e) {}
        };
    </script>

    @stack('scripts')
</body>
</html>
