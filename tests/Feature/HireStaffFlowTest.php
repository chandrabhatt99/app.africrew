<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\StaffingRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class HireStaffFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_contact_and_account_fields_are_in_the_project_details_step(): void
    {
        $this->get(route('hire.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'id="step-container-1"',
                'id="email_step1"',
                'id="step-container-2"',
                'id="full_name"',
                'id="event_name"',
            ], false)
            ->assertSee('Continue with LinkedIn')
            ->assertDontSee('Continue with Facebook')
            ->assertDontSee('id="sidebar-budget"', false)
            ->assertDontSee('id="sidebar2-budget"', false)
            ->assertDontSee('id="sidebar3-budget"', false);
    }

    public function test_authenticated_users_start_on_project_details_without_account_setup(): void
    {
        foreach (['client', 'professional'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'phone' => '+254700000000',
            ]);

            $this->actingAs($user)
                ->get(route('hire.create'))
                ->assertOk()
                ->assertSee('id="step-container-1" class="hidden grid-cols-1', false)
                ->assertSee('id="step-container-2" class="grid grid-cols-1', false)
                ->assertDontSee('id="step-nav-1"', false)
                ->assertDontSee('name="password"', false);
        }
    }

    public function test_authenticated_user_without_a_phone_can_add_it_on_project_details(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->actingAs($user)
            ->get(route('hire.create'))
            ->assertOk()
            ->assertSee('id="step-container-2" class="grid grid-cols-1', false)
            ->assertSee('id="phone" name="phone"', false)
            ->assertDontSee('name="password"', false);
    }

    public function test_review_displays_the_saved_rate_and_rate_type(): void
    {
        $this->withSession([
            '_old_input' => [
                'daily_rate' => 2375,
                'rate_type' => 'fixed',
                'budget' => 4750,
            ],
        ])
            ->get(route('hire.create'))
            ->assertOk()
            ->assertSee('value="2375"', false)
            ->assertSee('FIXED RATE (PER DAY / CREW)')
            ->assertSee('KES 2,375 / Day')
            ->assertSee('Fixed Rate')
            ->assertSee('KES 4,750 Total');
    }

    public function test_event_date_picker_is_read_only_and_rejects_today_or_past_dates(): void
    {
        $this->get(route('hire.create'))
            ->assertOk()
            ->assertSee('id="event_date"', false)
            ->assertSee('required readonly', false);

        $user = User::factory()->create([
            'role' => 'client',
            'phone' => '+254700000000',
        ]);

        foreach ([now()->subDay()->toDateString(), now()->toDateString()] as $eventDate) {
            $this->actingAs($user)
                ->from(route('hire.create'))
                ->post(route('hire.store'), [
                    'event_name' => 'Test Event',
                    'category' => 'Event Ushers',
                    'staff_count' => 1,
                    'event_date' => $eventDate,
                    'start_time' => '09:00',
                    'end_time' => '17:00',
                    'location' => 'Nairobi',
                    'rate_type' => 'fixed',
                    'currency' => 'KES',
                ])
                ->assertSessionHasErrors('event_date');
        }
    }

    public function test_date_range_is_saved_inclusively_for_each_day(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'client',
            'phone' => '+254700000000',
        ]);
        $fromDate = now()->addDays(2);
        $toDate = $fromDate->copy()->addDays(2);
        $rangeDates = [
            $fromDate->toDateString(),
            $fromDate->copy()->addDay()->toDateString(),
            $toDate->toDateString(),
        ];

        $this->actingAs($user)
            ->from(route('hire.create'))
            ->post(route('hire.store'), [
                'event_name' => 'Test Event',
                'category' => 'Event Ushers',
                'staff_count' => 1,
                'event_date' => $fromDate->format('d M Y') . ' - ' . $toDate->format('d M Y'),
                'shift_duration' => '3 Days',
                'location' => 'Nairobi',
                'rate_type' => 'fixed',
                'currency' => 'KES',
                'budget' => 15000,
            ])
            ->assertSessionHasNoErrors();

        $staffingRequest = StaffingRequest::query()->latest('id')->firstOrFail();

        $this->assertSame($fromDate->toDateString(), $staffingRequest->event_date->toDateString());
        $this->assertSame('3 Days', $staffingRequest->shift_duration);
        $this->assertSame($rangeDates, $staffingRequest->dates);
    }

    public function test_step_2_displays_from_and_to_date_inputs_and_prefills_from_query(): void
    {
        $fromDate = now()->addDays(4)->format('d M Y');
        $toDate = now()->addDays(6)->format('d M Y');

        $this->get(route('hire.create', ['dates' => "{$fromDate} - {$toDate}"]))
            ->assertOk()
            ->assertSee('id="event_from_date"', false)
            ->assertSee('id="event_to_date"', false)
            ->assertSee("value=\"{$fromDate}\"", false)
            ->assertSee("value=\"{$toDate}\"", false)
            ->assertSee('3 Days');
    }

    public function test_crew_profile_displays_from_and_to_date_triggers(): void
    {
        $prof = \App\Models\Professional::create([
            'full_name' => 'Test Crew Profile',
            'username' => 'testcrewprofile',
            'email' => 'testcrewprofile@example.test',
            'phone' => '+254700000111',
            'password' => bcrypt('password123'),
            'category' => 'Ushers',
            'country' => 'Kenya',
            'city' => 'Nairobi',
            'status' => 'approved',
        ]);

        $this->get(route('crew.show', ['professional' => $prof->username]))
            ->assertOk()
            ->assertSee('id="fromDateTrigger"', false)
            ->assertSee('id="toDateTrigger"', false)
            ->assertSee('From Date')
            ->assertSee('To Date');
    }

    public function test_store_accepts_separate_from_and_to_date_inputs(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'client',
            'phone' => '+254700000000',
        ]);
        $fromDate = now()->addDays(3);
        $toDate = $fromDate->copy()->addDays(1);

        $this->actingAs($user)
            ->from(route('hire.create'))
            ->post(route('hire.store'), [
                'event_name' => 'Two Day Conference',
                'category' => 'Event Ushers',
                'staff_count' => 1,
                'event_from_date' => $fromDate->format('d M Y'),
                'event_to_date' => $toDate->format('d M Y'),
                'shift_duration' => '2 Days',
                'location' => 'Nairobi',
                'rate_type' => 'fixed',
                'currency' => 'KES',
                'budget' => 7000,
            ])
            ->assertSessionHasNoErrors();

        $staffingRequest = StaffingRequest::query()->latest('id')->firstOrFail();
        $this->assertSame([$fromDate->toDateString(), $toDate->toDateString()], $staffingRequest->dates);
    }
}
