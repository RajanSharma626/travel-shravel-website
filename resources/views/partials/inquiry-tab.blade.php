@php
    $inquiryUrl = $module === 'hotels' ? route('hotel.inquiry', $slug) : route('tour.inquiry', $slug);
    $prefix = $module === 'hotels' ? 'hotel' : 'tour';
    $authUser = auth()->user();
@endphp

<div id="content-inquiry" class="{{ !empty($isActive) ? '' : 'hidden ' }}p-6 space-y-4">
    <div class="p-3 rounded-xl bg-blue-50/60 border border-blue-100 flex items-start gap-2.5">
        <div class="w-7 h-7 rounded-lg bg-[#0A4C95] text-white flex items-center justify-center shrink-0 mt-0.5">
            <i class="fa-regular fa-comment-dots text-xs"></i>
        </div>
        <div>
            <p class="text-xs font-bold text-navy">Quick Inquiry</p>
            <p class="text-[11px] text-gray-500 leading-snug mt-0.5">Share your details and our team will contact you with custom options.</p>
        </div>
    </div>

    <div id="{{ $prefix }}-inquiry-alert" class="hidden p-3 rounded-xl text-xs font-medium"></div>

    <div class="space-y-3.5">
        <div>
            <label for="{{ $prefix }}-inquiry-name" class="block text-xs font-semibold text-gray-700 mb-1">Full Name <span class="text-rose-500">*</span></label>
            <input type="text" id="{{ $prefix }}-inquiry-name" value="{{ $authUser->name ?? '' }}" placeholder="Enter your full name"
                class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-700 focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
        </div>

        <div>
            <label for="{{ $prefix }}-inquiry-email" class="block text-xs font-semibold text-gray-700 mb-1">Email Address <span class="text-rose-500">*</span></label>
            <input type="email" id="{{ $prefix }}-inquiry-email" value="{{ $authUser->email ?? '' }}" placeholder="name@example.com"
                class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-700 focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
        </div>

        <div>
            <label for="{{ $prefix }}-inquiry-phone" class="block text-xs font-semibold text-gray-700 mb-1">Phone Number <span class="text-rose-500">*</span></label>
            <input type="tel" id="{{ $prefix }}-inquiry-phone" value="{{ $authUser->phone_number ?? '' }}" placeholder="+91 98765 43210"
                class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-700 focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition">
        </div>

        <div>
            <label for="{{ $prefix }}-inquiry-message" class="block text-xs font-semibold text-gray-700 mb-1">Message / Requirements <span class="text-rose-500">*</span></label>
            <textarea id="{{ $prefix }}-inquiry-message" rows="3" placeholder="Preferred dates, group size, or special requests..."
                class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs text-gray-700 focus:ring-2 focus:ring-[#0A4C95] focus:border-transparent outline-none transition resize-none"></textarea>
        </div>
    </div>

    <div class="pt-1">
        <button type="button" id="{{ $prefix }}-inquiry-submit-btn"
            onclick="submitModuleInquiry(@json($inquiryUrl), { alertId: '{{ $prefix }}-inquiry-alert', btnId: '{{ $prefix }}-inquiry-submit-btn', nameId: '{{ $prefix }}-inquiry-name', emailId: '{{ $prefix }}-inquiry-email', phoneId: '{{ $prefix }}-inquiry-phone', messageId: '{{ $prefix }}-inquiry-message' })"
            class="w-full py-3 bg-navy hover:bg-navy/90 disabled:opacity-50 text-white text-xs font-semibold rounded-lg shadow-lg transition-all uppercase tracking-wider active:scale-95 cursor-pointer">
            SEND INQUIRY
        </button>
    </div>
</div>
