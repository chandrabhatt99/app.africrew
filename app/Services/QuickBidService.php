<?php

namespace App\Services;

use App\Mail\QuickBidMail;
use App\Models\Professional;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class QuickBidService
{
    /**
     * Send a quick bid/pitch email from a crew member to a prospective client.
     */
    public function sendBidEmail(
        Professional $crew,
        string $recipientName,
        string $recipientEmail,
        string $gigTitle,
        ?string $note = null
    ): bool {
        $profileUrl = $crew->username
            ? url('/' . $crew->username)
            : url('/crew');

        try {
            Mail::to($recipientEmail)->send(new QuickBidMail(
                crew: $crew,
                recipientName: $recipientName,
                gigTitle: $gigTitle,
                pitchNote: $note,
                profileUrl: $profileUrl,
            ));

            Log::info('Quick bid email sent', [
                'professional_id' => $crew->id,
                'recipient_email' => $recipientEmail,
                'gig_title' => $gigTitle,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Quick bid email failed: ' . $e->getMessage(), [
                'professional_id' => $crew->id,
                'recipient_email' => $recipientEmail,
                'gig_title' => $gigTitle,
            ]);

            return false;
        }
    }
}
