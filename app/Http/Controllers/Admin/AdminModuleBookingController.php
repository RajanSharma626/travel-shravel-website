<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\ModuleInquiry;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourLead;
use App\Services\BookingCalculator;
use Illuminate\Http\Request;

class AdminModuleBookingController extends Controller
{
    public function index(Request $request, string $module)
    {
        abort_unless(in_array($module, Booking::MODULES, true), 404);

        $activeTab = $request->query('tab', 'bookings');
        if (!in_array($activeTab, ['bookings', 'leads'], true)) {
            $activeTab = 'bookings';
        }

        $search = trim((string) $request->input('search', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $bookingsQuery = Booking::with($module === 'hotels' ? 'hotel' : 'tour')
            ->where('module', $module);

        if ($search !== '') {
            $bookingsQuery->where(function ($q) use ($search, $module) {
                $q->where('booking_code', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
                if ($module === 'hotels') {
                    $q->orWhereHas('hotel', fn ($hq) => $hq->where('name', 'like', "%{$search}%"));
                } else {
                    $q->orWhereHas('tour', fn ($tq) => $tq->where('title', 'like', "%{$search}%"));
                }
            });
        }

        if ($statusFilter !== '' && in_array($statusFilter, Booking::STATUSES, true)) {
            $bookingsQuery->where('status', $statusFilter);
        }

        $bookings = $bookingsQuery->orderByDesc('created_at')->paginate(15, ['*'], 'bookings_page')->withQueryString();

        $inquiriesQuery = ModuleInquiry::with($module === 'hotels' ? 'hotel' : 'tour')
            ->where('module', $module);

        if ($search !== '') {
            $inquiriesQuery->where(function ($q) use ($search, $module) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
                if ($module === 'hotels') {
                    $q->orWhereHas('hotel', fn ($hq) => $hq->where('name', 'like', "%{$search}%"));
                } else {
                    $q->orWhereHas('tour', fn ($tq) => $tq->where('title', 'like', "%{$search}%"));
                }
            });
        }

        $inquiries = $inquiriesQuery->orderByDesc('created_at')->paginate(15, ['*'], 'inquiries_page')->withQueryString();

        $brochureLeads = collect();
        $brochureLeadsCount = 0;
        if ($module === 'tours') {
            $leadQuery = TourLead::with('tour');
            if ($search !== '') {
                $leadQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhereHas('tour', fn ($tq) => $tq->where('title', 'like', "%{$search}%"));
                });
            }
            $brochureLeads = $leadQuery->orderByDesc('created_at')->paginate(15, ['*'], 'brochure_page')->withQueryString();
            $brochureLeadsCount = TourLead::count();
        }

        $items = $module === 'hotels'
            ? Hotel::orderBy('name')->get(['id', 'name', 'price', 'room_types', 'pricing_settings', 'availability'])
            : Tour::orderBy('title')->get(['id', 'title', 'price', 'pricing_settings', 'availability']);

        $moduleSettings = SiteSetting::getModuleSettings($module);

        $stats = [
            'total_bookings' => Booking::where('module', $module)->count(),
            'confirmed_bookings' => Booking::where('module', $module)->where('status', 'confirmed')->count(),
            'pending_bookings' => Booking::where('module', $module)->where('status', 'pending')->count(),
            'total_leads' => ModuleInquiry::where('module', $module)->count() + $brochureLeadsCount,
        ];

        return view('admin.bookings.index', compact(
            'module',
            'activeTab',
            'bookings',
            'inquiries',
            'brochureLeads',
            'items',
            'moduleSettings',
            'stats',
            'search',
            'statusFilter'
        ));
    }

    public function store(Request $request, string $module)
    {
        abort_unless(in_array($module, Booking::MODULES, true), 404);

        $rules = [
            'item_id' => $module === 'hotels' ? 'required|integer|exists:hotels,id' : 'required|integer|exists:tours,id',
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'required|email|max:160',
            'customer_phone' => 'required|string|max:40',
            'check_in_date' => 'required|date',
            'adults' => 'required|integer|min:1|max:100',
            'children_2_5' => 'nullable|integer|min:0|max:50',
            'children_6_11' => 'nullable|integer|min:0|max:50',
            'infants' => 'nullable|integer|min:0|max:50',
            'status' => 'required|string|in:pending,confirmed,cancelled',
            'subtotal' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ];

        if ($module === 'hotels') {
            $rules['check_out_date'] = 'required|date|after:check_in_date';
            $rules['rooms'] = 'required|integer|min:1|max:50';
            $rules['room_type'] = 'nullable|string|max:160';
        }

        $validated = $request->validate($rules);
        $settings = SiteSetting::getModuleSettings($module);

        if ($module === 'hotels') {
            $hotel = Hotel::findOrFail($validated['item_id']);
            $calc = BookingCalculator::calculateHotel(
                $hotel,
                $validated['check_in_date'],
                $validated['check_out_date'],
                (int) $validated['rooms'],
                (int) $validated['adults'],
                (int) ($validated['children_2_5'] ?? 0),
                (int) ($validated['children_6_11'] ?? 0),
                (int) ($validated['infants'] ?? 0),
                $validated['room_type'] ?? null
            );
        } else {
            $tour = Tour::findOrFail($validated['item_id']);
            $calc = BookingCalculator::calculateTour(
                $tour,
                $validated['check_in_date'],
                (int) $validated['adults'],
                (int) ($validated['children_2_5'] ?? 0),
                (int) ($validated['children_6_11'] ?? 0),
                (int) ($validated['infants'] ?? 0)
            );
        }

        $subtotal = $request->filled('subtotal') ? round((float) $validated['subtotal'], 2) : $calc['subtotal'];
        if ($request->filled('tax_amount')) {
            $taxAmount = round((float) $validated['tax_amount'], 2);
        } elseif ($module === 'hotels') {
            if ($request->filled('subtotal')) {
                $nights = max(1, (int) ($calc['nights'] ?? 1));
                $rooms = max(1, (int) ($validated['rooms'] ?? 1));
                $perRoomNightRate = $subtotal / ($nights * $rooms);
                $slabPercent = SiteSetting::resolveHotelTaxPercent($perRoomNightRate, $settings);
                $taxAmount = round($subtotal * ($slabPercent / 100), 2);
            } else {
                $taxAmount = round((float) ($calc['tax_amount'] ?? 0), 2);
            }
        } else {
            $taxPercent = max(0.0, (float) ($settings['tax_percent'] ?? 0));
            $taxAmount = round($subtotal * ($taxPercent / 100), 2);
        }
        $totalAmount = round($subtotal + $taxAmount, 2);

        Booking::create([
            'booking_code' => Booking::generateCode($module),
            'module' => $module,
            'hotel_id' => $module === 'hotels' ? (int) $validated['item_id'] : null,
            'tour_id' => $module === 'tours' ? (int) $validated['item_id'] : null,
            'customer_name' => trim($validated['customer_name']),
            'customer_email' => trim($validated['customer_email']),
            'customer_phone' => trim($validated['customer_phone']),
            'check_in_date' => $validated['check_in_date'],
            'check_out_date' => $module === 'hotels' ? $validated['check_out_date'] : null,
            'rooms' => $module === 'hotels' ? (int) $validated['rooms'] : 1,
            'adults' => (int) $validated['adults'],
            'children_2_5' => (int) ($validated['children_2_5'] ?? 0),
            'children_6_11' => (int) ($validated['children_6_11'] ?? 0),
            'infants' => (int) ($validated['infants'] ?? 0),
            'room_type' => $module === 'hotels' ? (trim((string) ($validated['room_type'] ?? '')) ?: 'Standard Room') : null,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'status' => $validated['status'],
            'source' => 'admin',
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);

        $route = $module === 'hotels' ? 'admin.hotel-bookings.index' : 'admin.tour-bookings.index';

        return redirect()->route($route, ['tab' => 'bookings'])
            ->with('success', ($module === 'hotels' ? 'Hotel' : 'Tour') . ' booking added successfully!');
    }

    public function updateStatus(Request $request)
    {
        $module = (string) $request->route('module');
        $bookingId = (int) $request->route('id');
        abort_unless(in_array($module, Booking::MODULES, true), 404);

        $validated = $request->validate([
            'status' => 'required|string|in:pending,confirmed,cancelled',
        ]);

        $booking = Booking::where('module', $module)->findOrFail($bookingId);
        $booking->update(['status' => $validated['status']]);

        return back()->with('success', "Booking {$booking->booking_code} status updated.");
    }

    public function destroy(Request $request)
    {
        $module = (string) $request->route('module');
        $bookingId = (int) $request->route('id');
        abort_unless(in_array($module, Booking::MODULES, true), 404);

        $booking = Booking::where('module', $module)->findOrFail($bookingId);
        $booking->delete();

        $route = $module === 'hotels' ? 'admin.hotel-bookings.index' : 'admin.tour-bookings.index';

        return redirect()->route($route, ['tab' => 'bookings'])
            ->with('success', 'Booking deleted successfully!');
    }

    public function updateInquiryStatus(Request $request)
    {
        $module = (string) $request->route('module');
        $inquiryId = (int) $request->route('id');
        abort_unless(in_array($module, Booking::MODULES, true), 404);

        $validated = $request->validate([
            'status' => 'required|string|in:new,contacted,converted',
        ]);

        $inquiry = ModuleInquiry::where('module', $module)->findOrFail($inquiryId);
        $inquiry->update(['status' => $validated['status']]);

        $route = $module === 'hotels' ? 'admin.hotel-bookings.index' : 'admin.tour-bookings.index';

        return redirect()->route($route, ['tab' => 'leads'])
            ->with('success', 'Lead status updated.');
    }

    public function destroyInquiry(Request $request)
    {
        $module = (string) $request->route('module');
        $inquiryId = (int) $request->route('id');
        abort_unless(in_array($module, Booking::MODULES, true), 404);

        $inquiry = ModuleInquiry::where('module', $module)->findOrFail($inquiryId);
        $inquiry->delete();

        $route = $module === 'hotels' ? 'admin.hotel-bookings.index' : 'admin.tour-bookings.index';

        return redirect()->route($route, ['tab' => 'leads'])
            ->with('success', 'Lead deleted successfully!');
    }
}
