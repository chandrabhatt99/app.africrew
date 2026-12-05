@extends('layouts.app')

@section('content')
@php
    // Self profile check (crew cannot hire or favorite themselves)
    $loggedProfId = session('professional_id');
    $currentUser = auth()->user();
    if (!$loggedProfId && $currentUser && ($currentUser->role === 'professional' || !in_array($currentUser->role, ['client', 'admin']))) {
        $loggedProfId = \App\Models\Professional::where('email', $currentUser->email)->value('id');
    }
    $isSelf = ($loggedProfId && $loggedProfId == $professional->id) || 
              ($currentUser && (
                  (!empty($professional->user_id) && $currentUser->id == $professional->user_id) ||
                  (!empty($currentUser->email) && !empty($professional->email) && strtolower(trim($currentUser->email)) === strtolower(trim($professional->email))) ||
                  (!empty($currentUser->username) && !empty($professional->username) && strtolower(ltrim(trim($currentUser->username), '@')) === strtolower(ltrim(trim($professional->username), '@')))
              ));

    // 1. Photos
    $photoUrl = $professional->profile_photo ? get_storage_url($professional->profile_photo) : null;
    $coverPhoto = $professional->cover_photo ? get_storage_url($professional->cover_photo) : asset('images/hero_event_ushers.jpg');
    
    // 2. Identity (Display full name, username hidden from clients - Item 19)
    $nameParts = preg_split('/\s+/', trim($professional->full_name ?? ''));
    $firstName = !empty($nameParts[0]) ? ucfirst(strtolower($nameParts[0])) : 'Crew';
    $displayName = !empty($professional->full_name) ? trim($professional->full_name) : ($firstName ?: 'Crew Specialist');
    $role = $professional->category ?: 'Crew Specialist';

    // 3. Location
    $locationParts = array_filter([$professional->city, $professional->country]);
    $locationStr = count($locationParts) > 0 ? implode(', ', $locationParts) : ($professional->country ?: 'Nairobi, Kenya');

    // 4. Skills & Top Pills
    $rawSkills = is_array($professional->skills) ? $professional->skills : array_map('trim', explode(',', $professional->skills ?: ''));
    $featuredSkillsArr = is_array($professional->featured_skills) ? $professional->featured_skills : [];
    $allSkillsList = array_values(array_unique(array_filter(array_merge($rawSkills, $featuredSkillsArr))));
    
    $topPill1 = $allSkillsList[0] ?? ($professional->category ?: 'Event Professional');
    $topPill2 = $allSkillsList[1] ?? 'On-Site Specialist';

    // 5. Rates & Per Diem
    $currency = strtoupper($professional->currency ?: 'KES');
    if ($currency === 'USD' && (empty($professional->country) || strtolower($professional->country) === 'kenya')) {
        $currency = 'KES';
    }
    $dailyChargeNum = (float)($professional->full_day_rate ?: ($professional->one_day_rate ?: 2000));
    $bandTier = 1;
    if ($dailyChargeNum > 50000) $bandTier = 5;
    elseif ($dailyChargeNum > 12000) $bandTier = 4;
    elseif ($dailyChargeNum > 8000) $bandTier = 3;
    elseif ($dailyChargeNum > 5000) $bandTier = 2;

    // 6. Ratings & Reviews
    $reviewsList = $professional->visibleReviews ?? collect();
    $reviewsCount = $professional->reviews_count ?: $reviewsList->count();
    $avgRating = (float)($professional->avg_rating ?: ($professional->average_rating ?: 5.0));

    // 7. Today Status / Highlight Quote (from Resume)
    $todayHighlight = $professional->today_highlight 
        ?: ($professional->today_status 
        ?: ($professional->highlight_quote ?: ''));

    // 8. Bio (from Resume)
    $bioText = $professional->bio ?: ($professional->about ?: '');
    $bioParagraphs = !empty($bioText) ? array_values(array_filter(explode("\n", str_replace("\r", "", $bioText)))) : [];

    // 9. Where I Work (from Resume)
    $workingCities = [];
    if (!empty($professional->city)) $workingCities[] = $professional->city;
    if (is_array($professional->other_towns)) {
        foreach ($professional->other_towns as $town) {
            if (!empty($town) && !in_array($town, $workingCities)) $workingCities[] = $town;
        }
    }
    if (empty($workingCities)) {
        $workingCities = [$professional->city ?: 'Nairobi'];
    }

    $whereCardMeta = [
        'Nairobi' => ['flag' => '🇰🇪', 'desc' => 'Base • ' . ($professional->completed_gigs_count ?: 42) . ' gigs'],
        'Mombasa' => ['flag' => '🏖️', 'desc' => 'Coast'],
        'Kisumu'  => ['flag' => '🌊', 'desc' => 'Lakeside'],
        'Nyeri'   => ['flag' => '🏔️', 'desc' => 'Central'],
    ];

    // 10. Expertises (from Resume: strictly 3 cards in one row, each with name, description, and 3 key skills)
    $rawExpertises = is_array($professional->expertises) ? array_values(array_filter($professional->expertises)) : [];
    $backendExpertises = [];
    $colors = ['#FD8804', '#FC0464', '#FDC204'];
    $defaultExpertises = [
        [
            'name' => $role ?: 'VIP Protocol & High-Profile Ushering',
            'description' => 'Managing high-profile attendee flow, VIP escorting, and foreign delegation coordination at international summits.',
            'skills' => ['VIP Protocol', 'Executive Escort', 'High-Profile Seating'],
            'icon' => '👑'
        ],
        [
            'name' => 'Guest Registration & Access Scanning',
            'description' => 'Managing high-speed attendee validation, badge verification, and fast registration desk flow.',
            'skills' => ['Badge Verification', 'Fast-Track Check-In', 'Access Scanning'],
            'icon' => '📋'
        ],
        [
            'name' => 'Auditorium Crowd Logistics & Seating',
            'description' => 'Coordinating large auditorium crowds, hall navigation, reserved tables, and emergency exit safety.',
            'skills' => ['Auditorium Flow', 'Crowd Guidance', 'Queue Management'],
            'icon' => '👥'
        ]
    ];

    foreach (array_slice($rawExpertises, 0, 3) as $eIdx => $be) {
        $e = is_string($be) ? json_decode($be, true) : $be;
        if (is_array($e) && !empty(trim($e['name'] ?? ''))) {
            $eSkills = $e['skills'] ?? ($e['key_skills'] ?? []);
            if (is_string($eSkills)) {
                $eSkills = array_map('trim', explode(',', $eSkills));
            }
            $eSkills = array_values(array_filter((array)$eSkills));
            if (count($eSkills) < 3) {
                $fallbackPool = $defaultExpertises[$eIdx % 3]['skills'];
                foreach ($fallbackPool as $fSkill) {
                    if (count($eSkills) >= 3) break;
                    if (!in_array($fSkill, $eSkills)) {
                        $eSkills[] = $fSkill;
                    }
                }
            }
            $backendExpertises[] = [
                'id' => 'exp_' . $eIdx,
                'name' => $e['name'],
                'description' => $e['description'] ?: ($defaultExpertises[$eIdx % 3]['description']),
                'subdesc' => $e['description'] ?: ($defaultExpertises[$eIdx % 3]['description']),
                'skills' => array_slice($eSkills, 0, 3),
                'color' => $colors[$eIdx % count($colors)],
                'icon' => $e['icon'] ?? ($defaultExpertises[$eIdx % 3]['icon'])
            ];
        }
    }

    // Ensure we always have exactly 3 cards in one row
    while (count($backendExpertises) < 3) {
        $nextIdx = count($backendExpertises);
        $def = $defaultExpertises[$nextIdx];
        $backendExpertises[] = [
            'id' => 'exp_' . $nextIdx,
            'name' => $def['name'],
            'description' => $def['description'],
            'subdesc' => $def['description'],
            'skills' => $def['skills'],
            'color' => $colors[$nextIdx % count($colors)],
            'icon' => $def['icon']
        ];
    }

    // 11. Education (from Resume)
    $rawEducation = is_array($professional->education) ? array_values(array_filter($professional->education)) : [];
    $backendEducation = [];
    $eduColors = ['#FD8804', '#FC0464', '#FDAE03', '#22C55E'];
    foreach ($rawEducation as $edIdx => $ed) {
        $degree = $ed['degree'] ?? ($ed['course'] ?? '');
        $institution = $ed['institution'] ?? ($ed['school'] ?? '');
        if (!empty($degree) || !empty($institution)) {
            $dates = '';
            if (!empty($ed['start_date']) || !empty($ed['end_date'])) {
                $sYear = !empty($ed['start_date']) ? date('Y', strtotime($ed['start_date'])) : '';
                $eYear = !empty($ed['end_date']) ? date('Y', strtotime($ed['end_date'])) : 'Present';
                $dates = $sYear ? ($sYear . ' to ' . $eYear) : $eYear;
            }
            $backendEducation[] = [
                'degree' => $degree ?: 'Qualification Certificate',
                'institution' => $institution ?: 'Verified Educational Institution',
                'description' => $ed['description'] ?? 'Academic preparation and certified training.',
                'badge' => $dates ?: 'Accredited',
                'badge_color' => $eduColors[$edIdx % count($eduColors)]
            ];
        }
    }

    // 12. Work Experience (from Resume)
    $rawWork = is_array($professional->experience_records) ? array_values(array_filter($professional->experience_records)) : [];
    $backendWork = [];
    $workColors = ['#FC0464', '#FDAE03', '#FD8804', '#22C55E'];
    foreach ($rawWork as $wIdx => $wk) {
        $wkRole = $wk['role'] ?? ($wk['title'] ?? '');
        $employer = $wk['employer'] ?? ($wk['company'] ?? '');
        if (!empty($wkRole) || !empty($employer)) {
            $dates = '';
            if (!empty($wk['start_date']) || !empty($wk['end_date'])) {
                $sYear = !empty($wk['start_date']) ? date('Y', strtotime($wk['start_date'])) : '';
                $eYear = !empty($wk['end_date']) ? date('Y', strtotime($wk['end_date'])) : 'Now';
                $dates = $sYear ? ($sYear . ' to ' . $eYear) : $eYear;
            }
            $backendWork[] = [
                'role' => $wkRole ?: 'Event Operations Specialist',
                'employer' => $employer ?: 'Verified Production Client',
                'description' => $wk['description'] ?? ($wk['type'] ?? 'On-site execution, crew coordination, and production support.'),
                'period' => $dates ?: ($wk['period'] ?? 'Verified Record'),
                'color' => $workColors[$wIdx % count($workColors)]
            ];
        }
    }

    // 13. Portfolio Gallery (from Resume)
    $rawGallery = is_array($professional->gallery_photos) ? array_values(array_filter($professional->gallery_photos)) : [];
    $gallery = [];
    foreach ($rawGallery as $gp) {
        if (!empty($gp)) {
            $gallery[] = Str::startsWith($gp, ['http://', 'https://']) ? $gp : Storage::url($gp);
        }
    }

    // 14. Journal / Career Stories (from Resume, max 3)
    $rawJourneyBlogs = is_array($professional->journey_blogs) ? $professional->journey_blogs : (json_decode($professional->journey_blogs, true) ?: []);
    $displayJourneyBlogs = [];
    if (is_array($rawJourneyBlogs)) {
        foreach (array_slice($rawJourneyBlogs, 0, 3) as $jItem) {
            if (is_array($jItem) && !empty(trim($jItem['title'] ?? '')) && !empty(trim($jItem['story'] ?? ''))) {
                $bImg = $jItem['image'] ?? ($jItem['photo'] ?? null);
                if ($bImg && !Str::startsWith($bImg, ['http://', 'https://', 'data:'])) {
                    $bImg = Storage::url($bImg);
                }
                $jItem['image'] = $bImg;
                $displayJourneyBlogs[] = $jItem;
            }
        }
    }

    // 15. Stats (from Resume)
    $eventsDone = $professional->completed_gigs_count ?: ($professional->events_done_count ?: 0);
    $yearsExp = $professional->experience_years ?: ($professional->years_experience ?: 1);
@endphp

<!-- Inter Font & Exact MyCV Release Styling (Inlined for 100% Zero-Dependency Production Compatibility) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
/* --- BASE MYCV RELEASE STYLES (Self-Contained) --- */
:root {
    --bg:#FFFBF7;--surface:#fff;--soft:#FFF6EC;--ink:#1A1A1A;--muted:#6B7280;--line:#EFEFEF;--border:#F1F1F1;
    --accent:#FD8804;--accent2:#FC0464;--grad:linear-gradient(90deg,#FDC204,#FDAE03,#FD8804,#FC4A0E,#F72C28,#FC0464);
    --accent-ink:#C2410C;--mint:#FFF1D6;--shadow:0 2px 12px rgba(0,0,0,.03);--glass:rgba(255,255,255,.92);
    --header-h:73px;--submenu-h:56px;
}
[data-theme="dark"] {
    --bg:#0F0F0F;--surface:#171717;--soft:#1E1E1E;--ink:#F5F5F5;--muted:#A8A8A8;--line:#222;--border:#1F1F1F;
    --accent-ink:#FDC204;--mint:#2A2200;--shadow:0 2px 12px rgba(0,0,0,.4);--glass:rgba(17,17,17,.92);color-scheme:dark;
}
* { box-sizing: border-box; }
body { margin:0; background:var(--bg); color:var(--ink); font:14px/1.6 Inter,Arial,sans-serif; }
a { color:inherit; text-decoration:none; }
button { font:inherit; cursor:pointer; }
h1,h2 { margin:0; line-height:1.05; letter-spacing:-.03em; }
h2 { font-size:clamp(28px,3.2vw,38px); font-weight:800; }

#public-header {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 50 !important;
}
header#public-header + div {
    display: none !important;
    height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
}
.mycv-release-page {
    margin-top: 72px !important;
    background: var(--bg);
    color: var(--ink);
    min-height: 100vh;
    overflow-x: clip;
    overflow-y: visible;
}
@media (max-width: 768px) {
    .mycv-release-page {
        margin-top: 68px !important;
    }
}

/* Cover Section (Full Width End-to-End Banner) */
.cover {
    position: relative;
    width: 100% !important;
    max-width: 100% !important;
    min-height: 420px;
    margin: 0 0 20px 0 !important;
    border-radius: 0 !important;
    overflow: hidden;
    background: #080C16;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
}
.cover img.bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center center;
    display: block;
    z-index: 1;
}
.cover::after {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 2;
    pointer-events: none;
    background: linear-gradient(180deg, rgba(8,12,22,0.18) 0%, rgba(8,12,22,0.32) 32%, rgba(8,12,22,0.85) 68%, rgba(8,12,22,0.98) 92%, #080C16 100%);
}
.cover-top {
    position: relative;
    z-index: 3;
    padding: 20px 24px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    max-width: 100%;
    margin: 0;
    box-sizing: border-box;
}
@media (max-width: 640px) {
    .cover-top {
        padding: 14px 14px 0;
    }
}
.avail {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(10,20,20,0.72);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    color: #FFFFFF;
    border: 1px solid rgba(16,185,129,0.45);
    padding: 7px 16px;
    border-radius: 99px;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.02em;
    box-shadow: 0 0 0 0 rgba(16,185,129,0.4);
    animation: avail-glow 2.2s ease-in-out infinite;
}
.avail i {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #10B981;
    display: block;
    box-shadow: 0 0 8px #10B981;
    animation: avail-beat 2.2s ease-in-out infinite;
}
@keyframes avail-beat { 0%,100%{transform:scale(1)} 25%{transform:scale(1.35)} 40%{transform:scale(1)} 55%{transform:scale(1.25)} 70%{transform:scale(1)} }
@keyframes avail-glow { 0%,100%{box-shadow:0 0 0 0 rgba(16,185,129,0)} 50%{box-shadow:0 0 0 8px rgba(16,185,129,0),0 0 18px rgba(16,185,129,0.35)} }
.cover-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    position: relative;
}
.icon-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,0.2);
    background: rgba(15,23,42,0.7);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    color: #FFFFFF;
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease, color 0.15s ease;
}
.icon-btn:hover {
    background: rgba(30,41,59,0.9);
    border-color: rgba(255,255,255,0.35);
    transform: translateY(-1px);
}
.icon-btn.saved {
    color: #FC0464;
    border-color: rgba(252,4,100,0.5);
    background: rgba(252,4,100,0.18);
}
.share-drop {
    position: absolute;
    top: 54px;
    right: 0;
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 14px;
    box-shadow: var(--shadow);
    width: 260px;
    max-width: calc(100vw - 32px);
    padding: 12px;
    display: none;
    z-index: 10;
    color: var(--ink);
}
.share-drop.open { display: block; }

.cover-bottom {
    position: relative;
    z-index: 3;
    width: 100%;
    padding: 24px 32px 28px;
    box-sizing: border-box;
    margin-top: auto;
}
.cover-bottom-inner {
    width: 100%;
    max-width: 1228px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}
.cover-left {
    display: flex;
    align-items: center;
    gap: 20px;
    flex: 1;
    min-width: 320px;
}
.avatar {
    width: 96px;
    height: 96px;
    min-width: 96px;
    border-radius: 50%;
    object-fit: cover;
    display: block;
    flex: none;
    border: 2px solid rgba(255,255,255,0.18);
}
.avatar-initial {
    background: linear-gradient(135deg, #FD8804 0%, #FC0464 100%);
    color: #FFFFFF;
    font-size: 38px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    box-shadow: 0 4px 16px rgba(252,4,100,0.3);
    user-select: none;
}
.cover-info {
    flex: 1;
    min-width: 220px;
}
.name-row {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.name-row h1 {
    font-size: clamp(24px, 3.2vw, 32px);
    font-weight: 800;
    color: #FFFFFF;
    line-height: 1.15;
    margin: 0;
    letter-spacing: -0.02em;
    text-shadow: 0 2px 10px rgba(0,0,0,0.4);
}
.verified {
    width: 22px;
    height: 22px;
    min-width: 22px;
    border-radius: 50%;
    background: #10B981;
    color: #FFFFFF;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    transform: none;
    box-shadow: 0 2px 6px rgba(16,185,129,0.35);
}
.cover-info .role {
    color: #FD8804;
    font-weight: 700;
    font-size: 15px;
    margin-top: 4px;
    letter-spacing: 0.01em;
}
.pills {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 10px;
}
.pill {
    background: #FFFFFF;
    padding: 5px 14px;
    border-radius: 99px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: -0.01em;
    white-space: nowrap;
    box-shadow: 0 1px 4px rgba(0,0,0,0.1);
}
.pill.orange { color: #C2410C; }
.pill.pink { color: #BE185D; }
.pill.brown { color: #9A3412; }
.handle {
    margin-top: 10px;
    font-size: 13.5px;
    color: #9CA3AF;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
.handle b {
    color: #F59E0B;
    font-weight: 700;
}
.handle .sep {
    color: #6B7280;
    font-size: 11px;
}
.handle .loc {
    color: #E5E7EB;
}

.cover-right {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: nowrap;
}
.cover-stats-box {
    display: flex;
    flex-direction: column;
    gap: 6px;
    align-items: flex-start;
    user-select: none;
}
.cover-rating-box {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.cover-rating-box:hover {
    opacity: 0.88;
    transform: translateY(-1px);
}
.ratings-label {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    color: #9CA3AF;
    text-transform: uppercase;
    margin-right: 2px;
}
.stars {
    color: #F59E0B;
    letter-spacing: 2px;
    font-size: 14px;
    line-height: 1;
}
.rating-score {
    color: #FFFFFF;
    font-weight: 800;
    font-size: 13px;
}
.rating-count {
    color: #9CA3AF;
    font-size: 12px;
}
.perdiem-box {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.perdiem-box:hover {
    opacity: 0.88;
    transform: translateY(-1px);
}
.perdiem-label {
    color: #9CA3AF;
    font-size: 13px;
    font-weight: 500;
}
.perdiem-currency {
    color: #F59E0B;
    font-weight: 800;
    font-size: 13px;
    margin-right: 4px;
}
.dots {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    vertical-align: middle;
}
.dots i {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    border: 1.5px solid #BE185D;
    background: transparent;
    display: inline-block;
    transition: transform 0.15s ease, background 0.15s ease;
    box-sizing: border-box;
}
.dots i.on {
    background: linear-gradient(135deg, #FD8804, #FC0464);
    border-color: transparent;
}
.dots:hover i {
    transform: scale(1.15);
}
.cover-right .connect {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(90deg, #FD8804 0%, #FC0464 100%);
    color: #FFFFFF;
    border: 0;
    padding: 13px 26px;
    border-radius: 99px;
    font-weight: 800;
    font-size: 14px;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    cursor: pointer;
    box-shadow: 0 4px 18px rgba(252,4,100,0.35);
    transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
    white-space: nowrap;
    text-decoration: none;
    flex: none;
}
.cover-right .connect:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 22px rgba(252,4,100,0.45);
    opacity: 0.96;
}

/* Submenu Navigation */
.submenu { position:sticky; top:var(--header-h); z-index:40; background:var(--glass); backdrop-filter:blur(16px); border-bottom:1px solid var(--line); }
.submenu-inner { max-width:1228px; margin:auto; padding:0 16px; height:var(--submenu-h); display:flex; gap:8px; align-items:center; overflow-x:auto; scrollbar-width:none; scroll-behavior:smooth; scroll-padding:0 16px; -webkit-overflow-scrolling:touch; }
.submenu-inner::-webkit-scrollbar { display:none; }
.submenu a { display:inline-flex; align-items:center; gap:8px; padding:9px 16px; border-radius:99px; font-size:13px; font-weight:600; color:var(--muted); white-space:nowrap; flex:none; }
.submenu a.active { background:#1A1A1A; color:#fff; font-weight:700; } [data-theme="dark"] .submenu a.active { background:#fff; color:#1A1A1A; }
@media(max-width:700px) {
    .submenu-inner { gap:4px; }
    .submenu a { gap:0; padding:9px 12px; }
    .submenu-label { display:none; }
    .submenu a:hover .submenu-label,
    .submenu a:focus .submenu-label,
    .submenu a.active .submenu-label { display:inline; }
}
html { scroll-behavior:smooth; }

/* Page Layout */
.page { display:grid; grid-template-columns:minmax(0,1fr) 340px; gap:28px; max-width:1228px; margin:auto; padding:0 16px 40px; align-items:start; }
.content { min-width:0; }
.section-line { padding:38px 0; border-bottom:1px solid var(--line); }
.section-line[id] { scroll-margin-top:calc(var(--header-h) + var(--submenu-h) + 12px); }
.section-line:last-child { border-bottom:0; }
.section-line .eyebrow { font-size:11px; font-weight:800; letter-spacing:.14em; color:var(--accent-ink); text-transform:uppercase; }

/* About Me / Today / Bio / Where */
.mytoday-wrap { position:relative; display:inline-block; padding-bottom:16px; }
.mytoday { font-size:clamp(36px,5vw,52px); font-weight:800; letter-spacing:-.04em; line-height:1; }
.mytoday-date { position:absolute; right:2px; top:100%; margin-top:-7px; font-size:10.5px; line-height:1; font-weight:700; letter-spacing:.04em; color:#94A3B8; text-align:right; white-space:nowrap; }
.today-card { margin-top:16px; padding:24px 0 24px 22px; position:relative; }
.today-card::before { content:''; position:absolute; left:0; top:24px; bottom:24px; width:4px; background:var(--grad); border-radius:99px; }
.today-card p { font-size:clamp(16px,2vw,19px); font-weight:600; color:var(--ink); line-height:1.5; }
.mybio-section { margin-top:44px; padding-top:28px; border-top:1px solid var(--line); }
.bio-text { margin-top:12px; font-size:15px; line-height:1.75; color:#334155; }
[data-theme="dark"] .bio-text { color:#E2E8F0; }
.where-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:0; margin-top:16px; border-top:1px solid var(--line); border-bottom:1px solid var(--line); }
.where-card { display:flex; align-items:center; gap:10px; padding:16px 12px; border-right:1px solid var(--line); }
.where-card:last-child { border-right:0; }
.where-card .flag { width:40px; height:30px; border-radius:7px; display:grid; place-items:center; font-size:16px; background:var(--soft); }

/* Timeline & Education & Work */
.scroll-box { max-height:380px; overflow-y:auto; padding-right:6px; scrollbar-width:thin; }
.scroll-box::-webkit-scrollbar { width:6px; } .scroll-box::-webkit-scrollbar-thumb { background:var(--line); border-radius:99px; }
.timeline { position:relative; margin-top:18px; padding-left:40px; }
.timeline::before { content:''; position:absolute; left:16px; top:6px; bottom:6px; width:2px; background:var(--line); }
.t-item { position:relative; margin-bottom:14px; }
.t-item::before { content:''; position:absolute; left:-29px; top:24px; width:11px; height:11px; border-radius:50%; background:var(--grad); border:2px solid var(--surface); }
.t-card { padding:16px 0; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.t-card h3 { font-size:18px; font-weight:800; } .t-card .meta { font-size:12px; color:var(--muted); margin-top:4px; }
.t-card p { font-size:13px; color:var(--muted); margin-top:8px; }
.date-pill { background:var(--surface); border:1px solid currentColor; color:var(--accent-ink); padding:6px 11px; border-radius:99px; font-size:12px; font-weight:800; white-space:nowrap; height:fit-content; }

/* Portfolio Grid */
.insta-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:3px; margin-top:14px; }
.insta-grid img { width:100%; aspect-ratio:1/1; object-fit:cover; display:block; border-radius:6px; }

/* Journal / Blogs */
.journal-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; margin-top:14px; border-top:1px solid var(--line); }
.jcard { padding:18px 18px 18px 0; border-bottom:1px solid var(--line); border-right:1px solid var(--line); } .jcard:last-child { border-right:0; }
.jcard img { width:100%; height:150px; object-fit:cover; display:block; border-radius:12px; }
.jcard .body { padding:14px 0 0; }

/* Stats & Parting */
.stats-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; margin-top:18px; background:var(--surface); border:1px solid var(--line); border-radius:16px; overflow:hidden; }
.stat-cell { padding:22px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); background:var(--surface); }
.stat-cell .num { font-size:22px; font-weight:800; letter-spacing:-.02em; display:flex; gap:8px; align-items:center; }
.stat-cell .label { font-size:11px; font-weight:800; letter-spacing:.1em; color:var(--muted); margin-top:6px; text-transform:uppercase; }
.parting { margin-top:20px; background:var(--surface); border:1px solid var(--line); border-radius:16px; padding:32px 20px; }
.parting-top { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; }
.parting-badge { background:var(--soft); color:var(--ink); border:1px solid var(--line); padding:6px 12px; border-radius:99px; font-size:11px; font-weight:800; letter-spacing:.08em; }
.parting h3 { font-size:22px; margin-top:6px; }
.parting p { font-size:13px; color:#334155; line-height:1.6; margin-top:10px; max-width:560px; }
[data-theme="dark"] .parting p { color:#CBD5E1; }

/* Sticky Aside Float Card */
.float-card { background:var(--surface); border:1px solid var(--line); border-radius:16px; padding:16px; margin-top:16px; box-shadow:var(--shadow); position:sticky; top:calc(var(--header-h) + var(--submenu-h) + 16px); }
.float-head { display:flex; gap:10px; align-items:center; }
.float-head img { width:36px; height:36px; border-radius:50%; object-fit:cover; border:2px solid #fff; box-shadow:0 2px 8px rgba(0,0,0,.1); }
.float-head small { display:block; font-size:11px; color:var(--muted); }
.float-card .btn-row {
    display: flex !important;
    gap: 10px !important;
    margin-top: 14px !important;
    width: 100% !important;
    box-sizing: border-box !important;
}
.float-card .add-team {
    flex: 1 1 50% !important;
    min-width: 0 !important;
    width: auto !important;
    margin: 0 !important;
    padding: 11px 8px !important;
    border-radius: 99px !important;
    background: var(--surface) !important;
    border: 1px solid #E5E7EB !important;
    color: var(--ink) !important;
    font-weight: 700 !important;
    font-size: 13px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    white-space: nowrap !important;
    box-sizing: border-box !important;
    cursor: pointer !important;
    transition: all 0.15s ease !important;
}
.float-card .add-team:hover {
    background: var(--soft) !important;
    border-color: #CBD5E1 !important;
}
[data-theme="dark"] .float-card .add-team {
    border-color: #2A2A2A !important;
}
.float-card .connect {
    flex: 1 1 50% !important;
    min-width: 0 !important;
    width: auto !important;
    margin: 0 !important;
    padding: 11px 8px !important;
    border-radius: 99px !important;
    background: linear-gradient(90deg, #FD8804, #FC0464) !important;
    color: #fff !important;
    border: 0 !important;
    font-weight: 800 !important;
    font-size: 13px !important;
    letter-spacing: 0.03em !important;
    text-transform: uppercase !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 6px !important;
    white-space: nowrap !important;
    box-sizing: border-box !important;
    box-shadow: 0 4px 14px rgba(252,4,100,0.3) !important;
    cursor: pointer !important;
    transition: all 0.15s ease !important;
}
.float-card .connect:hover {
    box-shadow: 0 6px 18px rgba(252,4,100,0.4) !important;
    transform: translateY(-1px) !important;
}
.lead { margin-top:18px; padding-top:16px; border-top:1px solid var(--line); }
.lead label { display:block; font-size:11px; font-weight:800; letter-spacing:.08em; color:#334155; margin:14px 0 8px; text-transform:uppercase; }
[data-theme="dark"] .lead label { color:#CBD5E1; }
.lead select, .lead input[type="date"], .lead input[type="text"] { width:100%; padding:9px 12px; border:1px solid #E2E8F0; border-radius:14px; background:var(--surface); color:var(--ink); font-size:14px; font-weight:600; appearance:none; }
.lead input[type="text"]:focus { border-color:#FD8804; outline:none; box-shadow:0 0 0 3px rgba(253,136,4,0.15); }
.lead select { background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; }
.connect-bubble { position:fixed; left:50%; bottom:22px; transform:translateX(-50%); z-index:40; display:none; background:linear-gradient(90deg,#FD8804,#FC0464); color:#fff; border:0; padding:13px 24px; border-radius:99px; font-weight:800; font-size:14px; box-shadow:0 12px 30px rgba(255,46,99,.4); }
.connect-bubble.show { display:inline-flex; gap:8px; align-items:center; }
.toast { position:fixed; left:50%; bottom:84px; transform:translateX(-50%); background:#1A1A1A; color:#fff; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; z-index:100; display:none; max-width:90%; text-align:center; }

/* 3 Expertise Cards in One Row */
.exp-lines-3col {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    margin-top: 16px;
    border: 1px solid var(--line);
    border-radius: 16px;
    overflow: hidden;
    background: var(--surface);
}
.exp-col-card {
    padding: 22px 20px;
    border-right: 1px solid var(--line);
    cursor: pointer;
    transition: all .2s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: var(--surface);
}
.exp-col-card:last-child {
    border-right: 0;
}
.exp-col-card:hover {
    background: var(--soft);
}
.exp-col-card.active {
    background: #FFF6EC;
}
[data-theme="dark"] .exp-col-card.active {
    background: #1E1E1E;
}
.exp-col-card .icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: #FFF1D6;
    display: grid;
    place-items: center;
    border: 1px solid #FFE0B0;
}
.exp-col-card.active .icon {
    border-color: #FD8804;
}
.exp-col-card h3 {
    font-size: 16px;
    font-weight: 800;
    margin-top: 14px;
    color: var(--ink);
    line-height: 1.3;
}
.exp-col-card.active h3 {
    color: #C2410C;
}
.exp-col-card p.desc {
    font-size: 13px;
    color: var(--muted);
    margin-top: 6px;
    line-height: 1.5;
    flex-grow: 1;
}
.exp-col-card .card-key-skills {
    margin-top: 16px;
    padding: 12px 14px;
    background: #FFFDF9;
    border: 1px solid #F3EDE4;
    border-radius: 12px;
}
[data-theme="dark"] .exp-col-card .card-key-skills {
    background: #222222;
    border-color: #2F2F2F;
}
.exp-col-card.active .card-key-skills {
    background: #FFFFFF;
    border-color: #FED7AA;
    box-shadow: 0 1px 4px rgba(253, 136, 4, 0.08);
}
.exp-col-card .card-skills-label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .08em;
    color: var(--muted);
    text-transform: uppercase;
    margin-bottom: 8px;
}
.exp-col-card .skills-pills {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}
.exp-col-card .skills-pills span {
    background: var(--surface);
    border: 1px solid var(--line);
    padding: 4px 10px;
    border-radius: 99px;
    font-size: 11px;
    font-weight: 700;
    color: var(--ink);
    white-space: nowrap;
}
.exp-col-card.active .skills-pills span {
    background: #FFF7ED;
    border-color: #FED7AA;
    color: #C2410C;
}
.core-skills-section {
    margin-top: 18px;
    padding: 16px 18px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: var(--surface);
}
.core-skills-title {
    margin: 0 0 10px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
}
.core-skills-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.core-skills-tags span {
    padding: 6px 11px;
    border: 1px solid var(--line);
    border-radius: 999px;
    color: var(--ink);
    background: var(--surface);
    font-size: 12px;
    font-weight: 700;
}

/* Reviews 2-at-a-time Carousel */
.reviews-carousel-wrapper {
    position: relative;
    overflow: hidden;
    margin-top: 14px;
    border: 1px solid var(--line);
    border-radius: 16px;
    background: var(--surface);
}
.reviews-carousel-track {
    display: flex;
    transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    will-change: transform;
}
.review-slide-card {
    flex: 0 0 50%;
    max-width: 50%;
    box-sizing: border-box;
    padding: 22px;
    border-right: 1px solid var(--line);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: var(--surface);
}
.review-slide-card:last-child {
    border-right: 0;
}

/* Responsive Media Queries */
@media(max-width: 900px) {
    .page { grid-template-columns: 1fr; }
    .float-card { position: static; }
    .exp-lines-3col { grid-template-columns: 1fr; }
    .exp-col-card { border-right: 0; border-bottom: 1px solid var(--line); }
    .exp-col-card:last-child { border-bottom: 0; }
    .where-grid { grid-template-columns: 1fr 1fr; }
    .where-card:nth-child(2n) { border-right: 0; }
    .journal-grid { grid-template-columns: 1fr; }
    .cover-bottom-inner { flex-direction: column; align-items: flex-start; gap: 16px; }
    .cover-right { width: 100%; justify-content: space-between; }
}

@media(max-width: 700px) {
    .cover { width: 100% !important; max-width: 100% !important; margin: 0 0 16px 0 !important; border-radius: 0 !important; min-height: 0; }
    .cover img.bg { height: 100% !important; }
    .cover-top { padding: 14px 16px 0; }
    .cover-bottom { padding: 16px; }
    .cover-left { gap: 14px; min-width: 0; width: 100%; }
    .avatar, .avatar-initial { width: 72px !important; height: 72px !important; min-width: 72px !important; font-size: 28px !important; }
    .name-row h1 { font-size: 24px !important; }
    .cover-info .role { font-size: 13px !important; margin-top: 2px; }
    .handle { margin-top: 6px !important; font-size: 12px; }
    .cover-right { width: 100%; flex-direction: column; align-items: flex-start; gap: 14px; }
    .cover-right .connect { width: 100%; justify-content: center; }
    .submenu-inner { padding: 0 12px; }
    .page { padding: 0 12px 28px; }
    .float-card { margin: 0 12px 16px !important; }
    .review-slide-card { flex: 0 0 100% !important; max-width: 100% !important; border-right: 0 !important; }
    .insta-grid { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; gap: 10px; padding-bottom: 6px; }
    .insta-grid img { width: 78vw; height: 78vw; flex: none; scroll-snap-align: start; border-radius: 14px; }
}
</style>

<script>
    document.documentElement.dataset.theme = 'light';
    localStorage.setItem('africrew_mycv_theme', 'light');
</script>

<div class="mycv-release-page" id="mycvRoot" data-theme="light">

    <!-- COVER SECTION -->
    <section class="cover">
        <img class="bg" src="{{ $coverPhoto }}" alt="{{ $displayName }} Cover">
        
        <div class="cover-top">
            <span class="avail"><i></i> Available</span>
            <div class="cover-actions">
                <button class="icon-btn" id="shareBtn" title="Share MyCV">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="6" cy="12" r="2.5"/><circle cx="17" cy="5" r="2.5"/><circle cx="17" cy="19" r="2.5"/>
                        <path d="M8.2 10.8l6.6-4.6M8.2 13.2l6.6 4.6"/>
                    </svg>
                </button>
                @if(!$isSelf)
                    <button class="icon-btn" id="favBtn" title="Favourite (Heart)" type="button" aria-label="Favourite">
                        <svg id="favIcon" width="18" height="18" viewBox="0 0 24 24" fill="{{ !empty($isFavorited) ? '#FC0464' : 'none' }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                    </button>
                @endif
                <div class="share-drop" id="shareDrop">
                    <strong>Share this MyCV</strong>
                    <p style="font-size:12px;color:var(--muted)">Share at top only.</p>
                    <div style="display:flex;gap:6px;margin-top:8px">
                        <input readonly value="{{ route('crew.show', $professional->id) }}" style="flex:1;border:1px solid var(--line);border-radius:8px;padding:8px;font-size:11px">
                        <button style="background:var(--ink);color:#FDC204;border:0;border-radius:8px;padding:8px 10px;font-size:11px;font-weight:700" onclick="navigator.clipboard.writeText('{{ route('crew.show', $professional->id) }}');this.textContent='Copied!'">Copy</button>
                    </div>
                    <button style="width:100%;margin-top:8px;background:linear-gradient(90deg,#FD8804,#FC0464);color:#fff;border:0;border-radius:8px;padding:9px;font-size:12px;font-weight:700" onclick="window.print()">⬇ Download PDF</button>
                </div>
            </div>
        </div>

        <div class="cover-bottom">
            <div class="cover-bottom-inner">
                <div class="cover-left">
                    @if($photoUrl && !str_contains($photoUrl, 'default_avatar'))
                        <img class="avatar" src="{{ $photoUrl }}" alt="{{ $displayName }}">
                    @else
                        <div class="avatar avatar-initial">{{ strtoupper(substr(trim($displayName), 0, 1) ?: 'A') }}</div>
                    @endif
                    <div class="cover-info">
                        <div class="name-row">
                            <h1>{{ $displayName }}</h1>
                            <span class="verified" title="Verified Professional">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </span>
                        </div>
                        <div class="role">{{ $role }}</div>
                        
                        @if(count($allSkillsList) > 0)
                            <div class="pills">
                                @foreach(array_slice($allSkillsList, 0, 3) as $sIdx => $sName)
                                    @php
                                        $pillColorClass = ($sIdx === 0) ? 'orange' : (($sIdx === 1) ? 'pink' : 'brown');
                                    @endphp
                                    <span class="pill {{ $pillColorClass }}">{{ $sName }}</span>
                                @endforeach
                            </div>
                        @endif
                        
                        <div class="handle">
                            <span class="loc" style="display:inline-flex;align-items:center;gap:6px;color:rgba(255,255,255,0.9);font-weight:600;font-size:13px;">
                                <span style="font-size:14px;line-height:1;">📍</span>
                                <span>{{ $locationStr }}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="cover-right">
                    <div class="cover-stats-box">
                        <div class="cover-rating-box" onclick="openAllReviewsModal()" title="Click to view all reviews">
                            <span class="ratings-label">RATINGS</span>
                            <span class="stars">
                                @for($i = 1; $i <= 5; $i++)
                                    {{ $i <= round($avgRating) ? '★' : '☆' }}
                                @endfor
                            </span>
                            <span class="rating-score">{{ number_format($avgRating, 1) }}</span>
                            <span class="rating-count">({{ $reviewsCount }})</span>
                        </div>
                        
                        <div class="perdiem-box" onclick="openRateBandsModal()" title="Click to view Per Diem Rate Bands">
                            <span class="perdiem-label">per diem</span>
                            <span class="perdiem-currency">{{ $currency }}</span>
                            <span class="dots">
                                <i class="{{ $bandTier >= 1 ? 'on' : '' }}"></i>
                                <i class="{{ $bandTier >= 2 ? 'on' : '' }}"></i>
                                <i class="{{ $bandTier >= 3 ? 'on' : '' }}"></i>
                                <i class="{{ $bandTier >= 4 ? 'on' : '' }}"></i>
                                <i class="{{ $bandTier >= 5 ? 'on' : '' }}"></i>
                            </span>
                        </div>
                    </div>

                    @if($isSelf)
                        <a href="{{ route('professional.profile') }}" class="connect brand-gradient" style="background:#0F172A;color:#FFFFFF;text-decoration:none;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                            <span>EDIT MY PROFILE</span>
                        </a>
                    @else
                        <button class="connect" onclick="document.getElementById('floatCard').scrollIntoView({behavior:'smooth'})">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                                <circle cx="9" cy="12" r="0.75" fill="currentColor"/>
                                <circle cx="12" cy="12" r="0.75" fill="currentColor"/>
                                <circle cx="15" cy="12" r="0.75" fill="currentColor"/>
                            </svg>
                            <span>CONNECT &rarr;</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- SUBMENU NAVIGATION -->
    <nav class="submenu">
        <div class="submenu-inner">
            <a href="#about" class="active" aria-label="About Me">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6 8-6s8 2 8 6"/></svg>
                <span class="submenu-label">About Me</span>
            </a>
            <a href="#myskills" aria-label="MySkills">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z" fill="currentColor" stroke="none"/></svg>
                <span class="submenu-label">MySkills</span>
            </a>
            @if(count($backendEducation) > 0)
                <a href="#education" aria-label="Education">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 9l10-5 10 5-10 5-10-5z"/><path d="M6 11v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"/><path d="M22 9v6"/></svg>
                    <span class="submenu-label">Education</span>
                </a>
            @endif
            @if(count($backendWork) > 0)
                <a href="#work" aria-label="Work Experience">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M2 12h20"/></svg>
                    <span class="submenu-label">Work Experience</span>
                </a>
            @endif
            @if(count($gallery) > 0)
                <a href="#portfolio" aria-label="Portfolio">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5-9 9"/></svg>
                    <span class="submenu-label">Portfolio</span>
                </a>
            @endif
            @if($reviewsList->count() > 0)
                <a href="#reviews" aria-label="MyReviews">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6.2 6.6.7-4.9 4.5 1.3 6.6L12 16.8 6.1 20l1.3-6.6L2.5 8.9l6.6-.7L12 2z"/></svg>
                    <span class="submenu-label">MyReviews</span>
                </a>
            @endif
            @if(count($displayJourneyBlogs) > 0)
                <a href="#journal" aria-label="Journal">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span class="submenu-label">Journal</span>
                </a>
            @endif
        </div>
    </nav>

    <!-- MAIN PAGE 2-COLUMN GRID -->
    <div class="page">
        <div class="content">

            <!-- 1. ABOUT ME (MyToday, MyBio, Where I Work) -->
            <section class="section-line" id="about">
                @if(!empty($todayHighlight))
                    <div class="mytoday-wrap">
                        <div class="mytoday">MyToday</div>
                        <div class="mytoday-date" id="mytodayDate">{{ now()->format('d.m.y') }}</div>
                    </div>
                    <div class="today-card">
                        <p>{{ $todayHighlight }}</p>
                    </div>
                @endif

                @if(!empty($bioParagraphs))
                    <div class="mybio-section">
                        <div class="mytoday-wrap"><div class="mytoday">MyBio</div></div>
                        <div class="bio-text">
                            @foreach($bioParagraphs as $bp)
                                <p>{{ $bp }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <h2 style="margin-top:28px">Where I Work</h2>
                <div class="where-grid">
                    @foreach(array_slice($workingCities, 0, 4) as $wc)
                        @php
                            $m = $whereCardMeta[$wc] ?? ['flag' => '🇰🇪', 'desc' => 'Active Area'];
                        @endphp
                        <div class="where-card">
                            <span class="flag">{{ $m['flag'] }}</span>
                            <div>
                                <strong>{{ $wc }}</strong>
                                <div style="font-size:11px;color:var(--muted)">{{ $m['desc'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- 2. MYSKILLS & EXPERTISE (3 Cards in One Row: Name, Description & 3 Key Skills in Container) -->
            <section class="section-line" id="myskills">
                @if(count($backendExpertises) > 0)
                    <div class="eyebrow">Specialization</div>
                    <h2 style="margin-top:8px">Expertise</h2>
                    <p style="font-size:13px;color:var(--muted);margin-top:6px">
                        Specialized performance areas in one row • 3 verified key skills per domain.
                    </p>

                    <div class="exp-lines-3col" id="expLines">
                        @foreach(array_slice($backendExpertises, 0, 3) as $eIdx => $exp)
                            <div class="exp-col-card {{ $eIdx === 0 ? 'active' : '' }}" data-exp="{{ $exp['id'] }}" onclick="selectExpertise({{ $eIdx }})">
                                <div>
                                    <div class="icon">
                                        <span style="font-size:24px;">{{ $exp['icon'] ?: '⚡' }}</span>
                                    </div>
                                    <h3>{{ $exp['name'] }}</h3>
                                    <p class="desc">{{ $exp['description'] }}</p>
                                </div>
                                
                                <!-- 3 Key Skills for this card -->
                                <div class="card-key-skills">
                                    <div class="card-skills-label">3 Key Skills:</div>
                                    <div class="skills-pills">
                                        @foreach(array_slice($exp['skills'], 0, 3) as $sk)
                                            <span>{{ $sk }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if(count($allSkillsList) > 0)
                        <div class="core-skills-section">
                            <h3 class="core-skills-title">Core Skills</h3>
                            <div class="core-skills-tags">
                                @foreach($allSkillsList as $skill)
                                    <span>{{ $skill }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </section>

            <!-- 3. EDUCATION -->
            @if(count($backendEducation) > 0)
                <section class="section-line" id="education">
                    <div class="eyebrow">Learning & Qualifications</div>
                    <h2 style="margin-top:8px">Education</h2>
                    
                    <div class="scroll-box">
                        <div class="timeline">
                            @foreach($backendEducation as $ed)
                                <div class="t-item">
                                    <div class="t-card">
                                        <div>
                                            <h3>{{ $ed['degree'] }}</h3>
                                            <div class="meta">{{ $ed['institution'] }}</div>
                                            @if(!empty($ed['description']))
                                                <p>{{ $ed['description'] }}</p>
                                            @endif
                                        </div>
                                        <span class="date-pill" style="border-color:{{ $ed['badge_color'] }};color:{{ $ed['badge_color'] }};background:rgba(253,136,4,.10);">
                                            {{ $ed['badge'] }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- 4. WORK EXPERIENCE -->
            @if(count($backendWork) > 0)
                <section class="section-line" id="work">
                    <div class="eyebrow">The Work Behind The Skills</div>
                    <h2 style="margin-top:8px">Work Experience</h2>
                    
                    <div class="scroll-box">
                        <div class="timeline">
                            @foreach($backendWork as $wk)
                                <div class="t-item">
                                    <div class="t-card">
                                        <div>
                                            <h3>{{ $wk['role'] }}</h3>
                                            <div class="meta">{{ $wk['employer'] }}</div>
                                            @if(!empty($wk['description']))
                                                <p>{{ $wk['description'] }}</p>
                                            @endif
                                        </div>
                                        <span class="date-pill" style="border-color:{{ $wk['color'] }};color:{{ $wk['color'] }};background:rgba(253,136,4,.10);">
                                            {{ $wk['period'] }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- 5. PORTFOLIO -->
            @if(count($gallery) > 0)
                <section class="section-line" id="portfolio">
                    <div class="eyebrow">Evidence</div>
                    <h2 style="margin-top:8px">Portfolio</h2>
                    <p style="font-size:12px;color:var(--muted);margin-top:4px">
                        Proof of Professionalism • Desktop grid, mobile scroll left for bigger images
                    </p>
                    <div class="insta-grid">
                        @foreach(array_slice($gallery, 0, 6) as $gIdx => $gPhoto)
                            <img src="{{ $gPhoto }}" alt="Portfolio photo {{ $gIdx + 1 }}" loading="lazy">
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- 6. MYREVIEWS (2-at-a-time Carousel + Header Count & All Reviews Modal) -->
            @if($reviewsList->count() > 0)
                <section class="section-line" id="reviews">
                    <div class="eyebrow">Trusted On Stage</div>
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:8px;">
                        <div style="display:flex;align-items:center;flex-wrap:wrap;gap:12px;">
                            <h2 style="margin:0;display:inline-block;vertical-align:middle;cursor:pointer;" onclick="openAllReviewsModal()" title="Click to view all reviews">MyReviews</h2>
                            <button type="button" onclick="openAllReviewsModal()" style="display:inline-flex;align-items:center;gap:6px;background:var(--soft);border:1px solid var(--line);color:var(--ink);padding:6px 14px;border-radius:99px;font-size:13px;font-weight:700;cursor:pointer;transition:all .2s;" title="Click to view all reviews">
                                <span style="color:#FDC204;font-size:14px;">★ {{ number_format($avgRating, 1) }}</span>
                                <span style="color:var(--muted);">•</span>
                                <span>{{ $reviewsCount }} {{ Str::plural('Review', $reviewsCount) }}</span>
                                <span style="font-size:11px;color:var(--accent-ink);margin-left:2px;font-weight:800;">(View All) →</span>
                            </button>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <button type="button" id="revPrevBtn" onclick="slideReviews(-1)" aria-label="Previous Reviews" style="width:36px;height:36px;border-radius:50%;border:1px solid var(--line);background:var(--surface);color:var(--ink);display:grid;place-items:center;font-size:13px;cursor:pointer;transition:all .2s;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                                ◀
                            </button>
                            <button type="button" id="revNextBtn" onclick="slideReviews(1)" aria-label="Next Reviews" style="width:36px;height:36px;border-radius:50%;border:1px solid var(--line);background:var(--surface);color:var(--ink);display:grid;place-items:center;font-size:13px;cursor:pointer;transition:all .2s;box-shadow:0 1px 4px rgba(0,0,0,0.04);">
                                ▶
                            </button>
                        </div>
                    </div>
                    <p style="font-size:13px;color:var(--muted);margin-top:6px">
                        Rated {{ number_format($avgRating, 1) }} — trusted on stage, every time. Showing 2 reviews per slide. Click review count to see all.
                    </p>

                    <!-- Reviews Carousel Track (2 shown at one time on desktop, 1 on mobile) -->
                    <div class="reviews-carousel-wrapper" id="reviewsCarouselBox">
                        <div class="reviews-carousel-track" id="reviewsCarouselTrack">
                            @foreach($reviewsList as $rev)
                                <div class="review-slide-card">
                                    <div>
                                        <div style="display:flex;justify-content:space-between;align-items:center;">
                                            <div class="stars" style="color:#FDC204;letter-spacing:2px;font-size:15px;">
                                                @for($i = 1; $i <= 5; $i++)
                                                    {{ $i <= round($rev->rating ?? 5) ? '★' : '☆' }}
                                                @endfor
                                            </div>
                                            @if(!empty($rev->created_at))
                                                <span style="font-size:11px;color:var(--muted)">{{ \Carbon\Carbon::parse($rev->created_at)->format('M Y') }}</span>
                                            @endif
                                        </div>
                                        <p style="font-size:13.5px;font-weight:600;color:var(--ink);margin-top:12px;line-height:1.6;font-style:italic;">
                                            “{{ $rev->comment }}”
                                        </p>
                                    </div>
                                    <div class="who" style="margin-top:14px;padding-top:12px;border-top:1px dashed var(--line);font-size:12px;color:var(--muted);display:flex;gap:8px;align-items:center;">
                                        <span>🇰🇪</span>
                                        <div>
                                            <strong style="color:var(--ink);font-size:13px;display:block;">{{ $rev->client_name ?: 'Verified Client' }}</strong>
                                            <span>{{ $rev->event_type ?: 'Event Organizer' }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- 7. JOURNAL (Career Stories) -->
            @if(count($displayJourneyBlogs) > 0)
                <section class="section-line" id="journal">
                    <div class="eyebrow">AfriCrew Blogs</div>
                    <h2 style="margin-top:8px">Journal</h2>
                    <p style="font-size:13px;color:var(--muted);margin-top:6px">
                        {{ count($displayJourneyBlogs) }} verified career {{ Str::plural('story', count($displayJourneyBlogs)) }} published.
                    </p>
                    <div class="journal-grid">
                        @foreach($displayJourneyBlogs as $bIdx => $blog)
                            @php
                                $bTitle = $blog['title'] ?? 'Untitled Story';
                                $bTag = $blog['tag'] ?? 'Career';
                                $bDate = $blog['date'] ?? now()->format('d M Y');
                                $bExcerpt = !empty($blog['excerpt']) ? $blog['excerpt'] : Str::limit(strip_tags($blog['story'] ?? ''), 120);
                                $bImg = $blog['image'] ?? ($blog['photo'] ?? null);
                                if (empty($bImg)) {
                                    $bImg = asset('images/hero_event_ushers.jpg');
                                }
                                $bId = $blog['id'] ?? ('j-' . $bIdx);
                            @endphp
                            <article class="jcard" onclick="openStoryModal('{{ $bId }}')" style="cursor:pointer;">
                                <img src="{{ $bImg }}" alt="{{ $bTitle }}" loading="lazy">
                                <div class="body">
                                    <div style="font-size:11px;color:var(--muted)">{{ $bDate }} • {{ $bTag }}</div>
                                    <strong style="display:block;margin-top:4px;font-size:14px;color:var(--ink);">{{ $bTitle }}</strong>
                                    <p style="font-size:12px;color:var(--muted);margin-top:4px;line-height:1.5;">{{ $bExcerpt }}</p>
                                </div>

                                <!-- Hidden story payload -->
                                <div id="story-payload-{{ $bId }}" class="hidden"
                                    data-title="{{ e($bTitle) }}"
                                    data-tag="{{ e($bTag) }}"
                                    data-date="{{ e($bDate) }}"
                                    data-image="{{ e($bImg) }}"
                                    data-story="{{ e($blog['story'] ?? '') }}">
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- 8. CLOSING (MyStats & Parting Shots) -->
            <section class="section-line" id="closing" style="padding-bottom:48px">
                <div class="eyebrow">Performance View</div>
                <h2 style="margin-top:8px">MyStats</h2>
                
                <div class="stats-grid">
                    <div class="stat-cell"><div class="num">{{ $eventsDone }}+</div><div class="label">Events Done</div></div>
                    <div class="stat-cell"><div class="num">{{ number_format($avgRating, 1) }} ★</div><div class="label">Avg. Rating</div></div>
                    <div class="stat-cell"><div class="num">100%</div><div class="label">On-Time Rate</div></div>
                    <div class="stat-cell"><div class="num">{{ $yearsExp }}+</div><div class="label">Years Exp</div></div>
                </div>

                <div class="parting">
                    <div class="parting-top">
                        <h3>Let’s Connect</h3>
                        <span class="parting-badge">PARTING SHOTS</span>
                    </div>
                    <p>Available for assignments and event crewing across {{ $locationStr }}. Let’s connect to discuss dates, requirements, and secure your event lineup!</p>
                </div>
            </section>

        </div>

        <!-- ASIDE: STICKY LEAD CAPTURE WIDGET -->
        <aside class="float-card" id="floatCard">
            <div class="float-head">
                <img src="{{ $photoUrl ?: asset('images/default_avatar.jpg') }}" alt="{{ $displayName }}">
                <div>
                    <h3 style="margin:0;font-size:18px">Hi, Meet {{ $displayName }}</h3>
                    <small>{{ $role }} • {{ $professional->city ?: 'Nairobi' }}</small>
                </div>
            </div>

            <div class="lead">
                <label>Which event you are hiring this crew</label>
                <input type="text" id="eventNameInput" name="event_name" placeholder="e.g. Wedding, Corporate Gala, Concert..." autocomplete="off">
                <input type="hidden" id="serviceSelect" value="{{ count($backendExpertises) ? $backendExpertises[0]['name'] : $role }}">

                <label>Date of the Gig / Event</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <div id="fromDateTrigger" role="button" tabindex="0" style="position:relative;border:1px solid #E2E8F0;border-radius:14px;padding:8px 11px;cursor:pointer;background:var(--surface);transition:border-color 0.2s;">
                        <span style="display:block;font-size:10px;font-weight:800;letter-spacing:.06em;color:var(--muted);text-transform:uppercase;margin-bottom:2px;">From Date</span>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:4px;">
                            <span id="fromDateText" style="font-weight:700;font-size:12.5px;color:var(--ink);">Select date</span>
                            <span style="font-size:11px;color:var(--muted)">📅</span>
                        </div>
                    </div>
                    <div id="toDateTrigger" role="button" tabindex="0" style="position:relative;border:1px solid #E2E8F0;border-radius:14px;padding:8px 11px;cursor:pointer;background:var(--surface);transition:border-color 0.2s;">
                        <span style="display:block;font-size:10px;font-weight:800;letter-spacing:.06em;color:var(--muted);text-transform:uppercase;margin-bottom:2px;">To Date</span>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:4px;">
                            <span id="toDateText" style="font-weight:700;font-size:12.5px;color:var(--ink);">Select date</span>
                            <span style="font-size:11px;color:var(--muted)">📅</span>
                        </div>
                    </div>
                </div>

                <!-- Mini Date Range Calendar Picker -->
                <div id="miniCal" style="display:none;margin-top:8px;border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--surface);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                        <button type="button" id="calPrev" style="background:none;border:0;font-weight:bold;color:var(--ink);cursor:pointer;">◀</button>
                        <strong id="calMonthYear" style="font-size:13px">December 2026</strong>
                        <button type="button" id="calNext" style="background:none;border:0;font-weight:bold;color:var(--ink);cursor:pointer;">▶</button>
                    </div>
                    <div id="calGrid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;text-align:center;font-size:12px"></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px">
                        <small id="calHint" style="color:var(--muted)">Select From date, then To date</small>
                        <button type="button" id="calDone" style="background:linear-gradient(90deg,#FD8804,#FC0464);color:#fff;border:0;border-radius:99px;padding:8px 16px;font-size:12px;font-weight:800;cursor:pointer;">Done ✓</button>
                    </div>
                </div>

                <div id="selectedDates" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px"></div>
                <small style="font-size:11px;color:var(--muted)">Choose your event From date and To date</small>

                <label>Venue</label>
                <select id="venueSelect">
                    @foreach($workingCities as $wc)
                        <option>{{ $wc }}, {{ $professional->country ?: 'Kenya' }}</option>
                    @endforeach
                    <option>Other — tell us after sign in</option>
                </select>
            </div>

            @if($isSelf)
                <div style="margin-top:14px;padding:14px;border-radius:16px;background:#FFF1F2;border:1px solid #FECDD3;text-align:center;">
                    <div style="font-size:12px;font-weight:800;color:#9F1239;margin-bottom:3px;">★ Your Public Crew Profile</div>
                    <p style="font-size:11px;color:#BE123C;margin:0 0 10px 0;line-height:1.4;">This is your public showcase. Crew members cannot hire themselves.</p>
                    <a href="{{ route('professional.profile') }}" class="brand-gradient" style="display:inline-flex;align-items:center;justify-content:center;gap:6px;width:100%;padding:10px 16px;background:#0F172A;color:#FFFFFF;border-radius:12px;font-size:12px;font-weight:800;text-decoration:none;box-shadow:0 4px 12px rgba(15,23,42,0.25);">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        <span>Edit MyProfile</span>
                    </a>
                </div>
            @else
                <div class="btn-row" style="display:flex;gap:10px;margin-top:12px">
                    <button class="add-team" id="addTeamBtn">+ Add to Team</button>
                    <button class="connect" id="floatConnect">Connect</button>
                </div>
            @endif
        </aside>
    </div>

    <div id="floatAnchor"></div>

    <!-- FLOATING CONNECT BUBBLE (MOBILE) -->
    @if($isSelf)
        <a href="{{ route('professional.profile') }}" class="connect-bubble brand-gradient" id="connectBubble" style="text-decoration:none;background:#0F172A;">Edit Profile</a>
    @else
        <button class="connect-bubble" id="connectBubble">Connect</button>
    @endif

    <!-- TOAST -->
    <div class="toast" id="toast"></div>

    <!-- STORY READER MODAL -->
    <div id="story-modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.85);z-index:9999;backdrop-filter:blur(10px);align-items:center;justify-content:center;padding:16px;">
        <div style="background:var(--surface);border:1px solid var(--line);border-radius:24px;max-width:680px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);padding:24px;position:relative;color:var(--ink);">
            <button type="button" onclick="closeStoryModal()" style="position:absolute;top:16px;right:16px;background:var(--soft);color:var(--ink);border:0;border-radius:50%;width:36px;height:36px;font-size:18px;display:grid;place-items:center;cursor:pointer;">✕</button>
            <div id="story-modal-img-wrap" style="width:100%;height:240px;border-radius:16px;overflow:hidden;margin-bottom:16px;background:#111;">
                <img id="story-modal-img" src="" alt="Story Cover" style="width:100%;height:100%;object-fit:cover;">
            </div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                <span id="story-modal-tag" style="background:linear-gradient(90deg,#FD8804,#FC0464);color:#fff;font-size:11px;font-weight:800;padding:4px 10px;border-radius:99px;">Tag</span>
                <span id="story-modal-date" style="font-size:12px;color:var(--muted)">Date</span>
            </div>
            <h2 id="story-modal-title" style="font-size:22px;font-weight:900;margin:0 0 16px;line-height:1.25;color:var(--ink);">Title</h2>
            <div id="story-modal-body" style="font-size:14px;line-height:1.75;color:var(--ink);white-space:pre-line;">Body</div>
        </div>
    </div>

    <!-- ALL REVIEWS MODAL -->
    <div id="all-reviews-modal-overlay" onclick="closeAllReviewsModal()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.8);z-index:9999;backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:16px;">
        <div style="background:var(--surface);border:1px solid var(--line);border-radius:24px;max-width:680px;width:100%;max-height:85vh;overflow-y:auto;box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);padding:24px;position:relative;color:var(--ink);" onclick="event.stopPropagation()">
            <button type="button" onclick="closeAllReviewsModal()" style="position:absolute;top:18px;right:18px;background:var(--soft);color:var(--ink);border:1px solid var(--line);border-radius:50%;width:36px;height:36px;font-size:16px;display:grid;place-items:center;cursor:pointer;font-weight:700;">✕</button>
            
            <div style="margin-bottom:6px;">
                <span style="font-size:11px;font-weight:800;letter-spacing:.14em;color:var(--accent-ink);text-transform:uppercase;">CLIENT TESTIMONIALS</span>
            </div>
            
            <div style="display:flex;align-items:baseline;gap:12px;margin-bottom:18px;flex-wrap:wrap;">
                <h2 style="font-size:24px;font-weight:900;margin:0;color:var(--ink);">All Reviews</h2>
                <span style="background:var(--soft);border:1px solid var(--line);padding:4px 12px;border-radius:99px;font-size:12px;font-weight:700;color:var(--ink);">
                    ★ {{ number_format($avgRating, 1) }} • {{ $reviewsCount }} {{ Str::plural('Review', $reviewsCount) }}
                </span>
            </div>
            
            <div style="display:flex;flex-direction:column;gap:14px;">
                @forelse($reviewsList as $rev)
                    <div style="background:var(--soft);border:1px solid var(--line);border-radius:16px;padding:18px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <div class="stars" style="color:#FDC204;letter-spacing:2px;font-size:15px;">
                                @for($i = 1; $i <= 5; $i++)
                                    {{ $i <= round($rev->rating ?? 5) ? '★' : '☆' }}
                                @endfor
                            </div>
                            @if(!empty($rev->created_at))
                                <span style="font-size:11px;color:var(--muted)">{{ \Carbon\Carbon::parse($rev->created_at)->format('d M Y') }}</span>
                            @endif
                        </div>
                        <p style="font-size:13.5px;line-height:1.6;font-weight:600;color:var(--ink);margin:0 0 12px;font-style:italic;">
                            “{{ $rev->comment }}”
                        </p>
                        <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted);border-top:1px dashed var(--line);padding-top:10px;">
                            <span>🇰🇪</span>
                            <div>
                                <strong style="color:var(--ink);font-size:13px;display:block;">{{ $rev->client_name ?: 'Verified Client' }}</strong>
                                <span>{{ $rev->event_type ?: 'Event Organizer' }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="text-align:center;padding:36px 16px;color:var(--muted);background:var(--soft);border:1px dashed var(--line);border-radius:16px;">
                        <div style="font-size:32px;color:#FDC204;margin-bottom:8px;">★</div>
                        <strong style="color:var(--ink);font-size:15px;display:block;">No client reviews yet</strong>
                        <p style="font-size:13px;margin:6px 0 0;line-height:1.5;">Book {{ $displayName }} for your next event and be the first client to leave a review!</p>
                    </div>
                @endforelse
            </div>
            
            <div style="margin-top:20px;text-align:right;">
                <button type="button" onclick="closeAllReviewsModal()" style="background:var(--ink);color:#fff;border:0;padding:10px 22px;border-radius:99px;font-size:13px;font-weight:700;cursor:pointer;">Close</button>
            </div>
        </div>
    </div>

    <!-- PER DIEM RATE BANDS MODAL -->
    <div id="rate-bands-modal-overlay" onclick="closeRateBandsModal()" style="display:none;position:fixed;inset:0;background:rgba(10,15,26,0.78);z-index:99999;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:16px;">
        <div style="background:#0D1424;border:1px solid rgba(255,255,255,0.14);border-radius:24px;max-width:430px;width:100%;box-shadow:0 25px 60px -15px rgba(0,0,0,0.85);padding:24px 22px 22px;position:relative;color:#F9FAFB;box-sizing:border-box;" onclick="event.stopPropagation()">
            
            <!-- Header -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:40px;height:40px;border-radius:50%;background:#1C2638;border:1px solid rgba(255,255,255,0.15);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
                        💳
                    </div>
                    <div>
                        <h3 style="font-size:16.5px;font-weight:800;color:#FFFFFF;margin:0;line-height:1.2;">Per Diem Rate Bands</h3>
                        <span style="font-size:12px;color:#8B9BB4;font-weight:500;">Standard rate tier reference</span>
                    </div>
                </div>
                <button type="button" onclick="closeRateBandsModal()" aria-label="Close" style="width:32px;height:32px;border-radius:50%;background:#1C2638;border:1px solid rgba(255,255,255,0.12);color:#8B9BB4;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.color='#FFFFFF';this.style.background='#28354D';" onmouseout="this.style.color='#8B9BB4';this.style.background='#1C2638';">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Rate Tiers List -->
            @php
                $talentFirstName = strtoupper(explode(' ', trim($displayName))[0]);
                $rateTiers = [
                    ['tier' => 1, 'label' => 'up to ' . $currency . ' 5,000', 'symbol' => '£ $'],
                    ['tier' => 2, 'label' => $currency . ' 5,001–8,000', 'symbol' => '£ $$'],
                    ['tier' => 3, 'label' => $currency . ' 8,001–12,000', 'symbol' => '£ $$$'],
                    ['tier' => 4, 'label' => $currency . ' 12,001–50,000', 'symbol' => '£ $$$$'],
                    ['tier' => 5, 'label' => $currency . ' 50,001–100,000', 'symbol' => '£ $$$$$'],
                ];
            @endphp

            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach($rateTiers as $t)
                    @php
                        $isActive = ($bandTier === $t['tier']);
                    @endphp
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-radius:14px;box-sizing:border-box;{{ $isActive ? 'background:rgba(245,158,11,0.06);border:1.5px solid #F59E0B;' : 'background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.1);' }}">
                        <div style="display:flex;align-items:center;gap:14px;">
                            <div style="width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12.5px;font-weight:800;flex-shrink:0;{{ $isActive ? 'background:#F59E0B;color:#0B0F1A;' : 'background:#1C2638;color:#8B9BB4;' }}">
                                {{ $t['tier'] }}
                            </div>
                            <div>
                                <div style="font-size:13.5px;font-weight:700;color:#FFFFFF;letter-spacing:0.2px;">
                                    {{ $t['label'] }}
                                </div>
                                @if($isActive)
                                    <div style="font-size:10px;font-weight:800;color:#F59E0B;letter-spacing:0.5px;margin-top:2px;text-transform:uppercase;">
                                        • {{ $talentFirstName }}'S BAND
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div style="font-size:14px;font-weight:800;color:#F59E0B;letter-spacing:1px;white-space:nowrap;font-family:system-ui,-apple-system,sans-serif;">
                            {{ $t['symbol'] }}
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Got It CTA Button -->
            <button type="button" onclick="closeRateBandsModal()" style="margin-top:18px;width:100%;height:46px;background:linear-gradient(90deg,#FD8804,#FC0464);color:#FFFFFF;border:0;border-radius:14px;font-size:13.5px;font-weight:800;letter-spacing:0.6px;text-transform:uppercase;cursor:pointer;box-shadow:0 4px 14px rgba(252,4,100,0.25);transition:opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                GOT IT
            </button>

        </div>
    </div>

</div>

<!-- SCRIPTS MATCHING AFRICREW MYCV RELEASE -->
<script>
// Enforce light theme
document.documentElement.dataset.theme = 'light';
localStorage.setItem('africrew_mycv_theme', 'light');

// Share top toggle
const shareBtn = document.getElementById('shareBtn');
const shareDrop = document.getElementById('shareDrop');
if (shareBtn && shareDrop) {
    shareBtn.onclick = (e) => {
        e.stopPropagation();
        shareDrop.classList.toggle('open');
    };
}

document.addEventListener('click', (e) => {
    if (shareDrop && !e.target.closest('#shareDrop') && !e.target.closest('#shareBtn')) {
        shareDrop.classList.remove('open');
    }
});

// Submenu intersection observer
const publicHeader = document.getElementById('public-header');
function syncSubmenuOffset() {
    if (!publicHeader) return;
    const headerHeight = Math.ceil(publicHeader.getBoundingClientRect().height);
    document.documentElement.style.setProperty('--header-h', `${headerHeight}px`);
}
syncSubmenuOffset();
window.addEventListener('resize', syncSubmenuOffset, { passive: true });
if (publicHeader && 'ResizeObserver' in window) {
    new ResizeObserver(syncSubmenuOffset).observe(publicHeader);
}

const links = document.querySelectorAll('.submenu a');
const obs = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            let active = null;
            links.forEach((a) => {
                const on = a.getAttribute('href') === '#' + entry.target.id;
                a.classList.toggle('active', on);
                if (on) active = a;
            });
            if (active && window.innerWidth <= 700) {
                active.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        }
    });
}, { rootMargin: '-160px 0px -60% 0px' });

document.querySelectorAll('.content section[id]').forEach((s) => {
    if (s.id !== 'closing') obs.observe(s);
});

// Responsive float placement
const floatCard = document.getElementById('floatCard');
const anchor = document.getElementById('floatAnchor');
const page = document.querySelector('.page');

function placeFloat() {
    if (!floatCard || !anchor || !page) return;
    if (window.innerWidth <= 900) {
        if (floatCard.parentNode !== anchor) {
            anchor.appendChild(floatCard);
            floatCard.style.position = 'static';
            floatCard.style.margin = '0 16px 16px';
        }
    } else {
        if (floatCard.parentNode !== page) {
            page.appendChild(floatCard);
            floatCard.style.margin = '';
            floatCard.style.position = 'sticky';
        }
    }
}
placeFloat();
window.addEventListener('resize', placeFloat);

// Mobile Floating Connect Bubble
const bubble = document.getElementById('connectBubble');
function onScroll() {
    if (!bubble || !floatCard) return;
    if (window.innerWidth > 900) {
        bubble.classList.remove('show');
        return;
    }
    let r = floatCard.getBoundingClientRect();
    if (r.bottom < 80) bubble.classList.add('show');
    else bubble.classList.remove('show');
}
window.addEventListener('scroll', onScroll, { passive: true });
if (bubble && floatCard) {
    bubble.onclick = () => floatCard.scrollIntoView({ behavior: 'smooth' });
}

// Expertise Switcher Data from Blade (3 cards in 1 row)
const expData = @json($backendExpertises);
const serviceSelect = document.getElementById('serviceSelect');

function selectExpertise(idx) {
    document.querySelectorAll('.exp-col-card, .exp-col').forEach((c, i) => {
        c.classList.toggle('active', i === idx);
    });
    const data = expData[idx] || expData[0];
    if (data && serviceSelect) {
        serviceSelect.value = data.name;
    }
}

document.querySelectorAll('.exp-col-card, .exp-col').forEach((col, idx) => {
    col.addEventListener('click', () => selectExpertise(idx));
});

// Lead capture action toast & seamless routing into hiring flow
function leadToast(action) {
    if ({{ $isSelf ? 'true' : 'false' }}) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Your Own Profile',
                text: 'You cannot hire or book yourself.',
                confirmButtonColor: '#FF6B00'
            });
        } else {
            alert('You cannot hire yourself.');
        }
        return;
    }

    const eventName = document.getElementById('eventNameInput') ? document.getElementById('eventNameInput').value.trim() : '';
    const s = serviceSelect ? serviceSelect.value : '{{ $role }}';
    const dFmt = (window.selectedDates && window.selectedDates.length ? 'From ' + fmtDate(window.selectedDates[0]) + ' to ' + fmtDate(window.selectedDates[1] || window.selectedDates[0]) : 'date to confirm');
    const dRaw = (window.selectedDates && window.selectedDates.length ? fmtDate(window.selectedDates[0]) + ' - ' + fmtDate(window.selectedDates[1] || window.selectedDates[0]) : '');
    const v = document.getElementById('venueSelect') ? document.getElementById('venueSelect').value : '';
    const t = document.getElementById('toast');
    if (t) {
        const displayEvent = eventName ? eventName + ' • ' : '';
        t.textContent = action + ' saved: ' + displayEvent + dFmt + ' • ' + v + ' — Proceeding to Book Crew...';
        t.style.display = 'block';
    }
    const targetUrl = '{{ route("hire.create") }}?crew={{ $professional->id }}&category=' + encodeURIComponent('{{ $role }}') + '&service=' + encodeURIComponent(s) + (eventName ? '&event_name=' + encodeURIComponent(eventName) : '') + (dRaw ? '&dates=' + encodeURIComponent(dRaw) : '') + '&location=' + encodeURIComponent(v);
    setTimeout(() => {
        window.location.href = targetUrl;
    }, 1200);
}

const addTeamBtn = document.getElementById('addTeamBtn');
if (addTeamBtn) addTeamBtn.onclick = () => leadToast('Add to Team');

const floatConnect = document.getElementById('floatConnect');
if (floatConnect) floatConnect.onclick = () => leadToast('Inquiry');

// Date range calendar picker (From Date & To Date)
let selectedDates = [];
window.selectedDates = selectedDates;
let activeCalTarget = 'from';
const initialCalendarDate = new Date();
let calYear = initialCalendarDate.getFullYear(), calMonth = initialCalendarDate.getMonth();

function fmtDate(d) {
    const dt = new Date(d + 'T00:00:00');
    return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function minEventDateIso() {
    const date = new Date();
    date.setHours(0, 0, 0, 0);
    date.setDate(date.getDate() + 1);
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
}

function countRangeDays(start, end) {
    const from = new Date(start + 'T00:00:00');
    const to = new Date(end + 'T00:00:00');
    const fromUtc = Date.UTC(from.getFullYear(), from.getMonth(), from.getDate());
    const toUtc = Date.UTC(to.getFullYear(), to.getMonth(), to.getDate());
    return Math.max(1, Math.round((toUtc - fromUtc) / 86400000) + 1);
}

function syncTriggerHighlight() {
    const fromBox = document.getElementById('fromDateTrigger');
    const toBox = document.getElementById('toDateTrigger');
    const miniCal = document.getElementById('miniCal');
    const isOpen = miniCal && miniCal.style.display === 'block';
    if (fromBox) {
        fromBox.style.borderColor = (isOpen && activeCalTarget === 'from') ? '#FC0464' : '#E2E8F0';
    }
    if (toBox) {
        toBox.style.borderColor = (isOpen && activeCalTarget === 'to') ? '#FC0464' : '#E2E8F0';
    }
}

function renderDates() {
    const box = document.getElementById('selectedDates');
    const fromText = document.getElementById('fromDateText');
    const toText = document.getElementById('toDateText');
    const hint = document.getElementById('calHint');
    if (!box || !fromText || !toText) return;

    const from = selectedDates[0] || '';
    const to = selectedDates[1] || '';

    fromText.textContent = from ? fmtDate(from) : 'Select date';
    fromText.style.color = from ? 'var(--ink)' : 'var(--muted)';
    toText.textContent = to ? fmtDate(to) : 'Select date';
    toText.style.color = to ? 'var(--ink)' : 'var(--muted)';

    if (!from) {
        box.innerHTML = '';
        if (hint) hint.textContent = activeCalTarget === 'from' ? 'Tap a date for From Date' : 'Select From Date first';
        syncTriggerHighlight();
        return;
    }

    const daysBadge = to ? ('<span style="background:#FFF1F2;border:1px solid #FECDD3;color:#BE123C;padding:3px 8px;border-radius:99px;font-size:11px;font-weight:800;">' + countRangeDays(from, to) + ' ' + (countRangeDays(from, to) === 1 ? 'Day' : 'Days') + '</span>') : '';
    box.innerHTML = '<span style="background:var(--soft);border:1px solid var(--line);padding:3px 8px;border-radius:99px;font-size:11px;font-weight:700;">From: ' + fmtDate(from) + '</span>' +
        '<span style="background:var(--soft);border:1px solid var(--line);padding:3px 8px;border-radius:99px;font-size:11px;font-weight:700;">To: ' + (to ? fmtDate(to) : 'Select date') + '</span>' +
        daysBadge;

    if (hint) {
        if (to) {
            hint.textContent = countRangeDays(from, to) + ' days selected, inclusive';
        } else {
            hint.textContent = activeCalTarget === 'to' ? 'Now tap a date for To Date' : 'Tap a date for From Date';
        }
    }
    syncTriggerHighlight();
}

function renderCal() {
    const grid = document.getElementById('calGrid');
    const my = document.getElementById('calMonthYear');
    if (!grid || !my) return;
    
    const mNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    my.textContent = mNames[calMonth] + ' ' + calYear;
    
    const firstDay = new Date(calYear, calMonth, 1).getDay();
    const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();
    const minDate = minEventDateIso();
    
    let h = '<div style="font-weight:700;color:var(--muted)">Su</div><div style="font-weight:700;color:var(--muted)">Mo</div><div style="font-weight:700;color:var(--muted)">Tu</div><div style="font-weight:700;color:var(--muted)">We</div><div style="font-weight:700;color:var(--muted)">Th</div><div style="font-weight:700;color:var(--muted)">Fr</div><div style="font-weight:700;color:var(--muted)">Sa</div>';
    
    for (let i = 0; i < firstDay; i++) {
        h += '<div></div>';
    }
    
    for (let d = 1; d <= daysInMonth; d++) {
        const iso = calYear + '-' + String(calMonth + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
        const disabled = iso < minDate;
        const from = selectedDates[0] || '';
        const to = selectedDates[1] || from;
        const inRange = !!from && iso >= from && iso <= to;
        const isEndpoint = iso === from || (selectedDates[1] && iso === selectedDates[1]);
        const background = isEndpoint ? 'linear-gradient(90deg,#FD8804,#FC0464)' : (inRange ? 'rgba(253,136,4,0.18)' : 'var(--soft)');
        const color = isEndpoint ? '#fff' : 'var(--ink)';
        h += '<button type="button" data-d="' + iso + '" aria-label="' + iso + '" aria-pressed="' + (inRange ? 'true' : 'false') + '"' + (disabled ? ' disabled' : '') + ' style="padding:6px 0;border-radius:99px;border:0;cursor:' + (disabled ? 'not-allowed' : 'pointer') + ';touch-action:manipulation;background:' + background + ';color:' + color + ';font-weight:600;opacity:' + (disabled ? '0.4' : '1') + '">' + d + '</button>';
    }
    grid.innerHTML = h;
    
    grid.querySelectorAll('button[data-d]').forEach(b => {
        b.onclick = (ev) => {
            ev.stopPropagation();
            toggleDate(b.dataset.d);
        };
    });
}

function toggleDate(iso) {
    if (iso < minEventDateIso()) return;

    const currentFrom = selectedDates[0] || '';
    const currentTo = selectedDates[1] || '';

    if (activeCalTarget === 'from') {
        if (currentTo && iso <= currentTo) {
            selectedDates = [iso, currentTo];
        } else {
            selectedDates = [iso];
        }
        activeCalTarget = 'to';
    } else {
        if (!currentFrom) {
            selectedDates = [iso];
            activeCalTarget = 'to';
        } else if (iso < currentFrom) {
            selectedDates = [iso, currentFrom];
        } else {
            selectedDates = [currentFrom, iso];
        }
    }

    window.selectedDates = selectedDates;
    renderDates();
    renderCal();
}

const fromDateTriggerEl = document.getElementById('fromDateTrigger');
const toDateTriggerEl = document.getElementById('toDateTrigger');
const miniCalEl = document.getElementById('miniCal');

function openCalFor(target) {
    if (!miniCalEl) return;
    const isHidden = miniCalEl.style.display === 'none' || miniCalEl.style.display === '';
    if (!isHidden && activeCalTarget === target) {
        miniCalEl.style.display = 'none';
        syncTriggerHighlight();
        return;
    }
    activeCalTarget = target;
    const refIso = target === 'to' ? (selectedDates[1] || selectedDates[0]) : selectedDates[0];
    if (refIso) {
        const refDt = new Date(refIso + 'T00:00:00');
        if (!isNaN(refDt.getTime())) {
            calYear = refDt.getFullYear();
            calMonth = refDt.getMonth();
        }
    }
    miniCalEl.style.display = 'block';
    renderDates();
    renderCal();
}

if (fromDateTriggerEl) {
    fromDateTriggerEl.onclick = (ev) => {
        ev.stopPropagation();
        openCalFor('from');
    };
}
if (toDateTriggerEl) {
    toDateTriggerEl.onclick = (ev) => {
        ev.stopPropagation();
        openCalFor('to');
    };
}

const calPrevEl = document.getElementById('calPrev');
if (calPrevEl) calPrevEl.onclick = (ev) => {
    ev.stopPropagation();
    calMonth--;
    if (calMonth < 0) { calMonth = 11; calYear--; }
    renderCal();
};

const calNextEl = document.getElementById('calNext');
if (calNextEl) calNextEl.onclick = (ev) => {
    ev.stopPropagation();
    calMonth++;
    if (calMonth > 11) { calMonth = 0; calYear++; }
    renderCal();
};

const calDoneEl = document.getElementById('calDone');
if (calDoneEl && miniCalEl) {
    calDoneEl.onclick = (ev) => {
        ev.stopPropagation();
        miniCalEl.style.display = 'none';
        syncTriggerHighlight();
    };
}
renderDates();
renderCal();

// Favourite Heart Button
const favBtn = document.getElementById('favBtn');
if (favBtn) {
    favBtn.onclick = () => {
        const isSaved = favBtn.classList.toggle('saved');
        const path = favBtn.querySelector('path');
        if (path) {
            path.setAttribute('fill', isSaved ? '#FC0464' : 'none');
        }
        favBtn.setAttribute('title', isSaved ? 'Saved to favourites' : 'Favourite');
    };
}

// Reviews Carousel & Modal Logic
let currentRevIdx = 0;
function getRevStep() {
    return window.innerWidth <= 700 ? 1 : 2;
}

function slideReviews(dir) {
    const track = document.getElementById('reviewsCarouselTrack');
    if (!track) return;
    const total = track.children.length;
    const step = getRevStep();
    const maxIdx = Math.max(0, total - step);
    if (maxIdx === 0 && dir !== 0) return;

    currentRevIdx += dir;
    if (currentRevIdx < 0) {
        currentRevIdx = maxIdx;
    } else if (currentRevIdx > maxIdx) {
        currentRevIdx = 0;
    }

    const shiftPercent = (100 / step) * currentRevIdx;
    track.style.transform = 'translateX(-' + shiftPercent + '%)';
}

window.addEventListener('resize', () => {
    slideReviews(0);
});

// Touch / Swipe support for Reviews Carousel
(function() {
    const box = document.getElementById('reviewsCarouselBox');
    if (!box) return;
    let startX = 0;
    box.addEventListener('touchstart', (e) => {
        startX = e.touches[0].clientX;
    }, { passive: true });
    box.addEventListener('touchend', (e) => {
        const diffX = e.changedTouches[0].clientX - startX;
        if (Math.abs(diffX) > 40) {
            slideReviews(diffX < 0 ? 1 : -1);
        }
    }, { passive: true });
})();

function openAllReviewsModal() {
    const overlay = document.getElementById('all-reviews-modal-overlay');
    if (overlay) overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeAllReviewsModal() {
    const overlay = document.getElementById('all-reviews-modal-overlay');
    if (overlay) overlay.style.display = 'none';
    document.body.style.overflow = '';
}

if (new URLSearchParams(window.location.search).get('open_reviews') === '1') {
    setTimeout(openAllReviewsModal, 150);
}

// Dynamic MyToday date
(function() {
    try {
        const el = document.getElementById('mytodayDate');
        if (!el) return;
        const d = new Date();
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const yy = String(d.getFullYear()).slice(2);
        el.textContent = dd + '.' + mm + '.' + yy;
    } catch (e) {}
})();

// Auto-adjust header offset to ensure zero visual gap on any device/resolution
(function() {
    function adjustHeaderGap() {
        try {
            const header = document.getElementById('public-header');
            const page = document.getElementById('mycvRoot');
            if (header && page) {
                const hHeight = Math.round(header.getBoundingClientRect().height);
                if (hHeight > 0) {
                    page.style.setProperty('margin-top', hHeight + 'px', 'important');
                }
            }
        } catch (e) {}
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', adjustHeaderGap);
    } else {
        adjustHeaderGap();
    }
    window.addEventListener('load', adjustHeaderGap);
    window.addEventListener('resize', adjustHeaderGap);
})();

// Story Modal Reader
function openStoryModal(id) {
    const payload = document.getElementById('story-payload-' + id);
    if (!payload) return;
    
    document.getElementById('story-modal-title').textContent = payload.dataset.title || '';
    document.getElementById('story-modal-tag').textContent = payload.dataset.tag || 'Story';
    document.getElementById('story-modal-date').textContent = payload.dataset.date || '';
    document.getElementById('story-modal-body').textContent = payload.dataset.story || '';
    
    const imgWrap = document.getElementById('story-modal-img-wrap');
    const img = document.getElementById('story-modal-img');
    if (payload.dataset.image) {
        img.src = payload.dataset.image;
        imgWrap.style.display = 'block';
    } else {
        imgWrap.style.display = 'none';
    }
    
    const overlay = document.getElementById('story-modal-overlay');
    if (overlay) overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeStoryModal() {
    const overlay = document.getElementById('story-modal-overlay');
    if (overlay) overlay.style.display = 'none';
    document.body.style.overflow = '';
}

// Per Diem Rate Bands Modal
function openRateBandsModal() {
    const overlay = document.getElementById('rate-bands-modal-overlay');
    if (overlay) overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeRateBandsModal() {
    const overlay = document.getElementById('rate-bands-modal-overlay');
    if (overlay) overlay.style.display = 'none';
    document.body.style.overflow = '';
}

if (new URLSearchParams(window.location.search).get('open_bands') === '1') {
    setTimeout(openRateBandsModal, 150);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeStoryModal();
        closeAllReviewsModal();
        closeRateBandsModal();
    }
});
</script>
@endsection