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
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function sendBookingOtp(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_email' => 'required|email|max:160',
            'customer_phone' => 'required|string|max:40',
        ]);

        $email = trim($validated['customer_email']);
        $phone = trim($validated['customer_phone']);
        [$emailOtp, $phoneOtp] = $this->generateOtpPair();

        $token = Str::random(32);
        $request->session()->put("booking_otp_{$token}", [
            'email' => mb_strtolower($email),
            'phone' => $phone,
            'email_otp' => $emailOtp,
            'phone_otp' => $phoneOtp,
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Verification codes sent to your email and mobile number.',
            'otp_token' => $token,
            'masked_email' => $this->maskEmail($email),
            'masked_phone' => $this->maskPhone($phone),
            'using_temp_otp' => (bool) config('services.brochure_otp.use_temp_otp', true),
        ]);
    }

    public function resendBookingOtp(Request $request)
    {
        $validated = $request->validate([
            'otp_token' => 'required|string|max:64',
        ]);

        $key = 'booking_otp_' . $validated['otp_token'];
        $payload = $request->session()->get($key);

        if (!is_array($payload)) {
            return response()->json([
                'success' => false,
                'message' => 'Verification session expired. Please submit your details again.',
            ], 422);
        }

        [$emailOtp, $phoneOtp] = $this->generateOtpPair();
        $payload['email_otp'] = $emailOtp;
        $payload['phone_otp'] = $phoneOtp;
        $payload['expires_at'] = now()->addMinutes(15)->timestamp;
        $request->session()->put($key, $payload);

        return response()->json([
            'success' => true,
            'message' => 'Verification OTPs resent.',
            'using_temp_otp' => (bool) config('services.brochure_otp.use_temp_otp', true),
        ]);
    }

    public function bookHotel(Request $request, string $slug)
    {
        $hotel = Hotel::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $settings = SiteSetting::getModuleSettings('hotels');

        if (!($hotel->enable_booking ?? true)) {
            return response()->json([
                'success' => false,
                'message' => 'Booking is currently disabled for this hotel.',
            ], 422);
        }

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
            'otp_token' => 'required|string|max:64',
            'email_otp' => 'required|string|max:10',
            'phone_otp' => 'required|string|max:10',
        ]);

        if ($otpError = $this->verifyBookingOtps($request, $validated['customer_email'], $validated['customer_phone'])) {
            return $otpError;
        }

        $pricing = BookingCalculator::calculateHotel(
            $hotel,
            $validated['check_in_date'],
            $validated['check_out_date'],
            (int) $validated['rooms'],
            (int) $validated['adults'],
            (int) ($validated['children_2_5'] ?? 0),
            (int) ($validated['children_6_11'] ?? 0),
            (int) ($validated['infants'] ?? 0),
            $validated['room_type'] ?? null,
            \App\Models\User::currentUserIsAgent($request->user())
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
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);

        $request->session()->forget('booking_otp_' . $validated['otp_token']);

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

        if (!($hotel->enable_inquiry ?? true)) {
            return response()->json([
                'success' => false,
                'message' => 'Inquiry is currently disabled for this hotel.',
            ], 422);
        }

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

        if (!($tour->enable_booking ?? true)) {
            return response()->json([
                'success' => false,
                'message' => 'Booking is currently disabled for this tour.',
            ], 422);
        }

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
            'package_name' => 'nullable|string|max:255',
            'guest_names' => 'nullable|array',
            'guest_names.*' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
            'otp_token' => 'required|string|max:64',
            'email_otp' => 'required|string|max:10',
            'phone_otp' => 'required|string|max:10',
        ]);

        if ($otpError = $this->verifyBookingOtps($request, $validated['customer_email'], $validated['customer_phone'])) {
            return $otpError;
        }

        $selectedPackageName = trim((string) ($validated['package_name'] ?? '')) ?: null;

        $pricing = BookingCalculator::calculateTour(
            $tour,
            $validated['travel_date'],
            (int) $validated['adults'],
            (int) ($validated['children_2_5'] ?? 0),
            (int) ($validated['children_6_11'] ?? 0),
            (int) ($validated['infants'] ?? 0),
            $selectedPackageName,
            \App\Models\User::currentUserIsAgent($request->user())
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
            'room_type' => $selectedPackageName,
            'guest_names' => $guestNames ?: null,
            'subtotal' => $pricing['subtotal'],
            'tax_amount' => $pricing['tax_amount'],
            'total_amount' => $pricing['total_amount'],
            'status' => $defaultStatus,
            'source' => 'website',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);

        $request->session()->forget('booking_otp_' . $validated['otp_token']);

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

        if (!($tour->enable_inquiry ?? true)) {
            return response()->json([
                'success' => false,
                'message' => 'Inquiry is currently disabled for this tour.',
            ], 422);
        }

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

    private function verifyBookingOtps(Request $request, string $email, string $phone): ?\Illuminate\Http\JsonResponse
    {
        $token = (string) $request->input('otp_token', '');
        $stored = $request->session()->get('booking_otp_' . $token);

        if (!is_array($stored) || empty($stored['expires_at']) || now()->timestamp > (int) $stored['expires_at']) {
            return response()->json([
                'success' => false,
                'message' => 'Verification OTP expired. Please request a new code.',
            ], 422);
        }

        if (mb_strtolower(trim($email)) !== ($stored['email'] ?? '') || trim($phone) !== ($stored['phone'] ?? '')) {
            return response()->json([
                'success' => false,
                'message' => 'Email or phone number changed. Please request a new verification code.',
            ], 422);
        }

        $emailCode = trim((string) $request->input('email_otp', ''));
        $phoneCode = trim((string) $request->input('phone_otp', ''));

        $errors = [];
        if ($emailCode === '' || !hash_equals((string) ($stored['email_otp'] ?? ''), $emailCode)) {
            $errors['email_otp'] = ['Invalid email OTP.'];
        }
        if ($phoneCode === '' || !hash_equals((string) ($stored['phone_otp'] ?? ''), $phoneCode)) {
            $errors['phone_otp'] = ['Invalid mobile number OTP.'];
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter valid verification OTPs for both email and mobile number.',
                'errors' => $errors,
            ], 422);
        }

        return null;
    }

    private function generateOtpPair(): array
    {
        if (config('services.brochure_otp.use_temp_otp', true)) {
            $temp = (string) config('services.brochure_otp.temp_code', '1234');
            return [$temp, $temp];
        }

        return [
            str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
            str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT),
        ];
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }
        $local = $parts[0];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));
        return $visible . str_repeat('*', max(2, mb_strlen($local) - mb_strlen($visible))) . '@' . $parts[1];
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\s+/', '', $phone);
        $len = strlen($digits);
        if ($len <= 4) {
            return $phone;
        }
        return str_repeat('*', $len - 4) . substr($digits, -4);
    }
}
