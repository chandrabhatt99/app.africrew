@php
    $profId = session('professional_id');
    $currentProf = $profId ? \App\Models\Professional::find($profId) : null;
    if (!$currentProf && Auth::check() && (Auth::user()->role === 'professional' || !in_array(Auth::user()->role, ['client', 'admin']))) {
        $currentProf = \App\Models\Professional::where('email', Auth::user()->email)->first();
        if ($currentProf && !$profId) {
            $profId = $currentProf->id;
            session(['professional_id' => $profId]);
        }
    }
    $isLoggedIn = !empty($currentProf);
    $rawUsername = $currentProf ? ($currentProf->username ?? (Auth::check() ? (Auth::user()->username ?? null) : null)) : (Auth::check() ? (Auth::user()->username ?? null) : null);
    $cleanUsername = !empty($rawUsername) ? ucfirst(strtolower(ltrim($rawUsername, '@'))) : null;
    $nameParts = $currentProf ? preg_split('/\s+/', trim($currentProf->full_name ?? '')) : (Auth::check() ? preg_split('/\s+/', trim(Auth::user()->name ?? '')) : []);
    $firstWordName = !empty($nameParts[0]) ? ucfirst(strtolower($nameParts[0])) : null;
    $userTopName = $cleanUsername ?: ($firstWordName ?: ($currentProf ? ($currentProf->full_name ?? 'Crew') : (Auth::check() ? Auth::user()->name : 'Crew Member')));
    $displayName = $userTopName;
    $username = $cleanUsername ?: ($currentProf ? ($currentProf->username ?? Str::slug(strtok($currentProf->full_name ?? 'User', ' '))) : null);
    $avatarUrl = $currentProf ? $currentProf->profile_photo_url : (Auth::check() ? Auth::user()->avatar : null);

    $isAuthRoute = request()->routeIs('client.login') || request()->routeIs('client.register') || request()->routeIs('staff.login') || request()->routeIs('admin.login');
    $isCrmPanel = !$isAuthRoute && (request()->routeIs('client.*') || request()->routeIs('professional.*') || request()->routeIs('messages') || request()->routeIs('connect') || request()->routeIs('support') || request()->routeIs('admin.*'));

    $pageTitle = 'Dashboard';
    if (request()->routeIs('client.dashboard')) {
        $pageTitle = 'Client Portal Dashboard';
    } elseif (request()->routeIs('professional.dashboard')) {
        $pageTitle = 'Crew Operations Dashboard';
    } elseif (request()->routeIs('messages') || request()->routeIs('professional.messages') || request()->routeIs('professional.message') || request()->routeIs('client.messages') || request()->routeIs('connect') || request()->routeIs('professional.connect')) {
        $pageTitle = 'Connect';
    } elseif (request()->routeIs('professional.shifts')) {
        $pageTitle = 'My Gigs';
    } elseif (request()->routeIs('professional.wallet')) {
        $pageTitle = 'MyWallet';
    } elseif (request()->routeIs('professional.profile')) {
        $pageTitle = 'MyProfile';
    } elseif (request()->routeIs('professional.notifications')) {
        $pageTitle = 'System Notifications';
    } elseif (request()->routeIs('professional.support') || request()->routeIs('support')) {
        $pageTitle = 'Support Desk & Dispute Center';
    } elseif (request()->routeIs('crew.index')) {
        $pageTitle = 'Vetted Crew Catalog';
    }

    // Role resolution
    $isAdmin = Auth::check() && (Auth::user()->is_admin || Auth::user()->role === 'admin');
    $isCrew = Auth::check() && !$isAdmin && (Auth::user()->role === 'professional' || $currentProf !== null);
    $isClient = Auth::check() && !$isAdmin && !$isCrew;
@endphp

@if($isCrmPanel)
    <!-- ========================================== -->
    <!-- 1. CRM WORKSPACE PANEL HEADER (IN-APP PORTAL) -->
    <!-- ========================================== -->
    <header id="crm-header" class="bg-white/95 backdrop-blur-md border-b border-slate-200/90 sticky top-0 z-40 shadow-2xs transition-colors duration-200">
        <div class="w-full px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between">
            
            <!-- Left: SideNav Toggle & Dynamic Page Title Breadcrumb -->
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" type="button" class="p-2 rounded-xl text-slate-700 hover:text-slate-950 hover:bg-slate-100 focus:outline-none transition-colors border border-slate-200/80" title="Toggle Side Navigation">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>

                <!-- Dynamic CRM Breadcrumb & Title -->
                <div class="flex items-center gap-2 min-w-0">
                    <span class="hidden sm:inline-block text-xs font-bold text-slate-400 whitespace-nowrap">AfriCrew Workspace</span>
                    <span class="hidden sm:inline-block text-xs text-slate-300">/</span>
                    <h1 class="text-xs sm:text-sm md:text-base font-black text-slate-950 tracking-tight m-0 leading-none whitespace-nowrap truncate">
                        {{ $pageTitle }}
                    </h1>
                </div>
            </div>

            <!-- Right: Notifications & Sleek User Profile Avatar Dropdown -->
            <div class="flex items-center gap-3 shrink-0">
                @if($isAdmin && (request()->routeIs('admin.*') || (!request()->routeIs('professional.*') && !request()->routeIs('client.*'))))
                    <!-- Admin Avatar Dropdown -->
                    <div class="relative" id="userMenuAdminCrm">
                        <button type="button" onclick="toggleUserMenu('AdminCrm')" class="flex items-center justify-center p-0.5 rounded-full hover:ring-2 hover:ring-amber-400 focus:outline-none transition-all cursor-pointer" title="{{ Auth::user()->name }}">
                            <div class="w-8 h-8 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs shadow-md border-2 border-amber-400">
                                A
                            </div>
                        </button>
                        <div id="userMenuDropdownAdminCrm" class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-200/90 rounded-2xl shadow-xl py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-black text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                <span class="inline-block text-[10px] font-black uppercase tracking-wider text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full mt-0.5">Administrator</span>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>👑</span> <span>Admin Portal</span>
                                </a>
                                <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>⚙️</span> <span>System Settings</span>
                                </a>
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                                        <span>🚪</span> <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif($isCrew)
                    <!-- Notifications Bell Icon -->
                    <a href="{{ route('professional.notifications') }}" class="relative p-2 rounded-xl text-slate-700 hover:bg-slate-100 focus:outline-none transition-all border border-slate-200/60" title="Notifications">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        <span class="w-4 h-4 rounded-full bg-amber-500 text-slate-950 font-black text-[9px] flex items-center justify-center absolute -top-1 -right-1 border-2 border-white shadow-xs">
                            3
                        </span>
                    </a>

                    <!-- Crew Avatar Dropdown -->
                    <div class="relative" id="userMenuCrewCrm">
                        <button type="button" onclick="toggleUserMenu('CrewCrm')" class="relative flex items-center justify-center p-0.5 rounded-full hover:ring-2 hover:ring-amber-400 focus:outline-none transition-all cursor-pointer" title="{{ $displayName }}">
                            @if($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-8 h-8 rounded-full object-cover border-2 border-amber-400 shadow-sm">
                            @else
                                <div class="w-8 h-8 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs shadow-sm border-2 border-amber-400">
                                    {{ strtoupper(substr($displayName ?? 'C', 0, 1)) }}
                                </div>
                            @endif
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white absolute bottom-0 right-0 shadow-xs"></span>
                        </button>
                        <div id="userMenuDropdownCrewCrm" class="hidden absolute right-0 mt-2 w-60 bg-white border border-slate-200/90 rounded-2xl shadow-xl py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center gap-3">
                                @if($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-9 h-9 rounded-full object-cover border border-amber-400 shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(substr($displayName ?? 'C', 0, 1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-slate-950 truncate">{{ $displayName }}</p>
                                    <span class="inline-block text-[10px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 mt-0.5 truncate max-w-full">
                                        {{ $currentProf->category ?? 'Crew Specialist' }}
                                    </span>
                                </div>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('professional.profile') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>👤</span> <span>MyProfile</span>
                                </a>
                                <a href="{{ route('professional.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>📊</span> <span>Operations Dashboard</span>
                                </a>
                                <a href="{{ route('professional.messages') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>💬</span> <span>Messages & Connect</span>
                                </a>
                                <a href="{{ route('professional.shifts') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>💼</span> <span>My Gigs</span>
                                </a>
                                <a href="{{ route('professional.wallet') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>💳</span> <span>MyWallet</span>
                                </a>
                                @if($currentProf)
                                    <a href="{{ route('crew.show', $currentProf->id) }}" target="_blank" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                        <span>🌐</span> <span>View Public CV</span>
                                    </a>
                                @endif
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('staff.logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                                        <span>🚪</span> <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif($isClient)
                    <!-- Client Avatar Dropdown -->
                    <div class="relative" id="userMenuClientCrm">
                        <button type="button" onclick="toggleUserMenu('ClientCrm')" class="relative flex items-center justify-center p-0.5 rounded-full hover:ring-2 hover:ring-amber-400 focus:outline-none transition-all cursor-pointer" title="{{ Auth::user()->name }}">
                            @if(Auth::check() && Auth::user()->avatar)
                                <img src="{{ Auth::user()->avatar }}" alt="{{ Auth::user()->name }}" class="w-8 h-8 rounded-full object-cover border-2 border-amber-400 shadow-sm">
                            @else
                                <div class="w-8 h-8 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs shadow-sm border-2 border-amber-400">
                                    {{ strtoupper(substr(Auth::check() ? Auth::user()->name : 'C', 0, 1)) }}
                                </div>
                            @endif
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white absolute bottom-0 right-0 shadow-xs"></span>
                        </button>
                        <div id="userMenuDropdownClientCrm" class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-200/90 rounded-2xl shadow-xl py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-black text-slate-950 truncate">{{ Auth::check() ? Auth::user()->name : 'Client' }}</p>
                                <span class="inline-block text-[10px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 mt-0.5">Client Account</span>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('client.profile') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>👤</span> <span>Profile Settings</span>
                                </a>
                                <a href="{{ route('client.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>📊</span> <span>Client Portal</span>
                                </a>
                                <a href="{{ route('hire.create') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>📋</span> <span>Post Crew Request</span>
                                </a>
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('client.logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                                        <span>🚪</span> <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </header>

@else

    <!-- ========================================== -->
    <!-- 2. PUBLIC WEBSITE MARKETING HEADER (HOMEPAGE/PUBLIC) -->
    <!-- ========================================== -->
    <!-- ========================================== -->
    <!-- 2. PUBLIC WEBSITE MARKETING HEADER (HOMEPAGE/PUBLIC) -->
    <!-- ========================================== -->
    <header id="public-header" class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100 shadow-2xs transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
            
            <!-- Left: Public Logo Branding -->
            <a href="{{ route('home') }}" class="flex items-center text-decoration-none group shrink-0">
                <img src="{{ asset('images/africrew_logo.jpg') }}" alt="AfriCrew - CREW CONNECT HUB" class="h-10 sm:h-11 w-auto object-contain group-hover:scale-105 transition-transform duration-200">
            </a>

            <!-- Center: Desktop Public Navigation Pill Capsule (Matching africrew.com) -->
            <nav class="hidden md:flex items-center bg-[#f0f3f8] rounded-full p-1.5 border border-slate-200/50 shadow-2xs gap-1">
                
                <!-- Home -->
                @if(request()->routeIs('home'))
                    <a href="{{ route('home') }}" class="bg-white text-slate-950 font-extrabold text-sm sm:text-base px-6 py-2 rounded-full shadow-xs border border-slate-200/40 text-decoration-none flex items-center justify-center transition-all">
                        Home
                    </a>
                @else
                    <a href="{{ route('home') }}" class="text-slate-700 hover:text-slate-950 font-bold text-sm sm:text-base px-4 sm:px-5 py-2 rounded-full hover:bg-white/50 transition-colors text-decoration-none">
                        Home
                    </a>
                @endif

                <!-- Hire Crew (In place of About Us) -->
                @if(request()->routeIs('crew.*'))
                    <a href="{{ route('crew.index') }}" class="bg-white text-slate-950 font-extrabold text-sm sm:text-base px-6 py-2 rounded-full shadow-xs border border-slate-200/40 text-decoration-none flex items-center justify-center transition-all">
                        Hire Crew
                    </a>
                @else
                    <a href="{{ route('crew.index') }}" class="text-slate-700 hover:text-slate-950 font-bold text-sm sm:text-base px-4 sm:px-5 py-2 rounded-full hover:bg-white/50 transition-colors text-decoration-none">
                        Hire Crew
                    </a>
                @endif

                <!-- Visa Hub / Hire Hub -->
                <a href="https://africrew.com/hire" class="text-slate-700 hover:text-slate-950 font-bold text-sm sm:text-base px-4 sm:px-5 py-2 rounded-full hover:bg-white/50 transition-colors text-decoration-none">
                    Hire Hub
                </a>

                <!-- Blog -->
                <a href="https://africrew.com/blog" target="_blank" rel="noopener noreferrer" class="text-slate-700 hover:text-slate-950 font-bold text-sm sm:text-base px-4 sm:px-5 py-2 rounded-full hover:bg-white/50 transition-colors text-decoration-none">
                    Blog
                </a>

                <!-- Contact Us -->
                <a href="#contact" class="text-slate-700 hover:text-slate-950 font-bold text-sm sm:text-base px-4 sm:px-5 py-2 rounded-full hover:bg-white/50 transition-colors text-decoration-none">
                    Contact Us
                </a>
            </nav>

            <!-- Right: Clean Profile Avatar Dropdown / Login CTAs -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @if($isAdmin)
                    <!-- Admin Avatar Dropdown -->
                    <div class="relative" id="userMenuAdmin">
                        <button type="button" onclick="toggleUserMenu('Admin')" class="flex items-center justify-center p-0.5 rounded-full hover:ring-2 hover:ring-amber-400 focus:outline-none transition-all cursor-pointer" title="{{ Auth::user()->name }}">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs sm:text-sm shadow-md border-2 border-amber-400">
                                A
                            </div>
                        </button>
                        <div id="userMenuDropdownAdmin" class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-200/90 rounded-2xl shadow-xl py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-black text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                <span class="inline-block text-[10px] font-black uppercase tracking-wider text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full mt-0.5">Administrator</span>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>👑</span> <span>Admin Portal</span>
                                </a>
                                <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>⚙️</span> <span>System Settings</span>
                                </a>
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                                        <span>🚪</span> <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif($isCrew)
                    <!-- Crew Avatar Dropdown -->
                    <div class="relative" id="userMenuCrew">
                        <button type="button" onclick="toggleUserMenu('Crew')" class="relative flex items-center justify-center p-0.5 rounded-full hover:ring-2 hover:ring-amber-400 focus:outline-none transition-all cursor-pointer" title="{{ $displayName }}">
                            @if($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover border-2 border-amber-400 shadow-sm">
                            @else
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs sm:text-sm shadow-sm border-2 border-amber-400">
                                    {{ strtoupper(substr($displayName ?? 'C', 0, 1)) }}
                                </div>
                            @endif
                            <span class="w-3 h-3 rounded-full bg-emerald-500 border-2 border-white absolute bottom-0 right-0 shadow-xs"></span>
                        </button>
                        <div id="userMenuDropdownCrew" class="hidden absolute right-0 mt-2 w-60 bg-white border border-slate-200/90 rounded-2xl shadow-xl py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center gap-3">
                                @if($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="{{ $displayName }}" class="w-9 h-9 rounded-full object-cover border border-amber-400 shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(substr($displayName ?? 'C', 0, 1)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-slate-950 truncate">{{ $displayName }}</p>
                                    <span class="inline-block text-[10px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 mt-0.5 truncate max-w-full">
                                        {{ $currentProf->category ?? 'Crew Specialist' }}
                                    </span>
                                </div>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('professional.profile') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>👤</span> <span>MyProfile</span>
                                </a>
                                <a href="{{ route('professional.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>📊</span> <span>Operations Dashboard</span>
                                </a>
                                <a href="{{ route('professional.messages') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>💬</span> <span>Messages & Connect</span>
                                </a>
                                <a href="{{ route('professional.shifts') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>💼</span> <span>My Gigs</span>
                                </a>
                                <a href="{{ route('professional.wallet') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>💳</span> <span>MyWallet</span>
                                </a>
                                @if($currentProf)
                                    <a href="{{ route('crew.show', $currentProf->id) }}" target="_blank" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                        <span>🌐</span> <span>View Public CV</span>
                                    </a>
                                @endif
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('staff.logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                                        <span>🚪</span> <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif($isClient)
                    <!-- Client Avatar Dropdown -->
                    <div class="relative" id="userMenuClient">
                        <button type="button" onclick="toggleUserMenu('Client')" class="relative flex items-center justify-center p-0.5 rounded-full hover:ring-2 hover:ring-amber-400 focus:outline-none transition-all cursor-pointer" title="{{ Auth::user()->name }}">
                            @if(Auth::check() && Auth::user()->avatar)
                                <img src="{{ Auth::user()->avatar }}" alt="{{ Auth::user()->name }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-full object-cover border-2 border-amber-400 shadow-sm">
                            @else
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-900 text-amber-400 font-black flex items-center justify-center text-xs sm:text-sm shadow-sm border-2 border-amber-400">
                                    {{ strtoupper(substr(Auth::check() ? Auth::user()->name : 'C', 0, 1)) }}
                                </div>
                            @endif
                            <span class="w-3 h-3 rounded-full bg-emerald-500 border-2 border-white absolute bottom-0 right-0 shadow-xs"></span>
                        </button>
                        <div id="userMenuDropdownClient" class="hidden absolute right-0 mt-2 w-56 bg-white border border-slate-200/90 rounded-2xl shadow-xl py-2 z-50">
                            <div class="px-4 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-black text-slate-950 truncate">{{ Auth::check() ? Auth::user()->name : 'Client' }}</p>
                                <span class="inline-block text-[10px] font-bold text-amber-800 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 mt-0.5">Client Account</span>
                            </div>
                            <div class="py-1">
                                <a href="{{ route('client.profile') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>👤</span> <span>Profile Settings</span>
                                </a>
                                <a href="{{ route('client.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>📊</span> <span>Client Portal</span>
                                </a>
                                <a href="{{ route('hire.create') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-slate-700 hover:text-slate-950 hover:bg-slate-50 transition-colors text-decoration-none">
                                    <span>📋</span> <span>Post Crew Request</span>
                                </a>
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('client.logout') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors text-left cursor-pointer">
                                        <span>🚪</span> <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('client.login') }}" class="px-4 lg:px-5 py-2.5 rounded-full border border-slate-200/90 hover:border-slate-300 bg-white hover:bg-slate-50 text-slate-800 hover:text-slate-950 font-bold text-xs lg:text-sm text-decoration-none flex items-center gap-1.5 lg:gap-2 shadow-2xs hover:shadow-xs transition-all duration-200 whitespace-nowrap">
                        <svg class="w-4 h-4 text-slate-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <span>Client Login</span>
                    </a>
                    <a href="{{ route('staff.login') }}" class="rounded-full px-5 lg:px-6 py-2.5 text-white font-extrabold text-xs lg:text-sm bg-gradient-to-r from-amber-400 via-rose-500 to-pink-500 hover:opacity-95 shadow-md shadow-rose-500/25 hover:scale-[1.02] active:scale-[0.98] transition-all duration-200 text-decoration-none whitespace-nowrap flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        <span>Crew Login</span>
                    </a>
                @endif

                <!-- Mobile Hamburger Navigation Toggle -->
                <button onclick="togglePublicMobileNav()" type="button" class="md:hidden p-2 rounded-xl text-slate-700 hover:bg-slate-100 border border-slate-200 focus:outline-none ml-1" aria-label="Open Navigation">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
            </div>

        </div>

        <!-- Mobile Public Navigation Dropdown Drawer -->
        <div id="public-mobile-nav" class="hidden md:hidden border-t border-slate-200 bg-white px-5 pt-3 pb-6 space-y-3 shadow-xl">
            <nav class="flex flex-col space-y-1.5 text-sm font-bold text-slate-800">
                <a href="{{ route('home') }}" class="px-4 py-2.5 rounded-xl flex items-center justify-between {{ request()->routeIs('home') ? 'bg-slate-100 text-slate-950 font-black' : 'hover:bg-slate-50' }} text-decoration-none">
                    <span>Home</span>
                </a>
                <a href="{{ route('crew.index') }}" class="px-4 py-2.5 rounded-xl flex items-center justify-between {{ request()->routeIs('crew.*') ? 'bg-slate-100 text-slate-950 font-black' : 'hover:bg-slate-50' }} text-decoration-none">
                    <span>Hire Crew</span>
                </a>
                <a href="https://africrew.com/hire" class="px-4 py-2.5 rounded-xl flex items-center justify-between hover:bg-slate-50 text-decoration-none">
                    <span>Hire Hub</span>
                </a>
                <a href="https://africrew.com/blog" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-xl hover:bg-slate-50 text-decoration-none">
                    <span>Blog</span>
                </a>
                <a href="#contact" onclick="togglePublicMobileNav()" class="px-4 py-2.5 rounded-xl hover:bg-slate-50 text-decoration-none">
                    <span>Contact Us</span>
                </a>
            </nav>
            
            <div class="pt-3 border-t border-slate-100 flex flex-col gap-2.5">
                @if($isAdmin)
                    <a href="{{ route('admin.dashboard') }}" class="w-full text-center py-2.5 rounded-xl bg-slate-900 text-amber-400 font-black text-xs text-decoration-none">Go to Admin Portal</a>
                    <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="w-full text-center py-2 rounded-xl bg-rose-50 text-rose-600 font-bold text-xs border border-rose-200">Sign Out</button>
                    </form>
                @elseif($isCrew)
                    <a href="{{ route('professional.profile') }}" class="w-full text-center py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-amber-500 to-amber-600 text-slate-950 font-black text-xs text-decoration-none">MyProfile</a>
                    <form method="POST" action="{{ route('staff.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="w-full text-center py-2 rounded-xl bg-rose-50 text-rose-600 font-bold text-xs border border-rose-200">Sign Out</button>
                    </form>
                @elseif($isClient)
                    <a href="{{ route('client.dashboard') }}" class="w-full text-center py-2.5 rounded-xl bg-amber-500 text-slate-950 font-black text-xs text-decoration-none">Go to Client Portal</a>
                    <form method="POST" action="{{ route('client.logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="w-full text-center py-2 rounded-xl bg-rose-50 text-rose-600 font-bold text-xs border border-rose-200">Sign Out</button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('client.login') }}" class="text-center py-2.5 rounded-xl bg-slate-100 text-slate-900 font-bold text-xs text-decoration-none border border-slate-200">Client Login</a>
                        <a href="{{ route('staff.login') }}" class="text-center py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-rose-500 to-pink-500 hover:opacity-95 text-white font-bold text-xs text-decoration-none shadow-xs">Crew Login</a>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <!-- Top Spacer to compensate for fixed header -->
    <div class="h-[76px] sm:h-[84px] shrink-0 pointer-events-none"></div>

    <script>
        function togglePublicMobileNav() {
            const nav = document.getElementById('public-mobile-nav');
            if (nav) nav.classList.toggle('hidden');
        }

        function toggleUserMenu(role) {
            const dropdown = document.getElementById('userMenuDropdown' + role);
            if (!dropdown) return;
            const isHidden = dropdown.classList.contains('hidden');
            document.querySelectorAll('[id^="userMenuDropdown"]').forEach(d => d.classList.add('hidden'));
            if (isHidden) {
                dropdown.classList.remove('hidden');
            }
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('[id^="userMenu"]')) {
                document.querySelectorAll('[id^="userMenuDropdown"]').forEach(d => d.classList.add('hidden'));
            }
        });
    </script>
@endif
