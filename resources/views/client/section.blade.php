@extends('layouts.staff')

@section('content')
@php
    $user = $user ?? Auth::user();
    $newRequests = $requests->whereIn('status', ['new', 'under_review', 'staff_matching', 'assigned']);
    $oldRequests = $requests->whereIn('status', ['completed', 'cancelled']);
    $sectionTitles = [
        'all-bookings' => 'All Bookings',
        'new-bookings' => 'Active & Upcoming Shifts',
        'old-bookings' => 'Past & Completed Bookings',
        'payments' => 'Payments & Invoices',
        'reports' => 'Event Reports',
        'favorites' => 'Saved Crew',
    ];
    $pageHeading = $sectionTitles[$section] ?? 'All Bookings';
@endphp

<div class="space-y-6 pb-16">
    <!-- Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-black text-slate-950">{{ $pageHeading }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Complete list and details for your client portal.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('client.dashboard') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors">
                ← Back to Dashboard
            </a>
            <a href="{{ route('crew.index') }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold transition-colors">
                + Explore & Hire Crew
            </a>
        </div>
    </div>

    <!-- Section Switcher Pills -->
    <div class="flex items-center gap-2.5 overflow-x-auto pb-2 text-xs font-bold">
        @foreach([
            'all-bookings' => 'Total Bookings (' . $requests->count() . ')',
            'new-bookings' => 'Active (' . $newRequests->count() . ')',
            'old-bookings' => 'Past (' . $oldRequests->count() . ')',
            'payments' => 'Payments & Invoices',
            'reports' => 'Reports',
            'favorites' => 'Saved Crew (' . (isset($favorites) ? $favorites->count() : 0) . ')',
        ] as $key => $label)
            <a href="{{ route('client.section', $key) }}"
                class="px-5 py-2.5 rounded-xl shrink-0 transition-all border {{ $section === $key ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white hover:bg-slate-100 text-slate-700 border-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Complete Section Content -->
    @if($section === 'all-bookings')
        <div class="space-y-6">
            @forelse($requests as $req)
                @include('client.partials.booking-card', ['req' => $req])
            @empty
                @include('client.partials.empty-state')
            @endforelse
        </div>
    @elseif($section === 'new-bookings')
        <div class="space-y-6">
            @forelse($newRequests as $req)
                @include('client.partials.booking-card', ['req' => $req])
            @empty
                <div class="text-center py-12 bg-white rounded-3xl border border-slate-200 p-6 text-xs text-slate-500 font-semibold">
                    No active or pending event requests found.
                </div>
            @endforelse
        </div>
    @elseif($section === 'old-bookings')
        <div class="space-y-6">
            @forelse($oldRequests as $req)
                @include('client.partials.booking-card', ['req' => $req])
            @empty
                <div class="text-center py-12 bg-white rounded-3xl border border-slate-200 p-6 text-xs text-slate-500 font-semibold">
                    No completed past bookings yet.
                </div>
            @endforelse
        </div>
    @elseif($section === 'payments')
        <div class="border border-slate-200 rounded-3xl p-6 bg-white space-y-5 shadow-xs overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] font-black uppercase text-slate-400 border-b border-slate-200">
                        <th class="pb-3">Order ID</th>
                        <th class="pb-3">Event Name</th>
                        <th class="pb-3">Event Date</th>
                        <th class="pb-3">Budget / Amount</th>
                        <th class="pb-3">Payment Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 font-semibold text-slate-700">
                    @forelse($requests as $req)
                        <tr>
                            <td class="py-3.5 font-bold text-slate-950">#{{ $req->id }}</td>
                            <td class="py-3.5 font-extrabold text-slate-950">{{ $req->event_name }}</td>
                            <td class="py-3.5">{{ $req->event_date ? $req->event_date->format('M j, Y') : 'N/A' }}</td>
                            <td class="py-3.5 font-black text-slate-900">
                                {{ ($req->currency ?? 'KES') }} {{ number_format($req->budget ?: 3500) }}
                            </td>
                            <td class="py-3.5">{{ str_replace('_', ' ', ucfirst($req->payment_status ?? 'pending')) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400 italic">No invoices recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($section === 'reports')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($requests as $req)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-2 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <span class="font-black text-slate-950 text-sm">{{ $req->event_name }}</span>
                        <span class="text-xs font-bold text-slate-500">Order #{{ $req->id }}</span>
                    </div>
                    <p class="text-xs text-slate-600">{{ $req->location ?: 'TBD' }} • {{ $req->event_date ? $req->event_date->format('M j, Y') : 'TBD' }}</p>
                    <p class="text-xs font-bold text-slate-800">Status: {{ strtoupper($req->status) }}</p>
                </div>
            @empty
                <div class="col-span-2 text-center py-12 bg-white rounded-3xl border border-slate-200 p-6 text-xs text-slate-500 font-semibold">
                    No event reports available yet.
                </div>
            @endforelse
        </div>
    @elseif($section === 'favorites')
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($favorites as $fav)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ $fav->profile_photo_url }}" alt="{{ $fav->full_name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200">
                        <div>
                            <h4 class="text-sm font-black text-slate-950">{{ $fav->full_name }}</h4>
                            <p class="text-xs text-slate-500">{{ $fav->primary_category ?? 'Event Crew' }}</p>
                        </div>
                    </div>
                    <a href="{{ route('crew.show', $fav->id) }}" class="block text-center py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                        View Profile →
                    </a>
                </div>
            @empty
                <div class="col-span-3 text-center py-12 bg-white rounded-3xl border border-slate-200 p-6 text-xs text-slate-500 font-semibold">
                    No saved crew members yet.
                </div>
            @endforelse
        </div>
    @endif
</div>
@endsection
