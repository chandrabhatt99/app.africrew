@extends('layouts.app')

@section('content')
<div class="h-[calc(100vh-76px)] max-h-[calc(100vh-76px)] py-3 px-4 sm:px-6 lg:px-8 bg-slate-100/70 relative overflow-hidden flex items-center justify-center">
    <!-- Ambient Backdrop Soft Glows -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-gradient-to-br from-amber-300/30 via-rose-300/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-gradient-to-tl from-pink-300/25 via-orange-200/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>

    <!-- Master Single-Screen Card Container (No outer border, seamless floating card) -->
    <div class="w-full max-w-5xl bg-white/95 backdrop-blur-md rounded-[32px] shadow-2xl shadow-slate-900/10 p-4 sm:p-5 lg:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7 items-stretch relative z-10 max-h-[calc(100vh-100px)]">
        
        <!-- LEFT COLUMN: Form Side (6 cols on lg) -->
        <div class="lg:col-span-6 flex flex-col justify-between py-1 px-1 sm:px-2 space-y-3.5">
            
            <!-- Form Header Directly at Top (Top bar removed) -->
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-gradient-to-r from-orange-500/10 via-rose-500/10 to-pink-500/10 text-rose-600 text-[10px] font-black uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-gradient-to-r from-orange-500 to-rose-500 animate-pulse"></span>
                    <span>Crew Portal</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Welcome <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500">back</span>
                </h1>
                <p class="text-xs text-slate-500 leading-relaxed font-medium">Sign in to your crew portal to access shifts and wallet.</p>
            </div>

            <!-- Alerts (Compact) -->
            @if(session('status_interview_scheduled'))
                <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs space-y-1">
                    <div class="font-extrabold flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                        <span>🎙️ Interview: {{ session('interview_date') }} at {{ session('interview_time') }}</span>
                    </div>
                    @if(session('interview_link'))
                        <a href="{{ session('interview_link') }}" target="_blank" class="text-amber-800 font-bold underline text-[11px] block">Join Online ↗</a>
                    @endif
                </div>
            @endif

            @if(session('status_rejected'))
                <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold">
                    <span>❌ Application not approved by AfriCrew vetting team.</span>
                </div>
            @endif

            @if(session('status_check_success') || session('success'))
                <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">
                    <span>✓ {{ session('status_check_success') ?? session('success') }}</span>
                </div>
            @endif

            @if(session('error') || $errors->any())
                <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                    <span>⚠️ {{ session('error') ?? $errors->first() }}</span>
                </div>
            @endif

            <!-- Form -->
            <form method="POST" action="{{ route('staff.login.submit') }}" class="space-y-3">
                @csrf

                <div>
                    <label for="email" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                        Email address <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" id="email" value="{{ old('email', old('status_email')) }}" required autofocus
                        placeholder="you@africrew.com"
                        class="w-full bg-slate-50/70 border border-slate-200/80 rounded-xl px-4 py-2.5 text-slate-900 text-sm placeholder-slate-400 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 transition-colors">Forgot?</a>
                    </div>
                    <div class="relative">
                        <input type="password" name="password" id="password" required
                            placeholder="••••••••"
                            class="w-full bg-slate-50/70 border border-slate-200/80 rounded-xl px-4 pr-11 py-2.5 text-slate-900 text-sm placeholder-slate-400 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Submit Button: Signature Brand Gradient Button -->
                <button type="submit" class="w-full py-3 px-6 rounded-xl bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500 hover:from-orange-600 hover:via-rose-600 hover:to-pink-600 active:scale-[0.99] text-white font-black text-sm shadow-md shadow-rose-500/25 hover:shadow-lg hover:shadow-rose-500/35 transition-all flex items-center justify-center gap-2 cursor-pointer border-0 mt-2">
                    <span>Sign In</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </form>

            <!-- Social Auth Pill Buttons with Gradient Border Line -->
            <div class="grid grid-cols-2 gap-3 pt-0.5">
                <a href="{{ route('social.redirect', ['provider' => 'google', 'type' => 'staff']) }}" 
                    class="p-[1px] rounded-xl bg-gradient-to-r from-slate-200 via-slate-200 to-slate-200 hover:from-orange-400 hover:via-rose-400 hover:to-pink-400 transition-all text-decoration-none group shadow-2xs">
                    <div class="bg-white group-hover:bg-rose-50/30 rounded-[11px] py-2 px-3 flex items-center justify-center gap-2 text-xs font-bold text-slate-700 transition-colors">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Google</span>
                    </div>
                </a>

                <a href="{{ route('social.redirect', ['provider' => 'linkedin', 'type' => 'staff']) }}" 
                    class="p-[1px] rounded-xl bg-gradient-to-r from-slate-200 via-slate-200 to-slate-200 hover:from-orange-400 hover:via-rose-400 hover:to-pink-400 transition-all text-decoration-none group shadow-2xs">
                    <div class="bg-white group-hover:bg-rose-50/30 rounded-[11px] py-2 px-3 flex items-center justify-center gap-2 text-xs font-bold text-slate-700 transition-colors">
                        <svg class="w-3.5 h-3.5 fill-[#0A66C2] shrink-0" viewBox="0 0 24 24">
                            <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                        </svg>
                        <span>LinkedIn</span>
                    </div>
                </a>
            </div>

            <!-- Bottom Row: Sign Up & Terms -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
                <div>
                    <span>Don't have an account?</span>
                    <a href="{{ route('crew.create') }}" class="font-black text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-rose-600 hover:opacity-80 ml-1">Sign Up</a>
                </div>
                <a href="{{ route('terms-conditions') }}" target="_blank" class="text-slate-400 hover:text-slate-600 hover:underline">
                    Terms & Conditions
                </a>
            </div>

        </div>

        <!-- RIGHT COLUMN: Image Showcase (6 cols on lg) -->
        <div class="lg:col-span-6 rounded-[24px] overflow-hidden relative min-h-[340px] lg:min-h-full bg-slate-900 shadow-inner">
            <img src="{{ asset('images/hero_event_ushers.jpg') }}" alt="AfriCrew Event Production" class="absolute inset-0 w-full h-full object-cover">
        </div>

    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        const eyeOpen = btn.querySelector('.eye-open');
        const eyeClosed = btn.querySelector('.eye-closed');
        if (input.type === 'password') {
            input.type = 'text';
            eyeOpen.classList.add('hidden');
            eyeClosed.classList.remove('hidden');
        } else {
            input.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
        }
    }
</script>
@endsection
