<?php

namespace Tests\Feature;

use App\Models\Professional;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrewMobileResumeValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_resume_is_required_and_must_exist_before_profile_review_submission(): void
    {
        Storage::fake('public');
        $crew = $this->createCrew();

        $this->withToken('crew-test-token')
            ->postJson('/api/v1/crew/profile/submit')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('resume');

        $crew->update(['resume' => 'professionals/resumes/missing.pdf']);

        $this->withToken('crew-test-token')
            ->postJson('/api/v1/crew/profile/submit')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('resume');

        $this->assertNull($crew->fresh()->submitted_for_review_at);
    }

    public function test_resume_upload_rejects_unsupported_file_types(): void
    {
        $this->createCrew();

        $this->withToken('crew-test-token')
            ->post('/api/v1/crew/profile/upload-documents', [
                'resume' => UploadedFile::fake()->create('resume.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('resume');
    }

    public function test_resume_upload_rejects_files_larger_than_ten_megabytes(): void
    {
        $this->createCrew();

        $this->withToken('crew-test-token')
            ->post('/api/v1/crew/profile/upload-documents', [
                'resume' => UploadedFile::fake()->create('resume.pdf', 10241, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('resume');
    }

    public function test_resume_upload_accepts_a_pdf_within_the_size_limit(): void
    {
        Storage::fake('public');
        $crew = $this->createCrew();

        $response = $this->withToken('crew-test-token')
            ->post('/api/v1/crew/profile/upload-documents', [
                'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertNotEmpty($response->json('files.resume'));
        $this->assertNotEmpty($crew->fresh()->resume);
        Storage::disk('public')->assertExists($crew->fresh()->resume);
    }

    public function test_profile_with_existing_resume_and_enough_completion_can_be_submitted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('professionals/resumes/resume.pdf', '%PDF-1.4 test resume');
        $crew = $this->createCrew([
            'resume' => 'professionals/resumes/resume.pdf',
            'gender' => 'Female',
            'date_of_birth' => '1996-05-10',
            'gallery_photos' => ['professionals/gallery/photo1.jpg'],
            'experience_records' => [['employer' => 'Events Ltd', 'role' => 'Lead Usher']],
            'education' => [['institution' => 'Nairobi College', 'degree' => 'Hospitality']],
            'full_day_rate' => 4500,
            'working_hours' => 8,
        ]);

        $this->withToken('crew-test-token')
            ->postJson('/api/v1/crew/profile/submit')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('pipeline_status', 'Under Review');

        $this->assertNotNull($crew->fresh()->submitted_for_review_at);
    }

    private function createCrew(array $overrides = []): Professional
    {
        return Professional::create(array_merge([
            'full_name' => 'Test Crew Member',
            'username' => 'crew-'.uniqid(),
            'email' => uniqid('crew-').'@example.test',
            'phone' => '+254712345678',
            'password' => Hash::make('StrongPass123!'),
            'category' => 'Ushers',
            'country' => 'Kenya',
            'city' => 'Nairobi',
            'about' => 'Experienced event crew member',
            'skills' => 'Guest support',
            'profile_photo' => 'professionals/avatars/profile.jpg',
            'email_verified_at' => now(),
            'status' => 'pending',
            'api_token' => hash('sha256', 'crew-test-token'),
        ], $overrides));
    }
}
