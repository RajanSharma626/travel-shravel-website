@php
    $toastCallback = $toastCallback ?? '';
    $faqItems = old('faqs', ($model && is_array($model->faqs ?? null)) ? $model->faqs : []);
    if (!is_array($faqItems)) {
        $faqItems = [];
    }
    $normalizedFaqItems = [];
    foreach ($faqItems as $row) {
        if (!is_array($row)) {
            continue;
        }
        $q = trim((string) ($row['question'] ?? ''));
        $a = trim((string) ($row['answer'] ?? ''));
        $aPlain = trim(html_entity_decode(strip_tags($a), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($q !== '' && $aPlain !== '') {
            $normalizedFaqItems[] = ['question' => $q, 'answer' => $a];
        }
    }
    $initialFaqCount = count($normalizedFaqItems);
@endphp

<input type="hidden" name="faqs_submitted" id="faq-submitted-input" value="1">
<div id="faq-hidden-inputs">
    @foreach ($normalizedFaqItems as $idx => $faq)
        <input type="hidden" name="faqs[{{ $idx }}][question]" value="{{ $faq['question'] }}">
        <input type="hidden" name="faqs[{{ $idx }}][answer]" value="{{ $faq['answer'] }}">
    @endforeach
</div>

<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                <i class="fa-regular fa-circle-question text-sm"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-slate-800">Frequently Asked Questions</h4>
                <p class="text-[11px] text-slate-400">Add, edit, or remove FAQs directly — changes save automatically.</p>
            </div>
        </div>
    </div>

    {{-- Direct Add Composer --}}
    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
        <div>
            <label for="faq-new-question" class="block text-[11px] font-semibold text-slate-600 mb-1">Question <span class="text-rose-500">*</span></label>
            <input type="text" id="faq-new-question" maxlength="500"
                placeholder="e.g. What is the cancellation or check-in policy?"
                class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
        </div>

        <div>
            <label for="faq-new-answer-editor" class="block text-[11px] font-semibold text-slate-600 mb-1">Answer <span class="text-rose-500">*</span></label>
            <div id="faq-new-answer-shell"></div>
        </div>

        <div class="flex items-center justify-between gap-3 pt-1">
            <p id="faq-composer-error" class="text-[11px] text-rose-600 font-medium hidden"></p>
            <button type="button" id="faq-add-btn" onclick="addAndSaveFaq()"
                class="ml-auto px-4 py-2 bg-primary hover:bg-blue-700 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded-lg text-xs font-semibold shadow-sm transition inline-flex items-center gap-1.5 cursor-pointer">
                <i id="faq-add-icon" class="fa-solid fa-plus text-[11px]"></i>
                <span id="faq-add-label">Add FAQ</span>
            </button>
        </div>
    </div>

    {{-- Saved FAQs List --}}
    <div id="faq-items-container" class="space-y-3"></div>

    <div id="no-faqs-msg" class="{{ $initialFaqCount > 0 ? 'hidden' : '' }} p-6 bg-slate-50/60 border border-dashed border-slate-200 rounded-xl text-center">
        <i class="fa-regular fa-circle-question text-2xl text-slate-300 mb-2 block"></i>
        <p class="text-xs font-medium text-slate-500">No FAQs added yet.</p>
        <p class="text-[11px] text-slate-400 mt-0.5">Enter a question and answer above and click &ldquo;Add FAQ&rdquo;.</p>
    </div>
</div>

@push('scripts')
<script>
    const faqToastCallbackName = @json($toastCallback);
    let faqItemsList = @json($normalizedFaqItems);
    let faqEditingIndex = null;
    let faqSaving = false;
    let faqNewAnswerController = null;
    let faqEditAnswerController = null;

    function escapeFaqHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function sanitizeFaqEditorHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html || '';
        const allowedTags = new Set(['P', 'BR', 'B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'H2', 'H3', 'H4', 'A', 'BLOCKQUOTE']);

        function cleanNode(node) {
            Array.from(node.childNodes).forEach(function(child) {
                if (child.nodeType === Node.ELEMENT_NODE) {
                    if (!allowedTags.has(child.tagName)) {
                        const frag = document.createDocumentFragment();
                        while (child.firstChild) {
                            frag.appendChild(child.firstChild);
                        }
                        cleanNode(frag);
                        child.replaceWith(frag);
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

    function formatFaqAnswerPreviewHtml(raw) {
        const val = String(raw || '').trim();
        if (!val) return '';
        if (/<[a-z][\s\S]*>/i.test(val)) {
            return sanitizeFaqEditorHtml(val);
        }
        return escapeFaqHtml(val).replace(/\n/g, '<br>');
    }

    function createFaqRichEditor(mountEl, options = {}) {
        if (!mountEl) return null;
        const editorId = options.editorId || 'faq-rich-editor';
        const placeholderText = options.placeholder || 'Write a clear, helpful answer for guests...';
        const initialValue = options.initialValue || '';

        mountEl.innerHTML = `
            <div class="rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary/20 focus-within:border-primary transition">
                <div class="flex flex-wrap items-center gap-1 px-2.5 py-1.5 bg-slate-50 border-b border-slate-200" role="toolbar" aria-label="FAQ answer formatting">
                    <select data-faq-heading
                        class="pl-2.5 pr-7 py-1 text-[11px] font-semibold text-slate-700 bg-white border border-slate-200 rounded-md focus:outline-none cursor-pointer">
                        <option value="">Format</option>
                        <option value="P">Normal</option>
                        <option value="H3">Heading</option>
                    </select>
                    <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                    <button type="button" data-faq-cmd="bold" title="Bold"
                        class="faq-editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-bold"></i>
                    </button>
                    <button type="button" data-faq-cmd="italic" title="Italic"
                        class="faq-editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-italic"></i>
                    </button>
                    <button type="button" data-faq-cmd="underline" title="Underline"
                        class="faq-editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-underline"></i>
                    </button>
                    <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                    <button type="button" data-faq-cmd="insertUnorderedList" title="Bullet List"
                        class="faq-editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-list-ul"></i>
                    </button>
                    <button type="button" data-faq-cmd="insertOrderedList" title="Numbered List"
                        class="faq-editor-cmd-btn w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-list-ol"></i>
                    </button>
                    <span class="h-4 w-px bg-slate-200 mx-0.5"></span>
                    <button type="button" data-faq-link title="Insert Link"
                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-link"></i>
                    </button>
                    <button type="button" data-faq-cmd="removeFormat" title="Clear Formatting"
                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-eraser"></i>
                    </button>
                    <button type="button" data-faq-cmd="undo" title="Undo"
                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                    <button type="button" data-faq-cmd="redo" title="Redo"
                        class="w-7 h-7 rounded-md text-xs text-slate-600 hover:bg-slate-200/70 hover:text-slate-900 flex items-center justify-center transition cursor-pointer">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                </div>
                <div class="relative">
                    <div id="${escapeFaqHtml(editorId)}"
                         contenteditable="true"
                         role="textbox"
                         aria-multiline="true"
                         class="min-h-[110px] max-h-[260px] overflow-y-auto px-3 py-2.5 text-xs text-slate-700 leading-relaxed outline-none [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1 [&_p]:mb-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-1.5 [&_a]:text-primary [&_a]:underline"></div>
                    <span data-faq-placeholder class="pointer-events-none absolute top-2.5 left-3 text-xs text-slate-400">
                        ${escapeFaqHtml(placeholderText)}
                    </span>
                </div>
            </div>
        `;

        const editorEl = mountEl.querySelector(`#${CSS.escape(editorId)}`);
        const placeholderEl = mountEl.querySelector('[data-faq-placeholder]');
        const headingSelect = mountEl.querySelector('[data-faq-heading]');
        const linkBtn = mountEl.querySelector('[data-faq-link]');
        const cmdButtons = Array.from(mountEl.querySelectorAll('[data-faq-cmd]'));

        function syncState() {
            const plain = (editorEl.innerText || '').replace(/\u00A0/g, ' ').trim();
            const isEmpty = plain.length === 0 && !editorEl.querySelector('ul, ol');
            if (placeholderEl) placeholderEl.classList.toggle('hidden', !isEmpty);

            cmdButtons.forEach(function(btn) {
                const cmd = btn.getAttribute('data-faq-cmd');
                if (!['bold', 'italic', 'underline', 'insertUnorderedList', 'insertOrderedList'].includes(cmd)) return;
                let active = false;
                try {
                    active = document.activeElement === editorEl && document.queryCommandState(cmd);
                } catch (e) {
                    active = false;
                }
                btn.classList.toggle('bg-blue-100', active);
                btn.classList.toggle('text-primary', active);
                btn.classList.toggle('text-slate-600', !active);
            });
        }

        function exec(cmd, value = null) {
            editorEl.focus();
            document.execCommand(cmd, false, value);
            syncState();
        }

        cmdButtons.forEach(function(btn) {
            btn.addEventListener('mousedown', e => e.preventDefault());
            btn.addEventListener('click', function() {
                exec(btn.getAttribute('data-faq-cmd'));
            });
        });

        if (headingSelect) {
            headingSelect.addEventListener('change', function() {
                if (this.value) {
                    exec('formatBlock', this.value);
                    this.value = '';
                }
            });
        }

        if (linkBtn) {
            linkBtn.addEventListener('mousedown', e => e.preventDefault());
            linkBtn.addEventListener('click', function() {
                const url = window.prompt('Enter URL (https://... or /path):', 'https://');
                if (!url) return;
                const trimmed = url.trim();
                if (!/^https?:\/\//i.test(trimmed) && !trimmed.startsWith('/')) return;
                exec('createLink', trimmed);
            });
        }

        editorEl.addEventListener('input', syncState);
        editorEl.addEventListener('keyup', syncState);
        editorEl.addEventListener('mouseup', syncState);
        editorEl.addEventListener('blur', syncState);
        editorEl.addEventListener('paste', function(e) {
            e.preventDefault();
            const html = e.clipboardData?.getData('text/html');
            const text = e.clipboardData?.getData('text/plain') || '';
            if (html) {
                document.execCommand('insertHTML', false, sanitizeFaqEditorHtml(html));
            } else {
                document.execCommand('insertText', false, text);
            }
            syncState();
        });

        function setValue(raw) {
            const val = String(raw || '').trim();
            if (!val) {
                editorEl.innerHTML = '';
            } else if (/<[a-z][\s\S]*>/i.test(val)) {
                editorEl.innerHTML = sanitizeFaqEditorHtml(val);
            } else {
                editorEl.innerHTML = escapeFaqHtml(val).replace(/\n/g, '<br>');
            }
            syncState();
        }

        function getValue() {
            const plain = (editorEl.innerText || '').replace(/\u00A0/g, ' ').trim();
            if (plain.length === 0 && !editorEl.querySelector('ul, ol')) {
                return '';
            }
            return sanitizeFaqEditorHtml(editorEl.innerHTML).trim();
        }

        setValue(initialValue);

        return {
            getValue,
            setValue,
            focus: () => editorEl.focus(),
        };
    }

    function showFaqToast(message, type = 'success', title = null) {
        if (faqToastCallbackName && typeof window[faqToastCallbackName] === 'function') {
            window[faqToastCallbackName](message, type, title);
        }
    }

    function syncFaqHiddenInputs() {
        const hiddenWrap = document.getElementById('faq-hidden-inputs');
        if (!hiddenWrap) return;

        hiddenWrap.innerHTML = faqItemsList.map(function(item, idx) {
            return `
                <input type="hidden" name="faqs[${idx}][question]" value="${escapeFaqHtml(item.question)}">
                <input type="hidden" name="faqs[${idx}][answer]" value="${escapeFaqHtml(item.answer)}">
            `;
        }).join('');
    }

    function renderFaqItemsList() {
        const container = document.getElementById('faq-items-container');
        const emptyMsg = document.getElementById('no-faqs-msg');
        if (!container) return;

        syncFaqHiddenInputs();
        faqEditAnswerController = null;

        if (emptyMsg) {
            emptyMsg.classList.toggle('hidden', faqItemsList.length > 0);
        }

        container.innerHTML = faqItemsList.map(function(item, idx) {
            const isEditing = faqEditingIndex === idx;
            if (isEditing) {
                return `
                    <div class="faq-item-card p-4 bg-blue-50/40 border border-primary/30 rounded-xl space-y-3" data-faq-idx="${idx}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-primary flex items-center gap-1.5">
                                <i class="fa-solid fa-pen text-[10px]"></i> Editing FAQ #${idx + 1}
                            </span>
                            <button type="button" onclick="cancelEditFaq()" class="text-slate-500 hover:text-slate-700 text-xs font-semibold cursor-pointer">
                                Cancel
                            </button>
                        </div>
                        <div class="space-y-2.5">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Question <span class="text-rose-500">*</span></label>
                                <input type="text" id="faq-edit-question-${idx}" value="${escapeFaqHtml(item.question)}" maxlength="500"
                                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Answer <span class="text-rose-500">*</span></label>
                                <div id="faq-edit-answer-shell-${idx}"></div>
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" onclick="cancelEditFaq()" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold cursor-pointer">
                                    Cancel
                                </button>
                                <button type="button" onclick="saveEditedFaq(${idx})" ${faqSaving ? 'disabled' : ''}
                                    class="px-3.5 py-1.5 bg-primary hover:bg-blue-700 text-white rounded-lg text-xs font-semibold cursor-pointer">
                                    Update FAQ
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }

            return `
                <div class="faq-item-card p-4 bg-white border border-slate-200 rounded-xl space-y-2" data-faq-idx="${idx}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-primary border border-blue-100 text-[10px] font-bold shrink-0 mt-0.5">Q${idx + 1}</span>
                            <h5 class="text-xs font-bold text-slate-800 leading-snug break-words">${escapeFaqHtml(item.question)}</h5>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" onclick="startEditFaq(${idx})" ${faqSaving ? 'disabled' : ''}
                                class="text-primary hover:text-blue-700 text-[11px] font-semibold flex items-center gap-1 cursor-pointer transition">
                                <i class="fa-solid fa-pen text-[10px]"></i> Edit
                            </button>
                            <button type="button" onclick="deleteAndSaveFaq(${idx})" ${faqSaving ? 'disabled' : ''}
                                class="text-rose-500 hover:text-rose-700 text-[11px] font-semibold flex items-center gap-1 cursor-pointer transition">
                                <i class="fa-solid fa-trash-can text-[10px]"></i> Remove
                            </button>
                        </div>
                    </div>
                    <div class="text-xs text-slate-600 leading-relaxed pl-8 break-words [&_h3]:text-sm [&_h3]:font-bold [&_h3]:text-slate-800 [&_h3]:mb-1 [&_p]:mb-1.5 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:mb-1.5 [&_a]:text-primary [&_a]:underline">${formatFaqAnswerPreviewHtml(item.answer)}</div>
                </div>
            `;
        }).join('');

        if (faqEditingIndex !== null && faqItemsList[faqEditingIndex]) {
            const editMount = document.getElementById(`faq-edit-answer-shell-${faqEditingIndex}`);
            faqEditAnswerController = createFaqRichEditor(editMount, {
                editorId: `faq-edit-answer-editor-${faqEditingIndex}`,
                initialValue: faqItemsList[faqEditingIndex].answer,
            });
        }
    }

    async function persistFaqsDirectly(previousItems, successMessage) {
        const form = document.getElementById('faq-submitted-input')?.closest('form');
        if (!form) return false;

        faqSaving = true;
        const addBtn = document.getElementById('faq-add-btn');
        const addIcon = document.getElementById('faq-add-icon');
        const addLabel = document.getElementById('faq-add-label');
        if (addBtn) addBtn.disabled = true;
        if (addIcon) addIcon.className = 'fa-solid fa-circle-notch fa-spin text-[11px]';
        if (addLabel) addLabel.textContent = 'Saving...';

        try {
            syncFaqHiddenInputs();
            const fd = new FormData(form);
            fd.set('step_save', '1');
            fd.set('active_tab', 'faq');
            fd.set('faqs_submitted', '1');
            fd.delete('image_files[]');
            fd.delete('brochure_pdf_file');

            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                faqItemsList = previousItems;
                renderFaqItemsList();
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                showFaqToast(firstErr || data.message || 'Could not save FAQ.', 'error', 'Save Failed');
                return false;
            }

            const savedEntity = data.hotel || data.tour || data.activity || null;
            if (savedEntity) {
                if (savedEntity.update_url) {
                    form.action = savedEntity.update_url;
                    let methodInput = form.querySelector('input[name="_method"]');
                    if (!methodInput) {
                        methodInput = document.createElement('input');
                        methodInput.type = 'hidden';
                        methodInput.name = '_method';
                        form.prepend(methodInput);
                    }
                    methodInput.value = 'PUT';
                }
                if (Array.isArray(savedEntity.faqs)) {
                    faqItemsList = savedEntity.faqs;
                    renderFaqItemsList();
                }
                if (savedEntity.edit_url) {
                    window.history.replaceState({}, '', `${savedEntity.edit_url}?tab=faq`);
                }
            }

            showFaqToast(successMessage || data.message || 'FAQs saved successfully.', 'success');
            return true;
        } catch (err) {
            faqItemsList = previousItems;
            renderFaqItemsList();
            showFaqToast('Network or server error while saving FAQ.', 'error', 'Save Failed');
            return false;
        } finally {
            faqSaving = false;
            if (addBtn) addBtn.disabled = false;
            if (addIcon) addIcon.className = 'fa-solid fa-plus text-[11px]';
            if (addLabel) addLabel.textContent = 'Add FAQ';
        }
    }

    async function addAndSaveFaq() {
        if (faqSaving) return;

        const qInput = document.getElementById('faq-new-question');
        const errEl = document.getElementById('faq-composer-error');
        const question = (qInput?.value || '').trim();
        const answer = faqNewAnswerController ? faqNewAnswerController.getValue() : '';

        if (!question || !answer) {
            if (errEl) {
                errEl.textContent = !question ? 'Please enter a question.' : 'Please enter an answer.';
                errEl.classList.remove('hidden');
            }
            if (!question) qInput?.focus();
            else faqNewAnswerController?.focus();
            return;
        }
        if (errEl) errEl.classList.add('hidden');

        const snapshot = faqItemsList.map(item => ({ ...item }));
        faqItemsList.push({ question, answer });
        faqEditingIndex = null;
        renderFaqItemsList();

        const ok = await persistFaqsDirectly(snapshot, 'FAQ added and saved.');
        if (ok) {
            if (qInput) qInput.value = '';
            faqNewAnswerController?.setValue('');
            qInput?.focus();
        }
    }

    function startEditFaq(idx) {
        faqEditingIndex = idx;
        renderFaqItemsList();
        setTimeout(() => document.getElementById(`faq-edit-question-${idx}`)?.focus(), 10);
    }

    function cancelEditFaq() {
        faqEditingIndex = null;
        renderFaqItemsList();
    }

    async function saveEditedFaq(idx) {
        if (faqSaving) return;
        const qEl = document.getElementById(`faq-edit-question-${idx}`);
        const question = (qEl?.value || '').trim();
        const answer = faqEditAnswerController ? faqEditAnswerController.getValue() : '';

        if (!question || !answer) {
            showFaqToast(!question ? 'Please enter a question.' : 'Please enter an answer.', 'error', 'Validation Error');
            if (!question) qEl?.focus();
            else faqEditAnswerController?.focus();
            return;
        }

        const snapshot = faqItemsList.map(item => ({ ...item }));
        faqItemsList[idx] = { question, answer };
        faqEditingIndex = null;
        renderFaqItemsList();

        await persistFaqsDirectly(snapshot, 'FAQ updated and saved.');
    }

    async function deleteAndSaveFaq(idx) {
        if (faqSaving) return;
        const targetQuestion = faqItemsList[idx]?.question || '';
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({
                title: 'Remove FAQ',
                message: 'Are you sure you want to remove this FAQ?',
                item: targetQuestion,
            })
            : window.confirm('Are you sure you want to remove this FAQ?');
        if (!confirmed) return;

        const snapshot = faqItemsList.map(item => ({ ...item }));
        faqItemsList.splice(idx, 1);
        if (faqEditingIndex === idx) faqEditingIndex = null;
        renderFaqItemsList();

        await persistFaqsDirectly(snapshot, 'FAQ removed.');
    }

    window.getConfiguredFaqs = function() {
        return faqItemsList.slice();
    };

    document.addEventListener('DOMContentLoaded', function() {
        faqNewAnswerController = createFaqRichEditor(document.getElementById('faq-new-answer-shell'), {
            editorId: 'faq-new-answer-editor',
            placeholder: 'Write a clear, helpful answer for guests...',
        });
        renderFaqItemsList();
    });
</script>
@endpush
