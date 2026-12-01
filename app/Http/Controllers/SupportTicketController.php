<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    private function getAuthenticatedUser(): ?\App\Models\User
    {
        if ($user = Auth::user()) {
            return $user;
        }

        if ($profId = session('professional_id')) {
            $prof = \App\Models\Professional::find($profId);
            if ($prof) {
                $user = \App\Models\User::where('email', $prof->email)->first();
                if (!$user) {
                    $user = \App\Models\User::create([
                        'name' => $prof->full_name,
                        'email' => $prof->email,
                        'password' => $prof->password ?? Hash::make(Str::random(64)),
                        'role' => 'professional',
                        'email_verified_at' => $prof->email_verified_at,
                    ]);
                }
                Auth::login($user);
                return $user;
            }
        }

        return null;
    }

    public function index(): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser();
        if ($profId = session('professional_id')) {
            $prof = \App\Models\Professional::find($profId);
            $isComplete = $prof && ($prof->is_onboarded || !is_null($prof->submitted_for_review_at) || $prof->completion_percentage >= 60);
            if ($prof && !$isComplete) {
                return redirect()->route('professional.profile')->with('warning', 'Please complete your profile sections before accessing Support Desk.');
            }
        }

        $tickets = $user ? SupportTicket::where('user_id', $user->id)->latest()->get() : collect([]);

        return view('professional.support', compact('user', 'tickets'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            abort(403);
        }

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:100'],
            'priority' => ['nullable', 'string', 'in:low,medium,high,urgent,Low,Medium,High,Urgent'],
            'description' => ['required_without:message', 'nullable', 'string', 'max:3000'],
            'message' => ['required_without:description', 'nullable', 'string', 'max:3000'],
        ], [
            'description.required_without' => 'Please provide a description of your issue or question.',
            'message.required_without' => 'Please provide a description of your issue or question.',
        ]);

        $description = !empty($data['description']) ? $data['description'] : ($data['message'] ?? '');
        $priority = !empty($data['priority']) ? strtolower($data['priority']) : 'medium';

        $ticket = SupportTicket::create([
            'ticket_number' => 'TCK-' . strtoupper(uniqid()),
            'user_id' => $user->id,
            'subject' => $data['subject'],
            'category' => strtolower($data['category']),
            'priority' => $priority,
            'status' => 'open',
            'description' => $description,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => ($data['category'] === 'complaint' ? 'Complaint' : 'Support ticket') . ' submitted! Operations team will respond shortly.',
                'ticket' => $ticket,
            ]);
        }

        return back()->with('success', 'Support ticket submitted! Operations team will respond shortly.');
    }
}
