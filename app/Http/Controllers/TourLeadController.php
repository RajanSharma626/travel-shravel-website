<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\TourLead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TourLeadController extends Controller
{
    /**
     * Store a new tour brochure lead and generate email + SMS OTPs.
     */
    public function store(Request $request, string $slug)
    {
        $tour = Tour::where('slug', $slug)->where('is_active', true)->firstOrFail();

        if (empty($tour->brochure_pdf) || !Storage::disk('public')->exists($tour->brochure_pdf)) {
            return response()->json([
                'success' => false,
                'message' => 'Brochure PDF is not available for this tour.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:30',
        ]);

        [$emailOtp, $phoneOtp] = $this->generateOtpPair();

        $lead = TourLead::create([
            'tour_id' => $tour->id,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => trim($validated['phone']),
            'email_otp' => $emailOtp,
            'phone_otp' => $phoneOtp,
        ]);

        $this->dispatchOtps($lead);

        return response()->json([
            'success' => true,
            'message' => 'Verification codes prepared. Enter the OTPs sent to your email and mobile number.',
            'lead_id' => $lead->id,
            'masked_email' => $this->maskEmail($lead->email),
            'masked_phone' => $this->maskPhone($lead->phone),
            'using_temp_otp' => (bool) config('services.brochure_otp.use_temp_otp', true),
        ]);
    }

    /**
     * Resend OTP codes for an existing lead.
     */
    public function resend(Request $request, string $slug)
    {
        $tour = Tour::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'lead_id' => 'required|integer',
        ]);

        $lead = TourLead::where('id', $validated['lead_id'])
            ->where('tour_id', $tour->id)
            ->firstOrFail();

        [$emailOtp, $phoneOtp] = $this->generateOtpPair();
        $lead->update([
            'email_otp' => $emailOtp,
            'phone_otp' => $phoneOtp,
        ]);

        $this->dispatchOtps($lead);

        return response()->json([
            'success' => true,
            'message' => 'Verification OTPs resent.',
            'using_temp_otp' => (bool) config('services.brochure_otp.use_temp_otp', true),
        ]);
    }

    /**
     * Verify email and phone OTPs and return a signed/token-gated PDF download URL.
     */
    public function verify(Request $request, string $slug)
    {
        $tour = Tour::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'lead_id' => 'required|integer',
            'email_otp' => 'required|string|max:10',
            'phone_otp' => 'required|string|max:10',
        ]);

        $lead = TourLead::where('id', $validated['lead_id'])
            ->where('tour_id', $tour->id)
            ->firstOrFail();

        $emailCode = trim($validated['email_otp']);
        $phoneCode = trim($validated['phone_otp']);

        $errors = [];
        if ((string) $lead->email_otp === '' || !hash_equals((string) $lead->email_otp, $emailCode)) {
            $errors['email_otp'] = ['Invalid email OTP.'];
        }
        if ((string) $lead->phone_otp === '' || !hash_equals((string) $lead->phone_otp, $phoneCode)) {
            $errors['phone_otp'] = ['Invalid mobile number OTP.'];
        }

        if (!empty($errors)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter valid verification OTPs for both email and mobile number.',
                'errors' => $errors,
            ], 422);
        }

        $now = now();
        $token = $lead->download_token ?: Str::random(48);

        $lead->forceFill([
            'email_verified_at' => $lead->email_verified_at ?? $now,
            'phone_verified_at' => $lead->phone_verified_at ?? $now,
            'download_token' => $token,
        ])->save();

        $request->session()->put("tour_pdf_download_token_{$tour->id}", $token);

        return response()->json([
            'success' => true,
            'message' => 'Email and mobile verified! Your brochure download is ready.',
            'download_url' => route('tour.brochure.download', ['slug' => $tour->slug, 'token' => $token]),
        ]);
    }

    /**
     * Serve the tour brochure PDF only after email and phone OTP verification.
     */
    public function download(Request $request, string $slug)
    {
        $tour = Tour::where('slug', $slug)->where('is_active', true)->firstOrFail();

        if (empty($tour->brochure_pdf) || !Storage::disk('public')->exists($tour->brochure_pdf)) {
            abort(404, 'Brochure PDF not found.');
        }

        $token = (string) ($request->query('token') ?: $request->session()->get("tour_pdf_download_token_{$tour->id}", ''));
        if ($token === '') {
            abort(403, 'Please complete lead verification before downloading the brochure.');
        }

        $lead = TourLead::where('tour_id', $tour->id)
            ->where('download_token', $token)
            ->whereNotNull('email_verified_at')
            ->whereNotNull('phone_verified_at')
            ->first();

        if (!$lead) {
            abort(403, 'Verification required before downloading this brochure.');
        }

        $lead->increment('download_count');
        $lead->forceFill(['downloaded_at' => now()])->save();

        $filename = Str::slug($tour->title ?: 'tour-brochure') . '-brochure.pdf';

        return Storage::disk('public')->download($tour->brochure_pdf, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Generate OTP codes (uses temporary '1234' when mail/SMS providers are not configured).
     */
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

    /**
     * Hook for real Email & SMS OTP delivery once gateways are configured.
     */
    private function dispatchOtps(TourLead $lead): void
    {
        if (config('services.brochure_otp.use_temp_otp', true)) {
            return;
        }

        // TODO: Dispatch Mail notification to $lead->email with $lead->email_otp
        // TODO: Dispatch SMS notification to $lead->phone with $lead->phone_otp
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
