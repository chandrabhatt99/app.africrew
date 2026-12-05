<?php

namespace Tests\Feature;

use App\Models\Professional;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfileCompletionAndSocialLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_without_social_media_does_not_reach_100_percent(): void
    {
        $professional = $this->createFullProfessional(['social_links' => []]);

        $this->assertSame(88, $professional->completion_percentage);

        $professional->update([
            'social_links' => [
                'facebook' => 'https://www.facebook.com/patrick.mbauni',
                'linkedin' => 'https://www.linkedin.com/in/patrickmbauni',
            ],
        ]);

        $this->assertSame(92, $professional->fresh()->completion_percentage);

        $professional->update([
            'social_links' => [
                'instagram' => 'https://www.instagram.com/patrick',
                'linkedin' => 'https://www.linkedin.com/in/patrickmbauni',
                'facebook' => 'https://www.facebook.com/patrick.mbauni',
                'tiktok' => 'https://www.tiktok.com/@patrick',
                'x' => 'https://x.com/patrick',
                'website' => 'https://patrick.dev',
            ],
        ]);

        $this->assertSame(100, $professional->fresh()->completion_percentage);
    }

    public function test_profile_page_renders_prefixed_social_media_inputs_and_strips_saved_url_prefixes(): void
    {
        $professional = $this->createFullProfessional([
            'social_links' => [
                'facebook' => 'https://www.facebook.com/patrick.mbauni',
                'linkedin' => 'https://www.linkedin.com/in/patrickmbauni/',
            ],
        ]);

        $this->withSession(['professional_id' => $professional->id])
            ->get(route('professional.profile'))
            ->assertOk()
            ->assertSee('facebook.com/')
            ->assertSee('linkedin.com/in/')
            ->assertSee('instagram.com/')
            ->assertSee('tiktok.com/@')
            ->assertSee('x.com/')
            ->assertSee('value="patrick.mbauni"', false)
            ->assertSee('value="patrickmbauni"', false)
            ->assertSee('92%');
    }

    public function test_updating_social_handles_normalizes_urls_and_ignores_blank_values(): void
    {
        Mail::fake();

        $professional = $this->createFullProfessional(['social_links' => []]);

        $this->withSession(['professional_id' => $professional->id])
            ->patch(route('professional.profile.update'), [
                'gender' => 'Male',
                'about' => 'Experienced sound engineer and crew lead.',
                'country' => 'Kenya',
                'city' => 'Nairobi',
                'social_links' => [
                    'instagram' => '@pascale.live',
                    'linkedin' => 'https://www.linkedin.com/in/patrickmbauni/',
                    'facebook' => 'patrick.mbauni',
                    'tiktok' => '',
                    'x' => '',
                    'website' => 'pascale.co.ke',
                ],
            ])
            ->assertRedirect();

        $fresh = $professional->fresh();
        $this->assertSame([
            'instagram' => 'https://www.instagram.com/pascale.live',
            'linkedin' => 'https://www.linkedin.com/in/patrickmbauni',
            'facebook' => 'https://www.facebook.com/patrick.mbauni',
            'website' => 'https://pascale.co.ke',
        ], $fresh->social_links);
        $this->assertSame(96, $fresh->completion_percentage);
    }

    private function createFullProfessional(array $overrides = []): Professional
    {
        return Professional::create(array_merge([
            'full_name' => 'Pascale Frank',
            'username' => 'pascale-' . uniqid(),
            'email' => uniqid('pascale-') . '@example.test',
            'phone' => '+254712345678',
            'password' => Hash::make('StrongPass123!'),
            'category' => 'Photographer / Videographer',
            'gender' => 'Female',
            'date_of_birth' => '1995-04-09',
            'profile_photo' => 'professionals/avatars/avatar.jpg',
            'cover_photo' => 'professionals/covers/cover.jpg',
            'gallery_photos' => ['professionals/gallery/one.jpg'],
            'about' => 'Sound engineer and event crew specialist with 7 years of live production experience.',
            'my_update' => 'Available for Q4 corporate events.',
            'lets_connect' => 'Let us make your event seamless!',
            'skills' => 'Sound Engineering, Lighting, Stage Management',
            'experience_records' => [['employer' => 'Ratina Studios', 'role' => 'Audio Engineer']],
            'education' => [['institution' => 'Technical University', 'degree' => 'Electrical Engineering']],
            'referees' => [['name' => 'John Doe', 'organization' => 'Homeboyz']],
            'country' => 'Kenya',
            'city' => 'Nairobi',
            'other_cities' => ['Mombasa'],
            'languages' => ['English', 'Swahili'],
            'full_day_rate' => 8000,
            'working_hours' => 8,
            'rehearsal_option' => 'included',
            'rehearsal_rate' => 2500,
            'uniform' => ['wear_type' => 'T-Shirt', 'size' => 'M'],
            'journey_blogs' => [['title' => 'My First Festival', 'story' => 'Great production week.']],
            'email_verified_at' => now(),
            'status' => 'pending',
        ], $overrides));
    }
}
