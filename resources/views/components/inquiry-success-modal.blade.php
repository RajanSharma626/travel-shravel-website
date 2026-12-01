@if (session('success'))
    <div id="inquiry-success-modal"
         class="fixed inset-0 z-[120] flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="inquiry-success-title">
        {{-- Backdrop --}}
        <div id="inquiry-success-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>

        {{-- Modal Card --}}
        <div class="relative z-10 w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden p-6 sm:p-8 text-center">
            <div class="w-14 h-14 mx-auto mb-5 rounded-2xl bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/70 flex items-center justify-center">
                <i class="fa-solid fa-circle-check text-2xl"></i>
            </div>

            <h3 id="inquiry-success-title" class="text-xl font-extrabold text-slate-900 mb-2">
                Thank You!
            </h3>
            <p class="text-sm text-slate-600 leading-relaxed mb-6">
                {{ session('success') }}
            </p>

            <button type="button" id="inquiry-success-close-btn"
                class="w-full sm:w-auto min-w-[140px] px-7 py-3 bg-[#0A4C95] hover:bg-[#083B77] active:scale-95 text-white text-sm font-bold rounded-xl shadow-md shadow-[#0A4C95]/20 transition cursor-pointer">
                OK
            </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('inquiry-success-modal');
            const backdrop = document.getElementById('inquiry-success-backdrop');
            const closeBtn = document.getElementById('inquiry-success-close-btn');

            function closeInquiryModal() {
                if (modal) modal.remove();
            }

            if (closeBtn) closeBtn.addEventListener('click', closeInquiryModal);
            if (backdrop) backdrop.addEventListener('click', closeInquiryModal);
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeInquiryModal();
            });
        });
    </script>
@endif
