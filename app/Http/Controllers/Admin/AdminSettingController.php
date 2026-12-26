<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesGoogleMaps;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Hash;
use App\Models\SiteSetting;

class AdminSettingController extends Controller
{
    use ResolvesGoogleMaps;

    public function index()
    {
        $siteSetting = SiteSetting::first();
        $siteDefaults = SiteSetting::siteDefaults();
        return view('admin.settings', compact('siteSetting', 'siteDefaults'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'email' => 'required|email|unique:users,email,' . $user->id,
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => 'nullable|min:8',
        ]);

        $user->email = $request->email;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updateSiteSettings(Request $request)
    {
        $validated = $request->validate([
            'contact_email' => 'nullable|email|max:160',
            'contact_phone' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:1000',
            'location_url' => 'nullable|string|max:1000',
            'website_url' => 'nullable|string|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'linkedin_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
        ]);

        if (!empty($validated['location_url'])) {
            $resolved = $this->convertGoogleMapsToEmbed($validated['location_url']);
            if (!empty($resolved['embed_url'])) {
                $validated['location_url'] = $resolved['embed_url'];
            }
        }

        if (!empty($validated['website_url']) && !preg_match('#^https?://#i', $validated['website_url'])) {
            $validated['website_url'] = 'https://' . ltrim($validated['website_url'], '/');
        }

        $setting = SiteSetting::firstOrCreate(['id' => 1]);
        $setting->update($validated);

        return back()->with('success', 'Site settings updated successfully.');
    }

    public function moduleSettings(string $module)
    {
        abort_unless(in_array($module, ['hotels', 'tours'], true), 404);

        $settings = SiteSetting::getModuleSettings($module);

        return view('admin.module-settings', compact('module', 'settings'));
    }

    public function updateModuleSettings(Request $request, string $module)
    {
        abort_unless(in_array($module, ['hotels', 'tours'], true), 404);

        $rules = [
            'tax_percent' => 'required|numeric|min:0|max:50',
            'default_booking_status' => 'required|string|in:pending,confirmed',
            'booking_confirmation_note' => 'nullable|string|max:1000',
        ];

        if ($module === 'hotels') {
            $rules['default_check_in_time'] = 'nullable|string|max:60';
            $rules['default_check_out_time'] = 'nullable|string|max:60';
            $rules['tax_slabs'] = 'nullable|array';
            $rules['tax_slabs.*.min_rate'] = 'required|numeric|min:0';
            $rules['tax_slabs.*.max_rate'] = 'nullable|numeric|min:0|gte:tax_slabs.*.min_rate';
            $rules['tax_slabs.*.tax_percent'] = 'required|numeric|min:0|max:50';
        } else {
            $rules['default_early_booking_days'] = 'nullable|integer|min:0|max:365';
        }

        $validated = $request->validate($rules);

        $payload = [
            'tax_percent' => (float) $validated['tax_percent'],
            'default_booking_status' => $validated['default_booking_status'],
            'allow_online_booking' => $request->boolean('allow_online_booking'),
            'allow_inquiries' => $request->boolean('allow_inquiries'),
            'booking_confirmation_note' => trim((string) ($validated['booking_confirmation_note'] ?? '')) ?: null,
        ];

        if ($module === 'hotels') {
            $payload['default_check_in_time'] = trim((string) ($validated['default_check_in_time'] ?? '12:00 PM'));
            $payload['default_check_out_time'] = trim((string) ($validated['default_check_out_time'] ?? '11:00 AM'));
            $payload['tax_slabs'] = $request->boolean('tax_slabs_submitted')
                ? SiteSetting::normalizeHotelTaxSlabs($validated['tax_slabs'] ?? [])
                : SiteSetting::moduleDefaults('hotels')['tax_slabs'];
        } else {
            $payload['default_early_booking_days'] = (int) ($validated['default_early_booking_days'] ?? 0);
            $payload['require_brochure_otp'] = $request->boolean('require_brochure_otp');
        }

        $setting = SiteSetting::firstOrCreate(['id' => 1]);
        $column = $module === 'hotels' ? 'hotel_settings' : 'tour_settings';
        $setting->{$column} = $payload;
        $setting->save();

        return back()->with('success', ($module === 'hotels' ? 'Hotel' : 'Tour') . ' settings updated successfully.');
    }
}
