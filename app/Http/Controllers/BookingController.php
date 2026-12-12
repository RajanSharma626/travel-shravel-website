<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\ModuleInquiry;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Services\BookingCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function bookHotel(Request $request, string $slug)
    {
        $hotel = Hotel::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $settings = SiteSetting::getModuleSettings('hotels');

        if (empty($settings['allow_online_booking'])) {
            return response()->json([
                'success' => false,
                'message' => 'Online hotel bookings are currently disabled. Please submit an inquiry instead.',
            ], 422);
        }

        $pricingSettings = is_array($hotel->pricing_settings) ? $hotel->pricing_settings : [];
        $adultRule = !empty($pricingSettings['disable_adult_booking'])
            ? 'nullable|integer|min:0|max:100'
            : 'required|integer|min:1|max:100';

        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'required|email|max:160',
            'customer_phone' => 'required|string|max:40',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'rooms' => 'required|integer|min:1|max:50',
            'adults' => $adultRule,
            'children_2_5' => 'nullable|integer|min:0|max:50',
            'children_6_11' => 'nullable|integer|min:0|max:50',
            'infants' => 'nullable|integer|min:0|max:50',
            'room_type' => 'nullable|string|max:160',
            'notes' => 'nullable|string|max:1000',
        ]);

        $pricing = BookingCalculator::calculateHotel(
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

        if (!$pricing['available']) {
            return response()->json([
                'success' => false,
                'message' => 'This hotel is unavailable on one or more selected dates.',
            ], 422);
        }

        $defaultStatus = in_array($settings['default_booking_status'] ?? 'pending', Booking::STATUSES, true)
            ? $settings['default_booking_status']
            : 'pending';

        $booking = Booking::create([
            'booking_code' => Booking::generateCode('hotels'),
            'module' => 'hotels',
            'hotel_id' => $hotel->id,
            'user_id' => auth()->id(),
            'customer_name' => trim($validated['customer_name']),
            'customer_email' => trim($validated['customer_email']),
            'customer_phone' => trim($validated['customer_phone']),
            'check_in_date' => $validated['check_in_date'],
            'check_out_date' => $validated['check_out_date'],
            'rooms' => (int) $validated['rooms'],
            'adults' => (int) $validated['adults'],
            'children_2_5' => (int) ($validated['children_2_5'] ?? 0),
            'children_6_11' => (int) ($validated['children_6_11'] ?? 0),
            'infants' => (int) ($validated['infants'] ?? 0),
            'room_type' => trim((string) ($validated['room_type'] ?? '')) ?: 'Standard Room',
            'subtotal' => $pricing['subtotal'],
            'tax_amount' => $pricing['tax_amount'],
            'total_amount' => $pricing['total_amount'],
            'status' => $defaultStatus,
            'source' => 'website',
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);

        return response()->json([
            'success' => true,
            'message' => $settings['booking_confirmation_note'] ?? 'Hotel booking request submitted successfully!',
            'booking' => [
                'booking_code' => $booking->booking_code,
                'total_amount' => (float) $booking->total_amount,
                'status' => $booking->status,
            ],
        ]);
    }

    public function inquiryHotel(Request $request, string $slug)
    {
        $hotel = Hotel::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|string|max:40',
            'message' => 'required|string|max:2000',
        ]);

        ModuleInquiry::create([
            'module' => 'hotels',
            'hotel_id' => $hotel->id,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => trim($validated['phone']),
            'message' => trim($validated['message']),
            'status' => 'new',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Your hotel inquiry has been sent. Our team will reach out shortly.',
        ]);
    }

    public function bookTour(Request $request, string $slug)
    {
        $tour = Tour::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $settings = SiteSetting::getModuleSettings('tours');

        if (empty($settings['allow_online_booking'])) {
            return response()->json([
                'success' => false,
                'message' => 'Online tour bookings are currently disabled. Please submit an inquiry instead.',
            ], 422);
        }

        $earlyDays = max(0, (int) ($tour->early_booking_days ?? ($settings['default_early_booking_days'] ?? 0)));
        $minDate = Carbon::today()->addDays($earlyDays)->format('Y-m-d');

        $pricingSettings = is_array($tour->pricing_settings) ? $tour->pricing_settings : [];
        $adultRule = !empty($pricingSettings['disable_adult_booking'])
            ? 'nullable|integer|min:0|max:100'
            : 'required|integer|min:1|max:100';

        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'required|email|max:160',
            'customer_phone' => 'required|string|max:40',
            'travel_date' => "required|date|after_or_equal:{$minDate}",
            'adults' => $adultRule,
            'children_2_5' => 'nullable|integer|min:0|max:50',
            'children_6_11' => 'nullable|integer|min:0|max:50',
            'infants' => 'nullable|integer|min:0|max:50',
            'guest_names' => 'nullable|array',
            'guest_names.*' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
        ]);

        $pricing = BookingCalculator::calculateTour(
            $tour,
            $validated['travel_date'],
            (int) $validated['adults'],
            (int) ($validated['children_2_5'] ?? 0),
            (int) ($validated['children_6_11'] ?? 0),
            (int) ($validated['infants'] ?? 0)
        );

        if (!$pricing['available']) {
            return response()->json([
                'success' => false,
                'message' => 'This tour is unavailable on the selected date.',
            ], 422);
        }

        $guestNames = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $validated['guest_names'] ?? []),
            fn ($v) => $v !== ''
        ));

        $defaultStatus = in_array($settings['default_booking_status'] ?? 'pending', Booking::STATUSES, true)
            ? $settings['default_booking_status']
            : 'pending';

        $booking = Booking::create([
            'booking_code' => Booking::generateCode('tours'),
            'module' => 'tours',
            'tour_id' => $tour->id,
            'user_id' => auth()->id(),
            'customer_name' => trim($validated['customer_name']),
            'customer_email' => trim($validated['customer_email']),
            'customer_phone' => trim($validated['customer_phone']),
            'check_in_date' => $validated['travel_date'],
            'adults' => (int) $validated['adults'],
            'children_2_5' => (int) ($validated['children_2_5'] ?? 0),
            'children_6_11' => (int) ($validated['children_6_11'] ?? 0),
            'infants' => (int) ($validated['infants'] ?? 0),
            'guest_names' => $guestNames ?: null,
            'subtotal' => $pricing['subtotal'],
            'tax_amount' => $pricing['tax_amount'],
            'total_amount' => $pricing['total_amount'],
            'status' => $defaultStatus,
            'source' => 'website',
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);

        return response()->json([
            'success' => true,
            'message' => $settings['booking_confirmation_note'] ?? 'Tour booking request submitted successfully!',
            'booking' => [
                'booking_code' => $booking->booking_code,
                'total_amount' => (float) $booking->total_amount,
                'status' => $booking->status,
            ],
        ]);
    }

    public function inquiryTour(Request $request, string $slug)
    {
        $tour = Tour::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|string|max:40',
            'message' => 'required|string|max:2000',
        ]);

        ModuleInquiry::create([
            'module' => 'tours',
            'tour_id' => $tour->id,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => trim($validated['phone']),
            'message' => trim($validated['message']),
            'status' => 'new',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Your tour inquiry has been sent. Our team will reach out shortly.',
        ]);
    }
}
