@extends('admin.layout')

@php
    $isHotels = $module === 'hotels';
    $singularTitle = $isHotels ? 'Hotel' : 'Tour';
    $pluralTitle = $isHotels ? 'Hotels' : 'Tours';
    $formAction = $isHotels ? route('admin.hotels.settings.update') : route('admin.tours.settings.update');
@endphp

@section('title', "{$pluralTitle} Settings")
@section('page_title', "{$pluralTitle} — Settings")

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800">{{ $singularTitle }} Booking &amp; Module Settings</h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Configure default taxes, booking statuses, and customer flow options for {{ strtolower($pluralTitle) }}.</p>
        </div>

        @if ($errors->any())
            <div class="m-5 mb-0 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $formAction }}" method="POST" class="p-5 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tax / GST Percentage (%)</label>
                    <input type="number" step="0.01" min="0" max="50" name="tax_percent"
                        value="{{ old('tax_percent', $settings['tax_percent'] ?? ($isHotels ? 18 : 0)) }}"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    <p class="text-[10px] text-slate-400 mt-1">Applied automatically during {{ strtolower($singularTitle) }} booking checkout &amp; admin entry.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Default Website Booking Status</label>
                    <select name="default_booking_status" class="w-full pl-3 pr-8 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="pending" {{ old('default_booking_status', $settings['default_booking_status'] ?? 'pending') === 'pending' ? 'selected' : '' }}>Pending Review</option>
                        <option value="confirmed" {{ old('default_booking_status', $settings['default_booking_status'] ?? 'pending') === 'confirmed' ? 'selected' : '' }}>Auto Confirmed</option>
                    </select>
                </div>
            </div>

            @if($isHotels)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Check-in Time</label>
                        <input type="text" name="default_check_in_time"
                            value="{{ old('default_check_in_time', $settings['default_check_in_time'] ?? '12:00 PM') }}"
                            placeholder="e.g. 12:00 PM"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Check-out Time</label>
                        <input type="text" name="default_check_out_time"
                            value="{{ old('default_check_out_time', $settings['default_check_out_time'] ?? '11:00 AM') }}"
                            placeholder="e.g. 11:00 AM"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Early Booking (Days)</label>
                        <input type="number" min="0" max="365" name="default_early_booking_days"
                            value="{{ old('default_early_booking_days', $settings['default_early_booking_days'] ?? 0) }}"
                            placeholder="0"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                        <p class="text-[10px] text-slate-400 mt-1">Fallback advance booking days if not overridden per tour.</p>
                    </div>
                </div>
            @endif

            <div class="space-y-3 pt-2 border-t border-slate-100">
                <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Enable Online Website Booking</p>
                        <p class="text-[10px] text-slate-500">Allow visitors to submit direct bookings on {{ strtolower($singularTitle) }} detail pages.</p>
                    </div>
                    <input type="checkbox" name="allow_online_booking" value="1"
                        {{ old('allow_online_booking', !empty($settings['allow_online_booking'])) ? 'checked' : '' }}
                        class="rounded border-slate-300 text-primary focus:ring-primary">
                </label>

                <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Enable Customer Inquiries (Leads)</p>
                        <p class="text-[10px] text-slate-500">Allow visitors to submit inquiry leads from {{ strtolower($singularTitle) }} pages.</p>
                    </div>
                    <input type="checkbox" name="allow_inquiries" value="1"
                        {{ old('allow_inquiries', !empty($settings['allow_inquiries'])) ? 'checked' : '' }}
                        class="rounded border-slate-300 text-primary focus:ring-primary">
                </label>

                @if(!$isHotels)
                    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/50 cursor-pointer">
                        <div>
                            <p class="text-xs font-semibold text-slate-800">Require OTP Verification for Tour Brochure PDF</p>
                            <p class="text-[10px] text-slate-500">Collect email/mobile OTP verification before brochure PDF download.</p>
                        </div>
                        <input type="checkbox" name="require_brochure_otp" value="1"
                            {{ old('require_brochure_otp', !empty($settings['require_brochure_otp'])) ? 'checked' : '' }}
                            class="rounded border-slate-300 text-primary focus:ring-primary">
                    </label>
                @endif
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Booking Confirmation Message</label>
                <textarea name="booking_confirmation_note" rows="3"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">{{ old('booking_confirmation_note', $settings['booking_confirmation_note'] ?? '') }}</textarea>
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-5 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition cursor-pointer">
                    Save {{ $singularTitle }} Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
