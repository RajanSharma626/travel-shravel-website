<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait NormalizesFaqData
{
    /**
     * Validation rules for module-level FAQ entries.
     */
    protected function faqValidationRules(): array
    {
        return [
            'faqs' => [
                'nullable',
                'array',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (!is_array($value)) {
                        return;
                    }
                    $displayIndex = 0;
                    foreach ($value as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $displayIndex++;
                        $q = trim((string) ($row['question'] ?? ''));
                        $rawA = trim((string) ($row['answer'] ?? ''));
                        $aPlain = trim(html_entity_decode(strip_tags($rawA), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $hasAnswer = $aPlain !== '';
                        if ($q !== '' && !$hasAnswer) {
                            $fail("Please enter an answer for FAQ #{$displayIndex}.");
                            return;
                        }
                        if ($hasAnswer && $q === '') {
                            $fail("Please enter a question for FAQ #{$displayIndex}.");
                            return;
                        }
                    }
                },
            ],
            'faqs.*.question' => 'nullable|string|max:500',
            'faqs.*.answer' => 'nullable|string|max:10000',
        ];
    }

    /**
     * Normalize submitted FAQ entries or preserve existing FAQs when omitted.
     */
    protected function extractNormalizedFaqs(Request $request, ?array $existingFaqs = null): ?array
    {
        if (!$request->boolean('faqs_submitted') && !$request->has('faqs')) {
            return $existingFaqs;
        }

        $raw = $request->input('faqs', []);
        if (!is_array($raw)) {
            return null;
        }

        $normalized = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));
            $answerPlain = trim(html_entity_decode(strip_tags($answer), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($question !== '' && $answerPlain !== '') {
                $normalized[] = [
                    'question' => $question,
                    'answer' => $answer,
                ];
            }
        }

        return !empty($normalized) ? $normalized : null;
    }
}
