<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\JsonResponse;

class LegalApiController extends Controller
{
    /**
     * Return summary & links for both legal documents.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'documents' => [
                'terms_and_conditions' => [
                    'title' => 'Platform Terms & Conditions',
                    'version' => '2.1',
                    'effective_date' => '2026-09-28',
                    'api_url' => url('/api/v1/terms-conditions'),
                    'web_url' => url('/terms-conditions'),
                ],
                'privacy_policy' => [
                    'title' => 'Privacy Policy',
                    'version' => '2.0',
                    'effective_date' => '2026-09-28',
                    'api_url' => url('/api/v1/privacy-policy'),
                    'web_url' => url('/privacy-policy'),
                ],
            ],
        ]);
    }

    /**
     * Return Terms & Conditions parsed from the canonical Blade view.
     */
    public function terms(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'document' => $this->extractDocument(
                viewName: 'terms',
                type: 'terms_and_conditions',
                defaultTitle: 'Platform Terms & Conditions',
                version: '2.1',
                effectiveDate: '2026-09-28',
                webUrl: url('/terms-conditions'),
            ),
        ]);
    }

    /**
     * Return Privacy Policy parsed from the canonical Blade view.
     */
    public function privacy(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'document' => $this->extractDocument(
                viewName: 'privacy',
                type: 'privacy_policy',
                defaultTitle: 'Privacy Policy',
                version: '2.0',
                effectiveDate: '2026-09-28',
                webUrl: url('/privacy-policy'),
            ),
        ]);
    }

    /**
     * Parse structured sections and clean HTML/text from a legal Blade view.
     */
    private function extractDocument(
        string $viewName,
        string $type,
        string $defaultTitle,
        string $version,
        string $effectiveDate,
        string $webUrl
    ): array {
        $rawHtml = view($viewName)->render();

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $rawHtml);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        $h1Node = $xpath->query('//h1')->item(0);
        $title = $h1Node ? $this->cleanText($h1Node->textContent) : $defaultTitle;

        $summaryNode = $xpath->query('//h1/following-sibling::p[1]')->item(0);
        $summary = $summaryNode ? $this->cleanText($summaryNode->textContent) : null;

        $sections = [];
        $fullHtmlParts = [];
        $fullTextParts = [];

        foreach ($xpath->query('//section[@id]') as $sectionNode) {
            $id = $sectionNode->getAttribute('id');
            $h2Node = $xpath->query('.//h2', $sectionNode)->item(0);
            $badgeNode = $h2Node ? $xpath->query('.//span', $h2Node)->item(0) : null;

            $number = $badgeNode ? $this->cleanText($badgeNode->textContent) : null;
            $headingText = $h2Node ? $this->cleanText($h2Node->textContent) : '';
            if ($number !== null && $number !== '' && str_starts_with($headingText, $number)) {
                $headingText = trim(substr($headingText, strlen($number)));
            }

            $bodyParagraphs = [];
            $sectionHtml = '';

            foreach ($sectionNode->childNodes as $child) {
                if ($child->nodeType === XML_ELEMENT_NODE && strtolower($child->nodeName) !== 'h2') {
                    $text = $this->cleanText($child->textContent);
                    if ($text !== '') {
                        $bodyParagraphs[] = $text;
                    }
                    $sectionHtml .= $dom->saveHTML($child);
                }
            }

            $contentText = implode("\n\n", $bodyParagraphs);

            $sections[] = [
                'id' => $id,
                'number' => $number,
                'title' => $headingText,
                'content' => $contentText,
                'html' => trim($sectionHtml),
            ];

            $fullHtmlParts[] = "<section id=\"{$id}\"><h2>" . e(($number ? "{$number}. " : '') . $headingText) . "</h2>{$sectionHtml}</section>";
            $fullTextParts[] = ($number ? "{$number}. " : '') . "{$headingText}\n{$contentText}";
        }

        return [
            'type' => $type,
            'title' => $title,
            'version' => $version,
            'effective_date' => $effectiveDate,
            'summary' => $summary,
            'company' => [
                'name' => 'AfriCrew Limited',
                'registration_number' => 'PVT-VQ1EBZPZ',
                'support_email' => 'support@africrew.com',
                'legal_email' => 'legal@africrew.com',
            ],
            'web_url' => $webUrl,
            'sections_count' => count($sections),
            'sections' => $sections,
            'full_text' => implode("\n\n", $fullTextParts),
            'full_html' => implode("\n", $fullHtmlParts),
        ];
    }

    private function cleanText(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
