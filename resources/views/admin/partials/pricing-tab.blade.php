@php
    $pricing = is_array($pricing ?? null) ? $pricing : ($model->pricing_settings ?? []);
    if (!is_array($pricing)) {
        $pricing = [];
    }

    $priceType = old('pricing_settings.price_type', $pricing['price_type'] ?? 'by_person');
    $isFixedPriceMode = $priceType === 'fixed';

    $fixedPriceValue = old('pricing_settings.fixed_price', $pricing['fixed_price'] ?? ($isFixedPriceMode ? ($model->price ?? '') : ''));
    $adultPriceValue = old('pricing_settings.adult_price', $pricing['adult_price'] ?? (!$isFixedPriceMode ? ($model->price ?? '') : ''));
    $child2to5Value = old('pricing_settings.child_2_5_price', $pricing['child_2_5_price'] ?? ($pricing['child_price'] ?? ''));
    $child6to11Value = old('pricing_settings.child_6_11_price', $pricing['child_6_11_price'] ?? '');
    $infantPriceValue = old('pricing_settings.infant_price', $pricing['infant_price'] ?? '');

    $toggleItems = [
        ['key' => 'disable_adult_booking', 'label' => 'Disable adult booking'],
        ['key' => 'disable_child_booking', 'label' => 'Disable child booking'],
        ['key' => 'disable_infant_booking', 'label' => 'Disable infant booking'],
        ['key' => 'disable_adult_name_required', 'label' => 'Disable "Adult Name Required"'],
        ['key' => 'disable_children_name_required', 'label' => 'Disable "Children Name Required"'],
        ['key' => 'disable_infant_name_required', 'label' => 'Disable "Infant Name Required"'],
    ];
@endphp

{{-- Show price by person/fixed & Optional Fixed Price --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="pricing_price_type" class="block text-xs font-semibold text-slate-600 mb-1">Show price by person/fixed</label>
        <select name="pricing_settings[price_type]" id="pricing_price_type" onchange="toggleTourPricingMode()"
            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
            <option value="by_person" {{ !$isFixedPriceMode ? 'selected' : '' }}>Price by person</option>
            <option value="fixed" {{ $isFixedPriceMode ? 'selected' : '' }}>Fixed</option>
        </select>
    </div>

    <div id="fixed-price-wrap" class="{{ $isFixedPriceMode ? '' : 'hidden' }}">
        <label for="pricing_fixed_price" class="block text-xs font-semibold text-slate-600 mb-1">Fixed price</label>
        <input type="number" step="1" min="0" name="pricing_settings[fixed_price]" id="pricing_fixed_price"
            value="{{ $fixedPriceValue }}" placeholder="e.g. 25000"
            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
    </div>
</div>

{{-- Adult Price & Child Prices (2-5y / 6-11y) & Infant Price --}}
<div id="per-person-prices-wrap" class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-slate-100 transition-opacity {{ $isFixedPriceMode ? 'opacity-60' : '' }}">
    <div>
        <label for="pricing_adult_price" class="block text-xs font-semibold text-slate-600 mb-1">Adult price</label>
        <input type="number" step="1" min="0" name="pricing_settings[adult_price]" id="pricing_adult_price"
            value="{{ $adultPriceValue }}" placeholder="e.g. 28000" {{ $isFixedPriceMode ? 'disabled' : '' }}
            class="per-person-price-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
    </div>

    <div>
        <label for="pricing_child_2_5_price" class="block text-xs font-semibold text-slate-600 mb-1">Child price (2-5y)</label>
        <input type="number" step="1" min="0" name="pricing_settings[child_2_5_price]" id="pricing_child_2_5_price"
            value="{{ $child2to5Value }}" placeholder="e.g. 12000" {{ $isFixedPriceMode ? 'disabled' : '' }}
            class="per-person-price-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
    </div>

    <div>
        <label for="pricing_child_6_11_price" class="block text-xs font-semibold text-slate-600 mb-1">Child price (6-11y)</label>
        <input type="number" step="1" min="0" name="pricing_settings[child_6_11_price]" id="pricing_child_6_11_price"
            value="{{ $child6to11Value }}" placeholder="e.g. 20500" {{ $isFixedPriceMode ? 'disabled' : '' }}
            class="per-person-price-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
    </div>

    <div>
        <label for="pricing_infant_price" class="block text-xs font-semibold text-slate-600 mb-1">Infant price</label>
        <input type="number" step="1" min="0" name="pricing_settings[infant_price]" id="pricing_infant_price"
            value="{{ $infantPriceValue }}" placeholder="e.g. 5000" {{ $isFixedPriceMode ? 'disabled' : '' }}
            class="per-person-price-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
    </div>
</div>

{{-- Booking & Guest Name Requirement Toggles --}}
<div class="pt-4 border-t border-slate-100 space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($toggleItems as $toggleItem)
            @php
                $oldToggle = old('pricing_settings.' . $toggleItem['key']);
                $toggleChecked = $oldToggle !== null
                    ? filter_var($oldToggle, FILTER_VALIDATE_BOOLEAN)
                    : !empty($pricing[$toggleItem['key']]);
            @endphp
            <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition">
                <span class="text-xs font-bold text-slate-700 leading-snug">{{ $toggleItem['label'] }}</span>
                <div class="relative inline-flex items-center shrink-0">
                    <input type="hidden" name="pricing_settings[{{ $toggleItem['key'] }}]" value="0">
                    <input type="checkbox" name="pricing_settings[{{ $toggleItem['key'] }}]" id="pricing_{{ $toggleItem['key'] }}" value="1"
                        {{ $toggleChecked ? 'checked' : '' }} class="sr-only peer">
                    <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                </div>
            </label>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
    function toggleTourPricingMode() {
        const mode = document.getElementById('pricing_price_type')?.value || 'by_person';
        const isFixed = mode === 'fixed';
        document.getElementById('fixed-price-wrap')?.classList.toggle('hidden', !isFixed);
        document.getElementById('per-person-prices-wrap')?.classList.toggle('opacity-60', isFixed);

        ['pricing_adult_price', 'pricing_child_2_5_price', 'pricing_child_6_11_price', 'pricing_infant_price'].forEach(function(id) {
            const input = document.getElementById(id);
            if (input) input.disabled = isFixed;
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        toggleTourPricingMode();
    });
</script>
@endpush
