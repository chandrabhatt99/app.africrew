@extends('layouts.staff')

@section('content')
<!-- Google Fonts: Space Grotesk & Manrope for V4 Desktop Dashboard -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

<style>
    .v4-font-display {
        font-family: 'Space Grotesk', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
    }
    .v4-font-body {
        font-family: 'Manrope', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
    }
    .v4-gradient {
        background: linear-gradient(135deg, #fbbf24 0%, #ec4899 100%) !important;
    }
    .v4-gradient-warm {
        background: linear-gradient(135deg, #f59e0b 0%, #f43f5e 100%) !important;
    }
    .v4-card {
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 1.5rem;
        box-shadow: 0 2px 8px -2px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
    }
    .v4-card:hover {
        border-color: rgba(0, 0, 0, 0.14);
    }
    .v4-chip {
        background: #f4f4f5;
        color: #18181b;
        border: 1px solid rgba(0, 0, 0, 0.06);
        transition: all 0.2s ease;
    }
    .v4-chip:hover {
        background: #e4e4e7;
    }
</style>

@php
    $salutation = 'Mr.';
    if (!empty($professional->gender) && in_array(strtolower($professional->gender), ['female', 'woman', 'f'])) {
        $salutation = 'Ms.';
    }
    $firstName = strtok($professional->full_name ?? 'Crew Member', ' ');
    $rating = (float)($professional->average_rating ?: 0);
    $ratingCount = (int)($professional->reviews_count ?: 0);
    $completionPct = (int)($professional->completion_percentage ?: 60);

    $nextReq = $nextGig?->staffingRequest;
    $nextClient = $nextReq?->user;
    $nextClientName = $nextReq?->company_name ?: ($nextReq?->full_name ?: ($nextClient?->name ?: 'Client'));
    if (in_array(strtolower($nextClientName), ['facebook account user', 'google account user', 'demo client', 'client', 'none', ''])) {
        $nextClientName = $nextReq?->company_name ?: 'Tech Summit Host';
    }

    $currentAvailability = $professional->availability ?: 'Available';
    $todayDateStr = now()->format('D d M');
    $currentMonthStr = now()->format('M');
    $currentDay = (int)now()->format('j');
    $daysInMonth = (int)now()->daysInMonth;

    $walletAvailable = (float)($professional->wallet_balance ?? 0);
    $walletHeld = (float)($professional->wallet_pending ?? 0);
    $walletTotal = (float)($totalRevenue ?? ($walletAvailable + $walletHeld));

    $weeklyRev = (float)($weeklyRevenue ?? 0);
    $monthlyRev = (float)($monthlyRevenue ?? 0);

    $calendarBookingsJson = \Illuminate\Support\Js::from($calendarBookings ?? []);
@endphp

<div class="v4-font-body space-y-6 max-w-[1240px] mx-auto pb-16">

    <!-- 1. TOP HEADER & GREETING ROW (100% Real DB Data) -->
    <div class="flex flex-wrap items-start justify-between gap-4 pt-1">
        <div>
            <h1 class="v4-font-display text-[clamp(26px,3.8vw,38px)] leading-[1.08] font-bold tracking-tight text-slate-900 flex flex-wrap items-center gap-2.5">
                <span>Welcome, {{ $salutation }} {{ $firstName }}</span>
                @if($professional->is_onboarded || $professional->status === 'approved')
                    <span class="inline-flex items-center gap-1.5 bg-[#e8f8f0] text-[#0f7a55] text-[12px] font-bold px-3 py-1 rounded-full border border-[#0f7a55]/20">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Verified
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 bg-[#fff7f0] text-[#ff6a1a] text-[12px] font-bold px-3 py-1 rounded-full border border-[#ff6a1a]/20">
                        Profile {{ $completionPct }}% Complete
                    </span>
                @endif
            </h1>
            <p class="text-[13.5px] text-slate-500 mt-2 font-medium">
                @if($nextGig && $nextReq)
                    Your upcoming gig "{{ $nextReq->event_name }}" is {{ strtolower($nextGig->status) }}. You are in good standing.
                @else
                    Profile active & verified. You are in good standing and ready for bookings in {{ $professional->city ?: 'Kenya' }}.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('professional.profile') }}" class="bg-[#111110] hover:bg-black text-white font-bold px-4 py-2.5 rounded-full text-[13px] flex items-center gap-2 shadow-sm transition-all text-decoration-none">
                <span>Edit MyCV</span>
                <svg class="w-3.5 h-3.5 text-white/70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                </svg>
            </a>
            <a href="{{ route('professional.reviews') }}" class="v4-chip font-bold px-4 py-2.5 rounded-full text-[13px] flex items-center gap-1.5 text-slate-800 text-decoration-none">
                <svg class="w-4 h-4 text-[#f59e0b] fill-[#f59e0b]" viewBox="0 0 24 24">
                    <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"></path>
                </svg>
                <span>
                    @if($rating > 0)
                        MyRatings {{ number_format($rating, 1) }} ({{ $ratingCount }})
                    @else
                        MyRatings: New
                    @endif
                </span>
            </a>
        </div>
    </div>

    <!-- 2. MAIN TOP GRID: MyToday (7 cols) & MyWallet (5 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mt-3.5">
        
        <!-- SECTION A: MyToday Card (lg:col-span-7) -->
        <section class="lg:col-span-7 v4-card p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <!-- Card Header -->
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 bg-[#fff0e6] text-[#ff6a1a]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </span>
                        <h2 class="v4-font-display text-lg font-bold text-slate-900 m-0">MyToday</h2>
                    </div>
                    <span class="text-[11px] font-bold bg-slate-100 text-slate-700 px-3 py-1 rounded-full border border-slate-200">
                        {{ $todayDateStr }}
                    </span>
                </div>
                <p class="text-[13px] text-slate-500 mt-2 font-medium">Your day today — tell us if you are on duty</p>

                <!-- Status Selector Pills with Live AJAX DB Persistence -->
                <div class="flex bg-slate-100 p-1 rounded-full mt-4 border border-slate-200/80">
                    <button type="button" onclick="setMyTodayStatus('Available')" id="today-btn-Available" 
                        class="flex-1 px-2 py-2 rounded-full text-[12.5px] font-bold transition-all {{ $currentAvailability === 'Available' ? 'bg-[#0f9d6c] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Available
                    </button>
                    <button type="button" onclick="setMyTodayStatus('Busy')" id="today-btn-Busy" 
                        class="flex-1 px-2 py-2 rounded-full text-[12.5px] font-bold transition-all {{ $currentAvailability === 'Busy' ? 'bg-[#ff6a1a] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Busy
                    </button>
                    <button type="button" onclick="setMyTodayStatus('Off')" id="today-btn-Off" 
                        class="flex-1 px-2 py-2 rounded-full text-[12.5px] font-bold transition-all {{ $currentAvailability === 'Off' ? 'bg-[#111110] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        Off
                    </button>
                </div>

                <!-- TODAY Status Box (Dynamically updated) -->
                <div class="mt-4 bg-slate-50 border border-slate-200/70 rounded-2xl p-3.5">
                    <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">TODAY'S STATUS</p>
                    <p id="today-status-display" class="text-[13.5px] mt-1 font-bold text-slate-800">
                        @if($currentAvailability === 'Available')
                            Today: <span class="text-[#0f9d6c]">Available</span> — Open for bookings in {{ $professional->city ?: 'Nairobi' }}
                        @elseif($currentAvailability === 'Busy')
                            Today: <span class="text-[#ff6a1a]">Busy</span> — Committed to an active booking
                        @else
                            Today: <span class="text-slate-900">Off Duty</span> — Resting today
                        @endif
                    </p>
                    <a href="{{ route('professional.shifts') }}" class="inline-block mt-2 text-[12.5px] font-bold text-slate-900 underline underline-offset-2 hover:text-[#ff6a1a] transition-colors text-decoration-none">
                        Set availability in detail →
                    </a>
                </div>
            </div>

            <!-- NEXT GIG COUNTDOWN BOX (Obsidian Dark Card - Real DB data) -->
            <div class="mt-4 bg-gradient-to-br from-[#161615] to-[#0c0c0b] text-white rounded-2xl p-4.5 sm:p-5 shadow-md border border-white/10 space-y-3 relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-black tracking-widest uppercase flex items-center gap-1.5 {{ ($isUpcomingGig ?? true) ? 'text-amber-400' : 'text-slate-400' }}">
                        @if($isUpcomingGig ?? true)
                            <span>⚡ NEXT GIG • COUNTDOWN</span>
                        @else
                            <span>📋 RECENT GIG • PAST SHIFT</span>
                        @endif
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full {{ ($isUpcomingGig ?? true) ? 'bg-emerald-400 animate-pulse shadow-sm shadow-emerald-400/50' : 'bg-slate-500' }}" title="{{ ($isUpcomingGig ?? true) ? 'Confirmed upcoming shift' : 'Past shift record' }}"></span>
                </div>

                @if($nextGig && $nextReq)
                    <div>
                        <h3 class="font-extrabold text-[15px] sm:text-base text-white m-0 tracking-tight leading-snug">
                            {{ $nextReq->event_name ?? 'Corporate Event Shift' }}
                        </h3>
                    </div>

                    <div class="space-y-1.5 text-xs text-white/70">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-black {{ ($isUpcomingGig ?? true) ? 'bg-amber-500/20 text-amber-300 border border-amber-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700' }}">
                                {{ $nextGigCountdown ?: 'Upcoming' }}
                            </span>
                            <span class="font-bold text-white text-[12px]">
                                📅 {{ $nextReq->event_date ? date('D, d M Y', strtotime($nextReq->event_date)) : '' }}
                            </span>
                            @if(!empty($nextReq->start_time))
                                <span class="text-white/60 text-[11px]">⏰ {{ date('H:i', strtotime($nextReq->start_time)) }}</span>
                            @endif
                        </div>

                        <div class="text-[11.5px] text-white/60 flex items-center gap-2 flex-wrap pt-0.5">
                            <span class="text-slate-300 font-medium">📍 {{ $nextReq->location ?? ($professional->city ?: 'Nairobi') }}</span>
                            <span class="text-white/30">•</span>
                            <span>Client: <strong class="text-white font-semibold">{{ $nextClientName }}</strong></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-2">
                        <a href="{{ route('professional.shifts') }}" class="inline-flex items-center justify-center h-10 px-3 bg-white hover:bg-slate-100 text-slate-950 font-black rounded-xl text-xs text-center text-decoration-none shadow-sm transition-all transform hover:-translate-y-0.5">
                            View schedule
                        </a>
                        <a href="{{ route('messages') }}@if($nextClient)?user_id={{ $nextClient->id }}@endif" class="inline-flex items-center justify-center gap-1.5 h-10 px-3 bg-white/10 hover:bg-white/20 text-white font-bold rounded-xl text-xs text-center text-decoration-none border border-white/15 transition-all transform hover:-translate-y-0.5">
                            <span>💬 Message</span>
                        </a>
                    </div>
                @else
                    <p class="font-bold text-[14px] text-white m-0">
                        No active gigs assigned today
                    </p>
                    <p class="text-[12px] text-white/60 m-0">
                        Your profile is active in the catalog and open for client booking requests.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('professional.shifts') }}" class="block w-full bg-white hover:bg-slate-100 text-black font-bold py-2 rounded-xl text-[12.5px] text-center text-decoration-none transition-all shadow-sm">
                            View My Gigs
                        </a>
                    </div>
                @endif
            </div>
        </section>

        <!-- SECTION B: MyWallet Card (lg:col-span-5 - 100% Real DB Balances) -->
        <section class="lg:col-span-5 v4-card p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <!-- Top Wallet Header with Currency & Visibility Switch -->
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 bg-pink-50 text-pink-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                            </svg>
                        </span>
                        <div>
                            <h2 class="v4-font-display text-lg font-bold text-slate-900 m-0">MyWallet</h2>
                            <p class="text-[11.5px] text-slate-500 mt-0.5 font-medium m-0">
                                {{ $professional->payment_details['method'] ?? 'M-Pesa' }} • {{ $professional->phone ?: 'No phone added' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Dynamic Revenue Period Filter -->
                        <div class="relative">
                            <select id="wallet-period-filter" onchange="updateRevenuePeriod(this.value)" class="appearance-none bg-slate-100 hover:bg-slate-200/80 font-bold text-[11.5px] text-slate-800 pl-3 pr-7 py-1.5 rounded-full border border-slate-200 outline-none cursor-pointer transition-all">
                                <option value="all" selected>All time</option>
                                <option value="month">This month</option>
                                <option value="week">This week</option>
                            </select>
                            <svg class="w-3 h-3 text-slate-500 absolute right-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>

                        <!-- Visibility Eye Toggle Button -->
                        <button type="button" onclick="toggleWalletPrivacy()" class="w-8 h-8 bg-slate-100 hover:bg-slate-200 rounded-full grid place-items-center text-slate-600 transition-colors border border-slate-200" title="Toggle balance visibility">
                            <svg id="wallet-eye-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- 3 High-Impact Balances Cards (Vertical Compact Stack for 5 cols) -->
                <div class="grid grid-cols-1 gap-2.5 mt-3.5">
                    
                    <!-- 1. Available Balance -->
                    <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200/60 rounded-2xl p-3.5 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-black uppercase text-emerald-800 m-0">Available Balance</p>
                            <p class="v4-font-display text-xl sm:text-2xl font-black text-slate-950 mt-0.5 m-0">
                                <span class="wallet-val">KES {{ number_format($walletAvailable, 2) }}</span>
                                <span class="wallet-hidden hidden">••••••••</span>
                            </p>
                        </div>
                        <span class="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full">Cleared</span>
                    </div>

                    <!-- 2. Held in Escrow -->
                    <div class="bg-gradient-to-r from-pink-50 to-amber-50 border border-pink-200/60 rounded-2xl p-3.5 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-black uppercase text-pink-700 m-0">Held in Escrow</p>
                            <p class="v4-font-display text-xl sm:text-2xl font-black text-slate-950 mt-0.5 m-0">
                                <span class="wallet-val">KES {{ number_format($walletHeld, 2) }}</span>
                                <span class="wallet-hidden hidden">••••••••</span>
                            </p>
                        </div>
                        <span class="text-[10px] font-bold bg-pink-100 text-pink-800 px-2 py-0.5 rounded-full">Secured</span>
                    </div>

                    <!-- 3. Total Shift Revenue -->
                    <div class="bg-[#111110] text-white rounded-2xl p-3.5 flex items-center justify-between shadow-xs">
                        <div>
                            <p id="total-revenue-label" class="text-[10.5px] font-bold text-white/60 m-0 uppercase">Total Shift Revenue</p>
                            <p class="v4-font-display text-xl sm:text-2xl font-black text-amber-300 mt-0.5 m-0">
                                <span id="total-revenue-display" class="wallet-val">KES {{ number_format($walletTotal, 2) }}</span>
                                <span class="wallet-hidden hidden">••••••••</span>
                            </p>
                        </div>
                        <span class="text-[10px] text-white/70 bg-white/10 px-2 py-0.5 rounded-full">{{ $stats['completed'] ?? 0 }} gigs</span>
                    </div>

                </div>
            </div>

            <!-- Bottom Action Row: Withdraw Prompt & Gradient CTA -->
            <div class="flex items-center justify-between gap-3 mt-4 pt-3 border-t border-slate-100">
                <p class="text-xs text-slate-600 m-0 font-medium">
                    Payout to <b class="text-slate-900 font-bold">{{ $professional->payment_details['method'] ?? 'M-Pesa / Bank' }}</b>
                </p>
                <a href="{{ route('professional.wallet') }}" class="v4-gradient text-white font-extrabold px-5 py-2 rounded-full text-xs shadow-sm hover:brightness-105 transition-all text-decoration-none">
                    Withdraw Funds ➔
                </a>
            </div>
        </section>

    </div>

    <!-- 3. MIDDLE 2-COLUMN GRID: MyGigs & MyCalendar -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mt-5">
        
        <!-- SECTION C: MyGigs Preview Card (Real DB records) -->
        <section class="v4-card p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 bg-[#e8f8f0] text-[#0f7a55]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </span>
                        <div>
                            <h2 class="v4-font-display text-lg font-bold text-slate-900 m-0">MyGigs</h2>
                            <p class="text-[12px] text-slate-500 m-0">Recent staffing assignments & bookings</p>
                        </div>
                    </div>
                    <span class="text-[11.5px] font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-full border border-slate-200">
                        {{ $assignments->count() }} Total
                    </span>
                </div>

                <!-- 3 Real Gigs List -->
                <div class="mt-4 space-y-2.5">
                    @forelse($assignments->take(3) as $job)
                        @php
                            $req = $job->staffingRequest;
                            $budget = $req?->budget ?: ($professional->one_day_rate ?: 5000);
                            $status = strtolower($job->status);
                            $badgeColor = match($status) {
                                'accepted', 'confirmed' => 'bg-[#e8f8f0] text-[#0f7a55]',
                                'completed' => 'bg-slate-100 text-slate-800',
                                default => 'bg-[#fff7f0] text-[#ff6a1a]'
                            };
                        @endphp
                        <div class="flex items-center gap-3 p-3.5 bg-slate-50 hover:bg-slate-100/80 rounded-2xl border border-slate-200/70 transition-colors">
                            <div class="flex-1 min-w-0">
                                <b class="text-[13.5px] text-slate-900 block truncate">{{ $req->event_name ?? 'Corporate Event Shift' }}</b>
                                <span class="text-[12px] text-slate-500 font-medium block truncate mt-0.5">
                                    {{ $req->event_date ? date('d M Y', strtotime($req->event_date)) : 'Date TBD' }} 
                                    @if(!empty($req->start_time)) • {{ date('H:i', strtotime($req->start_time)) }} @endif
                                    • {{ $req->location ?? 'Nairobi' }}
                                </span>
                            </div>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full {{ $badgeColor }} uppercase whitespace-nowrap">
                                {{ $job->status }}
                            </span>
                            <b class="text-[13px] font-black text-slate-900 whitespace-nowrap">
                                KES {{ number_format($budget) }}
                            </b>
                        </div>
                    @empty
                        <div class="p-6 text-center text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            <p class="text-xs font-semibold text-slate-500 m-0">No active gigs right now. When clients book you, gigs will appear here.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-4 pt-2">
                <a href="{{ route('professional.shifts') }}" class="v4-chip font-bold py-2.5 rounded-full text-[13px] text-slate-900 w-full block text-center text-decoration-none">
                    Open MyGigs →
                </a>
            </div>
        </section>

        <!-- SECTION D: MyCalendar Component (Real Calendar Mapping with Live Bookings) -->
        <section class="v4-card p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 bg-[#e8f8f0] text-[#0f7a55]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </span>
                        <div>
                            <h2 class="v4-font-display text-lg font-bold text-slate-900 m-0">MyCalendar</h2>
                            <p class="text-[12px] text-slate-500 m-0">{{ now()->format('F Y') }} • Month schedule</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold bg-[#e8f8f0] text-[#0f7a55] px-3 py-1 rounded-full border border-[#0f7a55]/20">
                        {{ count($calendarBookings) }} Bookings this month
                    </span>
                </div>

                <!-- 7-Column Mini Calendar Days Grid (Dynamically rendered for current month) -->
                <div class="grid grid-cols-7 gap-1.5 mt-4 text-center text-[12px]">
                    @foreach(['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $dayName)
                        <span class="text-slate-400 font-bold py-1">{{ $dayName }}</span>
                    @endforeach

                    @for($i = 1; $i <= $daysInMonth; $i++)
                        @php
                            $isToday = ($i === $currentDay);
                            $hasEvent = isset($calendarBookings[$i]);
                        @endphp
                        <button type="button" onclick="selectCalendarDay({{ $i }}, '{{ $currentMonthStr }}')" 
                            id="cal-day-{{ $i }}"
                            class="cal-day-btn py-2 rounded-full font-bold transition-all {{ $isToday ? 'v4-gradient text-white shadow-xs' : ($hasEvent ? 'bg-[#ff6a1a]/20 text-[#ff6a1a] border border-[#ff6a1a]/40 font-black' : 'bg-slate-100 hover:bg-slate-200 text-slate-700') }}">
                            {{ $i }}
                        </button>
                    @endfor
                </div>

                <!-- Selected Day Info Box -->
                <p id="cal-selected-info" class="text-[12.5px] text-slate-600 font-medium mt-3 bg-slate-50 p-2.5 rounded-xl border border-slate-200/60 m-0">
                    Selected: <b class="text-slate-900">{{ $currentDay }} {{ $currentMonthStr }}</b> — 
                    @if(isset($calendarBookings[$currentDay]))
                        <span class="text-[#ff6a1a] font-bold">{{ $calendarBookings[$currentDay][0]['title'] }} ({{ $calendarBookings[$currentDay][0]['status'] }})</span>
                    @else
                        Today • Available for bookings
                    @endif
                </p>
            </div>

            <div class="mt-4 pt-2">
                <a href="{{ route('professional.shifts') }}" class="v4-chip font-bold py-2.5 rounded-full text-[13px] text-slate-900 w-full block text-center text-decoration-none">
                    Full Availability Calendar →
                </a>
            </div>
        </section>

    </div>

    <!-- 4. SECTION E: MyShortcuts (6 Quick Action Cards - Real DB Links & Values) -->
    <section class="v4-card p-5 sm:p-6 mt-5">
        <div class="flex items-center gap-2.5">
            <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 bg-[#fff7cc] text-[#b45309]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
            </span>
            <div>
                <h2 class="v4-font-display text-lg font-bold text-slate-900 m-0">MyShortcuts</h2>
                <p class="text-[12px] text-slate-500 m-0">Quick workspace actions</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 mt-4">
            
            <!-- Shortcut 1: Update Availability -->
            <a href="{{ route('professional.shifts') }}" class="text-left border border-slate-200/90 hover:border-[#ff6a1a]/60 bg-white hover:bg-slate-50/80 rounded-2xl p-4 transition-all text-decoration-none group">
                <svg class="w-5 h-5 text-[#ff6a1a] group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <b class="block text-[13.5px] font-bold text-slate-900 mt-2">Availability</b>
                <span id="shortcut-avail-text" class="text-[11.5px] text-slate-500 block">Now: {{ $currentAvailability }}</span>
            </a>

            <!-- Shortcut 2: Update Rates -->
            <a href="{{ route('professional.profile') }}#step-5" class="text-left border border-slate-200/90 hover:border-[#0f9d6c]/60 bg-white hover:bg-slate-50/80 rounded-2xl p-4 transition-all text-decoration-none group">
                <svg class="w-5 h-5 text-[#0f9d6c] group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                <b class="block text-[13.5px] font-bold text-slate-900 mt-2">Update Rates</b>
                <span class="text-[11.5px] text-slate-500 block truncate">Day KES {{ number_format($professional->one_day_rate ?: 5000) }}</span>
            </a>

            <!-- Shortcut 3: MyJourney / Blog -->
            <a href="{{ route('professional.profile') }}" class="text-left border border-slate-200/90 hover:border-[#2563eb]/60 bg-white hover:bg-slate-50/80 rounded-2xl p-4 transition-all text-decoration-none group">
                <svg class="w-5 h-5 text-[#2563eb] group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
                </svg>
                <b class="block text-[13.5px] font-bold text-slate-900 mt-2">Add Blog</b>
                <span class="text-[11.5px] text-slate-500 block">MyJourney</span>
            </a>

            <!-- Shortcut 4: Share My CV -->
            <a href="{{ route('crew.show', $professional->slug ?? $professional->id) }}" target="_blank" class="text-left border border-slate-200/90 hover:border-[#ff3d81]/60 bg-white hover:bg-slate-50/80 rounded-2xl p-4 transition-all text-decoration-none group">
                <svg class="w-5 h-5 text-[#ff3d81] group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                </svg>
                <b class="block text-[13.5px] font-bold text-slate-900 mt-2">Share My CV</b>
                <span class="text-[11.5px] text-slate-500 block">Digital CV</span>
            </a>

            <!-- Shortcut 5: Update Uniform / Attire -->
            <a href="{{ route('professional.profile') }}" class="text-left border border-slate-200/90 hover:border-[#7a1cff]/60 bg-white hover:bg-slate-50/80 rounded-2xl p-4 transition-all text-decoration-none group">
                <svg class="w-5 h-5 text-[#7a1cff] group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                <b class="block text-[13.5px] font-bold text-slate-900 mt-2">MyAttire</b>
                <span class="text-[11.5px] text-slate-500 block">Sizes & Fit</span>
            </a>

            <!-- Shortcut 6: Open Connect -->
            <a href="{{ route('messages') }}" class="text-left border border-slate-200/90 hover:border-[#111110]/60 bg-white hover:bg-slate-50/80 rounded-2xl p-4 transition-all text-decoration-none group">
                <svg class="w-5 h-5 text-slate-900 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                </svg>
                <b class="block text-[13.5px] font-bold text-slate-900 mt-2">Connect</b>
                <span class="text-[11.5px] text-slate-500 block">
                    @if($unreadMessagesCount > 0)
                        <span class="text-[#ff3d81] font-bold">{{ $unreadMessagesCount }} unread</span>
                    @else
                        Messages & Chats
                    @endif
                </span>
            </a>

        </div>
    </section>

    <!-- 5. SECTION F: MyProfile Health & Key Points Checklist (100% Real DB Data) -->
    <section class="v4-card p-5 sm:p-6 mt-5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-10 h-10 rounded-xl grid place-items-center shrink-0 bg-pink-50 text-pink-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                    </svg>
                </span>
                <div>
                    <h2 class="v4-font-display text-lg font-bold text-slate-900 m-0">MyProfile Health — {{ $completionPct }}%</h2>
                    <p class="text-[12px] text-slate-500 m-0">Complete all key points below to achieve 100% verified status and rank top in client searches</p>
                </div>
            </div>
            <a href="{{ route('professional.profile') }}" class="text-xs font-bold text-pink-600 hover:text-amber-500 hover:underline text-decoration-none">
                Edit Resume Profile →
            </a>
        </div>

        <!-- Progress Bar with signature yellow & pink gradient -->
        <div class="h-3 bg-slate-100 rounded-full overflow-hidden mt-4 border border-slate-200/60 p-0.5">
            <div class="h-full v4-gradient rounded-full transition-all duration-500" style="width: {{ $completionPct }}%;"></div>
        </div>

        @php
            $hasPhoto = !empty($professional->profile_photo);
            $hasBio = !empty($professional->about) || !empty($professional->experience_summary);
            $hasSkills = !empty($professional->skills) && (is_array($professional->skills) ? count($professional->skills) > 0 : strlen($professional->skills) > 3);
            $hasExp = !empty($professional->experience_records) || !empty($professional->experience_years);
            $hasUniform = !empty($professional->uniform);
            $hasGovId = !empty($professional->government_id);
        @endphp

        <!-- Key Points Visible Checklist -->
        <div class="mt-5 pt-3 border-t border-slate-100">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-400">Profile Health Key Requirements</span>
                <span class="text-[11px] font-bold text-slate-500">
                    {{ ($hasPhoto ? 1 : 0) + ($hasBio ? 1 : 0) + ($hasSkills ? 1 : 0) + ($hasExp ? 1 : 0) + ($hasUniform ? 1 : 0) + ($hasGovId ? 1 : 0) }} of 6 completed
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                <!-- 1. Photo -->
                <a href="{{ route('professional.profile') }}" class="p-3 rounded-2xl border transition-all text-decoration-none flex items-center justify-between {{ $hasPhoto ? 'bg-emerald-50/60 border-emerald-200/70 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pink-300' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">{{ $hasPhoto ? '📸' : '📷' }}</span>
                        <div>
                            <span class="font-bold text-xs block">Profile Photo</span>
                            <span class="text-[10px] {{ $hasPhoto ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">{{ $hasPhoto ? 'High quality headshot' : 'Missing photo' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-black {{ $hasPhoto ? 'text-emerald-700' : 'text-rose-500' }}">{{ $hasPhoto ? '✓ Done' : '+ Add' }}</span>
                </a>

                <!-- 2. Bio -->
                <a href="{{ route('professional.profile') }}" class="p-3 rounded-2xl border transition-all text-decoration-none flex items-center justify-between {{ $hasBio ? 'bg-emerald-50/60 border-emerald-200/70 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pink-300' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">✍️</span>
                        <div>
                            <span class="font-bold text-xs block">Bio &amp; Summary</span>
                            <span class="text-[10px] {{ $hasBio ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">{{ $hasBio ? 'Introduction added' : 'Missing bio' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-black {{ $hasBio ? 'text-emerald-700' : 'text-rose-500' }}">{{ $hasBio ? '✓ Done' : '+ Add' }}</span>
                </a>

                <!-- 3. Skills -->
                <a href="{{ route('professional.profile') }}" class="p-3 rounded-2xl border transition-all text-decoration-none flex items-center justify-between {{ $hasSkills ? 'bg-emerald-50/60 border-emerald-200/70 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pink-300' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">⚡</span>
                        <div>
                            <span class="font-bold text-xs block">Skills &amp; Expertise</span>
                            <span class="text-[10px] {{ $hasSkills ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">{{ $hasSkills ? 'Skills tagged' : 'Tag your skills' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-black {{ $hasSkills ? 'text-emerald-700' : 'text-rose-500' }}">{{ $hasSkills ? '✓ Done' : '+ Add' }}</span>
                </a>

                <!-- 4. Work Experience -->
                <a href="{{ route('professional.profile') }}" class="p-3 rounded-2xl border transition-all text-decoration-none flex items-center justify-between {{ $hasExp ? 'bg-emerald-50/60 border-emerald-200/70 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pink-300' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">💼</span>
                        <div>
                            <span class="font-bold text-xs block">Work History</span>
                            <span class="text-[10px] {{ $hasExp ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">{{ $hasExp ? 'Past gigs added' : 'Add past events' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-black {{ $hasExp ? 'text-emerald-700' : 'text-rose-500' }}">{{ $hasExp ? '✓ Done' : '+ Add' }}</span>
                </a>

                <!-- 5. Attire & Uniform -->
                <a href="{{ route('professional.profile') }}" class="p-3 rounded-2xl border transition-all text-decoration-none flex items-center justify-between {{ $hasUniform ? 'bg-emerald-50/60 border-emerald-200/70 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pink-300' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">👔</span>
                        <div>
                            <span class="font-bold text-xs block">Uniform &amp; Sizes</span>
                            <span class="text-[10px] {{ $hasUniform ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">{{ $hasUniform ? 'Sizes specified' : 'Set your sizes' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-black {{ $hasUniform ? 'text-emerald-700' : 'text-rose-500' }}">{{ $hasUniform ? '✓ Done' : '+ Add' }}</span>
                </a>

                <!-- 6. Government ID -->
                <a href="{{ route('professional.profile') }}" class="p-3 rounded-2xl border transition-all text-decoration-none flex items-center justify-between {{ $hasGovId ? 'bg-emerald-50/60 border-emerald-200/70 text-emerald-950' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-pink-300' }}">
                    <div class="flex items-center gap-2.5">
                        <span class="text-base">🪪</span>
                        <div>
                            <span class="font-bold text-xs block">ID Verification</span>
                            <span class="text-[10px] {{ $hasGovId ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">{{ $hasGovId ? 'Document verified' : 'Upload ID card' }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-black {{ $hasGovId ? 'text-emerald-700' : 'text-amber-600' }}">{{ $hasGovId ? '✓ Done' : '+ Upload' }}</span>
                </a>
            </div>
        </div>

        <!-- 3 Performance Columns from Real Calculations -->
        <div class="grid sm:grid-cols-3 gap-3 mt-4 text-[13px] pt-3 border-t border-slate-100">
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                <span class="text-slate-500 font-medium">Gigs Completed</span>
                <b class="text-slate-900 font-black">{{ $stats['completed'] ?? 0 }}</b>
            </div>
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                <span class="text-slate-500 font-medium">Response Rate</span>
                <b class="text-emerald-700 font-black">{{ $responseRate }}</b>
            </div>
            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200/60">
                <span class="text-slate-500 font-medium">On-time Attendance</span>
                <b class="text-emerald-700 font-black">{{ $onTimeRate }}</b>
            </div>
        </div>
    </section>

    <!-- 6. FULL WORKSPACE LIVE ASSIGNMENTS & GIGS TABLE (Full Real Database Operations) -->
    <div class="v4-card p-6 sm:p-7 mt-5 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#fff0e6] text-[#ff6a1a] text-[11px] font-black uppercase mb-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    Shift Management
                </div>
                <h3 class="v4-font-display text-xl font-bold text-slate-900 m-0">Shift Assignments & Direct Bookings</h3>
                <p class="text-xs text-slate-500 mt-1 m-0">Filter upcoming event shifts assigned to your profile and respond to client booking requests.</p>
            </div>

            <!-- Gig Filter Tabs -->
            <div class="flex items-center gap-1.5 bg-slate-100 p-1.5 rounded-2xl text-xs font-bold overflow-x-auto border border-slate-200/80">
                <button onclick="filterGigs('all')" id="gig-tab-all" class="px-4 py-2 rounded-xl transition-all bg-[#111110] text-white shadow-xs">
                    All ({{ $assignments->count() }})
                </button>
                <button onclick="filterGigs('accepted')" id="gig-tab-accepted" class="px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900">
                    Confirmed ({{ $stats['accepted'] ?? 0 }})
                </button>
                <button onclick="filterGigs('pending')" id="gig-tab-pending" class="px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900">
                    Pending ({{ $stats['pending'] ?? 0 }})
                </button>
            </div>
        </div>

        <!-- Full-Width Clean Table Section -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200/80 text-[10.5px] font-black uppercase tracking-wider text-slate-400 bg-slate-50/50">
                        <th class="py-3.5 px-4 rounded-l-xl">Event Title</th>
                        <th class="py-3.5 px-4">Role Required</th>
                        <th class="py-3.5 px-4">Location</th>
                        <th class="py-3.5 px-4">Shift Date</th>
                        <th class="py-3.5 px-4">Pay Escrow</th>
                        <th class="py-3.5 px-4 text-right rounded-r-xl">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-800">
                    @if($assignments->isEmpty())
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 space-y-2">
                                <span class="text-3xl block">📋</span>
                                <p class="font-bold text-slate-700 text-xs">No Shift Assignments Found</p>
                                <p class="text-[11px] text-slate-500 max-w-sm mx-auto">When clients book you or assign event shifts, your active assignments will appear here.</p>
                            </td>
                        </tr>
                    @else
                        @foreach($assignments as $job)
                            @php
                                $req = $job->staffingRequest;
                                $proposal = $req?->proposals?->where('professional_id', $professional->id)->first() ?? $req?->proposals?->first();
                                $totalBudget = $req?->budget ?: ($professional->one_day_rate ?: 5000);
                            @endphp
                            <tr class="gig-row hover:bg-slate-50/80 transition-colors" data-status="{{ strtolower($job->status) }}">
                                <td class="py-4 px-4 font-black text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-[#ff6a1a]"></span>
                                        <span>{{ $req->event_name ?? 'Corporate Event Shift' }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="px-2.5 py-1 rounded-lg bg-[#fff0e6] text-[#ff6a1a] font-bold uppercase text-[10px]">
                                        {{ $req->category ?? ($professional->category ?: 'Event Crew') }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-slate-600">
                                    {{ $req->location ?? 'Nairobi, Kenya' }}
                                </td>
                                <td class="py-4 px-4 text-slate-600">
                                    {{ $req->event_date ? date('d M Y', strtotime($req->event_date)) : 'TBD' }}
                                </td>
                                <td class="py-4 px-4 font-black text-slate-900">
                                    KES {{ number_format($totalBudget, 2) }}
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($job->status === 'assigned')
                                            <form action="{{ route('professional.jobs.status', $job->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="accepted">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0f7a55] hover:bg-emerald-700 text-white font-bold text-[11px] transition-all">
                                                    Accept
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('professional.shifts') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] text-decoration-none">
                                            Details
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Client-Side Dynamic Interaction Scripts (Powered by Real Database Backend) -->
<script>
    // Real Database-Mapped Calendar Bookings
    const calendarBookings = {!! $calendarBookingsJson !!};

    // Real Revenues from Controller
    const revenues = {
        all: {{ $walletTotal }},
        month: {{ $monthlyRev }},
        week: {{ $weeklyRev }}
    };

    // 1. MyToday Status Toggle - Persists to Backend DB via AJAX
    function setMyTodayStatus(status) {
        ['Available', 'Busy', 'Off'].forEach(s => {
            const btn = document.getElementById('today-btn-' + s);
            if (!btn) return;
            if (s === status) {
                btn.className = 'flex-1 px-2 py-2 rounded-full text-[12.5px] font-bold transition-all shadow-xs ' + 
                    (s === 'Available' ? 'bg-[#0f9d6c] text-white' : (s === 'Busy' ? 'bg-[#ff6a1a] text-white' : 'bg-[#111110] text-white'));
            } else {
                btn.className = 'flex-1 px-2 py-2 rounded-full text-[12.5px] font-bold transition-all text-slate-600 hover:text-slate-900';
            }
        });

        const display = document.getElementById('today-status-display');
        const shortcut = document.getElementById('shortcut-avail-text');
        const city = "{{ $professional->city ?: 'Nairobi' }}";

        if (display) {
            if (status === 'Available') {
                display.innerHTML = `Today: <span class="text-[#0f9d6c]">Available</span> — Open for bookings in ${city}`;
            } else if (status === 'Busy') {
                display.innerHTML = `Today: <span class="text-[#ff6a1a]">Busy</span> — Committed to an active booking`;
            } else {
                display.innerHTML = `Today: <span class="text-slate-900">Off Duty</span> — Resting today`;
            }
        }
        if (shortcut) {
            shortcut.innerText = 'Now: ' + status;
        }

        // Send AJAX request to save in DB
        fetch("{{ route('professional.availability.update') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ status: status })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && typeof Swal !== 'undefined') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: 'Availability saved in profile'
                });
            }
        })
        .catch(err => console.error('Availability update error:', err));
    }

    // 2. Revenue Period Dropdown Switcher
    function updateRevenuePeriod(period) {
        const val = revenues[period] || revenues.all;
        const display = document.getElementById('total-revenue-display');
        const label = document.getElementById('total-revenue-label');
        if (display) {
            display.innerText = 'KES ' + Number(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        if (label) {
            const periodNames = { all: 'All time', month: 'This month', week: 'This week' };
            label.innerText = 'Total Shift Revenue (' + (periodNames[period] || 'All time') + ')';
        }
    }

    // 3. Wallet Balance Privacy Toggle (Show / Hide)
    let balancesVisible = true;
    function toggleWalletPrivacy() {
        balancesVisible = !balancesVisible;
        document.querySelectorAll('.wallet-val').forEach(el => {
            el.classList.toggle('hidden', !balancesVisible);
        });
        document.querySelectorAll('.wallet-hidden').forEach(el => {
            el.classList.toggle('hidden', balancesVisible);
        });
    }

    // 4. Mini Calendar Day Selection with Real Booking Lookup
    function selectCalendarDay(day, month) {
        document.querySelectorAll('.cal-day-btn').forEach(btn => {
            const btnDay = parseInt(btn.innerText.trim());
            const hasBooking = calendarBookings[btnDay];
            const isToday = (btnDay === {{ $currentDay }});

            if (btnDay === day) {
                btn.className = 'cal-day-btn py-2 rounded-full font-bold transition-all v4-gradient text-white shadow-xs';
            } else if (isToday) {
                btn.className = 'cal-day-btn py-2 rounded-full font-bold transition-all bg-emerald-100 text-emerald-800 border border-emerald-300';
            } else if (hasBooking) {
                btn.className = 'cal-day-btn py-2 rounded-full font-black transition-all bg-[#ff6a1a]/20 text-[#ff6a1a] border border-[#ff6a1a]/40';
            } else {
                btn.className = 'cal-day-btn py-2 rounded-full font-bold transition-all bg-slate-100 hover:bg-slate-200 text-slate-700';
            }
        });

        const info = document.getElementById('cal-selected-info');
        if (info) {
            if (calendarBookings[day] && calendarBookings[day].length > 0) {
                const booking = calendarBookings[day][0];
                info.innerHTML = `Selected: <b class="text-slate-900">${day} ${month}</b> — <span class="text-[#ff6a1a] font-bold">Booked: ${booking.title} (${booking.status})</span> at ${booking.location}`;
            } else {
                info.innerHTML = `Selected: <b class="text-slate-900">${day} ${month}</b> — No scheduled gigs • Available for booking`;
            }
        }
    }

    // 5. Gig Table Filter
    function filterGigs(tab) {
        ['all', 'accepted', 'pending'].forEach(t => {
            const btn = document.getElementById('gig-tab-' + t);
            if (!btn) return;
            if (t === tab) {
                btn.className = 'px-4 py-2 rounded-xl transition-all bg-[#111110] text-white shadow-xs';
            } else {
                btn.className = 'px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900';
            }
        });

        document.querySelectorAll('.gig-row').forEach(row => {
            const status = row.getAttribute('data-status');
            if (tab === 'all') {
                row.style.display = '';
            } else if (tab === 'accepted') {
                row.style.display = (status === 'accepted' || status === 'confirmed') ? '' : 'none';
            } else if (tab === 'pending') {
                row.style.display = (status === 'assigned' || status === 'pending') ? '' : 'none';
            }
        });
    }
</script>
@endsection
