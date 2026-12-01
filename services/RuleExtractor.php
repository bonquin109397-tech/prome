<?php
declare(strict_types=1);

final class RuleExtractor
{
    public function extract(string $document): array
    {
        $rules = [];
        $sentences = preg_split('/(?<=[.!?])\s+|\n+/', $document) ?: [];
        foreach ($sentences as $sentence) {
            $sentence = trim(preg_replace('/\s+/', ' ', $sentence) ?? '');
            if ($sentence === '') continue;
            $status = 'UNKNOWN';
            $category = 'SPECIAL_INSTRUCTION';
            if (preg_match('/\b(prohibited|not allowed|do not|may not|banned)\b/i', $sentence)) {
                $status = 'PROHIBITED'; $category = 'PROHIBITED_MATERIAL';
            } elseif (preg_match('/\b(allowed|permitted|acceptable|may use)\b/i', $sentence)) {
                $status = 'ALLOWED'; $category = 'ALLOWED_MATERIAL';
            } elseif (preg_match('/\b(if|provided that|conditional|unless)\b/i', $sentence)) {
                $status = 'CONDITIONAL'; $category = 'CONDITIONAL_RULE';
            } elseif (preg_match('/\b(accommodation|accessible)\b/i', $sentence)) {
                $category = 'ACCOMMODATION';
            } elseif (preg_match('/\b(phone|cell)\b/i', $sentence)) {
                $category = 'PHONE_RULE';
            } elseif (preg_match('/\b(environment|room|desk|monitor)\b/i', $sentence)) {
                $category = 'ENVIRONMENT_RULE';
            }
            if (preg_match('/\b(allowed|permitted|prohibited|not allowed|may not|do not|phone|cell|environment|room|monitor|accommodation|unless|provided that)\b/i', $sentence)) {
                $rules[] = [
                    'category' => $category,
                    'description' => $sentence,
                    'source_text' => $sentence,
                    'rule_status' => $status,
                    'verification_status' => 'NEEDS_REVIEW',
                ];
            }
        }
        return $rules;
    }
}
