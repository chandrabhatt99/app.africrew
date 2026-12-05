<?php

namespace App\Http\Controllers;

use App\Models\StaffingAssignment;
use App\Models\StaffingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

use App\Models\User;
use App\Services\EmailNotificationService;
use App\Services\SmsNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class StaffingRequestController extends Controller
{
    public function create(Request $request)
    {
        $loggedProfId = session('professional_id');
        $currentUser = auth()->user();
        if (!$loggedProfId && $currentUser && ($currentUser->role === 'professional' || !in_array($currentUser->role, ['client', 'admin']))) {
            $loggedProfId = \App\Models\Professional::where('email', $currentUser->email)->value('id');
        }

        $idsParam = $request->query('requested_professional_ids') ?? $request->query('ids') ?? $request->query('staff_id') ?? $request->query('professional_id') ?? $request->query('crew');
        $requestedProfessionals = collect();

        if ($idsParam) {
            $idsArray = is_array($idsParam) ? $idsParam : explode(',', $idsParam);
            $idsArray = array_filter(array_map('trim', $idsArray));
            
            // Prevent logged-in crew from hiring themselves
            if ($loggedProfId) {
                $hadSelf = in_array($loggedProfId, $idsArray);
                $idsArray = array_values(array_diff($idsArray, [$loggedProfId]));

                if ($hadSelf && empty($idsArray)) {
                    $selfProf = \App\Models\Professional::find($loggedProfId);
                    return redirect()->route('crew.show', $selfProf ?? $loggedProfId)
                        ->with('error', 'You cannot hire yourself for a staffing request.');
                }
            }

            if (!empty($idsArray)) {
                $requestedProfessionals = \App\Models\Professional::where('status', 'approved')
                    ->whereIn('id', $idsArray)
                    ->get();
            }
        }

        $requestedProfessional = $requestedProfessionals->first();
        if (!$requestedProfessional) {
            $fallbackQuery = \App\Models\Professional::where('status', 'approved');
            if ($loggedProfId) {
                $fallbackQuery->where('id', '!=', $loggedProfId);
            }
            $requestedProfessional = $fallbackQuery->first();
        }

        $categories = \App\Models\Category::where('is_active', true)->get();

        return view('hire-staff', compact('requestedProfessional', 'requestedProfessionals', 'categories'));
    }

    public function createForProfessional(\App\Models\Professional $professional)
    {
        $loggedProfId = session('professional_id');
        $currentUser = auth()->user();
        if (!$loggedProfId && $currentUser && ($currentUser->role === 'professional' || !in_array($currentUser->role, ['client', 'admin']))) {
            $loggedProfId = \App\Models\Professional::where('email', $currentUser->email)->value('id');
        }

        if (($loggedProfId && $loggedProfId == $professional->id) || ($currentUser && strtolower(trim($currentUser->email)) === strtolower(trim($professional->email)))) {
            return redirect()->route('crew.show', $professional)->with('error', 'You cannot hire yourself for a staffing request.');
        }

        $categories = \App\Models\Category::where('is_active', true)->get();
        $requestedProfessionals = collect([$professional]);

        return view('hire-staff', [
            'requestedProfessional' => $professional,
            'requestedProfessionals' => $requestedProfessionals,
            'categories' => $categories
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$request->filled('event_date') && $request->filled('event_from_date')) {
            $fromRaw = trim((string) $request->input('event_from_date'));
            $toRaw = trim((string) $request->input('event_to_date', $fromRaw));
            $request->merge([
                'event_date' => ($toRaw && $toRaw !== $fromRaw) ? ($fromRaw . ' - ' . $toRaw) : $fromRaw,
            ]);
        }

        // Pre-normalize event_date if passed as range string e.g. "18 Oct 2026 - 20 Oct 2026 (3 Days)"
        if ($request->filled('event_date')) {
            $rawDate = (string) $request->input('event_date');
            $cleanDate = trim(preg_replace('/\s*\(.*?\)/', '', $rawDate));
            if (str_contains($cleanDate, ' - ')) {
                $parts = explode(' - ', $cleanDate, 2);
                $start = strtotime(trim($parts[0]));
                $end = isset($parts[1]) ? strtotime(trim($parts[1])) : false;
                if ($start && $end) {
                    $startDate = date('Y-m-d', $start);
                    $endDate = date('Y-m-d', $end);
                    $dates = [];

                    for ($date = $start; $date <= $end; $date = strtotime('+1 day', $date)) {
                        $dates[] = date('Y-m-d', $date);
                    }

                    if (!$dates) {
                        $dates = [$startDate, $endDate];
                    }

                    $request->merge([
                        'event_date' => $startDate,
                        'dates' => $dates,
                    ]);
                }
            } elseif (preg_match('/^\d{1,2}\s+[A-Za-z]{3}\s+\d{4}(?:,\s*\d{1,2}\s+[A-Za-z]{3}\s+\d{4})+$/', $cleanDate)) {
                $selectedDates = [];
                foreach (explode(',', $cleanDate) as $date) {
                    $time = strtotime(trim($date));
                    if ($time) {
                        $selectedDates[] = date('Y-m-d', $time);
                    }
                }

                $selectedDates = array_values(array_unique($selectedDates));
                if ($selectedDates) {
                    $request->merge([
                        'event_date' => $selectedDates[0],
                        'dates' => $selectedDates,
                    ]);
                }
            } else {
                $time = strtotime(trim($cleanDate));
                if ($time) {
                    $request->merge([
                        'event_date' => date('Y-m-d', $time),
                    ]);
                }
            }
        }

        if (Auth::check()) {
            $user = Auth::user();
            $request->merge([
                'full_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: $request->input('phone'),
            ]);
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'event_name' => ['required', 'string', 'max:200'],
            'event_type' => ['nullable', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'staff_count' => ['required', 'integer', 'min:1', 'max:10000'],
            'event_date' => ['required', 'date', 'after:today'],
            'dates' => ['nullable', 'array'],
            'dates.*' => ['date', 'after_or_equal:event_date'],
            'shift_duration' => ['nullable', 'string'],
            'start_time' => ['nullable', 'string'],
            'end_time' => ['nullable', 'string'],
            'location' => ['required', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'rate_type' => ['nullable', 'string', 'in:fixed,negotiable'],
            'currency' => ['nullable', 'string', 'in:USD,KES'],
            'attachment' => ['nullable', 'file', 'max:10240'],
            'password' => [Auth::check() ? 'nullable' : 'required', 'string', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed'],
            'requested_professional_id' => ['nullable'],
            'requested_professional_ids' => ['nullable'],
        ]);

        $data['start_time'] = $data['start_time'] ?? '09:00';
        $data['end_time'] = $data['end_time'] ?? '17:00';

        if ($request->hasFile('attachment')) {
            $data['attachment'] = $request->file('attachment')->store('staffing-requests', 'public');
        }

        // Collect professional IDs (array or single)
        $profIds = [];
        if (!empty($data['requested_professional_ids'])) {
            $profIds = is_array($data['requested_professional_ids']) 
                ? $data['requested_professional_ids'] 
                : explode(',', $data['requested_professional_ids']);
        } elseif (!empty($data['requested_professional_id'])) {
            $profIds = [$data['requested_professional_id']];
        }
        $profIds = array_unique(array_filter(array_map('trim', $profIds)));

        // Security check: Crew members cannot hire themselves
        $loggedProfId = session('professional_id');
        $currentUser = auth()->user();
        if (!$loggedProfId && $currentUser && ($currentUser->role === 'professional' || !in_array($currentUser->role, ['client', 'admin']))) {
            $loggedProfId = \App\Models\Professional::where('email', $currentUser->email)->value('id');
        }
        $submittedEmail = strtolower(trim($data['email']));
        $currentUserEmail = $currentUser ? strtolower(trim($currentUser->email)) : null;

        if (!empty($profIds)) {
            foreach ($profIds as $checkId) {
                $targetProf = \App\Models\Professional::find($checkId);
                if ($targetProf) {
                    $targetEmail = strtolower(trim($targetProf->email));
                    if (($loggedProfId && $loggedProfId == $targetProf->id) ||
                        ($submittedEmail && $submittedEmail === $targetEmail) ||
                        ($currentUserEmail && $currentUserEmail === $targetEmail)) {
                        return back()->withInput()->with('error', 'You cannot hire yourself for an event staffing request.');
                    }
                }
            }
        }

        unset($data['requested_professional_id'], $data['requested_professional_ids']);
        $password = $data['password'] ?? null;
        unset($data['password'], $data['password_confirmation']);

        // Client Account registration & login
        if (Auth::check()) {
            $data['user_id'] = Auth::id();
        } else {
            $user = User::where('email', $data['email'])->first();
            if (!$user) {
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'company_name' => $data['company_name'] ?? null,
                    'password' => Hash::make($password),
                    'role' => 'client',
                ]);
                EmailNotificationService::sendClientWelcome($user);
                SmsNotificationService::sendClientRegistrationWelcome($user);
            }
            Auth::login($user);
            $data['user_id'] = $user->id;
        }

        // If multiple professionals selected, adjust staff_count if less than selection count
        if (count($profIds) > 1 && $data['staff_count'] < count($profIds)) {
            $data['staff_count'] = count($profIds);
        }

        $staffingRequest = StaffingRequest::create($data);

        // Send Booking Request Sent notification to Client
        EmailNotificationService::sendBookingRequestSentToClient($staffingRequest);

        if (!empty($profIds)) {
            $staffingRequest->update(['status' => 'assigned']);

            foreach ($profIds as $profId) {
                $prof = \App\Models\Professional::find($profId);
                if (!$prof) continue;

                StaffingAssignment::create([
                    'staffing_request_id' => $staffingRequest->id,
                    'professional_id' => $prof->id,
                    'status' => 'assigned',
                    'notes' => 'Direct client booking request submitted via crew profile / multi-team basket.',
                ]);

                $perCrewBudget = count($profIds) > 1 
                    ? round(($staffingRequest->budget ?: 3500) / count($profIds), 2)
                    : ($staffingRequest->budget ?: (($staffingRequest->currency === 'KES') ? ($prof->full_day_rate ?: 3500) : 100));

                $proposal = \App\Models\Proposal::create([
                    'staffing_request_id' => $staffingRequest->id,
                    'professional_id' => $prof->id,
                    'custom_quote_amount' => $perCrewBudget,
                    'travel_fee' => 0,
                    'status' => 'pending',
                    'notes' => "Initial " . ($staffingRequest->rate_type === 'negotiable' ? 'Negotiable Price' : 'Fixed Price') . " Booking Request from " . $staffingRequest->full_name,
                ]);

                $receiverId = User::where('email', $prof->email)->first()?->id ?? User::where('is_admin', true)->first()?->id;

                $msgObj = \App\Models\Message::create([
                    'sender_id' => $staffingRequest->user_id,
                    'receiver_id' => $receiverId,
                    'staffing_request_id' => $staffingRequest->id,
                    'proposal_id' => $proposal->id,
                    'message' => "👋 Hi {$prof->full_name}! Client {$staffingRequest->full_name} submitted a booking request for '{$staffingRequest->event_name}' with an offered " . ($staffingRequest->rate_type === 'negotiable' ? 'Negotiable Price' : 'Fixed Rate') . " of {$staffingRequest->currency} " . number_format($perCrewBudget, 2) . ". Let's discuss details and finalize pricing!",
                    'negotiated_price' => $perCrewBudget,
                    'negotiation_status' => 'proposed',
                    'price_breakdown' => [
                        'base_rate' => $perCrewBudget,
                        'rate_type' => $staffingRequest->rate_type ?? 'negotiable',
                        'currency' => $staffingRequest->currency ?? 'KES',
                    ],
                ]);

                try {
                    event(new \App\Events\NewMessageSent($msgObj));
                } catch (\Throwable $e) {}

                // Send email & SMS notifications to Crew Member
                EmailNotificationService::sendBookingRequestToCrew($prof, $staffingRequest);
                EmailNotificationService::sendCrewBooked($prof, $staffingRequest);
                SmsNotificationService::sendNewBookingToCrew($prof, $staffingRequest);
            }

            // Send confirmation & contract signing email & SMS to Client
            EmailNotificationService::sendCrewConfirmedToClient($staffingRequest);
            SmsNotificationService::sendBookingConfirmedToClient($staffingRequest);
        }

        return redirect()->route('client.dashboard')->with('success', 'Your staffing request and client portal account have been created successfully!');
    }

    public function success(): View
    {
        return view('hire-success');
    }
}
