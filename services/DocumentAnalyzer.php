<?php
declare(strict_types=1);

require_once __DIR__ . '/RuleExtractor.php';

final class DocumentAnalyzer
{
    public function analyze(string $document): array
    {
        $document = trim($document);
        if ($document === '') {
            throw new InvalidArgumentException('Guideline document cannot be empty.');
        }
        $extractor = new RuleExtractor();
        $rules = $extractor->extract($document);
        return [
            'provider' => 'CONSERVATIVE_PATTERN_ENGINE',
            'rules' => $rules,
            'extracted_count' => count($rules),
            'disclaimer' => 'Explicitly identifiable patterns only. Rules require manual verification.',
        ];
    }
}
