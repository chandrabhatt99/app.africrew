<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalApiTest extends TestCase
{
    public function test_legal_summary_endpoint_returns_links(): void
    {
        $this->getJson('/api/v1/legal')
            ->assertStatus(200)
            ->assertJson(['status' => true])
            ->assertJsonStructure([
                'status',
                'documents' => [
                    'terms_and_conditions' => ['title', 'version', 'effective_date', 'api_url', 'web_url'],
                    'privacy_policy' => ['title', 'version', 'effective_date', 'api_url', 'web_url'],
                ],
            ]);
    }

    public function test_terms_and_conditions_endpoint_returns_structured_sections(): void
    {
        $res = $this->getJson('/api/v1/terms-conditions')
            ->assertStatus(200)
            ->assertJson([
                'status' => true,
                'document' => [
                    'type' => 'terms_and_conditions',
                    'version' => '2.1',
                ],
            ]);

        $this->assertGreaterThan(20, $res->json('document.sections_count'));
    }

    public function test_privacy_policy_endpoint_returns_structured_sections(): void
    {
        $res = $this->getJson('/api/v1/privacy-policy')
            ->assertStatus(200)
            ->assertJson([
                'status' => true,
                'document' => [
                    'type' => 'privacy_policy',
                    'version' => '2.0',
                ],
            ]);

        $this->assertGreaterThan(15, $res->json('document.sections_count'));
    }
}
