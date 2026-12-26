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
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $isHotels ? 'Fallback / Default Tax (%)' : 'Tax / GST Percentage (%)' }}</label>
                    <input type="number" step="0.01" min="0" max="50" name="tax_percent"
                        value="{{ old('tax_percent', $settings['tax_percent'] ?? ($isHotels ? 18 : 0)) }}"
                        class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                    <p class="text-[10px] text-slate-400 mt-1">{{ $isHotels ? 'Used when no room-rate tax slab matches or when no slabs are defined.' : 'Applied automatically during ' . strtolower($singularTitle) . ' booking checkout & admin entry.' }}</p>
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
                @php
                    $hotelTaxSlabs = old('tax_slabs', $settings['tax_slabs'] ?? []);
                    if (!is_array($hotelTaxSlabs)) {
                        $hotelTaxSlabs = [];
                    }
                    $hotelTaxSlabs = array_values($hotelTaxSlabs);
                @endphp
                <input type="hidden" name="tax_slabs_submitted" value="1">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-percent text-primary text-[11px]"></i>
                                Dynamic Room-Rate Tax Slabs
                            </h4>
                            <p class="text-[10px] text-slate-500 mt-0.5">Tax % is automatically chosen per room-night tariff. Leave Max Rate blank for "and above".</p>
                        </div>
                        <button type="button" onclick="addHotelTaxSlabRow()"
                            class="px-3 py-1.5 bg-white hover:bg-blue-50 text-primary border border-blue-200 rounded-lg text-[11px] font-semibold transition inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
                            <i class="fa-solid fa-plus text-[10px]"></i> Add Slab
                        </button>
                    </div>

                    <div id="hotel-tax-slabs-container" class="space-y-2">
                        @foreach($hotelTaxSlabs as $sIdx => $slab)
                            <div class="hotel-tax-slab-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end bg-white p-3 rounded-lg border border-slate-200">
                                <div class="sm:col-span-4">
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Min Rate (₹ / night) <span class="text-rose-500">*</span></label>
                                    <input type="number" step="0.01" min="0" name="tax_slabs[{{ $sIdx }}][min_rate]"
                                        value="{{ $slab['min_rate'] ?? 0 }}" required
                                        class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Max Rate (₹ / night)</label>
                                    <input type="number" step="0.01" min="0" name="tax_slabs[{{ $sIdx }}][max_rate]"
                                        value="{{ $slab['max_rate'] ?? '' }}" placeholder="No limit (∞)"
                                        class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Tax / GST (%) <span class="text-rose-500">*</span></label>
                                    <input type="number" step="0.01" min="0" max="50" name="tax_slabs[{{ $sIdx }}][tax_percent]"
                                        value="{{ $slab['tax_percent'] ?? 0 }}" required
                                        class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div class="sm:col-span-1 flex justify-end">
                                    <button type="button" onclick="removeHotelTaxSlabRow(this)"
                                        class="w-8 h-8 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                                        title="Remove Slab" aria-label="Remove Slab">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p id="hotel-tax-slabs-empty" class="{{ count($hotelTaxSlabs) > 0 ? 'hidden ' : '' }}text-[11px] text-slate-400 italic py-1">
                        No slabs configured — fallback tax percentage above will apply to all room rates.
                    </p>
                </div>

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
@if($isHotels)
@push('scripts')
<script>
    let hotelTaxSlabCounter = {{ count(old('tax_slabs', $settings['tax_slabs'] ?? [])) }};

    function syncHotelTaxSlabsEmptyState() {
        const rows = document.querySelectorAll('#hotel-tax-slabs-container .hotel-tax-slab-row');
        const emptyEl = document.getElementById('hotel-tax-slabs-empty');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', rows.length > 0);
        }
    }

    function addHotelTaxSlabRow() {
        const container = document.getElementById('hotel-tax-slabs-container');
        if (!container) return;

        const idx = hotelTaxSlabCounter++;
        const existingMaxInputs = Array.from(container.querySelectorAll('input[name$="[max_rate]"]'));
        const lastMaxVal = existingMaxInputs.length ? parseFloat(existingMaxInputs[existingMaxInputs.length - 1].value) : NaN;
        const suggestedMin = !Number.isNaN(lastMaxVal) ? Math.round((lastMaxVal + 1) * 100) / 100 : '';

        const row = document.createElement('div');
        row.className = 'hotel-tax-slab-row grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end bg-white p-3 rounded-lg border border-slate-200';
        row.innerHTML = `
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Min Rate (₹ / night) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0" name="tax_slabs[${idx}][min_rate]"
                    value="${suggestedMin}" required placeholder="e.g. 1001"
                    class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Max Rate (₹ / night)</label>
                <input type="number" step="0.01" min="0" name="tax_slabs[${idx}][max_rate]"
                    value="" placeholder="No limit (∞)"
                    class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-semibold text-slate-500 mb-1">Tax / GST (%) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0" max="50" name="tax_slabs[${idx}][tax_percent]"
                    value="" required placeholder="e.g. 12"
                    class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
            <div class="sm:col-span-1 flex justify-end">
                <button type="button" onclick="removeHotelTaxSlabRow(this)"
                    class="w-8 h-8 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                    title="Remove Slab" aria-label="Remove Slab">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                </button>
            </div>
        `;
        container.appendChild(row);
        syncHotelTaxSlabsEmptyState();
    }

    async function removeHotelTaxSlabRow(btn) {
        const row = btn?.closest('.hotel-tax-slab-row');
        if (!row) return;

        const minVal = row.querySelector('input[name$="[min_rate]"]')?.value || '0';
        const maxVal = row.querySelector('input[name$="[max_rate]"]')?.value || '∞';
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({
                title: 'Remove Tax Slab',
                message: `Are you sure you want to remove the ₹${minVal} – ${maxVal === '∞' ? 'above' : '₹' + maxVal} tax slab?`,
            })
            : window.confirm('Are you sure you want to remove this tax slab?');
        if (!confirmed) return;

        row.remove();
        syncHotelTaxSlabsEmptyState();
    }
</script>
@endpush
@endif
@endsection
