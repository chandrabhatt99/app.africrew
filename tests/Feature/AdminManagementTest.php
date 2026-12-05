<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\StaffingRequest;
use App\Models\Professional;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_staffing_request_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        
        $response = $this->actingAs($admin)->get('/admin/staffing-requests/create');

        $response->assertStatus(200);
        $response->assertSee('Create Crew Request');
    }

    public function test_admin_can_create_new_staffing_request(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/staffing-requests', [
            'full_name' => 'Admin Client',
            'company_name' => 'Apex Events',
            'email' => 'client@apex.com',
            'phone' => '+23480000000',
            'event_name' => 'Lagos Fashion Summit',
            'category' => 'Ushers',
            'staff_count' => 10,
            'event_date' => now()->addDays(5)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '17:00',
            'location' => 'Eko Hotel Convention Center',
            'requirements' => 'Formal black attire',
            'status' => 'new',
        ]);

        $this->assertDatabaseHas('staffing_requests', [
            'event_name' => 'Lagos Fashion Summit',
            'email' => 'client@apex.com',
            'category' => 'Ushers',
        ]);

        $staffingRequest = StaffingRequest::where('email', 'client@apex.com')->first();
        $response->assertRedirect('/admin/staffing-requests/' . $staffingRequest->id);
    }

    public function test_admin_can_view_create_professional_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $response = $this->actingAs($admin)->get('/admin/professionals/create');

        $response->assertStatus(200);
        $response->assertSee('Onboard New Crew Member');
    }

    public function test_admin_crew_details_show_saved_documents_and_profile_information(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $professional = Professional::create([
            'full_name' => 'Amina Example',
            'username' => 'amina-example',
            'email' => 'amina@example.test',
            'phone' => '+254700000000',
            'password' => 'hashed-password',
            'category' => 'Ushers',
            'country' => 'Kenya',
            'city' => 'Nairobi',
            'education' => [[
                'degree' => 'Event Management Diploma',
                'institution' => 'Example College',
                'document' => 'professionals/education_docs/diploma.pdf',
            ]],
            'experience_records' => [[
                'role' => 'Event Usher',
                'employer' => 'Example Events',
                'document' => 'professionals/experience_docs/reference.pdf',
            ]],
            'resume' => 'professionals/resume/amina-cv.pdf',
            'uniform' => ['height_desc' => 'Tall'],
            'journey_blogs' => [[
                'title' => 'My First Event',
                'story' => 'I supported a successful event.',
            ]],
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.professionals.show', $professional));

        $response->assertOk()
            ->assertSee('Event Management Diploma')
            ->assertSee('View Work Proof / Reference Document')
            ->assertSee('View Resume')
            ->assertSee('Uniform & Fit Details')
            ->assertSee('Tall')
            ->assertSee('My First Event')
            ->assertSee('Not provided');
    }

    public function test_crew_uploaded_education_document_is_visible_in_admin_details(): void
    {
        Mail::fake();
        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $professional = Professional::create([
            'full_name' => 'Amina Example',
            'username' => 'amina-docs',
            'email' => 'amina-docs@example.test',
            'phone' => '+254700000000',
            'password' => 'hashed-password',
            'category' => 'Ushers',
            'country' => 'Kenya',
            'city' => 'Nairobi',
        ]);

        $this->withSession(['professional_id' => $professional->id])
            ->withHeader('Accept', 'application/json')
            ->post(route('professional.profile.update'), [
                'active_tab' => 'qualifications',
                'education' => [
                    ['degree' => 'Event Management Diploma', 'institution' => 'Example College'],
                ],
                'education_documents' => [
                    UploadedFile::fake()->create('diploma.pdf', 100, 'application/pdf'),
                ],
                'experience_records' => [
                    ['role' => 'Event Usher', 'employer' => 'Example Events'],
                ],
                'experience_documents' => [
                    UploadedFile::fake()->create('reference.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $savedDocument = $professional->fresh()->education[0]['document'];
        $savedReference = $professional->fresh()->experience_records[0]['document'];
        Storage::disk('public')->assertExists($savedDocument);
        Storage::disk('public')->assertExists($savedReference);

        $this->actingAs($admin)
            ->get(route('admin.professionals.show', $professional))
            ->assertOk()
            ->assertSee('Event Management Diploma')
            ->assertSee('View Certificate / Degree Proof')
            ->assertSee('View Work Proof / Reference Document');
    }

    public function test_admin_can_onboard_new_crew_member(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/professionals', [
            'full_name' => 'David Crewman',
            'email' => 'david@crew.com',
            'phone' => '+23481111111',
            'password' => 'password123',
            'city' => 'Lagos',
            'country' => 'Nigeria',
            'category' => 'Ushers',
            'experience_years' => 3,
            'availability' => 'available',
            'status' => 'approved',
            'skills' => 'VIP escorting, bilingual',
        ]);

        $this->assertDatabaseHas('professionals', [
            'email' => 'david@crew.com',
            'category' => 'Ushers',
            'status' => 'approved',
        ]);

        $professional = Professional::where('email', 'david@crew.com')->first();
        $response->assertRedirect('/admin/professionals/' . $professional->id);
    }
}
