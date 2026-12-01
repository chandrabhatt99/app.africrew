@extends('layouts.app')

@section('content')
<div class="h-[calc(100vh-76px)] max-h-[calc(100vh-76px)] py-3 px-4 sm:px-6 lg:px-8 bg-slate-100/70 relative overflow-hidden flex items-center justify-center">
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-gradient-to-br from-amber-300/30 via-rose-300/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-gradient-to-tl from-pink-300/25 via-orange-200/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-5xl bg-white/95 backdrop-blur-md rounded-[32px] shadow-2xl shadow-slate-900/10 p-4 sm:p-5 lg:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7 items-stretch relative z-10 max-h-[calc(100vh-100px)]">
        <div class="lg:col-span-6 flex flex-col justify-between py-1 px-1 sm:px-2 space-y-3.5">
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-gradient-to-r from-orange-500/10 via-rose-500/10 to-pink-500/10 text-rose-600 text-[10px] font-black uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-gradient-to-r from-orange-500 to-rose-500 animate-pulse"></span>
                    <span>Admin Portal</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500 tracking-tight">
                    Admin System Sign In
                </h1>
                <p class="text-xs text-slate-500 leading-relaxed font-medium">Sign in to manage AfriCrew operations and administration.</p>
            </div>

            @if(session('status'))
                <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if(Auth::check() && !Auth::user()->is_admin)
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold flex items-center justify-between gap-2">
                    <div>
                        <span>Currently signed in as <strong>{{ Auth::user()->name }}</strong>.</span>
                        <div class="text-[11px] text-amber-700">Sign out before entering administrator credentials.</div>
                    </div>
                    <form method="POST" action="{{ Auth::user()->role === 'professional' ? route('staff.logout') : route('client.logout') }}" class="m-0 shrink-0">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-200 hover:bg-amber-300 text-amber-950 text-[11px] font-bold border-0 cursor-pointer">
                            Sign Out
                        </button>
                    </form>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-3">
                @csrf

                <div>
                    <label for="admin_email" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                        Email address <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" name="email" id="admin_email" value="{{ old('email') }}" required autofocus
                        placeholder="you@africrew.com"
                        class="w-full bg-slate-50/70 border border-slate-200/80 rounded-xl px-4 py-2.5 text-slate-900 text-sm placeholder-slate-400 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="admin_password" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 transition-colors">Forgot?</a>
                    </div>
                    <div class="relative">
                        <input type="password" name="password" id="admin_password" required
                            placeholder="••••••••"
                            class="w-full bg-slate-50/70 border border-slate-200/80 rounded-xl px-4 pr-11 py-2.5 text-slate-900 text-sm placeholder-slate-400 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                        <button type="button" onclick="togglePasswordVisibility('admin_password', this)" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none" aria-label="Show password">
                            <svg class="w-4 h-4 eye-open" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="w-4 h-4 eye-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 cursor-pointer text-slate-600 text-xs font-semibold select-none pt-0.5">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                    <span>Remember this device</span>
                </label>

                <button type="submit" class="w-full py-3 px-6 rounded-xl bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500 hover:from-orange-600 hover:via-rose-600 hover:to-pink-600 active:scale-[0.99] text-white font-black text-sm shadow-md shadow-rose-500/25 hover:shadow-lg hover:shadow-rose-500/35 transition-all flex items-center justify-center gap-2 cursor-pointer border-0 mt-2">
                    <span>Sign In to Admin Portal</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </form>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
                <a href="{{ route('staff.login') }}" class="font-bold text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-rose-600 hover:opacity-80">Staff &amp; Crew Login</a>
                <a href="{{ route('terms-conditions') }}" target="_blank" class="text-slate-400 hover:text-slate-600 hover:underline">
                    Terms &amp; Conditions
                </a>
            </div>
        </div>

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
            btn.setAttribute('aria-label', 'Hide password');
        } else {
            input.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
            btn.setAttribute('aria-label', 'Show password');
        }
    }
</script>
@endsection
