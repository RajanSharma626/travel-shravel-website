@php
    $savedAvailability = [];
    $oldJson = old('availability_json');
    if (is_string($oldJson) && $oldJson !== '') {
        $decodedOld = json_decode($oldJson, true);
        if (is_array($decodedOld)) {
            $savedAvailability = $decodedOld;
        }
    } elseif (isset($model) && is_array($model->availability ?? null)) {
        $savedAvailability = $model->availability;
    }

    $defaultUnavailable = !empty($defaultUnavailable);
    $availDefaults = [
        'adult_price' => isset($defaultAdultPrice) && $defaultAdultPrice !== '' ? (float) $defaultAdultPrice : null,
        'child_2_5_price' => isset($defaultChild2to5Price) && $defaultChild2to5Price !== '' ? (float) $defaultChild2to5Price : null,
        'child_6_11_price' => isset($defaultChild6to11Price) && $defaultChild6to11Price !== '' ? (float) $defaultChild6to11Price : null,
        'infant_price' => isset($defaultInfantPrice) && $defaultInfantPrice !== '' ? (float) $defaultInfantPrice : null,
    ];

    $pricing = is_array($pricing ?? null) ? $pricing : ($model->pricing_settings ?? []);
    if (!is_array($pricing)) {
        $pricing = [];
    }

    $savedDefaultDiscounts = old('pricing_settings.adult_discounts', $pricing['adult_discounts'] ?? []);
    if (!is_array($savedDefaultDiscounts)) {
        $savedDefaultDiscounts = [];
    }
    $savedDefaultDiscounts = array_values(array_filter($savedDefaultDiscounts, fn ($r) => is_array($r)));

    $toggleItems = [
        ['key' => 'disable_adult_booking', 'label' => 'Disable adult booking'],
        ['key' => 'disable_child_booking', 'label' => 'Disable child booking'],
        ['key' => 'disable_infant_booking', 'label' => 'Disable infant booking'],
        ['key' => 'disable_adult_name_required', 'label' => 'Disable "Adult Name Required"'],
        ['key' => 'disable_children_name_required', 'label' => 'Disable "Children Name Required"'],
        ['key' => 'disable_infant_name_required', 'label' => 'Disable "Infant Name Required"'],
    ];
@endphp

<style>
    .avail-day-cell[data-range-in="1"] {
        background-color: rgba(219, 234, 254, 0.58) !important;
        box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.42);
    }
    .avail-day-cell[data-range-weekly-excluded="1"] {
        background-color: rgba(239, 246, 255, 0.45) !important;
        box-shadow: inset 0 0 0 1px rgba(147, 197, 253, 0.5);
        opacity: 0.78;
    }
    .avail-day-cell[data-range-endpoint="1"] {
        background-color: rgba(191, 219, 254, 0.85) !important;
        box-shadow: inset 0 0 0 2px #0A4C95;
    }
    .avail-day-cell[data-hover-preview="1"] {
        background-color: rgba(219, 234, 254, 0.72) !important;
        box-shadow: inset 0 0 0 1px rgba(37, 99, 235, 0.52);
    }
    .avail-day-cell[data-hover-endpoint="1"] {
        background-color: rgba(191, 219, 254, 0.92) !important;
        box-shadow: inset 0 0 0 2px #0A4C95;
    }
    .avail-day-cell[data-hover-endpoint="1"] .avail-day-num {
        width: 1.25rem;
        height: 1.25rem;
        border-radius: 9999px;
        background-color: #0A4C95;
        color: #ffffff !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>

<input type="hidden" name="availability_json" id="availability-json-input" value="{{ json_encode($savedAvailability, JSON_UNESCAPED_UNICODE) }}">

<div class="space-y-5" id="availability-manager">
    <div class="space-y-5">
        {{-- Top: Single Date, Bulk Edit & Weekly Edit Form --}}
        <div class="w-full bg-white border border-slate-200 rounded-xl overflow-hidden">
            {{-- Mode Switcher --}}
            <div class="flex flex-wrap border-b border-slate-200 bg-slate-50/80 px-2 pt-2 gap-1">
                <button type="button" data-avail-mode="single" onclick="switchAvailEditMode('single')"
                    class="avail-mode-btn py-2 px-4 text-xs font-bold text-primary bg-white rounded-t-lg -mb-px border-x border-t border-slate-200 border-b-2 border-b-primary transition cursor-pointer">
                    Single Date Edit
                </button>
                <button type="button" data-avail-mode="bulk" onclick="switchAvailEditMode('bulk')"
                    class="avail-mode-btn py-2 px-4 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-t-lg -mb-px border-b-2 border-transparent transition cursor-pointer">
                    Bulk Edit
                </button>
                <button type="button" data-avail-mode="weekly" onclick="switchAvailEditMode('weekly')"
                    class="avail-mode-btn py-2 px-4 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-t-lg -mb-px border-b-2 border-transparent transition cursor-pointer">
                    Weekly Edit
                </button>
                <button type="button" data-avail-mode="discounts" onclick="switchAvailEditMode('discounts')"
                    class="avail-mode-btn py-2 px-4 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-t-lg -mb-px border-b-2 border-transparent transition cursor-pointer">
                    Discount Rules
                </button>
            </div>

            {{-- Mode 1: Single Date Edit --}}
            <div data-avail-panel="single" class="avail-mode-panel p-4 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div>
                        <label for="avail-single-date" class="block text-xs font-semibold text-slate-600 mb-1">Selected Date</label>
                        <input type="date" id="avail-single-date" min="{{ date('Y-m-d') }}" onchange="selectAvailCalendarDate(this.value)"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>

                    <div>
                        <label for="avail-single-adult" class="block text-xs font-semibold text-slate-600 mb-1">Adult price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-single-adult" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="{{ $availDefaults['adult_price'] ?? 'Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>

                    <div>
                        <label for="avail-single-discount-adult" class="block text-xs font-semibold text-slate-600 mb-1">Discount adult price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-single-discount-adult" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="Optional"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>

                    <div>
                        <label for="avail-single-child-6-11" class="block text-xs font-semibold text-slate-600 mb-1">Child (6-11y) (₹)</label>
                        <input type="number" step="1" min="0" id="avail-single-child-6-11" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="{{ $availDefaults['child_6_11_price'] ?? 'Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>

                    <div>
                        <label for="avail-single-child-2-5" class="block text-xs font-semibold text-slate-600 mb-1">Child (2-5y) (₹)</label>
                        <input type="number" step="1" min="0" id="avail-single-child-2-5" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="{{ $availDefaults['child_2_5_price'] ?? 'Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>

                    <div>
                        <label for="avail-single-infant" class="block text-xs font-semibold text-slate-600 mb-1">Infant price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-single-infant" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="{{ $availDefaults['infant_price'] ?? 'Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-amber-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-handshake text-amber-600 text-[10px]"></i> Agent / Partner Prices (Optional)
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label for="avail-single-agent-adult" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Adult (₹)</label>
                            <input type="number" step="1" min="0" id="avail-single-agent-adult" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="Same as Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-single-agent-discount-adult" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Disc. Adult (₹)</label>
                            <input type="number" step="1" min="0" id="avail-single-agent-discount-adult" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="Optional"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-single-agent-child-6-11" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(6-11y) (₹)</label>
                            <input type="number" step="1" min="0" id="avail-single-agent-child-6-11" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="Same as Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-single-agent-child-2-5" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(2-5y) (₹)</label>
                            <input type="number" step="1" min="0" id="avail-single-agent-child-2-5" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="Same as Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-single-agent-infant" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Infant (₹)</label>
                            <input type="number" step="1" min="0" id="avail-single-agent-infant" oninput="applySingleAvailEdit(true)" onchange="applySingleAvailEdit(true)" placeholder="Same as Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mode 2: Bulk Edit --}}
            <div data-avail-panel="bulk" class="avail-mode-panel hidden p-4 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="avail-bulk-from" class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
                        <input type="date" id="avail-bulk-from" min="{{ date('Y-m-d') }}" oninput="syncCalendarFromRangeInputs('bulk')" onchange="syncCalendarFromRangeInputs('bulk')"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-bulk-to" class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
                        <input type="date" id="avail-bulk-to" min="{{ date('Y-m-d') }}" oninput="syncCalendarFromRangeInputs('bulk')" onchange="syncCalendarFromRangeInputs('bulk')"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label for="avail-bulk-adult" class="block text-xs font-semibold text-slate-600 mb-1">Adult price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-bulk-adult" placeholder="{{ $availDefaults['adult_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-bulk-discount-adult" class="block text-xs font-semibold text-slate-600 mb-1">Discount adult price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-bulk-discount-adult" placeholder="Optional"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-bulk-child-6-11" class="block text-xs font-semibold text-slate-600 mb-1">Child (6-11y) (₹)</label>
                        <input type="number" step="1" min="0" id="avail-bulk-child-6-11" placeholder="{{ $availDefaults['child_6_11_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-bulk-child-2-5" class="block text-xs font-semibold text-slate-600 mb-1">Child (2-5y) (₹)</label>
                        <input type="number" step="1" min="0" id="avail-bulk-child-2-5" placeholder="{{ $availDefaults['child_2_5_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-bulk-infant" class="block text-xs font-semibold text-slate-600 mb-1">Infant price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-bulk-infant" placeholder="{{ $availDefaults['infant_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-amber-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-handshake text-amber-600 text-[10px]"></i> Agent / Partner Prices (Optional)
                        </span>
                        <span class="text-[10px] text-amber-700/80">Leave blank to keep existing or fall back to Normal</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label for="avail-bulk-agent-adult" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Adult (₹)</label>
                            <input type="number" step="1" min="0" id="avail-bulk-agent-adult" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-bulk-agent-discount-adult" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Disc. Adult (₹)</label>
                            <input type="number" step="1" min="0" id="avail-bulk-agent-discount-adult" placeholder="Optional"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-bulk-agent-child-6-11" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(6-11y) (₹)</label>
                            <input type="number" step="1" min="0" id="avail-bulk-agent-child-6-11" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-bulk-agent-child-2-5" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(2-5y) (₹)</label>
                            <input type="number" step="1" min="0" id="avail-bulk-agent-child-2-5" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-bulk-agent-infant" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Infant (₹)</label>
                            <input type="number" step="1" min="0" id="avail-bulk-agent-infant" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="clearRangeAvailOverrides()"
                        class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">
                        Clear Range
                    </button>
                    <button type="button" onclick="applyBulkAvailEdit()"
                        class="py-2 px-5 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-layer-group text-[10px]"></i> Apply Bulk Edit
                    </button>
                </div>
            </div>

            {{-- Mode 3: Weekly Edit --}}
            <div data-avail-panel="weekly" class="avail-mode-panel hidden p-4 space-y-4">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                    <div class="lg:col-span-3">
                        <label for="avail-weekly-from" class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
                        <input type="date" id="avail-weekly-from" min="{{ date('Y-m-d') }}" oninput="syncCalendarFromRangeInputs('weekly')" onchange="syncCalendarFromRangeInputs('weekly')"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div class="lg:col-span-3">
                        <label for="avail-weekly-to" class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
                        <input type="date" id="avail-weekly-to" min="{{ date('Y-m-d') }}" oninput="syncCalendarFromRangeInputs('weekly')" onchange="syncCalendarFromRangeInputs('weekly')"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div class="lg:col-span-6">
                        <div class="flex items-center justify-between mb-1">
                            <span class="block text-xs font-semibold text-slate-600">Days of Week</span>
                            <div class="flex items-center gap-1.5 text-[10px]">
                                <button type="button" onclick="setWeeklyDayPreset([1,2,3,4,5])" class="text-primary hover:underline font-semibold cursor-pointer">Weekdays</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" onclick="setWeeklyDayPreset([0,6])" class="text-primary hover:underline font-semibold cursor-pointer">Weekends</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-7 gap-1">
                            @foreach ([0 => 'Sun', 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'] as $wdNum => $wdLabel)
                                <label class="cursor-pointer select-none">
                                    <input type="checkbox" value="{{ $wdNum }}" onchange="renderAvailCalendar()" class="avail-weekly-day sr-only peer" {{ in_array($wdNum, [5, 6], true) ? 'checked' : '' }}>
                                    <span class="block text-center py-2 rounded-lg border border-slate-200 bg-slate-50 text-[10px] font-semibold text-slate-600 peer-checked:bg-primary peer-checked:text-white peer-checked:border-primary transition">
                                        {{ $wdLabel }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label for="avail-weekly-adult" class="block text-xs font-semibold text-slate-600 mb-1">Adult price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-weekly-adult" placeholder="{{ $availDefaults['adult_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-weekly-discount-adult" class="block text-xs font-semibold text-slate-600 mb-1">Discount adult price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-weekly-discount-adult" placeholder="Optional"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-weekly-child-6-11" class="block text-xs font-semibold text-slate-600 mb-1">Child (6-11y) (₹)</label>
                        <input type="number" step="1" min="0" id="avail-weekly-child-6-11" placeholder="{{ $availDefaults['child_6_11_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-weekly-child-2-5" class="block text-xs font-semibold text-slate-600 mb-1">Child (2-5y) (₹)</label>
                        <input type="number" step="1" min="0" id="avail-weekly-child-2-5" placeholder="{{ $availDefaults['child_2_5_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                    <div>
                        <label for="avail-weekly-infant" class="block text-xs font-semibold text-slate-600 mb-1">Infant price (₹)</label>
                        <input type="number" step="1" min="0" id="avail-weekly-infant" placeholder="{{ $availDefaults['infant_price'] ?? 'Keep / Default' }}"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-amber-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-handshake text-amber-600 text-[10px]"></i> Agent / Partner Prices (Optional)
                        </span>
                        <span class="text-[10px] text-amber-700/80">Leave blank to keep existing or fall back to Normal</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label for="avail-weekly-agent-adult" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Adult (₹)</label>
                            <input type="number" step="1" min="0" id="avail-weekly-agent-adult" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-weekly-agent-discount-adult" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Disc. Adult (₹)</label>
                            <input type="number" step="1" min="0" id="avail-weekly-agent-discount-adult" placeholder="Optional"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-weekly-agent-child-6-11" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(6-11y) (₹)</label>
                            <input type="number" step="1" min="0" id="avail-weekly-agent-child-6-11" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-weekly-agent-child-2-5" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(2-5y) (₹)</label>
                            <input type="number" step="1" min="0" id="avail-weekly-agent-child-2-5" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-weekly-agent-infant" class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Infant (₹)</label>
                            <input type="number" step="1" min="0" id="avail-weekly-agent-infant" placeholder="Keep / Normal"
                                class="w-full px-3 py-1.5 border border-amber-200 bg-white rounded-lg text-xs focus:ring-2 focus:ring-amber-400 focus:border-transparent outline-none transition">
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="clearWeeklyAvailOverrides()"
                        class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">
                        Clear Matching
                    </button>
                    <button type="button" onclick="applyWeeklyAvailEdit()"
                        class="py-2 px-5 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-calendar-week text-[10px]"></i> Apply Weekly Edit
                    </button>
                </div>
            </div>

            {{-- Mode 4: Day-Wise Adult-Count Discount Rules --}}
            <div data-avail-panel="discounts" class="avail-mode-panel hidden p-4 space-y-4">
                <input type="hidden" name="pricing_settings[adult_discounts_submitted]" value="1">

                <div class="space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-calendar-days text-primary text-[11px]"></i> Day-Wise Custom Discounts
                            </h4>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                Select a date or range below (or click / Shift+Click dates on the calendar) to set adult-count discounts for those specific days.
                            </p>
                        </div>
                        <button type="button" onclick="addDiscountRuleRow('daywise')"
                            class="px-3.5 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                            <i class="fa-solid fa-plus text-[11px]"></i> Add Condition
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="avail-discount-from" class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
                            <input type="date" id="avail-discount-from" min="{{ date('Y-m-d') }}" oninput="syncCalendarFromDiscountRange()" onchange="syncCalendarFromDiscountRange()"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        </div>
                        <div>
                            <label for="avail-discount-to" class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
                            <input type="date" id="avail-discount-to" min="{{ date('Y-m-d') }}" oninput="syncCalendarFromDiscountRange()" onchange="syncCalendarFromDiscountRange()"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
                        </div>
                    </div>

                    <div id="avail-daywise-discounts-container" class="space-y-2.5"></div>
                    <div id="avail-daywise-discounts-empty" class="p-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 text-center text-xs text-slate-400">
                        No custom adult-count discounts loaded for this date. Click <span class="font-semibold text-slate-600">+ Add Condition</span> to add one.
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button type="button" onclick="clearDaywiseDiscounts()"
                            class="py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer">
                            Clear Day Discounts
                        </button>
                        <button type="button" onclick="applyDaywiseDiscounts()"
                            class="py-2 px-5 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i> Apply Day-Wise Discounts
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Full-Width Calendar View --}}
        <div class="w-full bg-white border border-slate-200 rounded-xl overflow-hidden">
            {{-- Month / Year Header --}}
            <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <button type="button" id="avail-cal-prev-btn" onclick="shiftAvailCalendarMonth(-1)" aria-label="Previous month"
                        class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-white text-slate-600 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-chevron-left text-[11px]"></i>
                    </button>
                    <select id="avail-cal-month" onchange="setAvailCalendarFromControls()"
                        class="pl-3 pr-8 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 bg-white outline-none focus:border-primary cursor-pointer">
                        @foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $mIdx => $mName)
                            <option value="{{ $mIdx }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select id="avail-cal-year" onchange="setAvailCalendarFromControls()"
                        class="pl-3 pr-8 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 bg-white outline-none focus:border-primary cursor-pointer">
                        @for ($yr = (int) date('Y'); $yr <= (int) date('Y') + 4; $yr++)
                            <option value="{{ $yr }}">{{ $yr }}</option>
                        @endfor
                    </select>
                    <button type="button" onclick="shiftAvailCalendarMonth(1)" aria-label="Next month"
                        class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-chevron-right text-[11px]"></i>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div id="avail-range-pill" class="hidden inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-primary text-[11px] font-semibold">
                        <i class="fa-solid fa-calendar-week text-[10px]"></i>
                        <span id="avail-range-pill-text"></span>
                        <button type="button" onclick="clearAvailRangeSelection()" title="Clear range selection"
                            class="w-4 h-4 rounded-full hover:bg-blue-200/70 inline-flex items-center justify-center text-primary transition cursor-pointer">
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                        </button>
                    </div>

                    <button type="button" onclick="jumpAvailCalendarToday()"
                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-blue-50 hover:text-primary text-slate-600 text-[11px] font-semibold transition cursor-pointer">
                        Today
                    </button>
                </div>
            </div>

            {{-- Weekday Headers --}}
            <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50/40 text-center">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $wd)
                    <div class="py-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $wd }}</div>
                @endforeach
            </div>

            {{-- Calendar Day Cells --}}
            <div id="avail-calendar-grid" onmouseleave="clearAvailRangeHover()" class="grid grid-cols-7 bg-slate-200 gap-px"></div>

            <div class="px-4 py-2.5 bg-slate-50/60 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500">
                <span>Click any date to edit it. Hold <kbd class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-semibold">Shift</kbd> + Click to select a range.</span>
                <span id="avail-selected-feedback" class="font-semibold text-primary"></span>
            </div>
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
</div>

@push('scripts')
<script>
    (function() {
        let availabilityMap = @json($savedAvailability);
        if (!availabilityMap || typeof availabilityMap !== 'object' || Array.isArray(availabilityMap)) {
            availabilityMap = {};
        }

        const availDefaults = @json($availDefaults);
        const defaultUnavailableMode = @json($defaultUnavailable);
        const initialDefaultDiscounts = @json($savedDefaultDiscounts);
        let discountRowCounter = 0;

        function formatDiscountRuleBadge(rule) {
            if (!rule || typeof rule !== 'object') return '';
            const minA = parseInt(rule.min_adults, 10);
            const val = parseFloat(rule.discount_value);
            if (!minA || minA < 1 || Number.isNaN(val) || val <= 0) return '';
            if (rule.discount_type === 'percent') {
                return `${minA}+A: -${val}%`;
            }
            if (rule.discount_type === 'per_adult') {
                return `${minA}+A: -₹${Math.round(val).toLocaleString('en-IN')}/A`;
            }
            return `${minA}+A: -₹${Math.round(val).toLocaleString('en-IN')}`;
        }

        function collectDiscountRulesFromContainer(mode) {
            const container = document.getElementById(`avail-${mode}-discounts-container`);
            if (!container) return [];
            const byMin = {};
            container.querySelectorAll('.avail-discount-row').forEach(function(row) {
                const minA = parseInt(row.querySelector('.disc-min-adults')?.value || '0', 10);
                const val = parseFloat(row.querySelector('.disc-value')?.value || '0');
                const type = row.querySelector('.disc-type')?.value || 'fixed';
                if (minA >= 1 && !Number.isNaN(val) && val > 0) {
                    byMin[minA] = {
                        min_adults: minA,
                        discount_type: ['fixed', 'per_adult', 'percent'].includes(type) ? type : 'fixed',
                        discount_value: type === 'percent' ? Math.min(100, val) : val,
                    };
                }
            });
            return Object.keys(byMin)
                .map(Number)
                .sort((a, b) => a - b)
                .map(k => byMin[k]);
        }

        function updateDiscountContainerEmptyState(mode) {
            const container = document.getElementById(`avail-${mode}-discounts-container`);
            const emptyEl = document.getElementById(`avail-${mode}-discounts-empty`);
            if (!container || !emptyEl) return;
            emptyEl.classList.toggle('hidden', container.querySelectorAll('.avail-discount-row').length > 0);
        }

        function updateDefaultDiscountEmptyState() {
            updateDiscountContainerEmptyState('default');
        }

        window.addDiscountRuleRow = function(mode, rule = null, skipLiveSync = false) {
            const container = document.getElementById(`avail-${mode}-discounts-container`);
            if (!container) return;

            const idx = discountRowCounter++;
            const row = document.createElement('div');
            row.className = 'avail-discount-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-slate-50 border border-slate-200 rounded-lg p-2.5';

            const isDefaultMode = mode === 'default';
            const minVal = rule && rule.min_adults !== undefined && rule.min_adults !== null ? rule.min_adults : '';
            const discVal = rule && rule.discount_value !== undefined && rule.discount_value !== null ? rule.discount_value : '';
            const discType = rule && ['fixed', 'per_adult', 'percent'].includes(rule.discount_type) ? rule.discount_type : 'fixed';

            const minNameAttr = isDefaultMode ? `name="pricing_settings[adult_discounts][${idx}][min_adults]"` : '';
            const valNameAttr = isDefaultMode ? `name="pricing_settings[adult_discounts][${idx}][discount_value]"` : '';
            const typeHiddenInput = isDefaultMode
                ? `<input type="hidden" name="pricing_settings[adult_discounts][${idx}][discount_type]" value="${discType}" class="disc-type">`
                : `<input type="hidden" value="${discType}" class="disc-type">`;

            row.innerHTML = `
                <div class="sm:col-span-6">
                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">When Adult Count &ge;</label>
                    <input type="number" min="1" step="1" ${minNameAttr} value="${minVal}" placeholder="e.g. 4"
                        class="disc-min-adults w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <div class="sm:col-span-5">
                    <label class="block text-[10px] font-semibold text-slate-500 mb-1">Discount (₹)</label>
                    <div class="relative">
                        <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                        <input type="number" min="0" step="0.01" ${valNameAttr} value="${discVal}" placeholder="e.g. 500"
                            class="disc-value w-full pl-6 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                    </div>
                    ${typeHiddenInput}
                </div>
                <div class="sm:col-span-1 flex justify-end sm:pt-4">
                    <button type="button" class="disc-remove-btn w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer" title="Remove Condition" aria-label="Remove Condition">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            `;

            row.querySelector('.disc-remove-btn')?.addEventListener('click', async function() {
                const minA = row.querySelector('.disc-min-adults')?.value?.trim() || '';
                const val = row.querySelector('.disc-value')?.value?.trim() || '';
                const itemLabel = (minA || val) ? `${minA ? minA + '+ Adults' : 'Condition'}${val ? ' (₹' + val + ' off)' : ''}` : '';
                const confirmed = typeof window.confirmAdminRemove === 'function'
                    ? await window.confirmAdminRemove({
                        title: 'Remove Discount Condition',
                        message: 'Are you sure you want to remove this discount condition?',
                        item: itemLabel,
                    })
                    : window.confirm('Are you sure you want to remove this discount condition?');
                if (!confirmed) return;

                row.remove();
                if (mode === 'default' || mode === 'daywise') updateDiscountContainerEmptyState(mode);
                if (mode === 'single') window.applySingleAvailEdit(true);
            });

            if (mode === 'single') {
                row.querySelectorAll('input, select').forEach(function(el) {
                    el.addEventListener('input', function() { window.applySingleAvailEdit(true); });
                    el.addEventListener('change', function() { window.applySingleAvailEdit(true); });
                });
            }

            container.appendChild(row);
            if (mode === 'default' || mode === 'daywise') updateDiscountContainerEmptyState(mode);
            if (mode === 'single' && !skipLiveSync) {
                window.applySingleAvailEdit(true);
            }
        };

        window.copyDefaultDiscountsToMode = function(targetMode) {
            const defaults = collectDiscountRulesFromContainer('default');
            const container = document.getElementById(`avail-${targetMode}-discounts-container`);
            if (!container) return;
            container.innerHTML = '';
            defaults.forEach(function(rule) {
                window.addDiscountRuleRow(targetMode, rule, true);
            });
            if (targetMode === 'daywise') {
                updateDiscountContainerEmptyState('daywise');
            }
            if (targetMode === 'single') {
                window.applySingleAvailEdit(true);
            }
        };

        window.loadDaywiseDiscountsForDate = function(dateKey) {
            const container = document.getElementById('avail-daywise-discounts-container');
            if (!container) return;
            container.innerHTML = '';
            const entry = dateKey ? (availabilityMap[dateKey] || null) : null;
            const rules = Array.isArray(entry?.adult_discounts) ? entry.adult_discounts : [];
            rules.forEach(function(rule) {
                window.addDiscountRuleRow('daywise', rule, true);
            });
            updateDiscountContainerEmptyState('daywise');
        };

        window.syncCalendarFromDiscountRange = function() {
            const fromStr = document.getElementById('avail-discount-from')?.value || '';
            const toStr = document.getElementById('avail-discount-to')?.value || fromStr;
            if (fromStr && toStr && fromStr <= toStr) {
                availRangeAnchor = fromStr;
                availRangeEnd = toStr;
                if (fromStr === toStr) {
                    selectedSingleDate = fromStr;
                    window.loadDaywiseDiscountsForDate(fromStr);
                }
            } else {
                availRangeAnchor = null;
                availRangeEnd = null;
            }
            renderAvailCalendar();
        };

        window.applyDaywiseDiscounts = function() {
            const fromStr = document.getElementById('avail-discount-from')?.value || '';
            const toStr = document.getElementById('avail-discount-to')?.value || fromStr;
            const fromDate = parseYmd(fromStr);
            const toDate = parseYmd(toStr);
            const todayStr = formatYmd(new Date());
            if (!fromDate || !toDate || fromDate > toDate) {
                alert('Please select a valid From Date and To Date range.');
                return;
            }
            if (fromStr < todayStr) {
                alert('Past dates cannot be changed. Please select today or future dates.');
                return;
            }

            const rules = collectDiscountRulesFromContainer('daywise');
            if (rules.length === 0) {
                alert('Please add at least one valid discount condition (Adult count >= 1 and Discount > 0).');
                return;
            }

            let appliedCount = 0;
            for (let cursor = new Date(fromDate); cursor <= toDate && appliedCount < 1100; cursor.setDate(cursor.getDate() + 1)) {
                const key = formatYmd(cursor);
                const prev = availabilityMap[key] || {};
                const hasPositive = ['adult_price', 'discount_adult_price', 'child_2_5_price', 'child_6_11_price', 'infant_price']
                    .some(k => prev[k] !== null && prev[k] !== undefined && Number(prev[k]) > 0);
                availabilityMap[key] = {
                    is_available: prev.is_available === false ? false : hasPositive,
                    adult_price: prev.adult_price ?? null,
                    discount_adult_price: prev.discount_adult_price ?? null,
                    child_2_5_price: prev.child_2_5_price ?? null,
                    child_6_11_price: prev.child_6_11_price ?? null,
                    infant_price: prev.infant_price ?? null,
                    adult_discounts: rules,
                };
                appliedCount++;
            }

            syncAvailabilityHiddenInput();
            renderAvailCalendar();
            const fb = document.getElementById('avail-selected-feedback');
            if (fb) fb.textContent = `Applied day-wise discount rules to ${appliedCount} day(s)`;
        };

        window.clearDaywiseDiscounts = async function() {
            const fromStr = document.getElementById('avail-discount-from')?.value || '';
            const toStr = document.getElementById('avail-discount-to')?.value || fromStr;
            const fromDate = parseYmd(fromStr);
            const toDate = parseYmd(toStr);
            const todayStr = formatYmd(new Date());
            if (!fromDate || !toDate || fromDate > toDate) {
                alert('Please select a valid From Date and To Date range.');
                return;
            }
            if (fromStr < todayStr) {
                alert('Past dates cannot be changed. Please select today or future dates.');
                return;
            }

            const confirmed = typeof window.confirmAdminRemove === 'function'
                ? await window.confirmAdminRemove({
                    title: 'Clear Day-Wise Discounts',
                    message: fromStr === toStr
                        ? `Remove custom adult-count discounts from ${fromStr}?`
                        : `Remove custom adult-count discounts from ${fromStr} to ${toStr}?`,
                    confirmText: 'Yes, Clear',
                })
                : window.confirm(`Clear custom adult-count discounts from ${fromStr} to ${toStr}?`);
            if (!confirmed) return;

            for (let cursor = new Date(fromDate); cursor <= toDate; cursor.setDate(cursor.getDate() + 1)) {
                const key = formatYmd(cursor);
                const prev = availabilityMap[key];
                if (!prev || typeof prev !== 'object') continue;
                const allPricesNull = ['adult_price', 'discount_adult_price', 'child_2_5_price', 'child_6_11_price', 'infant_price']
                    .every(k => prev[k] === null || prev[k] === undefined || prev[k] === '');
                if (allPricesNull) {
                    delete availabilityMap[key];
                } else {
                    delete prev.adult_discounts;
                }
            }

            const container = document.getElementById('avail-daywise-discounts-container');
            if (container) container.innerHTML = '';
            updateDiscountContainerEmptyState('daywise');
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
            const fb = document.getElementById('avail-selected-feedback');
            if (fb) fb.textContent = 'Cleared day-wise discount rules';
        };

        function hasAvailEntryAmount(entry) {
            if (!entry || typeof entry !== 'object') return false;
            return [
                'adult_price', 'discount_adult_price', 'child_2_5_price', 'child_6_11_price', 'infant_price',
                'agent_adult_price', 'agent_discount_adult_price', 'agent_child_2_5_price', 'agent_child_6_11_price', 'agent_infant_price'
            ].some((key) => {
                const raw = entry[key];
                return raw !== null && raw !== undefined && raw !== '' && Number(raw) > 0;
            });
        }

        function isAvailEntryOpen(entry) {
            if (!entry || typeof entry !== 'object') return false;
            if (entry.is_available === false) return false;
            return defaultUnavailableMode ? hasAvailEntryAmount(entry) : true;
        }
        const now = new Date();
        let calYear = now.getFullYear();
        let calMonth = now.getMonth();
        let selectedSingleDate = formatYmd(now);
        let activeAvailMode = 'single';
        let availRangeAnchor = null;
        let availRangeEnd = null;
        let availHoverDate = null;
        let availShiftHeld = false;
        let lastGridHoverDate = null;

        function getHoverAnchorDate() {
            const todayStr = formatYmd(new Date());
            const rawAnchor = selectedSingleDate || availRangeAnchor || todayStr;
            if (!rawAnchor) return null;
            return rawAnchor < todayStr ? todayStr : rawAnchor;
        }

        function isHoverPreviewActive() {
            return availShiftHeld && Boolean(lastGridHoverDate);
        }

        function getCommittedRange() {
            if (availRangeAnchor && availRangeEnd) {
                return availRangeAnchor <= availRangeEnd
                    ? { start: availRangeAnchor, end: availRangeEnd, picking: false }
                    : { start: availRangeEnd, end: availRangeAnchor, picking: false };
            }
            if (activeAvailMode === 'bulk' || activeAvailMode === 'weekly' || activeAvailMode === 'discounts') {
                const prefix = activeAvailMode === 'weekly' ? 'weekly' : (activeAvailMode === 'discounts' ? 'discount' : 'bulk');
                const f = document.getElementById(`avail-${prefix}-from`)?.value || '';
                const t = document.getElementById(`avail-${prefix}-to`)?.value || '';
                if (f && t && f <= t) {
                    return { start: f, end: t, picking: false };
                }
            }
            return null;
        }

        function getActiveVisualRange() {
            const todayStr = formatYmd(new Date());
            if (availHoverDate && availHoverDate >= todayStr && isHoverPreviewActive()) {
                const anchor = getHoverAnchorDate();
                if (anchor) {
                    return anchor <= availHoverDate
                        ? { start: anchor, end: availHoverDate, picking: true }
                        : { start: availHoverDate, end: anchor, picking: true };
                }
            }
            return getCommittedRange();
        }

        function formatShortDisplayDate(ymd) {
            const d = parseYmd(ymd);
            if (!d) return ymd;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return `${months[d.getMonth()]} ${d.getDate()}`;
        }

        function updateAvailRangeUi() {
            const pill = document.getElementById('avail-range-pill');
            const pillText = document.getElementById('avail-range-pill-text');
            const visualRange = getActiveVisualRange();
            if (pill && pillText) {
                if (visualRange && (availRangeAnchor || isHoverPreviewActive() || activeAvailMode === 'bulk' || activeAvailMode === 'weekly')) {
                    const d1 = parseYmd(visualRange.start);
                    const d2 = parseYmd(visualRange.end);
                    const dayCount = d1 && d2 ? Math.round((d2 - d1) / 86400000) + 1 : 1;
                    pillText.textContent = `${formatShortDisplayDate(visualRange.start)} – ${formatShortDisplayDate(visualRange.end)} (${dayCount} ${dayCount === 1 ? 'day' : 'days'})`;
                    pill.classList.remove('hidden');
                } else {
                    pill.classList.add('hidden');
                }
            }
        }

        function formatYmd(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function parseYmd(str) {
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(str || '').trim());
            if (!m) return null;
            return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
        }

        function syncAvailabilityHiddenInput() {
            const hidden = document.getElementById('availability-json-input');
            if (hidden) {
                hidden.value = JSON.stringify(availabilityMap);
            }
            updateAvailabilityCounts();
        }

        function parseNullablePrice(val) {
            const trimmed = String(val ?? '').trim();
            if (trimmed === '') return null;
            const num = parseFloat(trimmed);
            return Number.isFinite(num) && num >= 0 ? num : null;
        }

        function formatShortInr(val) {
            if (val === null || val === undefined || val === '') return null;
            const num = Number(val);
            if (!Number.isFinite(num)) return null;
            return '₹' + num.toLocaleString('en-IN');
        }

        function updateAvailabilityCounts() {
            let openCount = 0;
            let closedCount = 0;
            Object.values(availabilityMap).forEach(function(entry) {
                if (!entry || typeof entry !== 'object') return;
                if (isAvailEntryOpen(entry)) openCount++;
                else closedCount++;
            });

            const openEl = document.getElementById('avail-count-open');
            const closedEl = document.getElementById('avail-count-closed');
            if (openEl) openEl.textContent = String(openCount);
            if (closedEl) closedEl.textContent = String(closedCount);
        }

        function renderAvailCalendar() {
            const grid = document.getElementById('avail-calendar-grid');
            const monthSel = document.getElementById('avail-cal-month');
            const yearSel = document.getElementById('avail-cal-year');
            const prevBtn = document.getElementById('avail-cal-prev-btn');
            if (!grid) return;

            const todayDate = new Date();
            const minYear = todayDate.getFullYear();
            const minMonth = todayDate.getMonth();
            if (calYear < minYear || (calYear === minYear && calMonth < minMonth)) {
                calYear = minYear;
                calMonth = minMonth;
            }

            if (monthSel) {
                monthSel.value = String(calMonth);
                Array.from(monthSel.options).forEach(function(opt) {
                    opt.disabled = calYear === minYear && Number(opt.value) < minMonth;
                });
            }
            if (yearSel) yearSel.value = String(calYear);
            if (prevBtn) prevBtn.disabled = calYear < minYear || (calYear === minYear && calMonth <= minMonth);

            const firstDayOfMonth = new Date(calYear, calMonth, 1);
            const startWeekday = firstDayOfMonth.getDay();
            const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();
            const todayStr = formatYmd(todayDate);

            let cellsHtml = '';
            for (let blank = 0; blank < startWeekday; blank++) {
                cellsHtml += '<div class="bg-slate-50/70 min-h-[104px] sm:min-h-[116px]"></div>';
            }

            function resolveDayAgePrices(entry) {
                if (!entry) {
                    return { hasAnyPrice: false, rows: [] };
                }
                const hasDiscountAdult = entry.discount_adult_price !== null && entry.discount_adult_price !== undefined && entry.discount_adult_price !== '' && Number(entry.discount_adult_price) > 0;
                const hasAgentDiscAdult = entry.agent_discount_adult_price !== null && entry.agent_discount_adult_price !== undefined && entry.agent_discount_adult_price !== '' && Number(entry.agent_discount_adult_price) > 0;
                const agentDisplayVal = hasAgentDiscAdult
                    ? formatShortInr(entry.agent_discount_adult_price)
                    : formatShortInr(entry.agent_adult_price);
                const defs = [
                    { label: 'Adult', val: formatShortInr(entry.adult_price), bold: !hasDiscountAdult, isAgent: false },
                    { label: 'Disc. A', val: formatShortInr(entry.discount_adult_price), bold: true, isAgent: false },
                    { label: 'C(6-11y)', val: formatShortInr(entry.child_6_11_price), bold: false, isAgent: false },
                    { label: 'C(2-5y)', val: formatShortInr(entry.child_2_5_price), bold: false, isAgent: false },
                    { label: 'Infant', val: formatShortInr(entry.infant_price), bold: false, isAgent: false },
                    { label: hasAgentDiscAdult ? 'Ag. Disc' : 'Agent A', val: agentDisplayVal, bold: true, isAgent: true },
                ].filter(r => r.val !== null);

                return {
                    hasAnyPrice: defs.length > 0,
                    rows: defs,
                };
            }

            const visualRange = getCommittedRange();
            const checkedWeekdays = activeAvailMode === 'weekly'
                ? Array.from(document.querySelectorAll('.avail-weekly-day:checked')).map(cb => Number(cb.value))
                : null;

            for (let day = 1; day <= daysInMonth; day++) {
                const dObj = new Date(calYear, calMonth, day);
                const dateKey = formatYmd(dObj);
                const isPast = dateKey < todayStr;
                const entry = availabilityMap[dateKey] || null;
                const isRangeStart = Boolean(!isPast && visualRange && dateKey === visualRange.start);
                const isRangeEnd = Boolean(!isPast && visualRange && dateKey === visualRange.end);
                const isInRange = Boolean(!isPast && visualRange && dateKey >= visualRange.start && dateKey <= visualRange.end);
                const isWeeklyExcluded = Boolean(isInRange && checkedWeekdays !== null && !checkedWeekdays.includes(dObj.getDay()));
                const isSelected = !isPast && (isRangeStart || isRangeEnd || (!visualRange && dateKey === selectedSingleDate));
                const isToday = dateKey === todayStr;
                const prices = resolveDayAgePrices(entry);

                if (isPast) {
                    const pastPriceRowsHtml = prices.hasAnyPrice
                        ? `<div class="space-y-0.5 w-full text-[9px] text-slate-400 leading-tight">${prices.rows.map(r =>
                            `<div class="flex items-center justify-between gap-1"><span>${r.label}</span><span class="font-semibold">${r.val}</span></div>`
                          ).join('')}</div>`
                        : '';
                    cellsHtml += `
                        <button type="button"
                            disabled
                            title="Past dates cannot be edited"
                            class="bg-slate-100/90 text-slate-400 opacity-60 cursor-not-allowed min-h-[104px] sm:min-h-[116px] p-2 text-left flex flex-col justify-between gap-1.5">
                            <div class="flex items-center justify-between gap-1 w-full">
                                <span class="text-xs font-semibold text-slate-400">${day}</span>
                                <span class="text-[9px] font-medium text-slate-400">Past</span>
                            </div>
                            ${pastPriceRowsHtml}
                        </button>
                    `;
                    continue;
                }

                let cellBg = 'bg-white hover:bg-blue-50/30';
                let statusPill = '';
                const isExplicitUnavail = Boolean(entry && entry.is_available === false);
                const isEntryOpen = isAvailEntryOpen(entry);
                const isUnavail = defaultUnavailableMode ? !isEntryOpen : isExplicitUnavail;
                if (defaultUnavailableMode || entry) {
                    if (isUnavail) {
                        cellBg = 'bg-rose-50/70 hover:bg-rose-50';
                        statusPill = '<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold leading-none">Unavail</span>';
                    } else {
                        cellBg = 'bg-emerald-50/60 hover:bg-emerald-50';
                        statusPill = '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[9px] font-bold leading-none">Avail</span>';
                    }
                }

                let rangeHighlightClass = '';
                let rangeAttrs = '';
                if (isRangeStart || isRangeEnd) {
                    rangeHighlightClass = 'ring-2 ring-inset ring-primary bg-blue-100/75';
                    rangeAttrs = ' data-range-endpoint="1"';
                } else if (isInRange) {
                    rangeHighlightClass = isWeeklyExcluded
                        ? 'bg-blue-50/35 ring-1 ring-inset ring-blue-200/70 opacity-75'
                        : 'bg-blue-100/45 ring-1 ring-inset ring-blue-300/80';
                    rangeAttrs = isWeeklyExcluded
                        ? ' data-range-in="1" data-range-weekly-excluded="1"'
                        : ' data-range-in="1"';
                } else if (isSelected) {
                    rangeHighlightClass = 'ring-2 ring-inset ring-primary';
                }

                const priceColorClass = isUnavail ? 'text-rose-500 line-through' : 'text-slate-700';
                const dayDiscountsList = Array.isArray(entry?.adult_discounts) ? entry.adult_discounts : [];
                const discountTagsText = dayDiscountsList.map(formatDiscountRuleBadge).filter(Boolean).slice(0, 2).join(', ');
                const discountBadgeHtml = discountTagsText
                    ? `<div class="mt-0.5 px-1.5 py-0.5 rounded bg-emerald-100/80 text-emerald-800 text-[8px] font-bold truncate" title="${discountTagsText}">${discountTagsText}${dayDiscountsList.length > 2 ? ' +' + (dayDiscountsList.length - 2) : ''}</div>`
                    : '';
                const priceRowsHtml = prices.hasAnyPrice
                    ? `<div class="space-y-0.5 w-full text-[9px] sm:text-[10px] leading-tight">${prices.rows.map(r =>
                        `<div class="flex items-center justify-between gap-1 ${r.isAgent ? 'text-amber-700' : ''}">
                            <span class="${r.isAgent ? 'text-amber-700 font-semibold' : 'text-slate-400'}">${r.label}</span>
                            <span class="${r.bold ? 'font-bold' : 'font-semibold'} ${r.isAgent && !isUnavail ? 'text-amber-800' : priceColorClass} truncate">${r.val}</span>
                        </div>`
                      ).join('')}${discountBadgeHtml}</div>`
                    : (discountBadgeHtml ? `<div class="w-full">${discountBadgeHtml}</div>` : '');

                cellsHtml += `
                    <button type="button"
                        data-avail-date="${dateKey}"${rangeAttrs}
                        onclick="handleAvailDayClick('${dateKey}', event)"
                        onmouseenter="previewAvailRangeHover('${dateKey}', event)"
                        class="avail-day-cell ${cellBg} ${rangeHighlightClass} min-h-[104px] sm:min-h-[116px] p-2 text-left flex flex-col justify-between gap-1.5 transition cursor-pointer focus:outline-none">
                        <div class="flex items-center justify-between gap-1 w-full">
                            <span class="avail-day-num text-xs font-bold ${(isToday || isRangeStart || isRangeEnd) ? 'w-5 h-5 rounded-full bg-primary text-white inline-flex items-center justify-center' : 'text-slate-700'}">${day}</span>
                            ${statusPill}
                        </div>
                        ${priceRowsHtml}
                    </button>
                `;
            }

            const totalCells = startWeekday + daysInMonth;
            const trailing = (7 - (totalCells % 7)) % 7;
            for (let t = 0; t < trailing; t++) {
                cellsHtml += '<div class="bg-slate-50/70 min-h-[104px] sm:min-h-[116px]"></div>';
            }

            grid.innerHTML = cellsHtml;
            updateAvailRangeUi();
        }

        window.switchAvailEditMode = function(mode) {
            if (!['single', 'bulk', 'weekly', 'discounts'].includes(mode)) return;
            activeAvailMode = mode;

            const activeClasses = ['bg-white', 'text-primary', 'font-bold', 'border-x', 'border-t', 'border-slate-200', 'border-b-primary'];
            const inactiveClasses = ['text-slate-500', 'font-semibold', 'hover:text-slate-800', 'border-b-transparent'];

            document.querySelectorAll('.avail-mode-btn').forEach(function(btn) {
                const active = btn.getAttribute('data-avail-mode') === mode;
                activeClasses.forEach(c => btn.classList.toggle(c, active));
                inactiveClasses.forEach(c => btn.classList.toggle(c, !active));
            });

            document.querySelectorAll('.avail-mode-panel').forEach(function(panel) {
                panel.classList.toggle('hidden', panel.getAttribute('data-avail-panel') !== mode);
            });

            if (mode === 'single') {
                availRangeAnchor = null;
                availRangeEnd = null;
                availHoverDate = null;
            } else if (mode === 'discounts') {
                const fromEl = document.getElementById('avail-discount-from');
                const toEl = document.getElementById('avail-discount-to');
                const seedDate = selectedSingleDate || formatYmd(new Date());
                if (fromEl && !fromEl.value) fromEl.value = seedDate;
                if (toEl && !toEl.value) toEl.value = fromEl?.value || seedDate;
                if (fromEl?.value && toEl?.value && fromEl.value === toEl.value) {
                    window.loadDaywiseDiscountsForDate(fromEl.value);
                }
            }
            renderAvailCalendar();
        };

        window.clearAvailRangeSelection = function() {
            availRangeAnchor = null;
            availRangeEnd = null;
            availHoverDate = null;
            if (activeAvailMode === 'bulk' || activeAvailMode === 'weekly') {
                window.switchAvailEditMode('single');
                return;
            }
            renderAvailCalendar();
        };

        window.syncCalendarFromRangeInputs = function(sourcePrefix) {
            const fromEl = document.getElementById(`avail-${sourcePrefix}-from`);
            const toEl = document.getElementById(`avail-${sourcePrefix}-to`);
            const f = fromEl?.value || '';
            const t = toEl?.value || '';
            const otherPrefix = sourcePrefix === 'bulk' ? 'weekly' : 'bulk';
            const otherFrom = document.getElementById(`avail-${otherPrefix}-from`);
            const otherTo = document.getElementById(`avail-${otherPrefix}-to`);
            if (otherFrom && f) otherFrom.value = f;
            if (otherTo && t) otherTo.value = t;
            if (f && t && f <= t) {
                availRangeAnchor = f;
                availRangeEnd = t;
            } else {
                availRangeAnchor = null;
                availRangeEnd = null;
            }
            renderAvailCalendar();
        };

        function applyDomHoverPreview(anchorKey, targetKey) {
            const s = anchorKey <= targetKey ? anchorKey : targetKey;
            const e = anchorKey <= targetKey ? targetKey : anchorKey;
            document.querySelectorAll('#avail-calendar-grid [data-avail-date]').forEach(function(cell) {
                const k = cell.getAttribute('data-avail-date');
                if (k === s || k === e) {
                    cell.setAttribute('data-hover-endpoint', '1');
                    cell.removeAttribute('data-hover-preview');
                } else if (k > s && k < e) {
                    cell.setAttribute('data-hover-preview', '1');
                    cell.removeAttribute('data-hover-endpoint');
                } else {
                    cell.removeAttribute('data-hover-preview');
                    cell.removeAttribute('data-hover-endpoint');
                }
            });
            updateAvailRangeUi();
        }

        function clearDomHoverPreview() {
            availHoverDate = null;
            document.querySelectorAll('#avail-calendar-grid [data-avail-date]').forEach(function(cell) {
                cell.removeAttribute('data-hover-preview');
                cell.removeAttribute('data-hover-endpoint');
            });
            updateAvailRangeUi();
        }

        window.previewAvailRangeHover = function(dateKey, event) {
            const todayStr = formatYmd(new Date());
            if (dateKey && dateKey >= todayStr) {
                lastGridHoverDate = dateKey;
            }
            if (event && event.shiftKey !== undefined) {
                availShiftHeld = Boolean(event.shiftKey);
            }
            if (!isHoverPreviewActive()) {
                if (availHoverDate) clearDomHoverPreview();
                return;
            }
            const anchorKey = getHoverAnchorDate();
            if (!anchorKey || !dateKey || dateKey < todayStr) return;
            availHoverDate = dateKey;
            applyDomHoverPreview(anchorKey, dateKey);
        };

        window.clearAvailRangeHover = function() {
            lastGridHoverDate = null;
            clearDomHoverPreview();
        };

        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Shift' || availShiftHeld) return;
            const grid = document.getElementById('avail-calendar-grid');
            if (!grid || grid.offsetParent === null) return;
            availShiftHeld = true;
            const anchorKey = getHoverAnchorDate();
            if (anchorKey && lastGridHoverDate) {
                availHoverDate = lastGridHoverDate;
                applyDomHoverPreview(anchorKey, lastGridHoverDate);
            }
        });

        document.addEventListener('keyup', function(e) {
            if (e.key !== 'Shift' || !availShiftHeld) return;
            availShiftHeld = false;
            clearDomHoverPreview();
        });

        window.addEventListener('blur', function() {
            if (!availShiftHeld) return;
            availShiftHeld = false;
            clearDomHoverPreview();
        });

        function applySelectedCalendarRange(d1, d2) {
            availRangeAnchor = d1;
            availRangeEnd = d2;
            availHoverDate = null;
            lastGridHoverDate = null;

            ['avail-bulk-from', 'avail-weekly-from', 'avail-discount-from'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = d1;
            });
            ['avail-bulk-to', 'avail-weekly-to', 'avail-discount-to'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = d2;
            });

            const targetMode = activeAvailMode === 'weekly'
                ? 'weekly'
                : (activeAvailMode === 'discounts' ? 'discounts' : 'bulk');
            window.switchAvailEditMode(targetMode);
            const fb = document.getElementById('avail-selected-feedback');
            if (fb) fb.textContent = '';
        }

        window.shiftAvailCalendarMonth = function(delta) {
            const today = new Date();
            const d = new Date(calYear, calMonth + delta, 1);
            if (d.getFullYear() < today.getFullYear() || (d.getFullYear() === today.getFullYear() && d.getMonth() < today.getMonth())) {
                return;
            }
            calYear = d.getFullYear();
            calMonth = d.getMonth();
            renderAvailCalendar();
        };

        window.setAvailCalendarFromControls = function() {
            const today = new Date();
            const m = parseInt(document.getElementById('avail-cal-month')?.value || '0', 10);
            const y = parseInt(document.getElementById('avail-cal-year')?.value || String(calYear), 10);
            calYear = Math.max(today.getFullYear(), y);
            calMonth = (calYear === today.getFullYear()) ? Math.max(today.getMonth(), m) : m;
            renderAvailCalendar();
        };

        window.jumpAvailCalendarToday = function() {
            const today = new Date();
            calYear = today.getFullYear();
            calMonth = today.getMonth();
            window.selectAvailCalendarDate(formatYmd(today));
        };

        window.handleAvailDayClick = function(dateKey, event) {
            const todayStr = formatYmd(new Date());
            if (!dateKey || dateKey < todayStr) return;

            if (event && event.shiftKey && selectedSingleDate) {
                const safeAnchor = selectedSingleDate < todayStr ? todayStr : selectedSingleDate;
                const d1 = safeAnchor <= dateKey ? safeAnchor : dateKey;
                const d2 = safeAnchor <= dateKey ? dateKey : safeAnchor;
                applySelectedCalendarRange(d1, d2);
                return;
            }
            availRangeAnchor = null;
            availRangeEnd = null;
            if (activeAvailMode === 'discounts') {
                selectedSingleDate = dateKey;
                const parsed = parseYmd(dateKey);
                if (parsed) {
                    calYear = parsed.getFullYear();
                    calMonth = parsed.getMonth();
                }
                const fromEl = document.getElementById('avail-discount-from');
                const toEl = document.getElementById('avail-discount-to');
                if (fromEl) fromEl.value = dateKey;
                if (toEl) toEl.value = dateKey;
                window.loadDaywiseDiscountsForDate(dateKey);
                renderAvailCalendar();
                return;
            }
            window.selectAvailCalendarDate(dateKey);
        };

        window.selectAvailCalendarDate = function(dateKey) {
            const todayStr = formatYmd(new Date());
            const parsed = parseYmd(dateKey);
            if (!parsed || dateKey < todayStr) return;
            selectedSingleDate = dateKey;
            calYear = parsed.getFullYear();
            calMonth = parsed.getMonth();

            window.loadSingleAvailDate(dateKey);
            window.switchAvailEditMode('single');
            renderAvailCalendar();
        };

        window.loadSingleAvailDate = function(dateKey) {
            if (!dateKey) return;
            const todayStr = formatYmd(new Date());
            if (dateKey < todayStr) {
                dateKey = todayStr;
                const fb = document.getElementById('avail-selected-feedback');
                if (fb) fb.textContent = 'Past dates cannot be edited.';
            }
            selectedSingleDate = dateKey;
            const dateInput = document.getElementById('avail-single-date');
            if (dateInput && dateInput.value !== dateKey) dateInput.value = dateKey;

            const entry = availabilityMap[dateKey] || null;
            document.getElementById('avail-single-adult').value = entry?.adult_price ?? '';
            document.getElementById('avail-single-discount-adult').value = entry?.discount_adult_price ?? '';
            document.getElementById('avail-single-child-2-5').value = entry?.child_2_5_price ?? '';
            document.getElementById('avail-single-child-6-11').value = entry?.child_6_11_price ?? '';
            document.getElementById('avail-single-infant').value = entry?.infant_price ?? '';
            document.getElementById('avail-single-agent-adult').value = entry?.agent_adult_price ?? '';
            document.getElementById('avail-single-agent-discount-adult').value = entry?.agent_discount_adult_price ?? '';
            document.getElementById('avail-single-agent-child-2-5').value = entry?.agent_child_2_5_price ?? '';
            document.getElementById('avail-single-agent-child-6-11').value = entry?.agent_child_6_11_price ?? '';
            document.getElementById('avail-single-agent-infant').value = entry?.agent_infant_price ?? '';

            const fb = document.getElementById('avail-selected-feedback');
            if (fb && fb.textContent !== 'Past dates cannot be edited.') fb.textContent = '';
        };

        window.applySingleAvailEdit = function(fromPriceInput = false) {
            const dateKey = document.getElementById('avail-single-date')?.value;
            const todayStr = formatYmd(new Date());
            if (!parseYmd(dateKey)) return;
            if (dateKey < todayStr) {
                alert('Past dates cannot be changed. Please select today or a future date.');
                window.loadSingleAvailDate(todayStr);
                return;
            }

            const adultPrice = parseNullablePrice(document.getElementById('avail-single-adult')?.value);
            const discountAdultPrice = parseNullablePrice(document.getElementById('avail-single-discount-adult')?.value);
            const child2to5 = parseNullablePrice(document.getElementById('avail-single-child-2-5')?.value);
            const child6to11 = parseNullablePrice(document.getElementById('avail-single-child-6-11')?.value);
            const infantPrice = parseNullablePrice(document.getElementById('avail-single-infant')?.value);
            const agentAdultPrice = parseNullablePrice(document.getElementById('avail-single-agent-adult')?.value);
            const agentDiscountAdultPrice = parseNullablePrice(document.getElementById('avail-single-agent-discount-adult')?.value);
            const agentChild2to5 = parseNullablePrice(document.getElementById('avail-single-agent-child-2-5')?.value);
            const agentChild6to11 = parseNullablePrice(document.getElementById('avail-single-agent-child-6-11')?.value);
            const agentInfantPrice = parseNullablePrice(document.getElementById('avail-single-agent-infant')?.value);
            const prevEntry = availabilityMap[dateKey] || {};
            const dayDiscounts = Array.isArray(prevEntry.adult_discounts) ? prevEntry.adult_discounts : [];
            const allPriceValues = [
                adultPrice, discountAdultPrice, child2to5, child6to11, infantPrice,
                agentAdultPrice, agentDiscountAdultPrice, agentChild2to5, agentChild6to11, agentInfantPrice
            ];
            const hasEnteredPositive = allPriceValues.some(v => v !== null && v > 0);
            const allPricesCleared = allPriceValues.every(v => v === null);

            if (allPricesCleared && dayDiscounts.length === 0) {
                delete availabilityMap[dateKey];
            } else {
                const updatedEntry = {
                    is_available: hasEnteredPositive,
                    adult_price: adultPrice,
                    discount_adult_price: discountAdultPrice,
                    child_2_5_price: child2to5,
                    child_6_11_price: child6to11,
                    infant_price: infantPrice,
                    agent_adult_price: agentAdultPrice,
                    agent_discount_adult_price: agentDiscountAdultPrice,
                    agent_child_2_5_price: agentChild2to5,
                    agent_child_6_11_price: agentChild6to11,
                    agent_infant_price: agentInfantPrice,
                };
                if (dayDiscounts.length > 0) {
                    updatedEntry.adult_discounts = dayDiscounts;
                }
                availabilityMap[dateKey] = updatedEntry;
            }

            syncAvailabilityHiddenInput();
            renderAvailCalendar();
            const fb = document.getElementById('avail-selected-feedback');
            if (fb) fb.textContent = availabilityMap[dateKey] ? `Updated ${dateKey}` : '';
        };

        window.resetSingleAvailDate = function() {
            const dateKey = document.getElementById('avail-single-date')?.value;
            const todayStr = formatYmd(new Date());
            if (!dateKey || dateKey < todayStr) return;
            delete availabilityMap[dateKey];
            window.loadSingleAvailDate(dateKey);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        };

        window.deleteAvailOverride = function(dateKey) {
            const todayStr = formatYmd(new Date());
            if (!dateKey || dateKey < todayStr) return;
            delete availabilityMap[dateKey];
            if (dateKey === selectedSingleDate) window.loadSingleAvailDate(dateKey);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        };

        window.applyBulkAvailEdit = function() {
            const fromStr = document.getElementById('avail-bulk-from')?.value;
            const toStr = document.getElementById('avail-bulk-to')?.value;
            const fromDate = parseYmd(fromStr);
            const toDate = parseYmd(toStr);
            const todayStr = formatYmd(new Date());
            if (!fromDate || !toDate || fromDate > toDate) {
                alert('Please select a valid From Date and To Date range.');
                return;
            }
            if (fromStr < todayStr) {
                alert('Past dates cannot be changed. Please select today or future dates.');
                return;
            }

            const adultPrice = parseNullablePrice(document.getElementById('avail-bulk-adult')?.value);
            const discountAdultPrice = parseNullablePrice(document.getElementById('avail-bulk-discount-adult')?.value);
            const child2to5 = parseNullablePrice(document.getElementById('avail-bulk-child-2-5')?.value);
            const child6to11 = parseNullablePrice(document.getElementById('avail-bulk-child-6-11')?.value);
            const infantPrice = parseNullablePrice(document.getElementById('avail-bulk-infant')?.value);
            const agentAdultPrice = parseNullablePrice(document.getElementById('avail-bulk-agent-adult')?.value);
            const agentDiscountAdultPrice = parseNullablePrice(document.getElementById('avail-bulk-agent-discount-adult')?.value);
            const agentChild2to5 = parseNullablePrice(document.getElementById('avail-bulk-agent-child-2-5')?.value);
            const agentChild6to11 = parseNullablePrice(document.getElementById('avail-bulk-agent-child-6-11')?.value);
            const agentInfantPrice = parseNullablePrice(document.getElementById('avail-bulk-agent-infant')?.value);
            const bulkDiscounts = collectDiscountRulesFromContainer('bulk');
            const clearBulkDiscounts = Boolean(document.getElementById('avail-bulk-clear-discounts')?.checked);

            let appliedCount = 0;
            for (let cursor = new Date(fromDate); cursor <= toDate && appliedCount < 1100; cursor.setDate(cursor.getDate() + 1)) {
                const key = formatYmd(cursor);
                const prev = availabilityMap[key] || {};
                const nextAdult = adultPrice !== null ? adultPrice : (prev.adult_price ?? null);
                const nextDiscountAdult = discountAdultPrice !== null ? discountAdultPrice : (prev.discount_adult_price ?? null);
                const nextChild2to5 = child2to5 !== null ? child2to5 : (prev.child_2_5_price ?? null);
                const nextChild6to11 = child6to11 !== null ? child6to11 : (prev.child_6_11_price ?? null);
                const nextInfant = infantPrice !== null ? infantPrice : (prev.infant_price ?? null);
                const nextAgentAdult = agentAdultPrice !== null ? agentAdultPrice : (prev.agent_adult_price ?? null);
                const nextAgentDiscountAdult = agentDiscountAdultPrice !== null ? agentDiscountAdultPrice : (prev.agent_discount_adult_price ?? null);
                const nextAgentChild2to5 = agentChild2to5 !== null ? agentChild2to5 : (prev.agent_child_2_5_price ?? null);
                const nextAgentChild6to11 = agentChild6to11 !== null ? agentChild6to11 : (prev.agent_child_6_11_price ?? null);
                const nextAgentInfant = agentInfantPrice !== null ? agentInfantPrice : (prev.agent_infant_price ?? null);
                const nextDiscounts = bulkDiscounts.length > 0
                    ? bulkDiscounts
                    : (clearBulkDiscounts ? [] : (Array.isArray(prev.adult_discounts) ? prev.adult_discounts : []));
                const allVals = [
                    nextAdult, nextDiscountAdult, nextChild2to5, nextChild6to11, nextInfant,
                    nextAgentAdult, nextAgentDiscountAdult, nextAgentChild2to5, nextAgentChild6to11, nextAgentInfant
                ];
                const hasPositive = allVals.some(v => v !== null && v > 0);

                if (allVals.every(v => v === null) && nextDiscounts.length === 0) {
                    delete availabilityMap[key];
                } else {
                    const entryObj = {
                        is_available: hasPositive,
                        adult_price: nextAdult,
                        discount_adult_price: nextDiscountAdult,
                        child_2_5_price: nextChild2to5,
                        child_6_11_price: nextChild6to11,
                        infant_price: nextInfant,
                        agent_adult_price: nextAgentAdult,
                        agent_discount_adult_price: nextAgentDiscountAdult,
                        agent_child_2_5_price: nextAgentChild2to5,
                        agent_child_6_11_price: nextAgentChild6to11,
                        agent_infant_price: nextAgentInfant,
                    };
                    if (nextDiscounts.length > 0) {
                        entryObj.adult_discounts = nextDiscounts;
                    }
                    availabilityMap[key] = entryObj;
                    appliedCount++;
                }
            }

            syncAvailabilityHiddenInput();
            renderAvailCalendar();
            const fb = document.getElementById('avail-selected-feedback');
            if (fb) fb.textContent = `Updated ${appliedCount} day(s)`;
        };

        window.clearRangeAvailOverrides = async function() {
            const fromStr = document.getElementById('avail-bulk-from')?.value;
            const toStr = document.getElementById('avail-bulk-to')?.value;
            const fromDate = parseYmd(fromStr);
            const toDate = parseYmd(toStr);
            const todayStr = formatYmd(new Date());
            if (!fromDate || !toDate || fromDate > toDate) {
                alert('Please select a valid From Date and To Date range.');
                return;
            }
            if (fromStr < todayStr) {
                alert('Past dates cannot be changed. Please select today or future dates.');
                return;
            }

            const confirmed = typeof window.confirmAdminRemove === 'function'
                ? await window.confirmAdminRemove({
                    title: 'Clear Date Range Overrides',
                    message: `Are you sure you want to clear all price and discount overrides from ${fromStr} to ${toStr}?`,
                    confirmText: 'Yes, Clear Range',
                })
                : window.confirm(`Clear overrides from ${fromStr} to ${toStr}?`);
            if (!confirmed) return;

            for (let cursor = new Date(fromDate); cursor <= toDate; cursor.setDate(cursor.getDate() + 1)) {
                delete availabilityMap[formatYmd(cursor)];
            }

            window.loadSingleAvailDate(selectedSingleDate);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        };

        window.setWeeklyDayPreset = function(daysArr) {
            document.querySelectorAll('.avail-weekly-day').forEach(function(cb) {
                cb.checked = daysArr.includes(Number(cb.value));
            });
            renderAvailCalendar();
        };

        window.applyWeeklyAvailEdit = function() {
            const fromStr = document.getElementById('avail-weekly-from')?.value;
            const toStr = document.getElementById('avail-weekly-to')?.value;
            const fromDate = parseYmd(fromStr);
            const toDate = parseYmd(toStr);
            const todayStr = formatYmd(new Date());
            if (!fromDate || !toDate || fromDate > toDate) {
                alert('Please select a valid From Date and To Date range.');
                return;
            }
            if (fromStr < todayStr) {
                alert('Past dates cannot be changed. Please select today or future dates.');
                return;
            }

            const selectedDays = Array.from(document.querySelectorAll('.avail-weekly-day:checked')).map(cb => Number(cb.value));
            if (!selectedDays.length) {
                alert('Please select at least one day of the week.');
                return;
            }

            const adultPrice = parseNullablePrice(document.getElementById('avail-weekly-adult')?.value);
            const discountAdultPrice = parseNullablePrice(document.getElementById('avail-weekly-discount-adult')?.value);
            const child2to5 = parseNullablePrice(document.getElementById('avail-weekly-child-2-5')?.value);
            const child6to11 = parseNullablePrice(document.getElementById('avail-weekly-child-6-11')?.value);
            const infantPrice = parseNullablePrice(document.getElementById('avail-weekly-infant')?.value);
            const agentAdultPrice = parseNullablePrice(document.getElementById('avail-weekly-agent-adult')?.value);
            const agentDiscountAdultPrice = parseNullablePrice(document.getElementById('avail-weekly-agent-discount-adult')?.value);
            const agentChild2to5 = parseNullablePrice(document.getElementById('avail-weekly-agent-child-2-5')?.value);
            const agentChild6to11 = parseNullablePrice(document.getElementById('avail-weekly-agent-child-6-11')?.value);
            const agentInfantPrice = parseNullablePrice(document.getElementById('avail-weekly-agent-infant')?.value);
            const weeklyDiscounts = collectDiscountRulesFromContainer('weekly');
            const clearWeeklyDiscounts = Boolean(document.getElementById('avail-weekly-clear-discounts')?.checked);

            let appliedCount = 0;
            let guard = 0;
            for (let cursor = new Date(fromDate); cursor <= toDate && guard < 1100; cursor.setDate(cursor.getDate() + 1), guard++) {
                if (!selectedDays.includes(cursor.getDay())) continue;
                const key = formatYmd(cursor);
                const prev = availabilityMap[key] || {};
                const nextAdult = adultPrice !== null ? adultPrice : (prev.adult_price ?? null);
                const nextDiscountAdult = discountAdultPrice !== null ? discountAdultPrice : (prev.discount_adult_price ?? null);
                const nextChild2to5 = child2to5 !== null ? child2to5 : (prev.child_2_5_price ?? null);
                const nextChild6to11 = child6to11 !== null ? child6to11 : (prev.child_6_11_price ?? null);
                const nextInfant = infantPrice !== null ? infantPrice : (prev.infant_price ?? null);
                const nextAgentAdult = agentAdultPrice !== null ? agentAdultPrice : (prev.agent_adult_price ?? null);
                const nextAgentDiscountAdult = agentDiscountAdultPrice !== null ? agentDiscountAdultPrice : (prev.agent_discount_adult_price ?? null);
                const nextAgentChild2to5 = agentChild2to5 !== null ? agentChild2to5 : (prev.agent_child_2_5_price ?? null);
                const nextAgentChild6to11 = agentChild6to11 !== null ? agentChild6to11 : (prev.agent_child_6_11_price ?? null);
                const nextAgentInfant = agentInfantPrice !== null ? agentInfantPrice : (prev.agent_infant_price ?? null);
                const nextDiscounts = weeklyDiscounts.length > 0
                    ? weeklyDiscounts
                    : (clearWeeklyDiscounts ? [] : (Array.isArray(prev.adult_discounts) ? prev.adult_discounts : []));
                const allVals = [
                    nextAdult, nextDiscountAdult, nextChild2to5, nextChild6to11, nextInfant,
                    nextAgentAdult, nextAgentDiscountAdult, nextAgentChild2to5, nextAgentChild6to11, nextAgentInfant
                ];
                const hasPositive = allVals.some(v => v !== null && v > 0);

                if (allVals.every(v => v === null) && nextDiscounts.length === 0) {
                    delete availabilityMap[key];
                } else {
                    const entryObj = {
                        is_available: hasPositive,
                        adult_price: nextAdult,
                        discount_adult_price: nextDiscountAdult,
                        child_2_5_price: nextChild2to5,
                        child_6_11_price: nextChild6to11,
                        infant_price: nextInfant,
                        agent_adult_price: nextAgentAdult,
                        agent_discount_adult_price: nextAgentDiscountAdult,
                        agent_child_2_5_price: nextAgentChild2to5,
                        agent_child_6_11_price: nextAgentChild6to11,
                        agent_infant_price: nextAgentInfant,
                    };
                    if (nextDiscounts.length > 0) {
                        entryObj.adult_discounts = nextDiscounts;
                    }
                    availabilityMap[key] = entryObj;
                    appliedCount++;
                }
            }

            syncAvailabilityHiddenInput();
            renderAvailCalendar();
            const fb = document.getElementById('avail-selected-feedback');
            if (fb) fb.textContent = `Updated ${appliedCount} weekday date(s)`;
        };

        window.clearWeeklyAvailOverrides = async function() {
            const fromStr = document.getElementById('avail-weekly-from')?.value;
            const toStr = document.getElementById('avail-weekly-to')?.value;
            const fromDate = parseYmd(fromStr);
            const toDate = parseYmd(toStr);
            const todayStr = formatYmd(new Date());
            const selectedDays = Array.from(document.querySelectorAll('.avail-weekly-day:checked')).map(cb => Number(cb.value));
            if (!fromDate || !toDate || fromDate > toDate || !selectedDays.length) {
                alert('Please select a valid date range and at least one weekday.');
                return;
            }
            if (fromStr < todayStr) {
                alert('Past dates cannot be changed. Please select today or future dates.');
                return;
            }

            const confirmed = typeof window.confirmAdminRemove === 'function'
                ? await window.confirmAdminRemove({
                    title: 'Clear Matching Weekdays',
                    message: `Are you sure you want to clear overrides on the selected weekdays between ${fromStr} and ${toStr}?`,
                    confirmText: 'Yes, Clear Matching',
                })
                : window.confirm(`Clear matching weekday overrides from ${fromStr} to ${toStr}?`);
            if (!confirmed) return;

            let guard = 0;
            for (let cursor = new Date(fromDate); cursor <= toDate && guard < 1100; cursor.setDate(cursor.getDate() + 1), guard++) {
                if (selectedDays.includes(cursor.getDay())) {
                    delete availabilityMap[formatYmd(cursor)];
                }
            }

            window.loadSingleAvailDate(selectedSingleDate);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        };

        window.clearAllAvailabilityOverrides = async function() {
            const todayStr = formatYmd(new Date());
            const futureKeys = Object.keys(availabilityMap).filter(k => k >= todayStr);

            const confirmed = typeof window.confirmDialog === 'function'
                ? await window.confirmDialog({
                    type: 'warning',
                    title: 'Reset All Overrides',
                    icon: 'fa-solid fa-rotate-left',
                    confirmIcon: 'fa-solid fa-rotate-left',
                    confirmText: 'Yes, Reset All',
                    message: futureKeys.length
                        ? `Are you sure you want to remove all ${futureKeys.length} upcoming calendar override(s)?`
                        : 'Are you sure you want to reset all upcoming calendar availability and price overrides?',
                    warningText: 'All customized date availability and per-date pricing overrides will be cleared.',
                })
                : window.confirm('Are you sure you want to reset all upcoming calendar overrides?');

            if (!confirmed) return;

            futureKeys.forEach(k => delete availabilityMap[k]);
            const defaultDiscContainer = document.getElementById('avail-default-discounts-container');
            if (defaultDiscContainer) {
                defaultDiscContainer.innerHTML = '';
                if (Array.isArray(initialDefaultDiscounts) && initialDefaultDiscounts.length > 0) {
                    initialDefaultDiscounts.forEach(function(rule) {
                        window.addDiscountRuleRow('default', rule, true);
                    });
                }
                updateDefaultDiscountEmptyState();
            }

            window.loadSingleAvailDate(selectedSingleDate);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        };

        window.syncSavedAvailability = function(savedMap) {
            if (Array.isArray(savedMap) && savedMap.length === 0) {
                availabilityMap = {};
            } else if (savedMap && typeof savedMap === 'object' && !Array.isArray(savedMap)) {
                availabilityMap = savedMap;
            } else {
                return;
            }
            const defaultDiscContainer = document.getElementById('avail-default-discounts-container');
            if (defaultDiscContainer) {
                defaultDiscContainer.innerHTML = '';
                if (Array.isArray(initialDefaultDiscounts) && initialDefaultDiscounts.length > 0) {
                    initialDefaultDiscounts.forEach(function(rule) {
                        window.addDiscountRuleRow('default', rule, true);
                    });
                }
                updateDefaultDiscountEmptyState();
            }

            window.loadSingleAvailDate(selectedSingleDate);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        };

        window.refreshAvailabilityDefaultsFromPricingForm = function() {
            const typeEl = document.getElementById('pricing_price_type');
            if (!typeEl) return;
            const isFixed = typeEl.value === 'fixed';
            const fixedVal = parseNullablePrice(document.getElementById('pricing_fixed_price')?.value);
            const adultVal = parseNullablePrice(document.getElementById('pricing_adult_price')?.value);
            availDefaults.adult_price = isFixed ? fixedVal : adultVal;
            availDefaults.child_2_5_price = isFixed ? null : parseNullablePrice(document.getElementById('pricing_child_2_5_price')?.value);
            availDefaults.child_6_11_price = isFixed ? null : parseNullablePrice(document.getElementById('pricing_child_6_11_price')?.value);
            availDefaults.infant_price = isFixed ? null : parseNullablePrice(document.getElementById('pricing_infant_price')?.value);
            renderAvailCalendar();
        };

        window.getAvailabilitySummary = function() {
            let open = 0;
            let closed = 0;
            const entries = Object.entries(availabilityMap || {});
            entries.forEach(function([, e]) {
                if (isAvailEntryOpen(e)) open++;
                else closed++;
            });
            return { total: entries.length, open, closed };
        };

        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date();
            const todayStr = formatYmd(today);
            const endOfMonthStr = formatYmd(new Date(today.getFullYear(), today.getMonth() + 1, 0));

            ['avail-single-date', 'avail-bulk-from', 'avail-bulk-to', 'avail-weekly-from', 'avail-weekly-to', 'avail-discount-from', 'avail-discount-to'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.min = todayStr;
            });

            ['avail-bulk-from', 'avail-weekly-from', 'avail-discount-from', 'avail-discount-to'].forEach(id => {
                const el = document.getElementById(id);
                if (el && !el.value) el.value = todayStr;
            });
            ['avail-bulk-to', 'avail-weekly-to'].forEach(id => {
                const el = document.getElementById(id);
                if (el && !el.value) el.value = endOfMonthStr;
            });

            ['pricing_price_type', 'pricing_fixed_price', 'pricing_adult_price', 'pricing_child_2_5_price', 'pricing_child_6_11_price', 'pricing_infant_price'].forEach(id => {
                const el = document.getElementById(id);
                if (!el) return;
                ['input', 'change'].forEach(evt => el.addEventListener(evt, window.refreshAvailabilityDefaultsFromPricingForm));
            });

            const defaultDiscContainer = document.getElementById('avail-default-discounts-container');
            if (defaultDiscContainer) {
                defaultDiscContainer.innerHTML = '';
                if (Array.isArray(initialDefaultDiscounts) && initialDefaultDiscounts.length > 0) {
                    initialDefaultDiscounts.forEach(function(rule) {
                        window.addDiscountRuleRow('default', rule, true);
                    });
                }
                updateDefaultDiscountEmptyState();
            }

            window.loadSingleAvailDate(selectedSingleDate);
            syncAvailabilityHiddenInput();
            renderAvailCalendar();
        });
    })();
</script>
@endpush
