<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ManagesBookingInquiryToggles
{
    protected function bookingInquiryToggleValidationRules(): array
    {
        return [
            'enable_booking' => 'nullable|boolean',
            'enable_inquiry' => 'nullable|boolean',
        ];
    }

    protected function extractBookingInquiryToggles(Request $request, $existing = null): array
    {
        if (
            $request->has('booking_inquiry_toggles_submitted')
            || $request->has('enable_booking')
            || $request->has('enable_inquiry')
        ) {
            return [
                'enable_booking' => $request->boolean('enable_booking'),
                'enable_inquiry' => $request->boolean('enable_inquiry'),
            ];
        }

        return [
            'enable_booking' => (bool) ($existing?->enable_booking ?? true),
            'enable_inquiry' => (bool) ($existing?->enable_inquiry ?? true),
        ];
    }
}
