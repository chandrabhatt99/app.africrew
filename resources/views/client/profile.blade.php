@extends('layouts.staff')

@section('content')
@php
    $user = $user ?? Auth::user();
@endphp
<div class="max-w-3xl mx-auto space-y-6 pb-16">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-black text-slate-950">Client Profile Settings</h2>
            <p class="text-xs text-slate-500 mt-0.5">Manage your company details, contact person, industry, and location.</p>
        </div>
        <a href="{{ route('client.dashboard') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors">
            ← Back to Dashboard
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex items-center gap-4 pb-5 border-b border-slate-100">
            @if($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-2xl object-cover border border-slate-200">
            @else
                <div class="w-16 h-16 rounded-2xl bg-slate-900 text-white font-black flex items-center justify-center text-2xl">
                    {{ strtoupper(substr($user->name ?: 'C', 0, 1)) }}
                </div>
            @endif
            <div>
                <h3 class="text-lg font-black text-slate-950">{{ $user->company_name ?: $user->name }}</h3>
                <p class="text-xs text-slate-500">{{ $user->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('client.profile.update') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="profile-name" class="block text-xs font-extrabold text-slate-700 mb-1.5">Contact Person / Full Name *</label>
                    <input id="profile-name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white outline-none">
                </div>
                <div>
                    <label for="profile-phone" class="block text-xs font-extrabold text-slate-700 mb-1.5">Phone Number</label>
                    <input id="profile-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="50" placeholder="+254 7..."
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white outline-none">
                </div>
                <div>
                    <label for="profile-company" class="block text-xs font-extrabold text-slate-700 mb-1.5">Name of the Company</label>
                    <input id="profile-company" type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" maxlength="255" placeholder="e.g. GAP LED"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white outline-none">
                </div>
                <div>
                    <label for="profile-industry" class="block text-xs font-extrabold text-slate-700 mb-1.5">Company Industry</label>
                    <input id="profile-industry" type="text" name="industry" value="{{ old('industry', $user->industry) }}" maxlength="255" placeholder="e.g. Events, Media & Production"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label for="profile-location" class="block text-xs font-extrabold text-slate-700 mb-1.5">Location</label>
                    <input id="profile-location" type="text" name="location" value="{{ old('location', $user->location) }}" maxlength="255" placeholder="e.g. Nairobi, Kenya"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-900 focus:border-slate-900 focus:bg-white outline-none">
                </div>
            </div>

            <div class="pt-3 flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm transition-all cursor-pointer">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
