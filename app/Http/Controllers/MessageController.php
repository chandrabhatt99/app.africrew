<?php

namespace App\Http\Controllers;

use App\Events\NegotiationStatusUpdated;
use App\Events\NewMessageSent;
use App\Models\Message;
use App\Models\Professional;
use App\Models\Proposal;
use App\Models\StaffingAssignment;
use App\Models\StaffingRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MessageController extends Controller
{
    private function getAuthenticatedUser(Request $request): ?User
    {
        if ($user = Auth::user()) {
            return $user;
        }

        if ($profId = $request->session()->get('professional_id')) {
            $prof = Professional::find($profId);
            if ($prof) {
                $user = User::where('email', $prof->email)->first();
                if (!$user) {
                    $user = User::create([
                        'name' => $prof->full_name,
                        'email' => $prof->email,
                        'password' => $prof->password ?? Hash::make(Str::random(64)),
                        'role' => 'professional',
                    ]);
                }
                Auth::login($user);
                return $user;
            }
        }

        if ($clientId = $request->session()->get('client_id')) {
            $client = User::find($clientId);
            if ($client) {
                Auth::login($client);
                return $client;
            }
        }

        return null;
    }

    public function index(Request $request): View|RedirectResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return redirect()->route('staff.login');
        }

        $prof = null;
        if ($profId = session('professional_id')) {
            $prof = Professional::find($profId);
            $isComplete = $prof && ($prof->is_onboarded || !is_null($prof->submitted_for_review_at) || $prof->completion_percentage >= 60);
            if ($prof && !$isComplete) {
                return redirect()->route('professional.profile')->with('warning', 'Please complete your profile sections before accessing Connect.');
            }
        } else {
            $prof = Professional::where('email', $user->email)->first();
        }

        // Fetch proposals / staffing requests involving this user/professional
        $proposals = collect([]);
        if ($prof) {
            $proposals = Proposal::where('professional_id', $prof->id)
                ->with(['staffingRequest.user', 'professional'])
                ->latest()
                ->get();
        } else {
            $proposals = Proposal::whereHas('staffingRequest', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->with(['staffingRequest.user', 'professional'])->latest()->get();
        }

        $conversationsMap = [];

        // Build conversation threads from proposals
        foreach ($proposals as $prop) {
            $req = $prop->staffingRequest;
            if (!$req) continue;

            $threadKey = 'req_' . $req->id;
            $counterpartName = 'Client';
            $counterpartRole = 'Client';
            $counterpartUserId = null;
            $counterpartPhone = $req->phone_number ?: ($req->user?->phone ?: '919924424746');
            $counterpartPhoto = null;

            if ($prof) {
                // Crew user: counterpart is Client
                $counterpartName = $req->user?->name ?: ($req->full_name ?: 'Event Client');
                $counterpartRole = 'Client';
                $counterpartUserId = $req->user_id;
                $counterpartPhoto = null;
            } else {
                // Client user: counterpart is Crew
                $counterpartName = $prop->professional?->full_name ?: 'Crew Member';
                $counterpartRole = 'Crew';
                $cpUser = User::where('email', $prop->professional?->email)->first();
                $counterpartUserId = $cpUser?->id;
                $counterpartPhone = $prop->professional?->phone ?: '919924424746';
                $counterpartPhoto = $prop->professional?->profile_photo;
            }

            $lastMsg = Message::where('staffing_request_id', $req->id)->latest()->first();

            $unreadCount = Message::where('staffing_request_id', $req->id)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();

            $conversationsMap[$threadKey] = [
                'id' => $threadKey,
                'staffing_request_id' => $req->id,
                'proposal' => $prop,
                'title' => $req->event_name ?: ($req->title ?: "Order #{$req->id}"),
                'counterpart_name' => $counterpartName,
                'counterpart_role' => $counterpartRole,
                'counterpart_user_id' => $counterpartUserId,
                'counterpart_phone' => $counterpartPhone,
                'counterpart_photo' => $counterpartPhoto,
                'last_message' => $lastMsg?->message ?: '[unsupported]',
                'last_message_at' => $lastMsg?->created_at ?: $prop->created_at,
                'status' => $prop->status,
                'counter_amount' => $prop->counter_amount > 0 ? $prop->counter_amount : (($prop->custom_quote_amount ?: 0) + ($prop->travel_fee ?: 0)),
                'unread_count' => $unreadCount,
            ];
        }

        // Build conversation threads from direct messages
        $allUserMessages = Message::where(function ($q) use ($user) {
            $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
        })->orderBy('created_at', 'desc')->get();

        foreach ($allUserMessages as $msg) {
            if ($msg->staffing_request_id) {
                $threadKey = 'req_' . $msg->staffing_request_id;
                if (!isset($conversationsMap[$threadKey])) {
                    $req = StaffingRequest::find($msg->staffing_request_id);
                    if ($req) {
                        $otherUserId = ($msg->sender_id === $user->id) ? $msg->receiver_id : $msg->sender_id;
                        $otherUser = User::find($otherUserId);
                        $conversationsMap[$threadKey] = [
                            'id' => $threadKey,
                            'staffing_request_id' => $req->id,
                            'proposal' => Proposal::where('staffing_request_id', $req->id)->first(),
                            'title' => $req->event_name ?: "Order #{$req->id}",
                            'counterpart_name' => $otherUser?->name ?: ($prof ? 'Client' : 'Crew Member'),
                            'counterpart_role' => $otherUser?->is_admin ? 'Support' : ($prof ? 'Client' : 'Crew'),
                            'counterpart_user_id' => $otherUserId,
                            'counterpart_phone' => $otherUser?->phone ?: '919924424746',
                            'counterpart_photo' => null,
                            'last_message' => $msg->message ?: '[unsupported]',
                            'last_message_at' => $msg->created_at,
                            'status' => $req->status,
                            'counter_amount' => $req->budget,
                            'unread_count' => Message::where('staffing_request_id', $req->id)->where('receiver_id', $user->id)->where('is_read', false)->count(),
                        ];
                    }
                }
            } else {
                $otherUserId = ($msg->sender_id === $user->id) ? $msg->receiver_id : $msg->sender_id;
                if ($otherUserId) {
                    $threadKey = 'user_' . $otherUserId;
                    if (!isset($conversationsMap[$threadKey])) {
                        $otherUser = User::find($otherUserId);
                        $conversationsMap[$threadKey] = [
                            'id' => $threadKey,
                            'staffing_request_id' => null,
                            'proposal' => null,
                            'title' => $otherUser?->name ?: 'Direct Chat',
                            'counterpart_name' => $otherUser?->name ?: 'Direct Contact',
                            'counterpart_role' => $otherUser?->is_admin ? 'Support Desk' : 'Contact',
                            'counterpart_user_id' => $otherUserId,
                            'counterpart_phone' => $otherUser?->phone ?: '919924424746',
                            'counterpart_photo' => null,
                            'last_message' => $msg->message ?: '[unsupported]',
                            'last_message_at' => $msg->created_at,
                            'status' => 'direct',
                            'counter_amount' => null,
                            'unread_count' => Message::where('sender_id', $otherUserId)->where('receiver_id', $user->id)->where('is_read', false)->count(),
                        ];
                    }
                }
            }
        }

        $conversations = collect(array_values($conversationsMap))->sortByDesc('last_message_at')->values();

        // Check if a specific thread or user or request is explicitly requested
        $selectedRequestId = $request->query('request_id');
        $selectedThreadId = $request->query('thread');
        $selectedUserId = $request->query('user_id');

        if (!$selectedThreadId && $selectedUserId) {
            $selectedThreadId = 'user_' . $selectedUserId;
        } elseif (!$selectedThreadId && $selectedRequestId) {
            $selectedThreadId = 'req_' . $selectedRequestId;
        }

        // Dynamically instantiate conversation entry if explicitly requested but not yet in history
        if ($selectedThreadId && !isset($conversationsMap[$selectedThreadId])) {
            if (str_starts_with($selectedThreadId, 'user_')) {
                $targetUid = (int) substr($selectedThreadId, 5);
                $targetUser = User::find($targetUid);
                if ($targetUser) {
                    $targetProf = Professional::where('email', $targetUser->email)->first();
                    $newConv = [
                        'id' => $selectedThreadId,
                        'staffing_request_id' => null,
                        'proposal' => null,
                        'title' => $targetProf?->full_name ?: ($targetUser->name ?: 'Direct Chat'),
                        'counterpart_name' => $targetProf?->full_name ?: ($targetUser->name ?: 'Direct Contact'),
                        'counterpart_role' => $targetProf ? $targetProf->category : ($targetUser->is_admin ? 'Support Desk' : ucfirst($targetUser->role)),
                        'counterpart_user_id' => $targetUser->id,
                        'counterpart_phone' => $targetProf?->phone ?: ($targetUser->phone ?: '919924424746'),
                        'counterpart_photo' => $targetProf?->profile_photo,
                        'last_message' => 'Start a conversation',
                        'last_message_at' => now(),
                        'status' => 'direct',
                        'counter_amount' => null,
                        'unread_count' => 0,
                    ];
                    $conversationsMap[$selectedThreadId] = $newConv;
                    $conversations->prepend($newConv);
                }
            } elseif (str_starts_with($selectedThreadId, 'req_')) {
                $targetRid = (int) substr($selectedThreadId, 4);
                $targetReq = StaffingRequest::with(['user'])->find($targetRid);
                if ($targetReq) {
                    $newConv = [
                        'id' => $selectedThreadId,
                        'staffing_request_id' => $targetReq->id,
                        'proposal' => Proposal::where('staffing_request_id', $targetReq->id)->first(),
                        'title' => $targetReq->event_name ?: "Order #{$targetReq->id}",
                        'counterpart_name' => $targetReq->user?->name ?: ($targetReq->full_name ?: 'Event Client'),
                        'counterpart_role' => 'Client',
                        'counterpart_user_id' => $targetReq->user_id,
                        'counterpart_phone' => $targetReq->phone_number ?: ($targetReq->user?->phone ?: '919924424746'),
                        'counterpart_photo' => null,
                        'last_message' => 'Start event coordination',
                        'last_message_at' => now(),
                        'status' => $targetReq->status,
                        'counter_amount' => $targetReq->budget,
                        'unread_count' => 0,
                    ];
                    $conversationsMap[$selectedThreadId] = $newConv;
                    $conversations->prepend($newConv);
                }
            }
        }

        $activeConversation = null;
        if ($selectedThreadId) {
            $activeConversation = $conversations->firstWhere('id', $selectedThreadId);
        } elseif ($selectedRequestId) {
            $activeConversation = $conversations->firstWhere('staffing_request_id', $selectedRequestId);
        }

        if (!$activeConversation && $conversations->count() > 0) {
            $activeConversation = $conversations->first();
        }

        // Fetch messages for active conversation thread and mark as read
        $messages = collect([]);
        if ($activeConversation) {
            if (!empty($activeConversation['staffing_request_id'])) {
                // Mark received messages for this staffing request as read
                Message::where('staffing_request_id', $activeConversation['staffing_request_id'])
                    ->where(function ($q) use ($user) {
                        $q->where('receiver_id', $user->id)
                          ->orWhere('receiver_id', 1);
                    })
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

                $messages = Message::where('staffing_request_id', $activeConversation['staffing_request_id'])
                    ->with(['sender', 'receiver'])
                    ->orderBy('created_at', 'asc')
                    ->get();
            } elseif (!empty($activeConversation['counterpart_user_id'])) {
                $cpId = $activeConversation['counterpart_user_id'];
                Message::where('sender_id', $cpId)
                    ->where('receiver_id', $user->id)
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

                $messages = Message::where(function ($q) use ($user, $cpId) {
                    $q->where(function ($q2) use ($user, $cpId) {
                        $q2->where('sender_id', $user->id)->where('receiver_id', $cpId);
                    })->orWhere(function ($q2) use ($user, $cpId) {
                        $q2->where('sender_id', $cpId)->where('receiver_id', $user->id);
                    });
                })->with(['sender', 'receiver'])->orderBy('created_at', 'asc')->get();
            }
        }

        $admins = User::where('is_admin', true)->get();

        // Support Tickets and Complaints
        $allTickets = \App\Models\SupportTicket::where('user_id', $user->id)->latest()->get();
        $supportTickets = $allTickets->filter(function ($t) {
            return strtolower($t->category ?? '') !== 'complaint';
        })->values();
        $complaints = $allTickets->filter(function ($t) {
            return strtolower($t->category ?? '') === 'complaint';
        })->values();

        // Event Groups (crew group chats per event)
        $eventGroups = collect([]);
        if ($prof) {
            $eventRequests = StaffingRequest::whereHas('proposals', function ($q) use ($prof) {
                $q->where('professional_id', $prof->id);
            })->orWhereHas('assignments', function ($q) use ($prof) {
                $q->where('professional_id', $prof->id);
            })->with(['assignments.professional', 'proposals.professional'])->get();
        } else {
            $eventRequests = StaffingRequest::where('user_id', $user->id)
                ->with(['assignments.professional', 'proposals.professional'])->get();
        }

        foreach ($eventRequests as $req) {
            $crewMembers = collect([]);
            foreach ($req->assignments as $as) {
                if ($as->professional) {
                    $crewMembers->push($as->professional->full_name);
                }
            }
            foreach ($req->proposals as $pr) {
                if ($pr->professional) {
                    $crewMembers->push($pr->professional->full_name);
                }
            }
            $crewMembers = $crewMembers->unique()->values();
            $crewCount = max(1, $crewMembers->count());

            $lastGroupMsg = Message::where('staffing_request_id', $req->id)->latest()->first();

            $eventGroups->push([
                'id' => 'group_' . $req->id,
                'request_id' => $req->id,
                'name' => ($req->event_name ?: 'Event Crew') . ' — ' . ($req->event_date ? $req->event_date->format('d M') : 'Crew'),
                'event' => ($req->event_name ?: 'Event') . ' • ' . ($req->location ?: 'Nairobi') . ' • ' . ($req->event_date ? $req->event_date->format('d M Y') : 'Scheduled'),
                'desc' => $req->requirements ?: 'Crew coordination group for this event gig.',
                'members' => $crewCount,
                'members_list' => $crewMembers->take(4)->implode(', ') . ($crewMembers->count() > 4 ? ' + others' : ''),
                'last_message' => $lastGroupMsg?->message ?: 'Event group activated. Tap to chat.',
                'last_time' => $lastGroupMsg?->created_at ? $lastGroupMsg->created_at->format('h:i A') : '',
            ]);
        }

        $totalUnread = $conversations->sum('unread_count');
        $groupsCount = $eventGroups->count();
        $openTicketsCount = $allTickets->where('status', '!=', 'resolved')->count();

        return view('professional.messages', compact(
            'user',
            'messages',
            'admins',
            'conversations',
            'activeConversation',
            'prof',
            'selectedRequestId',
            'supportTickets',
            'complaints',
            'eventGroups',
            'totalUnread',
            'groupsCount',
            'openTicketsCount'
        ));
    }

    public function fetchLatest(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $lastId = (int) $request->query('last_id', 0);
        $requestId = $request->query('request_id');
        $counterpartId = $request->query('counterpart_id') ?: $request->query('user_id');

        $messagesQuery = Message::where('id', '>', $lastId);

        if ($requestId) {
            $messagesQuery->where('staffing_request_id', $requestId);

            // Mark incoming messages as read for this active staffing request
            Message::where('staffing_request_id', $requestId)
                ->where(function ($q) use ($user) {
                    $q->where('receiver_id', $user->id)
                      ->orWhere('receiver_id', 1);
                })
                ->where('is_read', false)
                ->update(['is_read' => true]);
        } elseif ($counterpartId) {
            $messagesQuery->where(function ($q) use ($user, $counterpartId) {
                $q->where(function ($q2) use ($user, $counterpartId) {
                    $q2->where('sender_id', $user->id)->where('receiver_id', $counterpartId);
                })->orWhere(function ($q2) use ($user, $counterpartId) {
                    $q2->where('sender_id', $counterpartId)->where('receiver_id', $user->id);
                });
            });

            // Mark incoming messages as read from this counterpart
            Message::where('sender_id', $counterpartId)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        } else {
            $messagesQuery->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)
                  ->orWhere('receiver_id', $user->id);
            });
        }

        $messages = $messagesQuery->with(['sender', 'receiver', 'proposal.staffingRequest'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($msg) {
                $msg->attachment_url = get_storage_url($msg->attachment_path);
                $msg->time_formatted = $msg->created_at ? $msg->created_at->format('h:i A') : 'Just now';
                return $msg;
            });

        // Return latest proposal statuses
        $prof = Professional::where('email', $user->email)->first();
        $proposals = collect([]);
        if ($prof) {
            $proposals = Proposal::where('professional_id', $prof->id)
                ->with(['staffingRequest', 'professional'])
                ->latest()
                ->get();
        } else {
            $proposals = Proposal::whereHas('staffingRequest', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })->with(['staffingRequest', 'professional'])->latest()->get();
        }

        $totalUnread = Message::where('receiver_id', $user->id)->where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'messages' => $messages,
            'proposals' => $proposals,
            'unread_total' => $totalUnread,
        ]);
    }

    public function markAsRead(Request $request): JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $requestId = $request->input('request_id');
        $counterpartId = $request->input('counterpart_id') ?: $request->input('user_id');

        if ($requestId) {
            Message::where('staffing_request_id', $requestId)
                ->where(function ($q) use ($user) {
                    $q->where('receiver_id', $user->id)->orWhere('receiver_id', 1);
                })
                ->where('is_read', false)
                ->update(['is_read' => true]);
        } elseif ($counterpartId) {
            Message::where('sender_id', $counterpartId)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $totalUnread = Message::where('receiver_id', $user->id)->where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'unread_total' => $totalUnread,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            abort(403);
        }

        $data = $request->validate([
            'receiver_id' => ['nullable', 'exists:users,id'],
            'message' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:10240'],
            'staffing_request_id' => ['nullable', 'exists:staffing_requests,id'],
            'proposal_id' => ['nullable', 'exists:proposals,id'],
        ]);

        if (empty($data['message']) && !$request->hasFile('attachment')) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'error' => 'Please enter a message or choose a file attachment.'], 422);
            }
            return back()->with('error', 'Please enter a message or choose a file attachment.');
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store('message_attachments', 'public');
        }

        $receiverId = $data['receiver_id'] ?? null;

        // Dynamically resolve receiver ID if not explicitly provided
        if (!$receiverId && !empty($data['staffing_request_id'])) {
            $sReq = StaffingRequest::find($data['staffing_request_id']);
            if ($sReq) {
                // Ensure client user exists
                if (!$sReq->user_id && !empty($sReq->email)) {
                    $clientUser = User::where('email', $sReq->email)->first();
                    if (!$clientUser) {
                        $clientUser = User::create([
                            'name' => $sReq->full_name ?: 'Client',
                            'email' => $sReq->email,
                            'password' => Hash::make(Str::random(64)),
                            'role' => 'client',
                        ]);
                    }
                    $sReq->update(['user_id' => $clientUser->id]);
                }

                $prof = Professional::where('email', $user->email)->first();
                if ($prof) {
                    // Sender is Crew -> Receiver is Client
                    $receiverId = $sReq->user_id;
                } else {
                    // Sender is Client -> Receiver is Crew
                    $prop = Proposal::where('staffing_request_id', $sReq->id)->first();
                    if ($prop && $prop->professional) {
                        $crewUser = User::firstOrCreate(
                            ['email' => $prop->professional->email],
                            [
                                'name' => $prop->professional->full_name,
                                'password' => Hash::make(Str::random(64)),
                                'role' => 'professional'
                            ]
                        );
                        $receiverId = $crewUser->id;
                    } else {
                        $as = StaffingAssignment::where('staffing_request_id', $sReq->id)->first();
                        if ($as && $as->professional) {
                            $crewUser = User::firstOrCreate(
                                ['email' => $as->professional->email],
                                [
                                    'name' => $as->professional->full_name,
                                    'password' => Hash::make(Str::random(64)),
                                    'role' => 'professional'
                                ]
                            );
                            $receiverId = $crewUser->id;
                        }
                    }
                }
            }
        }

        if (!$receiverId && !empty($data['proposal_id'])) {
            $prop = Proposal::with(['staffingRequest', 'professional'])->find($data['proposal_id']);
            if ($prop) {
                if ($user->id === $prop->staffingRequest?->user_id) {
                    $crewUser = User::firstOrCreate(
                        ['email' => $prop->professional?->email],
                        [
                            'name' => $prop->professional?->full_name ?: 'Crew Member',
                            'password' => Hash::make(Str::random(64)),
                            'role' => 'professional'
                        ]
                    );
                    $receiverId = $crewUser->id;
                } else {
                    $receiverId = $prop->staffingRequest?->user_id;
                }
            }
        }

        if (!$receiverId) {
            $receiverId = User::where('is_admin', true)->first()?->id ?? 1;
        }

        $msg = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'staffing_request_id' => $data['staffing_request_id'] ?? null,
            'proposal_id' => $data['proposal_id'] ?? null,
            'message' => $data['message'] ?? ($attachmentName ? "📎 Attachment: {$attachmentName}" : ''),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        try {
            event(new NewMessageSent($msg));
        } catch (\Throwable $e) {
            // Fallback if broadcast server is offline
        }

        $msg->load(['sender', 'receiver']);
        $msg->attachment_url = get_storage_url($msg->attachment_path);
        $msg->time_formatted = $msg->created_at ? $msg->created_at->format('h:i A') : 'Just now';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'unread_total' => Message::where('receiver_id', $user->id)->where('is_read', false)->count()
            ]);
        }

        return back()->with('success', 'Message sent successfully!');
    }

    public function proposePrice(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            abort(403);
        }

        $data = $request->validate([
            'proposal_id' => ['nullable', 'exists:proposals,id'],
            'staffing_request_id' => ['nullable', 'exists:staffing_requests,id'],
            'custom_quote_amount' => ['required', 'numeric', 'min:1'],
            'travel_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $proposal = null;
        if (!empty($data['proposal_id'])) {
            $proposal = Proposal::with(['staffingRequest', 'professional'])->findOrFail($data['proposal_id']);
        } elseif (!empty($data['staffing_request_id'])) {
            $prof = Professional::where('email', $user->email)->first();
            $proposal = Proposal::firstOrCreate([
                'staffing_request_id' => $data['staffing_request_id'],
                'professional_id' => $prof?->id,
            ], [
                'custom_quote_amount' => $data['custom_quote_amount'],
                'travel_fee' => $data['travel_fee'] ?? 0,
                'status' => 'countered',
            ]);
            $proposal->load(['staffingRequest', 'professional']);
        }

        if (!$proposal) {
            return back()->with('error', 'Proposal or Request context missing.');
        }

        $travelFee = $data['travel_fee'] ?? 0;
        $totalAmount = $data['custom_quote_amount'] + $travelFee;

        // Determine counterpart receiver ID
        $receiverId = null;
        if ($user->id === $proposal->staffingRequest?->user_id) {
            // User is Client, receiver is Crew
            $receiverId = User::where('email', $proposal->professional?->email)->first()?->id;
        } else {
            // User is Crew, receiver is Client
            $receiverId = $proposal->staffingRequest?->user_id;
            if (!$receiverId && $proposal->staffingRequest?->email) {
                $clientUser = User::where('email', $proposal->staffingRequest->email)->first();
                if (!$clientUser) {
                    $clientUser = User::create([
                        'name' => $proposal->staffingRequest->full_name ?: 'Client',
                        'email' => $proposal->staffingRequest->email,
                        'password' => Hash::make(Str::random(64)),
                        'role' => 'client',
                    ]);
                }
                $proposal->staffingRequest->update(['user_id' => $clientUser->id]);
                $receiverId = $clientUser->id;
            }
            if (!$receiverId) {
                $receiverId = User::where('is_admin', true)->first()?->id;
            }
        }

        // Update proposal status
        $proposal->update([
            'custom_quote_amount' => $data['custom_quote_amount'],
            'travel_fee' => $travelFee,
            'counter_amount' => $totalAmount,
            'status' => 'countered',
            'notes' => $data['notes'] ?? $proposal->notes,
        ]);

        $senderName = $user->name;
        $noteText = !empty($data['notes']) ? " Note: {$data['notes']}" : "";
        $formattedTotal = number_format($totalAmount, 2);
        $formattedBase = number_format($data['custom_quote_amount'], 2);
        $formattedTravel = number_format($travelFee, 2);
        $msgContent = "💼 Counter Price Offered by {$senderName}: Total KES {$formattedTotal} (Base: KES {$formattedBase} + Travel: KES {$formattedTravel}).{$noteText}";

        $msg = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'staffing_request_id' => $proposal->staffing_request_id,
            'proposal_id' => $proposal->id,
            'message' => $msgContent,
            'negotiated_price' => $totalAmount,
            'negotiation_status' => 'countered',
            'price_breakdown' => [
                'base_rate' => $data['custom_quote_amount'],
                'travel_fee' => $travelFee,
                'total' => $totalAmount,
                'offered_by' => $user->id,
            ],
        ]);

        try {
            event(new NegotiationStatusUpdated($proposal, 'countered', $totalAmount));
            event(new NewMessageSent($msg));
        } catch (\Throwable $e) {}

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'proposal' => $proposal, 'message' => $msg]);
        }

        return back()->with('success', "Price offer of KES {$formattedTotal} submitted in chat!");
    }

    public function acceptPrice(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            abort(403);
        }

        $data = $request->validate([
            'proposal_id' => ['nullable', 'exists:proposals,id'],
            'staffing_request_id' => ['nullable', 'exists:staffing_requests,id'],
        ]);

        $proposal = null;
        if (!empty($data['proposal_id'])) {
            $proposal = Proposal::with(['staffingRequest', 'professional'])->findOrFail($data['proposal_id']);
        } elseif (!empty($data['staffing_request_id'])) {
            $prof = Professional::where('email', $user->email)->first();
            $proposal = Proposal::where('staffing_request_id', $data['staffing_request_id'])->latest()->first();
        }

        if (!$proposal) {
            return back()->with('error', 'Proposal record not found to accept.');
        }

        $agreedTotal = ($proposal->custom_quote_amount ?: 0) + ($proposal->travel_fee ?: 0);
        if ($proposal->counter_amount > 0) {
            $agreedTotal = $proposal->counter_amount;
        }

        // Lock proposal & staffing request
        $proposal->update([
            'status' => 'accepted',
        ]);

        if ($proposal->staffingRequest) {
            $proposal->staffingRequest->update([
                'status' => 'assigned',
                'budget' => $agreedTotal,
            ]);

            // Create or update StaffingAssignment
            StaffingAssignment::updateOrCreate(
                [
                    'staffing_request_id' => $proposal->staffing_request_id,
                    'professional_id' => $proposal->professional_id,
                ],
                [
                    'status' => 'accepted',
                ]
            );
        }

        // Counterpart receiver ID
        $receiverId = null;
        if ($user->id === $proposal->staffingRequest?->user_id) {
            $receiverId = User::where('email', $proposal->professional?->email)->first()?->id;
        } else {
            $receiverId = $proposal->staffingRequest?->user_id ?? User::where('is_admin', true)->first()?->id;
        }

        $formattedAgreed = number_format($agreedTotal, 2);
        $msgContent = "🎉 BOOKING CONFIRMED & LOCKED! Agreed Negotiated Price: KES {$formattedAgreed}. Both parties have agreed to terms.";

        $msg = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'staffing_request_id' => $proposal->staffing_request_id,
            'proposal_id' => $proposal->id,
            'message' => $msgContent,
            'negotiated_price' => $agreedTotal,
            'negotiation_status' => 'accepted',
            'price_breakdown' => [
                'base_rate' => $proposal->custom_quote_amount,
                'travel_fee' => $proposal->travel_fee,
                'total' => $agreedTotal,
                'accepted_by' => $user->id,
            ],
        ]);

        try {
            event(new NegotiationStatusUpdated($proposal, 'accepted', $agreedTotal));
            event(new NewMessageSent($msg));
        } catch (\Throwable $e) {}

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'proposal' => $proposal, 'message' => $msg]);
        }

        return back()->with('success', "Negotiated price of KES {$formattedAgreed} accepted! Booking is now confirmed.");
    }
}
