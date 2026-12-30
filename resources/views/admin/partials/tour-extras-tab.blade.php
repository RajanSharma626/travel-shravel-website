@php
    $masterDestinations = \App\Models\MasterDataItem::activeDestinations(false);
    $savedExtras = old('extras', $model->extras ?? []);
    if (!is_array($savedExtras)) {
        $savedExtras = [];
    }
    $savedExtras = array_values(array_filter($savedExtras, fn ($item) => is_array($item)));
@endphp

<input type="hidden" name="extras_submitted" value="1">

<div class="border-b border-slate-100 pb-4 mb-2">
    <h3 class="text-sm font-bold text-slate-900">Extra Tours &amp; Activities</h3>
    <p class="text-[11px] text-slate-400 mt-0.5">Add custom optional extra tours with location, rich Tour / Activity details, and guest pricing.</p>
</div>

@if(empty($masterDestinations))
    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] flex items-center justify-between gap-3">
        <span>No active destinations found in Master Data. Add Country, Destination, and Locations to populate dropdowns.</span>
        <a href="{{ route('admin.destinations.index') }}" class="font-bold underline whitespace-nowrap">Manage Destinations</a>
    </div>
@endif

<div id="tour-extras-empty" class="{{ count($savedExtras) > 0 ? 'hidden ' : '' }}bg-slate-50 border border-dashed border-slate-200 rounded-xl p-8 text-center">
    <div class="w-11 h-11 rounded-full bg-white border border-slate-200 text-primary flex items-center justify-center mx-auto mb-3 shadow-xs">
        <i class="fa-solid fa-compass text-base"></i>
    </div>
    <p class="text-xs font-bold text-slate-700">No extra tours added yet</p>
    <p class="text-[11px] text-slate-400 mt-1 mb-4">Click below to add a custom extra tour with destination details and pricing.</p>
    <button type="button" onclick="addTourExtra()"
        class="px-4 py-2 bg-white border border-slate-200 hover:border-primary/40 hover:text-primary text-slate-700 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
        <i class="fa-solid fa-plus text-[11px]"></i> Add Extra Tour
    </button>
</div>

<div id="tour-extras-container" class="space-y-4"></div>

<div id="tour-extras-add-footer" class="{{ count($savedExtras) > 0 ? '' : 'hidden ' }}flex justify-end pt-1">
    <button type="button" onclick="addTourExtra()"
        class="px-3.5 py-2 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer shrink-0">
        <i class="fa-solid fa-plus text-[11px]"></i> Add Extra Tour
    </button>
</div>

@push('scripts')
<script>
(function () {
    const masterDestinations = @json($masterDestinations);
    const initialExtrasData = @json($savedExtras);
    let extraRowCounter = 0;

    function escapeExtraHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function sanitizeExtraEditorHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A', 'BLOCKQUOTE']);

        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    if (!allowedTags.has(child.tagName)) {
                        const textNode = document.createTextNode(child.textContent || '');
                        child.replaceWith(textNode);
                    } else {
                        Array.from(child.attributes).forEach(function(attr) {
                            const name = attr.name.toLowerCase();
                            if (child.tagName === 'A' && name === 'href') {
                                const val = attr.value.trim();
                                if (!/^https?:\/\//i.test(val) && !val.startsWith('/')) {
                                    child.removeAttribute(attr.name);
                                } else {
                                    child.setAttribute('target', '_blank');
                                    child.setAttribute('rel', 'noopener noreferrer');
                                }
                            } else if (!(child.tagName === 'A' && (name === 'target' || name === 'rel'))) {
                                child.removeAttribute(attr.name);
                            }
                        });
                        cleanNode(child);
                    }
                }
            });
        }

        cleanNode(template.content);
        return template.innerHTML;
    }

    function uniqueCountries() {
        const seen = new Set();
        const list = [];
        masterDestinations.forEach(function(entry) {
            const c = String(entry.country || '').trim();
            if (c && !seen.has(c.toLowerCase())) {
                seen.add(c.toLowerCase());
                list.push(c);
            }
        });
        return list;
    }

    function destinationsForCountry(countryName) {
        const key = String(countryName || '').trim().toLowerCase();
        if (!key) return [];
        const seen = new Set();
        const list = [];
        masterDestinations.forEach(function(entry) {
            const c = String(entry.country || '').trim().toLowerCase();
            const city = String(entry.city || '').trim();
            if (c === key && city && !seen.has(city.toLowerCase())) {
                seen.add(city.toLowerCase());
                list.push(city);
            }
        });
        return list;
    }

    function locationsForCountryDestination(countryName, destinationName) {
        const cKey = String(countryName || '').trim().toLowerCase();
        const dKey = String(destinationName || '').trim().toLowerCase();
        if (!cKey || !dKey) return [];
        const match = masterDestinations.find(function(entry) {
            return String(entry.country || '').trim().toLowerCase() === cKey
                && String(entry.city || '').trim().toLowerCase() === dKey;
        });
        if (!match || !Array.isArray(match.locations)) return [];
        const seen = new Set();
        return match.locations
            .map(v => String(v || '').trim())
            .filter(function(v) {
                const lower = v.toLowerCase();
                if (!v || seen.has(lower)) return false;
                seen.add(lower);
                return true;
            });
    }

    function populateSelectOptions(selectEl, optionsList, currentValue, placeholderText) {
        if (!selectEl) return;
        const currentTrimmed = String(currentValue || '').trim();
        selectEl.innerHTML = '';

        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = placeholderText;
        selectEl.appendChild(defaultOpt);

        let matched = false;
        optionsList.forEach(function(val) {
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = val;
            if (currentTrimmed && val.toLowerCase() === currentTrimmed.toLowerCase()) {
                opt.selected = true;
                matched = true;
            }
            selectEl.appendChild(opt);
        });

        if (currentTrimmed && !matched) {
            const customOpt = document.createElement('option');
            customOpt.value = currentTrimmed;
            customOpt.textContent = currentTrimmed;
            customOpt.selected = true;
            selectEl.appendChild(customOpt);
        }
    }

    function syncCardCascade(card, seedCountry, seedDestination, seedLocation) {
        const countrySelect = card.querySelector('.extra-country-select');
        const destinationSelect = card.querySelector('.extra-destination-select');
        const locationSelect = card.querySelector('.extra-location-select');
        if (!countrySelect || !destinationSelect || !locationSelect) return;

        const chosenCountry = seedCountry !== undefined ? seedCountry : countrySelect.value;
        populateSelectOptions(countrySelect, uniqueCountries(), chosenCountry, 'Select Country');

        const activeCountry = countrySelect.value;
        const destOptions = destinationsForCountry(activeCountry);
        const chosenDest = seedDestination !== undefined ? seedDestination : destinationSelect.value;
        populateSelectOptions(
            destinationSelect,
            destOptions,
            chosenDest,
            activeCountry ? (destOptions.length ? 'Select Destination' : 'No Destinations Found') : 'Select Country First'
        );
        destinationSelect.disabled = !activeCountry && destOptions.length === 0 && !destinationSelect.value;

        const activeDest = destinationSelect.value;
        const locOptions = locationsForCountryDestination(activeCountry, activeDest);
        const chosenLoc = seedLocation !== undefined ? seedLocation : locationSelect.value;
        populateSelectOptions(
            locationSelect,
            locOptions,
            chosenLoc,
            activeDest ? (locOptions.length ? 'Select Location' : 'No Locations Listed') : 'Select Destination First'
        );
        locationSelect.disabled = !activeDest && locOptions.length === 0 && !locationSelect.value;
    }

    function syncExtraCardEditor(card) {
        const editor = card.querySelector('.extra-description-editor');
        const textarea = card.querySelector('.extra-description-input');
        const placeholder = card.querySelector('.extra-description-placeholder');
        if (!editor || !textarea) return;

        const plainText = (editor.innerText || '').replace(/\u00A0/g, ' ').trim();
        const isEmpty = plainText.length === 0 && !editor.querySelector('ul, ol');
        textarea.value = isEmpty ? '' : sanitizeExtraEditorHtml(editor.innerHTML).trim();
        if (placeholder) {
            placeholder.classList.toggle('hidden', !isEmpty);
        }
    }

    function buildExtraSummaryText(card) {
        if (!card) return 'Untitled Extra';
        const title = String(card.querySelector('.extra-title-input')?.value || '').trim();
        const loc = String(card.querySelector('.extra-location-select')?.value || '').trim();
        const dest = String(card.querySelector('.extra-destination-select')?.value || '').trim();
        const country = String(card.querySelector('.extra-country-select')?.value || '').trim();
        const geoParts = [loc, dest, country].filter(Boolean);
        const geoText = geoParts.join(', ');
        if (title && geoText) {
            return `${title} • ${geoText}`;
        }
        if (title) {
            return title;
        }
        if (geoText) {
            return geoText;
        }
        const plainDesc = String(card.querySelector('.extra-description-editor')?.innerText || '')
            .replace(/\u00A0/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (plainDesc) {
            return plainDesc.length > 60 ? plainDesc.slice(0, 57) + '...' : plainDesc;
        }
        return 'Untitled Extra';
    }

    function updateTourExtraSummaryPreview(card) {
        const previewEl = card?.querySelector('.extra-summary-preview');
        if (!previewEl) return;
        previewEl.textContent = `— ${buildExtraSummaryText(card)}`;
    }

    function setTourExtraExpanded(card, expanded) {
        if (!card) return;
        const collapseWrap = card.querySelector('.extra-collapse');
        const toggleBtn = card.querySelector('.extra-toggle-btn');
        const icon = card.querySelector('.extra-toggle-icon');
        const preview = card.querySelector('.extra-summary-preview');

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
            updateTourExtraSummaryPreview(card);
            preview.classList.toggle('hidden', expanded);
        }
    }

    window.toggleTourExtra = function(card) {
        if (!card) return;
        const collapseWrap = card.querySelector('.extra-collapse');
        const isExpanded = collapseWrap ? collapseWrap.dataset.expanded !== 'false' : true;
        setTourExtraExpanded(card, !isExpanded);
    };

    function collapseAllTourExtras() {
        document.querySelectorAll('#tour-extras-container .tour-extra-card').forEach(function(card) {
            setTourExtraExpanded(card, false);
        });
    }

    function reindexTourExtras() {
        const cards = document.querySelectorAll('#tour-extras-container .tour-extra-card');
        cards.forEach(function(card, idx) {
            const label = card.querySelector('.extra-index');
            if (label) label.textContent = idx + 1;
        });
        const emptyEl = document.getElementById('tour-extras-empty');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', cards.length > 0);
        }
        const footerAddEl = document.getElementById('tour-extras-add-footer');
        if (footerAddEl) {
            footerAddEl.classList.toggle('hidden', cards.length === 0);
        }
    }

    function formatPriceInputValue(val) {
        if (val === null || val === undefined || val === '') return '';
        return String(val);
    }

    window.addTourExtra = function(item = null, options = {}) {
        const container = document.getElementById('tour-extras-container');
        if (!container) return;

        const collapseOthers = options.collapseOthers !== false;
        const animateOpen = options.animateOpen !== false;

        if (collapseOthers) {
            collapseAllTourExtras();
        }

        const data = item && typeof item === 'object' ? item : {};
        const idx = extraRowCounter++;
        const cardId = `tour-extra-card-${idx}`;

        const card = document.createElement('div');
        card.className = 'tour-extra-card bg-slate-50 border border-slate-200 rounded-xl p-4 relative transition-colors';
        card.id = cardId;
        const initialGrid = animateOpen ? '0fr' : '1fr';
        const initialMargin = animateOpen ? '0px' : '0.875rem';
        const initialOpacity = animateOpen ? '0' : '1';
        const initialExpandedAttr = animateOpen ? 'false' : 'true';
        const initialHiddenAttr = animateOpen ? 'true' : 'false';

        card.innerHTML = `
            <div class="flex items-center justify-between gap-3">
                <button type="button" onclick="toggleTourExtra(this.closest('.tour-extra-card'))" class="flex items-center gap-2 text-left min-w-0 flex-1 cursor-pointer group">
                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 shrink-0">
                        <i class="fa-solid fa-map-location-dot text-primary"></i>
                        Extra Tour <span class="extra-index">1</span>
                    </span>
                    <span class="extra-summary-preview hidden text-xs font-semibold text-slate-500 truncate"></span>
                </button>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" onclick="toggleTourExtra(this.closest('.tour-extra-card'))"
                        class="extra-toggle-btn w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer"
                        aria-expanded="true" title="Collapse / Expand">
                        <i class="fa-solid fa-chevron-up extra-toggle-icon text-[11px] transition-transform duration-300 ease-out"></i>
                    </button>
                    <button type="button" onclick="removeTourExtra('${cardId}')"
                        class="w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 flex items-center justify-center transition cursor-pointer"
                        title="Remove Extra Tour" aria-label="Remove Extra Tour">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="extra-collapse grid" data-expanded="${initialExpandedAttr}" aria-hidden="${initialHiddenAttr}"
                style="grid-template-rows: ${initialGrid}; margin-top: ${initialMargin}; opacity: ${initialOpacity}; transition: grid-template-rows 280ms cubic-bezier(0.4, 0, 0.2, 1), margin-top 280ms cubic-bezier(0.4, 0, 0.2, 1), opacity 220ms ease;">
                <div class="overflow-hidden min-h-0">
                    <div class="space-y-4 pt-1 border-t border-slate-200/70">
                        <div class="pt-2">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tour Title</label>
                            <input type="text" name="extras[${idx}][title]"
                                value="${escapeExtraHtml(data.title || '')}"
                                placeholder="e.g. Gulmarg Gondola Phase 2 &amp; Adventure Ride"
                                class="extra-title-input w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Country</label>
                                <select name="extras[${idx}][country]"
                                    class="extra-country-select w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white"></select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Destination</label>
                                <select name="extras[${idx}][destination]"
                                    class="extra-destination-select w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white disabled:bg-slate-100 disabled:text-slate-400"></select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Location</label>
                                <select name="extras[${idx}][location]"
                                    class="extra-location-select w-full px-3 py-2 border border-slate-200 rounded-lg text-xs outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white disabled:bg-slate-100 disabled:text-slate-400"></select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tour / Activity</label>
                            <div class="border border-slate-200 rounded-xl overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                                <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200">
                                    <select data-extra-block
                                        class="text-[11px] font-semibold text-slate-600 bg-white border border-slate-200 rounded-md px-2 py-1 outline-none cursor-pointer">
                                        <option value="P">Normal</option>
                                        <option value="H3">Subheading</option>
                                        <option value="H4">Section Title</option>
                                    </select>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-extra-cmd="bold" title="Bold" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-bold text-[11px]"></i></button>
                                    <button type="button" data-extra-cmd="italic" title="Italic" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-italic text-[11px]"></i></button>
                                    <button type="button" data-extra-cmd="underline" title="Underline" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-underline text-[11px]"></i></button>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-extra-cmd="insertUnorderedList" title="Bullet List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ul text-[11px]"></i></button>
                                    <button type="button" data-extra-cmd="insertOrderedList" title="Numbered List" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-list-ol text-[11px]"></i></button>
                                    <div class="w-px h-4 bg-slate-200 mx-1"></div>
                                    <button type="button" data-extra-link title="Insert Link" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-link text-[11px]"></i></button>
                                    <button type="button" data-extra-cmd="removeFormat" title="Clear Formatting" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-eraser text-[11px]"></i></button>
                                    <button type="button" data-extra-cmd="undo" title="Undo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-left text-[11px]"></i></button>
                                    <button type="button" data-extra-cmd="redo" title="Redo" class="w-7 h-7 rounded-md flex items-center justify-center text-slate-600 hover:bg-slate-200/70 transition cursor-pointer"><i class="fa-solid fa-rotate-right text-[11px]"></i></button>
                                </div>
                                <div class="relative">
                                    <div class="extra-description-editor min-h-[120px] max-h-[260px] overflow-y-auto px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed outline-none"
                                        contenteditable="true"></div>
                                    <div class="extra-description-placeholder pointer-events-none absolute top-2.5 left-3.5 text-xs text-slate-400">
                                        Describe the optional extra tour or activity, timings, highlights...
                                    </div>
                                </div>
                                <textarea name="extras[${idx}][description]" class="extra-description-input hidden"></textarea>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Adult Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="extras[${idx}][adult_price]"
                                        value="${escapeExtraHtml(formatPriceInputValue(data.adult_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Child (6-11y) Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="extras[${idx}][child_6_11_price]"
                                        value="${escapeExtraHtml(formatPriceInputValue(data.child_6_11_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Child (2-5y) Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="extras[${idx}][child_2_5_price]"
                                        value="${escapeExtraHtml(formatPriceInputValue(data.child_2_5_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Infant Price</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                    <input type="number" step="0.01" min="0" name="extras[${idx}][infant_price]"
                                        value="${escapeExtraHtml(formatPriceInputValue(data.infant_price))}" placeholder="0.00"
                                        class="w-full pl-7 pr-3 py-2 border border-slate-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition bg-white">
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-amber-50/50 border border-amber-200/70 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-amber-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-handshake text-amber-600 text-[10px]"></i> Agent / Partner Prices (Optional)
                                </span>
                                <span class="text-[10px] text-amber-700/80">Leave blank to fall back to Normal extra prices</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Adult Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="extras[${idx}][agent_adult_price]"
                                            value="${escapeExtraHtml(formatPriceInputValue(data.agent_adult_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(6-11y) Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="extras[${idx}][agent_child_6_11_price]"
                                            value="${escapeExtraHtml(formatPriceInputValue(data.agent_child_6_11_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent C(2-5y) Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="extras[${idx}][agent_child_2_5_price]"
                                            value="${escapeExtraHtml(formatPriceInputValue(data.agent_child_2_5_price))}" placeholder="Same as Normal"
                                            class="w-full pl-7 pr-3 py-1.5 border border-amber-200 rounded-lg text-xs font-semibold outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent transition bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Agent Infant Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-semibold">₹</span>
                                        <input type="number" step="0.01" min="0" name="extras[${idx}][agent_infant_price]"
                                            value="${escapeExtraHtml(formatPriceInputValue(data.agent_infant_price))}" placeholder="Same as Normal"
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

        const titleInput = card.querySelector('.extra-title-input');
        const countrySelect = card.querySelector('.extra-country-select');
        const destinationSelect = card.querySelector('.extra-destination-select');
        const locationSelect = card.querySelector('.extra-location-select');
        const editorEl = card.querySelector('.extra-description-editor');

        syncCardCascade(card, data.country || '', data.destination || '', data.location || '');

        titleInput?.addEventListener('input', function() {
            updateTourExtraSummaryPreview(card);
        });

        countrySelect?.addEventListener('change', function() {
            syncCardCascade(card, countrySelect.value, '', '');
            updateTourExtraSummaryPreview(card);
        });

        destinationSelect?.addEventListener('change', function() {
            syncCardCascade(card, countrySelect.value, destinationSelect.value, '');
            updateTourExtraSummaryPreview(card);
        });

        locationSelect?.addEventListener('change', function() {
            updateTourExtraSummaryPreview(card);
        });

        if (editorEl) {
            editorEl.innerHTML = sanitizeExtraEditorHtml(data.description || '');
            editorEl.addEventListener('input', function() {
                syncExtraCardEditor(card);
                updateTourExtraSummaryPreview(card);
            });
            editorEl.addEventListener('blur', function() {
                syncExtraCardEditor(card);
                updateTourExtraSummaryPreview(card);
            });
            editorEl.addEventListener('paste', function(e) {
                const html = e.clipboardData?.getData('text/html');
                if (html) {
                    e.preventDefault();
                    document.execCommand('insertHTML', false, sanitizeExtraEditorHtml(html));
                    syncExtraCardEditor(card);
                    updateTourExtraSummaryPreview(card);
                }
            });
        }

        card.querySelectorAll('[data-extra-cmd]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                editorEl?.focus();
                document.execCommand(btn.getAttribute('data-extra-cmd'), false, null);
                syncExtraCardEditor(card);
            });
        });

        card.querySelector('[data-extra-block]')?.addEventListener('change', function() {
            editorEl?.focus();
            document.execCommand('formatBlock', false, `<${this.value}>`);
            syncExtraCardEditor(card);
        });

        card.querySelector('[data-extra-link]')?.addEventListener('click', function() {
            const url = prompt('Enter URL (https://... or /path):');
            if (url && (/^https?:\/\//i.test(url.trim()) || url.trim().startsWith('/'))) {
                editorEl?.focus();
                document.execCommand('createLink', false, url.trim());
                syncExtraCardEditor(card);
            }
        });

        syncExtraCardEditor(card);
        updateTourExtraSummaryPreview(card);
        reindexTourExtras();

        if (animateOpen) {
            requestAnimationFrame(function() {
                setTourExtraExpanded(card, true);
                (titleInput || countrySelect)?.focus();
            });
        }
    };

    window.removeTourExtra = async function(cardId) {
        const card = document.getElementById(cardId);
        if (!card) return;

        const extraNum = card.querySelector('.extra-index')?.textContent?.trim() || '';
        const summary = buildExtraSummaryText(card);
        const itemLabel = extraNum
            ? `Extra Tour ${extraNum}${summary !== 'Untitled Extra' ? ' — ' + summary : ''}`
            : summary;

        const confirmed = typeof window.confirmDialog === 'function'
            ? await window.confirmDialog({
                title: 'Remove Extra Tour',
                message: 'Are you sure you want to remove this extra tour?',
                item: itemLabel,
                type: 'danger',
                confirmText: 'Yes, Remove',
                showWarning: false,
            })
            : window.confirm('Are you sure you want to remove this extra tour?');

        if (!confirmed) return;
        card.remove();
        reindexTourExtras();
    };

    window.syncTourExtrasInputs = function() {
        document.querySelectorAll('#tour-extras-container .tour-extra-card').forEach(function(card) {
            syncExtraCardEditor(card);
        });
    };

    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('tour-extras-container');
        if (!container) return;
        container.innerHTML = '';
        if (Array.isArray(initialExtrasData) && initialExtrasData.length > 0) {
            initialExtrasData.forEach(function(item) {
                window.addTourExtra(item, { collapseOthers: false, animateOpen: false });
            });
        }
        reindexTourExtras();
    });
})();
</script>
@endpush
