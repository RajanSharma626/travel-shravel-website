@php
    $toggleModel = $model ?? null;
    $toggleIsEdit = $toggleModel !== null;
    $hasSubmittedToggles = old('booking_inquiry_toggles_submitted') !== null;
    $enableBookingChecked = $hasSubmittedToggles
        ? (bool) old('enable_booking')
        : ($toggleIsEdit ? (bool) ($toggleModel->enable_booking ?? true) : true);
    $enableInquiryChecked = $hasSubmittedToggles
        ? (bool) old('enable_inquiry')
        : ($toggleIsEdit ? (bool) ($toggleModel->enable_inquiry ?? true) : true);
@endphp

<input type="hidden" name="booking_inquiry_toggles_submitted" value="1">

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
        <div>
            <span class="block text-xs font-bold text-slate-700">Enable Booking</span>
            <span class="block text-[10px] text-slate-400">Show BOOK option on the public page</span>
        </div>
        <div class="relative inline-flex items-center shrink-0">
            <input type="checkbox" name="enable_booking" id="enable_booking" value="1" {{ $enableBookingChecked ? 'checked' : '' }} class="sr-only peer">
            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
        </div>
    </label>

    <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
        <div>
            <span class="block text-xs font-bold text-slate-700">Enable Inquiry</span>
            <span class="block text-[10px] text-slate-400">Show INQUIRY option on the public page</span>
        </div>
        <div class="relative inline-flex items-center shrink-0">
            <input type="checkbox" name="enable_inquiry" id="enable_inquiry" value="1" {{ $enableInquiryChecked ? 'checked' : '' }} class="sr-only peer">
            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
        </div>
    </label>
</div>
