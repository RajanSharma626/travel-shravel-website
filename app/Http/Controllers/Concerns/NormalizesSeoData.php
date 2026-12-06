<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait NormalizesSeoData
{
    /**
     * Validation rules for SEO meta tag inputs and uploaded social images.
     */
    protected function seoValidationRules(): array
    {
        return [
            'seo' => 'nullable|array',
            'seo.meta_title' => 'nullable|string|max:255',
            'seo.meta_description' => 'nullable|string|max:500',
            'seo.meta_keywords' => 'nullable|string|max:500',
            'seo.og_title' => 'nullable|string|max:255',
            'seo.og_description' => 'nullable|string|max:500',
            'seo.og_type' => 'nullable|string|max:100',
            'seo.og_image' => 'nullable|string|max:500',
            'seo_og_image_file' => 'nullable|image|max:4096',
            'seo.twitter_card' => 'nullable|string|max:100',
            'seo.twitter_title' => 'nullable|string|max:255',
            'seo.twitter_description' => 'nullable|string|max:500',
            'seo.twitter_image' => 'nullable|string|max:500',
            'seo_twitter_image_file' => 'nullable|image|max:4096',
        ];
    }

    /**
     * Normalize trimmed SEO fields, process uploaded social images, or return null if empty.
     */
    protected function extractNormalizedSeo(Request $request, string $folder = 'seo'): ?array
    {
        $raw = $request->input('seo', []);
        if (!is_array($raw)) {
            $raw = [];
        }

        $keys = [
            'meta_title',
            'meta_description',
            'meta_keywords',
            'og_title',
            'og_description',
            'og_type',
            'og_image',
            'twitter_card',
            'twitter_title',
            'twitter_description',
            'twitter_image',
        ];

        $cleaned = [];
        foreach ($keys as $key) {
            $val = trim((string) ($raw[$key] ?? ''));
            if ($val !== '') {
                $cleaned[$key] = $val;
            }
        }

        $fileMap = [
            'seo_og_image_file' => 'og_image',
            'seo_twitter_image_file' => 'twitter_image',
        ];

        foreach ($fileMap as $inputName => $seoKey) {
            if ($request->hasFile($inputName) && $request->file($inputName)->isValid()) {
                $path = $request->file($inputName)->store($folder, 'public');
                $cleaned[$seoKey] = asset('storage/' . $path);
            }
        }

        return !empty($cleaned) ? $cleaned : null;
    }
}
