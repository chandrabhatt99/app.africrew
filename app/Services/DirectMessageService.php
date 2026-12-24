<?php

namespace App\Services;

use App\Events\NewMessageSent;
use App\Models\Message;
use App\Models\Professional;
use App\Models\Proposal;
use App\Models\StaffingAssignment;
use App\Models\StaffingRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DirectMessageService
{
    /**
     * Send an in-app direct message between a sender User and a resolved receiver User.
     *
     * @param  array{
     *   receiver_id?: int|string|null,
     *   professional_id?: int|string|null,
     *   staffing_request_id?: int|string|null,
     *   proposal_id?: int|string|null,
     *   message?: string|null,
     *   attachment?: UploadedFile|null
     * }  $data
     */
    public function send(User $sender, array $data): Message
    {
        $attachmentPath = null;
        $attachmentName = null;

        if (!empty($data['attachment']) && $data['attachment'] instanceof UploadedFile) {
            $file = $data['attachment'];
            $attachmentName = $file->getClientOriginalName();
            $attachmentPath = $file->store('message_attachments', 'public');
        }

        $receiverId = $this->resolveReceiverId($sender, $data);
        $messageText = isset($data['message']) ? trim((string) $data['message']) : '';

        if ($messageText === '' && $attachmentName) {
            $messageText = "📎 Attachment: {$attachmentName}";
        }

        $msg = Message::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiverId,
            'staffing_request_id' => $data['staffing_request_id'] ?? null,
            'proposal_id' => $data['proposal_id'] ?? null,
            'message' => $messageText,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'is_read' => false,
        ]);

        try {
            event(new NewMessageSent($msg));
        } catch (\Throwable $e) {
            Log::warning('NewMessageSent broadcast failed: ' . $e->getMessage(), [
                'message_id' => $msg->id,
            ]);
        }

        try {
            $receiver = User::find($receiverId);
            if ($receiver) {
                $preview = mb_strimwidth($messageText, 0, 120, '...');
                app(FirebasePushService::class)->sendToUser(
                    user: $receiver,
                    title: 'New message from ' . ($sender->name ?: 'AfriCrew'),
                    body: $preview !== '' ? $preview : 'Sent an attachment',
                    data: [
                        'type' => 'chat_message',
                        'message_id' => $msg->id,
                        'sender_id' => $sender->id,
                        'staffing_request_id' => $msg->staffing_request_id,
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::warning('FCM push failed on direct message: ' . $e->getMessage(), [
                'message_id' => $msg->id,
            ]);
        }

        return $msg;
    }

    /**
     * Resolve the receiver user ID from explicit receiver_id, professional_id, staffing_request_id, or proposal_id.
     */
    protected function resolveReceiverId(User $sender, array $data): int
    {
        if (!empty($data['receiver_id'])) {
            return (int) $data['receiver_id'];
        }

        if (!empty($data['professional_id'])) {
            $prof = Professional::find($data['professional_id']);
            if ($prof) {
                return $this->ensureUserForProfessional($prof)->id;
            }
        }

        if (!empty($data['staffing_request_id'])) {
            $sReq = StaffingRequest::find($data['staffing_request_id']);
            if ($sReq) {
                if (!$sReq->user_id && !empty($sReq->email)) {
                    $clientUser = User::firstOrCreate(
                        ['email' => $sReq->email],
                        [
                            'name' => $sReq->full_name ?: 'Client',
                            'password' => Hash::make(Str::random(64)),
                            'role' => 'client',
                        ]
                    );
                    $sReq->update(['user_id' => $clientUser->id]);
                }

                $senderProf = Professional::where('email', $sender->email)->first();
                if ($senderProf && $sReq->user_id) {
                    return (int) $sReq->user_id;
                }

                $prop = Proposal::where('staffing_request_id', $sReq->id)->first();
                if ($prop && $prop->professional) {
                    return $this->ensureUserForProfessional($prop->professional)->id;
                }

                $assignment = StaffingAssignment::where('staffing_request_id', $sReq->id)->first();
                if ($assignment && $assignment->professional) {
                    return $this->ensureUserForProfessional($assignment->professional)->id;
                }
            }
        }

        if (!empty($data['proposal_id'])) {
            $prop = Proposal::with(['staffingRequest', 'professional'])->find($data['proposal_id']);
            if ($prop) {
                if ($sender->id === $prop->staffingRequest?->user_id && $prop->professional) {
                    return $this->ensureUserForProfessional($prop->professional)->id;
                }
                if ($prop->staffingRequest?->user_id) {
                    return (int) $prop->staffingRequest->user_id;
                }
            }
        }

        return (int) (User::where('is_admin', true)->first()?->id ?? 1);
    }

    /**
     * Ensure a shadow User record exists for a Professional so messages FK is satisfied.
     */
    public function ensureUserForProfessional(Professional $prof): User
    {
        return User::firstOrCreate(
            ['email' => $prof->email],
            [
                'name' => $prof->full_name ?: 'Crew Member',
                'password' => $prof->password ?: Hash::make(Str::random(64)),
                'phone' => $prof->phone,
                'role' => 'professional',
            ]
        );
    }
}
