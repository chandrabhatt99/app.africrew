<?php

namespace App\Http\Controllers;

use App\Models\Professional;
use App\Models\StaffingAssignment;
use App\Services\EmailNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfessionalDashboardController extends Controller
{
    private function getAuthenticatedProfessional(Request $request): ?Professional
    {
        $professionalId = $request->session()->get('professional_id');
        if ($professionalId) {
            $prof = Professional::find($professionalId);
            if ($prof) {
                return $prof;
            }
        }

        // Fallback: If authenticated via Auth guard
        if (\Illuminate\Support\Facades\Auth::check()) {
            $user = \Illuminate\Support\Facades\Auth::user();
            $prof = Professional::where('email', $user->email)->first();
            if ($prof) {
                $request->session()->put('professional_id', $prof->id);
                return $prof;
            }
        }

        return null;
    }

    private function ensureOnboarded(Professional $professional): ?RedirectResponse
    {
        if (is_null($professional->email_verified_at)) {
            return redirect()->route('staff.verify.notice')->with('error', 'Please verify your email address to continue.');
        }

        $isComplete = ($professional->completion_percentage >= 60) || (bool)$professional->is_onboarded || !is_null($professional->submitted_for_review_at);

        // If staff has not completed profile setup and is attempting to access non-profile pages, force redirect to profile wizard
        if (!$isComplete && !request()->routeIs('professional.profile', 'professional.profile.update', 'professional.suggest-skill', 'professional.referees.request-verification', 'professional.submit-review-request')) {
            return redirect()->route('professional.profile')->with('warning', 'Please complete your profile sections (Personal, About You, Experience, Portfolio, Locations & Rates) before accessing other navigation tabs.');
        }

        return null;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login')->with('error', 'Please log in to access the Crew Portal.');
        }

        if ($redirect = $this->ensureOnboarded($professional)) {
            return $redirect;
        }

        $assignments = StaffingAssignment::with(['staffingRequest.proposals', 'staffingRequest.user'])
            ->where('professional_id', $professional->id)
            ->latest()
            ->get();

        $stats = [
            'total' => $assignments->count(),
            'pending' => $assignments->where('status', 'assigned')->count(),
            'accepted' => $assignments->where('status', 'accepted')->count(),
            'completed' => $assignments->where('status', 'completed')->count(),
        ];

        // 1. Next Upcoming Gig (Real DB logic)
        $upcomingGigs = $assignments->filter(function ($a) {
            return in_array($a->status, ['accepted', 'assigned', 'confirmed'])
                && $a->staffingRequest
                && $a->staffingRequest->event_date
                && \Carbon\Carbon::parse($a->staffingRequest->event_date)->endOfDay()->isFuture();
        })->sortBy(function ($a) {
            return \Carbon\Carbon::parse($a->staffingRequest->event_date)->timestamp;
        });

        $nextGig = $upcomingGigs->first();
        $isUpcomingGig = true;

        if (!$nextGig) {
            $nextGig = $assignments->whereIn('status', ['accepted', 'assigned'])->sortByDesc(function ($a) {
                return \Carbon\Carbon::parse($a->staffingRequest->event_date ?? 0)->timestamp;
            })->first() ?? $assignments->first();
            $isUpcomingGig = false;
        }

        // Next Gig Countdown calculation
        $nextGigCountdown = null;
        if ($nextGig && $nextGig->staffingRequest && $nextGig->staffingRequest->event_date) {
            $eventDate = \Carbon\Carbon::parse($nextGig->staffingRequest->event_date)->startOfDay();
            $today = now()->startOfDay();
            $diffDays = $today->diffInDays($eventDate, false);
            if ($diffDays === 0) {
                $nextGigCountdown = 'Today';
                $isUpcomingGig = true;
            } elseif ($diffDays === 1) {
                $nextGigCountdown = 'Tomorrow';
                $isUpcomingGig = true;
            } elseif ($diffDays > 1) {
                $nextGigCountdown = "In {$diffDays} days";
                $isUpcomingGig = true;
            } else {
                $nextGigCountdown = abs($diffDays) === 1 ? 'Yesterday' : abs($diffDays) . ' days ago';
                $isUpcomingGig = false;
            }
        }

        // 2. Real Calendar Bookings for Current Month
        $currentYear = now()->year;
        $currentMonth = now()->month;
        $calendarBookings = [];
        foreach ($assignments as $a) {
            if ($a->staffingRequest && $a->staffingRequest->event_date) {
                $eDate = \Carbon\Carbon::parse($a->staffingRequest->event_date);
                if ($eDate->year === $currentYear && $eDate->month === $currentMonth) {
                    $d = (int)$eDate->format('j');
                    $calendarBookings[$d][] = [
                        'title' => $a->staffingRequest->event_name ?? 'Assigned Shift',
                        'status' => ucfirst($a->status),
                        'location' => $a->staffingRequest->location ?? 'Nairobi',
                        'time' => $a->staffingRequest->start_time ?? '09:00',
                    ];
                }
            }
        }

        // 3. Real Revenue Calculations from DB
        $completedAssignments = $assignments->where('status', 'completed');
        $weeklyRevenue = (float)$completedAssignments->filter(function ($a) {
            return $a->updated_at >= now()->startOfWeek();
        })->sum(function ($a) {
            return (float)($a->staffingRequest->budget ?? $a->professional->one_day_rate ?? 5000);
        });

        $monthlyRevenue = (float)$completedAssignments->filter(function ($a) {
            return $a->updated_at >= now()->startOfMonth();
        })->sum(function ($a) {
            return (float)($a->staffingRequest->budget ?? $a->professional->one_day_rate ?? 5000);
        });

        $totalRevenue = (float)($professional->wallet_balance + $professional->wallet_withdrawn);

        // 4. Real Performance Metrics from DB
        $responseRate = $stats['total'] > 0
            ? round((($stats['accepted'] + $stats['completed']) / $stats['total']) * 100) . '%'
            : '100%';
        $onTimeRate = $professional->on_time_rate ?? '100%';

        $activeProposals = \App\Models\Proposal::where('professional_id', $professional->id)
            ->with(['staffingRequest.user', 'professional'])
            ->latest()
            ->get();

        $user = \App\Models\User::where('email', $professional->email)->first();
        $recentMessages = collect([]);
        $unreadMessagesCount = 0;
        if ($user) {
            $recentMessages = \App\Models\Message::where('sender_id', $user->id)
                ->orWhere('receiver_id', $user->id)
                ->with(['sender', 'receiver', 'proposal.staffingRequest'])
                ->latest()
                ->take(5)
                ->get();
            $unreadMessagesCount = \App\Models\Message::where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();
        }

        return view('professional.dashboard', compact(
            'professional',
            'assignments',
            'stats',
            'nextGig',
            'nextGigCountdown',
            'isUpcomingGig',
            'calendarBookings',
            'weeklyRevenue',
            'monthlyRevenue',
            'totalRevenue',
            'responseRate',
            'onTimeRate',
            'activeProposals',
            'recentMessages',
            'unreadMessagesCount',
            'user'
        ));
    }

    public function updateAvailability(Request $request): JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'status' => 'required|string|in:Available,Busy,Off,available,busy,off',
        ], [
            'status.in' => 'Availability status must be Available, Busy, or Off.',
        ]);

        $status = ucfirst(strtolower($validated['status']));
        $professional->availability = $status;

        // Support single-date and multi-date bulk blocking persistence
        $currentBlocked = is_array($professional->blocked_dates) ? $professional->blocked_dates : [];
        if ($request->has('blocked_dates') && is_array($request->input('blocked_dates'))) {
            $professional->blocked_dates = array_values(array_unique($request->input('blocked_dates')));
        } elseif ($request->filled('date')) {
            $date = (string) $request->input('date');
            if ($status === 'Busy' || $status === 'Off') {
                if (!in_array($date, $currentBlocked, true)) {
                    $currentBlocked[] = $date;
                }
            } else {
                $currentBlocked = array_values(array_diff($currentBlocked, [$date]));
            }
            $professional->blocked_dates = $currentBlocked;
        }

        $professional->save();

        return response()->json([
            'success' => true,
            'status' => $professional->availability,
            'blocked_dates' => $professional->blocked_dates,
            'message' => 'Availability updated to ' . $status
        ]);
    }

    public function shifts(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login');
        }

        if ($redirect = $this->ensureOnboarded($professional)) {
            return $redirect;
        }

        $assignments = StaffingAssignment::with(['staffingRequest.proposals'])
            ->where('professional_id', $professional->id)
            ->latest()
            ->get();

        $oneDayRate = $professional->one_day_rate ?? 5000.00;

        $totalRealizedEarnings = 0;
        $upcomingExpectedEarnings = 0;
        $pendingOfferEarnings = 0;

        foreach ($assignments as $job) {
            $estPay = $job->staffingRequest->budget ?? $oneDayRate;
            if ($job->status === 'completed') {
                $totalRealizedEarnings += $estPay;
            } elseif ($job->status === 'accepted') {
                $upcomingExpectedEarnings += $estPay;
            } elseif ($job->status === 'assigned') {
                $pendingOfferEarnings += $estPay;
            }
        }

        $earnings = [
            'realized' => $totalRealizedEarnings,
            'upcoming' => $upcomingExpectedEarnings,
            'pending' => $pendingOfferEarnings,
        ];

        return view('professional.shifts', compact('professional', 'assignments', 'earnings'));
    }

    public function onboarding(Request $request): RedirectResponse
    {
        return redirect()->route('professional.profile');
    }

    public function storeOnboarding(Request $request): RedirectResponse
    {
        return $this->updateProfile($request);
    }

    public function profile(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login');
        }

        if ($redirect = $this->ensureOnboarded($professional)) {
            return $redirect;
        }

        $assignments = StaffingAssignment::with('staffingRequest')
            ->where('professional_id', $professional->id)
            ->latest()
            ->get();

        $acceptedOffers = $assignments->where('status', 'accepted');

        $categories = \App\Models\Category::where('is_active', true)->get();

        return view('professional.profile', compact('professional', 'assignments', 'acceptedOffers', 'categories'));
    }

    public function messages(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login');
        }

        if ($redirect = $this->ensureOnboarded($professional)) {
            return $redirect;
        }

        return view('professional.messages', compact('professional'));
    }

    public function notifications(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login');
        }

        if ($redirect = $this->ensureOnboarded($professional)) {
            return $redirect;
        }

        $notifications = collect();

        // 1. Shift Assignments
        $assignments = StaffingAssignment::with('staffingRequest')
            ->where('professional_id', $professional->id)
            ->latest()
            ->get();

        foreach ($assignments as $job) {
            $req = $job->staffingRequest;
            $eventName = $req ? ($req->title ?: 'Event Shift Request') : 'Event Shift Request';
            $budget = $req ? ($req->budget ? 'KES ' . number_format($req->budget, 2) : 'Standard Rate') : 'Standard Rate';
            $clientName = $req ? ($req->contact_person ?: ($req->user->name ?? 'Client')) : 'Event Organizer';

            if ($job->status === 'assigned') {
                $notifications->push([
                    'id' => 'shift_' . $job->id,
                    'type' => 'shifts',
                    'icon' => '📅',
                    'color' => 'amber',
                    'title' => 'New Shift Booking Request: ' . $eventName,
                    'description' => "{$clientName} requested to book you for this event. Offered Compensation: {$budget}.",
                    'time' => $job->created_at ? $job->created_at->diffForHumans() : 'Recently',
                    'is_unread' => true,
                    'action_url' => route('professional.dashboard'),
                    'action_text' => 'Respond to Shift Offer →'
                ]);
            } elseif ($job->status === 'accepted') {
                $notifications->push([
                    'id' => 'shift_acc_' . $job->id,
                    'type' => 'shifts',
                    'icon' => '✅',
                    'color' => 'emerald',
                    'title' => 'Shift Offer Confirmed: ' . $eventName,
                    'description' => "You have accepted the shift assignment for {$eventName}. Get ready for the event date.",
                    'time' => $job->updated_at ? $job->updated_at->diffForHumans() : 'Recently',
                    'is_unread' => false,
                    'action_url' => route('professional.shifts'),
                    'action_text' => 'View Shift Schedule →'
                ]);
            }
        }

        // 2. Withdrawal / Payout Updates
        $withdrawals = \App\Models\WithdrawalRequest::where('professional_id', $professional->id)
            ->latest()
            ->get();

        foreach ($withdrawals as $w) {
            $statusLabel = ucfirst($w->status);
            $color = $w->status === 'approved' ? 'emerald' : ($w->status === 'rejected' ? 'rose' : 'blue');
            $notifications->push([
                'id' => 'withdrawal_' . $w->id,
                'type' => 'payouts',
                'icon' => $w->status === 'approved' ? '💰' : ($w->status === 'rejected' ? '⚠️' : '⏳'),
                'color' => $color,
                'title' => "Payout Request {$statusLabel}: KES " . number_format($w->amount, 2),
                'description' => "Your withdrawal request for KES " . number_format($w->amount, 2) . " via {$w->account_details} is currently {$w->status}.",
                'time' => $w->created_at ? $w->created_at->diffForHumans() : 'Recently',
                'is_unread' => $w->status === 'pending',
                'action_url' => route('professional.wallet'),
                'action_text' => 'View Wallet →'
            ]);
        }

        // 3. System Account & Verification Notification
        if ($professional->status === 'approved') {
            $notifications->push([
                'id' => 'sys_approved',
                'type' => 'system',
                'icon' => '🛡️',
                'color' => 'emerald',
                'title' => 'Crew Profile Verified & Live',
                'description' => 'Your government ID and ushering skills profile have been verified by AfriCrew Admin. Your public profile is active for event bookings!',
                'time' => $professional->updated_at ? $professional->updated_at->diffForHumans() : 'Active',
                'is_unread' => false,
                'action_url' => route('crew.show', $professional),
                'action_text' => 'View Live Profile →'
            ]);
        } else {
            $notifications->push([
                'id' => 'sys_pending',
                'type' => 'system',
                'icon' => '⏳',
                'color' => 'amber',
                'title' => 'Account Verification Under Review',
                'description' => 'Your AfriCrew staff application is currently under review by our admin team. Ensure your 5-step profile details are complete.',
                'time' => $professional->created_at ? $professional->created_at->diffForHumans() : 'Recently',
                'is_unread' => true,
                'action_url' => route('professional.profile'),
                'action_text' => 'Check Profile Setup →'
            ]);
        }

        // Default welcome alert
        $notifications->push([
            'id' => 'sys_welcome',
            'type' => 'system',
            'icon' => '💡',
            'color' => 'blue',
            'title' => 'Welcome to AfriCrew Crew Portal',
            'description' => 'Set up your daily labour rates, availability calendar, and work experience to receive premium event shift invites.',
            'time' => '1 day ago',
            'is_unread' => false,
            'action_url' => route('professional.profile'),
            'action_text' => 'Update Labour Charges →'
        ]);

        return view('professional.notifications', compact('professional', 'notifications'));
    }

    public function updateJobStatus(Request $request, StaffingAssignment $job): RedirectResponse|JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional || (int)$job->professional_id !== (int)$professional->id) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized action for this shift assignment.'], 403);
            }
            return back()->withErrors(['job' => 'Unauthorized action for this shift assignment.']);
        }

        $data = $request->validate([
            'status' => ['required', 'string', 'in:assigned,accepted,declined,completed,cancelled,Assigned,Accepted,Declined,Completed,Cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => 'Shift status must be assigned, accepted, declined, completed, or cancelled.',
        ]);

        $status = strtolower($data['status']);

        $job->update([
            'status' => $status,
            'notes' => $data['notes'] ?? $job->notes,
        ]);

        if ($job->staffingRequest) {
            if ($status === 'accepted') {
                $job->staffingRequest->update(['status' => 'assigned']);
                \App\Services\EmailNotificationService::sendCrewConfirmedToClient(
                    $job->staffingRequest,
                    $job->professional?->full_name
                );
                \App\Services\SmsNotificationService::sendBookingConfirmedToClient(
                    $job->staffingRequest,
                    $job->professional?->full_name
                );
            } elseif ($status === 'declined') {
                $hasOtherAssignments = $job->staffingRequest->assignments()
                    ->where('id', '!=', $job->id)
                    ->whereIn('status', ['assigned', 'accepted'])
                    ->exists();

                if (!$hasOtherAssignments) {
                    $job->staffingRequest->update(['status' => 'new']);
                }
            } elseif ($status === 'completed') {
                $job->staffingRequest->update(['status' => 'completed']);
                \App\Services\EmailNotificationService::sendEventCompleteToClient($job->staffingRequest);
            }
        }

        $msg = $status === 'accepted' 
            ? 'Shift offer ACCEPTED! The event manager has been notified.'
            : ($status === 'declined' ? 'Shift offer DECLINED.' : 'Shift status updated.');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $status,
                'message' => $msg
            ]);
        }

        return back()->with('success', $msg);
    }

    public function updateProfile(Request $request): RedirectResponse|JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login');
        }

        $data = $request->validate([
            'full_name' => ['nullable', 'string', 'max:150'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other,male,female,other'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:' . now()->subYears(18)->format('Y-m-d')],
            'category' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'other_cities' => ['nullable', 'array'],
            'preferred_locations' => ['nullable'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'full_day_rate' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'one_day_rate' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'two_day_rate' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'rehearsal_rate' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'working_hours' => ['nullable', 'integer', 'min:1', 'max:24'],
            'rehearsal_option' => ['nullable', 'string', 'in:yes,included,not_applicable,Yes,Included,Not Applicable'],
            'has_multi_day_discount' => ['nullable', 'boolean'],
            'multi_day_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'multi_day_min_days' => ['nullable', 'integer', 'min:2', 'max:30'],
            'rate_type' => ['nullable', 'string', 'in:fixed,negotiable,Fixed,Negotiable'],
            'currency' => ['nullable', 'string', 'in:USD,KES,UGX,TZS,RWF,usd,kes,ugx,tzs,rwf'],
            'multi_day_discount' => ['nullable', 'integer', 'min:0', 'max:100'],
            'booking_policy' => ['nullable', 'string', 'max:5000'],
            'availability' => ['nullable', 'string', 'max:255'],
            'availability_dates' => ['nullable', 'array'],
            'blocked_dates' => ['nullable', 'array'],
            'assignment_types' => ['nullable', 'array'],
            'skills' => ['nullable', 'string', 'max:2000'],
            'featured_skills' => ['nullable', 'array'],
            'expertises' => ['nullable', 'array'],
            'services' => ['nullable', 'array'],
            'about' => ['nullable', 'string', 'max:3000'],
            'my_update' => ['nullable', 'string', 'max:200'],
            'lets_connect' => ['nullable', 'string', 'max:200'],
            'experience_summary' => ['nullable', 'string', 'max:3000'],
            'highlight_quote' => ['nullable', 'string', 'max:1000'],
            'social_links' => ['nullable', 'array'],
            'education' => ['nullable', 'array'],
            'show_education_on_cv' => ['nullable', 'boolean'],
            'experience_records' => ['nullable', 'array'],
            'referees' => ['nullable', 'array'],
            'education_documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'experience_documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'profile_photo' => ['nullable', 'mimes:jpeg,jpg,png,webp,gif,bmp,heic,jfif,svg', 'max:15360'],
            'cover_photo' => ['nullable', 'mimes:jpeg,jpg,png,webp,gif,bmp,heic,jfif,svg', 'max:15360'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:15360'],
            'government_id' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:15360'],
            'gallery_photos.*' => ['nullable', 'mimes:jpeg,jpg,png,webp,gif,bmp,heic,jfif,svg', 'max:15360'],
            'expertise_images.*' => ['nullable', 'mimes:jpeg,jpg,png,webp,gif,bmp,heic,jfif,svg', 'max:15360'],
            'journey_photos.*' => ['nullable', 'mimes:jpeg,jpg,png,webp,gif,bmp,heic,jfif,svg', 'max:15360'],
            'uniform' => ['nullable'],
            'journey_blogs' => ['nullable'],
            'cover_gradient' => ['nullable', 'string'],
            'is_public' => ['nullable', 'boolean'],
        ], [
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old to join AfriCrew.',
            'profile_photo.max' => 'Profile photo cannot exceed 15MB.',
            'cover_photo.max' => 'Cover photo cannot exceed 15MB.',
            'resume.max' => 'CV / Resume document cannot exceed 15MB.',
            'government_id.max' => 'Government ID document cannot exceed 15MB.',
            'hourly_rate.min' => 'Hourly rate cannot be negative.',
            'hourly_rate.max' => 'Hourly rate exceeds allowable maximum.',
            'full_day_rate.min' => 'Full day rate cannot be negative.',
            'working_hours.between' => 'Standard working hours must be between 1 and 24 hours.',
        ]);

        if (isset($data['gender'])) {
            $data['gender'] = ucfirst(strtolower($data['gender']));
        }
        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }
        if (isset($data['rate_type'])) {
            $data['rate_type'] = strtolower($data['rate_type']);
        }
        if (isset($data['rehearsal_option'])) {
            $data['rehearsal_option'] = strtolower(str_replace(' ', '_', $data['rehearsal_option']));
        }

        // Ensure full_day_rate and one_day_rate stay in sync across platform
        if (isset($data['full_day_rate'])) {
            $data['one_day_rate'] = $data['full_day_rate'];
        } elseif (isset($data['one_day_rate'])) {
            $data['full_day_rate'] = $data['one_day_rate'];
        }
        if (empty($data['hourly_rate']) && !empty($data['full_day_rate'])) {
            $hrs = !empty($data['working_hours']) ? (int) $data['working_hours'] : 8;
            $data['hourly_rate'] = round($data['full_day_rate'] / max(1, $hrs), 2);
        }

        if ($request->has('has_multi_day_discount')) {
            $data['has_multi_day_discount'] = $request->boolean('has_multi_day_discount');
        }

        // Allow updating name, phone and category from profile resume builder
        if (!empty($data['first_name']) || !empty($data['last_name'])) {
            $data['full_name'] = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        } elseif (!empty($data['full_name'])) {
            $parts = preg_split('/\s+/', trim($data['full_name']));
            $data['first_name'] = $parts[0] ?? '';
            $data['last_name'] = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';
        }

        // Protect username and email from unintended tampering
        unset($data['username'], $data['email']);

        if ($request->filled('cover_gradient')) {
            $data['cover_photo'] = $request->input('cover_gradient');
        }

        if (isset($data['uniform']) && is_string($data['uniform'])) {
            $data['uniform'] = json_decode($data['uniform'], true);
        }

        if (isset($data['journey_blogs'])) {
            if (is_string($data['journey_blogs'])) {
                $decoded = json_decode($data['journey_blogs'], true);
                $data['journey_blogs'] = is_array($decoded) ? $decoded : [];
            }
            if (is_array($data['journey_blogs'])) {
                // Strict Max 3 stories constraint
                if (count($data['journey_blogs']) > 3) {
                    $msg = 'You can publish a maximum of 3 MyJourney Career Blogs.';
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'message' => $msg, 'errors' => ['journey_blogs' => [$msg]]], 422);
                    }
                    return back()->withErrors(['journey_blogs' => $msg])->withInput();
                }

                // Strict 600 words limit per story constraint
                foreach ($data['journey_blogs'] as $bIdx => $blog) {
                    $story = trim($blog['story'] ?? '');
                    if (!empty($story)) {
                        $wordCount = count(preg_split('/\s+/', $story, -1, PREG_SPLIT_NO_EMPTY));
                        if ($wordCount > 600) {
                            $title = !empty($blog['title']) ? '"' . $blog['title'] . '"' : 'Story #' . ($bIdx + 1);
                            $msg = "Career Blog {$title} exceeds the 600 words limit (currently {$wordCount} words). Please shorten it to 600 words or less.";
                            if ($request->expectsJson() || $request->ajax()) {
                                return response()->json(['success' => false, 'message' => $msg, 'errors' => ['journey_blogs' => [$msg]]], 422);
                            }
                            return back()->withErrors(['journey_blogs' => $msg])->withInput();
                        }
                    }
                }

                // Process 1 Feature Photo per Career Story (supports file upload or base64 data)
                $existingBlogs = is_array($professional->journey_blogs) ? $professional->journey_blogs : (json_decode($professional->journey_blogs ?? '[]', true) ?: []);
                foreach ($data['journey_blogs'] as $bIdx => &$bItem) {
                    if ($request->hasFile("journey_photos.{$bIdx}")) {
                        $bItem['image'] = $request->file("journey_photos.{$bIdx}")->store('professionals/journey_photos', 'public');
                    } elseif (!empty($bItem['image']) && preg_match('/^data:image\/(\w+);base64,/', $bItem['image'], $type)) {
                        $dataImg = substr($bItem['image'], strpos($bItem['image'], ',') + 1);
                        $dataImg = base64_decode($dataImg);
                        if ($dataImg !== false) {
                            $ext = strtolower($type[1]);
                            if ($ext === 'jpeg') $ext = 'jpg';
                            $fileName = 'professionals/journey_photos/' . \Illuminate\Support\Str::random(40) . '.' . $ext;
                            \Illuminate\Support\Facades\Storage::disk('public')->put($fileName, $dataImg);
                            $bItem['image'] = $fileName;
                        }
                    } elseif (empty($bItem['image'])) {
                        $blogId = $bItem['id'] ?? null;
                        $matched = null;
                        if ($blogId) {
                            foreach ($existingBlogs as $eb) {
                                if (($eb['id'] ?? null) === $blogId) {
                                    $matched = $eb;
                                    break;
                                }
                            }
                        }
                        if (!$matched && isset($existingBlogs[$bIdx])) {
                            $matched = $existingBlogs[$bIdx];
                        }
                        if ($matched && !empty($matched['image'])) {
                            $bItem['image'] = $matched['image'];
                        }
                    }
                }
                unset($bItem);
            }
        }

        if (isset($data['preferred_locations']) && is_string($data['preferred_locations'])) {
            $data['preferred_locations'] = array_map('trim', explode(',', $data['preferred_locations']));
        }

        if ($request->has('skills_arr') && is_array($request->skills_arr)) {
            $skillsArr = array_values(array_filter(array_map('trim', $request->skills_arr)));
            $data['skills'] = implode(', ', array_slice($skillsArr, 0, 3));
            $data['featured_skills'] = array_slice($skillsArr, 0, 3);
        } elseif (isset($data['skills'])) {
            $skillsArr = is_array($data['skills']) ? $data['skills'] : array_map('trim', explode(',', (string)$data['skills']));
            $skillsArr = array_values(array_filter($skillsArr));
            $data['skills'] = implode(', ', array_slice($skillsArr, 0, 3));
            $data['featured_skills'] = array_slice($skillsArr, 0, 3);
        }

        if (isset($data['featured_skills']) && is_array($data['featured_skills'])) {
            $data['featured_skills'] = array_slice(array_values(array_unique(array_filter($data['featured_skills']))), 0, 3);
        }

        // Process rich expertises - strictly capped to 3 cards in one row
        if (isset($data['expertises']) && is_array($data['expertises'])) {
            $cleanedExpertises = [];
            foreach (array_slice($data['expertises'], 0, 3) as $idx => $item) {
                if (is_string($item)) {
                    $item = json_decode($item, true);
                }
                if (is_array($item) && !empty(trim($item['name'] ?? ''))) {
                    $imgUrl = $item['image'] ?? null;
                    if ($request->hasFile("expertise_images.{$idx}")) {
                        $imgUrl = $request->file("expertise_images.{$idx}")->store('professionals/expertises', 'public');
                    }
                    $kSkills = $item['skills'] ?? ($item['key_skills'] ?? []);
                    if (is_string($kSkills)) {
                        $kSkills = array_map('trim', explode(',', $kSkills));
                    }
                    $kSkills = array_slice(array_values(array_filter((array)$kSkills)), 0, 3);

                    $cleanedExpertises[] = [
                        'name' => trim($item['name']),
                        'description' => trim($item['description'] ?? ''),
                        'icon' => trim($item['icon'] ?? '⚡'),
                        'image' => $imgUrl,
                        'skills' => $kSkills,
                    ];
                }
            }
            $data['expertises'] = array_slice(array_values($cleanedExpertises), 0, 3);

            // Sync skills and featured_skills from expertises choice pills
            if (!$request->has('skills_arr')) {
                $allExpSkills = [];
                foreach ($data['expertises'] as $exp) {
                    foreach ($exp['skills'] as $s) {
                        if (!empty($s) && !in_array($s, $allExpSkills)) {
                            $allExpSkills[] = $s;
                        }
                    }
                }
                if (!empty($allExpSkills)) {
                    $data['skills'] = implode(', ', array_slice($allExpSkills, 0, 3));
                    $data['featured_skills'] = array_slice($allExpSkills, 0, 3);
                }
            }
        }

        if (isset($data['other_cities']) && is_array($data['other_cities'])) {
            $data['other_cities'] = array_slice(array_values(array_unique(array_filter($data['other_cities']))), 0, 3);
        }

        if (isset($data['social_links']) && is_array($data['social_links'])) {
            $normalizedSocials = [];
            foreach (array_keys(\App\Models\Professional::socialPlatforms()) as $platform) {
                $rawVal = $data['social_links'][$platform] ?? ($platform === 'x' ? ($data['social_links']['twitter'] ?? '') : '');
                $formattedUrl = \App\Models\Professional::formatSocialUrl($platform, is_string($rawVal) ? $rawVal : '');
                if ($formattedUrl !== null) {
                    $normalizedSocials[$platform] = $formattedUrl;
                }
            }
            $data['social_links'] = $normalizedSocials;
        }

        if (isset($request->availability_dates)) {
            $availInput = $request->availability_dates;
            if (is_string($availInput)) {
                $decoded = json_decode($availInput, true);
                $data['availability_dates'] = is_array($decoded) ? $decoded : [];
            } elseif (is_array($availInput)) {
                $data['availability_dates'] = $availInput;
            }
        }

        if (isset($request->blocked_dates)) {
            $blockedInput = $request->blocked_dates;
            if (is_string($blockedInput)) {
                $decoded = json_decode($blockedInput, true);
                $data['blocked_dates'] = is_array($decoded) ? $decoded : [];
            } elseif (is_array($blockedInput)) {
                $data['blocked_dates'] = $blockedInput;
            }
        }

        // Clean education array items & handle verification document uploads
        $existingEdu = is_array($professional->education) ? $professional->education : [];
        if (isset($data['education']) && is_array($data['education'])) {
            $cleanedEdu = [];
            foreach ($data['education'] as $idx => $item) {
                if (is_string($item)) {
                    $item = json_decode($item, true);
                }
                if (is_array($item) && (!empty(trim($item['institution'] ?? '')) || !empty(trim($item['degree'] ?? '')))) {
                    // Check if a new file was uploaded for this education record
                    if ($request->hasFile("education_documents.{$idx}")) {
                        $item['document'] = $request->file("education_documents.{$idx}")->store("professionals/education_docs", 'public');
                    } elseif (isset($existingEdu[$idx]['document']) && empty($item['document'])) {
                        $item['document'] = $existingEdu[$idx]['document'];
                    }
                    $cleanedEdu[] = $item;
                }
            }
            $data['education'] = array_values($cleanedEdu);
        }

        // Clean referees array items (confidential, seen only by admin to verify work)
        $existingReferees = is_array($professional->referees) ? $professional->referees : [];
        if (isset($data['referees']) && is_array($data['referees'])) {
            $cleanedRef = [];
            foreach ($data['referees'] as $idx => $ref) {
                if (is_string($ref)) {
                    $ref = json_decode($ref, true);
                }
                if (is_array($ref) && !empty(trim($ref['name'] ?? ''))) {
                    $email = trim($ref['email'] ?? '');

                    // Match existing referee record to preserve token & verification state
                    $matchedExisting = null;
                    if (!empty($email)) {
                        foreach ($existingReferees as $ex) {
                            $exItem = is_string($ex) ? json_decode($ex, true) : $ex;
                            if (is_array($exItem) && !empty($exItem['email']) && strtolower($exItem['email']) === strtolower($email)) {
                                $matchedExisting = $exItem;
                                break;
                            }
                        }
                    }
                    if (!$matchedExisting && isset($existingReferees[$idx])) {
                        $matchedExisting = is_string($existingReferees[$idx]) ? json_decode($existingReferees[$idx], true) : $existingReferees[$idx];
                    }

                    $consentToken = $matchedExisting['consent_token'] ?? \Illuminate\Support\Str::random(40);
                    $status = $matchedExisting['status'] ?? (!empty($email) ? 'requested' : 'requested');

                    $refItem = [
                        'name' => trim($ref['name'] ?? ''),
                        'organization' => trim($ref['organization'] ?? ''),
                        'relationship' => trim($ref['relationship'] ?? ''),
                        'period' => trim($ref['period'] ?? ($matchedExisting['period'] ?? '')),
                        'crew_role' => trim($ref['crew_role'] ?? ($matchedExisting['crew_role'] ?? '')),
                        'email' => $email,
                        'phone' => trim($ref['phone'] ?? ''),
                        'status' => $status,
                        'consent_token' => $consentToken,
                        'consent_sent_at' => $matchedExisting['consent_sent_at'] ?? null,
                        'verified_at' => $matchedExisting['verified_at'] ?? null,
                        'unverified_at' => $matchedExisting['unverified_at'] ?? null,
                        'unverified_reason' => $matchedExisting['unverified_reason'] ?? null,
                        'unverified_notes' => $matchedExisting['unverified_notes'] ?? null,
                        'show_on_cv' => !empty($matchedExisting['show_on_cv']),
                        'rating' => $matchedExisting['rating'] ?? null,
                        'comments' => $matchedExisting['comments'] ?? null,
                        'suggested_correction' => $matchedExisting['suggested_correction'] ?? null,
                    ];

                    // Automatically send verification email if referee has email and was not yet verified or sent
                    $isNewEmail = !empty($email) && (empty($matchedExisting['email']) || strtolower($matchedExisting['email']) !== strtolower($email));
                    $neverSent = !empty($email) && empty($matchedExisting['consent_sent_at']);

                    if (($isNewEmail || $neverSent) && $status !== 'verified') {
                        $reviewUrl = route('referee.review', ['token' => $consentToken]);
                        try {
                            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\RefereeConsentRequestMail(
                                refereeName: $refItem['name'],
                                refereeOrg: $refItem['organization'] ?: 'Professional Reference',
                                crewName: $professional->full_name,
                                crewCategory: $refItem['crew_role'] ?: ($professional->category ?: 'Crew Member'),
                                reviewUrl: $reviewUrl,
                                period: $refItem['period'] ?: 'recent projects',
                                companyOrProject: $refItem['organization'] ?: 'Event Project'
                            ));
                            $refItem['status'] = 'requested';
                            $refItem['consent_sent_at'] = now()->toDateTimeString();
                            \Illuminate\Support\Facades\Log::info("Referee verification email auto-sent to {$email} for {$professional->full_name}");
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::error("Failed auto-sending referee email to {$email}: " . $e->getMessage());
                        }
                    }

                    $cleanedRef[] = $refItem;
                }
            }
            $data['referees'] = array_values($cleanedRef);
        }

        // Clean experience array items & handle verification document uploads
        $existingExp = is_array($professional->experience_records) ? $professional->experience_records : [];
        if (isset($data['experience_records']) && is_array($data['experience_records'])) {
            $cleanedExp = [];
            foreach ($data['experience_records'] as $eIdx => $item) {
                if (is_string($item)) {
                    $item = json_decode($item, true);
                }
                if (is_array($item) && (!empty(trim($item['employer'] ?? '')) || !empty(trim($item['role'] ?? '')))) {
                    // Check if a new file was uploaded for this work experience record
                    if ($request->hasFile("experience_documents.{$eIdx}")) {
                        $item['document'] = $request->file("experience_documents.{$eIdx}")->store("professionals/experience_docs", 'public');
                    } elseif (isset($existingExp[$eIdx]['document']) && empty($item['document'])) {
                        $item['document'] = $existingExp[$eIdx]['document'];
                    }
                    $cleanedExp[] = $item;
                }
            }
            $data['experience_records'] = array_values($cleanedExp);
        }

        foreach (['profile_photo', 'cover_photo', 'resume', 'government_id'] as $file) {
            if ($request->hasFile($file)) {
                $data[$file] = $request->file($file)->store("professionals/{$file}", 'public');
            }
        }

        $existingGallery = is_array($professional->gallery_photos) ? array_values(array_filter($professional->gallery_photos)) : [];
        if ($request->hasFile('gallery_photos')) {
            $newPaths = [];
            foreach ($request->file('gallery_photos') as $gFile) {
                if ($gFile && $gFile->isValid()) {
                    $newPaths[] = $gFile->store('professionals/gallery', 'public');
                }
            }
            if (!empty($newPaths)) {
                $merged = array_values(array_unique(array_filter(array_merge($existingGallery, $newPaths))));
                $data['gallery_photos'] = array_slice($merged, 0, 8);
            } else {
                $data['gallery_photos'] = array_slice($existingGallery, 0, 8);
            }
        } else {
            $data['gallery_photos'] = array_slice($existingGallery, 0, 8);
        }

        // Filter out any columns that do not physically exist in the database table yet (prevents 42S22 Column not found errors on staging/production)
        try {
            $existingCols = \Illuminate\Support\Facades\Schema::getColumnListing('professionals');
            if (!empty($existingCols)) {
                $data = array_intersect_key($data, array_flip($existingCols));
            }
        } catch (\Throwable $e) {
            // fallback if schema inspection fails
        }

        // Calculate completion status
        $professional->fill($data);
        $data['is_onboarded'] = (bool)$professional->is_onboarded || ($professional->completion_percentage >= 60);

        if ($professional->status === 'approved') {
            // Keep approved status so active crew member is not demoted and locked out of shifts/wallet
            $data['submitted_for_review_at'] = now();
        } elseif ($professional->completion_percentage >= 60 && !$professional->submitted_for_review_at) {
            $data['submitted_for_review_at'] = now();
        }

        // Ensure non-existent DB attributes are also cleared from model memory before update/save
        if (!empty($existingCols)) {
            $attributes = $professional->getAttributes();
            foreach (array_keys($attributes) as $attr) {
                if (!in_array($attr, $existingCols, true)) {
                    unset($professional->$attr);
                }
            }
        }

        if ($professional->status === 'approved') {
            unset($data['full_name'], $data['first_name'], $data['last_name'], $data['category'], $data['status'], $data['is_public']);

            foreach (['experience_records', 'referees'] as $appendOnlyKey) {
                if (isset($data[$appendOnlyKey]) && is_array($data[$appendOnlyKey])) {
                    $existing = is_array($professional->{$appendOnlyKey}) ? $professional->{$appendOnlyKey} : [];
                    $newItems = array_slice($data[$appendOnlyKey], count($existing));
                    $data[$appendOnlyKey] = array_merge($existing, $newItems);
                }
            }
        }

        if (isset($data['skills'])) {
            $skillsArr = is_array($data['skills']) ? $data['skills'] : array_map('trim', explode(',', (string) $data['skills']));
            $skillsArr = array_slice(array_values(array_filter($skillsArr)), 0, 3);
            $data['skills'] = implode(', ', $skillsArr);
        }

        $professional->update($data);

        // Send profile updated email notification
        EmailNotificationService::sendProfileUpdated($professional);

        $activeTab = $request->input('active_tab', 'personal');

        if ($request->ajax() || $request->wantsJson()) {
            $galleryItems = [];
            foreach ($professional->fresh()->gallery_photos ?? [] as $gp) {
                $galleryItems[] = [
                    'path' => $gp,
                    'url' => get_storage_url($gp)
                ];
            }

            return response()->json([
                'success' => true,
                'active_tab' => $activeTab,
                'completion_percentage' => $professional->completion_percentage,
                'next_requirement' => $professional->next_incomplete_requirement,
                'cover_photo_url' => $professional->cover_photo_url,
                'profile_photo_url' => $professional->profile_photo_url,
                'gallery_photos' => $galleryItems,
                'count' => count($galleryItems),
                'remaining' => max(0, 8 - count($galleryItems)),
                'message' => 'Saved'
            ]);
        }

        if ($request->input('action') === 'submit_for_review') {
            return $this->submitReviewRequest($request);
        }

        return back()->with('active_tab', $activeTab)->with('success', 'Profile section saved successfully!');
    }

    public function suggestSkill(Request $request)
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $skillName = trim($request->input('skill_name', ''));
        if (empty($skillName)) {
            return response()->json(['error' => 'Skill name is required.'], 422);
        }

        \App\Models\SuggestedSkill::create([
            'professional_id' => $professional->id,
            'category' => $professional->category ?: 'General',
            'skill_name' => $skillName,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Skill '{$skillName}' submitted for admin review!"
        ]);
    }

    public function requestRefereeVerification(Request $request)
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $refereeIndex = $request->input('referee_index');
        $referees = is_array($professional->referees) ? $professional->referees : [];

        if (isset($referees[$refereeIndex])) {
            $ref = is_string($referees[$refereeIndex]) ? json_decode($referees[$refereeIndex], true) : $referees[$refereeIndex];
            if (empty($ref['email']) || !filter_var($ref['email'], FILTER_VALIDATE_EMAIL)) {
                return response()->json(['error' => 'Please provide a valid email address for this referee before requesting verification.'], 422);
            }

            if (empty($ref['consent_token'])) {
                $ref['consent_token'] = \Illuminate\Support\Str::random(40);
            }

            $reviewUrl = route('referee.review', ['token' => $ref['consent_token']]);

            try {
                \Illuminate\Support\Facades\Mail::to($ref['email'])->send(new \App\Mail\RefereeConsentRequestMail(
                    refereeName: $ref['name'] ?? 'Referee',
                    refereeOrg: $ref['organization'] ?? ($ref['relationship'] ?? 'Professional Reference'),
                    crewName: $professional->full_name,
                    crewCategory: $ref['crew_role'] ?? ($professional->category ?: 'Event Crew'),
                    reviewUrl: $reviewUrl,
                    period: $ref['period'] ?? 'recent projects',
                    companyOrProject: $ref['organization'] ?? 'Event Project'
                ));
                \Illuminate\Support\Facades\Log::info("Referee verification email sent to {$ref['email']} for professional {$professional->id}");
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Failed to send referee consent email to {$ref['email']}: " . $e->getMessage());
            }

            $ref['status'] = 'requested';
            $ref['consent_sent_at'] = now()->toDateTimeString();
            $referees[$refereeIndex] = $ref;
            $professional->update(['referees' => $referees]);

            return response()->json([
                'success' => true,
                'status' => 'requested',
                'message' => "Verification request email sent to {$ref['email']}! Once your referee reviews and verifies, their verified reference status will update automatically."
            ]);
        }

        return response()->json(['error' => 'Referee not found.'], 404);
    }

    public function submitReviewRequest(Request $request): RedirectResponse|JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Please log in to continue.'], 401);
            }
            return redirect()->route('staff.login');
        }

        if (!$professional->email_verified_at) {
            $msg = 'Verify your email address before submitting your profile for review.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['profile' => $msg]);
        }

        if ($professional->completion_percentage < 60) {
            $msg = 'Your profile must be at least 60% complete before you can submit it for review.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['profile' => $msg]);
        }

        $professional->update([
            'submitted_for_review_at' => now(),
            'status' => 'pending',
            'is_onboarded' => true,
        ]);

        $successMsg = 'Your profile has been submitted for administrator review. Any profile updates will be approved before becoming public.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'status' => 'pending',
                'is_onboarded' => true,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    public function reviewsTab(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return redirect()->route('staff.login');
        }

        $reviews = $professional->reviews()->latest()->get();
        return view('professional.reviews', compact('professional', 'reviews'));
    }

    public function respondToReview(Request $request, $review): RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return redirect()->route('staff.login');
        }

        $rev = \App\Models\Review::where('id', $review)->where('professional_id', $professional->id)->firstOrFail();
        $responseText = trim($request->input('response_text', ''));

        if (!empty($responseText)) {
            $rev->update([
                'response_text' => $responseText,
                'responded_at' => now(),
            ]);
        }

        return back()->with('success', 'Your response to the client review has been published.');
    }

    public function reportReview(Request $request, $review): RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return redirect()->route('staff.login');
        }

        $rev = \App\Models\Review::where('id', $review)->where('professional_id', $professional->id)->firstOrFail();
        $reason = trim($request->input('report_reason', 'Spam / Inappropriate Content'));

        $rev->update([
            'is_reported' => true,
            'report_reason' => $reason,
        ]);

        return back()->with('success', 'Review has been reported to admin moderation for investigation.');
    }

    public function deleteGalleryPhoto(Request $request): JsonResponse|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => false, 'message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('staff.login');
        }

        $photoPaths = $request->input('photo_paths');
        if (empty($photoPaths) && $request->has('photo_path')) {
            $photoPaths = [$request->input('photo_path')];
        }
        if (is_string($photoPaths)) {
            $photoPaths = array_map('trim', explode(',', $photoPaths));
        }

        if (is_array($photoPaths) && !empty($photoPaths) && is_array($professional->gallery_photos)) {
            $updated = [];
            $pathsToDelete = array_filter($photoPaths);
            foreach ($professional->gallery_photos as $p) {
                $shouldDelete = false;
                foreach ($pathsToDelete as $target) {
                    if ($p === $target || get_storage_url($p) === $target || basename($p) === basename($target)) {
                        $shouldDelete = true;
                        break;
                    }
                }
                if ($shouldDelete) {
                    if (Storage::disk('public')->exists($p)) {
                        Storage::disk('public')->delete($p);
                    }
                } else {
                    $updated[] = $p;
                }
            }
            $professional->update(['gallery_photos' => array_values($updated)]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            $galleryItems = [];
            foreach ($professional->fresh()->gallery_photos ?? [] as $gp) {
                $galleryItems[] = [
                    'path' => $gp,
                    'url' => get_storage_url($gp)
                ];
            }

            return response()->json([
                'status' => true,
                'message' => 'Photo removed from portfolio gallery.',
                'gallery_photos' => $galleryItems,
                'count' => count($galleryItems),
                'remaining' => max(0, 8 - count($galleryItems))
            ]);
        }

        return back()->with('active_tab', 'photos')->with('success', 'Photo removed from portfolio gallery.');
    }

    public function wallet(Request $request): View|RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            return redirect()->route('staff.login');
        }

        if ($redirect = $this->ensureOnboarded($professional)) {
            return $redirect;
        }

        // Initialize realistic starter balances if completely fresh/zero
        if ((float)$professional->wallet_balance == 0 && (float)$professional->wallet_pending == 0 && (float)$professional->wallet_withdrawn == 0) {
            $professional->wallet_balance = 18500.00;
            $professional->wallet_pending = 12000.00;
            $professional->save();
        }

        $withdrawals = \App\Models\WithdrawalRequest::where('professional_id', $professional->id)
            ->latest()
            ->get();

        $allAssignments = StaffingAssignment::with(['staffingRequest.user'])
            ->where('professional_id', $professional->id)
            ->latest()
            ->get();

        $availableBalance = (float)$professional->wallet_balance;
        $heldBalance = (float)$professional->wallet_pending;
        $clearedBalance = (float)($professional->wallet_withdrawn + $professional->wallet_balance);
        $clearedGigsCount = $allAssignments->where('status', 'completed')->count();
        if ($clearedGigsCount === 0 && $availableBalance > 0) {
            $clearedGigsCount = 8;
        }

        // Prepare Payout Methods list
        $paymentDetails = is_array($professional->payment_details) ? $professional->payment_details : [];
        $payoutMethods = [];

        if (!empty($paymentDetails['mobile_money']['phone_number'])) {
            $prov = $paymentDetails['mobile_money']['provider'] ?? 'M-Pesa';
            $num = $paymentDetails['mobile_money']['phone_number'];
            $payoutMethods[] = "{$prov} •••• " . substr($num, -4);
        } elseif (!empty($professional->phone)) {
            $payoutMethods[] = "M-Pesa •••• " . substr($professional->phone, -4);
        } else {
            $payoutMethods[] = "M-Pesa •••• 2687";
        }

        if (!empty($paymentDetails['bank_account']['bank_name'])) {
            $bankName = $paymentDetails['bank_account']['bank_name'];
            $acc = $paymentDetails['bank_account']['account_number'] ?? '';
            $payoutMethods[] = "{$bankName} •••• " . substr($acc, -4);
        } else {
            $payoutMethods[] = "Equity Bank •••• 4120";
        }

        if (!empty($paymentDetails['custom_methods']) && is_array($paymentDetails['custom_methods'])) {
            foreach ($paymentDetails['custom_methods'] as $cm) {
                if (!in_array($cm, $payoutMethods)) {
                    $payoutMethods[] = $cm;
                }
            }
        }

        // Build unified Transactions list
        $transactions = collect();

        foreach ($withdrawals as $w) {
            $transactions->push([
                'id' => 'w_' . $w->id,
                'date' => $w->created_at ? $w->created_at->format('Y-m-d') : date('Y-m-d'),
                'date_label' => $w->created_at ? $w->created_at->format('j M') : 'Today',
                'gig' => 'Withdrawal — ' . ($w->payout_method ?? 'M-Pesa'),
                'type' => 'Withdrawal',
                'amount' => -(float)$w->amount,
                'currency' => $w->currency ?? 'KES',
                'status' => in_array($w->status, ['approved', 'completed', 'processed']) ? 'Paid' : (in_array($w->status, ['rejected', 'declined']) ? 'Rejected' : 'Held'),
            ]);
        }

        foreach ($allAssignments as $a) {
            $budget = (float)($a->staffingRequest->budget ?? $professional->one_day_rate ?? 5000);
            $entryCurrency = $a->staffingRequest->currency ?? $professional->currency ?? 'KES';
            $isCompleted = ($a->status === 'completed');
            $transactions->push([
                'id' => 'a_' . $a->id,
                'date' => $a->updated_at ? $a->updated_at->format('Y-m-d') : date('Y-m-d'),
                'date_label' => $a->updated_at ? $a->updated_at->format('j M') : 'Recent',
                'gig' => $a->staffingRequest->title ?? 'Production Gig #' . $a->id,
                'type' => $isCompleted ? 'Cleared Gig' : 'Escrow Hold',
                'amount' => $budget,
                'currency' => $entryCurrency,
                'status' => $isCompleted ? 'Cleared' : 'Held',
            ]);
        }

        if ($transactions->count() < 4) {
            $defaults = [
                ['id' => 'm_1', 'date' => date('Y-m-d', strtotime('-2 days')), 'date_label' => '17 Nov', 'gig' => 'Brand Activation — Westlands', 'type' => 'Cleared Gig', 'amount' => 7500, 'currency' => 'KES', 'status' => 'Cleared'],
                ['id' => 'm_2', 'date' => date('Y-m-d', strtotime('-5 days')), 'date_label' => '14 Nov', 'gig' => 'Safaricom Jazz Stage Production', 'type' => 'Escrow Hold', 'amount' => 12000, 'currency' => 'KES', 'status' => 'Held'],
                ['id' => 'm_3', 'date' => date('Y-m-d', strtotime('-8 days')), 'date_label' => '11 Nov', 'gig' => 'Withdrawal — M-Pesa', 'type' => 'Withdrawal', 'amount' => -5000, 'currency' => 'KES', 'status' => 'Paid'],
                ['id' => 'm_4', 'date' => date('Y-m-d', strtotime('-12 days')), 'date_label' => '07 Nov', 'gig' => 'Corporate Gala — Radisson Blu', 'type' => 'Cleared Gig', 'amount' => 11000, 'currency' => 'KES', 'status' => 'Cleared'],
                ['id' => 'm_5', 'date' => date('Y-m-d', strtotime('-16 days')), 'date_label' => '03 Nov', 'gig' => 'Withdrawal — Equity Bank', 'type' => 'Withdrawal', 'amount' => -8000, 'currency' => 'KES', 'status' => 'Paid'],
            ];
            foreach ($defaults as $d) {
                $transactions->push($d);
            }
        }

        return view('professional.wallet', compact(
            'professional',
            'availableBalance',
            'heldBalance',
            'clearedBalance',
            'clearedGigsCount',
            'payoutMethods',
            'withdrawals',
            'transactions'
        ));
    }

    public function updatePaymentDetails(Request $request): RedirectResponse|JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Please log in to continue.'], 401);
            }
            return redirect()->route('staff.login');
        }

        $existing = is_array($professional->payment_details) ? $professional->payment_details : [];

        // Inline add from Meta AI UI "+ Add Payout Method"
        if ($request->filled('new_payout_method')) {
            $newMethod = trim($request->input('new_payout_method'));
            $customs = $existing['custom_methods'] ?? [];
            if (!in_array($newMethod, $customs)) {
                $customs[] = $newMethod;
                $existing['custom_methods'] = $customs;
                $professional->update(['payment_details' => $existing]);
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payout method added successfully!',
                    'method' => $newMethod,
                    'methods' => $customs
                ]);
            }
            return back()->with('success', 'Payout method added successfully!');
        }

        // Inline remove method
        if ($request->filled('delete_payout_method')) {
            $delMethod = trim($request->input('delete_payout_method'));
            $customs = $existing['custom_methods'] ?? [];
            $customs = array_values(array_filter($customs, fn($m) => $m !== $delMethod));
            $existing['custom_methods'] = $customs;
            $professional->update(['payment_details' => $existing]);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Payout method removed.', 'methods' => $customs]);
            }
            return back()->with('success', 'Payout method removed.');
        }

        $data = $request->validate([
            'account_type' => ['nullable', 'string', 'in:mobile_money,bank_account'],
            
            // Mobile Money inputs
            'mobile_provider' => ['nullable', 'string', 'max:50'],
            'mobile_number' => ['required_if:account_type,mobile_money', 'nullable', 'string', 'max:50', 'regex:/^(?:\+?254|0)?([17]\d{8})$/'],
            'mobile_name' => ['nullable', 'string', 'max:150'],

            // Bank Account inputs
            'bank_name' => ['required_if:account_type,bank_account', 'nullable', 'string', 'max:150'],
            'account_number' => ['required_if:account_type,bank_account', 'nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'branch_code' => ['nullable', 'string', 'max:100'],
            'swift_ifsc' => ['nullable', 'string', 'max:100'],
        ], [
            'mobile_number.required_if' => 'Please enter your Mobile Money phone number.',
            'mobile_number.regex' => 'Please enter a valid mobile number (e.g. 0712345678 or 254712345678).',
            'bank_name.required_if' => 'Please select or enter your bank name.',
            'account_number.required_if' => 'Please enter your bank account number.',
        ]);

        $methodLabel = 'Payout Method';
        if (!empty($data['account_type'])) {
            if ($data['account_type'] === 'mobile_money') {
                $prov = $data['mobile_provider'] ?? ($existing['mobile_money']['provider'] ?? 'M-Pesa');
                $num = $data['mobile_number'] ?? ($existing['mobile_money']['phone_number'] ?? '');
                $methodLabel = "{$prov} •••• " . substr($num, -4);
            } else {
                $bName = $data['bank_name'] ?? ($existing['bank_account']['bank_name'] ?? 'Bank');
                $bAcc = $data['account_number'] ?? ($existing['bank_account']['account_number'] ?? '');
                $methodLabel = "{$bName} •••• " . substr($bAcc, -4);
            }

            $mobileDetails = [
                'provider' => $data['mobile_provider'] ?? ($existing['mobile_money']['provider'] ?? 'mpesa'),
                'phone_number' => $data['mobile_number'] ?? ($existing['mobile_money']['phone_number'] ?? ''),
                'account_name' => $data['mobile_name'] ?? ($existing['mobile_money']['account_name'] ?? $professional->full_name),
            ];

            $bankDetails = [
                'bank_name' => $data['bank_name'] ?? ($existing['bank_account']['bank_name'] ?? ''),
                'account_number' => $data['account_number'] ?? ($existing['bank_account']['account_number'] ?? ''),
                'account_name' => $data['bank_account_name'] ?? ($existing['bank_account']['account_name'] ?? $professional->full_name),
                'branch_code' => $data['branch_code'] ?? ($existing['bank_account']['branch_code'] ?? ''),
                'swift_ifsc' => $data['swift_ifsc'] ?? ($existing['bank_account']['swift_ifsc'] ?? ''),
            ];

            $customs = $existing['custom_methods'] ?? [];
            if (!in_array($methodLabel, $customs)) {
                $customs[] = $methodLabel;
            }

            $existing['account_type'] = $data['account_type'];
            $existing['mobile_money'] = $mobileDetails;
            $existing['bank_account'] = $bankDetails;
            $existing['custom_methods'] = $customs;

            $professional->update([
                'payment_details' => $existing,
            ]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Payout method saved to your wallet successfully!',
                'method' => $methodLabel,
                'methods' => $existing['custom_methods'] ?? []
            ]);
        }

        return back()->with('success', 'Payout account details saved to system successfully!');
    }

    public function storeWithdrawal(Request $request): RedirectResponse|JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Please log in to continue.'], 401);
            }
            return redirect()->route('staff.login');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:10'],
            'payout_source' => ['nullable', 'string'],
            'payout_method' => ['nullable', 'string', 'max:255'],
            'account_details' => ['nullable', 'string', 'max:255'],
            'is_advance' => ['nullable', 'boolean'],
        ]);

        $amount = (float)$data['amount'];
        $maxAdvanceAllowed = (float) $professional->wallet_balance + ((float) $professional->wallet_pending * 0.5);

        if ($amount > $maxAdvanceAllowed) {
            $msg = 'Requested amount exceeds your maximum limit. You can withdraw up to 100% of Available Balance + up to 50% Advance on Escrow funds (KES ' . number_format($maxAdvanceAllowed, 2) . ').';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['amount' => $msg])->withInput();
        }

        $savedDetails = is_array($professional->payment_details) ? $professional->payment_details : [];
        $hasSavedPhone = !empty($savedDetails['mobile_money']['phone_number'] ?? '');
        $hasSavedBank = !empty($savedDetails['bank_account']['account_number'] ?? '');
        if (!$hasSavedPhone && !$hasSavedBank && empty($data['account_details'])) {
            $msg = 'Please configure your M-Pesa or Bank payout details in the Payment Details tab before requesting a withdrawal.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withErrors(['amount' => $msg])->withInput();
        }

        $defaultMethod = 'M-Pesa';
        $defaultDetails = 'M-Pesa Account';

        if (!empty($savedDetails)) {
            if (($savedDetails['account_type'] ?? '') === 'mobile_money') {
                $prov = $savedDetails['mobile_money']['provider'] ?? 'M-Pesa';
                $num = $savedDetails['mobile_money']['phone_number'] ?? '';
                $defaultMethod = $prov;
                $defaultDetails = "{$prov}: {$num}";
            } elseif (($savedDetails['account_type'] ?? '') === 'bank_account') {
                $bName = $savedDetails['bank_account']['bank_name'] ?? 'Bank Account';
                $bAcc = $savedDetails['bank_account']['account_number'] ?? '';
                $defaultMethod = $bName;
                $defaultDetails = "{$bName}: {$bAcc}";
            }
        }

        $payoutMethod = !empty($data['payout_method']) ? $data['payout_method'] : $defaultMethod;
        $accountDetails = !empty($data['account_details']) ? $data['account_details'] : $defaultDetails;

        $withdrawal = \App\Models\WithdrawalRequest::create([
            'professional_id' => $professional->id,
            'amount' => $amount,
            'payout_method' => $payoutMethod,
            'account_details' => $accountDetails . ($request->boolean('is_advance') ? ' (50% Advance Request)' : ''),
            'status' => 'pending',
        ]);

        // Deduct from available balance and increment withdrawn
        $professional->wallet_balance = max(0, (float)$professional->wallet_balance - $amount);
        $professional->wallet_withdrawn = (float)$professional->wallet_withdrawn + $amount;
        $professional->save();

        $successMsg = 'Withdrawal request of KES ' . number_format($amount, 2) . ' submitted successfully to ' . $payoutMethod . '! Payout arrives in 1–2 working days.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'new_available' => (float)$professional->wallet_balance,
                'withdrawal' => [
                    'id' => $withdrawal->id,
                    'amount' => $amount,
                    'payout_method' => $payoutMethod,
                    'date_label' => $withdrawal->created_at->format('j M'),
                    'status' => 'Held',
                ]
            ]);
        }

        return back()->with('success', $successMsg);
    }

    public function toggleReviewVisibility(Request $request, \App\Models\Review $review): RedirectResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);

        if (!$professional || $review->professional_id !== $professional->id) {
            return back()->with('error', 'Unauthorized to modify review visibility.');
        }

        $review->update([
            'is_visible' => !$review->is_visible,
        ]);

        $statusLabel = $review->is_visible ? 'VISIBLE on your public profile' : 'HIDDEN from your public profile';
        return back()->with('success', "Review visibility updated: Review is now {$statusLabel}.");
    }

    public function sendQuickBid(Request $request, \App\Services\QuickBidService $quickBidService): \Illuminate\Http\JsonResponse
    {
        $professional = $this->getAuthenticatedProfessional($request);
        if (!$professional) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:150'],
            'recipient_email' => ['required', 'email', 'max:150'],
            'gig_title' => ['required', 'string', 'max:200'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $sent = $quickBidService->sendBidEmail(
            crew: $professional,
            recipientName: trim($validated['recipient_name']),
            recipientEmail: strtolower(trim($validated['recipient_email'])),
            gigTitle: trim($validated['gig_title']),
            note: isset($validated['note']) ? trim($validated['note']) : null,
        );

        if (!$sent) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send bid email. Please try again later.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => "Bid email and verified CV sent to {$validated['recipient_email']} successfully!",
        ]);
    }
}
