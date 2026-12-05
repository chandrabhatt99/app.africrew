@extends('layouts.staff')

@section('content')
<style>
    @keyframes v4Shimmer {
        0% { transform: translateX(-100%); }
        100% { transform: translateX(100%); }
    }
    .animate-v4-shimmer {
        animation: v4Shimmer 1.8s infinite;
    }
    .scrollbar-none {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .scrollbar-none::-webkit-scrollbar {
        display: none;
    }
    #profile-main-form > .tab-view-content {
        border-top: 0;
        border-top-left-radius: 0;
        border-top-right-radius: 0;
        box-shadow: none;
        margin-top: 0 !important;
    }
</style>


<div class="max-w-6xl mx-auto space-y-0 pb-16 px-2 sm:px-0">

    <!-- Compact Profile Header Area -->
    <div class="relative z-10 bg-white border-x border-t border-slate-200/80 rounded-t-3xl sm:rounded-t-[2rem] overflow-hidden shadow-[0_18px_50px_-24px_rgba(15,23,42,0.28)] ring-1 ring-white/70">

        <!-- Full-Width Customizable Cover Banner with Direct Camera/Edit Button & Progress Bar -->
                <!-- Full-Width Customizable Cover Banner with Direct Camera/Edit Button & Themes Popover -->
        @php
            $isGradient = str_starts_with($professional->cover_photo ?? '', 'linear-gradient') || !empty($professional->cover_gradient);
            $coverGradient = $professional->cover_gradient ?: ($isGradient ? $professional->cover_photo : '');
            $coverUrl = (!$isGradient && $professional->cover_photo) ? get_storage_url($professional->cover_photo) : asset('images/hero_event_ushers.jpg');
            $completionPct = min(100, max(0, $professional->completion_percentage));
        @endphp
        <div id="header-cover-container" onclick="openPhotoActionModal('cover')" class="relative h-40 sm:h-56 lg:h-64 overflow-hidden group cursor-pointer select-none {{ $isGradient ? '' : 'bg-gradient-to-r from-slate-950 via-slate-900 to-amber-950' }}"
            style="{{ $isGradient ? 'background: ' . $coverGradient . ';' : '' }}" title="Click to view or change cover photo">
            <img id="header-cover-img" src="{{ $coverUrl }}" alt="Cover Banner"
                class="w-full h-full object-cover opacity-85 group-hover:scale-[1.01] transition-all duration-300 {{ $isGradient ? 'hidden' : '' }}">
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/35 via-transparent to-rose-950/20 pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent to-black/20 pointer-events-none"></div>

            <!-- Hover Cue Overlay -->
            <div class="absolute inset-0 bg-black/25 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center pointer-events-none">
                <span class="bg-black/75 backdrop-blur-md text-white text-xs font-black px-4 py-2 rounded-full shadow-xl flex items-center gap-2 border border-white/20 transform group-hover:scale-105 transition-transform">
                    <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Click to View or Upload Cover</span>
                </span>
            </div>

            <!-- Top Upload Progress Bar -->
            <div id="cover-progress-bar-container" class="absolute top-0 left-0 right-0 h-1.5 bg-black/50 hidden z-20 overflow-hidden">
                <div id="cover-progress-bar" class="h-full bg-gradient-to-r from-amber-500 via-pink-500 to-purple-600 transition-all duration-150" style="width: 0%;"></div>
            </div>

            <!-- Cover Skeleton & Spinner Overlay -->
            <div id="cover-upload-overlay" class="absolute inset-0 bg-black/60 backdrop-blur-xs hidden z-10 flex flex-col items-center justify-center gap-2">
                <div class="w-10 h-10 border-3 border-white/20 border-t-amber-400 rounded-full animate-spin"></div>
                <span id="cover-upload-text" class="text-xs font-bold text-white bg-black/50 px-3 py-1 rounded-full shadow-md">Uploading Cover (0%)...</span>
            </div>

            <!-- Cover Actions: Themes & Edit Cover -->
            <div class="absolute top-3 right-3 flex items-center gap-2 z-10" onclick="event.stopPropagation()">
                <!-- Preset Themes Dropdown -->
                <div class="relative">
                    <button type="button" onclick="event.stopPropagation(); toggleCoverThemeMenu()" class="bg-white/15 hover:bg-white/25 text-white text-xs font-bold px-4 py-2 rounded-full border border-white/35 backdrop-blur-xl cursor-pointer transition-all flex items-center gap-1.5 shadow-lg shadow-slate-950/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <span>🎨</span> <span>Themes</span>
                    </button>
                    <!-- Themes Popover -->
                    <div id="cover-themes-popover" class="hidden absolute right-0 mt-2 w-64 bg-slate-900/95 backdrop-blur-md border border-white/10 rounded-2xl p-3 shadow-2xl z-50 text-white space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-bold text-slate-300 pb-1.5 border-b border-white/10">
                            <span>Sunrise Gradient Themes</span>
                            <button type="button" onclick="event.stopPropagation(); toggleCoverThemeMenu()" class="text-slate-400 hover:text-white">&times;</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <button type="button" onclick="setCoverPreset('linear-gradient(135deg, #ff6a1a 0%, #ff3d81 100%)')" class="flex items-center gap-2 p-2 rounded-xl bg-white/5 hover:bg-white/15 border border-white/10 transition-all text-left">
                                <span class="w-4 h-4 rounded-full shrink-0 shadow" style="background: linear-gradient(135deg, #ff6a1a 0%, #ff3d81 100%);"></span>
                                <span class="text-[11px] font-semibold">Sunset Fire</span>
                            </button>
                            <button type="button" onclick="setCoverPreset('linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #ec4899 100%)')" class="flex items-center gap-2 p-2 rounded-xl bg-white/5 hover:bg-white/15 border border-white/10 transition-all text-left">
                                <span class="w-4 h-4 rounded-full shrink-0 shadow" style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #ec4899 100%);"></span>
                                <span class="text-[11px] font-semibold">Twilight Berry</span>
                            </button>
                            <button type="button" onclick="setCoverPreset('linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%)')" class="flex items-center gap-2 p-2 rounded-xl bg-white/5 hover:bg-white/15 border border-white/10 transition-all text-left">
                                <span class="w-4 h-4 rounded-full shrink-0 shadow" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 50%, #b45309 100%);"></span>
                                <span class="text-[11px] font-semibold">Golden Amber</span>
                            </button>
                            <button type="button" onclick="setCoverPreset('linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%)')" class="flex items-center gap-2 p-2 rounded-xl bg-white/5 hover:bg-white/15 border border-white/10 transition-all text-left">
                                <span class="w-4 h-4 rounded-full shrink-0 shadow" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);"></span>
                                <span class="text-[11px] font-semibold">Obsidian Night</span>
                            </button>
                        </div>
                        <button type="button" onclick="setCoverPreset('')" class="w-full text-center py-1.5 px-3 rounded-xl bg-white/10 hover:bg-white/20 text-[11px] font-bold text-amber-300 transition-all">
                            Reset to Photo Cover
                        </button>
                    </div>
                </div>

                <!-- Visible Camera/Edit Cover Button -> Opens Action Modal (View & Upload Options) -->
                <button type="button" onclick="event.stopPropagation(); openPhotoActionModal('cover')" class="bg-white/15 hover:bg-white/25 text-white text-xs font-bold px-4 py-2 rounded-full border border-white/35 backdrop-blur-xl cursor-pointer transition-all flex items-center gap-1.5 shadow-lg shadow-slate-950/10 hover:-translate-y-0.5 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white" title="View or change cover photo">
                    <span>📷</span> <span>Edit Cover</span>
                </button>
            </div>
        </div>

        <!-- Hidden File Inputs -->
        <input type="file" id="header-cover-input" name="header_cover_file" accept="image/*" class="hidden" onchange="uploadHeaderCover(this)">
        <input type="file" id="header-avatar-input" name="header_avatar_file" accept="image/*" class="hidden" onchange="uploadHeaderAvatar(this)">

        <!-- Hero Avatar & User Info Header -->
        <div class="p-4 sm:p-6 lg:p-8 relative -mt-8 sm:-mt-12 flex flex-col xl:flex-row items-center justify-between gap-5 sm:gap-6 xl:gap-8 border-b border-slate-100">

            <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-5 text-center sm:text-left w-full xl:flex-1 min-w-0">
                <!-- Overlapping Circular Avatar with Camera Button & Circular Progress Ring -->
                <div id="avatar-container" onclick="openPhotoActionModal('avatar')" class="relative shrink-0 group cursor-pointer select-none p-1 rounded-full shadow-xl shadow-orange-900/15" style="background: var(--africrew-brand-gradient);" title="Click to view or change profile photo">
                    @php
                        $avatarUrl = $professional->profile_photo_url;
                    @endphp
                    @if($avatarUrl)
                        <img id="header-avatar-img" src="{{ $avatarUrl }}" alt="{{ $professional->full_name }}"
                            class="w-24 h-24 sm:w-28 sm:h-28 aspect-square rounded-full border-4 border-white object-cover shadow-xl shrink-0 group-hover:scale-105 transition-all duration-300">
                    @else
                        <div id="header-avatar-placeholder"
                            class="w-24 h-24 sm:w-28 sm:h-28 aspect-square rounded-full border-4 border-white bg-gradient-to-br from-amber-400 to-amber-600 text-slate-950 font-black text-2xl sm:text-3xl flex items-center justify-center shadow-xl shrink-0 group-hover:scale-105 transition-all duration-300">
                            {{ strtoupper(substr($professional->full_name ?: 'C', 0, 1)) }}
                        </div>
                    @endif

                    <!-- Hover Cue Overlay -->
                    <div class="absolute inset-0 rounded-full bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center pointer-events-none z-10 border-4 border-transparent">
                        <span class="text-white text-xs font-black bg-black/70 px-2 py-0.5 rounded-full flex items-center gap-1 shadow-md">
                            <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>View</span>
                        </span>
                    </div>

                    <!-- Circular Progress Ring / Skeleton Loader Overlay -->
                    <div id="avatar-upload-overlay" class="absolute inset-0 rounded-full bg-black/75 backdrop-blur-xs hidden flex flex-col items-center justify-center z-10">
                        <div class="relative w-12 h-12 flex items-center justify-center">
                            <svg class="w-12 h-12 -rotate-90" viewBox="0 0 36 36">
                                <path class="text-white/20" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                <path id="avatar-progress-ring" class="text-amber-400 transition-all duration-150" stroke-width="3" stroke-dasharray="100, 100" stroke-dashoffset="100" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            </svg>
                            <span id="avatar-progress-text" class="absolute text-[10px] font-black text-white">0%</span>
                        </div>
                    </div>

                    <!-- Camera Edit Button Badge -> Opens Action Modal (View & Upload Options) -->
                    <button type="button" onclick="event.stopPropagation(); openPhotoActionModal('avatar')" class="absolute bottom-0 right-0 bg-amber-500 hover:bg-amber-600 text-slate-950 p-2 rounded-full border-2 border-white shadow-lg cursor-pointer transition-transform hover:scale-110 flex items-center justify-center z-10" title="View or change profile photo">
                        📷
                    </button>
                </div>

                <!-- User Name, Category & Pipeline Status Badge -->
                <div class="space-y-1 text-center sm:text-left sm:translate-y-6">
                    @php
                        $formattedFullName = ucwords(mb_strtolower($professional->full_name ?: ($professional->username ?? 'Crew Member')));
                    @endphp
                    <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-950 tracking-tight">
                            {{ $formattedFullName }}
                        </h1>
                        <span class="inline-flex max-w-full items-center gap-1 whitespace-nowrap text-[10px] font-black uppercase px-3 py-1 rounded-full bg-orange-50 text-orange-800 border border-orange-200 shadow-sm">
                            ⚡ {{ strtoupper($professional->category ?? 'Event Crew') }}
                        </span>
                    </div>

                    <!-- Pipeline Status Pipeline Badge -->
                    <div class="flex items-center justify-center sm:justify-start flex-wrap gap-2 pt-1">
                        <span class="text-[11px] font-bold text-slate-500">Status:</span>
                        @php
                            $status = $professional->pipeline_status;
                            $badgeColor = 'bg-amber-100 text-amber-900 border-amber-300';
                            if ($status === 'Approved') {
                                $badgeColor = 'bg-emerald-100 text-emerald-900 border-emerald-300';
                            } elseif ($status === 'Under Review') {
                                $badgeColor = 'bg-blue-100 text-blue-900 border-blue-300';
                            } elseif (str_contains($status, 'More Information')) {
                                $badgeColor = 'bg-purple-100 text-purple-900 border-purple-300';
                            }
                        @endphp
                        <span class="text-[10px] font-black px-3 py-1 rounded-full border shadow-sm {{ $badgeColor }}">
                            ● {{ $status }}
                        </span>
                        
                        <!-- Autosave Indicator -->
                        <span id="autosave-indicator" class="text-[10px] font-bold text-slate-400 ml-2">
                            Saved
                        </span>
                    </div>

                    <div class="mx-auto mt-3 mb-5 w-full max-w-sm sm:mx-0">
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-[10px] font-bold text-slate-500">
                            <span>Profile Completion</span>
                            <span id="profile-completion-pct" class="text-slate-800">{{ $completionPct }}%</span>
                        </div>
                        <div id="profile-completion-progressbar"
                            class="relative h-2.5 w-full overflow-hidden rounded-full bg-slate-100 ring-1 ring-amber-100"
                            role="progressbar"
                            aria-label="Profile completion"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="{{ $completionPct }}">
                            <div id="profile-completion-bar"
                                class="brand-gradient-fill absolute inset-y-0 left-0 rounded-full bg-gradient-to-r from-amber-300 via-amber-400 to-orange-400 transition-all duration-500"
                                style="width: {{ $completionPct }}%;"></div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Profile Actions: Instant Save & Preview -->
            <div class="flex flex-col sm:flex-row items-stretch gap-2 w-full xl:w-[22rem] xl:max-w-full shrink-0">
                <button type="button" onclick="saveProfileForm()" id="header-save-btn"
                    class="w-full xl:flex-1 px-3 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-amber-500 to-amber-600 hover:from-amber-500 hover:via-amber-600 hover:to-amber-700 text-white text-[11px] font-black transition-all shadow-md shadow-orange-200/70 hover:-translate-y-0.5 hover:shadow-lg flex items-center justify-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-400 focus-visible:ring-offset-2">
                    <span>💾</span>
                    <span id="header-save-text" class="whitespace-nowrap">Save Changes</span>
                </button>
                <a href="{{ route('crew.show', $professional) }}" target="_blank"
                    class="w-full xl:flex-1 px-3 py-2.5 rounded-xl bg-white hover:bg-orange-50 text-slate-700 border border-slate-200 hover:border-orange-200 text-[11px] font-black transition-all shadow-sm hover:-translate-y-0.5 hover:shadow-md flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-orange-400 focus-visible:ring-offset-2">
                    <span class="whitespace-nowrap">🌐 {{ $professional->status === 'approved' ? 'View Public Profile' : 'Preview Digital CV' }}</span>
                    <span>→</span>
                </a>
            </div>

        </div>

        @if($professional->interview_status === 'scheduled')
            <div class="mx-4 sm:mx-6 my-4 flex items-start gap-3 rounded-2xl border border-indigo-200 bg-indigo-50/80 p-4 text-sm text-indigo-950 shadow-sm">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700" aria-hidden="true">📅</span>
                <div class="min-w-0">
                    <strong class="block font-black">Interview scheduled</strong>
                    <p class="mt-1 leading-relaxed text-indigo-900/80">
                        {{ $professional->interview_date?->format('l, F j, Y') ?? 'Date to be confirmed' }}
                        at {{ $professional->interview_time ?: 'Time to be confirmed' }}
                        with {{ $professional->interviewer_name ?: 'AfriCrew Vetting Team' }}.
                        @if($professional->interview_link)
                            <a href="{{ $professional->interview_link }}" target="_blank" rel="noopener noreferrer" class="ml-1 font-bold underline underline-offset-2">Join / view details</a>
                        @endif
                    </p>
                    @if($professional->interview_notes)
                        <p class="mt-2 text-xs leading-relaxed">{{ $professional->interview_notes }}</p>
                    @endif
                </div>
            </div>
        @endif

        <!-- Horizontal Segmented Tabs Bar -->
        <div class="flex items-center gap-2 overflow-x-auto border-t border-slate-100 bg-slate-50/80 px-3 py-3 sm:px-5 text-xs font-extrabold scrollbar-none">
            <button type="button" onclick="showProfileTab('personal', 1)" id="tab-nav-personal"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-slate-900 text-white font-black shadow-sm border border-slate-900 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>Personal</span>
            </button>
            <button type="button" onclick="showProfileTab('bio', 2)" id="tab-nav-bio"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>About</span>
            </button>
            <button type="button" onclick="showProfileTab('experience', 3)" id="tab-nav-experience"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span>Qualifications</span>
            </button>
            <button type="button" onclick="showProfileTab('photos', 4)" id="tab-nav-photos"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Portfolio</span>
            </button>
            <button type="button" onclick="showProfileTab('uniform', 5)" id="tab-nav-uniform"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                <span>Attire</span>
            </button>
            <button type="button" onclick="showProfileTab('journey', 6)" id="tab-nav-journey"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span>Journey</span>
            </button>
            <button type="button" onclick="showProfileTab('availability', 7)" id="tab-nav-availability"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Availability</span>
            </button>
            <button type="button" onclick="showProfileTab('charges', 8)" id="tab-nav-charges"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Rates</span>
            </button>
            <button type="button" onclick="showProfileTab('review-submit', 9)" id="tab-nav-review-submit"
                class="tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Review</span>
            </button>
        </div>
    </div>

    <!-- Global Flash & Error Alerts -->
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold flex items-center justify-between mb-4 shadow-xs">
            <span>✓ {{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-black">&times;</button>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold mb-4 shadow-xs">
            <div class="font-black text-rose-900 mb-1">Please review the following before saving:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Profile Edit Form -->
    <form id="profile-main-form" method="POST" action="{{ route('professional.profile.update') }}"
        enctype="multipart/form-data" class="space-y-8" novalidate>
        @csrf
        @method('PATCH')
        <input type="hidden" name="active_tab" id="active-tab-input"
            value="{{ old('active_tab', session('active_tab', request('active_tab', 'personal'))) }}">

        <!-- ==================== TAB 1: PERSONAL PAGE ==================== -->
        <div id="tab-view-personal" class="tab-view-content bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-black text-slate-900">Personal Information</h3>
                <p class="text-xs text-slate-500 mt-0.5">Your core identity details</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs font-bold">
                <!-- Full Name / Identity (Locked) -->
                <div>
                    <label class="block text-slate-700 mb-1">Full Name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $professional->full_name) }}" readonly
                        class="w-full bg-slate-100 text-slate-600 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold cursor-not-allowed select-none focus:outline-none">
                </div>

                <!-- Username / Handle (Locked) -->
                <div>
                    <label class="block text-slate-700 mb-1">Username Handle *</label>
                    <div class="relative">
                        <input type="text" name="username" value="{{ old('username', $professional->username) }}" readonly
                            class="w-full bg-slate-100 text-slate-600 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold cursor-not-allowed select-none focus:outline-none">
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-[10px] text-slate-400 font-mono">africrew.com/{{ $professional->username }}</span>
                    </div>
                </div>

                <!-- Primary Category (Locked) -->
                <div>
                    <label class="block text-slate-700 mb-1">Primary Crew Category *</label>
                    <input type="text" name="category" value="{{ old('category', $professional->category) }}" readonly
                        class="w-full bg-slate-100 text-slate-600 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold cursor-not-allowed select-none focus:outline-none">
                </div>

                <!-- Gender -->
                <div>
                    <label class="block text-slate-700 mb-1">Gender *</label>
                    <select name="gender" id="user-profile-gender-select" onchange="syncGenderToAttire(this.value)" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-bold outline-none focus:border-amber-500 focus:bg-white">
                        <option value="Male" @selected(old('gender', $professional->gender) == 'Male')>Male</option>
                        <option value="Female" @selected(old('gender', $professional->gender) == 'Female')>Female</option>
                        <option value="Other" @selected(old('gender', $professional->gender) == 'Other')>Other</option>
                    </select>
                </div>

                <!-- Email Address (Locked) -->
                <div>
                    <label class="block text-slate-700 mb-1">Email Address *</label>
                    <input type="email" name="email" value="{{ old('email', $professional->email) }}" readonly
                        class="w-full bg-slate-100 text-slate-600 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold cursor-not-allowed select-none focus:outline-none">
                </div>

                <!-- Phone Number (Locked) -->
                <div>
                    <label class="block text-slate-700 mb-1">Phone Number *</label>
                    <input type="tel" name="phone" value="{{ old('phone', $professional->phone) }}" readonly
                        class="w-full bg-slate-100 text-slate-600 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold cursor-not-allowed select-none focus:outline-none">
                </div>

                <!-- Date of Birth (Kept Private - Display Eligibility Only After Entry) -->
                <div>
                    <label class="block text-slate-700 mb-1">
                        Date of Birth <span class="text-slate-400 font-normal">(Private)</span>
                    </label>
                    @php
                        $dobVal = old('date_of_birth', $professional->date_of_birth ? \Carbon\Carbon::parse($professional->date_of_birth)->format('Y-m-d') : '');
                        $maxDobLimit = \Carbon\Carbon::now()->subYears(18)->format('Y-m-d');
                    @endphp
                    <input type="date" id="date_of_birth_input" name="date_of_birth"
                        value="{{ $dobVal }}" max="{{ $maxDobLimit }}"
                        onchange="checkAgeEligibility(this.value)"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-bold outline-none focus:border-amber-500 focus:bg-white">
                    
                    <div id="dob-eligibility-badge" class="{{ $dobVal ? '' : 'hidden' }} mt-2 p-2 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-900 font-bold flex items-center gap-1.5 text-[11px]">
                        <span>✓ Eligible to work on event gigs (Age 18+ verified)</span>
                    </div>
                </div>
            </div>

            <!-- Tab 1 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span> <span>Save Personal Info</span>
                </button>
                <button type="button" onclick="saveProfileForm('bio', 2, this)"
                    class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <span>Save & Next: About You</span>
                    <span>→</span>
                </button>
            </div>
        </div>

        <!-- ==================== TAB 2: ABOUT YOU (Renamed from Bio & Quote) ==================== -->
        <div id="tab-view-bio" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-black text-slate-900">Tell clients about your work</h3>
                <p class="text-xs text-slate-500 mt-0.5">Describe what you do, your experience, and what you bring to an event.</p>
            </div>

            <!-- 1. My Update -->
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1">1. My Update</label>
                <p class="text-[11px] text-slate-500 mb-1.5">What would you like people to know today? Share a daily work highlight, something you’re learning, or a thought about your craft.</p>
                <textarea name="my_update" id="my-update-textarea" rows="2" maxlength="200"
                    placeholder="e.g. Currently preparing for the East Africa Tech Summit. Excited to lead VIP registration this weekend!"
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs font-semibold outline-none focus:border-amber-500 focus:bg-white leading-relaxed">{{ old('my_update', $professional->my_update) }}</textarea>
                <div class="text-right mt-1">
                    <span class="text-[10px] text-slate-400 font-bold lowercase">Up to 200 characters</span>
                </div>
            </div>

            <!-- 2. About Me -->
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1">2. About Me *</label>
                <p class="text-[11px] text-slate-500 mb-1.5">Introduce yourself and your work. Explain what you do, the experience you bring, and what clients can expect when working with you.</p>
                <textarea name="about" id="bio-textarea" rows="4" required
                    placeholder="Introduce yourself and describe your event hospitality specialties, guest service approach, and what clients can expect..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs font-semibold outline-none focus:border-amber-500 focus:bg-white leading-relaxed">{{ old('about', $professional->about) }}</textarea>
                <div class="text-right mt-1">
                    <span class="text-[10px] text-slate-400 font-bold lowercase">Aim for 80–150 words</span>
                </div>
            </div>

            <!-- 3. Let’s Connect -->
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1">3. Let’s Connect</label>
                <p class="text-[11px] text-slate-500 mb-1.5">Finish with a personal invitation. Tell visitors what you can help with and encourage them to get in touch.</p>
                <textarea name="lets_connect" id="lets-connect-textarea" rows="2" maxlength="200"
                    placeholder="e.g. Planning a conference, wedding, or VIP corporate dinner in Kenya? Let's connect and make your guest experience seamless!"
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs font-semibold outline-none focus:border-amber-500 focus:bg-white leading-relaxed">{{ old('lets_connect', $professional->lets_connect) }}</textarea>
                <div class="text-right mt-1">
                    <span class="text-[10px] text-slate-400 font-bold lowercase">Up to 200 characters</span>
                </div>
            </div>

            <!-- Social Media Handles (Admin Eyes Only For User Verification) -->
            <div class="space-y-3 pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <h4 class="text-xs font-black uppercase text-slate-800">Social Media & Portfolio Links</h4>
                    <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full border border-slate-200">
                        Admin Only • Private
                    </span>
                </div>
                
                <p class="text-[11.5px] text-slate-500 mt-1 flex items-center gap-1.5 font-medium">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                    <span>Private to AfriCrew vetting team. Never shown on your public profile.</span>
                </p>

                @php
                    $socials = is_array($professional->social_links) ? $professional->social_links : [];
                    $socialPlatforms = \App\Models\Professional::socialPlatforms();
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    @foreach($socialPlatforms as $platform => $cfg)
                        @php
                            $rawSocialVal = $socials[$platform] ?? ($platform === 'x' ? ($socials['twitter'] ?? '') : '');
                            $handleVal = \App\Models\Professional::extractSocialHandle($platform, old("social_links.{$platform}", $rawSocialVal));
                        @endphp
                        <div>
                            <label class="block text-slate-600 mb-1 font-bold">{{ $cfg['label'] }}</label>
                            <div class="flex items-center w-full bg-slate-50 border border-slate-200 rounded-2xl overflow-hidden focus-within:border-amber-500 focus-within:bg-white transition-all">
                                <span class="px-3 py-2.5 bg-slate-100/90 border-r border-slate-200 text-slate-500 font-bold select-none shrink-0 whitespace-nowrap">{{ $cfg['display_prefix'] }}</span>
                                <input type="text"
                                    name="social_links[{{ $platform }}]"
                                    data-social-platform="{{ $platform }}"
                                    value="{{ $handleVal }}"
                                    placeholder="{{ $cfg['placeholder'] }}"
                                    autocomplete="off"
                                    oninput="sanitizeSocialHandleInput(this)"
                                    onblur="sanitizeSocialHandleInput(this)"
                                    class="flex-1 min-w-0 bg-transparent px-3 py-2.5 text-slate-900 font-semibold outline-none placeholder:text-slate-400">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Tab 2 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span> <span>Save About Info</span>
                </button>
                <button type="button" onclick="saveProfileForm('experience', 3, this)"
                    class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <span>Save & Next: Experience & Qualifications</span>
                    <span>→</span>
                </button>
            </div>
        </div>

        <!-- ==================== TAB 3: EXPERIENCE & QUALIFICATIONS (Renamed) ==================== -->
        <div id="tab-view-experience" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-black text-slate-900">Experience & Qualifications</h3>
                <p class="text-xs text-slate-500 mt-0.5">Show clients the experience and training behind your work.</p>
            </div>

                        <!-- Section 3A: Education & Certifications -->
            <div class="space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <h4 class="text-xs font-black uppercase text-slate-800">Education & Certifications</h4>
                    <div class="flex items-center gap-3">
                        <!-- Toggle: Show education on my Digital CV -->
                        <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                            <input type="checkbox" name="show_education_on_cv" value="1" @checked(old('show_education_on_cv', $professional->show_education_on_cv ?? true))
                                class="w-4 h-4 text-amber-500 rounded focus:ring-amber-400">
                            <span>Show education on my Digital CV</span>
                        </label>
                    </div>
                </div>

                <div id="education-cards-wrapper" class="space-y-3">
                    @php
                        $eduRecords = is_array($professional->education) ? array_values(array_filter($professional->education)) : [];
                        $firstEdu = !empty($eduRecords) ? $eduRecords[0] : [];
                        $eduDoc = $firstEdu['document'] ?? null;
                    @endphp
                    <div class="education-row-item p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs" data-index="0">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <input type="text" name="education[0][institution]" value="{{ $firstEdu['institution'] ?? '' }}" placeholder="Institution / Organization" class="bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            <input type="text" name="education[0][degree]" value="{{ $firstEdu['degree'] ?? ($firstEdu['qualification'] ?? '') }}" placeholder="Certification / Degree / Course" class="bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-600 mb-1">From Date</label>
                                <input type="date" name="education[0][start_date]" value="{{ $firstEdu['start_date'] ?? '' }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-600 mb-1">To Date (Leave blank if Present)</label>
                                <input type="date" name="education[0][end_date]" value="{{ $firstEdu['end_date'] ?? '' }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-700 mb-1">📜 Certificate / Document <span class="font-normal text-slate-500">(Seen Only by Admin)</span></label>
                                @if($eduDoc)
                                    <div class="mb-1.5 p-1.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
                                        <a href="{{ get_storage_url($eduDoc) }}" target="_blank" class="text-emerald-800 font-extrabold text-[11px] flex items-center gap-1 hover:underline">
                                            <span>📄 View Uploaded Document ↗</span>
                                        </a>
                                        <span class="text-[10px] font-bold text-emerald-700 bg-white px-2 py-0.5 rounded-full border border-emerald-200">Attached</span>
                                    </div>
                                @endif
                                <div class="flex items-center gap-2 flex-wrap">
                                    <input type="file" name="education_documents[0]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                        class="flex-1 min-w-0 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer">
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">PDF, JPG, PNG max 10MB</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add Education Button (At the Bottom) -->
                <button type="button" onclick="addEducationRow()" class="w-full mt-3 py-3 px-4 bg-slate-50 hover:bg-amber-50/50 border-2 border-dashed border-slate-200 hover:border-amber-400 rounded-2xl text-slate-700 hover:text-amber-950 font-extrabold text-xs transition-all flex items-center justify-center gap-2 group cursor-pointer shadow-2xs">
                    <span class="w-5 h-5 rounded-full bg-amber-500 text-slate-950 flex items-center justify-center text-xs font-black group-hover:scale-110 transition-transform">+</span>
                    <span>Add Another Education Record</span>
                </button>
            </div>

                        <!-- Section 3B: Work Experience -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h4 class="text-xs font-black uppercase text-slate-800">Work Experience & Gig History</h4>
                        <p class="text-[11px] text-slate-500">Freelance, self-employed, contract, and project-based experience entries are fully supported.</p>
                    </div>
                </div>

                <div id="experience-cards-wrapper" class="space-y-3">
                    @php
                        $expRecords = is_array($professional->experience_records) ? array_values(array_filter($professional->experience_records)) : [];
                        $firstExp = !empty($expRecords) ? $expRecords[0] : [];
                        $expDoc = $firstExp['document'] ?? null;
                    @endphp
                    <div class="experience-row-item p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs" data-index="0">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Company</label>
                                <input type="text" name="experience_records[0][employer]" value="{{ $firstExp['employer'] ?? ($firstExp['company'] ?? '') }}" placeholder="Company / Event Client" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Job Title</label>
                                <input type="text" name="experience_records[0][role]" value="{{ $firstExp['role'] ?? '' }}" placeholder="Role (e.g. Lead Usher, Audio Engineer)" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Short Description</label>
                                <input type="text" name="experience_records[0][description]" value="{{ $firstExp['description'] ?? '' }}" placeholder="Brief summary of responsibilities" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Engagement</label>
                                <select name="experience_records[0][type]" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                                    <option value="Freelance / Project-based" @selected(($firstExp['type'] ?? '') == 'Freelance / Project-based')>Freelance / Project-based</option>
                                    <option value="Self-employed" @selected(($firstExp['type'] ?? '') == 'Self-employed')>Self-employed</option>
                                    <option value="Full-time" @selected(($firstExp['type'] ?? '') == 'Full-time' || ($firstExp['type'] ?? '') == 'Full-time Contract')>Full-time Contract</option>
                                    <option value="Part-time" @selected(($firstExp['type'] ?? '') == 'Part-time')>Part-time</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-600 mb-1">From Date</label>
                                <input type="date" name="experience_records[0][start_date]" value="{{ $firstExp['start_date'] ?? '' }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-600 mb-1">To Date (Leave blank if Present)</label>
                                <input type="date" name="experience_records[0][end_date]" value="{{ $firstExp['end_date'] ?? '' }}" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold text-slate-700 mb-1">📄 Experience Proof / Reference Letter <span class="font-normal text-slate-500">(Seen Only by Admin)</span></label>
                                @if($expDoc)
                                    <div class="mb-1.5 p-1.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between">
                                        <a href="{{ get_storage_url($expDoc) }}" target="_blank" class="text-emerald-800 font-extrabold text-[11px] flex items-center gap-1 hover:underline">
                                            <span>📄 View Uploaded Document ↗</span>
                                        </a>
                                        <span class="text-[10px] font-bold text-emerald-700 bg-white px-2 py-0.5 rounded-full border border-emerald-200">Attached</span>
                                    </div>
                                @endif
                                <div class="flex items-center gap-2 flex-wrap">
                                    <input type="file" name="experience_documents[0]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                        class="flex-1 min-w-0 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer">
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">PDF, JPG, PNG max 10MB</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add Work Experience Button (At the Bottom) -->
                <button type="button" onclick="addExperienceRow()" class="w-full mt-3 py-3 px-4 bg-slate-50 hover:bg-amber-50/50 border-2 border-dashed border-slate-200 hover:border-amber-400 rounded-2xl text-slate-700 hover:text-amber-950 font-extrabold text-xs transition-all flex items-center justify-center gap-2 group cursor-pointer shadow-2xs">
                    <span class="w-5 h-5 rounded-full bg-amber-500 text-slate-950 flex items-center justify-center text-xs font-black group-hover:scale-110 transition-transform">+</span>
                    <span>Add Another Work Experience</span>
                </button>
            </div>

            <!-- Section 3C: Key Skills & Expertise with Name and Description -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-xs font-black uppercase text-slate-800 m-0">Key Skills & Expertise</h4>
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-900 border border-amber-300 text-[10px] font-black uppercase">Fixed 3 Cards</span>
                        </div>
                        <p class="text-[11px] text-slate-500 m-0 mt-0.5">Define your 3 detailed expertise specializations displayed on your public profile. Select up to 3 key skills for each domain using the choice pills.</p>
                    </div>
                    <!-- Suggest a Skill Button -->
                    <button type="button" onclick="openSuggestSkillModal()" class="px-3 py-1.5 bg-amber-100 hover:bg-amber-200 text-amber-900 font-extrabold text-[11px] rounded-xl border border-amber-300 transition-colors">
                        💡 Suggest a Skill
                    </button>
                </div>

                @php
                    $currentExpertises = is_array($professional->expertises) ? array_values($professional->expertises) : [];
                @endphp

                <!-- Rich Expertise Areas with Name and Description (Fixed Only 3 Cards in 1 Row) -->
                <div class="space-y-3 pt-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <label class="block text-xs font-black uppercase text-slate-800 m-0">
                                    ⚡ Expertise Areas (Name, Description & 3 Key Skills Choice Pills)
                                </label>
                                <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-800 border border-slate-300 text-[10px] font-black uppercase">Up to 3 Cards</span>
                            </div>
                            <p class="text-[11px] text-slate-500 m-0 mt-0.5">Add up to 3 specialization areas for your live profile. Each has an icon, name, description, and up to 3 key skill choices.</p>
                        </div>
                    </div>

                    <!-- Expertise Cards (Only Area 1 shown initially, up to 3 max) -->
                    @php
                        $nonEmptyExpertises = is_array($currentExpertises ?? null)
                            ? array_values(array_filter($currentExpertises, fn($e) => !empty($e['name']) || !empty($e['description']) || !empty($e['skills']) || !empty($e['key_skills'])))
                            : [];
                        $savedExpCount = max(1, min(3, count($nonEmptyExpertises)));
                    @endphp
                    <div id="expertises-cards-wrapper" class="space-y-4">
                        @for($expIdx = 0; $expIdx < $savedExpCount; $expIdx++)
                            @php
                                $expItem = $nonEmptyExpertises[$expIdx] ?? ($currentExpertises[$expIdx] ?? []);
                                $selIcon = $expItem['icon'] ?? match($expIdx) {
                                    0 => '👑',
                                    1 => '📋',
                                    default => '👥',
                                };
                                $placeholderName = match($expIdx) {
                                    0 => 'VIP Protocol & High-Profile Ushering',
                                    1 => 'Guest Registration & Badge Scanning',
                                    default => 'Auditorium Crowd Logistics & Seating',
                                };
                                $placeholderDesc = match($expIdx) {
                                    0 => 'Over 4 years managing seating protocol, VIP escorting, and foreign delegation coordination at international summits...',
                                    1 => 'Managing high-speed attendee validation, NFC badges, and fast registration desk flow...',
                                    default => 'Coordinating large auditorium crowds, hall navigation, reserved tables, and emergency exits...',
                                };
                                $placeholderSkills = match($expIdx) {
                                    0 => 'VIP Protocol, Executive Escort, High-Profile Seating',
                                    1 => 'Badge Verification, Fast-Track Check-In, Access Scanning',
                                    default => 'Auditorium Flow, Crowd Guidance, Queue Management',
                                };
                                $currKeySkills = $expItem['skills'] ?? ($expItem['key_skills'] ?? '');
                                $currKeySkillsStr = is_array($currKeySkills) ? implode(', ', $currKeySkills) : $currKeySkills;
                            @endphp
                            <div class="expertise-card-item {{ $expIdx > 0 ? 'hidden ' : '' }}p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs relative">
                                <div class="flex items-center justify-between pb-2 border-b border-slate-200/80">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-lg bg-amber-500 text-slate-950 font-black text-[11px] flex items-center justify-center shadow-2xs">
                                            {{ $expIdx + 1 }}/3
                                        </span>
                                        <span class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">
                                            Expertise Area {{ $expIdx + 1 }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold text-slate-700 bg-white border border-slate-200 px-2.5 py-0.5 rounded-full">
                                            Card {{ $expIdx + 1 }} of 3
                                        </span>
                                        @if($expIdx > 0)
                                            <button type="button" onclick="removeExpertiseRow(this)" class="text-[11px] font-bold text-red-600 hover:text-red-700 flex items-center gap-1 cursor-pointer">
                                                <span>✕</span> Remove
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2.5">
                                    <div class="w-32 shrink-0">
                                        <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Icon</label>
                                        <select name="expertises[{{ $expIdx }}][icon]" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 font-bold outline-none focus:border-amber-500 text-sm">
                                            <option value="👑" {{ $selIcon === '👑' ? 'selected' : '' }}>👑 VIP / Crown</option>
                                            <option value="📋" {{ $selIcon === '📋' ? 'selected' : '' }}>📋 Desk Ops</option>
                                            <option value="👥" {{ $selIcon === '👥' ? 'selected' : '' }}>👥 Ushering</option>
                                            <option value="🎤" {{ $selIcon === '🎤' ? 'selected' : '' }}>🎤 Host/MC</option>
                                            <option value="⚡" {{ $selIcon === '⚡' ? 'selected' : '' }}>⚡ Energy</option>
                                            <option value="🎯" {{ $selIcon === '🎯' ? 'selected' : '' }}>🎯 Focus</option>
                                            <option value="💼" {{ $selIcon === '💼' ? 'selected' : '' }}>💼 Corporate</option>
                                            <option value="🤝" {{ $selIcon === '🤝' ? 'selected' : '' }}>🤝 Protocol</option>
                                            <option value="⭐" {{ $selIcon === '⭐' ? 'selected' : '' }}>⭐ VIP</option>
                                            <option value="📸" {{ $selIcon === '📸' ? 'selected' : '' }}>📸 Media</option>
                                            <option value="🛡️" {{ $selIcon === '🛡️' ? 'selected' : '' }}>🛡️ Security</option>
                                            <option value="🌐" {{ $selIcon === '🌐' ? 'selected' : '' }}>🌐 Languages</option>
                                            <option value="💡" {{ $selIcon === '💡' ? 'selected' : '' }}>💡 Creative</option>
                                            <option value="🏷️" {{ $selIcon === '🏷️' ? 'selected' : '' }}>🏷️ Brand</option>
                                            <option value="🎧" {{ $selIcon === '🎧' ? 'selected' : '' }}>🎧 Audio/Tech</option>
                                            <option value="👔" {{ $selIcon === '👔' ? 'selected' : '' }}>👔 Formal</option>
                                        </select>
                                    </div>
                                    <div class="flex-1">
                                        <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Header / Expertise Name</label>
                                        <input type="text" name="expertises[{{ $expIdx }}][name]" value="{{ $expItem['name'] ?? '' }}" placeholder="{{ $placeholderName }}"
                                            class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 font-bold outline-none focus:border-amber-500">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Content / Description</label>
                                    <textarea name="expertises[{{ $expIdx }}][description]" rows="2" placeholder="{{ $placeholderDesc }}"
                                        class="w-full bg-white border border-slate-200 rounded-xl p-3 outline-none focus:border-amber-500 font-medium leading-relaxed">{{ $expItem['description'] ?? '' }}</textarea>
                                </div>

                                <div>
                                    @php
                                        $currSkillParts = array_filter(array_map('trim', explode(',', $currKeySkillsStr)));
                                        $currSkillCount = count($currSkillParts);
                                        $suggestedPool = match($expIdx) {
                                            0 => ['VIP Protocol', 'Executive Escort', 'High-Profile Seating', 'Guest Hospitality', 'Diplomatic Handling', 'Access Escorting'],
                                            1 => ['Badge Verification', 'Fast-Track Check-In', 'Access Scanning', 'QR Validation', 'Guest Inquiries', 'Ticketing Flow'],
                                            default => ['Auditorium Flow', 'Crowd Guidance', 'Queue Management', 'Reserved Seating', 'Hall Direction', 'Emergency Logistics']
                                        };
                                    @endphp
                                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1 flex items-center justify-between">
                                        <span>3 Key Skills for this Area (Comma-separated)</span>
                                        <span class="key-skills-count-badge text-[10px] font-black px-2 py-0.5 rounded-full {{ $currSkillCount >= 3 ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : ($currSkillCount == 2 ? 'bg-amber-100 text-amber-800 border border-amber-300' : ($currSkillCount == 1 ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-slate-100 text-slate-500 border border-slate-200')) }}">
                                            {{ $currSkillCount }}/3 Skills{{ $currSkillCount >= 3 ? ' (Max)' : '' }}
                                        </span>
                                    </label>
                                    <input type="text" name="expertises[{{ $expIdx }}][skills]" id="exp-skills-input-{{ $expIdx }}" data-exp-idx="{{ $expIdx }}" value="{{ $currKeySkillsStr }}" placeholder="{{ $placeholderSkills }}"
                                        class="key-skills-3-limit w-full bg-white border border-slate-200 rounded-xl px-3 py-2 font-bold outline-none focus:border-amber-500 text-xs"
                                        onkeydown="handleKeySkillsKeydown(event, this)" oninput="handleKeySkillsInput(this)">
                                    
                                    <!-- Choices Pills for this Area -->
                                    <div class="mt-2">
                                        <div class="text-[10px] font-bold text-slate-400 mb-1 flex items-center justify-between">
                                            <span>Choices Pills (Click to toggle up to 3):</span>
                                            <span class="text-[9px] text-amber-700 font-extrabold">Instant Toggle</span>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5 choice-skills-pills" id="choice-pills-{{ $expIdx }}">
                                            @foreach($suggestedPool as $sPill)
                                                @php
                                                    $isPillActive = in_array(strtolower($sPill), array_map('strtolower', $currSkillParts));
                                                @endphp
                                                <button type="button" onclick="toggleChoiceSkillPill(this, {{ $expIdx }}, '{{ addslashes($sPill) }}')"
                                                    data-skill="{{ $sPill }}"
                                                    class="choice-skill-btn px-2.5 py-1 rounded-full text-[11px] border transition-all cursor-pointer {{ $isPillActive ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-2xs font-black' : 'bg-white text-slate-600 border-slate-200 hover:border-amber-400 hover:text-slate-900 font-semibold' }}">
                                                    <span>{{ $isPillActive ? '✓ ' : '+ ' }}{{ $sPill }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between gap-3 flex-wrap">
                                    <div class="flex-1 min-w-[200px]">
                                        <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1 flex items-center justify-between">
                                            <span>🖼️ Expertise Photo / Badge (Optional)</span>
                                            <span class="text-[9px] text-slate-400 font-normal">PNG, JPG max 5MB</span>
                                        </label>
                                        <input type="file" name="expertise_images[{{ $expIdx }}]" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-xl file:border-0 file:text-[11px] file:font-extrabold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer">
                                        <input type="hidden" name="expertises[{{ $expIdx }}][image]" value="{{ $expItem['image'] ?? '' }}">
                                    </div>
                                    @if(!empty($expItem['image']))
                                        <div class="flex items-center gap-2 bg-white px-2 py-1 rounded-xl border border-slate-200">
                                            <img src="{{ get_storage_url($expItem['image']) }}" alt="Expertise preview" class="w-8 h-8 rounded-lg object-cover">
                                            <span class="text-[10px] font-bold text-slate-500">Saved Image</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endfor
                    </div>

                    <button type="button" id="add-expertise-btn" onclick="addExpertiseRow()"
                        class="w-full mt-3 py-3 px-4 bg-slate-50 hover:bg-slate-100 border-2 border-dashed border-slate-200 hover:border-slate-400 rounded-2xl text-slate-700 hover:text-slate-950 font-extrabold text-xs transition-all flex items-center justify-center gap-2 group cursor-pointer shadow-2xs">
                        <span class="w-5 h-5 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-black group-hover:scale-110 transition-transform">+</span>
                        <span>Add More Expertise (Max 3)</span>
                    </button>
                </div>
            </div>

            <!-- Section 3D: Professional Referees (Admin Only • Private) -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-xs font-black uppercase text-slate-800 m-0">Professional Referees & References</h4>
                            <span class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-900 font-extrabold text-[10px] flex items-center gap-1">
                                Admin Only • Private
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 m-0 mt-0.5">Provide past supervisors or referees to verify work history. Strictly confidential and hidden from public profile.</p>
                    </div>
                </div>

                <div id="referees-cards-wrapper" class="space-y-4">
                    @php
                        $referees = is_array($professional->referees) ? $professional->referees : [];
                    @endphp
                    @if(count($referees) > 0)
                        @foreach($referees as $rIdx => $ref)
                            @php
                                $refStatus = strtolower($ref['status'] ?? 'pending');
                                $isVerified = ($refStatus === 'verified' || !empty($ref['is_confirmed']));
                                $isUnverified = ($refStatus === 'unverified');
                                $isRequested = ($refStatus === 'requested' || $refStatus === 'pending');
                            @endphp
                            <div class="referee-row p-4 sm:p-5 bg-slate-50 border {{ $isVerified ? 'border-emerald-200 bg-emerald-50/20' : ($isUnverified ? 'border-rose-200 bg-rose-50/20' : 'border-slate-200') }} rounded-2xl space-y-3.5 text-xs">
                                
                                <!-- Card Header -->
                                <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5 flex-wrap gap-2">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-black text-slate-800">Reference #{{ $rIdx + 1 }}</span>
                                        @if($isVerified)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">✓ Verified</span>
                                            @if(!empty($ref['rating']))
                                                <span class="text-slate-700 font-black text-[10px]">{{ str_repeat('★', (int)$ref['rating']) }}</span>
                                            @endif
                                        @elseif($isUnverified)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold text-[10px]">✕ Unverified</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold text-[10px]">Pending</span>
                                            @if(!empty($ref['email']))
                                                <button type="button" onclick="resendRefereeVerification({{ $rIdx }}, this)" class="text-[10px] font-bold text-slate-600 hover:text-slate-900 underline cursor-pointer">
                                                    Resend email
                                                </button>
                                            @endif
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-3">
                                        @if(!empty($ref['consent_sent_at']))
                                            <span class="text-[10px] text-slate-400 font-medium">
                                                Sent {{ date('d M Y', strtotime($ref['consent_sent_at'])) }}
                                            </span>
                                        @endif
                                        <button type="button" onclick="this.closest('.referee-row').remove()" class="text-rose-600 hover:text-rose-800 text-[11px] font-bold cursor-pointer">
                                            ✕ Remove
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Full Name</label>
                                        <input type="text" name="referees[{{ $rIdx }}][name]" value="{{ $ref['name'] ?? '' }}" placeholder="Referee Full Name" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Company / Project</label>
                                        <input type="text" name="referees[{{ $rIdx }}][organization]" value="{{ $ref['organization'] ?? '' }}" placeholder="e.g. Homeboyz Entertainment" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Relationship / Title</label>
                                        <input type="text" name="referees[{{ $rIdx }}][relationship]" value="{{ $ref['relationship'] ?? '' }}" placeholder="e.g. Supervisor" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Your Role</label>
                                        <input type="text" name="referees[{{ $rIdx }}][crew_role]" value="{{ $ref['crew_role'] ?? '' }}" placeholder="e.g. Sound Engineer" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Worked Together</label>
                                        <input type="text" name="referees[{{ $rIdx }}][period]" value="{{ $ref['period'] ?? '' }}" placeholder="e.g. Jan–Dec 2023" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Referee Email <span class="text-rose-500">*</span></label>
                                        <input type="email" name="referees[{{ $rIdx }}][email]" value="{{ $ref['email'] ?? '' }}" placeholder="referee@example.com" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Phone (Private)</label>
                                        <input type="tel" name="referees[{{ $rIdx }}][phone]" value="{{ $ref['phone'] ?? '' }}" placeholder="+254 7..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                    </div>
                                </div>

                                @if(!empty($ref['comments']))
                                    <div class="p-3 rounded-xl bg-white border border-slate-200 text-[11px] text-slate-700 space-y-1">
                                        <span class="font-extrabold text-slate-900 block">💬 Referee Feedback:</span>
                                        <p class="m-0 italic">"{{ $ref['comments'] }}"</p>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <div class="referee-row p-4 sm:p-5 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs">
                            <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5">
                                <span class="text-xs font-black text-slate-800">Reference #1</span>
                                <button type="button" onclick="this.closest('.referee-row').remove()" class="text-rose-600 hover:text-rose-800 text-[11px] font-bold cursor-pointer">
                                    ✕ Remove
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Full Name</label>
                                    <input type="text" name="referees[0][name]" placeholder="Referee Full Name" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Company / Project</label>
                                    <input type="text" name="referees[0][organization]" placeholder="e.g. Homeboyz Entertainment" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Relationship / Title</label>
                                    <input type="text" name="referees[0][relationship]" placeholder="e.g. Supervisor" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Your Role</label>
                                    <input type="text" name="referees[0][crew_role]" placeholder="e.g. Sound Engineer" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Worked Together</label>
                                    <input type="text" name="referees[0][period]" placeholder="e.g. Jan–Dec 2023" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Referee Email <span class="text-rose-500">*</span></label>
                                    <input type="email" name="referees[0][email]" placeholder="referee@example.com" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Phone (Private)</label>
                                    <input type="tel" name="referees[0][phone]" placeholder="+254 7..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Add Referee Button (At the Bottom) -->
                <button type="button" onclick="addRefereeRow()" class="w-full mt-3 py-3 px-4 bg-slate-50 hover:bg-amber-50/50 border-2 border-dashed border-slate-200 hover:border-amber-400 rounded-2xl text-slate-700 hover:text-amber-950 font-extrabold text-xs transition-all flex items-center justify-center gap-2 group cursor-pointer shadow-2xs">
                    <span class="w-5 h-5 rounded-full bg-amber-500 text-slate-950 flex items-center justify-center text-xs font-black group-hover:scale-110 transition-transform">+</span>
                    <span>Add Another Reference / Referee</span>
                </button>
            </div>

            <!-- Tab 3 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span> <span>Save Qualifications</span>
                </button>
                <button type="button" onclick="saveProfileForm('photos', 4, this)"
                    class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <span>Save & Next: Portfolio</span>
                    <span>→</span>
                </button>
            </div>
        </div>

        <!-- ==================== TAB 4: PORTFOLIO (Renamed from Photos) ==================== -->
        <div id="tab-view-photos" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-black text-slate-900">My Work Portfolio</h3>
                <p class="text-xs text-slate-500 mt-0.5">Showcase high-resolution photos of your event work, rehearsals, installations, or completed productions.</p>
            </div>

            <!-- Photo Counter & Action Toolbar -->
            @php
                $gallery = is_array($professional->gallery_photos) ? array_values(array_filter($professional->gallery_photos)) : [];
                $photoCount = count($gallery);
                $remainingSlots = max(0, 8 - $photoCount);
            @endphp
            <div class="space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs font-extrabold text-slate-700 bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span>Portfolio Upload Counter:</span>
                        <span id="portfolio-counter-badge" class="px-3 py-1 rounded-full {{ $photoCount >= 8 ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-slate-950' }} font-black text-xs">
                            <span id="portfolio-count-num">{{ $photoCount }}</span> of 8 photos uploaded (<span id="portfolio-remaining-num">{{ $remainingSlots }}</span> remaining)
                        </span>
                    </div>

                    <!-- Quick Actions: Upload New & Select All -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <button type="button" id="portfolio-select-all-btn" onclick="toggleSelectAllPortfolio()"
                            class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs {{ $photoCount === 0 ? 'hidden' : '' }}">
                            <span>☑️</span>
                            <span id="portfolio-select-all-text">Select All</span>
                        </button>

                        <label for="portfolio-upload-input" id="portfolio-quick-upload-btn"
                            class="px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs rounded-xl transition-all shadow-2xs flex items-center gap-1.5 cursor-pointer {{ $photoCount >= 8 ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}">
                            <span>📸</span>
                            <span>Upload New Photos</span>
                        </label>
                    </div>
                </div>

                <!-- Batch Multi-Select Action Bar (Floats/appears when 1 or more photos selected) -->
                <div id="portfolio-bulk-bar" class="hidden p-3 bg-amber-500/10 border border-amber-300 rounded-2xl flex items-center justify-between flex-wrap gap-2 text-xs transition-all animate-fadeIn">
                    <div class="flex items-center gap-2 font-black text-amber-950">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span>
                        <span><span id="portfolio-selected-count">0</span> photo(s) selected</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="clearPortfolioSelection()" class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition-all cursor-pointer">
                            Cancel
                        </button>
                        <button type="button" id="portfolio-bulk-delete-btn" onclick="deleteSelectedPortfolioPhotos()" class="px-4 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-black text-xs rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                            <span>🗑️</span>
                            <span id="portfolio-bulk-delete-text">Delete Selected</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Portfolio Upload Grid: Single Add Photos Tile + Uploaded Thumbnails -->
            <div id="portfolio-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <!-- Add Photos Tile -->
                <label id="portfolio-upload-tile" for="portfolio-upload-input" class="aspect-square bg-slate-50 hover:bg-slate-100 border-2 border-dashed border-amber-400/80 rounded-2xl flex flex-col items-center justify-center p-4 text-center cursor-pointer transition-all hover:scale-105 group {{ $photoCount >= 8 ? 'hidden' : '' }}">
                    <span class="text-3xl mb-1 group-hover:scale-110 transition-transform">📸</span>
                    <span class="text-xs font-black text-slate-900" id="portfolio-add-text">Add Photos</span>
                    <span class="text-[10px] text-slate-500 mt-0.5">JPG / PNG / WEBP max 15MB</span>
                    <span id="portfolio-remaining-label" class="text-[9px] text-amber-700 font-bold mt-1 bg-amber-100 px-2 py-0.5 rounded-full">Up to <span id="portfolio-tile-remaining">{{ $remainingSlots }}</span> more</span>
                    <input type="file" id="portfolio-upload-input" name="gallery_photos[]" multiple accept="image/*" class="hidden" onchange="uploadPortfolioPhotos(this)">
                </label>

                <!-- Uploaded Photo Thumbnails in Digital CV Style with Checkbox for Multi-Select -->
                @foreach($gallery as $pIdx => $photo)
                    @php $photoUrl = get_storage_url($photo); @endphp
                    <div class="portfolio-photo-item relative aspect-square rounded-2xl overflow-hidden border border-slate-200 shadow-sm group bg-slate-100 transition-all duration-200" data-path="{{ $photo }}">
                        <img src="{{ $photoUrl }}" alt="Portfolio Photo {{ $pIdx + 1 }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        
                        <!-- Top-Left Multi-Select Checkbox -->
                        <div class="absolute top-2.5 left-2.5 z-20">
                            <label class="cursor-pointer block p-0.5 rounded-md bg-black/40 backdrop-blur-xs hover:bg-black/60 transition-colors">
                                <input type="checkbox" value="{{ $photo }}" onchange="handlePortfolioCheckboxChange(this)"
                                    class="portfolio-item-checkbox w-4 h-4 rounded text-amber-500 focus:ring-0 cursor-pointer block border-0">
                            </label>
                        </div>

                        <!-- Card Top-Right Photo Number Badge -->
                        <div class="absolute top-2.5 right-2.5 z-20 pointer-events-none">
                            <span class="text-[10px] font-black text-white bg-black/60 backdrop-blur-xs px-2 py-0.5 rounded-full shadow-xs">#{{ $pIdx + 1 }}</span>
                        </div>

                        <!-- Hover Overlay with Individual Remove -->
                        <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-2 p-2 z-10">
                            <button type="button" onclick="deletePortfolioPhoto('{{ $photo }}', this)" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-full text-xs font-bold shadow-md transition-all flex items-center gap-1 cursor-pointer">
                                <span>🗑️</span>
                                <span>Remove</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Guidance Note -->
            <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-600 leading-relaxed">
                <p class="font-bold text-slate-800">📷 Portfolio Guidance:</p>
                <p>Upload clear action shots representing your work category — such as managing registration desks, operating sound/lighting boards, hosting VIP lounges, mixology service, or live stage execution.</p>
            </div>

            <!-- Tab 4 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span> <span>Save Portfolio</span>
                </button>
                <button type="button" onclick="saveProfileForm('uniform', 5, this)"
                    class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <span>Save & Next: MyAttire Wear</span>
                    <span>→</span>
                </button>
            </div>
        </div>

                <!-- ==================== TAB 5: MYATTIRE WEAR (Uniform & Measurements) ==================== -->
        @php
            $uniform = is_array($professional->uniform) ? $professional->uniform : (json_decode($professional->uniform ?? '[]', true) ?: []);
            $userProfileGender = in_array(strtolower($professional->gender ?? ''), ['male', 'm']) ? 'Male' : (in_array(strtolower($professional->gender ?? ''), ['female', 'f']) ? 'Female' : 'Male');
            $uGender = !empty($professional->gender) ? $userProfileGender : ($uniform['gender'] ?? 'Female');
            $uHeight = $uniform['height_desc'] ?? 'Average';
            $uBuild = $uniform['build_desc'] ?? 'Slim';
            $uComplexion = $uniform['complexion'] ?? 'Brown';
            $uSizeSys = $uniform['size_system'] ?? 'UK';
            $uWearType = $uniform['wear_type'] ?? 'T-Shirt';
            $uSize = $uniform['size'] ?? 'M';
            $uUnit = $uniform['measurements_unit'] ?? 'in';
            $uWaist = $uniform['waist'] ?? '';
            $uLength = $uniform['length'] ?? '';
            $uChest = $uniform['chest'] ?? '';
            $uHips = $uniform['hips'] ?? '';
            $uShoe = $uniform['shoe_size'] ?? 'UK 7 / EU 40';
            $uHeels = $uniform['heels_comfort'] ?? 'Yes';
            $uShoeRemoval = $uniform['shoe_removal'] ?? 'If asked';
            $uEndurance = $uniform['standing_duration'] ?? '6+ hrs';
        @endphp
        <div id="tab-view-uniform" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="inline-flex bg-amber-50 text-amber-700 text-[10px] font-black tracking-wider uppercase px-2.5 py-1 rounded-full border border-amber-200 mb-1.5">MyCV BUILDER</span>
                    <h3 class="text-xl font-black text-slate-900">MyAttire Wear</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Give your clothes and uniform measurements so event productions and brand activations get your fit right.</p>
                </div>
                <button type="button" onclick="saveUniformMeasurements()"
                    class="self-start sm:self-center px-5 py-2 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                    <span id="uniform-save-icon">💾</span>
                    <span id="uniform-save-text">Save</span>
                </button>
            </div>

            <!-- Hidden inputs for uniform array submission -->
            <input type="hidden" name="uniform[gender]" id="u-gender-input" value="{{ $uGender }}">
            <input type="hidden" name="uniform[height_desc]" id="u-height-input" value="{{ $uHeight }}">
            <input type="hidden" name="uniform[build_desc]" id="u-build-input" value="{{ $uBuild }}">
            <input type="hidden" name="uniform[complexion]" id="u-complexion-input" value="{{ $uComplexion }}">
            <input type="hidden" name="uniform[size_system]" id="u-sizesys-input" value="{{ $uSizeSys }}">
            <input type="hidden" name="uniform[wear_type]" id="u-weartype-input" value="{{ $uWearType }}">
            <input type="hidden" name="uniform[size]" id="u-size-input" value="{{ $uSize }}">
            <input type="hidden" name="uniform[measurements_unit]" id="u-unit-input" value="{{ $uUnit }}">
            <input type="hidden" name="uniform[shoe_size]" id="u-shoe-input" value="{{ $uShoe }}">
            <input type="hidden" name="uniform[heels_comfort]" id="u-heels-input" value="{{ $uHeels }}">
            <input type="hidden" name="uniform[shoe_removal]" id="u-shoeremoval-input" value="{{ $uShoeRemoval }}">
            <input type="hidden" name="uniform[standing_duration]" id="u-endurance-input" value="{{ $uEndurance }}">

            @php
                $isMaleProfile = strtolower((string) ($uGender ?? '')) === 'male';
                $buildOptions = $isMaleProfile ? ['Slim', 'Athletic', 'Average', 'Plus'] : ['Slim', 'Athletic', 'Curvy', 'Plus'];
                $wearTypeOptions = $isMaleProfile ? ['T-Shirt', 'Trouser', 'Shirt', 'Blazer'] : ['T-Shirt', 'Trouser', 'Dress', 'Shirt', 'Blazer'];
            @endphp

            <!-- Body Type & Garment Fit Side-by-Side -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
            <!-- Body Type Card -->
            <div class="bg-slate-50 border border-slate-200 rounded-3xl p-5 space-y-4">
                <h4 class="text-sm font-black text-slate-900">Body Type & Complexion</h4>

                <!-- Height Options -->
                <div>
                    <span class="block text-xs font-bold text-slate-700 mb-2">Height</span>
                    <div class="flex flex-wrap gap-2" id="u-group-height">
                        @foreach(['Petite', 'Average', 'Tall', 'Very Tall'] as $opt)
                            <button type="button" onclick="setUniformField('height_desc', '{{ $opt }}', this)"
                                class="u-chip-height px-4 py-2 rounded-2xl text-xs font-bold border transition-all {{ $uHeight === $opt ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                {{ $opt }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Build Options -->
                <div>
                    <span class="block text-xs font-bold text-slate-700 mb-2">Build Silhouette</span>
                    <div class="flex flex-wrap gap-2" id="u-group-build">
                        @foreach($buildOptions as $opt)
                            <button type="button" onclick="setUniformField('build_desc', '{{ $opt }}', this)"
                                class="u-chip-build px-4 py-2 rounded-2xl text-xs font-bold border transition-all {{ $uBuild === $opt ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                {{ $opt }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Complexion Dots -->
                <div>
                    <span class="block text-xs font-bold text-slate-700 mb-2">Skin Complexion (For Brand Palette Matching)</span>
                    <div class="flex flex-wrap gap-2.5" id="u-group-complexion">
                        @php
                            $complexions = [
                                ['label' => 'Light', 'color' => '#f3d5b8'],
                                ['label' => 'Brown', 'color' => '#a06a3a'],
                                ['label' => 'Deep', 'color' => '#4a2c18']
                            ];
                        @endphp
                        @foreach($complexions as $item)
                            <button type="button" onclick="setUniformField('complexion', '{{ $item['label'] }}', this)"
                                class="u-chip-complexion px-4 py-2 rounded-2xl text-xs font-bold border inline-flex items-center gap-2 transition-all {{ $uComplexion === $item['label'] ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                <span class="w-3.5 h-3.5 rounded-full border border-black/10 shrink-0" style="background-color: {{ $item['color'] }};"></span>
                                <span>{{ $item['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Size System & Wear Type Selection -->
            <div class="bg-slate-50 border border-slate-200 rounded-3xl p-5 space-y-4">
                <h4 class="text-sm font-black text-slate-900">Standard Garment Fit</h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Size System -->
                    <div>
                        <span class="block text-xs font-bold text-slate-700 mb-2">Size System</span>
                        <div class="flex gap-2" id="u-group-sizesys">
                            @foreach(['UK', 'US', 'China'] as $sys)
                                <button type="button" onclick="setUniformField('size_system', '{{ $sys }}', this)"
                                    class="u-chip-sizesys flex-1 py-2.5 rounded-2xl text-xs font-bold border transition-all text-center {{ $uSizeSys === $sys ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                    {{ $sys }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Type of Wear -->
                    <div>
                        <span class="block text-xs font-bold text-slate-700 mb-2">Type of Wear</span>
                        <select id="u-select-weartype" onchange="changeWearType(this.value)"
                            class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 outline-none focus:border-slate-500">
                            @foreach($wearTypeOptions as $wType)
                                <option value="{{ $wType }}" @selected($uWearType === $wType)>{{ $wType }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Size Pickers (S, M, L, XL, XXL, XXXL) -->
                <div>
                    <span class="block text-xs font-bold text-slate-700 mb-2">Standard Size</span>
                    <div class="flex flex-wrap gap-2" id="u-group-size">
                        @foreach(['S', 'M', 'L', 'XL', 'XXL', 'XXXL'] as $sz)
                            <button type="button" onclick="setUniformField('size', '{{ $sz }}', this)"
                                class="u-chip-size px-4 py-2 rounded-2xl text-xs font-bold border transition-all {{ $uSize === $sz ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                {{ $sz }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Wizard Open Trigger -->
                <div class="pt-2">
                    <button type="button" onclick="toggleMeasurementWizard()" class="text-xs font-black text-slate-800 hover:text-slate-950 underline underline-offset-4 flex items-center gap-1.5 cursor-pointer">
                        <span>📐</span>
                        <span>I am not sure — measure me (Interactive Tailoring Blueprint)</span>
                    </button>
                </div>
            </div>
            </div>

            <!-- Interactive Measurement Wizard (Collapsible or Shown) -->
            <div id="u-measurement-wizard" class="bg-gradient-to-br from-amber-50/60 via-slate-50 to-orange-50/50 border-2 border-dashed border-amber-300 rounded-3xl p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200/80 pb-3">
                    <div>
                        <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
                            <span>📐 Tailor Measurement Blueprint</span>
                            <span class="text-[10px] bg-amber-200/70 text-amber-900 font-extrabold px-2 py-0.5 rounded-full">Precision Fit</span>
                        </h4>
                        <p class="text-xs text-slate-600 mt-0.5">Enter your exact tape measurements so event planners can custom tailor uniforms.</p>
                    </div>

                    <!-- Unit Switcher: in vs cm -->
                    <div class="inline-flex bg-white p-1 rounded-2xl border border-amber-300 shadow-2xs self-start">
                        <button type="button" onclick="setMeasurementUnit('in')" id="u-unit-btn-in"
                            class="px-3 py-1 rounded-xl text-xs font-black transition-all {{ $uUnit === 'in' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800' }}">
                            in (Inches)
                        </button>
                        <button type="button" onclick="setMeasurementUnit('cm')" id="u-unit-btn-cm"
                            class="px-3 py-1 rounded-xl text-xs font-black transition-all {{ $uUnit === 'cm' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800' }}">
                            cm (Centimeters)
                        </button>
                    </div>
                </div>

                <!-- Diagram + Inputs Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                    <!-- SVG Diagram Visualizer (Trouser, Dress, Shirt) -->
                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 flex flex-col items-center justify-center relative shadow-inner min-h-[220px]">
                        
                        <!-- Trouser SVG Diagram -->
                        <div id="diagram-trouser" class="u-diagram-box {{ in_array($uWearType, ['Trouser']) ? '' : 'hidden' }} flex flex-col items-center">
                            <svg class="w-40 h-48" viewBox="0 0 160 200" fill="none" stroke="currentColor">
                                <path d="M40 20 L120 20 L125 70 L95 190 L80 190 L80 80 L80 80 L80 190 L65 190 L35 70 Z" class="stroke-slate-700" stroke-width="2.5" fill="#f8fafc" />
                                <line x1="30" y1="20" x2="130" y2="20" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="135" y="24" fill="#b45309" font-size="10" font-weight="bold">Waist</text>
                                <line x1="25" y1="20" x2="25" y2="190" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="2" y="110" fill="#b45309" font-size="10" font-weight="bold" transform="rotate(-90 2,110)">Length</text>
                            </svg>
                            <span class="text-[11px] font-bold text-slate-500 mt-2">Trouser Tailoring Lines</span>
                        </div>

                        <!-- Dress SVG Diagram -->
                        <div id="diagram-dress" class="u-diagram-box {{ in_array($uWearType, ['Dress']) ? '' : 'hidden' }} flex flex-col items-center">
                            <svg class="w-40 h-48" viewBox="0 0 160 200" fill="none" stroke="currentColor">
                                <path d="M55 20 L65 40 L40 60 L50 90 L30 190 L130 190 L110 90 L120 60 L95 40 L105 20 Z" class="stroke-slate-700" stroke-width="2.5" fill="#f8fafc" />
                                <line x1="40" y1="65" x2="120" y2="65" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="125" y="68" fill="#b45309" font-size="10" font-weight="bold">Bust</text>
                                <line x1="45" y1="95" x2="115" y2="95" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="120" y="98" fill="#b45309" font-size="10" font-weight="bold">Waist</text>
                                <line x1="20" y1="20" x2="20" y2="190" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="0" y="110" fill="#b45309" font-size="10" font-weight="bold" transform="rotate(-90 0,110)">Length</text>
                            </svg>
                            <span class="text-[11px] font-bold text-slate-500 mt-2">Dress Tailoring Lines</span>
                        </div>

                        <!-- Shirt / Top / Blazer SVG Diagram -->
                        <div id="diagram-shirt" class="u-diagram-box {{ in_array($uWearType, ['T-Shirt', 'Shirt', 'Blazer']) ? '' : 'hidden' }} flex flex-col items-center">
                            <svg class="w-40 h-48" viewBox="0 0 160 200" fill="none" stroke="currentColor">
                                <path d="M60 25 L80 35 L100 25 L140 50 L125 80 L115 70 L115 180 L45 180 L45 70 L35 80 L20 50 Z" class="stroke-slate-700" stroke-width="2.5" fill="#f8fafc" />
                                <line x1="35" y1="90" x2="125" y2="90" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="130" y="94" fill="#b45309" font-size="10" font-weight="bold">Chest</text>
                                <line x1="35" y1="25" x2="35" y2="180" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4" />
                                <text x="12" y="110" fill="#b45309" font-size="10" font-weight="bold" transform="rotate(-90 12,110)">Length</text>
                            </svg>
                            <span class="text-[11px] font-bold text-slate-500 mt-2">Shirt / Top Tailoring Lines</span>
                        </div>
                    </div>

                    <!-- Inputs -->
                    <div class="lg:col-span-7 grid grid-cols-2 gap-4 text-xs font-bold">
                        <div>
                            <label class="block text-slate-700 mb-1">Waist (<span class="u-unit-label">{{ $uUnit }}</span>)</label>
                            <input type="number" name="uniform[waist]" id="u-input-waist" value="{{ $uWaist }}" placeholder="e.g. 30" step="0.5"
                                class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-700 mb-1">Length / Inseam (<span class="u-unit-label">{{ $uUnit }}</span>)</label>
                            <input type="number" name="uniform[length]" id="u-input-length" value="{{ $uLength }}" placeholder="e.g. 32" step="0.5"
                                class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-700 mb-1">Chest / Bust (<span class="u-unit-label">{{ $uUnit }}</span>)</label>
                            <input type="number" name="uniform[chest]" id="u-input-chest" value="{{ $uChest }}" placeholder="e.g. 38" step="0.5"
                                class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block text-slate-700 mb-1">Hips (<span class="u-unit-label">{{ $uUnit }}</span>)</label>
                            <input type="number" name="uniform[hips]" id="u-input-hips" value="{{ $uHips }}" placeholder="e.g. 36" step="0.5"
                                class="w-full bg-white border border-slate-200 rounded-2xl px-4 py-2.5 outline-none focus:border-amber-500">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shoe & Stage Specifications -->
            <div class="bg-slate-50 border border-slate-200 rounded-3xl p-5 space-y-4">
                <h4 class="text-sm font-black text-slate-900">Footwear & Stage Endurance</h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs font-bold">
                    <!-- Shoe Size -->
                    <div>
                        <label class="block text-slate-700 mb-1.5">Shoe Size</label>
                        <select onchange="setUniformField('shoe_size', this.value)"
                            class="w-full bg-white border border-slate-200 rounded-2xl px-3 py-2.5 text-xs font-bold text-slate-800 outline-none focus:border-amber-500">
                            @foreach(['UK 5 / EU 38', 'UK 6 / EU 39', 'UK 7 / EU 40', 'UK 8 / EU 42', 'UK 9 / EU 43', 'UK 10 / EU 44', 'UK 11 / EU 45', 'UK 12 / EU 46'] as $sh)
                                <option value="{{ $sh }}" @selected($uShoe === $sh)>{{ $sh }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Heels Comfort -->
                    <div>
                        <label class="block text-slate-700 mb-1.5">Comfortable in Heels?</label>
                        <div class="flex gap-1.5" id="u-group-heels">
                            @foreach(['Yes', 'No'] as $opt)
                                <button type="button" onclick="setUniformField('heels_comfort', '{{ $opt }}', this)"
                                    class="u-chip-heels flex-1 py-2.5 rounded-2xl text-xs font-bold border transition-all text-center {{ $uHeels === $opt ? 'bg-slate-900 text-amber-400 border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                    {{ $opt }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Shoe Removal -->
                    <div>
                        <label class="block text-slate-700 mb-1.5">Remove Shoes on Site?</label>
                        <div class="flex gap-1.5" id="u-group-shoeremoval">
                            @foreach(['Yes', 'No', 'If asked'] as $opt)
                                <button type="button" onclick="setUniformField('shoe_removal', '{{ $opt }}', this)"
                                    class="u-chip-shoeremoval flex-1 py-2.5 rounded-2xl text-xs font-bold border transition-all text-center {{ $uShoeRemoval === $opt ? 'bg-slate-900 text-amber-400 border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                    {{ $opt }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Standing Duration -->
                    <div>
                        <label class="block text-slate-700 mb-1.5">Standing Endurance</label>
                        <div class="flex gap-1.5" id="u-group-endurance">
                            @foreach(['4-6 hrs', '6+ hrs'] as $opt)
                                <button type="button" onclick="setUniformField('standing_duration', '{{ $opt }}', this)"
                                    class="u-chip-endurance flex-1 py-2.5 rounded-2xl text-xs font-bold border transition-all text-center {{ $uEndurance === $opt ? 'bg-slate-900 text-amber-400 border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                    {{ $opt }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 5 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="showProfileTab('photos', 4)"
                    class="px-5 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-extrabold text-xs transition-all">
                    ← Back: Portfolio
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                        <span>💾</span> <span>Save Attire</span>
                    </button>
                    <button type="button" onclick="saveProfileForm('journey', 6, this)"
                        class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                        <span>Save & Next: MyJourney Blogs</span>
                        <span>→</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 6: MYJOURNEY BLOGS ==================== -->
        @php
            $journeyBlogs = is_array($professional->journey_blogs) ? $professional->journey_blogs : (json_decode($professional->journey_blogs ?? '[]', true) ?: []);
        @endphp
        <div id="tab-view-journey" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <span class="inline-flex bg-amber-50 text-amber-700 text-[10px] font-black tracking-wider uppercase px-2.5 py-1 rounded-full border border-amber-200">MyCV BUILDER</span>
                        <span id="journey-count-badge" class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span id="journey-count-num">{{ count($journeyBlogs) }}</span>/3 Stories (Max 3)
                        </span>
                    </div>
                    <h3 class="text-xl font-black text-slate-900">MyJourney Career Blogs</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Share personal gig debriefs, behind-the-scenes stories, milestones, and learnings with clients (Maximum 3 stories, up to 600 words each).</p>
                </div>
                <button type="button" id="btn-open-journey-modal" onclick="openJourneyBlogModal()"
                    class="self-start sm:self-center px-4 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md transition-all flex items-center gap-1.5">
                    <span>✨</span>
                    <span id="btn-journey-add-label">+ New Blog Story</span>
                </button>
            </div>

            <!-- Hidden input holding JSON of journey_blogs for form submission -->
            <input type="hidden" name="journey_blogs" id="journey-blogs-json-input" value="{{ json_encode($journeyBlogs) }}">

            <!-- Blog Cards Container -->
            <div id="journey-blogs-container" class="space-y-4">
                @forelse($journeyBlogs as $idx => $blog)
                    @php
                        $bGrad = $blog['grad'] ?? 'linear-gradient(135deg, #ff6a1a 0%, #ff3d81 100%)';
                        $bTag = $blog['tag'] ?? 'My Journey';
                        $bStatus = $blog['status'] ?? 'Published';
                        $bDate = $blog['date'] ?? now()->format('d M Y');
                        $bReadTime = $blog['read_time'] ?? '3 min read';
                        $bId = $blog['id'] ?? ('j-' . $idx);
                    @endphp
                    <div class="journey-blog-card bg-slate-50 border border-slate-200 rounded-3xl overflow-hidden transition-all duration-200 hover:border-slate-300" data-blog-id="{{ $bId }}">
                        <div class="p-5 sm:p-6 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-black text-white px-3 py-1 rounded-full shadow-2xs" style="background: {{ $bGrad }};">
                                        {{ $bTag }}
                                    </span>
                                    <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                        {{ $bStatus }}
                                    </span>
                                </div>
                                <span class="text-xs text-slate-400 font-semibold">
                                    {{ $bDate }} • {{ $bReadTime }}
                                </span>
                            </div>

                                                        @if(!empty($blog['image']))
                                <div class="w-full h-36 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 mb-2">
                                    <img src="{{ $blog['image'] }}" alt="{{ $blog['title'] ?? 'Story Photo' }}" class="w-full h-full object-cover">
                                </div>
                            @endif
                            <h4 class="text-base sm:text-lg font-black text-slate-900">{{ $blog['title'] ?? 'Untitled Story' }}</h4>
                            
                            @if(!empty($blog['excerpt']))
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $blog['excerpt'] }}</p>
                            @endif

                            <!-- Expanded Story Body -->
                            <div class="journey-story-content hidden pt-3 mt-3 border-t border-slate-200/80 text-xs text-slate-700 leading-relaxed bg-white rounded-2xl p-4 shadow-inner">
                                {!! nl2br(e($blog['story'] ?? '')) !!}
                            </div>

                            <!-- Card Actions -->
                            <div class="flex items-center gap-2 pt-2">
                                <button type="button" onclick="toggleReadStory('{{ $bId }}', this)"
                                    class="journey-btn-read px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-slate-800 text-xs font-bold transition-all">
                                    Read Story
                                </button>
                                <button type="button" onclick="editJourneyBlog('{{ $bId }}')"
                                    class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition-all">
                                    Edit
                                </button>
                                <button type="button" onclick="deleteJourneyBlog('{{ $bId }}')"
                                    class="px-4 py-2 rounded-xl bg-white border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold transition-all">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div id="journey-empty-state" class="p-8 sm:p-12 text-center bg-slate-50 border-2 border-dashed border-slate-200 rounded-3xl space-y-3">
                        <div class="w-14 h-14 mx-auto rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">
                            📖
                        </div>
                        <h4 class="text-sm font-black text-slate-800">No Career Blogs Yet</h4>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            Share high-impact event experiences, behind-the-scenes lessons, or milestone celebrations to stand out to prospective clients.
                        </p>
                        <button type="button" onclick="openJourneyBlogModal()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-extrabold text-xs shadow-sm transition-all mt-2">
                            <span>✨ Write First Story</span>
                        </button>
                    </div>
                @endforelse
            </div>

            <!-- Tab 6 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="showProfileTab('uniform', 5)"
                    class="px-5 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-extrabold text-xs transition-all">
                    ← Back: MyAttire Wear
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                        <span>💾</span> <span>Save Blogs</span>
                    </button>
                    <button type="button" onclick="saveProfileForm('availability', 7, this)"
                        class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                        <span>Save & Next: Availability</span>
                        <span>→</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 5: LOCATIONS & AVAILABILITY (Renamed) ==================== -->
        <div id="tab-view-availability" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-black text-slate-900">Working Locations & Availability Calendar</h3>
                <p class="text-xs text-slate-500 mt-0.5">Define your primary working city and manage your assignment availability.</p>
            </div>

            <!-- Section 5A: Working Locations -->
            <div class="space-y-4">
                <h4 class="text-xs font-black uppercase text-slate-800">Primary Working Location</h4>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs font-bold">
                    <div>
                        <label class="block text-slate-700 mb-1">Country *</label>
                        <select name="country" id="country-select" onchange="onCountrySelectChange(this.value)" required class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-bold outline-none focus:border-amber-500">
                            <option value="" disabled @selected(!old('country', $professional->country))>Select a country</option>
                            <option value="Kenya" @selected(old('country', $professional->country) == 'Kenya')>Kenya</option>
                            <option value="Uganda" @selected(old('country', $professional->country) == 'Uganda')>Uganda</option>
                            <option value="Tanzania" @selected(old('country', $professional->country) == 'Tanzania')>Tanzania</option>
                            <option value="Rwanda" @selected(old('country', $professional->country) == 'Rwanda')>Rwanda</option>
                            <option value="Burundi" @selected(old('country', $professional->country) == 'Burundi')>Burundi</option>
                            <option value="South Sudan" @selected(old('country', $professional->country) == 'South Sudan')>South Sudan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-slate-700 mb-1">Primary Working City / Town *</label>
                        <select name="city" id="city-select" required class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-bold outline-none focus:border-amber-500">
                            <!-- Populated dynamically via JS -->
                        </select>
                    </div>
                </div>

                <!-- Other towns I can serve -->
                <div>
                    <label class="block text-xs font-extrabold uppercase text-slate-700 mb-1 flex items-center justify-between">
                        <span>Other towns I can serve <span class="text-slate-400 font-normal lowercase">(Select or add towns you can serve)</span></span>
                        <span class="text-[11px] text-amber-700 font-bold" id="other-towns-count">0 selected</span>
                    </label>
                    <div id="other-towns-chips-container" class="flex flex-wrap gap-2 p-3 bg-slate-50 border border-slate-200 rounded-2xl min-h-12 items-center mb-2">
                        <!-- Chips rendered via JS -->
                    </div>
                    <div id="other-towns-hidden-inputs"></div>

                    <!-- Add New Town Input Controls -->
                    <div class="flex items-center gap-2 pt-1">
                        <input type="text" id="custom-town-input" placeholder="Type a new town or city name (e.g. Diani, Nanyuki, Malindi)..."
                            class="flex-1 bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-semibold outline-none focus:border-amber-500 shadow-2xs">
                        <button type="button" onclick="addCustomOtherTown()"
                            class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-amber-400 font-extrabold text-xs rounded-xl shadow-xs shrink-0 flex items-center gap-1.5 transition-all">
                            <span>➕ Add New Town</span>
                        </button>
                    </div>
                </div>

                <div class="p-3 bg-amber-50/80 border border-amber-200 rounded-xl text-xs text-amber-900 font-semibold">
                    💬 Note: "Travel and accommodation requirements will be agreed in your quotation."
                </div>
            </div>

            <!-- Section 5B: Calendar & Availability Rules -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <h4 class="text-xs font-black uppercase text-slate-800">Availability Calendar</h4>
                    <span class="text-xs font-extrabold text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full">
                        📅 {{ now()->format('F Y') }}
                    </span>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    "You are available by default. Select dates when you cannot work. Confirmed AfriCrew bookings will block the relevant dates automatically. Past dates and today's dates within 6 hours lead time are inactive."
                </p>

                <!-- Legend -->
                <div class="flex items-center gap-4 text-xs font-bold">
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Available</div>
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-500"></span> Unavailable (Blocked)</div>
                    <div class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-slate-300"></span> Inactive / Past / &lt; 6h</div>
                </div>

                <!-- Calendar Actions -->
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="blockSelectedDates()" class="px-3.5 py-2 bg-rose-600 text-white font-bold text-xs rounded-xl shadow-sm">
                        Block Dates
                    </button>
                    <button type="button" onclick="setWeeklyAvailability()" class="px-3.5 py-2 bg-slate-900 text-amber-400 font-bold text-xs rounded-xl shadow-sm">
                        Set Weekly Availability
                    </button>
                    <button type="button" onclick="resetManualAvailability()" class="px-3.5 py-2 bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs rounded-xl">
                        Reset Manual Availability
                    </button>
                </div>

                <!-- Month Grid Display with Visible Date Numbers -->
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                    <div class="flex items-center justify-between text-xs font-black text-slate-900">
                        <span>{{ strtoupper(now()->format('F Y')) }}</span>
                        <span>Kenya GMT+3</span>
                    </div>
                    <div class="grid grid-cols-7 gap-1.5 text-center text-xs">
                        <div class="font-extrabold text-slate-400 py-1">Mon</div>
                        <div class="font-extrabold text-slate-400 py-1">Tue</div>
                        <div class="font-extrabold text-slate-400 py-1">Wed</div>
                        <div class="font-extrabold text-slate-400 py-1">Thu</div>
                        <div class="font-extrabold text-slate-400 py-1">Fri</div>
                        <div class="font-extrabold text-slate-400 py-1">Sat</div>
                        <div class="font-extrabold text-slate-400 py-1">Sun</div>

                        @php
                            $now = \Carbon\Carbon::now();
                            $daysInMonth = $now->daysInMonth;
                            $currentDay = $now->day;
                            $currentHour = $now->hour;
                            // 6-hour lead time requirement: if current hour + 6 >= 24, today is also inactive
                            $isTodayInactive = ($currentHour + 6 >= 24);
                        @endphp

                        @for($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $isPastOrInactive = ($day < $currentDay) || ($day == $currentDay && $isTodayInactive);
                            @endphp
                            @if($isPastOrInactive)
                                <button type="button" disabled title="Past Date / < 6 Hours Lead Time (Inactive)"
                                    class="h-10 rounded-xl font-bold text-xs flex items-center justify-center bg-slate-200 text-slate-400 border border-slate-200 cursor-not-allowed opacity-50 select-none">
                                    {{ $day }}
                                </button>
                            @else
                                <button type="button" onclick="toggleDateCell(this, {{ $day }})"
                                    class="h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all bg-emerald-500 text-white shadow-xs">
                                    {{ $day }}
                                </button>
                            @endif
                        @endfor
                    </div>

                    <button type="button" id="add-expertise-btn" onclick="addExpertiseRow()"
                        class="w-full mt-3 py-3 px-4 bg-slate-50 hover:bg-slate-100 border-2 border-dashed border-slate-200 hover:border-slate-400 rounded-2xl text-slate-700 hover:text-slate-950 font-extrabold text-xs transition-all flex items-center justify-center gap-2 group cursor-pointer shadow-2xs">
                        <span class="w-5 h-5 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-black group-hover:scale-110 transition-transform">+</span>
                        <span>Add More Expertise (Max 3)</span>
                    </button>
                </div>

                <!-- Types of assignments I accept -->
                <div class="pt-3">
                    <label class="block text-xs font-extrabold uppercase text-slate-700 mb-2">
                        Types of assignments I accept
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-bold">
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="assignment_types[]" value="Half Day" class="w-4 h-4 text-amber-500 rounded">
                            <span>Half Day Shifts</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="assignment_types[]" value="Full Day" class="w-4 h-4 text-amber-500 rounded">
                            <span>Full Day Shifts</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="assignment_types[]" value="Multi-Day" class="w-4 h-4 text-amber-500 rounded">
                            <span>Multi-Day Events</span>
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                            <input type="checkbox" name="assignment_types[]" value="Night Shift" class="w-4 h-4 text-amber-500 rounded">
                            <span>Night Shifts</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Tab 7 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span> <span>Save Availability</span>
                </button>
                <button type="button" onclick="saveProfileForm('charges', 8, this)"
                    class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <span>Save & Next: Service Rates</span>
                    <span>→</span>
                </button>
            </div>
        </div>

        <!-- ==================== TAB 6: SERVICE RATES (Renamed from Labour Charges) ==================== -->
        <div id="tab-view-charges" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <h3 class="text-lg font-black text-slate-900">How much would you like to charge for your services?</h3>
                <p class="text-xs text-slate-500 mt-0.5">Specify your quotation reference rates and day fee structure.</p>
            </div>

            <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl text-xs text-amber-900 leading-relaxed font-semibold">
                💬 "These rates help you prepare quotations. Your final price depends on the event requirements and the quotation agreed with the client."
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs font-bold">
                <!-- Platform Service Fee (Non-editable) -->
                <div>
                    <label class="block text-slate-700 mb-1 flex items-center justify-between">
                        <span>Platform Service Fee</span>
                        <span class="text-[10px] bg-slate-200 text-slate-700 font-extrabold px-2 py-0.5 rounded-md">Fixed Platform Standard</span>
                    </label>
                    <input type="text" value="15% (Fixed Platform Standard - Included)" disabled readonly
                        class="w-full bg-slate-100 border border-slate-200/90 rounded-2xl px-4 py-3 text-xs font-black text-slate-600 cursor-not-allowed select-none">
                    <p class="text-[11px] text-slate-500 font-medium mt-1">Platform Service Fee is fixed at 15% for all standard bookings and is non-editable.</p>
                </div>
                <!-- Currency -->
                <div>
                    <label class="block text-slate-700 mb-1">Currency *</label>
                    <select name="currency" required class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-bold outline-none focus:border-amber-500">
                        <option value="KES" @selected(old('currency', $professional->currency) == 'KES')>KES (Kenyan Shilling)</option>
                        <option value="USD" @selected(old('currency', $professional->currency) == 'USD')>USD (US Dollar)</option>
                        <option value="UGX" @selected(old('currency', $professional->currency) == 'UGX')>UGX (Uganda Shilling)</option>
                        <option value="TZS" @selected(old('currency', $professional->currency) == 'TZS')>TZS (Tanzanian Shilling)</option>
                        <option value="RWF" @selected(old('currency', $professional->currency) == 'RWF')>RWF (Rwandan Franc)</option>
                    </select>
                </div>

                <!-- Usual Daily Rate -->
                <div>
                    <label class="block text-slate-700 mb-1">Usual Daily Rate *</label>
                    <input type="number" name="full_day_rate" value="{{ old('full_day_rate', $professional->full_day_rate ?: ($professional->one_day_rate ?: 5000)) }}" min="0" max="500000" step="100" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold outline-none focus:border-amber-500">
                </div>

                <!-- Working Hours Included -->
                <div>
                    <label class="block text-slate-700 mb-1">Working Hours Included in Rate *</label>
                    <input type="number" name="working_hours" value="{{ old('working_hours', $professional->working_hours ?: 8) }}" min="1" max="24" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold outline-none focus:border-amber-500">
                </div>

                <!-- Rehearsal Charges Option -->
                <div>
                    <label class="block text-slate-700 mb-1">Rehearsal Charges *</label>
                    <select name="rehearsal_option" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-slate-900 font-bold outline-none focus:border-amber-500">
                        <option value="included" @selected(old('rehearsal_option', $professional->rehearsal_option) == 'included')>Included in my daily fee</option>
                        <option value="yes" @selected(old('rehearsal_option', $professional->rehearsal_option) == 'yes')>Yes (Separate rehearsal day rate)</option>
                        <option value="not_applicable" @selected(old('rehearsal_option', $professional->rehearsal_option) == 'not_applicable')>Not applicable</option>
                    </select>
                </div>

                <!-- Rehearsal Day Rate -->
                <div>
                    <label class="block text-slate-700 mb-1">Rehearsal Day Rate (When Applicable)</label>
                    <input type="number" name="rehearsal_rate" value="{{ old('rehearsal_rate', $professional->rehearsal_rate ?: 2500) }}" min="0" max="100000" step="100"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-xs font-bold outline-none focus:border-amber-500">
                </div>

                <!-- Multi-Day Discount Toggle & Percent -->
                <div class="space-y-2">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                        <input type="checkbox" name="has_multi_day_discount" value="1" @checked(old('has_multi_day_discount', $professional->has_multi_day_discount))
                            class="w-4 h-4 text-amber-500 rounded focus:ring-amber-400">
                        <span>Offer Multi-Day Event Discount</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="multi_day_discount_pct" value="{{ old('multi_day_discount_pct', $professional->multi_day_discount_pct ?: 10) }}" min="0" max="100" placeholder="Discount %" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <input type="number" name="multi_day_min_days" value="{{ old('multi_day_min_days', $professional->multi_day_min_days ?: 3) }}" min="2" max="30" placeholder="Min Days" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>
            </div>

            <!-- Tab 8 Next Action Button -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                <button type="button" onclick="saveProfileForm(null, null, this)" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl transition-all flex items-center gap-2 cursor-pointer">
                    <span>💾</span> <span>Save Rates</span>
                </button>
                <button type="button" onclick="saveProfileForm('review-submit', 9, this)"
                    class="px-6 py-3 bg-slate-900 hover:bg-slate-800 text-amber-400 font-black text-xs rounded-2xl shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <span>Save & Next: Review & Submit</span>
                    <span>→</span>
                </button>
            </div>
        </div>

                <!-- ==================== TAB 9: REVIEW MYCV (Meta AI 4-Card Overview) ==================== -->
        <div id="tab-view-review-submit" class="tab-view-content hidden bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">

            <div class="border-b border-slate-100 pb-4">
                <span class="inline-flex bg-amber-50 text-amber-700 text-[10px] font-black tracking-wider uppercase px-2.5 py-1 rounded-full border border-amber-200 mb-1.5">MyCV BUILDER</span>
                <h3 class="text-xl font-black text-slate-900">Review MyCV</h3>
                <p class="text-xs text-slate-500 mt-0.5">This is how clients see you. Check each section once, then submit your profile for verified status.</p>
            </div>

            <!-- Meta AI 4-Card Overview Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Card 1: Personal Information -->
                <div class="border border-slate-200 bg-slate-50/60 rounded-3xl p-5 space-y-3 relative hover:border-slate-300 transition-all">
                    <div class="flex items-center justify-between">
                        <h4 class="font-black text-sm text-slate-900 flex items-center gap-1.5">
                            <span>👤</span> <span>Personal Information</span>
                        </h4>
                        <button type="button" onclick="showProfileTab('personal', 1)" class="text-xs font-extrabold text-amber-600 hover:text-amber-700 hover:underline">
                            Edit
                        </button>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-800">{{ $professional->full_name }} <span class="text-slate-400 font-semibold">• @{{ $professional->username }}</span></p>
                        <p class="text-[11px] text-slate-500 mt-1">{{ $professional->category }} • {{ $professional->city ?: 'City' }}, {{ $professional->country ?: 'Country' }}</p>
                        <p class="text-[11px] text-slate-500">{{ $professional->email }} • {{ $professional->phone }}</p>
                    </div>
                </div>

                <!-- Card 2: About You -->
                <div class="border border-slate-200 bg-slate-50/60 rounded-3xl p-5 space-y-3 relative hover:border-slate-300 transition-all">
                    <div class="flex items-center justify-between">
                        <h4 class="font-black text-sm text-slate-900 flex items-center gap-1.5">
                            <span>📝</span> <span>About You</span>
                        </h4>
                        <button type="button" onclick="showProfileTab('bio', 2)" class="text-xs font-extrabold text-amber-600 hover:text-amber-700 hover:underline">
                            Edit
                        </button>
                    </div>
                    <div>
                        <p class="text-xs text-slate-600 line-clamp-3 leading-relaxed">
                            {{ $professional->about ?: 'No personal bio added yet. Add your story in the About You tab.' }}
                        </p>
                        @if($professional->skills)
                            <div class="flex flex-wrap gap-1 mt-2.5">
                                @foreach(explode(',', $professional->skills) as $sk)
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700">{{ trim($sk) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Card 3: Qualifications & Experience -->
                <div class="border border-slate-200 bg-slate-50/60 rounded-3xl p-5 space-y-3 relative hover:border-slate-300 transition-all">
                    <div class="flex items-center justify-between">
                        <h4 class="font-black text-sm text-slate-900 flex items-center gap-1.5">
                            <span>💼</span> <span>Qualifications & Experience</span>
                        </h4>
                        <button type="button" onclick="showProfileTab('experience', 3)" class="text-xs font-extrabold text-amber-600 hover:text-amber-700 hover:underline">
                            Edit
                        </button>
                    </div>
                    @php
                        $eduList = is_array($professional->education) ? $professional->education : (json_decode($professional->education ?? '[]', true) ?: []);
                        $expList = is_array($professional->experience_records) ? $professional->experience_records : (json_decode($professional->experience_records ?? '[]', true) ?: []);
                    @endphp
                    <div class="text-xs text-slate-700 space-y-1">
                        @if(!empty($eduList))
                            <p class="font-bold text-slate-800">{{ $eduList[0]['degree'] ?? ($eduList[0]['qualification'] ?? 'Education') }} — <span class="text-slate-500 font-normal">{{ $eduList[0]['institution'] ?? '' }}</span></p>
                        @else
                            <p class="text-slate-400 italic">No formal education record added.</p>
                        @endif
                        @if(!empty($expList))
                            <p class="text-slate-600">{{ $expList[0]['employer'] ?? ($expList[0]['company'] ?? 'Gig Experience') }} • <span class="font-medium text-slate-500">{{ $expList[0]['role'] ?? '' }}</span></p>
                        @else
                            <p class="text-slate-400 italic">No gig experience records listed.</p>
                        @endif
                    </div>
                </div>

                <!-- Card 4: Portfolio, MyAttire & Journey -->
                <div class="border border-slate-200 bg-slate-50/60 rounded-3xl p-5 space-y-3 relative hover:border-slate-300 transition-all">
                    <div class="flex items-center justify-between">
                        <h4 class="font-black text-sm text-slate-900 flex items-center gap-1.5">
                            <span>🖼️</span> <span>Portfolio, Attire & Blogs</span>
                        </h4>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="showProfileTab('photos', 4)" class="text-xs font-extrabold text-amber-600 hover:text-amber-700 hover:underline">Photos</button>
                            <span class="text-slate-300">•</span>
                            <button type="button" onclick="showProfileTab('uniform', 5)" class="text-xs font-extrabold text-amber-600 hover:text-amber-700 hover:underline">Attire</button>
                            <span class="text-slate-300">•</span>
                            <button type="button" onclick="showProfileTab('journey', 6)" class="text-xs font-extrabold text-amber-600 hover:text-amber-700 hover:underline">Blogs</button>
                        </div>
                    </div>
                    @php
                        $photoCount = count(is_array($professional->gallery_photos) ? $professional->gallery_photos : (json_decode($professional->gallery_photos ?? '[]', true) ?: []));
                        $blogCount = count($journeyBlogs);
                    @endphp
                    <div>
                        <p class="text-xs font-bold text-slate-800">{{ $photoCount }} portfolio photos • {{ $blogCount }} career stories</p>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Attire: {{ $uWearType }} Size {{ $uSize }} ({{ $uSizeSys }}) • Shoe {{ $uShoe }} • {{ $uHeight }}, {{ $uBuild }}
                        </p>
                    </div>
                </div>

            </div>

            <!-- Public CV Preview Banner -->
            <div class="p-4 sm:p-5 bg-gradient-to-r from-amber-50 via-orange-50 to-amber-100/50 border border-amber-200 rounded-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500 text-slate-950 font-black text-base flex items-center justify-center shrink-0 shadow-sm">
                        🌐
                    </div>
                    <div>
                        <h4 class="text-xs font-black text-slate-900">Client-Facing Digital CV Link</h4>
                        <p class="text-[11px] text-amber-900 font-bold">africrew.com/{{ $professional->username }}</p>
                    </div>
                </div>
                <a href="{{ route('crew.show', $professional->username) }}" target="_blank"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl bg-white border border-amber-300 hover:bg-amber-50 text-amber-900 font-extrabold text-xs shadow-2xs transition-all self-start sm:self-center">
                    <span>Preview Public CV</span>
                    <span>↗</span>
                </a>
            </div>

            <!-- Profile Submission CTA -->
            <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2 text-xs font-extrabold">
                    @if($professional->is_verified)
                        <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                        <span class="text-emerald-700">Verified AfriCrew Professional</span>
                    @elseif($professional->status === 'under_review')
                        <span class="w-3 h-3 rounded-full bg-amber-500 animate-pulse"></span>
                        <span class="text-amber-800">Profile Currently Under Review by Administrators</span>
                    @else
                        <span class="w-3 h-3 rounded-full bg-slate-400"></span>
                        <span class="text-slate-600">Draft Profile — Ready for Review Submission</span>
                    @endif
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto flex-wrap sm:flex-nowrap">
                    <button type="button" onclick="saveProfileForm(null, null, this)"
                        class="w-full sm:w-auto px-6 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-900 font-black text-xs rounded-2xl transition-all flex items-center justify-center gap-2 cursor-pointer border border-slate-200">
                        <span>💾</span>
                        <span>Save Profile Changes</span>
                    </button>
                    <button type="submit" id="submit-review-button" name="action" value="submit_for_review"
                        class="w-full sm:w-auto px-8 py-3.5 bg-gradient-to-r from-slate-900 to-black hover:from-slate-800 hover:to-slate-950 text-amber-400 font-black text-xs rounded-2xl shadow-xl transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <span>🚀</span>
                        <span>Submit Profile for Review</span>
                    </button>
                </div>
            </div>

        </div>

        <!-- ==================== JOURNEY BLOG MODAL ==================== -->
        <div id="modal-journey-blog" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl p-6 sm:p-8 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 id="journey-modal-title" class="text-lg font-black text-slate-900">New Blog Story</h3>
                    <button type="button" onclick="closeJourneyBlogModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold flex items-center justify-center">&times;</button>
                </div>

                <input type="hidden" id="j-edit-id" value="">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Story Title *</label>
                    <input type="text" id="j-input-title" placeholder="e.g. Backstage at the Afrobeat Festival 2026"
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold outline-none focus:border-amber-500 focus:bg-white">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category Tag</label>
                        <select id="j-input-tag" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold outline-none focus:border-amber-500 focus:bg-white">
                            <option value="Behind The Scenes">Behind The Scenes</option>
                            <option value="My Journey">My Journey</option>
                            <option value="Gig Debrief">Gig Debrief</option>
                            <option value="Milestone">Milestone</option>
                            <option value="Learnings & Tips">Learnings & Tips</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Estimated Read Time</label>
                        <input type="text" id="j-input-readtime" value="3 min read"
                            class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold outline-none focus:border-amber-500 focus:bg-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Short Excerpt (1-2 sentences)</label>
                    <input type="text" id="j-input-excerpt" placeholder="A quick teaser for clients browsing your profile..."
                        class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2 text-xs outline-none focus:border-amber-500 focus:bg-white">
                </div>

                <!-- Story Feature Photo (1 Photo) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                        <span>Story Feature Photo (1 Photo)</span>
                        <span class="text-[10px] text-slate-400 font-normal">Optional cover image for CV</span>
                    </label>
                    <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-2xl">
                        <div id="j-photo-preview-wrap" class="w-16 h-16 rounded-xl border border-slate-200 bg-white flex items-center justify-center overflow-hidden shrink-0 shadow-2xs">
                            <img id="j-photo-preview" src="" alt="Story photo" class="hidden w-full h-full object-cover">
                            <span id="j-photo-placeholder" class="text-2xl text-slate-400">📸</span>
                        </div>
                        <div class="flex-1 min-w-0 space-y-1">
                            <input type="file" id="j-input-photo-file" accept="image/*" onchange="handleJourneyPhotoSelect(this)" class="hidden">
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="document.getElementById('j-input-photo-file').click()"
                                    class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-extrabold text-xs shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                                    <span>📷</span>
                                    <span id="j-photo-btn-text">Upload Story Photo</span>
                                </button>
                                <button type="button" id="j-photo-remove-btn" onclick="removeJourneyPhoto()"
                                    class="hidden px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-xs border border-rose-200 transition-all cursor-pointer">
                                    Remove
                                </button>
                            </div>
                            <p class="text-[10px] text-slate-400 m-0">Recommended: JPG, PNG, WEBP (landscape 16:9 looks best on your public CV).</p>
                        </div>
                    </div>
                    <input type="hidden" id="j-input-photo-data" value="">
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold text-slate-700">
                            Full Story Article * <span class="text-slate-400 font-normal">(Max 600 words)</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <span id="j-read-time-pill" class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                ⏱️ <span id="j-read-time-calc">1 min read</span>
                            </span>
                            <span id="j-word-counter-pill" class="inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 transition-colors">
                                📝 <span id="j-word-count-num">0</span> / 600 words
                            </span>
                        </div>
                    </div>

                    <!-- Sleek Word Look Editor Box -->
                    <div class="relative rounded-2xl border border-slate-200 bg-white focus-within:border-amber-500 focus-within:ring-2 focus-within:ring-amber-500/20 transition-all shadow-inner overflow-hidden">
                        <!-- Word Look Header Bar -->
                        <div class="flex items-center justify-between px-3.5 py-2 border-b border-slate-100 bg-slate-50/90 text-[11px] text-slate-500 font-semibold select-none">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">Word Count Progress:</span>
                                <div class="w-24 sm:w-36 h-2 bg-slate-200 rounded-full overflow-hidden">
                                    <div id="j-word-progress-bar" class="h-full bg-emerald-500 rounded-full transition-all duration-150" style="width: 0%;"></div>
                                </div>
                            </div>
                            <div id="j-word-status-text" class="text-[11px] font-bold text-slate-400">
                                600 words left
                            </div>
                        </div>

                        <!-- Textarea -->
                        <textarea id="j-input-story" rows="8" oninput="handleStoryInputWordCount()"
                            placeholder="Share the background, behind-the-scenes moments, client challenges faced, how you overcame them, key milestones, and what you learned..."
                            class="w-full bg-white p-4 text-xs sm:text-[13px] leading-relaxed text-slate-800 placeholder-slate-400 outline-none resize-y border-0 focus:ring-0"></textarea>
                    </div>

                    <!-- Warning banner if word limit reached or exceeded -->
                    <div id="j-word-limit-warning" class="hidden text-[11px] font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl px-3 py-1.5 flex items-center justify-between">
                        <span>⚠️ Maximum 600 words reached. Extra words will prevent saving this story.</span>
                        <span class="text-rose-700 font-black">Limit: 600</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeJourneyBlogModal()"
                        class="px-5 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-extrabold text-xs transition-all">
                        Cancel
                    </button>
                    <button type="button" onclick="saveJourneyBlogFromModal()"
                        class="px-6 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-md transition-all">
                        Save Story
                    </button>
                </div>
            </div>
        </div>

    </form>
</div>

<!-- Suggest a Skill Modal -->
<div id="suggest-skill-modal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4">
        <h3 class="text-base font-black text-slate-900">Suggest a Skill for Admin Review</h3>
        <p class="text-xs text-slate-500">If a key skill for your category is missing, submit it below for administrator approval.</p>
        
        <input type="text" id="suggest-skill-input" placeholder="e.g. Dante Audio Networking" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs outline-none focus:border-amber-500">

        <div class="flex justify-end gap-2 text-xs">
            <button type="button" onclick="closeSuggestSkillModal()" class="px-4 py-2 bg-slate-100 text-slate-700 font-bold rounded-xl">Cancel</button>
            <button type="button" onclick="submitSuggestedSkill()" class="px-4 py-2 bg-slate-900 text-amber-400 font-bold rounded-xl">Submit Skill</button>
        </div>
    </div>
</div>

<!-- Photo Action Sheet Modal (View Photo & Upload Photo Options) -->
<div id="photo-action-modal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs hidden items-center justify-center p-4 transition-all duration-200" onclick="closePhotoActionModal(event)">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-100 transform transition-all space-y-5 animate-in fade-in zoom-in-95" onclick="event.stopPropagation()">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div id="photo-action-icon-badge" class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg font-black shadow-xs">
                    🖼️
                </div>
                <div>
                    <h3 id="photo-action-title" class="text-base font-black text-slate-950 leading-tight">Cover Photo</h3>
                    <p id="photo-action-subtitle" class="text-xs text-slate-500 font-medium">Choose an action below</p>
                </div>
            </div>
            <button type="button" onclick="closePhotoActionModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center font-bold text-sm transition-colors cursor-pointer" title="Close">
                ✕
            </button>
        </div>

        <!-- Thumbnail Preview inside Modal -->
        <div id="photo-action-preview-box" class="w-full h-32 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200/80 relative flex items-center justify-center shadow-inner">
            <img id="photo-action-preview-img" src="" alt="Photo Preview" class="w-full h-full object-cover">
            <div id="photo-action-placeholder-view" class="hidden flex-col items-center justify-center p-4 text-center">
                <span class="text-3xl mb-1">👤</span>
                <span class="text-xs font-bold text-slate-600">No custom photo uploaded yet</span>
            </div>
        </div>

        <!-- Action Options -->
        <div class="space-y-2.5">
            <!-- View Photo Button -->
            <button type="button" id="btn-view-photo-action" onclick="viewPhotoFromActionModal()" class="w-full flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 hover:bg-amber-50/70 border border-slate-200/90 hover:border-amber-300 transition-all text-left group cursor-pointer">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-700 group-hover:bg-amber-500 group-hover:text-slate-950 group-hover:border-amber-400 transition-colors shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </div>
                    <div>
                        <div id="view-photo-action-label" class="text-xs font-black text-slate-900 group-hover:text-amber-800 transition-colors">View Photo</div>
                        <div class="text-[10px] text-slate-500">Open full size high-resolution image</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-slate-400 group-hover:text-slate-700 transition-colors">→</span>
            </button>

            <!-- Upload Photo Button -->
            <button type="button" onclick="triggerUploadFromActionModal()" class="w-full flex items-center justify-between p-3.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black transition-all shadow-md shadow-amber-500/20 text-left hover:scale-[1.01] active:scale-[0.99] cursor-pointer">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-950 text-amber-400 flex items-center justify-center shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    </div>
                    <div>
                        <div id="upload-photo-action-label" class="text-xs font-black text-slate-950">Upload New Photo</div>
                        <div class="text-[10px] text-slate-900/80 font-medium">Select a new image from device (max 15MB)</div>
                    </div>
                </div>
                <span class="text-xs font-black">⬆</span>
            </button>
        </div>

        <button type="button" onclick="closePhotoActionModal()" class="w-full py-2.5 text-center text-xs font-bold text-slate-500 hover:text-slate-800 transition-colors cursor-pointer">
            Cancel
        </button>
    </div>
</div>

<!-- Photo Lightbox Viewer Modal -->
<div id="photo-lightbox-modal" class="fixed inset-0 z-[100] bg-black/95 backdrop-blur-md hidden flex flex-col justify-between p-4 sm:p-6 transition-all duration-200" onclick="closePhotoLightbox(event)">
    <!-- Lightbox Top Bar -->
    <div class="w-full max-w-6xl mx-auto flex items-center justify-between gap-4 text-white pb-3 z-10" onclick="event.stopPropagation()">
        <div class="flex items-center gap-3 min-w-0">
            <span id="lightbox-badge-icon" class="w-9 h-9 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center text-base shrink-0">
                🖼️
            </span>
            <div class="min-w-0">
                <h3 id="lightbox-title" class="text-sm sm:text-base font-black truncate text-white">Cover Photo</h3>
                <p id="lightbox-subtitle" class="text-[11px] text-slate-400 truncate">{{ $formattedFullName }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <!-- Upload / Change Photo inside Lightbox -->
            <button type="button" onclick="triggerUploadFromLightbox()" class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs transition-all flex items-center gap-1.5 shadow-md cursor-pointer hover:scale-105 active:scale-95">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <span>Upload New</span>
            </button>

            <!-- Open In New Tab -->
            <a id="lightbox-open-link" href="#" target="_blank" rel="noopener noreferrer" class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition-all text-xs border border-white/10" title="Open Full Size in New Tab">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>

            <!-- Close Button -->
            <button type="button" onclick="closePhotoLightbox()" class="p-2 rounded-xl bg-white/10 hover:bg-rose-500 text-white transition-all border border-white/10 cursor-pointer" title="Close (ESC)">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>

    <!-- Lightbox Main Image Area -->
    <div class="flex-1 w-full max-w-6xl mx-auto flex items-center justify-center p-2 sm:p-4 min-h-0" onclick="event.stopPropagation()">
        <!-- Standard Image Preview -->
        <img id="lightbox-img" src="" alt="Full Photo Preview" class="max-h-[78vh] max-w-[94vw] object-contain rounded-2xl shadow-2xl border border-white/10 ring-1 ring-white/15 transition-transform duration-300">

        <!-- Gradient Cover Canvas (if user is using a gradient theme) -->
        <div id="lightbox-gradient-view" class="hidden w-full max-w-3xl h-64 sm:h-80 rounded-3xl shadow-2xl border border-white/20 flex flex-col items-center justify-center p-6 text-center text-white space-y-3">
            <span class="text-4xl">🎨</span>
            <h4 class="text-lg font-black">Custom Gradient Theme Active</h4>
            <p class="text-xs text-white/80 max-w-md">You are currently using an AfriCrew gradient theme for your banner. Click "Upload New" above to set a custom photo cover instead.</p>
        </div>

        <!-- Placeholder Avatar Canvas (if no avatar photo uploaded yet) -->
        <div id="lightbox-placeholder-view" class="hidden flex-col items-center justify-center p-8 text-center text-white space-y-4">
            <div id="lightbox-placeholder-circle" class="w-32 h-32 rounded-full border-4 border-amber-400 bg-gradient-to-br from-amber-400 to-amber-600 text-slate-950 font-black text-5xl flex items-center justify-center shadow-2xl">
                C
            </div>
            <div class="space-y-1">
                <h4 class="text-lg font-black">No Profile Photo Uploaded</h4>
                <p class="text-xs text-slate-400 max-w-xs">Upload a professional headshot to unlock higher profile completion and more client shift bookings.</p>
            </div>
            <button type="button" onclick="triggerUploadFromLightbox()" class="px-5 py-2.5 rounded-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs transition-all shadow-lg flex items-center gap-2 cursor-pointer">
                <span>📷 Upload Profile Photo Now</span>
            </button>
        </div>
    </div>

    <!-- Lightbox Bottom Bar -->
    <div class="w-full text-center py-2 text-slate-400 text-xs font-semibold select-none">
        Click anywhere outside or press <kbd class="px-1.5 py-0.5 rounded bg-white/10 text-white font-mono text-[10px]">ESC</kbd> to close
    </div>
</div>

<script>
    const citiesData = {
        'Kenya': ['Nairobi', 'Mombasa', 'Kisumu', 'Nakuru', 'Eldoret', 'Thika', 'Ruiru', 'Naivasha', 'Nyeri', 'Nanyuki', 'Malindi', 'Diani Beach', 'Machakos', 'Meru', 'Kakamega', 'Kitale', 'Garissa', 'Kericho', 'Embu', 'Isiolo', 'Ukunda', 'Lamu', 'Narok', 'Kilifi', 'Voi', 'Kisii'],
        'Uganda': ['Kampala', 'Entebbe', 'Jinja', 'Mbarara', 'Gulu', 'Mbale', 'Fort Portal', 'Kasese', 'Masaka', 'Lira'],
        'Tanzania': ['Dar es Salaam', 'Arusha', 'Dodoma', 'Mwanza', 'Moshi', 'Zanzibar City', 'Tanga', 'Morogoro', 'Mbeya', 'Stone Town'],
        'Rwanda': ['Kigali', 'Musanze', 'Rubavu (Gisenyi)', 'Huye (Butare)', 'Rusizi', 'Rwamagana'],
        'Burundi': ['Bujumbura', 'Gitega', 'Ngozi', 'Rumonge'],
        'South Sudan': ['Juba', 'Wau', 'Malakal', 'Yei', 'Torit']
    };

    let selectedOtherCities = @json(is_array($professional->other_cities) ? array_values($professional->other_cities) : []);

    document.addEventListener('DOMContentLoaded', () => {
        onCountrySelectChange(@json(old('country', $professional->country)));

        // Restore active tab if specified in URL query or session input
        const urlParams = new URLSearchParams(window.location.search);
        const tabFromUrl = urlParams.get('active_tab');
        const tabFromInput = document.getElementById('active-tab-input')?.value;
        const targetTab = tabFromUrl || (tabFromInput && tabFromInput !== 'personal' ? tabFromInput : null);
        if (targetTab) {
            showProfileTab(targetTab);
        }
    });

    function onCountrySelectChange(country) {
        const citySelect = document.getElementById('city-select');
        if (!citySelect) return;
        
        const towns = citiesData[country] || [];
        const currentCity = "{{ old('city', $professional->city) }}";

        if (!country) {
            citySelect.innerHTML = '<option value="" selected disabled>Select a country first</option>';
            renderOtherTownsChips(country);
            return;
        }

        let optionsHtml = towns.map(t => `<option value="${t}" ${t === currentCity ? 'selected' : ''}>${t}</option>`).join('');
        if (currentCity && !towns.includes(currentCity)) {
            optionsHtml = `<option value="${currentCity}" selected>${currentCity}</option>` + optionsHtml;
        }

        citySelect.innerHTML = optionsHtml;
        renderOtherTownsChips(country);
    }

    function renderOtherTownsChips(country) {
        const container = document.getElementById('other-towns-chips-container');
        const hiddenContainer = document.getElementById('other-towns-hidden-inputs');
        const countBadge = document.getElementById('other-towns-count');
        if (!container) return;

        const predefinedTowns = citiesData[country] || [];
        const allTowns = Array.from(new Set([...predefinedTowns, ...selectedOtherCities]));

        container.innerHTML = allTowns.map(t => {
            const isSelected = selectedOtherCities.includes(t);
            return `
                <button type="button" onclick="toggleOtherTown('${t}')" class="px-3 py-1 rounded-full text-xs font-bold border transition-all ${isSelected ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'}">
                    ${isSelected ? '✓ ' : '+ '}${t}
                </button>
            `;
        }).join('');

        if (hiddenContainer) {
            hiddenContainer.innerHTML = selectedOtherCities.map(t => `<input type="hidden" name="other_cities[]" value="${t}">`).join('');
        }

        if (countBadge) {
            countBadge.textContent = `${selectedOtherCities.length} selected`;
        }
    }

    function toggleOtherTown(town) {
        if (selectedOtherCities.includes(town)) {
            selectedOtherCities = selectedOtherCities.filter(t => t !== town);
        } else {
            selectedOtherCities.push(town);
        }
        renderOtherTownsChips(document.getElementById('country-select').value);
    }

    function addCustomOtherTown() {
        const input = document.getElementById('custom-town-input');
        if (!input) return;
        const newTown = input.value.trim();
        if (!newTown) return;

        if (!selectedOtherCities.includes(newTown)) {
            selectedOtherCities.push(newTown);
        }
        input.value = '';
        renderOtherTownsChips(document.getElementById('country-select').value);
    }

    function checkAgeEligibility(val) {
        const badge = document.getElementById('dob-eligibility-badge');
        if (val) {
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    function saveProfileForm(nextTab = null, nextTabIndex = null, btn = null) {
        const form = document.getElementById('profile-main-form');
        if (!form) return;

        const indicator = document.getElementById('autosave-indicator');
        const headerBtn = document.getElementById('header-save-btn');
        const headerText = document.getElementById('header-save-text');

        if (indicator) indicator.textContent = 'Saving...';
        if (headerText) headerText.textContent = 'Saving...';
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75');
        }

        const formData = new FormData(form);
        if (nextTab) {
            formData.set('active_tab', nextTab);
        }

        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = tokenMeta ? tokenMeta.getAttribute('content') : (form.querySelector('input[name="_token"]') ? form.querySelector('input[name="_token"]').value : '');

        fetch(form.getAttribute('action'), {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: formData
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                let errorMsg = data.message || 'Validation error while saving profile.';
                if (data.errors) {
                    const firstKey = Object.keys(data.errors)[0];
                    if (firstKey && data.errors[firstKey][0]) {
                        errorMsg = data.errors[firstKey][0];
                    }
                }
                throw new Error(errorMsg);
            }
            return data;
        })
        .then(data => {
            if (indicator) {
                indicator.textContent = 'Saved ✓';
                setTimeout(() => { indicator.textContent = 'Saved'; }, 2500);
            }
            if (headerText) {
                headerText.textContent = 'Saved ✓';
                setTimeout(() => { headerText.textContent = 'Save Changes'; }, 2000);
            }
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('opacity-75');
            }

            if (typeof data.completion_percentage === 'number') {
                updateCompletionIndicator(data.completion_percentage);
            } else if (typeof updateReviewButton === 'function') {
                updateReviewButton();
            }

            if (nextTab && nextTabIndex) {
                showProfileTab(nextTab, nextTabIndex);
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Section saved successfully!',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
            }
        })
        .catch(err => {
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('opacity-75');
            }
            if (headerText) headerText.textContent = 'Save Changes';
            if (indicator) indicator.textContent = 'Save failed';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Could Not Save',
                    text: err.message,
                    confirmButtonColor: '#F59E0B'
                });
            } else {
                alert('Save error: ' + err.message);
            }
        });
    }

    function showProfileTab(tabName, tabIndex) {
        document.querySelectorAll('.tab-view-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-nav-btn').forEach(el => {
            el.className = 'tab-nav-btn px-3.5 py-2.5 rounded-xl bg-white text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 transition-all flex items-center gap-1.5 whitespace-nowrap';
        });

        const activeView = document.getElementById(`tab-view-${tabName}`);
        const activeNav = document.getElementById(`tab-nav-${tabName}`);
        const tabInput = document.getElementById('active-tab-input');

        if (activeView) activeView.classList.remove('hidden');
        if (activeNav) {
            activeNav.className = 'tab-nav-btn px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-amber-500 to-amber-600 text-slate-950 font-black shadow-sm border border-amber-500 transition-all flex items-center gap-1.5 whitespace-nowrap';
        }
        if (tabInput) tabInput.value = tabName;
    }

    const SOCIAL_STRIP_RULES = {
        instagram: { patterns: [/^https?:\/\/(www\.)?instagram\.com\//i, /^(www\.)?instagram\.com\//i], trimAt: true },
        linkedin: { patterns: [/^https?:\/\/([a-z]{2,3}\.)?(www\.)?linkedin\.com\/in\//i, /^(www\.)?linkedin\.com\/in\//i, /^https?:\/\/([a-z]{2,3}\.)?(www\.)?linkedin\.com\//i], trimAt: false },
        facebook: { patterns: [/^https?:\/\/(www\.|m\.)?facebook\.com\//i, /^(www\.|m\.)?facebook\.com\//i, /^https?:\/\/(www\.)?fb\.com\//i], trimAt: false },
        tiktok: { patterns: [/^https?:\/\/(www\.)?tiktok\.com\/@?/i, /^(www\.)?tiktok\.com\/@?/i], trimAt: true },
        x: { patterns: [/^https?:\/\/(www\.)?(x|twitter)\.com\//i, /^(www\.)?(x|twitter)\.com\//i], trimAt: true },
        website: { patterns: [/^https?:\/\//i], trimAt: false }
    };

    function sanitizeSocialHandleInput(input) {
        if (!input) return '';
        const platform = input.dataset.socialPlatform || '';
        const rule = SOCIAL_STRIP_RULES[platform];
        let val = String(input.value || '').trim();
        if (rule) {
            rule.patterns.forEach((re) => { val = val.replace(re, ''); });
            if (rule.trimAt) val = val.replace(/^@+/, '');
        }
        val = val.replace(/^\/+|\/+$/g, '');
        if (input.value !== val) {
            input.value = val;
        }
        return val;
    }

    function updateCompletionIndicator(pct) {
        const clamped = Math.min(100, Math.max(0, Math.round(Number(pct) || 0)));
        const pctLabel = document.getElementById('profile-completion-pct');
        const bar = document.getElementById('profile-completion-bar');
        const progressbar = document.getElementById('profile-completion-progressbar');
        if (pctLabel) pctLabel.textContent = `${clamped}%`;
        if (bar) bar.style.width = `${clamped}%`;
        if (progressbar) progressbar.setAttribute('aria-valuenow', String(clamped));

        const button = document.getElementById('submit-review-button');
        if (button) button.disabled = clamped < 60;
    }

    function computeWeightedCompletionPct() {
        const form = document.getElementById('profile-main-form');
        if (!form) return 0;

        const val = (selector) => form.querySelector(selector)?.value?.trim() || '';
        const hasAny = (selector) => Array.from(form.querySelectorAll(selector)).some((el) => String(el.value || '').trim() !== '');
        const hasChecked = (selector) => Array.from(form.querySelectorAll(selector)).some((el) => el.checked);

        const checks = [
            [Boolean(val('[name="full_name"]')), 3],
            [Boolean(val('[name="email"]')), 3],
            [Boolean(val('[name="phone"]')), 3],
            [Boolean(val('[name="category"]')), 2],
            [Boolean(val('[name="gender"]')), 2],
            [Boolean(val('[name="date_of_birth"]')), 2],

            [form.dataset.hasAvatar === '1', 8],
            [form.dataset.hasGallery === '1' || hasAny('[name="gallery_photos[]"]'), 5],
            [form.dataset.hasCover === '1', 2],

            [val('[name="about"]').length >= 15, 8],
            [Boolean(val('[name="my_update"]')), 2],
            [Boolean(val('[name="lets_connect"]')), 2],

            [Boolean(val('[name="social_links[instagram]"]')), 2],
            [Boolean(val('[name="social_links[linkedin]"]')), 2],
            [Boolean(val('[name="social_links[facebook]"]')), 2],
            [Boolean(val('[name="social_links[tiktok]"]')), 2],
            [Boolean(val('[name="social_links[x]"]')), 2],
            [Boolean(val('[name="social_links[website]"]')), 2],

            [hasAny('[name^="skills_arr"], [name$="[skills]"], [name^="expertises"][name$="[name]"]') || hasChecked('[name^="skills_arr"]'), 6],
            [hasAny('[name^="experience_records"][name$="[employer]"], [name^="experience_records"][name$="[role]"]'), 6],
            [hasAny('[name^="education"][name$="[institution]"], [name^="education"][name$="[degree]"]'), 5],
            [hasAny('[name^="referees"][name$="[name]"]'), 5],

            [Boolean(val('[name="country"]')), 3],
            [Boolean(val('[name="city"]')), 3],
            [hasChecked('[name="languages[]"]') || hasAny('[name="languages[]"]'), 2],
            [hasAny('[name="other_cities[]"]') || hasChecked('[name="assignment_types[]"]') || form.dataset.hasAvailability === '1', 2],

            [Number(val('[name="full_day_rate"]') || val('[name="one_day_rate"]') || val('[name="hourly_rate"]') || val('[name="half_day_rate"]') || 0) > 0, 6],
            [Number(val('[name="full_day_rate"]') || val('[name="one_day_rate"]') || val('[name="hourly_rate"]') || val('[name="half_day_rate"]') || 0) > 0 && Number(val('[name="working_hours"]') || 0) > 0, 2],
            [Number(val('[name="full_day_rate"]') || val('[name="one_day_rate"]') || val('[name="hourly_rate"]') || val('[name="half_day_rate"]') || 0) > 0 && (Boolean(val('[name="rehearsal_option"]')) || hasChecked('[name="has_multi_day_discount"]') || Number(val('[name="two_day_rate"]') || val('[name="rehearsal_rate"]') || 0) > 0), 2],

            [form.dataset.hasUniform === '1' || hasAny('[name^="uniform["]'), 2],
            [form.dataset.hasBlogs === '1' || (typeof userJourneyBlogs !== 'undefined' && Array.isArray(userJourneyBlogs) && userJourneyBlogs.length > 0), 2]
        ];

        let earned = 0;
        let total = 0;
        checks.forEach(([done, weight]) => {
            total += weight;
            if (done) earned += weight;
        });

        return total > 0 ? Math.round((earned / total) * 100) : 0;
    }

    function updateReviewButton() {
        const pct = computeWeightedCompletionPct();
        updateCompletionIndicator(pct);
    }

    const profileForm = document.getElementById('profile-main-form');
    if (profileForm) {
        profileForm.dataset.hasAvatar = @json(!empty(trim((string) $professional->profile_photo)) ? '1' : '0');
        profileForm.dataset.hasGallery = @json(count(is_array($professional->gallery_photos) ? array_filter($professional->gallery_photos) : []) > 0 ? '1' : '0');
        profileForm.dataset.hasCover = @json(!empty(trim((string) $professional->cover_photo)) ? '1' : '0');
        profileForm.dataset.hasAvailability = @json(!empty($professional->availability_dates) || !empty($professional->other_cities) || !empty($professional->preferred_locations) || !empty($professional->assignment_types) ? '1' : '0');
        profileForm.dataset.hasUniform = @json(!empty($professional->uniform) ? '1' : '0');
        profileForm.dataset.hasBlogs = @json(!empty($professional->journey_blogs) ? '1' : '0');
        profileForm.addEventListener('input', updateReviewButton);
        profileForm.addEventListener('change', updateReviewButton);
    }

    function uploadHeaderCover(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        const barContainer = document.getElementById('cover-progress-bar-container');
        const bar = document.getElementById('cover-progress-bar');
        const overlay = document.getElementById('cover-upload-overlay');
        const uploadText = document.getElementById('cover-upload-text');
        const img = document.getElementById('header-cover-img');

        // Show progress elements
        if (barContainer) barContainer.classList.remove('hidden');
        if (overlay) overlay.classList.remove('hidden');
        if (bar) bar.style.width = '0%';
        if (uploadText) uploadText.textContent = 'Uploading Cover (0%)...';

        // Instant local preview
        const reader = new FileReader();
        reader.onload = function(e) {
            if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(file);

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PATCH');
        formData.append('cover_photo', file);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', '{{ route("professional.profile.update") }}');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                if (bar) bar.style.width = percent + '%';
                if (uploadText) uploadText.textContent = `Uploading Cover (${percent}%)...`;
            }
        };

        xhr.onload = function() {
            if (bar) bar.style.width = '100%';
            if (uploadText) uploadText.textContent = 'Cover Uploaded! ✓';
            setTimeout(() => {
                if (barContainer) barContainer.classList.add('hidden');
                if (overlay) overlay.classList.add('hidden');
                if (bar) bar.style.width = '0%';
            }, 600);

            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.cover_photo_url && img) {
                        img.src = data.cover_photo_url;
                        img.classList.remove('hidden');
                        const coverContainer = document.getElementById('header-cover-container');
                        if (coverContainer) {
                            coverContainer.style.background = '';
                        }
                    }
                    const profileForm = document.getElementById('profile-main-form');
                    if (profileForm) profileForm.dataset.hasCover = '1';
                    if (typeof data.completion_percentage === 'number') {
                        updateCompletionIndicator(data.completion_percentage);
                    }
                } catch(e) {}
                const indicator = document.getElementById('autosave-indicator');
                if (indicator) {
                    indicator.textContent = 'Cover updated!';
                    setTimeout(() => { indicator.textContent = 'Saved'; }, 2500);
                }
            } else {
                alert('Failed to upload cover photo. Please try an image under 15MB.');
            }
            input.value = '';
        };

        xhr.onerror = function() {
            if (barContainer) barContainer.classList.add('hidden');
            if (overlay) overlay.classList.add('hidden');
            input.value = '';
            alert('Upload failed due to network error.');
        };

        xhr.send(formData);
    }

    function uploadHeaderAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        const overlay = document.getElementById('avatar-upload-overlay');
        const ring = document.getElementById('avatar-progress-ring');
        const text = document.getElementById('avatar-progress-text');
        const img = document.getElementById('header-avatar-img');
        const placeholder = document.getElementById('header-avatar-placeholder');

        // Show circular progress overlay
        if (overlay) {
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');
        }
        if (ring) ring.style.strokeDashoffset = '100';
        if (text) text.textContent = '0%';

        // Instant local preview
        const reader = new FileReader();
        reader.onload = function(e) {
            if (img) {
                img.src = e.target.result;
            } else if (placeholder) {
                const newImg = document.createElement('img');
                newImg.id = 'header-avatar-img';
                newImg.src = e.target.result;
                newImg.alt = 'Avatar Preview';
                newImg.className = 'w-24 h-24 sm:w-28 sm:h-28 aspect-square rounded-full border-4 border-white object-cover shadow-xl shrink-0 transition-all duration-300';
                placeholder.parentNode.replaceChild(newImg, placeholder);
            }
        };
        reader.readAsDataURL(file);

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PATCH');
        formData.append('profile_photo', file);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', '{{ route("professional.profile.update") }}');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                const offset = 100 - percent;
                if (ring) ring.style.strokeDashoffset = offset;
                if (text) text.textContent = `${percent}%`;
            }
        };

        xhr.onload = function() {
            if (ring) ring.style.strokeDashoffset = '0';
            if (text) text.textContent = '100%';

            setTimeout(() => {
                if (overlay) {
                    overlay.classList.add('hidden');
                    overlay.classList.remove('flex');
                }
            }, 600);

            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    const targetImg = document.getElementById('header-avatar-img');
                    if (data.profile_photo_url && targetImg) {
                        targetImg.src = data.profile_photo_url;
                    }
                    const topNavImg = document.querySelector('#crm-header img');
                    if (topNavImg && data.profile_photo_url) {
                        topNavImg.src = data.profile_photo_url;
                    }
                    const profileForm = document.getElementById('profile-main-form');
                    if (profileForm) {
                        profileForm.dataset.hasAvatar = '1';
                    }
                    if (typeof data.completion_percentage === 'number') {
                        updateCompletionIndicator(data.completion_percentage);
                    } else if (typeof updateReviewButton === 'function') {
                        updateReviewButton();
                    }
                } catch(e) {}
                const indicator = document.getElementById('autosave-indicator');
                if (indicator) {
                    indicator.textContent = 'Avatar updated!';
                    setTimeout(() => { indicator.textContent = 'Saved'; }, 2500);
                }
            } else {
                alert('Failed to upload avatar photo. Please try a square image under 15MB.');
            }
            input.value = '';
        };

        xhr.onerror = function() {
            if (overlay) {
                overlay.classList.add('hidden');
                overlay.classList.remove('flex');
            }
            input.value = '';
            alert('Upload failed due to network error.');
        };

        xhr.send(formData);
    }

    function addEducationRow() {
        const wrapper = document.getElementById('education-cards-wrapper');
        if (!wrapper) return;
        const count = wrapper.children.length;
        const div = document.createElement('div');
        div.className = 'education-row-item p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs relative';
        div.dataset.index = count;
        div.innerHTML = `
            <div class="flex items-center justify-between pb-1 border-b border-slate-200/60">
                <span class="text-[11px] font-extrabold text-slate-700">Education Record #${count + 1}</span>
                <button type="button" onclick="this.closest('.education-row-item').remove()" class="text-[11px] font-bold text-red-600 hover:text-red-700 flex items-center gap-1 cursor-pointer">
                    <span>✕</span> Remove
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input type="text" name="education[${count}][institution]" placeholder="Institution / Organization" class="bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                <input type="text" name="education[${count}][degree]" placeholder="Certification / Degree / Course" class="bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-600 mb-1">From Date</label>
                    <input type="date" name="education[${count}][start_date]" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-600 mb-1">To Date (Leave blank if Present)</label>
                    <input type="date" name="education[${count}][end_date]" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-700 mb-1">📜 Certificate / Document <span class="font-normal text-slate-500">(Seen Only by Admin)</span></label>
                    <div class="flex items-center gap-2 flex-wrap">
                        <input type="file" name="education_documents[${count}]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            class="flex-1 min-w-0 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer">
                        <span class="text-[10px] text-slate-400 whitespace-nowrap">PDF, JPG, PNG max 10MB</span>
                    </div>
                </div>
            </div>
        `;
        wrapper.appendChild(div);
        updateAddExpertiseButton();
    }

    function addExperienceRow() {
        const wrapper = document.getElementById('experience-cards-wrapper');
        if (!wrapper) return;
        const count = wrapper.children.length;
        const div = document.createElement('div');
        div.className = 'experience-row-item p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs relative';
        div.dataset.index = count;
        div.innerHTML = `
            <div class="flex items-center justify-between pb-1 border-b border-slate-200/60">
                <span class="text-[11px] font-extrabold text-slate-700">Work Experience #${count + 1}</span>
                <button type="button" onclick="this.closest('.experience-row-item').remove()" class="text-[11px] font-bold text-red-600 hover:text-red-700 flex items-center gap-1 cursor-pointer">
                    <span>✕</span> Remove
                </button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Company</label>
                    <input type="text" name="experience_records[${count}][employer]" placeholder="Company / Client" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Job Title</label>
                    <input type="text" name="experience_records[${count}][role]" placeholder="Role (e.g. Lead Usher, Audio Engineer)" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Short Description</label>
                    <input type="text" name="experience_records[${count}][description]" placeholder="Brief summary of responsibilities" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-700 mb-1"><span class="text-red-500">*</span> Engagement</label>
                    <select name="experience_records[${count}][type]" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                        <option value="Freelance / Project-based">Freelance / Project-based</option>
                        <option value="Self-employed">Self-employed</option>
                        <option value="Full-time">Full-time Contract</option>
                        <option value="Part-time">Part-time</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-600 mb-1">From Date</label>
                    <input type="date" name="experience_records[${count}][start_date]" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-600 mb-1">To Date (Leave blank if Present)</label>
                    <input type="date" name="experience_records[${count}][end_date]" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold text-slate-700 mb-1">📄 Experience Proof / Reference Letter <span class="font-normal text-slate-500">(Seen Only by Admin)</span></label>
                    <div class="flex items-center gap-2 flex-wrap">
                        <input type="file" name="experience_documents[${count}]" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            class="flex-1 min-w-0 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer">
                        <span class="text-[10px] text-slate-400 whitespace-nowrap">PDF, JPG, PNG max 10MB</span>
                    </div>
                </div>
            </div>
        `;
        wrapper.appendChild(div);
        updateAddExpertiseButton();
    }

    function updateAddExpertiseButton() {
        const wrapper = document.getElementById('expertises-cards-wrapper');
        const btn = document.getElementById('add-expertise-btn');
        if (!wrapper || !btn) return;
        const visibleCount = Array.from(wrapper.children).filter((el) => !el.classList.contains('hidden')).length;
        if (visibleCount >= 3) {
            btn.classList.add('hidden');
        } else {
            btn.classList.remove('hidden');
        }
    }

    function removeExpertiseRow(btnEl) {
        const card = btnEl.closest('.expertise-card-item') || btnEl.closest('.p-4');
        if (card) card.remove();
        updateAddExpertiseButton();
    }

    function addExpertiseRow() {
        const wrapper = document.getElementById('expertises-cards-wrapper');
        if (!wrapper) return;
        const hiddenCard = Array.from(wrapper.children).find((el) => el.classList.contains('hidden'));
        if (hiddenCard) {
            hiddenCard.classList.remove('hidden');
            updateAddExpertiseButton();
            return;
        }
        const count = wrapper.children.length;
        if (count >= 3) {
            updateAddExpertiseButton();
            return;
        }
        const div = document.createElement('div');
        div.className = 'expertise-card-item p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-2.5 text-xs';
        div.innerHTML = `
            <div class="flex items-center gap-2">
                <div class="w-28 shrink-0">
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Icon</label>
                    <select name="expertises[${count}][icon]" class="w-full bg-white border border-slate-200 rounded-xl px-2.5 py-2 font-bold outline-none focus:border-amber-500 text-sm">
                        <option value="⚡" selected>⚡ Energy</option>
                        <option value="🎯">🎯 Focus</option>
                        <option value="🎤">🎤 Host/MC</option>
                        <option value="💼">💼 Corporate</option>
                        <option value="🤝">🤝 Protocol</option>
                        <option value="👥">👥 Ushering</option>
                        <option value="🛡️">🛡️ Security</option>
                        <option value="⭐">⭐ VIP</option>
                        <option value="📸">📸 Media</option>
                        <option value="🌐">🌐 Languages</option>
                        <option value="📋">📋 Desk Ops</option>
                        <option value="💡">💡 Creative</option>
                        <option value="🏷️">🏷️ Brand</option>
                        <option value="🎧">🎧 Audio/Tech</option>
                        <option value="👔">👔 Formal</option>
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Header / Expertise Name</label>
                    <input type="text" name="expertises[${count}][name]" placeholder="e.g. VIP Protocol & Diplomatic Ushering" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 font-bold outline-none focus:border-amber-500">
                </div>
                <div class="pt-4">
                    <button type="button" onclick="removeExpertiseRow(this)" class="p-2 text-rose-600 hover:bg-rose-50 rounded-xl font-bold" title="Remove">✕</button>
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1">Content / Description</label>
                <textarea name="expertises[${count}][description]" rows="2" placeholder="Description of your expertise in this skill (e.g. Over 4 years managing seating protocol, VIP escorting, and foreign delegation coordination at international summits)..." class="w-full bg-white border border-slate-200 rounded-xl p-3 outline-none focus:border-amber-500 font-medium leading-relaxed"></textarea>
            </div>
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1 flex items-center justify-between">
                    <span>3 Key Skills for this Area (Comma-separated)</span>
                    <span class="key-skills-count-badge text-[10px] font-black px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200">0/3 Skills</span>
                </label>
                <input type="text" name="expertises[${count}][skills]" placeholder="e.g. VIP Protocol, Seating Logistics, Executive Escort" class="key-skills-3-limit w-full bg-white border border-slate-200 rounded-xl px-3 py-2 font-bold outline-none focus:border-amber-500 text-xs" onkeydown="handleKeySkillsKeydown(event, this)" oninput="handleKeySkillsInput(this)">
            </div>
            <div class="pt-2 border-t border-slate-200/60">
                <label class="block text-[10px] font-extrabold uppercase text-slate-500 mb-1 flex items-center justify-between">
                    <span>🖼️ Expertise Photo / Badge (Optional)</span>
                    <span class="text-[9px] text-slate-400 font-normal">PNG, JPG max 5MB</span>
                </label>
                <input type="file" name="expertise_images[${count}]" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-1 file:px-2.5 file:rounded-xl file:border-0 file:text-[11px] file:font-extrabold file:bg-slate-200 file:text-slate-800 hover:file:bg-slate-300 cursor-pointer">
                <input type="hidden" name="expertises[${count}][image]" value="">
            </div>
        `;
        wrapper.appendChild(div);
        updateAddExpertiseButton();
    }

    function addRefereeRow() {
        const wrapper = document.getElementById('referees-cards-wrapper');
        if (!wrapper) return;
        const count = wrapper.children.length;
        const div = document.createElement('div');
        div.className = 'referee-row p-4 sm:p-5 bg-slate-50 border border-slate-200 rounded-2xl space-y-3 text-xs';
        div.innerHTML = `
            <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5">
                <span class="text-xs font-black text-slate-800">Reference #${count + 1}</span>
                <button type="button" onclick="this.closest('.referee-row').remove()" class="text-rose-600 hover:text-rose-800 text-[11px] font-bold cursor-pointer">
                    ✕ Remove
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Full Name</label>
                    <input type="text" name="referees[${count}][name]" placeholder="Referee Full Name" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Company / Project</label>
                    <input type="text" name="referees[${count}][organization]" placeholder="e.g. Homeboyz Entertainment" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none font-bold">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Relationship / Title</label>
                    <input type="text" name="referees[${count}][relationship]" placeholder="e.g. Supervisor" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Your Role</label>
                    <input type="text" name="referees[${count}][crew_role]" placeholder="e.g. Sound Engineer" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Worked Together</label>
                    <input type="text" name="referees[${count}][period]" placeholder="e.g. Jan–Dec 2023" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Referee Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="referees[${count}][email]" placeholder="referee@example.com" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Phone (Private)</label>
                    <input type="tel" name="referees[${count}][phone]" placeholder="+254 7..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 outline-none">
                </div>
            </div>
        `;
        wrapper.appendChild(div);
        updateAddExpertiseButton();
    }

    function resendRefereeVerification(index, btn) {
        if (!btn) return;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span>⏳ Sending...</span>';

        fetch("{{ route('professional.referees.request-verification') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ referee_index: index })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                btn.innerHTML = '<span>✓ Request Sent!</span>';
                btn.className = 'px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-300 font-black text-[10px] transition-all';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message,
                        showConfirmButton: false,
                        timer: 3500
                    });
                } else {
                    alert(data.message);
                }
            } else {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alert(data.error || 'Failed to send verification email.');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = origHtml;
            alert('Network error while requesting verification.');
        });
    }

    function saveRefereeForm(index) {
        const form = document.getElementById('profile-main-form');
        if (form) {
            form.submit();
        }
    }

    function openSuggestSkillModal() {
        document.getElementById('suggest-skill-modal').classList.remove('hidden');
    }

    function closeSuggestSkillModal() {
        document.getElementById('suggest-skill-modal').classList.add('hidden');
    }

    function submitSuggestedSkill() {
        const input = document.getElementById('suggest-skill-input');
        const skillName = input.value.trim();
        if (!skillName) return;

        fetch('{{ route("professional.suggest-skill") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ skill_name: skillName })
        }).then(res => res.json()).then(data => {
            closeSuggestSkillModal();
            alert(data.message || 'Skill suggested for admin review!');
        });
    }


    function uploadPortfolioPhotos(input) {
        if (!input.files || input.files.length === 0) return;

        const grid = document.getElementById('portfolio-grid');
        if (!grid) return;

        const existingItems = grid.querySelectorAll('.portfolio-photo-item').length;
        const maxAllowed = Math.max(0, 8 - existingItems);

        if (maxAllowed <= 0) {
            alert('You have reached the maximum allowed limit of 8 portfolio photos.');
            input.value = '';
            return;
        }

        const filesToUpload = Array.from(input.files).slice(0, maxAllowed);
        if (filesToUpload.length === 0) return;

        const addText = document.getElementById('portfolio-add-text');
        if (addText) addText.textContent = 'Uploading...';

        // Insert skeleton placeholder tiles with shimmer & circular progress ring
        const skeletonTiles = [];
        filesToUpload.forEach(() => {
            const skel = document.createElement('div');
            skel.className = 'portfolio-skeleton-tile relative aspect-square rounded-2xl overflow-hidden border-2 border-dashed border-amber-400/80 bg-slate-100 flex flex-col items-center justify-center p-3 shadow-inner';
            skel.innerHTML = `
                <!-- Animated Shimmer Layer -->
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/50 to-transparent -translate-x-full animate-v4-shimmer"></div>
                <!-- Circular Progress Ring & Uploading Micro-Text -->
                <div class="relative z-10 flex flex-col items-center gap-2">
                    <div class="relative w-12 h-12 flex items-center justify-center">
                        <svg class="w-12 h-12 -rotate-90" viewBox="0 0 36 36">
                            <path class="text-slate-300" stroke-width="3.5" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            <path class="portfolio-skel-ring text-amber-500 transition-all duration-150" stroke-width="3.5" stroke-dasharray="100, 100" stroke-dashoffset="100" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        </svg>
                        <span class="portfolio-skel-text absolute text-[10px] font-black text-slate-800">0%</span>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 bg-white/90 px-2 py-0.5 rounded-full shadow-2xs">Uploading...</span>
                </div>
            `;
            grid.appendChild(skel);
            skeletonTiles.push(skel);
        });

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PATCH');
        formData.append('active_tab', 'photos');
        filesToUpload.forEach(file => {
            formData.append('gallery_photos[]', file);
        });

        const xhr = new XMLHttpRequest();
        xhr.open('POST', '{{ route("professional.profile.update") }}');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.onprogress = function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                const offset = 100 - percent;
                skeletonTiles.forEach(skel => {
                    const ring = skel.querySelector('.portfolio-skel-ring');
                    const txt = skel.querySelector('.portfolio-skel-text');
                    if (ring) ring.style.strokeDashoffset = offset;
                    if (txt) txt.textContent = percent + '%';
                });
            }
        };

        xhr.onload = function() {
            skeletonTiles.forEach(skel => {
                const ring = skel.querySelector('.portfolio-skel-ring');
                const txt = skel.querySelector('.portfolio-skel-text');
                if (ring) ring.style.strokeDashoffset = '0';
                if (txt) txt.textContent = '100%';
            });

            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    renderPortfolioGallery(data.gallery_photos, data.count, data.remaining);
                    const indicator = document.getElementById('autosave-indicator');
                    if (indicator) {
                        indicator.textContent = 'Photos uploaded!';
                        setTimeout(() => { indicator.textContent = 'Saved'; }, 2500);
                    }
                } catch(e) {
                    console.error('Error parsing response', e);
                }
            } else {
                let errorMsg = 'Upload failed. Please ensure images are valid JPG/PNG/WEBP files under 15MB each.';
                if (xhr.status === 419) {
                    errorMsg = 'Your session has expired. Please refresh the page and try again.';
                } else if (xhr.status === 413) {
                    errorMsg = 'The uploaded file is too large for the server. Please select a photo under 15MB.';
                } else if (xhr.status >= 500) {
                    errorMsg = 'A server error occurred during upload. Please refresh and try again.';
                }
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.message) errorMsg = res.message;
                    if (res.errors) {
                        const firstKey = Object.keys(res.errors)[0];
                        if (firstKey && res.errors[firstKey][0]) {
                            errorMsg = res.errors[firstKey][0];
                        }
                    }
                } catch(e) {}
                alert(errorMsg);
                skeletonTiles.forEach(s => s.remove());
            }

            input.value = '';
            if (addText) addText.textContent = 'Add Photos';
        };

        xhr.onerror = function() {
            skeletonTiles.forEach(s => s.remove());
            input.value = '';
            if (addText) addText.textContent = 'Add Photos';
            alert('Upload failed due to network error.');
        };

        xhr.send(formData);
    }

    function handlePortfolioCheckboxChange(checkbox) {
        const card = checkbox.closest('.portfolio-photo-item');
        if (card) {
            if (checkbox.checked) {
                card.classList.add('ring-3', 'ring-amber-500', 'border-amber-500');
            } else {
                card.classList.remove('ring-3', 'ring-amber-500', 'border-amber-500');
            }
        }
        updatePortfolioSelectionUI();
    }

    function updatePortfolioSelectionUI() {
        const checkboxes = document.querySelectorAll('.portfolio-item-checkbox');
        const checkedBoxes = document.querySelectorAll('.portfolio-item-checkbox:checked');
        const count = checkedBoxes.length;

        const countSpan = document.getElementById('portfolio-selected-count');
        const bulkBar = document.getElementById('portfolio-bulk-bar');
        const deleteText = document.getElementById('portfolio-bulk-delete-text');
        const selectAllText = document.getElementById('portfolio-select-all-text');

        if (countSpan) countSpan.textContent = count;
        if (deleteText) deleteText.textContent = `Delete Selected (${count})`;

        if (bulkBar) {
            if (count > 0) {
                bulkBar.classList.remove('hidden');
            } else {
                bulkBar.classList.add('hidden');
            }
        }

        if (selectAllText && checkboxes.length > 0) {
            selectAllText.textContent = (count === checkboxes.length) ? 'Deselect All' : 'Select All';
        }
    }

    function toggleSelectAllPortfolio() {
        const checkboxes = document.querySelectorAll('.portfolio-item-checkbox');
        if (checkboxes.length === 0) return;

        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(cb => {
            cb.checked = !allChecked;
            const card = cb.closest('.portfolio-photo-item');
            if (card) {
                if (!allChecked) {
                    card.classList.add('ring-3', 'ring-amber-500', 'border-amber-500');
                } else {
                    card.classList.remove('ring-3', 'ring-amber-500', 'border-amber-500');
                }
            }
        });
        updatePortfolioSelectionUI();
    }

    function clearPortfolioSelection() {
        document.querySelectorAll('.portfolio-item-checkbox').forEach(cb => {
            cb.checked = false;
            const card = cb.closest('.portfolio-photo-item');
            if (card) card.classList.remove('ring-3', 'ring-amber-500', 'border-amber-500');
        });
        updatePortfolioSelectionUI();
    }

    function deleteSelectedPortfolioPhotos() {
        const selected = Array.from(document.querySelectorAll('.portfolio-item-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) return;

        if (!confirm(`Are you sure you want to delete ${selected.length} selected photo(s) from your portfolio gallery?`)) {
            return;
        }

        const deleteBtn = document.getElementById('portfolio-bulk-delete-btn');
        const deleteText = document.getElementById('portfolio-bulk-delete-text');
        if (deleteBtn) deleteBtn.disabled = true;
        if (deleteText) deleteText.textContent = 'Deleting...';

        fetch('{{ route("professional.gallery.delete") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ photo_paths: selected })
        })
        .then(res => res.json())
        .then(data => {
            if (deleteBtn) deleteBtn.disabled = false;
            if (data.status) {
                renderPortfolioGallery(data.gallery_photos, data.count, data.remaining);
                clearPortfolioSelection();
                const indicator = document.getElementById('autosave-indicator');
                if (indicator) {
                    indicator.textContent = `${selected.length} photos removed!`;
                    setTimeout(() => { indicator.textContent = 'Saved'; }, 2500);
                }
            } else {
                alert(data.message || 'Failed to remove selected photos.');
                if (deleteText) deleteText.textContent = `Delete Selected (${selected.length})`;
            }
        })
        .catch(err => {
            if (deleteBtn) deleteBtn.disabled = false;
            if (deleteText) deleteText.textContent = `Delete Selected (${selected.length})`;
            alert('Network error while deleting selected photos.');
        });
    }

    function renderPortfolioGallery(galleryPhotos, count, remaining) {
        const grid = document.getElementById('portfolio-grid');
        if (!grid) return;

        // Clear selection bar
        clearPortfolioSelection();

        // Remove old photo items & skeleton tiles
        grid.querySelectorAll('.portfolio-photo-item').forEach(el => el.remove());
        grid.querySelectorAll('.portfolio-skeleton-tile').forEach(el => el.remove());

        // Append updated photo cards
        if (Array.isArray(galleryPhotos)) {
            galleryPhotos.forEach((item, idx) => {
                const card = document.createElement('div');
                card.className = 'portfolio-photo-item relative aspect-square rounded-2xl overflow-hidden border border-slate-200 shadow-sm group bg-slate-100 transition-all duration-200';
                card.dataset.path = item.path;
                card.innerHTML = `
                    <img src="${item.url}" alt="Portfolio Photo ${idx + 1}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    
                    <!-- Top-Left Multi-Select Checkbox -->
                    <div class="absolute top-2.5 left-2.5 z-20">
                        <label class="cursor-pointer block p-0.5 rounded-md bg-black/40 backdrop-blur-xs hover:bg-black/60 transition-colors">
                            <input type="checkbox" value="${item.path}" onchange="handlePortfolioCheckboxChange(this)"
                                class="portfolio-item-checkbox w-4 h-4 rounded text-amber-500 focus:ring-0 cursor-pointer block border-0">
                        </label>
                    </div>

                    <!-- Card Top-Right Photo Number Badge -->
                    <div class="absolute top-2.5 right-2.5 z-20 pointer-events-none">
                        <span class="text-[10px] font-black text-white bg-black/60 backdrop-blur-xs px-2 py-0.5 rounded-full shadow-xs">#${idx + 1}</span>
                    </div>

                    <!-- Hover Overlay with Individual Remove -->
                    <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-2 p-2 z-10">
                        <button type="button" onclick="deletePortfolioPhoto('${item.path}', this)" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-full text-xs font-bold shadow-md transition-all flex items-center gap-1 cursor-pointer">
                            <span>🗑️</span>
                            <span>Remove</span>
                        </button>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        // Update counter & remaining slots
        const photoCount = count !== undefined ? count : (Array.isArray(galleryPhotos) ? galleryPhotos.length : 0);
        const remSlots = remaining !== undefined ? remaining : Math.max(0, 8 - photoCount);

        const countNum = document.getElementById('portfolio-count-num');
        const remNum = document.getElementById('portfolio-remaining-num');
        const tileRem = document.getElementById('portfolio-tile-remaining');
        const badge = document.getElementById('portfolio-counter-badge');
        const uploadTile = document.getElementById('portfolio-upload-tile');
        const quickUploadBtn = document.getElementById('portfolio-quick-upload-btn');
        const selectAllBtn = document.getElementById('portfolio-select-all-btn');

        if (countNum) countNum.textContent = photoCount;
        if (remNum) remNum.textContent = remSlots;
        if (tileRem) tileRem.textContent = remSlots;

        if (badge) {
            if (photoCount >= 8) {
                badge.className = 'px-3 py-1 rounded-full bg-emerald-500 text-white font-black text-xs';
            } else {
                badge.className = 'px-3 py-1 rounded-full bg-amber-500 text-slate-950 font-black text-xs';
            }
        }

        if (uploadTile) {
            if (photoCount >= 8) {
                uploadTile.classList.add('hidden');
            } else {
                uploadTile.classList.remove('hidden');
            }
        }

        if (quickUploadBtn) {
            if (photoCount >= 8) {
                quickUploadBtn.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
            } else {
                quickUploadBtn.classList.remove('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
            }
        }

        if (selectAllBtn) {
            if (photoCount > 0) {
                selectAllBtn.classList.remove('hidden');
            } else {
                selectAllBtn.classList.add('hidden');
            }
        }

        const profileForm = document.getElementById('profile-main-form');
        if (profileForm) {
            profileForm.dataset.hasPortfolio = photoCount > 0 ? '1' : '0';
            if (typeof updateReviewButton === 'function') updateReviewButton();
        }
    }

    function deletePortfolioPhoto(photoPath, btn) {
        if (!confirm('Remove this photo from your portfolio gallery?')) return;

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>⏳</span><span>Removing...</span>';
        }

        fetch('{{ route("professional.gallery.delete") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ photo_paths: [photoPath] })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status) {
                renderPortfolioGallery(data.gallery_photos, data.count, data.remaining);
                const indicator = document.getElementById('autosave-indicator');
                if (indicator) {
                    indicator.textContent = 'Photo removed!';
                    setTimeout(() => { indicator.textContent = 'Saved'; }, 2500);
                }
            } else {
                alert(data.message || 'Failed to remove photo.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span>🗑️</span><span>Remove</span>';
                }
            }
        })
        .catch(() => {
            const url = new URL(window.location.href);
            url.searchParams.set('active_tab', 'photos');
            window.location.href = url.toString();
        });
    }

    function toggleDateCell(btn, day) {
        if (btn.classList.contains('bg-emerald-500')) {
            btn.className = 'h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all bg-rose-500 text-white shadow-xs';
        } else {
            btn.className = 'h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all bg-emerald-500 text-white shadow-xs';
        }
    }

    function blockSelectedDates() {
        alert('Selected dates blocked on your availability calendar.');
    }

    function setWeeklyAvailability() {
        alert('Weekly availability schedule updated.');
    }

    function resetManualAvailability() {
        alert('Manual availability reset to default available state. Confirmed platform bookings remain blocked.');
    }

    // ==================== COVER PRESET THEMES ====================
    function toggleCoverThemeMenu() {
        const pop = document.getElementById('cover-themes-popover');
        if (pop) pop.classList.toggle('hidden');
    }

    function setCoverPreset(gradient) {
        const coverContainer = document.getElementById('header-cover-container');
        const coverImg = document.getElementById('header-cover-img');
        const pop = document.getElementById('cover-themes-popover');
        if (pop) pop.classList.add('hidden');

        if (gradient) {
            coverContainer.style.background = gradient;
            if (coverImg) coverImg.classList.add('hidden');
        } else {
            coverContainer.style.background = '';
            if (coverImg) coverImg.classList.remove('hidden');
        }

        // Autosave gradient preset via AJAX
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PATCH');
        formData.append('active_tab', 'personal');
        formData.append('cover_gradient', gradient || '');

        fetch('{{ route("professional.profile.update") }}', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).then(r => r.json()).then(data => {
            const profileForm = document.getElementById('profile-main-form');
            if (profileForm) profileForm.dataset.hasBlogs = Array.isArray(userJourneyBlogs) && userJourneyBlogs.length > 0 ? '1' : '0';
            if (typeof data.completion_percentage === 'number') {
                updateCompletionIndicator(data.completion_percentage);
            }
            const indicator = document.getElementById('autosave-indicator');
            if (indicator) {
                indicator.textContent = 'Theme applied!';
                setTimeout(() => { indicator.textContent = 'Saved'; }, 2000);
            }
        }).catch(e => console.error(e));
    }

    // ==================== UNIFORM & MEASUREMENTS (MYATTIRE WEAR) ====================
    function syncGenderToAttire(gender) {
        if (!gender) return;
        const g = gender.toLowerCase();
        if (g === 'male' || g === 'm') {
            setUniformGender('Male');
        } else if (g === 'female' || g === 'f') {
            setUniformGender('Female');
        }
    }

    function setUniformGender(gender) {
        const uInput = document.getElementById('u-gender-input');
        if (uInput) uInput.value = gender;
        const btnF = document.getElementById('u-btn-gender-female');
        const btnM = document.getElementById('u-btn-gender-male');
        if (gender === 'Female') {
            if (btnF) btnF.className = 'px-5 py-2 rounded-xl text-xs font-bold transition-all bg-slate-900 text-white shadow-sm';
            if (btnM) btnM.className = 'px-5 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900';
        } else {
            if (btnM) btnM.className = 'px-5 py-2 rounded-xl text-xs font-bold transition-all bg-slate-900 text-white shadow-sm';
            if (btnF) btnF.className = 'px-5 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900';
        }
    }

    function setUniformField(field, val, btn) {
        const input = document.getElementById(`u-${field.replace('_', '')}-input`) || document.getElementById(`u-${field}-input`);
        if (input) input.value = val;

        if (btn) {
            const group = btn.parentElement;
            if (group) {
                group.querySelectorAll('button').forEach(b => {
                    b.className = b.className
                        .replace('bg-slate-900 text-amber-400 border-slate-900 shadow-sm', 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100')
                        .replace('bg-slate-900 text-white border-slate-900 shadow-sm', 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100');
                });
                btn.className = btn.className
                    .replace('bg-white text-slate-700 border-slate-200 hover:bg-slate-100', 'bg-slate-900 text-white border-slate-900 shadow-sm');
            }
        }
    }

    function changeWearType(type) {
        const input = document.getElementById('u-weartype-input');
        if (input) input.value = type;

        document.querySelectorAll('.u-diagram-box').forEach(el => el.classList.add('hidden'));
        if (type === 'Trouser') {
            const diag = document.getElementById('diagram-trouser');
            if (diag) diag.classList.remove('hidden');
        } else if (type === 'Dress') {
            const diag = document.getElementById('diagram-dress');
            if (diag) diag.classList.remove('hidden');
        } else {
            const diag = document.getElementById('diagram-shirt');
            if (diag) diag.classList.remove('hidden');
        }
    }

    function toggleMeasurementWizard() {
        const wiz = document.getElementById('u-measurement-wizard');
        if (wiz) {
            wiz.scrollIntoView({ behavior: 'smooth', block: 'center' });
            wiz.classList.add('ring-4', 'ring-amber-300');
            setTimeout(() => wiz.classList.remove('ring-4', 'ring-amber-300'), 1500);
        }
    }

    function setMeasurementUnit(unit) {
        document.getElementById('u-unit-input').value = unit;
        document.querySelectorAll('.u-unit-label').forEach(el => el.textContent = unit);
        const btnIn = document.getElementById('u-unit-btn-in');
        const btnCm = document.getElementById('u-unit-btn-cm');
        if (unit === 'in') {
            btnIn.className = 'px-3 py-1 rounded-xl text-xs font-black transition-all bg-slate-900 text-white';
            btnCm.className = 'px-3 py-1 rounded-xl text-xs font-black transition-all text-slate-500 hover:text-slate-800';
        } else {
            btnCm.className = 'px-3 py-1 rounded-xl text-xs font-black transition-all bg-slate-900 text-white';
            btnIn.className = 'px-3 py-1 rounded-xl text-xs font-black transition-all text-slate-500 hover:text-slate-800';
        }
    }

    function saveUniformMeasurements() {
        const saveBtnText = document.getElementById('uniform-save-text');
        const saveBtnIcon = document.getElementById('uniform-save-icon');
        if (saveBtnText) saveBtnText.textContent = 'Saving...';

        const uniformData = {
            gender: document.getElementById('u-gender-input')?.value || '',
            height_desc: document.getElementById('u-height-input')?.value || '',
            build_desc: document.getElementById('u-build-input')?.value || '',
            complexion: document.getElementById('u-complexion-input')?.value || '',
            size_system: document.getElementById('u-sizesys-input')?.value || '',
            wear_type: document.getElementById('u-weartype-input')?.value || '',
            size: document.getElementById('u-size-input')?.value || '',
            measurements_unit: document.getElementById('u-unit-input')?.value || 'in',
            waist: document.getElementById('u-input-waist')?.value || '',
            length: document.getElementById('u-input-length')?.value || '',
            chest: document.getElementById('u-input-chest')?.value || '',
            hips: document.getElementById('u-input-hips')?.value || '',
            shoe_size: document.getElementById('u-shoe-input')?.value || '',
            heels_comfort: document.getElementById('u-heels-input')?.value || '',
            shoe_removal: document.getElementById('u-shoeremoval-input')?.value || '',
            standing_duration: document.getElementById('u-endurance-input')?.value || ''
        };

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PATCH');
        formData.append('active_tab', 'uniform');
        formData.append('uniform', JSON.stringify(uniformData));

        fetch('{{ route("professional.profile.update") }}', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).then(r => r.json()).then(data => {
            const profileForm = document.getElementById('profile-main-form');
            if (profileForm) profileForm.dataset.hasUniform = '1';
            if (typeof data.completion_percentage === 'number') {
                updateCompletionIndicator(data.completion_percentage);
            }
            if (saveBtnText) saveBtnText.textContent = 'Saved ✓';
            if (saveBtnIcon) saveBtnIcon.textContent = '✅';
            setTimeout(() => {
                if (saveBtnText) saveBtnText.textContent = 'Save';
                if (saveBtnIcon) saveBtnIcon.textContent = '💾';
            }, 2500);
        }).catch(err => {
            console.error(err);
            if (saveBtnText) saveBtnText.textContent = 'Save Failed';
        });
    }

    // ==================== JOURNEY CAREER BLOGS (MAX 3, 600 WORDS LIMIT) ====================
    let userJourneyBlogs = [];
    try {
        const rawBlogs = document.getElementById('journey-blogs-json-input')?.value;
        userJourneyBlogs = rawBlogs ? JSON.parse(rawBlogs) : [];
        if (!Array.isArray(userJourneyBlogs)) userJourneyBlogs = [];
    } catch(e) {
        userJourneyBlogs = [];
    }

    function countWordsInText(text) {
        if (!text) return 0;
        const trimmed = text.trim();
        if (!trimmed) return 0;
        return trimmed.split(/\s+/).filter(Boolean).length;
    }

    function handleStoryInputWordCount() {
        const storyInput = document.getElementById('j-input-story');
        const countNum = document.getElementById('j-word-count-num');
        const countPill = document.getElementById('j-word-counter-pill');
        const readTimeBadge = document.getElementById('j-read-time-calc');
        const progressBar = document.getElementById('j-word-progress-bar');
        const statusText = document.getElementById('j-word-status-text');
        const warningEl = document.getElementById('j-word-limit-warning');
        const readTimeInput = document.getElementById('j-input-readtime');

        if (!storyInput || !countNum) return;

        const words = countWordsInText(storyInput.value);
        countNum.textContent = words;

        const mins = words > 0 ? Math.max(1, Math.ceil(words / 180)) : 0;
        const readStr = mins > 0 ? (mins + ' min read') : '1 min read';
        if (readTimeBadge) readTimeBadge.textContent = readStr;
        if (readTimeInput && (!readTimeInput.value || readTimeInput.dataset.autoCalc !== 'false')) {
            readTimeInput.value = readStr;
        }

        const pct = Math.min(100, Math.round((words / 600) * 100));
        if (progressBar) progressBar.style.width = pct + '%';

        if (words > 600) {
            countPill.className = 'inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 border border-rose-300 animate-pulse';
            if (progressBar) progressBar.className = 'h-full bg-rose-500 rounded-full transition-all';
            if (statusText) {
                statusText.textContent = `+${words - 600} words over limit`;
                statusText.className = 'text-[11px] font-black text-rose-600';
            }
            if (warningEl) warningEl.classList.remove('hidden');
        } else if (words >= 540) {
            countPill.className = 'inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-300';
            if (progressBar) progressBar.className = 'h-full bg-amber-500 rounded-full transition-all';
            if (statusText) {
                statusText.textContent = `${600 - words} words left`;
                statusText.className = 'text-[11px] font-bold text-amber-700';
            }
            if (warningEl) warningEl.classList.add('hidden');
        } else {
            countPill.className = 'inline-flex items-center gap-1 text-[11px] font-black px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200';
            if (progressBar) progressBar.className = 'h-full bg-emerald-500 rounded-full transition-all';
            if (statusText) {
                statusText.textContent = `${600 - words} words left`;
                statusText.className = 'text-[11px] font-bold text-slate-400';
            }
            if (warningEl) warningEl.classList.add('hidden');
        }
    }

    function updateJourneyPhotoModalUI(src) {
        const preview = document.getElementById('j-photo-preview');
        const placeholder = document.getElementById('j-photo-placeholder');
        const removeBtn = document.getElementById('j-photo-remove-btn');
        const btnText = document.getElementById('j-photo-btn-text');

        if (!preview || !placeholder) return;

        if (src && src.trim()) {
            preview.src = src;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            if (removeBtn) removeBtn.classList.remove('hidden');
            if (btnText) btnText.textContent = 'Change Photo';
        } else {
            preview.src = '';
            preview.classList.add('hidden');
            placeholder.classList.remove('hidden');
            if (removeBtn) removeBtn.classList.add('hidden');
            if (btnText) btnText.textContent = 'Upload Story Photo';
        }
    }

    function removeJourneyPhoto() {
        document.getElementById('j-input-photo-data').value = '';
        const fileInput = document.getElementById('j-input-photo-file');
        if (fileInput) fileInput.value = '';
        updateJourneyPhotoModalUI('');
    }

    function handleJourneyPhotoSelect(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        
        // Resize image with canvas to max 1000px wide for optimal web performance
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = new Image();
            img.onload = function() {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;
                const maxDim = 1000;
                if (width > maxDim || height > maxDim) {
                    if (width > height) {
                        height = Math.round((height * maxDim) / width);
                        width = maxDim;
                    } else {
                        width = Math.round((width * maxDim) / height);
                        height = maxDim;
                    }
                }
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);
                const compressed = canvas.toDataURL('image/jpeg', 0.82);
                document.getElementById('j-input-photo-data').value = compressed;
                updateJourneyPhotoModalUI(compressed);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    function openJourneyBlogModal(editId = null) {
        if (!editId && userJourneyBlogs.length >= 3) {
            alert('Maximum limit reached: You can publish a maximum of 3 MyJourney Career Blogs. Please edit or delete an existing story to add a new one.');
            return;
        }

        const modal = document.getElementById('modal-journey-blog');
        const modalTitle = document.getElementById('journey-modal-title');
        const editIdInput = document.getElementById('j-edit-id');
        const titleInput = document.getElementById('j-input-title');
        const tagInput = document.getElementById('j-input-tag');
        const readTimeInput = document.getElementById('j-input-readtime');
        const excerptInput = document.getElementById('j-input-excerpt');
        const storyInput = document.getElementById('j-input-story');

        if (editId) {
            const blog = userJourneyBlogs.find(b => String(b.id) === String(editId));
            if (blog) {
                modalTitle.textContent = 'Edit Blog Story';
                editIdInput.value = editId;
                titleInput.value = blog.title || '';
                tagInput.value = blog.tag || 'My Journey';
                readTimeInput.value = blog.read_time || '3 min read';
                excerptInput.value = blog.excerpt || '';
                storyInput.value = blog.story || '';
                const photoData = blog.image || '';
                document.getElementById('j-input-photo-data').value = photoData;
                updateJourneyPhotoModalUI(photoData);
            }
        } else {
            modalTitle.textContent = 'New Blog Story (Max 600 words)';
            editIdInput.value = '';
            titleInput.value = '';
            tagInput.value = 'Behind The Scenes';
            readTimeInput.value = '1 min read';
            excerptInput.value = '';
            storyInput.value = '';
            document.getElementById('j-input-photo-data').value = '';
            updateJourneyPhotoModalUI('');
        }

        handleStoryInputWordCount();
        modal.classList.remove('hidden');
    }

    function closeJourneyBlogModal() {
        const modal = document.getElementById('modal-journey-blog');
        if (modal) modal.classList.add('hidden');
    }

    function saveJourneyBlogFromModal() {
        const editId = document.getElementById('j-edit-id').value;
        const title = document.getElementById('j-input-title').value.trim();
        const tag = document.getElementById('j-input-tag').value;
        const readTime = document.getElementById('j-input-readtime').value.trim();
        const excerpt = document.getElementById('j-input-excerpt').value.trim();
        const story = document.getElementById('j-input-story').value.trim();

        if (!title) {
            alert('Please enter a story title.');
            return;
        }
        if (!story) {
            alert('Please enter your story article.');
            return;
        }

        const words = countWordsInText(story);
        if (words > 600) {
            alert(`Your story exceeds the 600 words limit (currently ${words} words). Please edit it down to 600 words or less before saving.`);
            return;
        }

        if (!editId && userJourneyBlogs.length >= 3) {
            alert('Maximum limit reached: You can publish a maximum of 3 MyJourney Career Blogs. Please edit or delete an existing story to add a new one.');
            return;
        }

        const gradients = [
            'linear-gradient(135deg, #ff6a1a 0%, #ff3d81 100%)',
            'linear-gradient(135deg, #6366f1 0%, #a855f7 100%)',
            'linear-gradient(135deg, #059669 0%, #10b981 100%)',
            'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)'
        ];

        const calculatedReadTime = readTime || (Math.max(1, Math.ceil(words / 180)) + ' min read');

        const photoData = document.getElementById('j-input-photo-data').value || '';

        if (editId) {
            const idx = userJourneyBlogs.findIndex(b => String(b.id) === String(editId));
            if (idx !== -1) {
                userJourneyBlogs[idx] = {
                    ...userJourneyBlogs[idx],
                    title,
                    tag,
                    read_time: calculatedReadTime,
                    excerpt,
                    story,
                    image: photoData
                };
            }
        } else {
            const newBlog = {
                id: 'j-' + Date.now(),
                title,
                tag,
                read_time: calculatedReadTime,
                excerpt,
                story,
                image: photoData,
                date: new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }),
                status: 'Published',
                grad: gradients[userJourneyBlogs.length % gradients.length]
            };
            userJourneyBlogs.unshift(newBlog);
        }

        // Enforce max 3 items in storage
        if (userJourneyBlogs.length > 3) {
            userJourneyBlogs = userJourneyBlogs.slice(0, 3);
        }

        document.getElementById('journey-blogs-json-input').value = JSON.stringify(userJourneyBlogs);
        closeJourneyBlogModal();
        renderJourneyBlogsList();
        saveJourneyBlogsAjax();
    }

    function deleteJourneyBlog(id) {
        if (!confirm('Are you sure you want to delete this blog story?')) return;
        userJourneyBlogs = userJourneyBlogs.filter(b => String(b.id) !== String(id));
        document.getElementById('journey-blogs-json-input').value = JSON.stringify(userJourneyBlogs);
        renderJourneyBlogsList();
        saveJourneyBlogsAjax();
    }

    function toggleReadStory(id, btn) {
        const card = document.querySelector(`.journey-blog-card[data-blog-id="${id}"]`);
        if (!card) return;
        const content = card.querySelector('.journey-story-content');
        if (!content) return;

        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            btn.textContent = 'Hide Story';
            btn.className = 'journey-btn-read px-4 py-2 rounded-xl bg-slate-200 text-slate-800 hover:bg-slate-300 text-xs font-bold transition-all';
        } else {
            content.classList.add('hidden');
            btn.textContent = 'Read Story';
            btn.className = 'journey-btn-read px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-slate-800 text-xs font-bold transition-all';
        }
    }

    function editJourneyBlog(id) {
        openJourneyBlogModal(id);
    }

    function renderJourneyBlogsList() {
        const container = document.getElementById('journey-blogs-container');
        if (!container) return;

        const countNum = document.getElementById('journey-count-num');
        if (countNum) countNum.textContent = userJourneyBlogs.length;

        const addBtn = document.getElementById('btn-open-journey-modal');
        const addLabel = document.getElementById('btn-journey-add-label');
        if (addBtn && addLabel) {
            if (userJourneyBlogs.length >= 3) {
                addLabel.textContent = 'Max 3 Stories Reached';
                addBtn.classList.remove('bg-amber-500', 'hover:bg-amber-400', 'text-slate-950');
                addBtn.classList.add('bg-slate-200', 'text-slate-500', 'cursor-not-allowed');
            } else {
                addLabel.textContent = '+ New Blog Story';
                addBtn.classList.remove('bg-slate-200', 'text-slate-500', 'cursor-not-allowed');
                addBtn.classList.add('bg-amber-500', 'hover:bg-amber-400', 'text-slate-950');
            }
        }

        if (userJourneyBlogs.length === 0) {
            container.innerHTML = `
                <div id="journey-empty-state" class="p-8 sm:p-12 text-center bg-slate-50 border-2 border-dashed border-slate-200 rounded-3xl space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-full bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">📖</div>
                    <h4 class="text-sm font-black text-slate-800">No Career Blogs Yet</h4>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">Share high-impact event experiences, behind-the-scenes lessons, or milestone celebrations to stand out to prospective clients (Max 3 stories, 600 words limit each).</p>
                    <button type="button" onclick="openJourneyBlogModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-amber-400 font-extrabold text-xs shadow-sm transition-all mt-2">
                        <span>✨ Write First Story</span>
                    </button>
                </div>
            `;
            return;
        }

        const maxBanner = userJourneyBlogs.length >= 3 ? `
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-3.5 flex items-center justify-between text-xs font-bold text-amber-900 mb-2">
                <span class="flex items-center gap-1.5">
                    <span>✨</span>
                    <span>You have published all 3 allowed career stories. You can edit or delete them anytime.</span>
                </span>
                <span class="text-amber-700 font-black shrink-0">3 / 3 Active</span>
            </div>
        ` : '';

        container.innerHTML = maxBanner + userJourneyBlogs.map((b, idx) => {
            const bId = b.id || ('j-' + idx);
            const grad = b.grad || 'linear-gradient(135deg, #ff6a1a 0%, #ff3d81 100%)';
            const storyWords = countWordsInText(b.story || '');
            return `
                <div class="journey-blog-card bg-slate-50 border border-slate-200 rounded-3xl overflow-hidden transition-all duration-200 hover:border-slate-300" data-blog-id="${bId}">
                    <div class="p-5 sm:p-6 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-black text-white px-3 py-1 rounded-full shadow-2xs" style="background: ${grad};">
                                    ${escapeHtml(b.tag || 'My Journey')}
                                </span>
                                <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                    ${escapeHtml(b.status || 'Published')}
                                </span>
                                <span class="text-[10px] font-bold text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-full">
                                    📝 ${storyWords}/600 words
                                </span>
                            </div>
                            <span class="text-xs text-slate-400 font-semibold">
                                ${escapeHtml(b.date || '')} • ${escapeHtml(b.read_time || '3 min read')}
                            </span>
                        </div>
                                                ${b.image ? `
                            <div class="w-full h-36 rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 mb-2">
                                <img src="${b.image}" alt="${escapeHtml(b.title || '')}" class="w-full h-full object-cover">
                            </div>
                        ` : ''}
                        <h4 class="text-base sm:text-lg font-black text-slate-900">${escapeHtml(b.title || '')}</h4>
                        ${b.excerpt ? `<p class="text-xs text-slate-600 leading-relaxed">${escapeHtml(b.excerpt)}</p>` : ''}
                        <div class="journey-story-content hidden pt-3 mt-3 border-t border-slate-200/80 text-xs text-slate-700 leading-relaxed bg-white rounded-2xl p-4 shadow-inner">
                            ${escapeHtml(b.story || '').replace(/\\n/g, '<br>')}
                        </div>
                        <div class="flex items-center gap-2 pt-2">
                            <button type="button" onclick="toggleReadStory('${bId}', this)" class="journey-btn-read px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-slate-800 text-xs font-bold transition-all">
                                Read Story
                            </button>
                            <button type="button" onclick="editJourneyBlog('${bId}')" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold transition-all">
                                Edit
                            </button>
                            <button type="button" onclick="deleteJourneyBlog('${bId}')" class="px-4 py-2 rounded-xl bg-white border border-red-200 hover:bg-red-50 text-red-600 text-xs font-bold transition-all">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function saveJourneyBlogsAjax() {
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('_method', 'PATCH');
        formData.append('active_tab', 'journey');
        formData.append('journey_blogs', JSON.stringify(userJourneyBlogs));

        fetch('{{ route("professional.profile.update") }}', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).then(r => r.json()).then(data => {
            const profileForm = document.getElementById('profile-main-form');
            if (profileForm) profileForm.dataset.hasBlogs = Array.isArray(userJourneyBlogs) && userJourneyBlogs.length > 0 ? '1' : '0';
            if (typeof data.completion_percentage === 'number') {
                updateCompletionIndicator(data.completion_percentage);
            }
            const indicator = document.getElementById('autosave-indicator');
            if (indicator) {
                indicator.textContent = 'Blogs saved!';
                setTimeout(() => { indicator.textContent = 'Saved'; }, 2000);
            }
        }).catch(e => console.error(e));
    }

    // Initialize list & word count state on page ready
    document.addEventListener('DOMContentLoaded', function() {
        renderJourneyBlogsList();
    });

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    // ==================== 3 KEY SKILLS COMMA LIMITER ====================
    function handleKeySkillsKeydown(e, input) {
        if (e.key === ',') {
            const val = input.value;
            const commaCount = (val.match(/,/g) || []).length;
            if (commaCount >= 2) {
                e.preventDefault();
                const parent = input.closest('div');
                const badge = parent ? parent.querySelector('.key-skills-count-badge') : null;
                if (badge) {
                    badge.classList.add('ring-2', 'ring-amber-500', 'scale-105');
                    setTimeout(() => badge.classList.remove('ring-2', 'ring-amber-500', 'scale-105'), 600);
                }
                return false;
            }
        }
    }

    function toggleChoiceSkillPill(btn, expIdx, skill) {
        const input = document.getElementById(`exp-skills-input-${expIdx}`);
        if (!input) return;

        let parts = input.value.split(',').map(s => s.trim()).filter(Boolean);
        const skillLower = skill.toLowerCase();
        const existingIdx = parts.findIndex(p => p.toLowerCase() === skillLower);

        if (existingIdx > -1) {
            // Deselect
            parts.splice(existingIdx, 1);
        } else {
            // Select
            if (parts.length >= 3) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: '3 Skills Maximum',
                        text: 'You have already selected 3 key skills for this Expertise Area.',
                        confirmButtonColor: '#F59E0B',
                        timer: 2500,
                        timerProgressBar: true
                    });
                }
                return;
            }
            parts.push(skill);
        }

        input.value = parts.join(', ');
        handleKeySkillsInput(input);
    }

    function syncChoicePillsForInput(input) {
        const expIdx = input.dataset.expIdx;
        if (expIdx === undefined) return;
        const container = document.getElementById(`choice-pills-${expIdx}`);
        if (!container) return;

        const partsLower = input.value.split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
        container.querySelectorAll('.choice-skill-btn').forEach(btn => {
            const skillName = btn.dataset.skill;
            if (!skillName) return;
            const isActive = partsLower.includes(skillName.toLowerCase());
            const span = btn.querySelector('span') || btn;
            if (isActive) {
                btn.className = 'choice-skill-btn px-2.5 py-1 rounded-full text-[11px] border transition-all cursor-pointer bg-amber-500 text-slate-950 border-amber-500 shadow-2xs font-black';
                span.textContent = '✓ ' + skillName;
            } else {
                btn.className = 'choice-skill-btn px-2.5 py-1 rounded-full text-[11px] border transition-all cursor-pointer bg-white text-slate-600 border-slate-200 hover:border-amber-400 hover:text-slate-900 font-semibold';
                span.textContent = '+ ' + skillName;
            }
        });
    }

    function handleKeySkillsInput(input) {
        let val = input.value;
        const parts = val.split(',');
        
        // If more than 2 commas, truncate to 3 parts
        if (parts.length > 3) {
            val = parts.slice(0, 3).join(',');
            input.value = val;
        }

        const count = parts.map(s => s.trim()).filter(Boolean).length;
        const parent = input.closest('div');
        const badge = parent ? parent.querySelector('.key-skills-count-badge') : null;
        if (badge) {
            if (count >= 3) {
                badge.textContent = '3/3 Skills (Max)';
                badge.className = 'key-skills-count-badge text-[10px] font-black px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 transition-all';
            } else if (count === 2) {
                badge.textContent = '2/3 Skills';
                badge.className = 'key-skills-count-badge text-[10px] font-black px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-300 transition-all';
            } else if (count === 1) {
                badge.textContent = '1/3 Skills';
                badge.className = 'key-skills-count-badge text-[10px] font-black px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 transition-all';
            } else {
                badge.textContent = '0/3 Skills';
                badge.className = 'key-skills-count-badge text-[10px] font-black px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 border border-slate-200 transition-all';
            }
        }

        syncChoicePillsForInput(input);
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Sync user gender to MyAttire wear
        const genderSelect = document.getElementById('user-profile-gender-select');
        if (genderSelect && genderSelect.value) {
            syncGenderToAttire(genderSelect.value);
        }

        document.querySelectorAll('.key-skills-3-limit').forEach(input => {
            handleKeySkillsInput(input);
        });
    });

    // ==================== PHOTO ACTION MODAL & LIGHTBOX VIEWER ====================
    let currentActionPhotoType = 'cover'; // 'cover' or 'avatar'

    function openPhotoActionModal(type) {
        currentActionPhotoType = type;
        const modal = document.getElementById('photo-action-modal');
        const title = document.getElementById('photo-action-title');
        const subtitle = document.getElementById('photo-action-subtitle');
        const iconBadge = document.getElementById('photo-action-icon-badge');
        const previewImg = document.getElementById('photo-action-preview-img');
        const placeholderView = document.getElementById('photo-action-placeholder-view');
        const viewLabel = document.getElementById('view-photo-action-label');
        const uploadLabel = document.getElementById('upload-photo-action-label');

        if (type === 'cover') {
            if (title) title.textContent = 'Cover Banner Photo';
            if (subtitle) subtitle.textContent = 'View your cover photo or upload a new banner image';
            if (iconBadge) iconBadge.textContent = '🖼️';
            if (viewLabel) viewLabel.textContent = 'View Cover Photo';
            if (uploadLabel) uploadLabel.textContent = 'Upload New Cover';

            const coverImg = document.getElementById('header-cover-img');
            const coverContainer = document.getElementById('header-cover-container');
            const isGradient = coverContainer && coverContainer.style.background && !coverContainer.style.background.includes('url');

            if (isGradient) {
                if (previewImg) previewImg.classList.add('hidden');
                if (placeholderView) {
                    placeholderView.classList.remove('hidden');
                    placeholderView.innerHTML = '<span class="text-3xl mb-1">🎨</span><span class="text-xs font-bold text-slate-700">Custom Gradient Theme Active</span>';
                }
            } else if (coverImg && coverImg.src) {
                if (placeholderView) placeholderView.classList.add('hidden');
                if (previewImg) {
                    previewImg.classList.remove('hidden');
                    previewImg.src = coverImg.src;
                }
            }
        } else {
            if (title) title.textContent = 'Profile Photo';
            if (subtitle) subtitle.textContent = 'View your profile picture or upload a fresh headshot';
            if (iconBadge) iconBadge.textContent = '👤';
            if (viewLabel) viewLabel.textContent = 'View Profile Photo';
            if (uploadLabel) uploadLabel.textContent = 'Upload New Profile Photo';

            const avatarImg = document.getElementById('header-avatar-img');
            if (avatarImg && avatarImg.src) {
                if (placeholderView) placeholderView.classList.add('hidden');
                if (previewImg) {
                    previewImg.classList.remove('hidden');
                    previewImg.src = avatarImg.src;
                }
            } else {
                if (previewImg) previewImg.classList.add('hidden');
                if (placeholderView) {
                    placeholderView.classList.remove('hidden');
                    const placeholder = document.getElementById('header-avatar-placeholder');
                    const letter = placeholder ? placeholder.textContent.trim() : 'C';
                    placeholderView.innerHTML = `<div class="w-14 h-14 rounded-full bg-gradient-to-br from-amber-400 to-amber-600 text-slate-950 font-black text-2xl flex items-center justify-center shadow-md mb-1">${letter}</div><span class="text-[11px] font-bold text-slate-500">No profile photo uploaded yet</span>`;
                }
            }
        }

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closePhotoActionModal(e) {
        if (e && e.target !== e.currentTarget && !e.target.closest('button')) return;
        const modal = document.getElementById('photo-action-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function triggerUploadFromActionModal() {
        closePhotoActionModal();
        if (currentActionPhotoType === 'cover') {
            const input = document.getElementById('header-cover-input');
            if (input) input.click();
        } else {
            const input = document.getElementById('header-avatar-input');
            if (input) input.click();
        }
    }

    function viewPhotoFromActionModal() {
        closePhotoActionModal();
        openPhotoLightbox(currentActionPhotoType);
    }

    function openPhotoLightbox(type) {
        currentActionPhotoType = type;
        const modal = document.getElementById('photo-lightbox-modal');
        const title = document.getElementById('lightbox-title');
        const badgeIcon = document.getElementById('lightbox-badge-icon');
        const img = document.getElementById('lightbox-img');
        const gradientView = document.getElementById('lightbox-gradient-view');
        const placeholderView = document.getElementById('lightbox-placeholder-view');
        const openLink = document.getElementById('lightbox-open-link');

        if (type === 'cover') {
            if (title) title.textContent = 'Cover Banner Photo';
            if (badgeIcon) badgeIcon.textContent = '🖼️';

            const coverImg = document.getElementById('header-cover-img');
            const coverContainer = document.getElementById('header-cover-container');
            const isGradient = coverContainer && coverContainer.style.background && !coverContainer.style.background.includes('url');

            if (isGradient) {
                if (img) img.classList.add('hidden');
                if (placeholderView) placeholderView.classList.add('hidden');
                if (gradientView) {
                    gradientView.classList.remove('hidden');
                    gradientView.style.background = coverContainer.style.background;
                }
                if (openLink) openLink.classList.add('hidden');
            } else if (coverImg && coverImg.src) {
                if (gradientView) gradientView.classList.add('hidden');
                if (placeholderView) placeholderView.classList.add('hidden');
                if (img) {
                    img.classList.remove('hidden');
                    img.src = coverImg.src;
                }
                if (openLink) {
                    openLink.classList.remove('hidden');
                    openLink.href = coverImg.src;
                }
            }
        } else {
            if (title) title.textContent = 'Profile Photo';
            if (badgeIcon) badgeIcon.textContent = '👤';
            if (gradientView) gradientView.classList.add('hidden');

            const avatarImg = document.getElementById('header-avatar-img');
            if (avatarImg && avatarImg.src) {
                if (placeholderView) placeholderView.classList.add('hidden');
                if (img) {
                    img.classList.remove('hidden');
                    img.src = avatarImg.src;
                }
                if (openLink) {
                    openLink.classList.remove('hidden');
                    openLink.href = avatarImg.src;
                }
            } else {
                if (img) img.classList.add('hidden');
                if (openLink) openLink.classList.add('hidden');
                if (placeholderView) {
                    placeholderView.classList.remove('hidden');
                    placeholderView.classList.add('flex');
                    const placeholder = document.getElementById('header-avatar-placeholder');
                    const letter = placeholder ? placeholder.textContent.trim() : 'C';
                    const circle = document.getElementById('lightbox-placeholder-circle');
                    if (circle) circle.textContent = letter;
                }
            }
        }

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePhotoLightbox(e) {
        if (e && e.target !== e.currentTarget && !e.target.closest('button')) return;
        const modal = document.getElementById('photo-lightbox-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function triggerUploadFromLightbox() {
        closePhotoLightbox();
        if (currentActionPhotoType === 'cover') {
            const input = document.getElementById('header-cover-input');
            if (input) input.click();
        } else {
            const input = document.getElementById('header-avatar-input');
            if (input) input.click();
        }
    }

    // Global ESC key listener to close modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closePhotoActionModal();
            closePhotoLightbox();
        }
    });
</script>
@endsection