@php
    $bookingRouteUrl = $module === 'hotels' ? route('hotel.book', $slug) : route('tour.book', $slug);
    $authUser = auth()->user();
@endphp

<div id="module-booking-modal" class="hidden fixed inset-0 z-[1000] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
     role="dialog" aria-modal="true" aria-labelledby="module-booking-modal-title"
     onclick="if (event.target === this) closeModuleBookingModal()">
    <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden">
        <div class="bg-navy px-6 py-4 text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-calendar-check text-blue-300"></i>
                <h3 id="module-booking-modal-title" class="text-sm font-bold">Complete Your Booking</h3>
            </div>
            <button type="button" onclick="closeModuleBookingModal()" class="w-8 h-8 rounded-lg text-white/70 hover:text-white hover:bg-white/10 flex items-center justify-center transition cursor-pointer" aria-label="Close modal">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <div id="module-booking-alert" class="hidden p-3 rounded-xl text-xs font-medium"></div>

            <form id="module-booking-form" class="space-y-3.5" onsubmit="sendModuleBookingOtp(event)">
                {{-- Improved Booking Summary Card --}}
                <div class="rounded-xl border border-gray-200 overflow-hidden bg-white shadow-xs">
                    <div class="p-3.5 bg-gradient-to-br from-slate-50 to-blue-50/50 space-y-2.5">
                        <div class="flex items-start gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-[#0A4C95]/10 text-[#0A4C95] flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid {{ $module === 'hotels' ? 'fa-hotel' : 'fa-map-location-dot' }} text-xs"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="inline-block text-[9px] font-bold uppercase tracking-wider text-[#0A4C95]">
                                    {{ $module === 'hotels' ? 'Hotel Reservation' : 'Tour Package' }}
                                </span>
                                <p class="font-bold text-navy text-xs leading-snug line-clamp-2">{{ $itemTitle }}</p>
                            </div>
                        </div>

                        <div class="space-y-2 pt-1 text-[11px]">
                            <div id="mbm-summary-package-row" class="hidden flex items-center gap-2 px-3 py-2 rounded-lg bg-white border border-gray-200/80 text-gray-700">
                                <i class="fa-solid fa-layer-group text-[#0A4C95] text-xs shrink-0"></i>
                                <span id="mbm-summary-package" class="font-semibold text-navy"></span>
                            </div>
                            <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-white border border-gray-200/80 text-gray-700">
                                <i class="fa-regular fa-calendar text-[#0A4C95] text-xs shrink-0"></i>
                                <span id="mbm-summary-dates" class="font-semibold text-navy"></span>
                            </div>
                            <div class="flex items-start gap-2 px-3 py-2 rounded-lg bg-white border border-gray-200/80 text-gray-700">
                                <i class="fa-solid fa-user-group text-[#0A4C95] text-[11px] shrink-0 mt-1"></i>
                                <div id="mbm-summary-guests" class="flex flex-wrap items-center gap-1.5 flex-1"></div>
                            </div>
                        </div>
                    </div>

                    <div class="px-3.5 py-2.5 bg-navy text-white flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-200">Total Payable</span>
                        <span id="mbm-summary-total" class="text-sm font-bold text-white">₹0.00</span>
                    </div>
                </div>

                <div>
                    <label for="mbm-customer-name" class="block text-xs font-semibold text-gray-700 mb-1">Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" id="mbm-customer-name" required value="{{ $authUser->name ?? '' }}" placeholder="Enter your full name"
                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                </div>

                <div>
                    <label for="mbm-customer-email" class="block text-xs font-semibold text-gray-700 mb-1">Email Address <span class="text-rose-500">*</span></label>
                    <input type="email" id="mbm-customer-email" required value="{{ $authUser->email ?? '' }}" placeholder="name@example.com"
                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                </div>

                <div>
                    <label for="mbm-customer-phone" class="block text-xs font-semibold text-gray-700 mb-1">Phone Number <span class="text-rose-500">*</span></label>
                    <input type="tel" id="mbm-customer-phone" required value="{{ $authUser->phone_number ?? '' }}" placeholder="+91 9876543210"
                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                </div>

                <div>
                    <label for="mbm-customer-notes" class="block text-xs font-semibold text-gray-700 mb-1">Note (Optional)</label>
                    <textarea id="mbm-customer-notes" rows="2" placeholder="Add a note..."
                        class="w-full px-3.5 py-2 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition"></textarea>
                </div>

                <button type="submit" id="mbm-step1-btn"
                    class="w-full py-3 bg-[#0A4C95] hover:bg-[#083B77] disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>Continue</span>
                </button>
            </form>

            {{-- Step 2: Verify Email & Mobile OTP --}}
            <form id="module-booking-otp-form" class="hidden space-y-4" onsubmit="submitModuleBookingVerify(event)">
                <div class="p-3 rounded-xl bg-blue-50/80 border border-blue-100 text-xs text-navy space-y-1">
                    <p class="font-semibold">Verify your Email &amp; Mobile Number</p>
                    <p class="text-[11px] text-gray-600">
                        Email: <span id="mbm-masked-email" class="font-semibold text-navy"></span> • Mobile: <span id="mbm-masked-phone" class="font-semibold text-navy"></span>
                    </p>
                    <p id="mbm-temp-otp-note" class="text-[11px] font-semibold text-[#0A4C95]">
                        Temporary OTP for verification: <span class="px-1.5 py-0.5 rounded bg-white border border-blue-200 font-bold">1234</span>
                    </p>
                </div>

                <div>
                    <label for="mbm-email-otp" class="block text-xs font-semibold text-gray-700 mb-1">Email OTP <span class="text-rose-500">*</span></label>
                    <input type="text" id="mbm-email-otp" maxlength="10" required placeholder="Enter Email OTP (1234)"
                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs tracking-widest font-semibold focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                </div>

                <div>
                    <label for="mbm-phone-otp" class="block text-xs font-semibold text-gray-700 mb-1">Mobile Number OTP <span class="text-rose-500">*</span></label>
                    <input type="text" id="mbm-phone-otp" maxlength="10" required placeholder="Enter Mobile OTP (1234)"
                        class="w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-xs tracking-widest font-semibold focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
                </div>

                <div class="flex items-center justify-between text-[11px]">
                    <button type="button" onclick="backToModuleBookingStep1()" class="text-gray-500 hover:text-navy font-semibold cursor-pointer">
                        <i class="fa-solid fa-arrow-left mr-1"></i> Edit Details
                    </button>
                    <button type="button" onclick="resendModuleBookingOtp()" class="text-[#0A4C95] hover:underline font-semibold cursor-pointer">
                        Resend OTP
                    </button>
                </div>

                <button type="submit" id="mbm-submit-btn"
                    class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-shield-check text-xs"></i>
                    <span>Verify &amp; Confirm Booking</span>
                </button>
            </form>

            <div id="module-booking-success" class="hidden text-center space-y-3 py-2">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center mx-auto">
                    <i class="fa-solid fa-circle-check text-2xl"></i>
                </div>
                <h4 class="text-sm font-bold text-navy">Booking Request Received!</h4>
                <p id="mbm-success-message" class="text-xs text-gray-500 leading-relaxed"></p>
                <div class="p-3 rounded-xl bg-blue-50 border border-blue-100 inline-block">
                    <p class="text-[10px] uppercase tracking-wider text-gray-500 font-semibold">Booking Reference</p>
                    <p id="mbm-booking-code" class="text-sm font-extrabold text-[#0A4C95] mt-0.5"></p>
                </div>
                <div>
                    <button type="button" onclick="closeModuleBookingModal()"
                        class="w-full py-2.5 bg-navy text-white text-xs font-bold uppercase tracking-wider rounded-xl transition cursor-pointer">
                        Done
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const moduleBookingPostUrl = @json($bookingRouteUrl);
    const moduleBookingOtpSendUrl = @json(route('booking.otp.send'));
    const moduleBookingOtpResendUrl = @json(route('booking.otp.resend'));
    const moduleBookingCsrf = @json(csrf_token());
    let pendingModuleBookingPayload = {};
    let activeBookingOtpToken = null;

    function showModuleBookingAlert(msg, isError = true) {
        const box = document.getElementById('module-booking-alert');
        if (!box) return;
        if (!msg) {
            box.classList.add('hidden');
            box.textContent = '';
            return;
        }
        box.textContent = msg;
        box.className = isError
            ? 'p-3 rounded-xl text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200'
            : 'p-3 rounded-xl text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200';
        box.classList.remove('hidden');
    }

    window.openModuleBookingModal = function(payload, summary) {
        pendingModuleBookingPayload = payload || {};
        activeBookingOtpToken = null;
        showModuleBookingAlert('');
        document.getElementById('module-booking-form')?.classList.remove('hidden');
        document.getElementById('module-booking-otp-form')?.classList.add('hidden');
        document.getElementById('module-booking-success')?.classList.add('hidden');
        if (document.getElementById('mbm-email-otp')) document.getElementById('mbm-email-otp').value = '';
        if (document.getElementById('mbm-phone-otp')) document.getElementById('mbm-phone-otp').value = '';

        const pkgRowEl = document.getElementById('mbm-summary-package-row');
        const pkgTextEl = document.getElementById('mbm-summary-package');
        const selectedPkgLabel = summary.packageName || payload?.package_name || '';
        if (pkgRowEl && pkgTextEl) {
            pkgTextEl.textContent = selectedPkgLabel;
            pkgRowEl.classList.toggle('hidden', !selectedPkgLabel);
        }

        const datesEl = document.getElementById('mbm-summary-dates');
        const guestsEl = document.getElementById('mbm-summary-guests');
        const totalEl = document.getElementById('mbm-summary-total');
        if (datesEl) datesEl.textContent = summary.dates || '';
        if (guestsEl) {
            const p = payload || {};
            const chips = [];
            if (p.rooms && parseInt(p.rooms, 10) > 0) {
                const r = parseInt(p.rooms, 10);
                chips.push(`${r} ${r === 1 ? 'Room' : 'Rooms'}`);
            }
            if (p.adults && parseInt(p.adults, 10) > 0) {
                const a = parseInt(p.adults, 10);
                chips.push(`${a} ${a === 1 ? 'Adult' : 'Adults'}`);
            }
            if (p.children_6_11 && parseInt(p.children_6_11, 10) > 0) {
                const c2 = parseInt(p.children_6_11, 10);
                chips.push(`${c2} ${c2 === 1 ? 'Child' : 'Children'} (6-11y)`);
            }
            if (p.children_2_5 && parseInt(p.children_2_5, 10) > 0) {
                const c1 = parseInt(p.children_2_5, 10);
                chips.push(`${c1} ${c1 === 1 ? 'Child' : 'Children'} (2-5y)`);
            }
            if (p.infants && parseInt(p.infants, 10) > 0) {
                const inf = parseInt(p.infants, 10);
                chips.push(`${inf} ${inf === 1 ? 'Infant' : 'Infants'}`);
            }

            if (chips.length > 0) {
                guestsEl.innerHTML = chips.map(label =>
                    `<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-blue-50 text-[#0A4C95] border border-blue-100 font-semibold text-[11px] whitespace-nowrap">${label}</span>`
                ).join('');
            } else {
                guestsEl.textContent = summary.guests || '';
            }
        }
        if (totalEl) totalEl.textContent = summary.total || '₹0.00';

        document.getElementById('module-booking-modal')?.classList.remove('hidden');
    };

    window.closeModuleBookingModal = function() {
        document.getElementById('module-booking-modal')?.classList.add('hidden');
    };

    window.backToModuleBookingStep1 = function() {
        showModuleBookingAlert('');
        document.getElementById('module-booking-otp-form')?.classList.add('hidden');
        document.getElementById('module-booking-form')?.classList.remove('hidden');
    };

    window.sendModuleBookingOtp = async function(e) {
        e.preventDefault();
        showModuleBookingAlert('');
        const btn = document.getElementById('mbm-step1-btn');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(moduleBookingOtpSendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': moduleBookingCsrf,
                },
                body: JSON.stringify({
                    customer_name: document.getElementById('mbm-customer-name')?.value || '',
                    customer_email: document.getElementById('mbm-customer-email')?.value || '',
                    customer_phone: document.getElementById('mbm-customer-phone')?.value || '',
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                showModuleBookingAlert(firstErr || data.message || 'Unable to send verification codes.', true);
                return;
            }

            activeBookingOtpToken = data.otp_token;
            const maskedEmail = document.getElementById('mbm-masked-email');
            const maskedPhone = document.getElementById('mbm-masked-phone');
            const tempNote = document.getElementById('mbm-temp-otp-note');
            if (maskedEmail) maskedEmail.textContent = data.masked_email || '';
            if (maskedPhone) maskedPhone.textContent = data.masked_phone || '';
            if (tempNote) tempNote.classList.toggle('hidden', data.using_temp_otp === false);

            if (document.getElementById('mbm-email-otp')) document.getElementById('mbm-email-otp').value = '';
            if (document.getElementById('mbm-phone-otp')) document.getElementById('mbm-phone-otp').value = '';

            document.getElementById('module-booking-form')?.classList.add('hidden');
            document.getElementById('module-booking-otp-form')?.classList.remove('hidden');
        } catch (err) {
            showModuleBookingAlert('Network error while sending OTPs. Please try again.', true);
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    window.resendModuleBookingOtp = async function() {
        if (!activeBookingOtpToken) return;
        showModuleBookingAlert('');
        try {
            const res = await fetch(moduleBookingOtpResendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': moduleBookingCsrf,
                },
                body: JSON.stringify({ otp_token: activeBookingOtpToken }),
            });
            const data = await res.json().catch(() => ({}));
            showModuleBookingAlert(data.message || 'Verification OTPs resent.', !res.ok);
        } catch (err) {
            showModuleBookingAlert('Unable to resend OTP right now.', true);
        }
    };

    window.submitModuleBookingVerify = async function(e) {
        e.preventDefault();
        showModuleBookingAlert('');
        const btn = document.getElementById('mbm-submit-btn');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(moduleBookingPostUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': moduleBookingCsrf,
                },
                body: JSON.stringify({
                    ...pendingModuleBookingPayload,
                    customer_name: document.getElementById('mbm-customer-name')?.value || '',
                    customer_email: document.getElementById('mbm-customer-email')?.value || '',
                    customer_phone: document.getElementById('mbm-customer-phone')?.value || '',
                    notes: document.getElementById('mbm-customer-notes')?.value || '',
                    otp_token: activeBookingOtpToken || '',
                    email_otp: document.getElementById('mbm-email-otp')?.value || '',
                    phone_otp: document.getElementById('mbm-phone-otp')?.value || '',
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                showModuleBookingAlert(firstErr || data.message || 'Unable to verify and complete booking.', true);
                return;
            }

            document.getElementById('module-booking-otp-form')?.classList.add('hidden');
            document.getElementById('module-booking-form')?.classList.add('hidden');
            document.getElementById('module-booking-success')?.classList.remove('hidden');
            const msgEl = document.getElementById('mbm-success-message');
            const codeEl = document.getElementById('mbm-booking-code');
            if (msgEl) msgEl.textContent = data.message || 'Booking saved successfully.';
            if (codeEl) codeEl.textContent = data.booking?.booking_code || '';
        } catch (err) {
            showModuleBookingAlert('Network error while submitting booking. Please try again.', true);
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    window.submitModuleInquiry = async function(postUrl, ids) {
        const alertBox = document.getElementById(ids.alertId);
        const btn = document.getElementById(ids.btnId);
        const setAlert = (msg, isError) => {
            if (!alertBox) return;
            if (!msg) {
                alertBox.classList.add('hidden');
                return;
            }
            alertBox.textContent = msg;
            alertBox.className = isError
                ? 'p-3 rounded-xl text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200'
                : 'p-3 rounded-xl text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200';
            alertBox.classList.remove('hidden');
        };

        setAlert('', false);
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(postUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': moduleBookingCsrf,
                },
                body: JSON.stringify({
                    name: document.getElementById(ids.nameId)?.value || '',
                    email: document.getElementById(ids.emailId)?.value || '',
                    phone: document.getElementById(ids.phoneId)?.value || '',
                    message: document.getElementById(ids.messageId)?.value || '',
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                setAlert(firstErr || data.message || 'Please check all required inquiry fields.', true);
                return;
            }
            setAlert(data.message || 'Inquiry submitted successfully!', false);
            [ids.nameId, ids.emailId, ids.phoneId, ids.messageId].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
        } catch (err) {
            setAlert('Network error while sending inquiry. Please try again.', true);
        } finally {
            if (btn) btn.disabled = false;
        }
    };
</script>
