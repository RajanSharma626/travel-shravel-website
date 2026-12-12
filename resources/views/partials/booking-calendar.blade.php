@php
    $calModule = $module ?? 'tours';
@endphp

<div id="booking-calendar-wrapper" class="border-b border-gray-100 bg-gray-50/40 px-4 py-3.5 select-none">
    {{-- Header: Month/Year Navigation --}}
    <div class="flex items-center justify-between gap-2 mb-2.5">
        <button type="button" id="bcal-prev-btn" onclick="changeBookingCalendarMonth(-1)"
            class="w-7 h-7 rounded-lg bg-white border border-gray-200 text-gray-600 hover:text-navy hover:border-gray-300 disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center transition cursor-pointer"
            aria-label="Previous month">
            <i class="fa-solid fa-chevron-left text-[10px]"></i>
        </button>

        <div class="text-center">
            <span id="bcal-month-label" class="text-xs font-bold text-navy tracking-wide"></span>
            @if($calModule === 'hotels')
                <p id="bcal-range-hint" class="text-[10px] text-[#0A4C95] font-medium mt-0.5">Select Check-In date</p>
            @else
                <p class="text-[10px] text-gray-400 mt-0.5">Click an available date</p>
            @endif
        </div>

        <button type="button" id="bcal-next-btn" onclick="changeBookingCalendarMonth(1)"
            class="w-7 h-7 rounded-lg bg-white border border-gray-200 text-gray-600 hover:text-navy hover:border-gray-300 flex items-center justify-center transition cursor-pointer"
            aria-label="Next month">
            <i class="fa-solid fa-chevron-right text-[10px]"></i>
        </button>
    </div>

    {{-- Weekday Headers --}}
    <div class="grid grid-cols-7 gap-1 text-center text-[9px] font-bold uppercase tracking-wider text-gray-400 mb-1">
        <div>Sun</div>
        <div>Mon</div>
        <div>Tue</div>
        <div>Wed</div>
        <div>Thu</div>
        <div>Fri</div>
        <div>Sat</div>
    </div>

    {{-- Days Grid --}}
    <div id="bcal-days-grid" class="grid grid-cols-7 gap-1"></div>

    {{-- Legend --}}
    <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 mt-3 pt-2.5 border-t border-gray-200/70 text-[10px] text-gray-500">
        <span class="inline-flex items-center gap-1">
            <span class="w-2.5 h-2.5 rounded bg-white border border-gray-300 inline-block"></span>
            Available
        </span>
        <span class="inline-flex items-center gap-1">
            <span class="w-2.5 h-2.5 rounded bg-amber-50 border border-amber-300 inline-block"></span>
            Special Rate
        </span>
        <span class="inline-flex items-center gap-1">
            <span class="w-2.5 h-2.5 rounded bg-rose-100 border border-rose-300 inline-block"></span>
            Unavailable
        </span>
        <span class="inline-flex items-center gap-1">
            <span class="w-2.5 h-2.5 rounded bg-[#0A4C95] inline-block"></span>
            Selected
        </span>
    </div>
</div>

<script>
    (function () {
        const bcalModule = @json($calModule);
        const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

        function formatCompactInr(amount) {
            const num = Math.round(parseFloat(amount) || 0);
            if (num <= 0) return '';
            return '₹' + num.toLocaleString('en-IN');
        }

        function toYmd(year, monthIdx, day) {
            return `${year}-${String(monthIdx + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        }

        function parseYmd(ymd) {
            if (!ymd) return null;
            const [y, m, d] = ymd.split('-').map(n => parseInt(n, 10));
            if (!y || !m || !d) return null;
            return new Date(y, m - 1, d);
        }

        function getMinYmd() {
            if (bcalModule === 'tours') {
                return document.getElementById('travel-date-picker')?.min || @json(date('Y-m-d'));
            }
            return document.getElementById('checkin-picker')?.min || @json(date('Y-m-d'));
        }

        const initDate = parseYmd(
            bcalModule === 'tours'
                ? (document.getElementById('travel-date-picker')?.value || getMinYmd())
                : (document.getElementById('checkin-picker')?.value || getMinYmd())
        ) || new Date();

        let calYear = initDate.getFullYear();
        let calMonth = initDate.getMonth();
        let hotelSelectStep = 'checkin'; // 'checkin' | 'checkout'

        function getDateMeta(ymd) {
            if (bcalModule === 'tours') {
                const map = (typeof tourAvailabilityMap !== 'undefined' && tourAvailabilityMap && !Array.isArray(tourAvailabilityMap)) ? tourAvailabilityMap : {};
                const entry = map[ymd] || null;
                const priceType = (typeof tourPricingConfig !== 'undefined' && tourPricingConfig.price_type === 'fixed') ? 'fixed' : 'by_person';
                const baseDefault = priceType === 'fixed'
                    ? (parseFloat(tourPricingConfig?.fixed_price ?? tourFallbackPrice) || tourFallbackPrice)
                    : (parseFloat(tourPricingConfig?.adult_price ?? tourFallbackPrice) || tourFallbackPrice);

                const hasCustomPrice = !!(entry && entry.adult_price !== null && entry.adult_price !== undefined && entry.adult_price !== '');
                const price = hasCustomPrice ? parseFloat(entry.adult_price) : baseDefault;
                const available = !entry || entry.is_available !== false;
                return { available, price, hasCustomPrice };
            }

            const map = (typeof hotelAvailabilityMap !== 'undefined' && hotelAvailabilityMap && !Array.isArray(hotelAvailabilityMap)) ? hotelAvailabilityMap : {};
            const entry = map[ymd] || null;
            const fallbackRate = typeof activeRoomRate !== 'undefined' ? activeRoomRate : 0;
            const isPerson = (typeof isByPersonHotelPricing !== 'undefined' && isByPersonHotelPricing && typeof customRoomSelected !== 'undefined' && !customRoomSelected);
            const defaultAdult = isPerson && hotelPricingSettings?.adult_price !== null && hotelPricingSettings?.adult_price !== undefined && hotelPricingSettings?.adult_price !== ''
                ? parseFloat(hotelPricingSettings.adult_price)
                : fallbackRate;
            const hasCustomPrice = !!(entry && entry.adult_price !== null && entry.adult_price !== undefined && entry.adult_price !== '');
            const price = hasCustomPrice ? parseFloat(entry.adult_price) : defaultAdult;
            const available = !entry || entry.is_available !== false;
            return { available, price, hasCustomPrice };
        }

        function hasUnavailableInRange(startYmd, endYmd) {
            const s = parseYmd(startYmd);
            const e = parseYmd(endYmd);
            if (!s || !e || e <= s) return false;
            const cur = new Date(s);
            while (cur < e) {
                const ymd = toYmd(cur.getFullYear(), cur.getMonth(), cur.getDate());
                if (!getDateMeta(ymd).available) return true;
                cur.setDate(cur.getDate() + 1);
            }
            return false;
        }

        window.renderBookingCalendar = function () {
            const grid = document.getElementById('bcal-days-grid');
            const label = document.getElementById('bcal-month-label');
            const prevBtn = document.getElementById('bcal-prev-btn');
            const rangeHint = document.getElementById('bcal-range-hint');
            if (!grid || !label) return;

            label.textContent = `${monthNames[calMonth]} ${calYear}`;

            const minYmd = getMinYmd();
            const minDate = parseYmd(minYmd) || new Date();
            if (prevBtn) {
                const atMinMonth = calYear < minDate.getFullYear() || (calYear === minDate.getFullYear() && calMonth <= minDate.getMonth());
                prevBtn.disabled = atMinMonth;
            }

            if (rangeHint && bcalModule === 'hotels') {
                rangeHint.textContent = hotelSelectStep === 'checkout'
                    ? 'Now click Check-Out date'
                    : 'Click Check-In date';
            }

            const firstDayOfWeek = new Date(calYear, calMonth, 1).getDay();
            const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

            const selectedTour = bcalModule === 'tours'
                ? (document.getElementById('travel-date-picker')?.value || (typeof selectedTourYmd !== 'undefined' ? selectedTourYmd : ''))
                : '';
            const selectedIn = bcalModule === 'hotels' ? (document.getElementById('checkin-picker')?.value || '') : '';
            const selectedOut = bcalModule === 'hotels' ? (document.getElementById('checkout-picker')?.value || '') : '';

            let html = '';
            for (let i = 0; i < firstDayOfWeek; i++) {
                html += '<div class="h-11 rounded-lg bg-transparent"></div>';
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const ymd = toYmd(calYear, calMonth, day);
                const isPast = ymd < minYmd;
                const meta = getDateMeta(ymd);

                const isTourSelected = bcalModule === 'tours' && ymd === selectedTour;
                const isHotelEdge = bcalModule === 'hotels' && (ymd === selectedIn || ymd === selectedOut);
                const isHotelInRange = bcalModule === 'hotels' && selectedIn && selectedOut && ymd > selectedIn && ymd < selectedOut;

                if (isPast) {
                    html += `
                        <div class="h-11 rounded-lg border border-gray-100 bg-gray-100/70 flex flex-col items-center justify-center text-gray-300 cursor-not-allowed" title="Unavailable">
                            <span class="text-[11px] font-medium leading-none">${day}</span>
                            <span class="text-[8px] mt-0.5 leading-none">—</span>
                        </div>`;
                    continue;
                }

                if (!meta.available) {
                    const allowCheckoutEdge = bcalModule === 'hotels' && hotelSelectStep === 'checkout' && selectedIn && ymd > selectedIn && !hasUnavailableInRange(selectedIn, ymd);
                    if (!allowCheckoutEdge) {
                        html += `
                            <div class="h-11 rounded-lg border border-rose-200 bg-rose-50/90 flex flex-col items-center justify-center text-rose-400 cursor-not-allowed" title="Unavailable on ${ymd}">
                                <span class="text-[11px] font-semibold line-through leading-none">${day}</span>
                                <span class="text-[8px] font-bold uppercase mt-0.5 leading-none">Unavail</span>
                            </div>`;
                        continue;
                    }
                }

                let cellClasses = 'border-gray-200 bg-white text-navy hover:border-[#0A4C95] hover:bg-blue-50/50';
                let priceColor = meta.hasCustomPrice ? 'text-amber-700 font-bold' : 'text-gray-500';

                if (meta.hasCustomPrice) {
                    cellClasses = 'border-amber-300 bg-amber-50/60 text-navy hover:border-[#0A4C95]';
                }
                if (isHotelInRange) {
                    cellClasses = 'border-blue-200 bg-blue-50 text-[#0A4C95]';
                    priceColor = 'text-[#0A4C95] font-semibold';
                }
                if (isTourSelected || isHotelEdge) {
                    cellClasses = 'border-[#0A4C95] bg-[#0A4C95] text-white shadow-sm';
                    priceColor = 'text-blue-100 font-semibold';
                }

                const priceLabel = formatCompactInr(meta.price);
                html += `
                    <button type="button" onclick="selectBookingCalendarDate('${ymd}')"
                        class="h-11 rounded-lg border ${cellClasses} flex flex-col items-center justify-center px-0.5 transition cursor-pointer"
                        title="${ymd}${priceLabel ? ' · ' + priceLabel : ''}">
                        <span class="text-[11px] font-bold leading-none">${day}</span>
                        <span class="text-[8px] ${priceColor} mt-0.5 leading-none truncate max-w-full">${priceLabel || 'Avail'}</span>
                    </button>`;
            }

            grid.innerHTML = html;
        };

        window.changeBookingCalendarMonth = function (delta) {
            calMonth += delta;
            if (calMonth < 0) {
                calMonth = 11;
                calYear -= 1;
            } else if (calMonth > 11) {
                calMonth = 0;
                calYear += 1;
            }
            window.renderBookingCalendar();
        };

        window.setHotelCalendarStep = function (step) {
            hotelSelectStep = step === 'checkout' ? 'checkout' : 'checkin';
            window.renderBookingCalendar();
        };

        window.selectBookingCalendarDate = function (ymd) {
            if (bcalModule === 'tours') {
                const picker = document.getElementById('travel-date-picker');
                if (picker) picker.value = ymd;
                if (typeof updateDate === 'function') updateDate(ymd);
                window.renderBookingCalendar();
                return;
            }

            const checkinPicker = document.getElementById('checkin-picker');
            const checkoutPicker = document.getElementById('checkout-picker');
            if (!checkinPicker || !checkoutPicker) return;

            if (hotelSelectStep === 'checkin' || !checkinPicker.value || ymd <= checkinPicker.value) {
                if (!getDateMeta(ymd).available) return;
                checkinPicker.value = ymd;
                if (typeof updateDate === 'function') updateDate('checkin', ymd);
                hotelSelectStep = 'checkout';
            } else {
                if (hasUnavailableInRange(checkinPicker.value, ymd)) {
                    // Range crosses an unavailable night -> start fresh from clicked date if available
                    if (getDateMeta(ymd).available) {
                        checkinPicker.value = ymd;
                        if (typeof updateDate === 'function') updateDate('checkin', ymd);
                        hotelSelectStep = 'checkout';
                    }
                    window.renderBookingCalendar();
                    return;
                }
                checkoutPicker.value = ymd;
                if (typeof updateDate === 'function') updateDate('checkout', ymd);
                hotelSelectStep = 'checkin';
            }

            window.renderBookingCalendar();
        };

        window.toggleBookingCalendar = function () {
            const wrap = document.getElementById('booking-calendar-wrapper');
            const chev = document.getElementById('bcal-toggle-chevron');
            if (!wrap) return;
            const isHidden = wrap.classList.toggle('hidden');
            if (chev) chev.classList.toggle('rotate-180', !isHidden);
            if (!isHidden) window.renderBookingCalendar();
        };

        document.addEventListener('DOMContentLoaded', function () {
            window.renderBookingCalendar();
        });
    })();
</script>
