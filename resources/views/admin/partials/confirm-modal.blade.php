<!-- Global Custom Confirmation Modal Component -->
<div id="custom-confirm-modal" 
     class="fixed inset-0 z-[999] hidden items-center justify-center p-4 sm:p-6 transition-all select-none" 
     role="dialog" 
     aria-modal="true" 
     aria-labelledby="confirm-modal-title">
    
    <!-- Smooth Backdrop Blur -->
    <div id="confirm-modal-backdrop" 
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity duration-200 opacity-0"
         onclick="window.closeConfirmModal(false)"></div>

    <!-- Centered Modal Panel -->
    <div class="relative w-full max-w-md my-auto flex items-center justify-center z-10 pointer-events-none">
        <div id="confirm-modal-panel" 
             class="pointer-events-auto w-full bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden transform transition-all duration-200 scale-95 opacity-0">
            
            <!-- Top Gradient Accent Bar -->
            <div id="confirm-modal-accent" class="h-1.5 w-full bg-gradient-to-r from-rose-500 via-rose-600 to-rose-500 transition-colors duration-200"></div>

            <!-- Modal Content -->
            <div class="p-5 sm:p-6">
                <!-- Close cross button -->
                <button type="button" 
                        onclick="window.closeConfirmModal(false)" 
                        class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 hover:bg-slate-100 w-7 h-7 rounded-lg flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>

                <div class="flex items-start gap-4">
                    <!-- Icon badge -->
                    <div id="confirm-modal-icon-wrapper" class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 ring-8 ring-rose-50/60 flex items-center justify-center shrink-0 transition-colors">
                        <i id="confirm-modal-icon" class="fa-solid fa-trash-can text-lg"></i>
                    </div>

                    <!-- Texts -->
                    <div class="flex-1 min-w-0 pr-4">
                        <h3 id="confirm-modal-title" class="text-base font-bold text-slate-900 leading-snug">
                            Delete Hotel
                        </h3>
                        <p id="confirm-modal-message" class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                            Are you sure you want to delete this hotel?
                        </p>
                        
                        <!-- Highlight Item Pill (Shown if item name provided) -->
                        <div id="confirm-modal-item-box" class="hidden mt-3 p-2.5 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center gap-2.5">
                            <div class="w-6 h-6 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-500 text-[10px] shrink-0">
                                <i class="fa-solid fa-tag"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="block text-[9px] uppercase font-bold text-slate-400 tracking-wider">Item</span>
                                <span id="confirm-modal-item-name" class="text-xs font-bold text-slate-800 truncate block"></span>
                            </div>
                        </div>

                        <!-- Irreversible Warning Notice -->
                        <div id="confirm-modal-warning" class="mt-3 flex items-center gap-2 text-[11px] text-rose-600 bg-rose-50/70 border border-rose-100 px-3 py-2 rounded-lg font-medium">
                            <i class="fa-solid fa-triangle-exclamation shrink-0"></i>
                            <span id="confirm-modal-warning-text">This action is permanent and cannot be undone.</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="bg-slate-50/90 px-5 sm:px-6 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" 
                        id="confirm-modal-cancel-btn" 
                        onclick="window.closeConfirmModal(false)"
                        class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition active:scale-95 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    Cancel
                </button>
                <button type="button" 
                        id="confirm-modal-confirm-btn" 
                        onclick="window.handleConfirmModalAction()"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-md shadow-rose-600/20 transition active:scale-95 focus:outline-none focus:ring-2 focus:ring-rose-500 flex items-center gap-2">
                    <span id="confirm-modal-btn-icon"><i class="fa-solid fa-trash-can text-xs"></i></span>
                    <span id="confirm-modal-btn-text">Yes, Delete</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        let confirmResolve = null;
        let pendingForm = null;

        const modal = document.getElementById('custom-confirm-modal');
        const backdrop = document.getElementById('confirm-modal-backdrop');
        const panel = document.getElementById('confirm-modal-panel');
        const accent = document.getElementById('confirm-modal-accent');
        const titleEl = document.getElementById('confirm-modal-title');
        const messageEl = document.getElementById('confirm-modal-message');
        const itemBox = document.getElementById('confirm-modal-item-box');
        const itemNameEl = document.getElementById('confirm-modal-item-name');
        const warningEl = document.getElementById('confirm-modal-warning');
        const warningTextEl = document.getElementById('confirm-modal-warning-text');
        const iconWrapper = document.getElementById('confirm-modal-icon-wrapper');
        const iconEl = document.getElementById('confirm-modal-icon');
        const confirmBtn = document.getElementById('confirm-modal-confirm-btn');
        const cancelBtn = document.getElementById('confirm-modal-cancel-btn');
        const btnTextEl = document.getElementById('confirm-modal-btn-text');
        const btnIconEl = document.getElementById('confirm-modal-btn-icon');

        const themes = {
            danger: {
                accent: 'bg-gradient-to-r from-rose-500 via-rose-600 to-rose-500',
                iconBg: 'bg-rose-50 text-rose-600 ring-rose-50/60',
                icon: 'fa-solid fa-trash-can',
                btn: 'bg-rose-600 hover:bg-rose-700 text-white shadow-rose-600/20 focus:ring-rose-500',
                btnIcon: 'fa-solid fa-trash-can',
                defaultTitle: 'Delete Confirmation',
                defaultBtnText: 'Yes, Delete',
                showWarning: true,
                warningColor: 'text-rose-600 bg-rose-50/70 border-rose-100',
                defaultWarning: 'This action is permanent and cannot be undone.'
            },
            warning: {
                accent: 'bg-gradient-to-r from-amber-500 via-amber-600 to-amber-500',
                iconBg: 'bg-amber-50 text-amber-600 ring-amber-50/60',
                icon: 'fa-solid fa-triangle-exclamation',
                btn: 'bg-amber-500 hover:bg-amber-600 text-white shadow-amber-500/20 focus:ring-amber-400',
                btnIcon: 'fa-solid fa-check',
                defaultTitle: 'Warning',
                defaultBtnText: 'Confirm',
                showWarning: true,
                warningColor: 'text-amber-700 bg-amber-50/70 border-amber-100',
                defaultWarning: 'Please confirm before continuing.'
            },
            primary: {
                accent: 'bg-gradient-to-r from-primary via-blue-600 to-primary',
                iconBg: 'bg-blue-50 text-primary ring-blue-50/60',
                icon: 'fa-solid fa-circle-question',
                btn: 'bg-primary hover:bg-blue-700 text-white shadow-blue-500/20 focus:ring-primary',
                btnIcon: 'fa-solid fa-arrow-right',
                defaultTitle: 'Confirmation',
                defaultBtnText: 'Continue',
                showWarning: false,
                warningColor: 'text-blue-700 bg-blue-50/70 border-blue-100',
                defaultWarning: ''
            }
        };

        window.confirmDialog = function(options = {}) {
            return new Promise((resolve) => {
                confirmResolve = resolve;
                pendingForm = options.form || null;

                const type = options.type && themes[options.type] ? options.type : 'danger';
                const theme = themes[type];

                // Configure titles and text
                titleEl.textContent = options.title || theme.defaultTitle;
                messageEl.textContent = options.message || 'Are you sure you want to proceed?';

                // Item Name highlight box
                if (options.item && options.item.trim()) {
                    itemNameEl.textContent = options.item.trim();
                    itemBox.classList.remove('hidden');
                } else {
                    itemBox.classList.add('hidden');
                }

                // Warning badge
                const showWarn = options.showWarning !== undefined ? options.showWarning : theme.showWarning;
                if (showWarn) {
                    warningTextEl.textContent = options.warningText || theme.defaultWarning;
                    warningEl.className = 'mt-3 flex items-center gap-2 text-[11px] px-3 py-2 rounded-lg font-medium ' + theme.warningColor;
                    warningEl.classList.remove('hidden');
                } else {
                    warningEl.classList.add('hidden');
                }

                // Accent line
                accent.className = 'h-1.5 w-full ' + theme.accent;

                // Icon styling
                iconWrapper.className = 'w-12 h-12 rounded-2xl ring-8 flex items-center justify-center shrink-0 transition-colors ' + theme.iconBg;
                iconEl.className = (options.icon || theme.icon) + ' text-lg';

                // Buttons
                cancelBtn.textContent = options.cancelText || 'Cancel';
                btnTextEl.textContent = options.confirmText || theme.defaultBtnText;
                btnIconEl.innerHTML = `<i class="${options.confirmIcon || theme.btnIcon} text-xs"></i>`;
                confirmBtn.className = 'px-4 py-2 text-xs font-semibold rounded-xl shadow-md transition active:scale-95 focus:outline-none focus:ring-2 flex items-center gap-2 ' + theme.btn;
                confirmBtn.disabled = false;

                // Show modal with animation
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');

                requestAnimationFrame(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                    panel.classList.remove('opacity-0', 'scale-95');
                    panel.classList.add('opacity-100', 'scale-100');
                    cancelBtn.focus();
                });
            });
        };

        window.confirmAdminRemove = function(options = {}) {
            if (typeof window.confirmDialog === 'function') {
                return window.confirmDialog({
                    title: options.title || 'Remove Item',
                    message: options.message || 'Are you sure you want to remove this item?',
                    item: options.item || '',
                    type: 'danger',
                    confirmText: options.confirmText || 'Yes, Remove',
                    warningText: options.warningText,
                    showWarning: options.showWarning ?? false,
                });
            }
            return Promise.resolve(window.confirm(options.message || 'Are you sure you want to remove this item?'));
        };

        window.closeConfirmModal = function(confirmed = false) {
            backdrop.classList.remove('opacity-100');
            backdrop.classList.add('opacity-0');
            panel.classList.remove('opacity-100', 'scale-100');
            panel.classList.add('opacity-0', 'scale-95');

            setTimeout(() => {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');

                if (confirmResolve) {
                    confirmResolve(confirmed);
                    confirmResolve = null;
                }
                pendingForm = null;
            }, 180);
        };

        window.handleConfirmModalAction = function() {
            // Button loading feedback
            confirmBtn.disabled = true;
            btnIconEl.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-xs"></i>';
            btnTextEl.textContent = 'Processing...';

            if (pendingForm) {
                const targetForm = pendingForm;
                window.closeConfirmModal(true);
                // Submit target form directly
                targetForm.submit();
            } else {
                window.closeConfirmModal(true);
            }
        };

        // Keyboard handler (Escape to cancel)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                window.closeConfirmModal(false);
            }
        });

        // Global Event Delegation for declarative [data-confirm] forms and elements
        function initConfirmInterceptors() {
            // 1. Automatically convert existing forms with onsubmit="return confirm(...)"
            document.querySelectorAll('form[onsubmit*="confirm("]').forEach(form => {
                const onsubmitAttr = form.getAttribute('onsubmit');
                const match = onsubmitAttr.match(/confirm\s*\(\s*['"](.*?)['"]\s*\)/);
                if (match) {
                    const msg = match[1];
                    form.removeAttribute('onsubmit');
                    form.setAttribute('data-confirm', msg);
                    if (msg.toLowerCase().includes('delete')) {
                        form.setAttribute('data-confirm-title', 'Delete Confirmation');
                        form.setAttribute('data-confirm-btn', 'Yes, Delete');
                        form.setAttribute('data-confirm-type', 'danger');
                    } else if (msg.toLowerCase().includes('logout')) {
                        form.setAttribute('data-confirm-title', 'Confirm Logout');
                        form.setAttribute('data-confirm-btn', 'Logout');
                        form.setAttribute('data-confirm-type', 'warning');
                        form.setAttribute('data-confirm-warning', 'Your active administrative session will be terminated.');
                    }
                }
            });

            // 2. Intercept forms with data-confirm
            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form || !form.matches) return;

                if (form.hasAttribute('data-confirm')) {
                    e.preventDefault();
                    
                    const title = form.getAttribute('data-confirm-title') || 'Confirm Action';
                    const message = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
                    const item = form.getAttribute('data-confirm-item') || '';
                    const btnText = form.getAttribute('data-confirm-btn') || 'Yes, Proceed';
                    const type = form.getAttribute('data-confirm-type') || 'danger';
                    const warningText = form.getAttribute('data-confirm-warning') || undefined;

                    window.confirmDialog({
                        title: title,
                        message: message,
                        item: item,
                        confirmText: btnText,
                        type: type,
                        warningText: warningText,
                        form: form
                    });
                }
            }, true);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initConfirmInterceptors);
        } else {
            initConfirmInterceptors();
        }
    })();
</script>
