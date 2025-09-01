<?php

namespace App\Services\EmailClassification;

use App\DTOs\EmailData;
use App\DTOs\ClassificationResult;

class EmailClassifier
{
    private const ISSUE_KEYWORDS = [
        'issue',
        'not working',
        'can\'t see certificate',
        'issue with the name',
        'twice checkout',
        'stripe issue',
        'payment issue'
    ];

    private const SALES_KEYWORDS = [
        'SIA course price',
        'CSCS Green Card',
        'SIA Test',
        'Personal License',
        'APLH course'
    ];

    private const INTERNAL_DOMAINS = [
        'collaborak.com'
    ];

    /**
     * Classify email based on content and sender
     */
    public function classify(EmailData $emailData): ClassificationResult
    {
        // Check for internal domain first
        if ($this->isInternalDomain($emailData->fromEmail)) {
            return ClassificationResult::internal();
        }

        $content = strtolower($emailData->subject . ' ' . $emailData->body);
        
        $issueKeywords = $this->findKeywords($content, self::ISSUE_KEYWORDS);
        $salesKeywords = $this->findKeywords($content, self::SALES_KEYWORDS);

        // Determine classification based on keywords found
        if (!empty($issueKeywords) && !empty($salesKeywords)) {
            return ClassificationResult::mixed(array_merge($issueKeywords, $salesKeywords));
        }

        if (!empty($issueKeywords)) {
            return ClassificationResult::issue($issueKeywords);
        }

        if (!empty($salesKeywords)) {
            return ClassificationResult::sales($salesKeywords);
        }

        // No relevant keywords found
        return ClassificationResult::irrelevant();
    }

    /**
     * Find matching keywords in content
     */
    private function findKeywords(string $content, array $keywords): array
    {
        $found = [];
        
        foreach ($keywords as $keyword) {
            if (str_contains($content, strtolower($keyword))) {
                $found[] = $keyword;
            }
        }

        return $found;
    }

    /**
     * Check if email is from internal domain
     */
    private function isInternalDomain(string $email): bool
    {
        $domain = strtolower(substr(strrchr($email, '@'), 1));
        
        return in_array($domain, self::INTERNAL_DOMAINS, true);
    }
} 