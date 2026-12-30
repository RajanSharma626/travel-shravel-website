@php
    $savedPackages = old('packages', $model->packages ?? []);
    if (!is_array($savedPackages)) {
        $savedPackages = [];
    }
    $savedPackages = array_values(array_filter($savedPackages, fn ($item) => is_array($item)));
@endphp

<input type="hidden" name="packages_submitted" value="1">

<div class="border-b border-slate-100 pb-4 mb-2">
    <h3 class="text-sm font-bold text-slate-900">Tour Package Tiers &amp; Variants</h3>
    <p class="text-[11px] text-slate-400 mt-0.5">Define package tiers (e.g. Standard, Deluxe, Luxury) with stay category, rich inclusions/details, and guest pricing.</p>
</div>

<div id="tour-packages-empty" class="{{ count($savedPackages) > 0 ? 'hidden ' : '' }}bg-slate-50 border border-dashed border-slate-200 rounded-xl p-8 text-center">
    <div class="w-11 h-11 rounded-full bg-white border border-slate-200 text-primary flex items-center justify-center mx-auto mb-3 shadow-xs">
        <i class="fa-solid fa-layer-group text-base"></i>
    </div>
    <p class="text-xs font-bold text-slate-700">No package tiers added yet</p>
    <p class="text-[11px] text-slate-400 mt-1 mb-4">Click below to add a package variant like Standard, Deluxe, or Luxury.</p>
    <button type="button" onclick="addTourPackage()"
        class="px-4 py-2 bg-white border border-slate-200 hover:border-primary/40 hover:text-primary text-slate-700 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
        <i class="fa-solid fa-plus text-[11px]"></i> Add Package
    </button>
</div>

<div id="tour-packages-container" class="space-y-4"></div>

<div id="tour-packages-add-footer" class="{{ count($savedPackages) > 0 ? '' : 'hidden ' }}flex justify-end pt-1">
    <button type="button" onclick="addTourPackage()"
        class="px-3.5 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
        <i class="fa-solid fa-plus text-[11px]"></i> Add Package
    </button>
</div>

@push('scripts')
<script>
(function () {
    const initialPackagesData = @json($savedPackages);
    let packageRowCounter = 0;

    function escapePackageHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function sanitizePackageEditorHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A', 'BLOCKQUOTE']);
        const indentableTags = new Set(['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'UL', 'OL', 'LI']);
        const cleanIndentStyle = typeof window.sanitizeIndentStyleAttr === 'function'
            ? window.sanitizeIndentStyleAttr
            : function() { return ''; };

        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    let target = child;
                    if (target.tagName === 'DIV') {
                        const p = document.createElement('p');
                        const safeStyle = cleanIndentStyle(target.getAttribute('style'));
                        if (safeStyle) p.setAttribute('style', safeStyle);
                        while (target.firstChild) p.appendChild(target.firstChild);
                        target.replaceWith(p);
                        target = p;
                    }

                    if (!allowedTags.has(target.tagName)) {
                        const textNode = document.createTextNode(target.textContent || '');
                        target.replaceWith(textNode);
                    } else {
                        Array.from(target.attributes).forEach(function(attr) {
                            const name = attr.name.toLowerCase();
                            if (target.tagName === 'A' && name === 'href') {
                                const val = attr.value.trim();
                                if (!/^https?:\/\//i.test(val) && !val.startsWith('/')) {
                                    target.removeAttribute(attr.name);
                                } else {
                                    target.setAttribute('target', '_blank');
                                    target.setAttribute('rel', 'noopener noreferrer');
                                }
                            } else if (name === 'style' && indentableTags.has(target.tagName)) {
                                const safeStyle = cleanIndentStyle(attr.value);
                                if (safeStyle) {
                                    target.setAttribute('style', safeStyle);
                                } else {
                                    target.removeAttribute(attr.name);
                                }
                            } else if (!(target.tagName === 'A' && (name === 'target' || name === 'rel'))) {
                                target.removeAttribute(attr.name);
                            }
                        });
                        cleanNode(target);
                    }
                }
            });
        }

        cleanNode(template.content);
        return template.innerHTML;
    }

    function buildPackageSummaryText(card) {
        if (!card) return 'Untitled Package';
        const name = String(card.querySelector('.package-name-input')?.value || '').trim();
        const hotel = String(card.querySelector('.package-hotel-input')?.value || '').trim();
        const adultRaw = String(card.querySelector('.package-adult-price-input')?.value || '').trim();
        const parts = [];
        if (name) parts.push(name);
        if (hotel) parts.push(hotel);
        if (adultRaw !== '' && !Number.isNaN(Number(adultRaw))) {
            parts.push('₹' + Number(adultRaw).toLocaleString('en-IN'));
        }
        return parts.length > 0 ? parts.join(' • ') : 'Untitled Package';
    }

    function updateTourPackageSummaryPreview(card) {
        const previewEl = card?.querySelector('.package-summary-preview');
        if (!previewEl) return;
        previewEl.textContent = `— ${buildPackageSummaryText(card)}`;
    }

    function setTourPackageExpanded(card, expanded) {
        if (!card) return;
        const collapseWrap = card.querySelector('.package-collapse');
        const toggleBtn = card.querySelector('.package-toggle-btn');
        const icon = card.querySelector('.package-toggle-icon');
        const preview = card.querySelector('.package-summary-preview');

        if (collapseWrap) {
            collapseWrap.dataset.expanded = expanded ? 'true' : 'false';
            collapseWrap.style.gridTemplateRows = expanded ? '1fr' : '0fr';
            collapseWrap.style.marginTop = expanded ? '0.875rem' : '0px';
            collapseWrap.style.opacity = expanded ? '1' : '0';
            collapseWrap.setAttribute('aria-hidden', expanded ? 'false' : 'true');
            collapseWrap.inert = !expanded;
        }
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        if (icon) icon.classList.toggle('rotate-180', !expanded);
        if (preview) {
            updateTourPackageSummaryPreview(card);
            preview.classList.toggle('hidden', expanded);
        }
    }

    window.toggleTourPackage = function(card) {
        if (!card) return;
        const collapseWrap = card.querySelector('.package-collapse');
        const isExpanded = collapseWrap ? collapseWrap.dataset.expanded !== 'false' : true;
        setTourPackageExpanded(card, !isExpanded);
    };

    function collapseAllTourPackages() {
        document.querySelectorAll('#tour-packages-container .tour-package-card').forEach(function(card) {
            setTourPackageExpanded(card, false);
        });
    }

    function syncPackageCardEditor(card) {
        const editor = card.querySelector('.package-description-editor');
        const textarea = card.querySelector('.package-description-input');
        const placeholder = card.querySelector('.package-description-placeholder');
        if (!editor || !textarea) return;

        const plainText = (editor.innerText || '').replace(/\u00A0/g, ' ').trim();
        const isEmpty = plainText.length === 0 && !editor.querySelector('ul, ol');
        textarea.value = isEmpty ? '' : sanitizePackageEditorHtml(editor.innerHTML).trim();
        if (placeholder) {
            placeholder.classList.toggle('hidden', !isEmpty);
        }
    }

    function reindexTourPackages() {
        const cards = document.querySelectorAll('#tour-packages-container .tour-package-card');
        cards.forEach(function(card, idx) {
            const label = card.querySelector('.package-index');
            if (label) label.textContent = idx + 1;
        });
        const emptyEl = document.getElementById('tour-packages-empty');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', cards.length > 0);
        }
        const footerAddEl = document.getElementById('tour-packages-add-footer');
        if (footerAddEl) {
            footerAddEl.classList.toggle('hidden', cards.length === 0);
        }
    }

    function formatPkgPriceValue(val) {
        if (val === null || val === undefined || val === '') return '';
        return String(val);
    }

    window.addTourPackage = function(item = null, options = {}) {
        const container = document.getElementById('tour-packages-container');
        if (!container) return;

        const collapseOthers = options.collapseOthers !== false;
        const animateOpen = options.animateOpen !== false;

        if (collapseOthers) {
            collapseAllTourPackages();
        }

        const data = item && typeof item === 'object' ? item : {};
        const idx = packageRowCounter++;
        const cardId = `tour-package-card-${idx}`;

        const card = document.createElement('div');
        card.className = 'tour-package-card bg-slate-50 border border-slate-200 rounded-xl p-4 relative transition-colors';
        card.id = cardId;
        const initialGrid = animateOpen ? '0fr' : '1fr';
        const initialMargin = animateOpen ? '0px' : '0.875rem';
        const initialOpacity = animateOpen ? '0' : '1';
        const initialExpandedAttr = animateOpen ? 'false' : 'true';
        const initialHiddenAttr = animateOpen ? 'true' : 'false';

        card.innerHTML = `
            <div class="flex items-center justify-between gap-3">
                <button type="button" onclick="toggleTourPackage(this.closest('.tour-package-card'))" class="flex items-center gap-2 text-left min-w-0 flex-1 cursor-pointer group">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 shrink-0">
                        <i class="fa-solid fa-layer-group text-primary"></i>
                        Package <span class="package-index">1</span>
                    </span>
                    <span class="package-summary-preview hidden text-xs font-semibold text-slate-500 truncate"></span>
                </button>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="toggleTourPackage(this.closest('.tour-package-card'))"
                        class="package-toggle-btn w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer"
                        aria-expanded="true" title="Collapse / Expand">
                        <i class="fa-solid fa-chevron-up package-toggle-icon text-[11px] transition-transform duration-300 ease-out"></i>
                    </button>
                    <button type="button" onclick="removeTourPackage('${cardId}')"
                        class="w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                        title="Remove Package" aria-label="Remove Package">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="package-collapse grid" data-expanded="${initialExpandedAttr}" aria-hidden="${initialHiddenAttr}"
                style="grid-template-rows: ${initialGrid}; margin-top: ${initialMargin}; opacity: ${initialOpacity}; transition: grid-template-rows 280ms cubic-bezier(0.4, 0, 0.2, 1), margin-top 280ms cubic-bezier(0.4, 0, 0.2, 1), opacity 220ms ease;">
                <div class="overflow-hidden min-h-0">
                    <div class="space-y-4 pt-1 border-t border-slate-200/70">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-2">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Package Name</label>
                                <input type="text" name="packages[${idx}][name]"
                                    value="${escapePackageHtml(data.name || '')}"
                                    placeholder="e.g. Standard, Deluxe, Luxury"
                                    class="package-name-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Hotel / Stay Category</label>
                                <input type="text" name="packages[${idx}][hotel_category]"
                                    value="${escapePackageHtml(data.hotel_category || '')}"
                                    placeholder="e.g. 3-Star Hotels &amp; Houseboat"
                                    class="package-hotel-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Package Details &amp; Inclusions</label>
                            <div class="border border-slate-200 rounded-xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                                <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200">
                                    <select data-package-block
                                        class="text-[11px] font-semibold text-slate-600 bg-white border border-slate-200 rounded-md px-2 py-1 outline-none cursor-pointer">
                                        <option value="P">Normal</option>
                                        <option value="H3">Subheading</option>
                                        <option value="H4">Section Title</option>
                                    </select>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-package-cmd="bold" title="Bold" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-bold text-[11px]"></i></button>
                                    <button type="button" data-package-cmd="italic" title="Italic" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-italic text-[11px]"></i></button>
                                    <button type="button" data-package-cmd="underline" title="Underline" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-underline text-[11px]"></i></button>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-package-cmd="insertUnorderedList" title="Bullet List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ul text-[11px]"></i></button>
                                    <button type="button" data-package-cmd="insertOrderedList" title="Numbered List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ol text-[11px]"></i></button>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-package-indent="2" title="Increase Indent (Tab)" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-indent text-[11px]"></i></button>
                                    <button type="button" data-package-indent="-2" title="Decrease Indent (Shift+Tab)" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-outdent text-[11px]"></i></button>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-package-link title="Insert Link" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-link text-[11px]"></i></button>
                                    <button type="button" data-package-cmd="removeFormat" title="Clear Formatting" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-eraser text-[11px]"></i></button>
                                    <button type="button" data-package-cmd="undo" title="Undo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-left text-[11px]"></i></button>
                                    <button type="button" data-package-cmd="redo" title="Redo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-right text-[11px]"></i></button>
                                </div>
                                <div class="relative">
                                    <div class="package-description-editor min-h-[120px] max-h-[260px] overflow-y-auto px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed outline-none [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2 [&_ul_ul]:list-[circle] [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-2 [&_ol_ol]:list-[lower-alpha] [&_h3]:text-sm [&_h3]:font-bold [&_h4]:text-xs [&_h4]:font-bold [&_blockquote]:border-l-2 [&_blockquote]:border-primary/40 [&_blockquote]:pl-3 [&_blockquote]:my-2 [&_a]:text-primary [&_a]:underline"
                                        contenteditable="true"></div>
                                    <div class="package-description-placeholder pointer-events-none absolute top-2.5 left-3.5 text-xs text-slate-400">
                                        Describe hotel standards, meals, transfers, sightseeing included in this tier...
                                    </div>
                                </div>
                                <textarea name="packages[${idx}][description]" class="package-description-input hidden"></textarea>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Adult Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="packages[${idx}][adult_price]"
                                        value="${escapePackageHtml(formatPkgPriceValue(data.adult_price))}" placeholder="0.00"
                                        class="package-adult-price-input w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Child (6-11y) Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="packages[${idx}][child_6_11_price]"
                                        value="${escapePackageHtml(formatPkgPriceValue(data.child_6_11_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Child (2-5y) Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="packages[${idx}][child_2_5_price]"
                                        value="${escapePackageHtml(formatPkgPriceValue(data.child_2_5_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Infant Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="packages[${idx}][infant_price]"
                                        value="${escapePackageHtml(formatPkgPriceValue(data.infant_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-amber-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-handshake text-amber-600 text-[10px]"></i> Agent / Partner Prices (Optional)
                                </span>
                                <span class="text-[10px] text-amber-700/80">Leave blank to fall back to Normal package prices</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Adult Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="packages[${idx}][agent_adult_price]"
                                            value="${escapePackageHtml(formatPkgPriceValue(data.agent_adult_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(6-11y) Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="packages[${idx}][agent_child_6_11_price]"
                                            value="${escapePackageHtml(formatPkgPriceValue(data.agent_child_6_11_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(2-5y) Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="packages[${idx}][agent_child_2_5_price]"
                                            value="${escapePackageHtml(formatPkgPriceValue(data.agent_child_2_5_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Infant Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="packages[${idx}][agent_infant_price]"
                                            value="${escapePackageHtml(formatPkgPriceValue(data.agent_infant_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        container.appendChild(card);

        const nameInput = card.querySelector('.package-name-input');
        const hotelInput = card.querySelector('.package-hotel-input');
        const adultInput = card.querySelector('.package-adult-price-input');
        const editorEl = card.querySelector('.package-description-editor');

        [nameInput, hotelInput, adultInput].forEach(function(inputEl) {
            inputEl?.addEventListener('input', function() {
                updateTourPackageSummaryPreview(card);
            });
        });

        if (editorEl) {
            editorEl.innerHTML = sanitizePackageEditorHtml(data.description || '');
            editorEl.addEventListener('input', function() {
                syncPackageCardEditor(card);
            });
            editorEl.addEventListener('blur', function() {
                syncPackageCardEditor(card);
            });
            editorEl.addEventListener('keydown', function(e) {
                if (e.key === 'Tab') {
                    e.preventDefault();
                    window.adjustRichBlockIndent?.(editorEl, e.shiftKey ? -2 : 2, function() {
                        syncPackageCardEditor(card);
                    });
                }
            });
            editorEl.addEventListener('paste', function(e) {
                const html = e.clipboardData?.getData('text/html');
                if (html) {
                    e.preventDefault();
                    document.execCommand('insertHTML', false, sanitizePackageEditorHtml(html));
                    syncPackageCardEditor(card);
                }
            });
        }

        card.querySelectorAll('[data-package-cmd]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
            btn.addEventListener('click', function() {
                editorEl?.focus();
                document.execCommand(btn.getAttribute('data-package-cmd'), false, null);
                syncPackageCardEditor(card);
            });
        });

        card.querySelectorAll('[data-package-indent]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) { e.preventDefault(); });
            btn.addEventListener('click', function() {
                const delta = parseFloat(btn.getAttribute('data-package-indent') || '0') || 0;
                window.adjustRichBlockIndent?.(editorEl, delta, function() {
                    syncPackageCardEditor(card);
                });
            });
        });

        card.querySelector('[data-package-block]')?.addEventListener('change', function() {
            editorEl?.focus();
            document.execCommand('formatBlock', false, `<${this.value}>`);
            syncPackageCardEditor(card);
        });

        card.querySelector('[data-package-link]')?.addEventListener('mousedown', function(e) { e.preventDefault(); });
        card.querySelector('[data-package-link]')?.addEventListener('click', function() {
            const url = prompt('Enter URL (https://... or /path):');
            if (url && (/^https?:\/\//i.test(url.trim()) || url.trim().startsWith('/'))) {
                editorEl?.focus();
                document.execCommand('createLink', false, url.trim());
                syncPackageCardEditor(card);
            }
        });

        syncPackageCardEditor(card);
        updateTourPackageSummaryPreview(card);
        reindexTourPackages();

        if (animateOpen) {
            requestAnimationFrame(function() {
                setTourPackageExpanded(card, true);
                nameInput?.focus();
            });
        }
    };

    window.removeTourPackage = async function(cardId) {
        const card = document.getElementById(cardId);
        if (!card) return;

        const pkgNum = card.querySelector('.package-index')?.textContent?.trim() || '';
        const summary = buildPackageSummaryText(card);
        const itemLabel = pkgNum
            ? `Package ${pkgNum}${summary !== 'Untitled Package' ? ' — ' + summary : ''}`
            : summary;

        const confirmed = typeof window.confirmDialog === 'function'
            ? await window.confirmDialog({
                title: 'Remove Package',
                message: 'Are you sure you want to remove this tour package tier?',
                item: itemLabel,
                type: 'danger',
                confirmText: 'Yes, Remove',
                showWarning: false,
            })
            : window.confirm('Are you sure you want to remove this tour package tier?');

        if (!confirmed) return;
        card.remove();
        reindexTourPackages();
    };

    window.syncTourPackagesInputs = function() {
        document.querySelectorAll('#tour-packages-container .tour-package-card').forEach(function(card) {
            syncPackageCardEditor(card);
        });
    };

    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('tour-packages-container');
        if (!container) return;
        container.innerHTML = '';
        if (Array.isArray(initialPackagesData) && initialPackagesData.length > 0) {
            initialPackagesData.forEach(function(item) {
                window.addTourPackage(item, { collapseOthers: false, animateOpen: false });
            });
        }
        reindexTourPackages();
    });
})();
</script>
@endpush
