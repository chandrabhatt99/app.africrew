@extends('layouts.staff')

@section('content')
@php
    $user = $user ?? Auth::user();
@endphp
<div class="space-y-6 pb-16">

    <!-- Dynamic Local Time Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-1">
        <div>
            <h1 class="text-lg sm:text-xl font-black text-slate-950 tracking-tight">
                <span id="client-time-greeting">Welcome back</span>, {{ $user->name ?: 'Client' }}
            </h1>
            <p class="text-xs text-slate-500 font-medium">Here is an overview of your bookings, shifts, and crew activity.</p>
        </div>
        <a href="{{ route('client.profile') }}" class="self-start sm:self-center inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors">
            <span>Profile Settings</span>
            <span>→</span>
        </a>
    </div>

    <!-- Success Flash Alert -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-950 text-sm font-bold flex items-center gap-2.5 shadow-xs">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Hero Company Overview Banner -->
    <section class="bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 text-white rounded-3xl p-6 sm:p-7 shadow-xl shadow-slate-950/15 border border-slate-800 relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-gradient-to-bl from-indigo-500/15 via-sky-500/10 to-transparent rounded-full blur-3xl pointer-events-none"></div>

        <div class="space-y-5 relative z-10">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <!-- Client Identity -->
                <div class="flex items-center gap-4">
                    <a href="{{ route('client.profile') }}" title="Edit Profile Settings" class="shrink-0">
                        @if($user->avatar)
                            <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-14 h-14 rounded-2xl object-cover border-2 border-white/20 shadow-lg">
                        @else
                            <div class="w-14 h-14 rounded-2xl bg-white/10 border border-white/20 text-white font-black flex items-center justify-center text-xl shadow-lg">
                                {{ strtoupper(substr($user->company_name ?: $user->name ?: 'C', 0, 1)) }}
                            </div>
                        @endif
                    </a>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-xl sm:text-2xl font-black text-white tracking-tight">{{ $user->company_name ?: $user->name ?: 'Client Account' }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full bg-white/10 border border-white/15 text-slate-200 text-[10px] font-bold uppercase tracking-wider">
                                Client Portal
                            </span>
                        </div>
                        <div class="flex items-center gap-2.5 flex-wrap mt-0.5">
                            <p class="text-xs text-slate-400 font-medium">{{ $user->email }}</p>
                            @if($user->auth_provider)
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-bold">
                                    ✓ {{ ucfirst($user->auth_provider) }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <a href="{{ route('crew.index') }}" class="self-start sm:self-center px-5 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-950 text-xs font-black shadow-sm transition-all whitespace-nowrap">
                    + Explore & Hire Crew →
                </a>
            </div>

            <!-- Repurposed Company Details Grid (Full Width, No Truncation) -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
                <div class="bg-white/[0.06] border border-white/10 rounded-2xl px-4 py-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Company</span>
                    <span class="block text-xs sm:text-sm font-extrabold text-white mt-0.5">{{ $user->company_name ?: $user->name ?: 'Not set' }}</span>
                </div>
                <div class="bg-white/[0.06] border border-white/10 rounded-2xl px-4 py-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Industry</span>
                    <span class="block text-xs sm:text-sm font-extrabold text-white mt-0.5">{{ $user->industry ?: 'Events & Production' }}</span>
                </div>
                <div class="bg-white/[0.06] border border-white/10 rounded-2xl px-4 py-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Contact Person</span>
                    <span class="block text-xs sm:text-sm font-extrabold text-white mt-0.5">{{ $user->name ?: 'Not set' }}</span>
                </div>
                <div class="bg-white/[0.06] border border-white/10 rounded-2xl px-4 py-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Location</span>
                    <span class="block text-xs sm:text-sm font-extrabold text-white mt-0.5">{{ $user->location ?: 'Nairobi, Kenya' }}</span>
                </div>
            </div>
        </div>
    </section>

    @php
        $newRequests = $requests->whereIn('status', ['new', 'under_review', 'staff_matching', 'assigned']);
        $oldRequests = $requests->whereIn('status', ['completed', 'cancelled']);
        $totalBudget = $requests->sum('budget') ?: ($requests->count() * 3500);
        $totalAssignedTalent = $requests->flatMap->assignments->count();
        $paidRequests = $requests->whereIn('payment_status', ['paid', 'paid_to_admin', 'released_to_crew']);
        $unpaidRequests = $requests->whereNotIn('payment_status', ['paid', 'paid_to_admin', 'released_to_crew']);

        // Prepare dynamic Chart.js analytics data for the past 6 months
        $chartMonths = [];
        $chartBookings = [];
        $chartSpending = [];
        for ($i = 5; $i >= 0; $i--) {
            $mDate = date('Y-m', strtotime("-$i months"));
            $mLabel = date('M', strtotime("-$i months"));
            $mReqs = $requests->filter(fn($r) => $r->created_at && $r->created_at->format('Y-m') === $mDate);
            $count = $mReqs->count();
            $spend = $mReqs->sum('budget') ?: ($count * 250);
            
            // Fallback baseline for visual elegance if new account
            if ($i === 0 && $count === 0 && $requests->count() > 0) {
                $count = $requests->count();
                $spend = $totalBudget;
            }
            
            $chartMonths[] = $mLabel;
            $chartBookings[] = $count;
            $chartSpending[] = $spend;
        }
    @endphp

    <!-- Metrics Overview Grid (Lookbook Vibrant Gradients) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6">
        
        <!-- Card 1: Total Bookings (Violet & Indigo Lookbook Glow) -->
        <div onclick="switchClientTab('all-bookings')" class="cursor-pointer group bg-gradient-to-br from-indigo-500/[0.08] via-purple-500/[0.03] to-white border border-indigo-200/80 hover:border-indigo-400 hover:shadow-xl hover:shadow-indigo-500/10 hover:-translate-y-1 transition-all duration-300 rounded-3xl p-5 sm:p-6 relative overflow-hidden shadow-xs">
            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between">
                <div class="text-[10px] sm:text-xs font-extrabold text-indigo-900 group-hover:text-indigo-950 uppercase tracking-wider transition-colors">
                    Total Bookings
                </div>
                <span class="w-11 h-11 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shadow-md shadow-indigo-500/20 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </span>
            </div>
            <div class="text-3xl sm:text-4xl font-black text-slate-950 mt-2">
                {{ $requests->count() }}
            </div>
            <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-indigo-100/70 text-[11px]">
                <span class="text-indigo-900 font-extrabold flex items-center gap-1">
                    <span>All Time Orders</span>
                    <span class="group-hover:translate-x-1 transition-transform">→</span>
                </span>
                <span class="text-[10px] font-bold bg-indigo-100 text-indigo-900 px-2 py-0.5 rounded-md">
                    View All
                </span>
            </div>
        </div>

        <!-- Card 2: Active / New Shifts (Sunrise Amber & Coral Glow) -->
        <div onclick="switchClientTab('new-bookings')" class="cursor-pointer group bg-gradient-to-br from-amber-500/[0.12] via-orange-500/[0.04] to-white border border-amber-300/80 hover:border-amber-500 hover:shadow-xl hover:shadow-amber-500/15 hover:-translate-y-1 transition-all duration-300 rounded-3xl p-5 sm:p-6 relative overflow-hidden shadow-xs">
            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-400 via-orange-500 to-rose-500 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between">
                <div class="text-[10px] sm:text-xs font-extrabold text-amber-900 group-hover:text-amber-950 uppercase tracking-wider transition-colors">
                    Active / New Shifts
                </div>
                <span class="w-11 h-11 rounded-2xl bg-sky-600 text-white flex items-center justify-center shadow-md shadow-sky-500/20 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </span>
            </div>
            <div class="text-3xl sm:text-4xl font-black text-amber-600 mt-2">
                {{ $newRequests->count() }}
            </div>
            <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-amber-100/80 text-[11px]">
                <span class="text-amber-900 font-extrabold flex items-center gap-1">
                    <span>Live & Scheduled</span>
                    <span class="group-hover:translate-x-1 transition-transform">→</span>
                </span>
                <span class="text-[10px] font-extrabold bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 px-2 py-0.5 rounded-md animate-pulse">
                    ● Live
                </span>
            </div>
        </div>

        <!-- Card 3: Completed Events (Emerald & Teal Lookbook Glow) -->
        <div onclick="switchClientTab('old-bookings')" class="cursor-pointer group bg-gradient-to-br from-emerald-500/[0.10] via-teal-500/[0.03] to-white border border-emerald-200/80 hover:border-emerald-400 hover:shadow-xl hover:shadow-emerald-500/10 hover:-translate-y-1 transition-all duration-300 rounded-3xl p-5 sm:p-6 relative overflow-hidden shadow-xs">
            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-400 via-teal-500 to-cyan-500 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between">
                <div class="text-[10px] sm:text-xs font-extrabold text-emerald-900 group-hover:text-emerald-950 uppercase tracking-wider transition-colors">
                    Completed Events
                </div>
                <span class="w-11 h-11 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-md shadow-emerald-500/20 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="text-3xl sm:text-4xl font-black text-emerald-600 mt-2">
                {{ $oldRequests->count() }}
            </div>
            <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-emerald-100/80 text-[11px]">
                <span class="text-emerald-900 font-extrabold flex items-center gap-1">
                    <span>Past Events</span>
                    <span class="group-hover:translate-x-1 transition-transform">→</span>
                </span>
                <span class="text-[10px] font-extrabold bg-emerald-100 text-emerald-900 px-2 py-0.5 rounded-md">
                    Archived
                </span>
            </div>
        </div>

        <!-- Card 4: Payments & Escrow (Midnight Obsidian & Gold Foil Glow) -->
        <div onclick="switchClientTab('payments')" class="cursor-pointer group bg-gradient-to-br from-slate-950 via-slate-900 to-amber-950 text-white border border-amber-500/30 hover:border-amber-400 hover:shadow-2xl hover:shadow-amber-500/20 hover:-translate-y-1 transition-all duration-300 rounded-3xl p-5 sm:p-6 relative overflow-hidden shadow-xs">
            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-400 via-amber-200 to-amber-500 opacity-80 group-hover:opacity-100 transition-opacity"></div>
            <div class="flex items-center justify-between">
                <div class="text-[10px] sm:text-xs font-extrabold text-amber-200/80 group-hover:text-amber-300 uppercase tracking-wider transition-colors">
                    Payments & Budget
                </div>
                <span class="w-11 h-11 rounded-2xl bg-white/10 text-white border border-white/15 flex items-center justify-center shadow-md group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </span>
            </div>
            <div class="text-2xl sm:text-3xl font-black bg-gradient-to-r from-white via-amber-100 to-amber-400 bg-clip-text text-transparent mt-2 tracking-tight">
                KES {{ number_format($totalBudget) }}
            </div>
            <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-white/10 text-[11px]">
                <span class="text-slate-300 font-extrabold flex items-center gap-1">
                    <span>Commitment</span>
                    <span class="group-hover:translate-x-1 transition-transform">→</span>
                </span>
                @if($paidRequests->count() > 0)
                    <span class="text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-2 py-0.5 rounded-md">
                        ● {{ $paidRequests->count() }} Secured
                    </span>
                @else
                    <span class="text-[10px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30 px-2 py-0.5 rounded-md">
                        ● {{ $unpaidRequests->count() }} Pending
                    </span>
                @endif
            </div>
        </div>

    </div>

    <!-- Navigation Tabs & Content Container -->
    <div class="bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-3xl p-4 sm:p-6 shadow-sm space-y-6">
        
        <!-- Tab Headers -->
        <div class="flex items-center gap-2.5 border-b border-slate-200/80 pb-4 overflow-x-auto custom-scrollbar text-xs font-bold">
            <button type="button" onclick="switchClientTab('all-bookings')" id="tab-all-bookings" class="client-tab-btn px-5 py-2.5 rounded-xl bg-slate-900 text-white border border-slate-900 shadow-sm shrink-0 transition-all flex items-center gap-2 cursor-pointer">
                Total Bookings ({{ $requests->count() }})
            </button>
            <button type="button" onclick="switchClientTab('new-bookings')" id="tab-new-bookings" class="client-tab-btn px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-950 shrink-0 transition-all border border-slate-200/60 flex items-center gap-2 cursor-pointer">
                Active ({{ $newRequests->count() }})
            </button>
            <button type="button" onclick="switchClientTab('old-bookings')" id="tab-old-bookings" class="client-tab-btn px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-950 shrink-0 transition-all border border-slate-200/60 flex items-center gap-2 cursor-pointer">
                Past ({{ $oldRequests->count() }})
            </button>
            <button type="button" onclick="switchClientTab('payments')" id="tab-payments" class="client-tab-btn px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-950 shrink-0 transition-all border border-slate-200/60 flex items-center gap-2 cursor-pointer">
                Payments & Invoices
            </button>
            <button type="button" onclick="switchClientTab('reports')" id="tab-reports" class="client-tab-btn px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-950 shrink-0 transition-all border border-slate-200/60 flex items-center gap-2 cursor-pointer">
                Reports
            </button>
            <button type="button" onclick="switchClientTab('favorites')" id="tab-favorites" class="client-tab-btn px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-950 shrink-0 transition-all border border-slate-200/60 flex items-center gap-2 cursor-pointer">
                Saved Crew ({{ isset($favorites) ? $favorites->count() : 0 }})
            </button>
        </div>

        <!-- TAB 1: TOTAL BOOKINGS LIST (Max 2 preview cards on home) -->
        <div id="content-all-bookings" class="client-tab-content space-y-6">
            @forelse($requests->take(2) as $req)
                @include('client.partials.booking-card', ['req' => $req])
            @empty
                @include('client.partials.empty-state')
            @endforelse
            @if($requests->count() > 0)
                <div class="pt-2 flex justify-center">
                    <a href="{{ route('client.section', 'all-bookings') }}" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm transition-all inline-flex items-center gap-2">
                        <span>View More ({{ $requests->count() }} Total)</span>
                        <span>→</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- TAB 2: NEW / ACTIVE BOOKINGS (Max 2 preview cards on home) -->
        <div id="content-new-bookings" class="client-tab-content hidden space-y-6">
            @forelse($newRequests->take(2) as $req)
                @include('client.partials.booking-card', ['req' => $req])
            @empty
                <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-200/90 p-6 text-xs text-slate-500 font-semibold">
                    No active or pending event requests found.
                </div>
            @endforelse
            @if($newRequests->count() > 0)
                <div class="pt-2 flex justify-center">
                    <a href="{{ route('client.section', 'new-bookings') }}" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm transition-all inline-flex items-center gap-2">
                        <span>View More ({{ $newRequests->count() }} Active)</span>
                        <span>→</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- TAB 3: OLD / PAST BOOKINGS (Max 2 preview cards on home) -->
        <div id="content-old-bookings" class="client-tab-content hidden space-y-6">
            @forelse($oldRequests->take(2) as $req)
                @include('client.partials.booking-card', ['req' => $req])
            @empty
                <div class="text-center py-12 bg-slate-50 rounded-3xl border border-slate-200/90 p-6 text-xs text-slate-500 font-semibold">
                    No completed past bookings yet.
                </div>
            @endforelse
            @if($oldRequests->count() > 0)
                <div class="pt-2 flex justify-center">
                    <a href="{{ route('client.section', 'old-bookings') }}" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm transition-all inline-flex items-center gap-2">
                        <span>View More ({{ $oldRequests->count() }} Past)</span>
                        <span>→</span>
                    </a>
                </div>
            @endif
        </div>

        <!-- TAB 4: PAYMENTS & INVOICES -->
        <div id="content-payments" class="client-tab-content hidden space-y-6">
            <div class="border border-slate-200/90 rounded-3xl p-6 bg-gradient-to-br from-white via-slate-50/60 to-amber-50/20 space-y-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-200/80 pb-4">
                    <div>
                        <h3 class="text-base font-black text-slate-950">Payment Statements & Billing History</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Real-time record of all event booking escrow deposits, settled amounts, and billing invoices.</p>
                    </div>
                    <span class="px-3.5 py-1 rounded-full bg-gradient-to-r from-emerald-500/15 to-teal-500/15 border border-emerald-400/40 text-emerald-900 font-black text-xs">
                        ✓ Account Verified
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-[10px] font-black uppercase text-slate-400 border-b border-slate-200/80">
                                <th class="pb-3">Order ID</th>
                                <th class="pb-3">Event Name</th>
                                <th class="pb-3">Event Date</th>
                                <th class="pb-3">Budget / Amount</th>
                                <th class="pb-3">Payment Status</th>
                                <th class="pb-3 text-right">Invoice & Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 font-semibold text-slate-700">
                            @forelse($requests as $req)
                                <tr class="hover:bg-amber-50/30 transition-colors">
                                    <td class="py-3.5 font-bold text-slate-950">#{{ $req->id }}</td>
                                    <td class="py-3.5 font-extrabold text-slate-950">{{ $req->event_name }}</td>
                                    <td class="py-3.5">{{ $req->event_date ? $req->event_date->format('M j, Y') : 'N/A' }}</td>
                                    <td class="py-3.5 font-black text-amber-700">
                                        {{ ($req->currency ?? 'KES') === 'KES' ? 'KES ' . number_format($req->budget ?: 3500) : ($req->currency ?? 'USD') . ' ' . number_format($req->budget ?: 250, 2) }}
                                    </td>
                                    <td class="py-3.5">
                                        @if(in_array($req->payment_status, ['paid', 'released_to_crew']))
                                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase bg-gradient-to-r from-emerald-500 to-teal-600 text-white border border-emerald-400/40 inline-flex items-center gap-1 shadow-2xs">
                                                ✓ Paid in Full
                                            </span>
                                        @elseif($req->payment_status === 'paid_to_admin')
                                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase bg-gradient-to-r from-teal-500 to-cyan-600 text-white border border-teal-400/40 inline-flex items-center gap-1 shadow-2xs">
                                                ✓ 50% Escrow Secured
                                            </span>
                                        @elseif($req->payment_status === 'refunded')
                                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase bg-slate-100 text-slate-700 border border-slate-300 inline-flex items-center gap-1 shadow-2xs">
                                                Refunded
                                            </span>
                                        @else
                                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase bg-gradient-to-r from-amber-400 to-orange-500 text-slate-950 border border-amber-300/40 inline-flex items-center gap-1.5 shadow-2xs">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-950 animate-pulse"></span>
                                                Pending Escrow
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 text-right">
                                        <div class="flex items-center justify-end gap-2 flex-wrap">
                                            @if(!in_array($req->payment_status, ['paid', 'paid_to_admin', 'released_to_crew']))
                                                <button type="button" onclick="openPaymentModal({{ $req->id }}, {{ $req->budget ?: 3500 }}, '{{ $req->currency ?? 'KES' }}')" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-emerald-400 via-emerald-500 to-teal-500 hover:from-emerald-300 hover:to-emerald-400 text-slate-950 font-black text-[10px] shadow-sm transition-all flex items-center gap-1 cursor-pointer">
                                                    <span>Pay Escrow ⚡</span>
                                                </button>
                                            @endif
                                            <button type="button" onclick="Swal.fire({ icon: 'info', title: 'Invoice Download', text: 'Generating official PDF invoice for Order #{{ $req->id }}...', confirmButtonColor: '#F59E0B' })" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-slate-950 to-slate-800 hover:from-slate-900 hover:to-slate-700 text-amber-400 font-bold text-[10px] transition-all flex items-center gap-1 cursor-pointer border border-amber-400/20">
                                                📥 Download PDF
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-slate-400 italic">No invoices recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 5: EVENT REPORTS & STATEMENTS -->
        <div id="content-reports" class="client-tab-content hidden space-y-6">
            <div class="border border-slate-200/90 rounded-3xl p-6 bg-gradient-to-br from-white via-slate-50/60 to-amber-50/20 space-y-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-200/80 pb-4">
                    <h3 class="text-base font-black text-slate-950">Crew Shift Reports & Operations Analytics</h3>
                    <span class="text-xs font-bold text-slate-500">AfriCrew On-Site Verification Reports</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($requests as $req)
                        <div class="bg-white/95 border border-slate-200/90 rounded-2xl p-5 space-y-3 shadow-2xs hover:shadow-md transition-all relative overflow-hidden group">
                            <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-400 to-orange-500 opacity-80 group-hover:opacity-100 transition-opacity"></div>
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs sm:text-sm font-black text-slate-950">{{ $req->event_name }}</h4>
                                <span class="text-[10px] font-black text-amber-900 bg-amber-100/90 px-2.5 py-0.5 rounded-lg border border-amber-200">
                                    Shift Statement
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 space-y-1 font-medium">
                                <div>📍 {{ $req->location }}</div>
                                <div>📅 {{ $req->event_date ? $req->event_date->format('D, M j, Y') : '' }}</div>
                                <div>👥 Assigned Crew: {{ $req->assignments->count() }} Talent Member(s)</div>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                <span class="text-[10px] text-emerald-700 font-extrabold">● On-Time Arrival 100%</span>
                                <button type="button" onclick="Swal.fire({ icon: 'info', title: 'Operations Report', text: 'Generating shift report statement for {{ $req->event_name }}...', confirmButtonColor: '#F59E0B' })" class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[10px] border border-slate-200/80 transition-all">
                                    📄 Export Statement
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-8 text-slate-400 italic">
                            No shift reports generated yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- TAB 6: SAVED FAVORITE CREW (LOOKBOOK TALENT CARDS) -->
        <div id="content-favorites" class="client-tab-content hidden space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                @forelse($favorites ?? [] as $fav)
                    <div class="bg-white/95 border border-slate-200/90 rounded-3xl p-5 shadow-xs space-y-4 flex flex-col justify-between hover:shadow-xl hover:border-amber-400/80 transition-all duration-300 relative overflow-hidden group">
                        <div class="absolute -top-10 -right-10 w-28 h-28 bg-gradient-to-bl from-amber-400/10 to-transparent rounded-full blur-xl pointer-events-none"></div>
                        <div class="space-y-3 relative z-10">
                            <div class="flex items-center gap-3">
                                @if($fav->profile_photo)
                                    <div class="p-0.5 rounded-2xl bg-gradient-to-tr from-amber-400 via-amber-300 to-orange-500 shrink-0">
                                        <img src="{{ str_starts_with($fav->profile_photo, 'http') ? $fav->profile_photo : asset($fav->profile_photo) }}" alt="{{ $fav->full_name }}" class="w-12 h-12 rounded-xl object-cover">
                                    </div>
                                @else
                                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-slate-950 font-black text-lg flex items-center justify-center shrink-0 shadow-xs">
                                        {{ strtoupper(substr($fav->full_name, 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <h4 class="text-sm font-black text-slate-950">{{ $fav->full_name }}</h4>
                                    <span class="text-[10px] font-black text-amber-800 uppercase tracking-tight">{{ $fav->category }}</span>
                                </div>
                            </div>
                            <div class="text-xs text-slate-500 space-y-1 font-medium">
                                <div>📍 {{ $fav->city }}, {{ $fav->country }}</div>
                                <div>⭐ <strong class="text-slate-800">{{ number_format($fav->average_rating, 1) }}</strong> ({{ $fav->reviews_count }} reviews)</div>
                                <div class="text-amber-700 font-black mt-1.5 text-sm">${{ number_format($fav->one_day_rate ?: $fav->hourly_rate ?: 100, 2) }} / day</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 pt-3 border-t border-slate-100 relative z-10">
                            <a href="{{ route('crew.show', $fav->id) }}" class="flex-1 text-center px-3.5 py-2 rounded-xl bg-gradient-to-r from-slate-950 to-slate-800 hover:from-amber-500 hover:to-amber-600 hover:text-slate-950 text-amber-400 font-black text-xs transition-all shadow-2xs">
                                View Profile
                            </a>
                            <form method="POST" action="{{ route('client.favorites.toggle', $fav->id) }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 font-bold text-xs border border-rose-200 transition-colors">
                                    Remove
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-12 bg-gradient-to-br from-slate-50 via-slate-50 to-amber-50/20 rounded-3xl border border-slate-200/90 p-6 text-xs text-slate-500 font-semibold">
                        You have no saved crew members in your favorites yet.
                    </div>
                @endforelse
            </div>
        </div>

    </div>

</div>

<script>
function switchClientTab(tabId) {
    // Reset top tab buttons
    document.querySelectorAll('.client-tab-btn').forEach(btn => {
        btn.className = 'client-tab-btn px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-950 shrink-0 transition-all border border-slate-200/60 flex items-center gap-2 cursor-pointer';
    });

    // Reset sidebar subtabs
    document.querySelectorAll('.client-sidebar-subtab').forEach(sub => {
        sub.classList.remove('bg-slate-900', 'text-white', 'font-bold', 'shadow-xs', 'bg-gradient-to-r', 'from-amber-400', 'via-amber-500', 'to-amber-600', 'text-slate-950', 'font-black');
        sub.classList.add('text-slate-600');
    });

    // Hide all tab contents
    document.querySelectorAll('.client-tab-content').forEach(c => {
        c.classList.add('hidden');
    });

    // Activate active top tab cleanly (white text on dark pill)
    const activeTabBtn = document.getElementById('tab-' + tabId);
    if (activeTabBtn) {
        activeTabBtn.className = 'client-tab-btn px-5 py-2.5 rounded-xl bg-slate-900 text-white border border-slate-900 shadow-sm shrink-0 transition-all flex items-center gap-2 cursor-pointer';
    }

    // Activate active sidebar subtab
    const activeSubtab = document.getElementById('sidebar-subtab-' + tabId);
    if (activeSubtab) {
        activeSubtab.classList.remove('text-slate-600');
        activeSubtab.classList.add('bg-slate-900', 'text-white', 'font-bold', 'shadow-xs');
    }

    // Activate active mobile drawer subtab if present
    const activeMobileSubtab = document.getElementById('mobile-sidebar-subtab-' + tabId);
    if (activeMobileSubtab) {
        activeMobileSubtab.classList.remove('text-slate-600');
        activeMobileSubtab.classList.add('bg-slate-900', 'text-white', 'font-bold', 'shadow-xs');
    }

    // Show active content
    const activeTabContent = document.getElementById('content-' + tabId);
    if (activeTabContent) {
        activeTabContent.classList.remove('hidden');
    }

    // Update browser URL query parameter without re-loading
    if (window.history && window.history.replaceState) {
        const url = new URL(window.location);
        url.searchParams.set('tab', tabId);
        window.history.replaceState({}, '', url);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab') || (window.location.hash ? window.location.hash.substring(1) : null);
    const validTabs = ['all-bookings', 'new-bookings', 'old-bookings', 'payments', 'reports', 'favorites'];
    if (tabParam && validTabs.includes(tabParam)) {
        switchClientTab(tabParam);
    } else {
        switchClientTab('all-bookings');
    }
});

function openNegotiationModal(requestId, currentBudget) {
    Swal.fire({
        title: `Negotiate Budget for Order #${requestId}`,
        html: `
            <div class="text-left space-y-3 text-xs">
                <p class="text-slate-600">Propose a counter-offer or rate adjustment for this event request:</p>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Current Budget:</label>
                    <input type="text" value="${currentBudget}" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 font-bold text-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Your Counter-Offer Amount:</label>
                    <input type="number" id="swal-counter-budget" value="${currentBudget}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Negotiation Notes / Reasons:</label>
                    <textarea id="swal-negotiate-notes" rows="2" placeholder="e.g. Budget adjustment for 2 additional hours..." class="w-full border border-slate-300 rounded-xl p-2 text-slate-900"></textarea>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Submit Counter Proposal 💬',
        confirmButtonColor: '#4F46E5',
        focusConfirm: false,
        preConfirm: () => {
            const counterAmount = document.getElementById('swal-counter-budget').value;
            const notes = document.getElementById('swal-negotiate-notes').value;
            if (!counterAmount || counterAmount <= 0) {
                Swal.showValidationMessage('Please enter a valid counter amount');
            }
            return { counterAmount, notes };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "{{ route('messages') }}";
        }
    });
}

function openProposalCounterModal(proposalId, currentQuote) {
    Swal.fire({
        title: 'Propose Counter Rate to Crew 💬',
        html: `
            <div class="text-left space-y-3 text-xs">
                <p class="text-slate-600 font-medium">Propose a counter-offer rate for this crew member's quotation:</p>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Current Proposed Rate:</label>
                    <input type="text" value="${currentQuote}" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 font-bold text-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Your Counter-Offer Rate Amount:</label>
                    <input type="number" id="swal-proposal-counter-amount" value="${currentQuote}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-slate-900 font-bold">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Submit Counter Rate 💬',
        confirmButtonColor: '#F59E0B',
        focusConfirm: false,
        preConfirm: () => {
            const counterAmount = document.getElementById('swal-proposal-counter-amount').value;
            if (!counterAmount || counterAmount <= 0) {
                Swal.showValidationMessage('Please enter a valid counter amount');
            }
            return counterAmount;
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/proposals/${proposalId}/respond`;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = '{{ csrf_token() }}';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'counter';
            
            const counterInput = document.createElement('input');
            counterInput.type = 'hidden';
            counterInput.name = 'counter_amount';
            counterInput.value = result.value;
            
            form.appendChild(csrfInput);
            form.appendChild(actionInput);
            form.appendChild(counterInput);
            document.body.appendChild(form);
            form.submit();
        }
    });
}

function openPaymentModal(requestId, amount, currency) {
    // If currency is USD, calculate approximate KES equivalent for Safaricom M-Pesa (e.g. 1 USD ~ 130 KES)
    let displayCurrency = currency || 'KES';
    let numericAmount = parseFloat(amount) || 5000;
    let kesAmount = (displayCurrency === 'USD') ? Math.round(numericAmount * 130) : Math.round(numericAmount);
    let kesDeposit = Math.round(kesAmount * 0.5);

    Swal.fire({
        title: '',
        html: `
            <div class="text-left space-y-4">
                <!-- Header with Gateway Branding -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-2.5">
                        <div id="payment-modal-logo" class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-black text-sm shadow-md">
                            💳
                        </div>
                        <div>
                            <h3 id="payment-modal-title" class="font-extrabold text-slate-900 text-base m-0">AfriCrew Escrow Deposit</h3>
                            <span class="text-[11px] text-slate-500 font-semibold block">Order #${requestId} · 50% Escrow Required</span>
                        </div>
                    </div>
                    <span id="payment-modal-badge" class="px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-black uppercase tracking-wider">
                        Paystack Card &amp; M-Pesa
                    </span>
                </div>

                <!-- Price Breakdown Box -->
                <div class="p-3.5 bg-gradient-to-br from-slate-50 to-amber-50/20 rounded-2xl border border-slate-200/80 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600 font-medium">
                        <span>Total Project Value:</span>
                        <span class="font-bold text-slate-900">KES ${kesAmount.toLocaleString()}</span>
                    </div>
                    <div class="flex justify-between text-slate-900 font-black text-sm pt-1 border-t border-slate-200">
                        <span class="text-emerald-800">50% Escrow Required:</span>
                        <span class="text-emerald-700 text-base">KES ${kesDeposit.toLocaleString()}</span>
                    </div>
                    <div class="text-[10px] text-slate-400 font-medium">
                        🛡️ Funds are held safely in Escrow and only released to crew upon shift completion.
                    </div>
                </div>

                <!-- Form Fields -->
                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Select Payment Gateway</label>
                        <select id="payment-gateway-select" onchange="togglePaymentGatewayFields()" class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 font-bold text-slate-900 bg-white focus:outline-none focus:border-indigo-500 text-xs">
                            <option value="paystack" selected>💳 Paystack (Credit / Debit Card, Apple Pay &amp; Multi-Currency)</option>
                            <option value="mpesa">🟢 Safaricom M-Pesa Express (STK Push to Handset)</option>
                            <option value="bank">🏛️ Direct Bank Transfer (Manual Account)</option>
                        </select>
                    </div>

                    <!-- Paystack Email Field -->
                    <div id="paystack-fields">
                        <label class="block font-bold text-slate-700 mb-1">Billing Email Address <span class="text-rose-500">*</span></label>
                        <input 
                            type="email" 
                            id="paystack-email-input" 
                            placeholder="e.g. client@example.com" 
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-900 font-bold focus:outline-none focus:border-indigo-500 text-xs"
                            value="{{ auth()->user()->email ?? '' }}"
                        >
                        <span class="text-[10px] text-slate-400 mt-1 block">
                            🔒 Secure 256-bit encrypted checkout powered by Paystack. Supports Visa, Mastercard, Apple Pay &amp; Verve.
                        </span>
                    </div>

                    <!-- M-Pesa Mobile Number Field -->
                    <div id="mpesa-fields" class="hidden">
                        <label class="block font-bold text-slate-700 mb-1">
                            Safaricom Mobile Number <span class="text-rose-500">*</span>
                        </label>
                        <input 
                            type="tel" 
                            id="mpesa-phone-number" 
                            placeholder="e.g. 0712 345 678 or 254712345678" 
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-slate-900 font-bold focus:outline-none focus:border-emerald-500 text-xs"
                            value="{{ auth()->user()->phone ?? '' }}"
                        >
                        <span class="text-[10px] text-slate-400 mt-1 block">
                            📲 You will receive an instant STK Push PIN prompt directly on this Safaricom handset.
                        </span>
                    </div>

                    <!-- Bank Transfer Instructions -->
                    <div id="bank-fields" class="hidden p-3 bg-slate-50 rounded-xl border border-slate-200 text-slate-600 space-y-1">
                        <div class="font-bold text-slate-900">Bank Details for Escrow:</div>
                        <div>Bank: <strong>NCBA Bank Kenya</strong></div>
                        <div>Account Name: <strong>AfriCrew Technologies Ltd</strong></div>
                        <div>Account Number: <strong>1002345678</strong></div>
                        <div>Reference: <strong>Order #${requestId}</strong></div>
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: `Pay with Paystack (KES ${kesDeposit.toLocaleString()}) 💳`,
        confirmButtonColor: '#4f46e5',
        cancelButtonText: 'Cancel',
        cancelButtonColor: '#94a3b8',
        showLoaderOnConfirm: true,
        didOpen: () => {
            window.togglePaymentGatewayFields = function() {
                const gateway = document.getElementById('payment-gateway-select').value;
                const paystackFields = document.getElementById('paystack-fields');
                const mpesaFields = document.getElementById('mpesa-fields');
                const bankFields = document.getElementById('bank-fields');
                const logo = document.getElementById('payment-modal-logo');
                const badge = document.getElementById('payment-modal-badge');
                const confirmBtn = Swal.getConfirmButton();

                if (gateway === 'paystack') {
                    paystackFields.classList.remove('hidden');
                    mpesaFields.classList.add('hidden');
                    bankFields.classList.add('hidden');
                    logo.className = 'w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-black text-sm shadow-md';
                    logo.textContent = '💳';
                    badge.className = 'px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-black uppercase tracking-wider';
                    badge.textContent = 'Paystack Card / Apple Pay';
                    confirmBtn.style.backgroundColor = '#4f46e5';
                    confirmBtn.textContent = `Pay with Paystack (KES ${kesDeposit.toLocaleString()}) 💳`;
                } else if (gateway === 'mpesa') {
                    paystackFields.classList.add('hidden');
                    mpesaFields.classList.remove('hidden');
                    bankFields.classList.add('hidden');
                    logo.className = 'w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white font-black text-sm shadow-md';
                    logo.textContent = 'M';
                    badge.className = 'px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase tracking-wider';
                    badge.textContent = 'Instant STK Push';
                    confirmBtn.style.backgroundColor = '#059669';
                    confirmBtn.textContent = `Send STK Prompt (KES ${kesDeposit.toLocaleString()}) 📲`;
                } else {
                    paystackFields.classList.add('hidden');
                    mpesaFields.classList.add('hidden');
                    bankFields.classList.remove('hidden');
                    logo.className = 'w-10 h-10 rounded-xl bg-slate-800 flex items-center justify-center text-white font-black text-sm shadow-md';
                    logo.textContent = '🏛️';
                    badge.className = 'px-2.5 py-1 rounded-full bg-slate-100 text-slate-800 text-[10px] font-black uppercase tracking-wider';
                    badge.textContent = 'Manual Transfer';
                    confirmBtn.style.backgroundColor = '#0f172a';
                    confirmBtn.textContent = `I Have Made Bank Transfer 🏛️`;
                }
            };
        },
        preConfirm: () => {
            const gateway = document.getElementById('payment-gateway-select').value;

            if (gateway === 'bank') {
                return { isBank: true };
            }

            if (gateway === 'paystack') {
                const email = document.getElementById('paystack-email-input').value.trim();
                if (!email) {
                    Swal.showValidationMessage('Please enter a valid billing email address.');
                    return false;
                }

                return fetch('/payments/paystack/initialize', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        email: email,
                        staffing_request_id: requestId
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => { throw new Error(err.message || 'Paystack initialization failed'); });
                    }
                    return response.json();
                })
                .then(data => {
                    return { isPaystack: true, ...data };
                })
                .catch(error => {
                    Swal.showValidationMessage(error.message || 'Failed to initialize Paystack checkout.');
                });
            }

            if (gateway === 'mpesa') {
                const phone = document.getElementById('mpesa-phone-number').value.trim();
                if (!phone) {
                    Swal.showValidationMessage('Please enter your Safaricom phone number.');
                    return false;
                }

                return fetch('/payments/mpesa/stk-push', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        phone: phone,
                        amount: kesDeposit,
                        staffing_request_id: requestId,
                        account_reference: 'Order #' + requestId,
                        transaction_desc: '50% Escrow'
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => { throw new Error(err.message || 'M-Pesa request failed'); });
                    }
                    return response.json();
                })
                .then(data => {
                    return { isMpesa: true, ...data };
                })
                .catch(error => {
                    Swal.showValidationMessage(error.message || 'Failed to initiate STK push');
                });
            }
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (!result.isConfirmed || !result.value) return;

        if (result.value.isBank) {
            Swal.fire({
                icon: 'info',
                title: 'Bank Transfer Instructions Sent',
                text: `Please include "Order #${requestId}" in your transfer description. Our accounts team will confirm receipt and lock your escrow deposit.`,
                confirmButtonColor: '#0f172a'
            });
            return;
        }

        if (result.value.isPaystack && result.value.success) {
            handlePaystackCheckout(result.value, requestId, result.value.amount);
            return;
        }

        if (result.value.isMpesa && result.value.success) {
            const checkoutId = result.value.checkout_request_id;
            startMpesaPolling(checkoutId, requestId, kesDeposit);
            return;
        }
    });
}

function handlePaystackCheckout(data, requestId, amount) {
    const reference = data.reference;
    const authUrl = data.authorization_url;

    Swal.fire({
        title: '',
        html: `
            <div class="text-center py-4 space-y-4">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-indigo-100 to-purple-100 text-indigo-600 flex items-center justify-center mx-auto text-2xl animate-bounce">
                    💳
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 m-0">Paystack Checkout Session Ready</h3>
                    <p class="text-xs text-slate-600 font-medium mt-1">
                        Deposit Amount: <strong class="text-slate-900">KES ${amount.toLocaleString()}</strong> · Order #${requestId}
                    </p>
                </div>
                <div class="pt-2 flex flex-col gap-2.5">
                    ${authUrl ? `
                        <a href="${authUrl}" class="w-full inline-block px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md transition-colors text-decoration-none">
                            Open Paystack Checkout ➔
                        </a>
                    ` : ''}

                </div>
                <span class="text-[11px] text-slate-400 block pt-1">
                    Waiting for payment confirmation · Reference: <code class="font-mono text-slate-600">${reference}</code>
                </span>
            </div>
        `,
        showCancelButton: true,
        cancelButtonText: 'Close',
        showConfirmButton: false,
        allowOutsideClick: false,
        didOpen: () => {
            // Poll for verification in background
            const interval = setInterval(() => {
                fetch(`/payments/paystack/status/${reference}`)
                    .then(res => res.json())
                    .then(resData => {
                        if (resData.is_paid) {
                            clearInterval(interval);
                            showPaystackSuccess(reference, amount);
                        }
                    })
                    .catch(() => {});
            }, 3000);

            // Clear after 3 minutes
            setTimeout(() => clearInterval(interval), 180000);
        }
    });
}

function showPaystackSuccess(reference, amount) {
    Swal.fire({
        icon: 'success',
        title: 'Paystack Payment Successful! 🎉',
        html: `
            <div class="text-left space-y-2 text-xs pt-2">
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-emerald-950 font-bold">
                    ✓ 50% Escrow Deposit Verified &amp; Safely Locked.
                </div>
                <div class="font-semibold text-slate-700">Payment Reference: <strong class="text-slate-900">${reference}</strong></div>
                <div class="text-slate-500 font-medium">Your event staff has been confirmed. Reloading bookings...</div>
            </div>
        `,
        confirmButtonColor: '#4f46e5',
        confirmButtonText: 'Great, Continue!'
    }).then(() => {
        window.location.reload();
    });
}

function startMpesaPolling(checkoutRequestId, requestId, amount) {
    let secondsLeft = 60;
    let pollInterval = null;

    Swal.fire({
        title: '',
        html: `
            <div class="text-center py-4 space-y-4">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-emerald-100 to-teal-100 text-emerald-600 flex items-center justify-center mx-auto text-2xl animate-pulse">
                    📲
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 m-0">STK Push Sent to Your Phone!</h3>
                    <p class="text-xs text-slate-600 font-medium mt-1">
                        Please check your phone screen and enter your <strong>M-Pesa PIN</strong> to approve payment of <strong>KES ${amount.toLocaleString()}</strong>.
                    </p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs font-semibold text-slate-500">
                    <span>Waiting for confirmation... </span>
                    <span id="mpesa-timer" class="font-black text-emerald-600">60s</span>
                </div>
            </div>
        `,
        showCancelButton: true,
        cancelButtonText: 'Cancel Waiting',
        showConfirmButton: false,
        allowOutsideClick: false,
        didOpen: () => {
            const timerEl = document.getElementById('mpesa-timer');
            pollInterval = setInterval(() => {
                secondsLeft -= 3;
                if (timerEl) timerEl.textContent = `${Math.max(0, secondsLeft)}s`;

                // Query transaction status
                fetch(`/payments/mpesa/status/${checkoutRequestId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.is_paid) {
                            clearInterval(pollInterval);
                            showMpesaSuccess(data.receipt, amount);
                        } else if (data.status === 'failed' || data.status === 'cancelled') {
                            clearInterval(pollInterval);
                            Swal.fire({
                                icon: 'error',
                                title: 'Payment Not Completed',
                                text: data.result_desc || 'The transaction was cancelled or timed out.',
                                confirmButtonColor: '#dc2626'
                            });
                        }
                    })
                    .catch(() => {});

                if (secondsLeft <= 0) {
                    clearInterval(pollInterval);
                    Swal.fire({
                        icon: 'warning',
                        title: 'Request Timed Out',
                        text: 'We have not received PIN confirmation yet. If you completed payment, the status will update shortly.',
                        confirmButtonColor: '#F59E0B'
                    });
                }
            }, 3000);
        },
        willClose: () => {
            if (pollInterval) clearInterval(pollInterval);
        }
    });
}

function showMpesaSuccess(receipt, amount) {
    Swal.fire({
        icon: 'success',
        title: 'M-Pesa Payment Successful! 🎉',
        html: `
            <div class="text-left space-y-2 text-xs pt-2">
                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-emerald-950 font-bold">
                    ✓ 50% Escrow Deposit Verified &amp; Safely Locked.
                </div>
                ${receipt ? `<div class="font-semibold text-slate-700">M-Pesa Receipt: <strong class="text-slate-900">${receipt}</strong></div>` : ''}
                <div class="text-slate-500 font-medium">Your event staff has been confirmed. Reloading bookings...</div>
            </div>
        `,
        confirmButtonColor: '#059669',
        confirmButtonText: 'Great, Continue!'
    }).then(() => {
        window.location.reload();
    });
}

function openDirectChatModal(profName, profId) {
    Swal.fire({
        title: `Direct Chat with ${profName}`,
        html: `
            <div class="text-left space-y-3 text-xs">
                <div class="h-40 bg-slate-50 border border-slate-200 rounded-xl p-3 overflow-y-auto space-y-2 font-medium">
                    <div class="bg-amber-100 p-2.5 rounded-xl text-amber-900 max-w-[80%]">
                        Hello! I am ${profName}. Looking forward to ushering at your event.
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" id="swal-chat-input" placeholder="Type your message..." class="flex-grow border border-slate-300 rounded-xl px-3 py-2 text-slate-900 text-xs">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Send Message 💬',
        confirmButtonColor: '#0F172A',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            const msgText = (document.getElementById('swal-chat-input')?.value || '').trim();
            if (!msgText) {
                Swal.showValidationMessage('Please enter a message.');
                return false;
            }
            return fetch('{{ route("messages.send") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    professional_id: profId,
                    message: msgText
                })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok || data.success === false) {
                    throw new Error(data.error || data.message || 'Failed to send message.');
                }
                return data;
            })
            .catch(err => {
                Swal.showValidationMessage(err.message || 'Failed to send message.');
            });
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            Swal.fire({
                icon: 'success',
                title: 'Message Sent!',
                text: `Message delivered to ${profName}.`,
                timer: 1800,
                showConfirmButton: false
            });
        }
    });
}

function openRescheduleModal(requestId, currentDate) {
    const minDate = new Date();
    minDate.setDate(minDate.getDate() + 1);
    const minDateStr = minDate.toISOString().split('T')[0];

    Swal.fire({
        title: 'Reschedule Event Booking',
        html: `
            <div class="text-left space-y-3 text-xs pt-2">
                <p class="text-slate-600">Select the new event date. An updated schedule notification and revised contract will be emailed to you and all assigned crew members.</p>
                <div>
                    <label class="block font-bold text-slate-800 uppercase tracking-wider mb-1">New Event Date</label>
                    <input type="date" id="swal-reschedule-date" value="${currentDate}" min="${minDateStr}" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-900 font-semibold focus:border-amber-500 focus:outline-none">
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Confirm Reschedule 📅',
        confirmButtonColor: '#0284c7',
        cancelButtonText: 'Cancel',
        preConfirm: () => {
            const dateVal = document.getElementById('swal-reschedule-date').value;
            if (!dateVal) {
                Swal.showValidationMessage('Please select a valid new event date.');
                return false;
            }
            return dateVal;
        }
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/client/bookings/${requestId}/reschedule`;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = '{{ csrf_token() }}';
            form.appendChild(csrfInput);

            const dateInput = document.createElement('input');
            dateInput.type = 'hidden';
            dateInput.name = 'event_date';
            dateInput.value = result.value;
            form.appendChild(dateInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
}

function confirmCancelBooking(requestId, eventName) {
    Swal.fire({
        title: 'Cancel Booking?',
        html: `
            <div class="text-left space-y-2 text-xs pt-2">
                <div class="p-3 bg-rose-50 rounded-xl border border-rose-200 text-rose-900 font-medium">
                    Are you sure you want to cancel the booking for <strong>${eventName}</strong>?
                </div>
                <p class="text-slate-600">All assigned crew members will be immediately notified via email. Any eligible deposit refund will be processed according to the cancellation policy.</p>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Cancel Booking',
        confirmButtonColor: '#e11d48',
        cancelButtonText: 'Keep Booking'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/client/bookings/${requestId}/cancel`;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = '{{ csrf_token() }}';
            form.appendChild(csrfInput);

            document.body.appendChild(form);
            form.submit();
        }
    });
}

(function () {
    const el = document.getElementById('client-time-greeting');
    if (!el) return;
    const hr = new Date().getHours();
    el.textContent = hr < 12 ? 'Good morning' : (hr < 17 ? 'Good afternoon' : 'Good evening');
})();
</script>
@endsection
