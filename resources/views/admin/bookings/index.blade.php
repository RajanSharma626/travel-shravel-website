@extends('admin.layout')

@php
    $isHotels = $module === 'hotels';
    $singularTitle = $isHotels ? 'Hotel' : 'Tour';
    $pluralTitle = $isHotels ? 'Hotels' : 'Tours';
    $baseRoute = $isHotels ? route('admin.hotel-bookings.index') : route('admin.tour-bookings.index');
    $storeRoute = $isHotels ? route('admin.hotel-bookings.store') : route('admin.tour-bookings.store');
    $statusRoutePrefix = $isHotels ? 'admin.hotel-bookings.status' : 'admin.tour-bookings.status';
    $destroyRoutePrefix = $isHotels ? 'admin.hotel-bookings.destroy' : 'admin.tour-bookings.destroy';
    $inquiryStatusRoutePrefix = $isHotels ? 'admin.hotel-leads.status' : 'admin.tour-inquiries.status';
    $inquiryDestroyRoutePrefix = $isHotels ? 'admin.hotel-leads.destroy' : 'admin.tour-inquiries.destroy';
    $defaultTaxPercent = (float) ($moduleSettings['tax_percent'] ?? ($isHotels ? 18 : 0));
    $hotelTaxSlabs = $isHotels ? ($moduleSettings['tax_slabs'] ?? []) : [];
@endphp

@section('title', "{$pluralTitle} Bookings & Leads")
@section('page_title', "{$pluralTitle} — Bookings & Leads")

@section('content')
<div class="space-y-4">
    {{-- KPI Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Actual Bookings</p>
                <p class="text-xl font-bold text-slate-800 mt-1">{{ $stats['total_bookings'] }}</p>
            </div>
            <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center">
                <i class="fa-solid fa-calendar-check text-sm"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Confirmed</p>
                <p class="text-xl font-bold text-emerald-600 mt-1">{{ $stats['confirmed_bookings'] }}</p>
            </div>
            <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                <i class="fa-solid fa-circle-check text-sm"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pending</p>
                <p class="text-xl font-bold text-amber-600 mt-1">{{ $stats['pending_bookings'] }}</p>
            </div>
            <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center">
                <i class="fa-solid fa-clock text-sm"></i>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Leads</p>
                <p class="text-xl font-bold text-indigo-600 mt-1">{{ $stats['total_leads'] }}</p>
            </div>
            <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                <i class="fa-solid fa-user-plus text-sm"></i>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
            <p class="font-bold mb-1">Please fix the following errors:</p>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        {{-- Top Tabs & Add Booking Button --}}
        <div class="border-b border-slate-200 px-5 pt-4 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div class="flex items-end gap-1" role="tablist">
                <button type="button"
                    onclick="switchBookingModuleTab('bookings')"
                    data-booking-tab="bookings"
                    class="booking-tab-btn px-4 py-2.5 text-xs rounded-t-lg -mb-px whitespace-nowrap transition flex items-center gap-2 border-b-2 cursor-pointer {{ $activeTab === 'bookings' ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'border-transparent text-slate-500 font-semibold hover:text-slate-700' }}">
                    <i class="fa-solid fa-ticket text-[11px]"></i>
                    <span>Bookings</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $activeTab === 'bookings' ? 'bg-blue-50 text-primary' : 'bg-slate-100 text-slate-500' }}">
                        {{ $stats['total_bookings'] }}
                    </span>
                </button>
                <button type="button"
                    onclick="switchBookingModuleTab('leads')"
                    data-booking-tab="leads"
                    class="booking-tab-btn px-4 py-2.5 text-xs rounded-t-lg -mb-px whitespace-nowrap transition flex items-center gap-2 border-b-2 cursor-pointer {{ $activeTab === 'leads' ? 'bg-white text-primary font-bold border-b-primary border-x border-t border-x-slate-200 border-t-slate-200 shadow-sm' : 'border-transparent text-slate-500 font-semibold hover:text-slate-700' }}">
                    <i class="fa-solid fa-user-tag text-[11px]"></i>
                    <span>Leads</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold {{ $activeTab === 'leads' ? 'bg-blue-50 text-primary' : 'bg-slate-100 text-slate-500' }}">
                        {{ $stats['total_leads'] }}
                    </span>
                </button>
            </div>

            <div class="pb-3 flex items-center gap-2">
                <button type="button" onclick="openAddBookingModal()"
                    class="py-2 px-4 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-plus text-[11px]"></i> Add {{ $singularTitle }} Booking
                </button>
            </div>
        </div>

        {{-- Search & Filter Bar --}}
        <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80">
            <form action="{{ $baseRoute }}" method="GET" class="flex flex-col md:flex-row items-stretch md:items-center gap-2.5">
                <input type="hidden" name="tab" id="booking-search-tab-input" value="{{ $activeTab }}">
                <div class="relative flex-1 max-w-md">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Search code, customer, email, phone, or {{ strtolower($singularTitle) }}..."
                        class="w-full pl-9 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>
                <select name="status" class="pl-3 pr-8 py-1.5 bg-white border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    <option value="">All Booking Statuses</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="confirmed" {{ $statusFilter === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="cancelled" {{ $statusFilter === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
                <button type="submit" class="py-1.5 px-4 bg-primary text-white rounded-lg text-xs font-semibold hover:bg-blue-700 transition cursor-pointer">
                    Filter
                </button>
                @if($search !== '' || $statusFilter !== '')
                    <a href="{{ $baseRoute }}?tab={{ $activeTab }}" class="py-1.5 px-3 bg-slate-200/70 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-200 transition text-center">
                        Clear
                    </a>
                @endif
            </form>
        </div>

        {{-- TAB 1: ACTUAL BOOKINGS --}}
        <div data-booking-panel="bookings" class="booking-tab-panel {{ $activeTab === 'bookings' ? '' : 'hidden' }}">
            @if($bookings->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-3">Booking Code</th>
                                <th class="px-4 py-3">Customer</th>
                                <th class="px-4 py-3">{{ $singularTitle }} Details</th>
                                <th class="px-4 py-3">Dates &amp; Guests</th>
                                <th class="px-4 py-3">Amount</th>
                                <th class="px-4 py-3">Source</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($bookings as $booking)
                                @php
                                    $itemTitle = $isHotels ? ($booking->hotel->name ?? 'Deleted Hotel') : ($booking->tour->title ?? 'Deleted Tour');
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition align-top">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <p class="font-bold text-slate-800">{{ $booking->booking_code }}</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $booking->created_at?->format('d M Y, h:i A') }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-800">{{ $booking->customer_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $booking->customer_email }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $booking->customer_phone }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-800">{{ $itemTitle }}</p>
                                        @if($isHotels && $booking->room_type)
                                            <p class="text-[11px] text-primary font-medium mt-0.5">{{ $booking->room_type }} ({{ $booking->rooms }} {{ Str::plural('room', $booking->rooms) }})</p>
                                        @elseif(!$isHotels && $booking->room_type)
                                            <p class="text-[11px] text-primary font-medium mt-0.5">Package: {{ $booking->room_type }}</p>
                                        @endif
                                        @if($booking->notes)
                                            <p class="text-[10px] text-slate-400 mt-1 line-clamp-2 max-w-[220px]" title="{{ $booking->notes }}">{{ $booking->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <p class="font-medium text-slate-700">
                                            {{ $booking->check_in_date?->format('d M Y') ?? '—' }}
                                            @if($isHotels && $booking->check_out_date)
                                                <span class="text-slate-400 mx-1">&rarr;</span>
                                                {{ $booking->check_out_date->format('d M Y') }}
                                            @endif
                                        </p>
                                        <p class="text-[10px] text-slate-500 mt-0.5">
                                            A: {{ $booking->adults }}
                                            @if($booking->children_6_11 > 0) &middot; C(6-11): {{ $booking->children_6_11 }} @endif
                                            @if($booking->children_2_5 > 0) &middot; C(2-5): {{ $booking->children_2_5 }} @endif
                                            @if($booking->infants > 0) &middot; Inf: {{ $booking->infants }} @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <p class="font-bold text-slate-800">₹{{ number_format((float) $booking->total_amount, 2) }}</p>
                                        @if((float) $booking->tax_amount > 0)
                                            <p class="text-[10px] text-slate-400">Sub: ₹{{ number_format((float) $booking->subtotal, 0) }} + Tax: ₹{{ number_format((float) $booking->tax_amount, 0) }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if($booking->source === 'admin')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Admin</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">Website</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <form action="{{ route($statusRoutePrefix, $booking->id) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" onchange="this.form.submit()"
                                                class="pl-2.5 pr-7 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary {{ $booking->status === 'confirmed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($booking->status === 'cancelled' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200') }}">
                                                <option value="pending" {{ $booking->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="confirmed" {{ $booking->status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                                <option value="cancelled" {{ $booking->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <form action="{{ route($destroyRoutePrefix, $booking->id) }}" method="POST" class="inline-block"
                                              data-confirm="Delete booking {{ $booking->booking_code }}?"
                                              data-confirm-title="Delete Booking"
                                              data-confirm-btn="Yes, Delete"
                                              data-confirm-type="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-7 h-7 bg-rose-50 hover:bg-rose-600 hover:text-white rounded inline-flex items-center justify-center text-rose-600 transition border border-rose-100 cursor-pointer" title="Delete Booking">
                                                <i class="fa-solid fa-trash-can text-[10px]"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($bookings->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $bookings->appends(['tab' => 'bookings'])->links() }}
                    </div>
                @endif
            @else
                <div class="p-12 text-center text-slate-400">
                    <i class="fa-solid fa-calendar-xmark text-3xl text-slate-300 mb-2 block"></i>
                    <p class="text-xs font-semibold text-slate-500">No {{ strtolower($singularTitle) }} bookings found yet.</p>
                    <p class="text-[11px] text-slate-400 mt-1">Website reservations and admin-created bookings appear here.</p>
                </div>
            @endif
        </div>

        {{-- TAB 2: LEADS (Inquiries + Tour Brochure Leads) --}}
        <div data-booking-panel="leads" class="booking-tab-panel space-y-6 p-5 {{ $activeTab === 'leads' ? '' : 'hidden' }}">
            {{-- Section A: Website Inquiry Leads --}}
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">{{ $singularTitle }} Inquiry Leads ({{ $inquiries->total() }})</h3>
                </div>
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    @if($inquiries->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                        <th class="px-4 py-3">Lead Contact</th>
                                        <th class="px-4 py-3">{{ $singularTitle }}</th>
                                        <th class="px-4 py-3">Message / Requirements</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Submitted</th>
                                        <th class="px-4 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    @foreach($inquiries as $inq)
                                        @php
                                            $targetName = $isHotels ? ($inq->hotel->name ?? 'Deleted Hotel') : ($inq->tour->title ?? 'Deleted Tour');
                                        @endphp
                                        <tr class="hover:bg-slate-50/70 transition align-top">
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-slate-800">{{ $inq->name }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $inq->email }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $inq->phone }}</p>
                                            </td>
                                            <td class="px-4 py-3 font-medium text-slate-700">{{ $targetName }}</td>
                                            <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $inq->message ?: '—' }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <form action="{{ route($inquiryStatusRoutePrefix, $inq->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="status" onchange="this.form.submit()"
                                                        class="pl-2.5 pr-7 py-1 rounded-lg text-[11px] font-semibold border cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary {{ $inq->status === 'converted' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($inq->status === 'contacted' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200') }}">
                                                        <option value="new" {{ $inq->status === 'new' ? 'selected' : '' }}>New</option>
                                                        <option value="contacted" {{ $inq->status === 'contacted' ? 'selected' : '' }}>Contacted</option>
                                                        <option value="converted" {{ $inq->status === 'converted' ? 'selected' : '' }}>Converted</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td class="px-4 py-3 text-slate-500 text-[11px] whitespace-nowrap">{{ $inq->created_at?->format('d M Y, h:i A') }}</td>
                                            <td class="px-4 py-3 text-right">
                                                <form action="{{ route($inquiryDestroyRoutePrefix, $inq->id) }}" method="POST" class="inline-block"
                                                      data-confirm="Delete this inquiry lead?"
                                                      data-confirm-title="Delete Lead"
                                                      data-confirm-btn="Yes, Delete"
                                                      data-confirm-type="danger">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-7 h-7 bg-rose-50 hover:bg-rose-600 hover:text-white rounded inline-flex items-center justify-center text-rose-600 transition border border-rose-100 cursor-pointer" title="Delete Lead">
                                                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($inquiries->hasPages())
                            <div class="px-4 py-3 border-t border-slate-100">
                                {{ $inquiries->appends(['tab' => 'leads'])->links() }}
                            </div>
                        @endif
                    @else
                        <div class="p-8 text-center text-slate-400">
                            <p class="text-xs font-semibold text-slate-500">No {{ strtolower($singularTitle) }} inquiry leads yet.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Section B (Tours only): Brochure PDF Download Leads --}}
            @if(!$isHotels)
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Tour Brochure PDF Leads ({{ $brochureLeads->total() }})</h3>
                    </div>
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        @if($brochureLeads->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                            <th class="px-4 py-3">Lead</th>
                                            <th class="px-4 py-3">Tour Package</th>
                                            <th class="px-4 py-3">Email OTP</th>
                                            <th class="px-4 py-3">Phone OTP</th>
                                            <th class="px-4 py-3">Downloads</th>
                                            <th class="px-4 py-3">Submitted</th>
                                            <th class="px-4 py-3 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-xs">
                                        @foreach($brochureLeads as $lead)
                                            <tr class="hover:bg-slate-50/70 transition">
                                                <td class="px-4 py-3">
                                                    <p class="font-bold text-slate-800">{{ $lead->name }}</p>
                                                    <p class="text-[11px] text-slate-500">{{ $lead->email }}</p>
                                                    <p class="text-[11px] text-slate-500">{{ $lead->phone }}</p>
                                                </td>
                                                <td class="px-4 py-3 font-medium text-slate-700">{{ $lead->tour->title ?? 'Deleted Tour' }}</td>
                                                <td class="px-4 py-3">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $lead->email_verified_at ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                        {{ $lead->email_verified_at ? 'Verified' : 'Pending' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $lead->phone_verified_at ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                        {{ $lead->phone_verified_at ? 'Verified' : 'Pending' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 font-semibold text-slate-700">{{ $lead->download_count }}</td>
                                                <td class="px-4 py-3 text-slate-500 text-[11px]">{{ $lead->created_at?->format('d M Y, h:i A') }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <form action="{{ route('admin.tour-leads.destroy', $lead->id) }}" method="POST" class="inline-block"
                                                          data-confirm="Delete this tour brochure lead?"
                                                          data-confirm-title="Delete Brochure Lead"
                                                          data-confirm-btn="Yes, Delete"
                                                          data-confirm-type="danger">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="redirect_to" value="tour-bookings">
                                                        <button type="submit" class="w-7 h-7 bg-rose-50 hover:bg-rose-600 hover:text-white rounded inline-flex items-center justify-center text-rose-600 transition border border-rose-100 cursor-pointer" title="Delete Lead">
                                                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if($brochureLeads->hasPages())
                                <div class="px-4 py-3 border-t border-slate-100">
                                    {{ $brochureLeads->appends(['tab' => 'leads'])->links() }}
                                </div>
                            @endif
                        @else
                            <div class="p-8 text-center text-slate-400">
                                <p class="text-xs font-semibold text-slate-500">No tour brochure download leads yet.</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Add Booking Modal --}}
<div id="add-booking-modal" class="hidden fixed inset-0 z-[1000] bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) closeAddBookingModal()">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Add {{ $singularTitle }} Booking</h3>
                <p class="text-[11px] text-slate-400">Create a confirmed or pending {{ strtolower($singularTitle) }} booking directly from the admin panel.</p>
            </div>
            <button type="button" onclick="closeAddBookingModal()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <form action="{{ $storeRoute }}" method="POST" class="p-5 space-y-4 overflow-y-auto">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div class="{{ $isHotels ? '' : 'sm:col-span-2' }}">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Select {{ $singularTitle }} <span class="text-rose-500">*</span></label>
                    <select name="item_id" id="admin-booking-item" required onchange="onAdminBookingItemChange()"
                        class="w-full pl-3 pr-8 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">Choose {{ strtolower($singularTitle) }}...</option>
                        @foreach($items as $item)
                            @php
                                $itemLabel = $isHotels ? $item->name : $item->title;
                                $basePrice = (float) $item->price;
                            @endphp
                            <option value="{{ $item->id }}" {{ old('item_id') == $item->id ? 'selected' : '' }}>
                                {{ $itemLabel }} (₹{{ number_format($basePrice, 0) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($isHotels)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Room Type</label>
                        <select name="room_type" id="admin-booking-room-type" onchange="recalcAdminBookingAmount()"
                            class="w-full pl-3 pr-8 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="Standard Room">Standard Room</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name') }}" required placeholder="e.g. Aarav Verma"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-rose-500">*</span></label>
                    <input type="email" name="customer_email" value="{{ old('customer_email') }}" required placeholder="customer@example.com"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number <span class="text-rose-500">*</span></label>
                    <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" required placeholder="+91 9876543210"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $isHotels ? 'Check-in Date' : 'Travel Date' }} <span class="text-rose-500">*</span></label>
                    <input type="date" name="check_in_date" id="admin-booking-checkin" value="{{ old('check_in_date', date('Y-m-d')) }}" required onchange="recalcAdminBookingAmount()"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                @if($isHotels)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Check-out Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="check_out_date" id="admin-booking-checkout" value="{{ old('check_out_date', date('Y-m-d', strtotime('+1 day'))) }}" required onchange="recalcAdminBookingAmount()"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Rooms <span class="text-rose-500">*</span></label>
                        <input type="number" name="rooms" id="admin-booking-rooms" min="1" max="50" value="{{ old('rooms', 1) }}" required oninput="recalcAdminBookingAmount()"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Booking Status</label>
                        <select name="status" class="w-full pl-3 pr-8 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                            <option value="confirmed" {{ old('status', 'confirmed') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Adults (12+ y)</label>
                    <input type="number" name="adults" id="admin-booking-adults" min="1" value="{{ old('adults', 2) }}" required oninput="recalcAdminBookingAmount()"
                        class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Children (6-11y)</label>
                    <input type="number" name="children_6_11" id="admin-booking-c611" min="0" value="{{ old('children_6_11', 0) }}" oninput="recalcAdminBookingAmount()"
                        class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Children (2-5y)</label>
                    <input type="number" name="children_2_5" id="admin-booking-c25" min="0" value="{{ old('children_2_5', 0) }}" oninput="recalcAdminBookingAmount()"
                        class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Infants (&lt;2y)</label>
                    <input type="number" name="infants" id="admin-booking-infants" min="0" value="{{ old('infants', 0) }}" oninput="recalcAdminBookingAmount()"
                        class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Subtotal (₹)</label>
                    <input type="number" step="0.01" min="0" name="subtotal" id="admin-booking-subtotal" value="{{ old('subtotal') }}" oninput="syncAdminBookingTotalFromInputs()"
                        class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label id="admin-booking-tax-label" class="block text-[11px] font-semibold text-slate-600 mb-1">Tax ({{ $defaultTaxPercent }}%) (₹)</label>
                    <input type="number" step="0.01" min="0" name="tax_amount" id="admin-booking-tax" value="{{ old('tax_amount') }}" oninput="syncAdminBookingTotalFromInputs()"
                        class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Total Payable (₹)</label>
                    <div id="admin-booking-total-display" class="px-3 py-1.5 bg-blue-50 text-primary border border-blue-200 rounded-lg text-xs font-bold">₹0.00</div>
                </div>
            </div>

            @if($isHotels)
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Booking Status</label>
                    <select name="status" class="w-full pl-3 pr-8 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="confirmed" {{ old('status', 'confirmed') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Internal / Customer Notes</label>
                <textarea name="notes" rows="2" placeholder="Special requests, pickup details, payment reference..."
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">{{ old('notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeAddBookingModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition cursor-pointer">Create Booking</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
@php
    $bookingItemsData = $items->mapWithKeys(function ($item) use ($isHotels) {
        return [
            $item->id => [
                'price' => (float) $item->price,
                'pricing_settings' => is_array($item->pricing_settings) ? $item->pricing_settings : [],
                'room_types' => $isHotels && is_array($item->room_types)
                    ? \App\Models\MasterDataItem::resolveHotelRooms($item->room_types)
                    : [],
            ],
        ];
    })->toArray();
@endphp
<script>
    const bookingModule = @json($module);
    const defaultTaxPercent = {{ $defaultTaxPercent }};
    const hotelTaxSlabs = @json($hotelTaxSlabs);
    const bookingItemsMap = @json($bookingItemsData);

    function resolveAdminTaxPercent(roomNightRate) {
        if (bookingModule !== 'hotels' || !Array.isArray(hotelTaxSlabs) || hotelTaxSlabs.length === 0) {
            return defaultTaxPercent;
        }
        const rate = Math.max(0, Math.round((parseFloat(roomNightRate) || 0) * 100) / 100);
        for (let i = 0; i < hotelTaxSlabs.length; i++) {
            const minRate = parseFloat(hotelTaxSlabs[i].min_rate ?? 0) || 0;
            const maxRaw = hotelTaxSlabs[i].max_rate;
            const maxRate = (maxRaw === null || maxRaw === undefined || maxRaw === '') ? null : parseFloat(maxRaw);
            if (rate >= minRate && (maxRate === null || rate <= maxRate)) {
                return parseFloat(hotelTaxSlabs[i].tax_percent ?? defaultTaxPercent) || 0;
            }
        }
        for (let i = 0; i < hotelTaxSlabs.length - 1; i++) {
            const currMaxRaw = hotelTaxSlabs[i].max_rate;
            const currMax = (currMaxRaw === null || currMaxRaw === undefined || currMaxRaw === '') ? null : parseFloat(currMaxRaw);
            const nextMin = parseFloat(hotelTaxSlabs[i + 1].min_rate ?? 0) || 0;
            if (currMax !== null && rate > currMax && rate < nextMin) {
                return parseFloat(hotelTaxSlabs[i + 1].tax_percent ?? defaultTaxPercent) || 0;
            }
        }
        return defaultTaxPercent;
    }

    const bookingTabActiveClasses = ['bg-white', 'text-primary', 'font-bold', 'border-b-primary', 'border-x', 'border-t', 'border-x-slate-200', 'border-t-slate-200', 'shadow-sm'];
    const bookingTabInactiveClasses = ['border-transparent', 'text-slate-500', 'font-semibold', 'hover:text-slate-700'];

    function switchBookingModuleTab(tabKey) {
        document.querySelectorAll('.booking-tab-btn').forEach(btn => {
            const active = btn.getAttribute('data-booking-tab') === tabKey;
            btn.classList.remove(...bookingTabActiveClasses, ...bookingTabInactiveClasses);
            btn.classList.add(...(active ? bookingTabActiveClasses : bookingTabInactiveClasses));
        });
        document.querySelectorAll('.booking-tab-panel').forEach(panel => {
            panel.classList.toggle('hidden', panel.getAttribute('data-booking-panel') !== tabKey);
        });
        const searchTabInput = document.getElementById('booking-search-tab-input');
        if (searchTabInput) searchTabInput.value = tabKey;
        if (typeof window.syncAdminTabQueryParam === 'function') {
            window.syncAdminTabQueryParam(tabKey);
        }
    }

    function openAddBookingModal() {
        document.getElementById('add-booking-modal')?.classList.remove('hidden');
        onAdminBookingItemChange();
    }

    function closeAddBookingModal() {
        document.getElementById('add-booking-modal')?.classList.add('hidden');
    }

    function onAdminBookingItemChange() {
        const itemId = document.getElementById('admin-booking-item')?.value;
        const item = itemId ? bookingItemsMap[itemId] : null;
        const roomSelect = document.getElementById('admin-booking-room-type');

        if (roomSelect) {
            roomSelect.innerHTML = '<option value="Standard Room">Standard Room</option>';
            if (item && Array.isArray(item.room_types)) {
                item.room_types.forEach(rt => {
                    const label = (rt.title || rt.name || '').trim();
                    if (!label) return;
                    const opt = document.createElement('option');
                    opt.value = label;
                    const priceTxt = rt.price ? ` (₹${parseFloat(rt.price).toLocaleString('en-IN')})` : '';
                    opt.textContent = label + priceTxt;
                    roomSelect.appendChild(opt);
                });
            }
        }

        recalcAdminBookingAmount();
    }

    function recalcAdminBookingAmount() {
        const itemId = document.getElementById('admin-booking-item')?.value;
        const item = itemId ? bookingItemsMap[itemId] : null;
        if (!item) {
            syncAdminBookingTotalFromInputs();
            return;
        }

        const pricing = item.pricing_settings || {};
        const priceType = pricing.price_type === 'fixed' ? 'fixed' : 'by_person';
        const adults = parseInt(document.getElementById('admin-booking-adults')?.value || '1', 10) || 0;
        const c25 = parseInt(document.getElementById('admin-booking-c25')?.value || '0', 10) || 0;
        const c611 = parseInt(document.getElementById('admin-booking-c611')?.value || '0', 10) || 0;
        const infants = parseInt(document.getElementById('admin-booking-infants')?.value || '0', 10) || 0;

        let subtotal = 0;
        let applicableTaxPercent = defaultTaxPercent;

        if (bookingModule === 'hotels') {
            const cinVal = document.getElementById('admin-booking-checkin')?.value;
            const coutVal = document.getElementById('admin-booking-checkout')?.value;
            let nights = 1;
            if (cinVal && coutVal) {
                const diff = (new Date(coutVal) - new Date(cinVal)) / 86400000;
                if (diff >= 1) nights = Math.round(diff);
            }
            const rooms = parseInt(document.getElementById('admin-booking-rooms')?.value || '1', 10) || 1;
            const selectedRoom = document.getElementById('admin-booking-room-type')?.value || '';
            let roomRate = item.price;
            let customMatched = false;

            if (selectedRoom && Array.isArray(item.room_types)) {
                const match = item.room_types.find(rt => ((rt.title || rt.name || '').trim().toLowerCase() === selectedRoom.trim().toLowerCase()));
                if (match && match.price) {
                    roomRate = parseFloat(match.price);
                    customMatched = true;
                }
            }

            if (priceType === 'by_person' && !customMatched) {
                const aRate = parseFloat(pricing.adult_price ?? item.price) || item.price;
                const c1Rate = parseFloat(pricing.child_2_5_price ?? pricing.child_price ?? 0) || 0;
                const c2Rate = parseFloat(pricing.child_6_11_price ?? pricing.child_price ?? 0) || 0;
                const iRate = parseFloat(pricing.infant_price ?? 0) || 0;
                const perNightSub = (adults * aRate) + (c25 * c1Rate) + (c611 * c2Rate) + (infants * iRate);
                subtotal = nights * perNightSub;
                applicableTaxPercent = resolveAdminTaxPercent(perNightSub / Math.max(1, rooms));
            } else {
                const fixedRate = !customMatched && pricing.fixed_price ? parseFloat(pricing.fixed_price) : roomRate;
                subtotal = fixedRate * nights * rooms;
                applicableTaxPercent = resolveAdminTaxPercent(fixedRate);
            }
        } else {
            if (priceType === 'fixed') {
                subtotal = parseFloat(pricing.fixed_price ?? item.price) || item.price;
            } else {
                const aRate = parseFloat(pricing.adult_price ?? item.price) || item.price;
                const c1Rate = parseFloat(pricing.child_2_5_price ?? pricing.child_price ?? 0) || 0;
                const c2Rate = parseFloat(pricing.child_6_11_price ?? pricing.child_price ?? 0) || 0;
                const iRate = parseFloat(pricing.infant_price ?? 0) || 0;
                subtotal = (adults * aRate) + (c25 * c1Rate) + (c611 * c2Rate) + (infants * iRate);
            }
        }

        const taxAmount = subtotal * (applicableTaxPercent / 100);
        const taxLabel = document.getElementById('admin-booking-tax-label');
        if (taxLabel) {
            taxLabel.textContent = `Tax (${Math.round(applicableTaxPercent * 100) / 100}%) (₹)`;
        }
        const subInput = document.getElementById('admin-booking-subtotal');
        const taxInput = document.getElementById('admin-booking-tax');
        if (subInput) subInput.value = subtotal.toFixed(2);
        if (taxInput) taxInput.value = taxAmount.toFixed(2);
        syncAdminBookingTotalFromInputs();
    }

    function syncAdminBookingTotalFromInputs() {
        const sub = parseFloat(document.getElementById('admin-booking-subtotal')?.value || '0') || 0;
        const tax = parseFloat(document.getElementById('admin-booking-tax')?.value || '0') || 0;
        const total = sub + tax;
        const display = document.getElementById('admin-booking-total-display');
        if (display) {
            display.textContent = '₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }

    @if($errors->any())
    document.addEventListener('DOMContentLoaded', openAddBookingModal);
    @endif
</script>
@endpush
@endsection
