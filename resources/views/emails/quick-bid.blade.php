<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AfriCrew Quick Bid</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f8fafc; color:#0f172a; padding:24px;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:24px;">
        <h2 style="margin:0 0 12px; color:#0f172a;">Crew Pitch for {{ $gigTitle }}</h2>
        <p style="margin:0 0 12px;">Hello {{ $recipientName }},</p>
        <p style="margin:0 0 16px;">
            <strong>{{ $crew->full_name }}</strong>
            @if($crew->category) ({{ $crew->category }}) @endif
            has sent you a pitch for <strong>{{ $gigTitle }}</strong> via AfriCrew.
        </p>

        @if(!empty($pitchNote))
            <div style="background:#f1f5f9; border-left:4px solid #f59e0b; padding:12px 16px; border-radius:6px; margin-bottom:16px;">
                <p style="margin:0; white-space:pre-line;">{{ $pitchNote }}</p>
            </div>
        @endif

        <p style="margin:0 0 16px;">
            <strong>Location:</strong> {{ trim(($crew->city ?? '') . ', ' . ($crew->country ?? ''), ', ') ?: 'Kenya' }}<br>
            <strong>Email:</strong> {{ $crew->email }}
        </p>

        <p style="margin:20px 0;">
            <a href="{{ $profileUrl }}" style="display:inline-block; background:#0f172a; color:#fbbf24; text-decoration:none; padding:10px 18px; border-radius:8px; font-weight:bold;">
                View Verified AfriCrew Profile &amp; CV
            </a>
        </p>

        <p style="margin-top:24px; font-size:12px; color:#64748b;">
            Sent via AfriCrew • Reply directly to this email to reach {{ $crew->full_name }}.
        </p>
    </div>
</body>
</html>
