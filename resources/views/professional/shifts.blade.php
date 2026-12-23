@extends('layouts.staff')

@section('content')
<div class="space-y-6 sm:space-y-8 pb-16 max-w-7xl mx-auto w-full">

    <!-- Top Header: MyGigs Title, Subtitle & Global Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-slate-200/80 pb-5">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex bg-amber-500/15 text-amber-900 border border-amber-300 text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full">
                    Crew Operations
                </span>
                <span class="text-xs text-slate-400 font-bold">•</span>
                <span class="text-xs text-emerald-700 font-extrabold flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live Bookings Sync
                </span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight mt-1">MyGigs</h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Availability, rates & your gigs — set once, get booked faster.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-center">
            <!-- Add Gig Button -->
            <button type="button" onclick="openAddGigModal()"
                class="px-5 py-2.5 rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 hover:brightness-110 text-slate-950 font-black text-xs shadow-md transition-all flex items-center gap-1.5 border-0 cursor-pointer">
                <span class="text-sm font-black">+</span>
                <span>Add Gig</span>
            </button>

            <!-- Block Today Button -->
            <button type="button" onclick="quickBlockToday()"
                class="px-4 py-2.5 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-extrabold text-xs shadow-2xs transition-all flex items-center gap-1.5 cursor-pointer">
                <span>🚫</span>
                <span>Block Today</span>
            </button>

            <!-- Bulk Block Days Button -->
            <button type="button" onclick="openBulkBlockModal()"
                class="px-4 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-900 font-black text-xs shadow-2xs transition-all flex items-center gap-1.5 cursor-pointer">
                <span>📅</span>
                <span>Bulk Block Days</span>
            </button>
        </div>
    </div>

    <!-- Top Gigs KPIs Bar (KPIs for Gigs on Top of Page - Item 12) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 sm:gap-4">
        <!-- 1. Total Gigs -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Gigs</span>
                <span class="text-sm">🎯</span>
            </div>
            <span class="text-2xl sm:text-3xl font-black text-slate-900 block">{{ $assignments->count() }}</span>
            <span class="text-[11px] text-slate-400 font-medium block">All historical &amp; active gigs</span>
        </div>

        <!-- 2. Upcoming Shifts -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Upcoming Shifts</span>
                <span class="text-sm">📅</span>
            </div>
            <span class="text-2xl sm:text-3xl font-black text-amber-500 block">
                {{ $assignments->filter(fn($a) => in_array($a->staffingRequest?->status ?? '', ['assigned', 'confirmed']))->count() }}
            </span>
            <span class="text-[11px] text-slate-400 font-medium block">Confirmed upcoming shifts</span>
        </div>

        <!-- 3. Completed Gigs -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Completed Gigs</span>
                <span class="text-sm">🏆</span>
            </div>
            <span class="text-2xl sm:text-3xl font-black text-emerald-600 block">
                {{ $assignments->filter(fn($a) => ($a->staffingRequest?->status ?? '') === 'completed')->count() }}
            </span>
            <span class="text-[11px] text-slate-400 font-medium block">Fulfilled event gigs</span>
        </div>

        <!-- 4. Pending Offers -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Pending Offers</span>
                <span class="text-sm">⚡</span>
            </div>
            <span class="text-2xl sm:text-3xl font-black text-pink-600 block">
                {{ $assignments->filter(fn($a) => in_array($a->status ?? '', ['pending', 'offered']))->count() }}
            </span>
            <span class="text-[11px] text-slate-400 font-medium block">Action required to accept</span>
        </div>
    </div>

    <!-- Alert / Toast Banner Container -->
    <div id="mygigs-toast" class="hidden text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3 shadow-2xs"></div>

    <!-- Top Grid: Availability Calendar (8 cols) & Scheduling Settings (4 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        <!-- ==================== AVAILABILITY CALENDAR (8 COLS) ==================== -->
        <section class="lg:col-span-8 bg-white border border-slate-200/90 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
            
            <!-- Calendar Header with Month Controls -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 font-black flex items-center justify-center text-lg shadow-2xs">
                        📅
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-slate-900">Availability Calendar</h2>
                        <p class="text-[11px] text-slate-400 font-semibold">Month view • Global client booking sync</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="openBulkBlockModal()"
                        class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <span>🚫 Bulk Block Days</span>
                    </button>
                    <button type="button" onclick="toggleMultiSelectMode()" id="multi-select-toggle-btn"
                        class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0">
                        <span>☑️ Multi-Select</span>
                    </button>
                    <button type="button" onclick="navigateCalendarMonth(-1)"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-black flex items-center justify-center text-xs transition-all">
                        ←
                    </button>
                    <b id="cal-month-label" class="text-xs sm:text-sm font-black text-slate-900 min-w-[130px] text-center">
                        {{ now()->format('F Y') }}
                    </b>
                    <button type="button" onclick="navigateCalendarMonth(1)"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-black flex items-center justify-center text-xs transition-all">
                        →
                    </button>
                </div>
            </div>

            <!-- Weekday Header Grid -->
            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-black text-slate-400">
                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
            </div>

            <!-- Month Calendar Days Grid -->
            <div id="cal-days-grid" class="grid grid-cols-7 gap-1.5 text-center text-xs">
                <!-- Dynamically populated by JS -->
            </div>

            <!-- Calendar Legend -->
            <div class="flex flex-wrap items-center gap-4 text-xs font-bold text-slate-500 pt-2 border-t border-slate-100">
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span>Available</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <span>Booked (Gig)</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                    <span>Blocked</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full border-2 border-amber-500 bg-white"></span>
                    <span>Today</span>
                </span>
            </div>

            <!-- Selected Day Action Card -->
            <div id="cal-selected-day-card" class="bg-slate-50/80 border border-slate-200/80 rounded-2xl p-4 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">SELECTED DAY</span>
                        <h4 id="cal-selected-day-date" class="text-sm font-black text-slate-900 mt-0.5">
                            {{ now()->format('l, j F Y') }}
                        </h4>
                    </div>
                    <span id="cal-selected-day-status" class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                        Available
                    </span>
                </div>

                <div id="cal-selected-day-gigs" class="text-xs text-slate-600 leading-relaxed">
                    No confirmed gigs on this date yet.
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button type="button" onclick="setDayStatusForSelected('Available')"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition-all shadow-xs">
                        Mark Available
                    </button>
                    <button type="button" onclick="setDayStatusForSelected('Blocked')"
                        class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-extrabold text-xs transition-all">
                        Block Day
                    </button>
                    <button type="button" onclick="openAddGigForSelectedDate()"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs transition-all shadow-xs">
                        + Add Gig on this Day
                    </button>
                </div>
            </div>

        </section>

        <!-- ==================== SCHEDULING SETTINGS (4 COLS) ==================== -->
        <section class="lg:col-span-4 bg-white border border-slate-200/90 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
            
            <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 font-black flex items-center justify-center text-lg shadow-2xs">
                    ⚡
                </div>
                <div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900">Scheduling</h2>
                    <p class="text-[11px] text-slate-400 font-semibold">Set once — prevents double-booking</p>
                </div>
            </div>

            <div class="space-y-3.5 text-xs font-bold text-slate-700">
                <!-- Reminder Setting (3 days before added - Item 10) -->
                <div>
                    <label class="block mb-1 text-slate-600">Remind me before gig</label>
                    <select id="sched-remind" onchange="updateSchedulingSummary()"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-3.5 py-2.5 outline-none focus:border-amber-500 font-bold text-slate-900">
                        <option value="3 days before">3 days before</option>
                        <option value="24 hours before" selected>24 hours before</option>
                        <option value="12 hours before">12 hours before</option>
                        <option value="2 hours before">2 hours before</option>
                        <option value="1 hour before">1 hour before</option>
                    </select>
                </div>

                <!-- Buffer Setting -->
                <div>
                    <label class="block mb-1 text-slate-600">Buffer between gigs</label>
                    <select id="sched-buffer" onchange="updateSchedulingSummary()"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-3.5 py-2.5 outline-none focus:border-amber-500 font-bold text-slate-900">
                        <option value="30 minutes">30 minutes</option>
                        <option value="60 minutes" selected>60 minutes</option>
                        <option value="2 hours">2 hours</option>
                    </select>
                </div>

                <!-- Dynamic Summary Text (Max gigs removed - Item 11) -->
                <p id="sched-summary-text" class="text-[11.5px] text-slate-500 font-semibold pt-1">
                    Buffer 60 minutes • Reminder 24 hours before.
                </p>

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="openAddGigModal()"
                        class="flex-1 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs transition-all shadow-xs text-center border-0">
                        + Add Gig
                    </button>
                    <button type="button" onclick="quickBlockToday()"
                        class="flex-1 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold text-xs transition-all text-center border-0">
                        Block Day
                    </button>
                </div>
            </div>

        </section>

    </div>

    <!-- ==================== FILTER TABS BAR ==================== -->
    <div class="bg-white border border-slate-200/90 rounded-3xl p-5 sm:p-6 shadow-sm space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
            
            <!-- Segmented Pills: Active, Requests, MyBids, Confirmed, Past Shows -->
            <div class="inline-flex bg-slate-100 p-1.5 rounded-2xl text-xs font-black overflow-x-auto scrollbar-none">
                <button type="button" onclick="setGigTab('Active')" id="tab-btn-active"
                    class="gig-filter-btn px-4 py-2 rounded-xl transition-all bg-slate-900 text-white shadow-sm whitespace-nowrap">
                    Active
                </button>
                <button type="button" onclick="setGigTab('Requests')" id="tab-btn-requests"
                    class="gig-filter-btn px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap">
                    Requests
                </button>
                <button type="button" onclick="setGigTab('MyBids')" id="tab-btn-mybids"
                    class="gig-filter-btn px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap flex items-center gap-1.5">
                    <span>MyBids</span>
                    <span id="mybids-count-badge" class="bg-amber-500 text-slate-950 text-[10px] font-black px-1.5 py-0.2 rounded-full">2</span>
                </button>
                <button type="button" onclick="setGigTab('Confirmed')" id="tab-btn-confirmed"
                    class="gig-filter-btn px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap">
                    Confirmed
                </button>
                <button type="button" onclick="setGigTab('PastShows')" id="tab-btn-pastshows"
                    class="gig-filter-btn px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap">
                    Past Shows
                </button>
            </div>

            <span id="gigs-view-count" class="text-xs text-slate-500 font-bold self-start sm:self-center">
                {{ $assignments->count() }} gigs in this view
            </span>
        </div>

        <!-- ==================== MYBIDS PANEL (WHEN MYBIDS ACTIVE) ==================== -->
        <div id="mybids-panel" class="hidden space-y-5 bg-gradient-to-br from-amber-50/40 via-white to-slate-50 border border-amber-200/80 rounded-3xl p-5 sm:p-6 shadow-2xs">
            
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200/60 pb-3">
                <div>
                    <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <span>🎯 Quick Bid for a Gig</span>
                        <span class="text-[10px] font-black bg-amber-500 text-slate-950 px-2 py-0.5 rounded-full">Fast Outreach</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Name + email + custom note + send directly to event clients.</p>
                </div>
            </div>

            <!-- Quick Bid Form -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs font-bold">
                <div>
                    <label class="block text-slate-700 mb-1">Recipient Name *</label>
                    <input type="text" id="bid-recipient-name" placeholder="Name of person hiring / organizer"
                        class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                </div>
                <div>
                    <label class="block text-slate-700 mb-1">Recipient Email *</label>
                    <input type="email" id="bid-recipient-email" placeholder="client@eventcompany.com"
                        class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                </div>
            </div>

            <div class="text-xs font-bold">
                <label class="block text-slate-700 mb-1">Gig / Job Title *</label>
                <input type="text" id="bid-gig-title" placeholder="e.g. Lead VIP Usher - Afrobeat Gala Summit" list="gigs-datalist"
                    class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                <datalist id="gigs-datalist">
                    @foreach($assignments as $a)
                        <option value="{{ $a->staffingRequest->event_name ?? 'Event Gig' }}">
                    @endforeach
                    <option value="Magical Kenya Expo 2026">
                    <option value="Nairobi Corporate Gala Summit">
                    <option value="KICC Live Audio Session">
                </datalist>
            </div>

            <!-- Quick Note -->
            <div class="text-xs font-bold">
                <label class="block text-slate-700 mb-1">Quick Pitch Note</label>
                <textarea id="bid-note" rows="3" placeholder="Hi, I am available and experienced for this gig. My digital CV and service rate details are attached..."
                    class="w-full bg-white border border-slate-200 rounded-2xl p-3.5 outline-none focus:border-amber-500 leading-relaxed font-medium"></textarea>
            </div>

            <div class="flex items-center justify-end">
                <button type="button" onclick="submitQuickBid()"
                    class="px-6 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs shadow-md transition-all flex items-center gap-1.5 cursor-pointer">
                    <span>🚀 Send Bid Email</span>
                </button>
            </div>

            <!-- Sent Bids List -->
            <div class="pt-4 border-t border-slate-200/80 space-y-2.5">
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">MY RECENT BIDS</span>
                <div id="sent-bids-list" class="space-y-2">
                    <div class="p-3.5 bg-white border border-slate-200 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div>
                            <b class="font-black text-slate-900 block">East Africa Technology Summit 2026</b>
                            <span class="text-[11px] text-slate-500">To summit@eatech.org • 18 Nov 2026</span>
                            <p class="text-[11px] text-slate-600 italic mt-0.5">“Available for VIP Ushering and registration desk management.”</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-200">
                            Sent / Waiting
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <!-- ==================== GIG CARDS LIST ==================== -->
        <div id="gigs-cards-list" class="space-y-4">

            @forelse($assignments as $idx => $job)
                @php
                    $req = $job->staffingRequest;
                    $status = strtolower($job->status);
                    $proposal = $req?->proposals?->where('professional_id', $professional->id)->first() ?? $req?->proposals?->first();
                    $isNegotiable = ($req?->rate_type === 'negotiable') || ($proposal !== null);
                    $propId = $proposal?->id;
                    $reqId = $req?->id;
                    $estPay = $proposal?->counter_amount ?? ($req?->budget ?? ($professional->one_day_rate ?? 5000.00));
                    $eventName = $req->event_name ?? 'Event Shift Request';
                    $initials = strtoupper(substr($eventName, 0, 2));

                    // Shift progress 0..4
                    $jobProgress = match($status) {
                        'accepted' => 0,
                        'completed' => 4,
                        default => 0
                    };
                @endphp
                <article class="gig-card bg-slate-50 border border-slate-200/90 rounded-3xl p-5 sm:p-6 transition-all duration-200 hover:border-slate-300 space-y-4"
                    data-status="{{ $status }}" data-gig-id="{{ $job->id }}" data-progress="{{ $jobProgress }}">

                    <!-- Card Header Row -->
                    <div class="flex items-start justify-between gap-3 flex-wrap">
                        <div class="flex items-start gap-3 min-w-0">
                            <!-- Initials Gradient Box -->
                            <div class="w-12 h-12 rounded-2xl shrink-0 flex items-center justify-center text-white font-black text-base shadow-sm"
                                style="background: linear-gradient(135deg, #111110 0%, #ff6a1a 100%);">
                                {{ $initials }}
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base sm:text-lg font-black text-slate-900 leading-tight truncate">
                                        {{ $eventName }}
                                    </h3>
                                    @if($isNegotiable)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 font-black text-[9px] uppercase tracking-wider">
                                            Negotiable
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 font-semibold mt-0.5">
                                    {{ $req->full_name ?? 'Marcus Vance' }} {{ $req->company_name ? '('.$req->company_name.')' : '' }}
                                    • {{ date('D, j M Y', strtotime($req->event_date ?? now())) }}
                                    • {{ $req->shift_duration ? str_replace('_', ' ', ucfirst($req->shift_duration)) : '08:00 – 18:00' }}
                                </p>
                                <p class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                    <span>📍</span>
                                    <span>{{ $req->location ?? 'Nairobi Venue' }}</span>
                                </p>
                            </div>
                        </div>

                        <!-- Amount & Status Badge -->
                        <div class="text-right shrink-0">
                            <span class="text-base sm:text-lg font-black text-slate-900 block">
                                KES {{ number_format($estPay, 2) }}
                            </span>
                            @if($status === 'accepted')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-block mt-1">
                                    Confirmed • Held
                                </span>
                            @elseif($status === 'assigned')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 inline-block mt-1 animate-pulse">
                                    Pending Offer
                                </span>
                            @elseif($status === 'completed')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-block mt-1">
                                    Cleared ✓
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700 inline-block mt-1">
                                    {{ ucfirst($status) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- 5-Stage Shift Lifecycle Stepper -->
                    @if($status === 'accepted' || $status === 'completed')
                        <div class="pt-2 border-t border-slate-200/80 space-y-2">
                            <div class="flex justify-between text-[11px] font-black text-slate-500">
                                <span class="stage-label-text">
                                    {{ $status === 'completed' ? 'Shift Completed' : 'Shift Confirmed' }}
                                </span>
                                <span class="stage-step-text">
                                    {{ $status === 'completed' ? '5 / 5' : '1 / 5' }}
                                </span>
                            </div>

                            <!-- Progress Track -->
                            <div class="h-2 bg-slate-200/90 rounded-full overflow-hidden">
                                <div class="stage-progress-bar h-full bg-gradient-to-r from-amber-500 via-orange-500 to-emerald-500 transition-all duration-300"
                                    style="width: {{ $status === 'completed' ? '100%' : '20%' }};"></div>
                            </div>

                            <!-- Stage Names Row -->
                            <div class="flex justify-between text-[10px] font-extrabold text-slate-400">
                                <span>Confirmed</span>
                                <span>On My Way</span>
                                <span>Clocked In</span>
                                <span>Paused</span>
                                <span>Finished</span>
                            </div>
                        </div>
                    @endif

                    <!-- Action Buttons -->
                    <div class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if($status === 'assigned')
                                <!-- Accept Quote -->
                                @if($proposal)
                                    <form method="POST" action="{{ route('messages.acceptPrice') }}">
                                        @csrf
                                        <input type="hidden" name="proposal_id" value="{{ $proposal->id }}">
                                        <button type="submit" onclick="return confirm('Accept quote KES {{ number_format($estPay, 2) }}?')"
                                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-xs transition-all border-0">
                                            ✓ Accept Quote
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('professional.jobs.status', $job) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="accepted">
                                        <button type="submit"
                                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-xs transition-all border-0">
                                            ✓ Accept Quote
                                        </button>
                                    </form>
                                @endif

                                <!-- Counter Rate -->
                                <button type="button" onclick="openShiftCounterModal({{ $propId ? $propId : 'null' }}, {{ $reqId }}, {{ $proposal?->custom_quote_amount ?? ($req->budget ?? 3500) }}, {{ $proposal?->travel_fee ?? 0 }})"
                                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-xs transition-all border-0">
                                    💬 Counter Rate
                                </button>

                                <!-- Chat -->
                                <a href="{{ route('professional.messages') }}?request_id={{ $reqId }}"
                                    class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-bold text-xs shadow-xs transition-all">
                                    Chat
                                </a>
                            @elseif($status === 'accepted')
                                <!-- Interactive Lifecycle Stepper Button -->
                                <button type="button" onclick="advanceGigStage('{{ $job->id }}', this)"
                                    class="btn-advance-stage px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs shadow-sm transition-all border-0 cursor-pointer">
                                    🚀 I'm On My Way
                                </button>
                            @elseif($status === 'completed')
                                <span class="px-4 py-2 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    Finished ✓
                                </span>
                            @endif

                            <!-- Toggle Details Expander -->
                            <button type="button" onclick="toggleGigDetails('{{ $job->id }}', this)"
                                class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-extrabold text-xs transition-all cursor-pointer">
                                Details & Notes
                            </button>
                        </div>

                        <span class="text-[11px] text-slate-400 font-bold">
                            Intensity: 4 / 5
                        </span>
                    </div>

                    <!-- Collapsible Details Box -->
                    <div id="gig-details-{{ $job->id }}" class="hidden pt-3 border-t border-slate-200/80 text-xs text-slate-600 space-y-3 bg-white p-4 rounded-2xl shadow-inner">
                        <div>
                            <b class="text-slate-800 block mb-0.5">Event Brief & Requirements:</b>
                            <p class="leading-relaxed">{{ $req->requirements ?: 'Standard VIP etiquette. Arrive 15 minutes before scheduled call time.' }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                            <div>
                                <span class="text-[10px] font-black uppercase text-slate-400 block">Client Contact</span>
                                <span class="font-bold text-slate-800">{{ $req->phone ?? '+254 700 000 000' }} • {{ $req->email ?? 'client@company.com' }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-black uppercase text-slate-400 block">Dress Code</span>
                                <span class="font-bold text-slate-800">Formal All-Black / Business Attire</span>
                            </div>
                        </div>

                        <!-- Rate Intensity 1-5 -->
                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Rate Shift Intensity</span>
                            <div class="flex gap-1.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <button type="button" onclick="rateGigIntensity('{{ $job->id }}', {{ $i }})"
                                        class="w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-amber-500 hover:text-slate-950 font-black text-xs transition-all">
                                        {{ $i }}
                                    </button>
                                @endfor
                            </div>
                        </div>
                    </div>

                </article>
            @empty
                <!-- Empty State -->
                <div id="gigs-empty-state" class="p-12 text-center border-2 border-dashed border-slate-200 rounded-3xl space-y-3 bg-slate-50/50">
                    <div class="w-14 h-14 mx-auto rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">
                        📋
                    </div>
                    <h4 class="text-sm font-black text-slate-900">No Gigs In This View</h4>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Use "+ Add Gig" above to record personal event shifts, or check other tabs to review incoming booking offers.
                    </p>
                    <button type="button" onclick="openAddGigModal()"
                        class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs shadow-md transition-all mt-2">
                        <span>+ Add Your First Gig</span>
                    </button>
                </div>
            @endforelse

        </div>

    </div>

</div>

<!-- ==================== ADD GIG MODAL ==================== -->
<div id="modal-add-gig" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl p-6 sm:p-8 shadow-2xl space-y-4">
        
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">
                <span>➕</span>
                <span>Add Event Gig</span>
            </h3>
            <button type="button" onclick="closeAddGigModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold flex items-center justify-center">&times;</button>
        </div>

        <div class="space-y-3.5 text-xs font-bold text-slate-700">
            <div>
                <label class="block mb-1">Gig / Event Title *</label>
                <input type="text" id="new-gig-title" placeholder="e.g. Magical Kenya Expo 2026"
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500 focus:bg-white font-bold">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block mb-1">Client / Organizer *</label>
                    <input type="text" id="new-gig-client" placeholder="e.g. Kenya Tourism Board"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500 focus:bg-white font-bold">
                </div>
                <div>
                    <label class="block mb-1">Date *</label>
                    <input type="date" id="new-gig-date" value="{{ now()->format('Y-m-d') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500 focus:bg-white font-bold">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block mb-1">Time Range</label>
                    <input type="text" id="new-gig-time" placeholder="08:00 – 18:00" value="08:00 – 18:00"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500 focus:bg-white font-bold">
                </div>
                <div>
                    <label class="block mb-1">Amount (KES)</label>
                    <input type="number" id="new-gig-amount" placeholder="e.g. 8000" value="8000" step="500"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500 focus:bg-white font-bold">
                </div>
            </div>

            <div>
                <label class="block mb-1">Location / Venue</label>
                <input type="text" id="new-gig-location" placeholder="e.g. KICC, Nairobi"
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500 focus:bg-white font-bold">
            </div>

            <div>
                <label class="block mb-1">Job Notes / Instructions</label>
                <textarea id="new-gig-notes" rows="3" placeholder="Arrive 30 minutes early in black formal attire..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 outline-none focus:border-amber-500 focus:bg-white leading-relaxed font-medium"></textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <button type="button" onclick="closeAddGigModal()"
                class="px-5 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-extrabold text-xs transition-all">
                Cancel
            </button>
            <button type="button" onclick="saveNewGig()"
                class="px-6 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md transition-all">
                Save Gig
            </button>
        </div>

    </div>
</div>

<!-- ==================== COUNTER-OFFER MODAL (PRESERVED) ==================== -->
<div id="shift-counter-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl space-y-5 relative">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-black text-slate-900">💼 Propose Counter-Offer Price</h3>
            <button type="button" onclick="closeShiftCounterModal()" class="text-slate-400 hover:text-slate-600 text-lg font-black">&times;</button>
        </div>

        <form id="counter-offer-form" method="POST" action="{{ route('messages.proposePrice') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="proposal_id" id="counter-modal-prop-id" value="">
            <input type="hidden" name="staffing_request_id" id="counter-modal-req-id" value="">

            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1">Your Proposed Shift Fee (KES) *</label>
                <input type="number" name="custom_quote_amount" id="counter-modal-amount" step="50" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-black text-sm outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1">Transport / Travel Allowance (KES)</label>
                <input type="number" name="travel_fee" id="counter-modal-travel" step="50" value="0"
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-black text-sm outline-none focus:border-amber-500">
            </div>

            <div>
                <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1">Note to Client</label>
                <textarea name="notes" rows="3" placeholder="Brief note explaining your counter offer..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-xs outline-none focus:border-amber-500 font-medium"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeShiftCounterModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md transition-all border-0">
                    Submit Counter Proposal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== BULK BLOCK MODAL (Item 7) ==================== -->
<div id="modal-bulk-block" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-5 relative">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-pink-100 text-pink-700 flex items-center justify-center text-sm font-black">🚫</span>
                <div>
                    <h3 class="text-base font-black text-slate-900">Bulk Block Days</h3>
                    <p class="text-[11px] text-slate-500 font-medium">Quickly mark days unavailable (e.g. Sundays or date ranges)</p>
                </div>
            </div>
            <button type="button" onclick="closeBulkBlockModal()" class="text-slate-400 hover:text-slate-600 text-xl font-black cursor-pointer border-0 bg-transparent">&times;</button>
        </div>

        <div class="space-y-4 text-xs font-bold text-slate-700">
            <!-- Preset Options -->
            <div>
                <label class="block mb-2 text-slate-600">Quick Rule Presets</label>
                <div class="space-y-2">
                    <label class="flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer">
                        <input type="radio" name="bulk_preset" value="sundays" checked onchange="toggleBulkPresetCustom(false)" class="accent-pink-600 text-pink-600">
                        <div>
                            <span class="font-black text-slate-900 block text-xs">🚫 We are not working on Sunday</span>
                            <span class="text-[11px] text-slate-500 font-medium">Block all Sundays in the next 3 months</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer">
                        <input type="radio" name="bulk_preset" value="weekends" onchange="toggleBulkPresetCustom(false)" class="accent-pink-600 text-pink-600">
                        <div>
                            <span class="font-black text-slate-900 block text-xs">🚫 Block All Weekends</span>
                            <span class="text-[11px] text-slate-500 font-medium">Block both Saturdays and Sundays</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer">
                        <input type="radio" name="bulk_preset" value="custom" onchange="toggleBulkPresetCustom(true)" class="accent-pink-600 text-pink-600">
                        <div>
                            <span class="font-black text-slate-900 block text-xs">📅 Specific Date Range</span>
                            <span class="text-[11px] text-slate-500 font-medium">Choose start and end dates to block</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Custom Date Range Subfields -->
            <div id="bulk-custom-range" class="hidden grid grid-cols-2 gap-3 pt-1">
                <div>
                    <label class="block mb-1 text-slate-600 text-[11px]">Start Date</label>
                    <input type="date" id="bulk-start-date" value="{{ now()->format('Y-m-d') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-3 py-2 text-xs font-bold text-slate-900 outline-none focus:border-pink-500">
                </div>
                <div>
                    <label class="block mb-1 text-slate-600 text-[11px]">End Date</label>
                    <input type="date" id="bulk-end-date" value="{{ now()->addDays(7)->format('Y-m-d') }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-3 py-2 text-xs font-bold text-slate-900 outline-none focus:border-pink-500">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <button type="button" onclick="closeBulkBlockModal()"
                class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer bg-white">
                Cancel
            </button>
            <button type="button" onclick="applyBulkBlock()"
                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-pink-500 hover:brightness-105 text-white font-black text-xs shadow-md transition-all cursor-pointer border-0">
                Apply Bulk Block
            </button>
        </div>
    </div>
</div>

<!-- ==================== FLOATING MULTI-SELECT TOOLBAR (Item 9) ==================== -->
<div id="cal-multiselect-bar" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 bg-slate-900 text-white rounded-full px-5 py-3 shadow-2xl border border-slate-800 flex items-center gap-3.5 hidden">
    <span class="text-xs font-black flex items-center gap-1.5 text-amber-400">
        <span>☑️</span>
        <span id="multiselect-count">0</span> days selected
    </span>
    <div class="h-4 w-px bg-slate-700"></div>
    <button type="button" onclick="applyMultiSelectStatus('Available')"
        class="px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black cursor-pointer border-0 transition-all">
        Mark Available
    </button>
    <button type="button" onclick="applyMultiSelectStatus('Blocked')"
        class="px-3.5 py-1.5 rounded-full bg-pink-600 hover:bg-pink-500 text-white text-xs font-black cursor-pointer border-0 transition-all">
        Block Selected
    </button>
    <button type="button" onclick="cancelMultiSelect()"
        class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold cursor-pointer border-0 transition-all">
        Clear &times;
    </button>
</div>

<!-- ==================== JAVASCRIPT CONTROLLERS ==================== -->
<script>
    // Calendar & Multi-select State
    let calCurrentDate = new Date();
    let calSelectedDateStr = new Date().toISOString().split('T')[0];
    let isMultiSelectMode = false;
    let calMultiSelectedDays = new Set();
    
    // Preload blocked days from professional model (Item 7, 8, 9)
    let calBlockedDays = @json(array_fill_keys($professional->blocked_dates ?? [], true));

    // Gigs data array from backend
    const existingAssignments = @json($assignments);

    // Initial calendar population on page load
    document.addEventListener('DOMContentLoaded', function() {
        renderCalendar();
        updateSelectedDayView();
    });

    function navigateCalendarMonth(delta) {
        calCurrentDate.setMonth(calCurrentDate.getMonth() + delta);
        renderCalendar();
    }

    function renderCalendar() {
        const year = calCurrentDate.getFullYear();
        const month = calCurrentDate.getMonth();
        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        
        const label = document.getElementById('cal-month-label');
        if (label) label.textContent = `${monthNames[month]} ${year}`;

        const grid = document.getElementById('cal-days-grid');
        if (!grid) return;
        grid.innerHTML = '';

        const firstDayIdx = (new Date(year, month, 1).getDay() + 6) % 7; // Monday = 0
        const totalDays = new Date(year, month + 1, 0).getDate();
        const todayStr = new Date().toISOString().split('T')[0];

        // Empty cells before start of month
        for (let i = 0; i < firstDayIdx; i++) {
            const blank = document.createElement('div');
            blank.className = 'py-2.5';
            grid.appendChild(blank);
        }

        // Days of month
        for (let day = 1; day <= totalDays; day++) {
            const dayStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const isToday = (dayStr === todayStr);
            const isSelected = (dayStr === calSelectedDateStr);
            const isMultiSelected = calMultiSelectedDays.has(dayStr);
            const isBlocked = calBlockedDays[dayStr] === true;

            // Check if day has booked gigs
            const hasGig = existingAssignments.some(a => {
                const eDate = a.staffing_request?.event_date;
                return eDate && eDate.startsWith(dayStr);
            });

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.onclick = () => selectCalendarDay(dayStr);

            let dayClasses = 'relative py-3 rounded-2xl font-black text-xs transition-all border cursor-pointer ';
            if (isMultiSelected) {
                dayClasses += 'ring-2 ring-pink-500 bg-pink-100 text-pink-900 border-pink-400 shadow-sm scale-105';
            } else if (isSelected) {
                dayClasses += 'bg-slate-900 text-white border-slate-900 shadow-sm';
            } else if (isToday) {
                dayClasses += 'border-amber-500 bg-amber-50/50 text-slate-900 font-black';
            } else if (isBlocked) {
                dayClasses += 'border-rose-200 bg-rose-50/70 text-rose-800';
            } else {
                dayClasses += 'border-slate-100 bg-slate-50/60 hover:bg-slate-100 text-slate-800';
            }
            btn.className = dayClasses;

            btn.innerHTML = `
                <span>${day}</span>
                ${hasGig ? '<span class="absolute bottom-1.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-amber-500"></span>' :
                  (isBlocked ? '<span class="absolute bottom-1.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-rose-500"></span>' :
                  '<span class="absolute bottom-1.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-emerald-500"></span>')}
            `;

            grid.appendChild(btn);
        }
    }

    // Item 8 & 9: Day Click with Interactive Popup & Multi-selection Support
    function selectCalendarDay(dayStr) {
        if (isMultiSelectMode) {
            // Multi-selection mode toggle (Item 9)
            if (calMultiSelectedDays.has(dayStr)) {
                calMultiSelectedDays.delete(dayStr);
            } else {
                calMultiSelectedDays.add(dayStr);
            }
            const countEl = document.getElementById('multiselect-count');
            if (countEl) countEl.textContent = calMultiSelectedDays.size;
            renderCalendar();
            return;
        }

        // Single Day Mode
        calSelectedDateStr = dayStr;
        renderCalendar();
        updateSelectedDayView();

        // Item 8: Popup modal on day click to mark available or block
        const isCurrentlyBlocked = calBlockedDays[dayStr] === true;
        const dateObj = new Date(dayStr + 'T00:00:00');
        const formatted = dateObj.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: `📅 ${formatted}`,
                html: `<p class="text-xs text-slate-500 mb-2">Manage crew availability for this date.</p>
                       <span class="inline-block px-3 py-1 rounded-full text-xs font-black ${isCurrentlyBlocked ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200'}">
                           Status: ${isCurrentlyBlocked ? '🚫 Blocked (Unavailable)' : '✅ Available for Bookings'}
                       </span>`,
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: '✅ Mark Available',
                confirmButtonColor: '#10b981',
                denyButtonText: '🚫 Block Day',
                denyButtonColor: '#f43f5e',
                cancelButtonText: 'Close',
                customClass: {
                    popup: 'rounded-3xl shadow-2xl border border-slate-100',
                    confirmButton: 'rounded-xl font-bold px-4 py-2 text-xs',
                    denyButton: 'rounded-xl font-bold px-4 py-2 text-xs',
                    cancelButton: 'rounded-xl font-bold px-4 py-2 text-xs'
                }
            }).then((res) => {
                if (res.isConfirmed) {
                    setDayStatusForSelected('Available');
                } else if (res.isDenied) {
                    setDayStatusForSelected('Blocked');
                }
            });
        }
    }

    // Item 9: Multi-Select Mode Controllers
    function toggleMultiSelectMode() {
        isMultiSelectMode = !isMultiSelectMode;
        const btn = document.getElementById('multi-select-toggle-btn');
        const bar = document.getElementById('cal-multiselect-bar');
        
        if (isMultiSelectMode) {
            calMultiSelectedDays.clear();
            if (btn) {
                btn.className = 'px-3 py-1.5 rounded-full bg-gradient-to-r from-amber-500 to-pink-500 text-white text-xs font-black transition-all flex items-center gap-1.5 cursor-pointer border-0 shadow-sm';
                btn.innerHTML = '<span>✓ Multi-Select Active</span>';
            }
            if (bar) bar.classList.remove('hidden');
            const countEl = document.getElementById('multiselect-count');
            if (countEl) countEl.textContent = '0';
        } else {
            cancelMultiSelect();
        }
        renderCalendar();
    }

    function cancelMultiSelect() {
        isMultiSelectMode = false;
        calMultiSelectedDays.clear();
        const btn = document.getElementById('multi-select-toggle-btn');
        const bar = document.getElementById('cal-multiselect-bar');
        if (btn) {
            btn.className = 'px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0';
            btn.innerHTML = '<span>☑️ Multi-Select</span>';
        }
        if (bar) bar.classList.add('hidden');
        renderCalendar();
    }

    function applyMultiSelectStatus(status) {
        if (calMultiSelectedDays.size === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'warning',
                    title: 'Please click on one or more dates first',
                    timer: 2500,
                    showConfirmButton: false
                });
            }
            return;
        }

        calMultiSelectedDays.forEach(d => {
            if (status === 'Blocked') {
                calBlockedDays[d] = true;
            } else {
                delete calBlockedDays[d];
            }
        });

        const updatedBlockedDates = Object.keys(calBlockedDays);
        saveBlockedDatesToBackend(updatedBlockedDates);

        showMyGigsToast(`${calMultiSelectedDays.size} days marked as ${status}!`);
        cancelMultiSelect();
        renderCalendar();
        updateSelectedDayView();
    }

    // Item 7: Bulk Block Modal Controllers (e.g. Block all Sundays)
    function openBulkBlockModal() {
        const modal = document.getElementById('modal-bulk-block');
        if (modal) modal.classList.remove('hidden');
    }

    function closeBulkBlockModal() {
        const modal = document.getElementById('modal-bulk-block');
        if (modal) modal.classList.add('hidden');
    }

    function toggleBulkPresetCustom(isCustom) {
        const customBox = document.getElementById('bulk-custom-range');
        if (customBox) {
            if (isCustom) customBox.classList.remove('hidden');
            else customBox.classList.add('hidden');
        }
    }

    function applyBulkBlock() {
        const selectedPreset = document.querySelector('input[name="bulk_preset"]:checked')?.value || 'sundays';
        let countAdded = 0;

        if (selectedPreset === 'sundays') {
            // Block all Sundays in next 90 days
            const today = new Date();
            for (let i = 0; i < 90; i++) {
                const cur = new Date(today);
                cur.setDate(today.getDate() + i);
                if (cur.getDay() === 0) { // 0 is Sunday
                    const str = cur.toISOString().split('T')[0];
                    calBlockedDays[str] = true;
                    countAdded++;
                }
            }
        } else if (selectedPreset === 'weekends') {
            // Block all Saturdays & Sundays in next 90 days
            const today = new Date();
            for (let i = 0; i < 90; i++) {
                const cur = new Date(today);
                cur.setDate(today.getDate() + i);
                if (cur.getDay() === 0 || cur.getDay() === 6) { // Sunday or Saturday
                    const str = cur.toISOString().split('T')[0];
                    calBlockedDays[str] = true;
                    countAdded++;
                }
            }
        } else if (selectedPreset === 'custom') {
            const startVal = document.getElementById('bulk-start-date')?.value;
            const endVal = document.getElementById('bulk-end-date')?.value;
            if (startVal && endVal) {
                let start = new Date(startVal + 'T00:00:00');
                const end = new Date(endVal + 'T00:00:00');
                while (start <= end) {
                    const str = start.toISOString().split('T')[0];
                    calBlockedDays[str] = true;
                    countAdded++;
                    start.setDate(start.getDate() + 1);
                }
            }
        }

        const updatedBlockedDates = Object.keys(calBlockedDays);
        saveBlockedDatesToBackend(updatedBlockedDates);

        closeBulkBlockModal();
        renderCalendar();
        updateSelectedDayView();

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `Bulk blocked ${countAdded} days successfully!`,
                timer: 3500,
                showConfirmButton: false
            });
        }
    }

    function saveBlockedDatesToBackend(blockedDatesArray) {
        fetch('{{ route("professional.availability.update") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                blocked_dates: blockedDatesArray
            })
        }).catch(e => console.error(e));
    }

    function updateSelectedDayView() {
        const dateObj = new Date(calSelectedDateStr + 'T00:00:00');
        const formatted = dateObj.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        
        const dateEl = document.getElementById('cal-selected-day-date');
        const statusEl = document.getElementById('cal-selected-day-status');
        const gigsEl = document.getElementById('cal-selected-day-gigs');

        if (dateEl) dateEl.textContent = formatted;

        const isBlocked = calBlockedDays[calSelectedDateStr] === true;
        const gigsOnDay = existingAssignments.filter(a => {
            const eDate = a.staffing_request?.event_date;
            return eDate && eDate.startsWith(calSelectedDateStr);
        });

        if (gigsOnDay.length > 0) {
            if (statusEl) {
                statusEl.textContent = `${gigsOnDay.length} Confirmed Gig(s)`;
                statusEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900';
            }
            if (gigsEl) {
                gigsEl.innerHTML = gigsOnDay.map(g => `
                    <div class="font-extrabold text-slate-800">
                        • ${escapeHtml(g.staffing_request?.event_name || 'Event Gig')} (${escapeHtml(g.staffing_request?.location || 'Nairobi')})
                    </div>
                `).join('');
            }
        } else if (isBlocked) {
            if (statusEl) {
                statusEl.textContent = 'Blocked (Unavailable)';
                statusEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700';
            }
            if (gigsEl) gigsEl.textContent = 'This date is marked as unavailable. Clients will not be able to book you.';
        } else {
            if (statusEl) {
                statusEl.textContent = 'Available';
                statusEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800';
            }
            if (gigsEl) gigsEl.textContent = 'No confirmed gigs on this date yet — Open for client bookings.';
        }
    }

    function setDayStatusForSelected(status) {
        if (status === 'Blocked') {
            calBlockedDays[calSelectedDateStr] = true;
            showMyGigsToast(`${calSelectedDateStr} marked as Blocked.`);
        } else {
            delete calBlockedDays[calSelectedDateStr];
            showMyGigsToast(`${calSelectedDateStr} marked as Available.`);
        }
        renderCalendar();
        updateSelectedDayView();

        // AJAX update to backend availability
        fetch('{{ route("professional.availability.update") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                status: status === 'Blocked' ? 'Busy' : 'Available',
                date: calSelectedDateStr
            })
        }).catch(e => console.error(e));
    }

    function quickBlockToday() {
        const todayStr = new Date().toISOString().split('T')[0];
        calSelectedDateStr = todayStr;
        setDayStatusForSelected('Blocked');
    }

    function openAddGigForSelectedDate() {
        openAddGigModal(calSelectedDateStr);
    }

    // Scheduling Settings summary updater
    function updateSchedulingSummary() {
        const remind = document.getElementById('sched-remind')?.value || '24 hours before';
        const buffer = document.getElementById('sched-buffer')?.value || '60 minutes';
        const max = document.getElementById('sched-max')?.value || '2 gigs / day';
        const el = document.getElementById('sched-summary-text');
        if (el) el.textContent = `Buffer ${buffer} • ${max} • Reminder ${remind.toLowerCase()}.`;
    }

    // Filter Tabs
    let currentActiveTab = 'Active';

    function setGigTab(tabName) {
        currentActiveTab = tabName;

        // Toggle button styling
        document.querySelectorAll('.gig-filter-btn').forEach(btn => {
            btn.className = 'gig-filter-btn px-4 py-2 rounded-xl transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap';
        });
        const activeBtn = document.getElementById(`tab-btn-${tabName.toLowerCase()}`);
        if (activeBtn) {
            activeBtn.className = 'gig-filter-btn px-4 py-2 rounded-xl transition-all bg-slate-900 text-white shadow-sm whitespace-nowrap';
        }

        // Toggle MyBids panel
        const mybidsPanel = document.getElementById('mybids-panel');
        if (mybidsPanel) {
            if (tabName === 'MyBids') {
                mybidsPanel.classList.remove('hidden');
            } else {
                mybidsPanel.classList.add('hidden');
            }
        }

        // Filter cards in view
        let visibleCount = 0;
        document.querySelectorAll('.gig-card').forEach(card => {
            const status = card.dataset.status;
            let show = false;

            if (tabName === 'Active') {
                show = (status === 'accepted' || status === 'assigned');
            } else if (tabName === 'Requests') {
                show = (status === 'assigned');
            } else if (tabName === 'Confirmed') {
                show = (status === 'accepted');
            } else if (tabName === 'PastShows') {
                show = (status === 'completed' || status === 'declined' || status === 'cancelled');
            } else if (tabName === 'MyBids') {
                show = true;
            }

            if (show) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        const countEl = document.getElementById('gigs-view-count');
        if (countEl) countEl.textContent = `${visibleCount} gigs in this view`;
    }

    // 5-Stage Shift Lifecycle Stepper
    const stageTitles = [
        "Shift Confirmed",
        "On My Way to Venue",
        "Clocked In & Active",
        "Shift Paused",
        "Shift Finished"
    ];
    const stageBtnLabels = [
        "🚀 I'm On My Way",
        "⏱️ Clock In",
        "⏸️ Pause Shift",
        "▶️ Resume Shift",
        "Finished ✓"
    ];

    function advanceGigStage(jobId, btn) {
        const card = document.querySelector(`.gig-card[data-gig-id="${jobId}"]`);
        if (!card) return;

        let currentStage = parseInt(card.dataset.progress || '0');
        let nextStage = (currentStage + 1);

        if (nextStage > 4) nextStage = 4;

        card.dataset.progress = nextStage;

        const labelText = card.querySelector('.stage-label-text');
        const stepText = card.querySelector('.stage-step-text');
        const bar = card.querySelector('.stage-progress-bar');

        if (labelText) labelText.textContent = stageTitles[nextStage];
        if (stepText) stepText.textContent = `${nextStage + 1} / 5`;
        if (bar) bar.style.width = `${((nextStage + 1) / 5) * 100}%`;

        if (nextStage < 4) {
            btn.textContent = stageBtnLabels[nextStage];
        } else {
            btn.outerHTML = '<span class="px-4 py-2 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 border border-emerald-300">Finished ✓</span>';
            
            // Mark completed in database
            const token = '{{ csrf_token() }}';
            fetch(`/professional/jobs/${jobId}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `_token=${token}&_method=PATCH&status=completed`
            }).catch(e => console.error(e));
        }

        showMyGigsToast(`Shift status updated to: ${stageTitles[nextStage]}`);
    }

    function toggleGigDetails(jobId, btn) {
        const box = document.getElementById(`gig-details-${jobId}`);
        if (!box) return;
        box.classList.toggle('hidden');
        btn.textContent = box.classList.contains('hidden') ? 'Details & Notes' : 'Hide Details';
    }

    function rateGigIntensity(jobId, stars) {
        alert(`Rated intensity ${stars}/5 for this gig.`);
    }

    // Quick Bid Form Submission
    async function submitQuickBid() {
        const name = document.getElementById('bid-recipient-name')?.value.trim();
        const email = document.getElementById('bid-recipient-email')?.value.trim();
        const title = document.getElementById('bid-gig-title')?.value.trim();
        const note = document.getElementById('bid-note')?.value.trim();

        if (!name || !email || !title) {
            alert('Please fill in recipient name, email, and gig title.');
            return;
        }

        try {
            const response = await fetch('{{ route("professional.bids.send") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    recipient_name: name,
                    recipient_email: email,
                    gig_title: title,
                    note: note || null
                })
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.success) {
                alert(data.message || 'Failed to send bid email. Please try again.');
                return;
            }

            const sentList = document.getElementById('sent-bids-list');
            if (sentList) {
                const div = document.createElement('div');
                div.className = 'p-3.5 bg-white border border-slate-200 rounded-2xl flex flex-wrap items-center justify-between gap-3 text-xs';
                div.innerHTML = `
                    <div>
                        <b class="font-black text-slate-900 block">${escapeHtml(title)}</b>
                        <span class="text-[11px] text-slate-500">To ${escapeHtml(name)} • ${escapeHtml(email)} • Today</span>
                        ${note ? `<p class="text-[11px] text-slate-600 italic mt-0.5">“${escapeHtml(note)}”</p>` : ''}
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-200">
                        Sent / Waiting
                    </span>
                `;
                sentList.prepend(div);
            }

            // Reset
            document.getElementById('bid-recipient-name').value = '';
            document.getElementById('bid-recipient-email').value = '';
            document.getElementById('bid-gig-title').value = '';
            document.getElementById('bid-note').value = '';

            showMyGigsToast(data.message || `Bid email and verified CV sent to ${email} successfully!`);
        } catch (err) {
            alert('Network error while sending bid email. Please try again.');
        }
    }

    // Add Gig Modal
    function openAddGigModal(prefillDate = null) {
        const modal = document.getElementById('modal-add-gig');
        if (modal) {
            if (prefillDate) {
                const dateInput = document.getElementById('new-gig-date');
                if (dateInput) dateInput.value = prefillDate;
            }
            modal.classList.remove('hidden');
        }
    }

    function closeAddGigModal() {
        const modal = document.getElementById('modal-add-gig');
        if (modal) modal.classList.add('hidden');
    }

    function saveNewGig() {
        const title = document.getElementById('new-gig-title')?.value.trim();
        const client = document.getElementById('new-gig-client')?.value.trim();
        const date = document.getElementById('new-gig-date')?.value;
        const time = document.getElementById('new-gig-time')?.value.trim() || '08:00 – 18:00';
        const amount = document.getElementById('new-gig-amount')?.value.trim() || '8000';
        const location = document.getElementById('new-gig-location')?.value.trim() || 'Nairobi';
        const notes = document.getElementById('new-gig-notes')?.value.trim() || '';

        if (!title || !client || !date) {
            alert('Please enter gig title, client, and event date.');
            return;
        }

        const cardsList = document.getElementById('gigs-cards-list');
        const emptyState = document.getElementById('gigs-empty-state');
        if (emptyState) emptyState.remove();

        const newId = 'custom-' + Date.now();
        const initials = title.substring(0, 2).toUpperCase();

        const newCard = document.createElement('article');
        newCard.className = 'gig-card bg-slate-50 border border-slate-200/90 rounded-3xl p-5 sm:p-6 transition-all duration-200 hover:border-slate-300 space-y-4';
        newCard.dataset.status = 'accepted';
        newCard.dataset.gigId = newId;
        newCard.dataset.progress = '0';

        newCard.innerHTML = `
            <div class="flex items-start justify-between gap-3 flex-wrap">
                <div class="flex items-start gap-3 min-w-0">
                    <div class="w-12 h-12 rounded-2xl shrink-0 flex items-center justify-center text-white font-black text-base shadow-sm"
                        style="background: linear-gradient(135deg, #111110 0%, #ff6a1a 100%);">
                        ${initials}
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base sm:text-lg font-black text-slate-900 leading-tight truncate">${escapeHtml(title)}</h3>
                        <p class="text-xs text-slate-500 font-semibold mt-0.5">${escapeHtml(client)} • ${date} • ${escapeHtml(time)}</p>
                        <p class="text-xs text-slate-500 flex items-center gap-1 mt-0.5"><span>📍</span><span>${escapeHtml(location)}</span></p>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <span class="text-base sm:text-lg font-black text-slate-900 block">KES ${Number(amount).toLocaleString()}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-block mt-1">Confirmed • Held</span>
                </div>
            </div>
            <div class="pt-2 border-t border-slate-200/80 space-y-2">
                <div class="flex justify-between text-[11px] font-black text-slate-500">
                    <span class="stage-label-text">Shift Confirmed</span>
                    <span class="stage-step-text">1 / 5</span>
                </div>
                <div class="h-2 bg-slate-200/90 rounded-full overflow-hidden">
                    <div class="stage-progress-bar h-full bg-gradient-to-r from-amber-500 via-orange-500 to-emerald-500 transition-all duration-300" style="width: 20%;"></div>
                </div>
                <div class="flex justify-between text-[10px] font-extrabold text-slate-400">
                    <span>Confirmed</span><span>On My Way</span><span>Clocked In</span><span>Paused</span><span>Finished</span>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="advanceGigStage('${newId}', this)" class="btn-advance-stage px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs shadow-sm transition-all border-0 cursor-pointer">
                        🚀 I'm On My Way
                    </button>
                    <button type="button" onclick="toggleGigDetails('${newId}', this)" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-extrabold text-xs transition-all cursor-pointer">
                        Details & Notes
                    </button>
                </div>
                <span class="text-[11px] text-slate-400 font-bold">Intensity: 4 / 5</span>
            </div>
            <div id="gig-details-${newId}" class="hidden pt-3 border-t border-slate-200/80 text-xs text-slate-600 space-y-2 bg-white p-4 rounded-2xl shadow-inner">
                <b>Brief & Notes:</b>
                <p>${escapeHtml(notes || 'Self-added custom event gig.')}</p>
            </div>
        `;

        cardsList.prepend(newCard);
        closeAddGigModal();
        showMyGigsToast(`Gig "${title}" added to your schedule!`);
    }

    // Counter modal handlers
    function openShiftCounterModal(propId, reqId, currentAmount, currentTravel) {
        document.getElementById('counter-modal-prop-id').value = propId || '';
        document.getElementById('counter-modal-req-id').value = reqId || '';
        document.getElementById('counter-modal-amount').value = currentAmount || 3500;
        document.getElementById('counter-modal-travel').value = currentTravel || 0;
        document.getElementById('shift-counter-modal').classList.remove('hidden');
    }

    function closeShiftCounterModal() {
        document.getElementById('shift-counter-modal').classList.add('hidden');
    }

    function showMyGigsToast(msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: msg,
                timer: 3500,
                showConfirmButton: false
            });
        } else {
            const toast = document.getElementById('mygigs-toast');
            if (toast) {
                toast.textContent = msg;
                toast.classList.remove('hidden');
                setTimeout(() => toast.classList.add('hidden'), 3500);
            }
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }
</script>
@endsection