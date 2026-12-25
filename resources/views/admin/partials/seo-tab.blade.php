@php
    $seoData = old('seo', ($model && is_array($model->seo ?? null)) ? $model->seo : []);
    if (!is_array($seoData)) {
        $seoData = [];
    }

    $metaTitle = $seoData['meta_title'] ?? '';
    $metaDesc = $seoData['meta_description'] ?? '';
    $metaKeywords = $seoData['meta_keywords'] ?? '';

    $ogTitle = $seoData['og_title'] ?? '';
    $ogDesc = $seoData['og_description'] ?? '';
    $ogType = $seoData['og_type'] ?? 'website';
    $ogImage = $seoData['og_image'] ?? '';

    $twitterCard = $seoData['twitter_card'] ?? 'summary_large_image';
    $twitterTitle = $seoData['twitter_title'] ?? '';
    $twitterDesc = $seoData['twitter_description'] ?? '';
    $twitterImage = $seoData['twitter_image'] ?? '';

    $fallbackTitle = $defaultTitle ?? 'Travel Shravel';
    $slugValue = old('slug', $model->slug ?? '');
    $resolvedSlugBaseUrl = rtrim((string) ($slugBaseUrl ?? url('/')), '/');
    $fallbackUrl = $slugValue !== '' ? ($resolvedSlugBaseUrl . '/' . $slugValue) : ($defaultCanonicalUrl ?? $resolvedSlugBaseUrl);
@endphp

<div class="space-y-6">
    {{-- Google Search Snippet Live Preview --}}
    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Search Engine Preview</span>
        <p id="seo-serp-url" class="text-[11px] text-emerald-700 truncate">{{ $fallbackUrl }}</p>
        <h4 id="seo-serp-title" class="text-sm font-semibold text-blue-700 leading-snug truncate">{{ $metaTitle ?: $fallbackTitle }}</h4>
        <p id="seo-serp-desc" class="text-xs text-slate-600 leading-relaxed line-clamp-2">{{ $metaDesc ?: 'Meta description will appear here in search engine results...' }}</p>
    </div>

    {{-- Standard Meta Tags --}}
    <div class="space-y-4">
        <h5 class="text-xs font-bold text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-2">Standard Meta Tags</h5>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <label for="seo_slug" class="block text-xs font-semibold text-slate-600">URL Slug</label>
                    <button type="button" onclick="generateSeoSlugFromTitle()"
                        class="text-[10px] font-semibold text-primary hover:text-blue-700 flex items-center gap-1 transition cursor-pointer">
                        <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i> Generate from Title
                    </button>
                </div>
                <div class="flex items-stretch border border-slate-200 rounded-lg overflow-hidden bg-white focus-within:ring-2 focus-within:ring-primary focus-within:border-transparent transition">
                    <span class="flex items-center px-3 py-2 bg-slate-50 border-r border-slate-200 text-xs font-medium text-slate-500 whitespace-nowrap select-none shrink-0 max-w-[45%] truncate" title="{{ $resolvedSlugBaseUrl }}/">{{ $resolvedSlugBaseUrl }}/</span>
                    <input type="text" name="slug" id="seo_slug" value="{{ $slugValue }}" maxlength="255"
                        oninput="handleSeoSlugInput(this)" onblur="normalizeSeoSlugField(this)"
                        placeholder="auto-generated-from-title"
                        class="flex-1 min-w-0 px-3 py-2 text-xs text-slate-700 bg-transparent border-0 shadow-none outline-none focus:outline-none focus:ring-0">
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Lowercase letters, numbers, and hyphens only. Leave blank to auto-generate.</p>
                @error('slug')
                    <p class="text-rose-500 text-[10px] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <div class="flex items-center justify-between mb-1">
                    <label for="seo_meta_title" class="block text-xs font-semibold text-slate-600">Meta Title</label>
                    <span id="seo-meta-title-count" class="text-[10px] font-medium text-slate-400">{{ strlen($metaTitle) }} / 60 chars</span>
                </div>
                <input type="text" name="seo[meta_title]" id="seo_meta_title" value="{{ $metaTitle }}" maxlength="255"
                    oninput="updateSeoLivePreview()"
                    placeholder="e.g. {{ $fallbackTitle }}"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
            </div>

            <div class="md:col-span-2">
                <div class="flex items-center justify-between mb-1">
                    <label for="seo_meta_description" class="block text-xs font-semibold text-slate-600">Meta Description</label>
                    <span id="seo-meta-desc-count" class="text-[10px] font-medium text-slate-400">{{ strlen($metaDesc) }} / 160 chars</span>
                </div>
                <textarea name="seo[meta_description]" id="seo_meta_description" rows="2" maxlength="500"
                    oninput="updateSeoLivePreview()"
                    placeholder="Concise summary for search engines (recommended 150-160 characters)..."
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ $metaDesc }}</textarea>
            </div>

            <div class="md:col-span-2">
                <label for="seo_meta_keywords" class="block text-xs font-semibold text-slate-600 mb-1">Meta Keywords</label>
                <input type="text" name="seo[meta_keywords]" id="seo_meta_keywords" value="{{ $metaKeywords }}" maxlength="500"
                    placeholder="e.g. kashmir tour, srinagar package, holiday booking"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
            </div>
        </div>
    </div>

    {{-- Open Graph Meta Tags --}}
    <div class="space-y-4 pt-2 border-t border-slate-100">
        <h5 class="text-xs font-bold text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-2">Open Graph (Facebook / LinkedIn / WhatsApp)</h5>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="seo_og_title" class="block text-xs font-semibold text-slate-600 mb-1">OG Title <span class="text-slate-400 font-normal">(og:title)</span></label>
                <input type="text" name="seo[og_title]" id="seo_og_title" value="{{ $ogTitle }}" maxlength="255"
                    placeholder="Defaults to Meta Title"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
            </div>

            <div>
                <label for="seo_og_type" class="block text-xs font-semibold text-slate-600 mb-1">OG Type <span class="text-slate-400 font-normal">(og:type)</span></label>
                <select name="seo[og_type]" id="seo_og_type"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                    @foreach (['website', 'article', 'product'] as $ogOpt)
                        <option value="{{ $ogOpt }}" {{ $ogType === $ogOpt ? 'selected' : '' }}>{{ $ogOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="seo_og_description" class="block text-xs font-semibold text-slate-600 mb-1">OG Description <span class="text-slate-400 font-normal">(og:description)</span></label>
                <textarea name="seo[og_description]" id="seo_og_description" rows="2" maxlength="500"
                    placeholder="Defaults to Meta Description"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ $ogDesc }}</textarea>
            </div>

            <div class="md:col-span-2">
                <label for="seo_og_image_file" class="block text-xs font-semibold text-slate-600 mb-1.5">OG Image <span class="text-slate-400 font-normal">(og:image)</span></label>
                <input type="hidden" name="seo[og_image]" id="seo_og_image_hidden" value="{{ $ogImage }}">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50">
                    <div id="seo-og-preview-box" class="w-28 h-16 rounded-lg bg-white border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                        @if ($ogImage)
                            <img src="{{ $ogImage }}" class="w-full h-full object-cover" onerror="this.remove()">
                        @else
                            <i class="fa-regular fa-image text-slate-300 text-lg"></i>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="file" name="seo_og_image_file" id="seo_og_image_file" accept="image/*" onchange="previewSeoImage(this, 'og')"
                                class="text-[11px] text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 transition cursor-pointer">
                            <button type="button" id="seo-og-clear-btn" onclick="clearSeoImage('og')" class="{{ $ogImage ? '' : 'hidden' }} px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 rounded-lg text-[10px] font-semibold transition cursor-pointer">
                                Remove
                            </button>
                        </div>
                        <p class="text-[10px] text-slate-400">Upload an image (JPEG, PNG, WEBP). Leave empty to use the primary gallery cover image.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Twitter Card Meta Tags --}}
    <div class="space-y-4 pt-2 border-t border-slate-100">
        <h5 class="text-xs font-bold text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-2">Twitter Card Meta Tags</h5>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="seo_twitter_card" class="block text-xs font-semibold text-slate-600 mb-1">Twitter Card <span class="text-slate-400 font-normal">(twitter:card)</span></label>
                <select name="seo[twitter_card]" id="seo_twitter_card"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs bg-white focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition cursor-pointer">
                    @foreach (['summary_large_image', 'summary'] as $twOpt)
                        <option value="{{ $twOpt }}" {{ $twitterCard === $twOpt ? 'selected' : '' }}>{{ $twOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="seo_twitter_title" class="block text-xs font-semibold text-slate-600 mb-1">Twitter Title <span class="text-slate-400 font-normal">(twitter:title)</span></label>
                <input type="text" name="seo[twitter_title]" id="seo_twitter_title" value="{{ $twitterTitle }}" maxlength="255"
                    placeholder="Defaults to OG / Meta Title"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">
            </div>

            <div class="md:col-span-2">
                <label for="seo_twitter_description" class="block text-xs font-semibold text-slate-600 mb-1">Twitter Description <span class="text-slate-400 font-normal">(twitter:description)</span></label>
                <textarea name="seo[twitter_description]" id="seo_twitter_description" rows="2" maxlength="500"
                    placeholder="Defaults to OG / Meta Description"
                    class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:ring-2 focus:ring-primary focus:border-transparent outline-none transition">{{ $twitterDesc }}</textarea>
            </div>

            <div class="md:col-span-2">
                <label for="seo_twitter_image_file" class="block text-xs font-semibold text-slate-600 mb-1.5">Twitter Image <span class="text-slate-400 font-normal">(twitter:image)</span></label>
                <input type="hidden" name="seo[twitter_image]" id="seo_twitter_image_hidden" value="{{ $twitterImage }}">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/50">
                    <div id="seo-twitter-preview-box" class="w-28 h-16 rounded-lg bg-white border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                        @if ($twitterImage)
                            <img src="{{ $twitterImage }}" class="w-full h-full object-cover" onerror="this.remove()">
                        @else
                            <i class="fa-regular fa-image text-slate-300 text-lg"></i>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="file" name="seo_twitter_image_file" id="seo_twitter_image_file" accept="image/*" onchange="previewSeoImage(this, 'twitter')"
                                class="text-[11px] text-slate-500 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-blue-50 file:text-primary hover:file:bg-blue-100 transition cursor-pointer">
                            <button type="button" id="seo-twitter-clear-btn" onclick="clearSeoImage('twitter')" class="{{ $twitterImage ? '' : 'hidden' }} px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-100 rounded-lg text-[10px] font-semibold transition cursor-pointer">
                                Remove
                            </button>
                        </div>
                        <p class="text-[10px] text-slate-400">Upload an image (JPEG, PNG, WEBP). Leave empty to use OG or primary cover image.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function toSeoSlug(value) {
        return String(value || '')
            .toLowerCase()
            .trim()
            .replace(/&/g, ' and ')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function handleSeoSlugInput(input) {
        if (!input) return;
        input.dataset.manual = input.value.trim() !== '' ? '1' : '';
        updateSeoLivePreview();
    }

    function normalizeSeoSlugField(input) {
        if (!input) return;
        const raw = input.value.trim();
        if (raw === '') {
            updateSeoLivePreview();
            return;
        }
        const normalized = toSeoSlug(raw);
        if (normalized !== '') {
            input.value = normalized;
        }
        updateSeoLivePreview();
    }

    function generateSeoSlugFromTitle() {
        const primaryNameInput = document.getElementById(@json($titleFieldId ?? 'title'));
        const slugInput = document.getElementById('seo_slug');
        if (!slugInput) return;
        const generated = toSeoSlug(primaryNameInput?.value || '');
        slugInput.value = generated;
        slugInput.dataset.manual = generated !== '' ? '1' : '';
        updateSeoLivePreview();
    }

    function syncSavedSeoSlug(savedSlug) {
        const slugInput = document.getElementById('seo_slug');
        if (!slugInput || typeof savedSlug !== 'string') return;
        slugInput.value = savedSlug;
        updateSeoLivePreview();
    }

    function updateSeoLivePreview() {
        const metaTitleInput = document.getElementById('seo_meta_title');
        const metaDescInput = document.getElementById('seo_meta_description');
        const primaryNameInput = document.getElementById(@json($titleFieldId ?? 'title'));
        const slugInput = document.getElementById('seo_slug');

        const titleCountEl = document.getElementById('seo-meta-title-count');
        const descCountEl = document.getElementById('seo-meta-desc-count');
        const serpUrlEl = document.getElementById('seo-serp-url');
        const serpTitleEl = document.getElementById('seo-serp-title');
        const serpDescEl = document.getElementById('seo-serp-desc');

        const metaTitle = (metaTitleInput?.value || '').trim();
        const metaDesc = (metaDescInput?.value || '').trim();
        const itemTitle = (primaryNameInput?.value || '').trim();
        const rawSlug = (slugInput?.value || '').trim();
        const resolvedSlug = rawSlug !== '' ? (toSeoSlug(rawSlug) || rawSlug) : toSeoSlug(itemTitle);
        const baseUrl = @json($resolvedSlugBaseUrl);

        if (serpUrlEl) {
            serpUrlEl.textContent = resolvedSlug ? `${baseUrl}/${resolvedSlug}` : baseUrl;
        }
        if (titleCountEl) titleCountEl.textContent = `${metaTitle.length} / 60 chars`;
        if (descCountEl) descCountEl.textContent = `${metaDesc.length} / 160 chars`;
        if (serpTitleEl) serpTitleEl.textContent = metaTitle || (itemTitle ? `${itemTitle} - Travel Shravel` : @json($fallbackTitle));
        if (serpDescEl) serpDescEl.textContent = metaDesc || 'Meta description will appear here in search engine results...';
    }

    function setSeoPreviewBox(kind, src) {
        const box = document.getElementById(`seo-${kind}-preview-box`);
        const clearBtn = document.getElementById(`seo-${kind}-clear-btn`);
        if (box) {
            box.innerHTML = src
                ? `<img src="${src}" class="w-full h-full object-cover">`
                : '<i class="fa-regular fa-image text-slate-300 text-lg"></i>';
        }
        if (clearBtn) clearBtn.classList.toggle('hidden', !src);
    }

    function previewSeoImage(input, kind) {
        const file = input.files && input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            setSeoPreviewBox(kind, e.target.result);
        };
        reader.readAsDataURL(file);
    }

    async function clearSeoImage(kind) {
        const label = kind === 'twitter' ? 'Twitter Image' : 'Open Graph Image';
        const confirmed = typeof window.confirmAdminRemove === 'function'
            ? await window.confirmAdminRemove({
                title: `Remove ${label}`,
                message: `Are you sure you want to remove this ${label.toLowerCase()}?`,
            })
            : window.confirm(`Are you sure you want to remove this ${label.toLowerCase()}?`);
        if (!confirmed) return;

        const fileInput = document.getElementById(`seo_${kind}_image_file`);
        const hiddenInput = document.getElementById(`seo_${kind}_image_hidden`);
        if (fileInput) fileInput.value = '';
        if (hiddenInput) hiddenInput.value = '';
        setSeoPreviewBox(kind, '');
    }

    function syncSavedSeoImages(seoObj) {
        if (!seoObj || typeof seoObj !== 'object') return;
        ['og', 'twitter'].forEach(function(kind) {
            const key = `${kind}_image`;
            const fileInput = document.getElementById(`seo_${kind}_image_file`);
            const hiddenInput = document.getElementById(`seo_${kind}_image_hidden`);
            if (fileInput) fileInput.value = '';
            if (hiddenInput && seoObj[key]) {
                hiddenInput.value = seoObj[key];
                setSeoPreviewBox(kind, seoObj[key]);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById(@json($titleFieldId ?? 'title'))?.addEventListener('input', updateSeoLivePreview);
        updateSeoLivePreview();
    });
</script>
@endpush
