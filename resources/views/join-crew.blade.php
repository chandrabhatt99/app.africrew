@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@25.12.2/build/css/intlTelInput.css">
<style>
    .iti {
        display: block;
        width: 100%;
    }

    #crew-phone-input {
        box-sizing: border-box;
        height: 46px;
        padding-left: 112px !important;
        padding-right: 16px !important;
    }

    .iti__country-container {
        padding: 4px;
    }

    .iti__selected-country {
        height: 100%;
        border-right: 1px solid #e2e8f0;
        border-radius: 0.75rem 0 0 0.75rem;
    }

    /* Subtle custom scrollbar for terms */
    #terms-scroll-container::-webkit-scrollbar {
        width: 4px;
    }
    #terms-scroll-container::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
</style>

<div class="min-h-[calc(100vh-76px)] py-4 sm:py-6 px-4 sm:px-6 lg:px-8 bg-slate-100/70 relative overflow-hidden flex items-center justify-center">
    <!-- Ambient Backdrop Soft Glows -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-gradient-to-br from-amber-300/30 via-rose-300/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-gradient-to-tl from-pink-300/25 via-orange-200/20 to-transparent rounded-full blur-3xl pointer-events-none"></div>

    <!-- Master Card Container (Outer border removed, seamless floating card) -->
    <div class="w-full max-w-6xl bg-white/95 backdrop-blur-md rounded-[36px] shadow-2xl shadow-slate-900/10 p-4 sm:p-6 lg:p-7 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-stretch relative z-10 my-auto">
        
        <!-- LEFT COLUMN: Registration Form (7 cols on lg) -->
        <div class="lg:col-span-7 flex flex-col justify-between py-1 px-1 sm:px-2 space-y-3.5">
            
            <!-- Form Header Directly at Top (No toggle, no duplicate logo bar) -->
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-gradient-to-r from-orange-500/10 via-rose-500/10 to-pink-500/10 text-rose-600 text-[10px] font-black uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-gradient-to-r from-orange-500 to-rose-500 animate-pulse"></span>
                    <span>Join AfriCrew</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Create an <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500">account</span>
                </h1>
                <p class="text-xs text-slate-500 leading-relaxed font-medium">Join Africa's premier verified event crew network.</p>
            </div>

            <!-- Error Summary (Compact) -->
            <div id="crew-ajax-error" class="hidden rounded-xl bg-rose-50 border border-rose-200 p-3 text-rose-800 text-xs shadow-2xs space-y-1">
                <div class="font-bold text-rose-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Please correct the following:</span>
                </div>
                <ul id="crew-ajax-error-list" class="list-disc pl-5 space-y-0.5"></ul>
            </div>

            @if($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-rose-800 text-xs shadow-2xs space-y-1">
                    <div class="font-bold text-rose-900 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Please correct the following:</span>
                    </div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(session('error'))
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold shadow-2xs">
                    <span>⚠️ {{ session('error') }}</span>
                </div>
            @endif

            <!-- Registration Form -->
            <form id="crew-registration-form" method="POST" action="{{ route('crew.store') }}" class="space-y-3">
                @csrf

                <!-- ROW 1: Full Name, Username & Primary Crew Category (All 3 in 1 Row) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <!-- Full Name -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="e.g. Jane Doe"
                            class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 placeholder-slate-400 text-sm rounded-xl px-3 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                    </div>

                    <!-- Username / Handle with Live Digital CV Indicator -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                Username <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[10px] font-mono text-rose-600 font-bold truncate max-w-[130px]" title="Live Digital CV handle">
                                africrew.com/<span id="shortlink-handle">{{ old('username') ?: 'handle' }}</span>
                            </span>
                        </div>
                        <div class="relative">
                            <input type="text" id="username-input" name="username" value="{{ old('username') }}" required placeholder="e.g. janedoe"
                                oninput="onUsernameInput(this.value)"
                                class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 placeholder-slate-400 text-sm rounded-xl px-3 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium font-mono">
                            <div id="username-status-spinner" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400">
                                ⏳
                            </div>
                        </div>
                        <div id="username-validation-msg" class="text-[10px] font-bold mt-0.5 min-h-[14px]"></div>
                    </div>

                    <!-- Primary Crew Category -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Primary Category <span class="text-rose-500">*</span>
                        </label>
                        <select name="category" id="crew-category-select" required class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 text-sm rounded-xl px-3 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                            <option value="" disabled {{ old('category') ? '' : 'selected' }}>-- Select a Category --</option>
                            @if(isset($categories) && $categories->count() > 0)
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->name }}" {{ old('category') == $cat->name ? 'selected' : '' }}>
                                        {{ $cat->icon ? $cat->icon . ' ' : '' }}{{ $cat->name }}
                                    </option>
                                @endforeach
                            @else
                                <option value="Event Ushers" {{ old('category') === 'Event Ushers' ? 'selected' : '' }}>⚡ Event Ushers</option>
                                <option value="VIP Hostesses" {{ old('category') === 'VIP Hostesses' ? 'selected' : '' }}>👑 VIP Hostesses</option>
                                <option value="Security & Bouncers" {{ old('category') === 'Security & Bouncers' ? 'selected' : '' }}>🛡️ Security & Bouncers</option>
                                <option value="Mixologists & Bartenders" {{ old('category') === 'Mixologists & Bartenders' ? 'selected' : '' }}>🍸 Mixologists & Bartenders</option>
                                <option value="Protocol Officers" {{ old('category') === 'Protocol Officers' ? 'selected' : '' }}>🏛️ Protocol Officers</option>
                                <option value="Brand Ambassadors" {{ old('category') === 'Brand Ambassadors' ? 'selected' : '' }}>🌟 Brand Ambassadors</option>
                                <option value="Sound & Stage Technicians" {{ old('category') === 'Sound & Stage Technicians' ? 'selected' : '' }}>🔊 Sound & Stage Technicians</option>
                                <option value="Event Photographers" {{ old('category') === 'Event Photographers' ? 'selected' : '' }}>📷 Event Photographers</option>
                            @endif
                        </select>
                    </div>
                </div>

                <!-- ROW 2: Email & Phone Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Email Address <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="jane@example.com"
                            class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 placeholder-slate-400 text-sm rounded-xl px-3.5 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Phone Number <span class="text-rose-500">*</span>
                        </label>
                        <input type="tel" id="crew-phone-input" required inputmode="tel" autocomplete="tel" placeholder="Phone number"
                            class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 placeholder-slate-400 text-sm rounded-xl px-3.5 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                        <input type="hidden" id="crew-phone-number" name="phone" value="{{ old('phone') }}">
                        <input type="hidden" id="crew-phone-country" name="phone_country_iso2" value="{{ old('phone_country_iso2', 'KE') }}">
                        <p id="crew-phone-error" class="mt-0.5 text-xs text-rose-600 font-bold" aria-live="polite"></p>
                    </div>
                </div>

                <!-- ROW 3: Password & Confirm Password Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Password <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password" name="password" data-password-strength required minlength="8" placeholder="Min. 8 chars"
                                class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 placeholder-slate-400 text-sm rounded-xl px-3.5 pr-11 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                            @include('components.password-visibility', ['inputId' => 'password'])
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Confirm Password <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Repeat password"
                                class="w-full bg-slate-50/70 border border-slate-200/80 text-slate-900 placeholder-slate-400 text-sm rounded-xl px-3.5 pr-11 py-2 outline-none focus:bg-white focus:border-rose-400 focus:ring-4 focus:ring-rose-400/10 shadow-2xs transition-all font-medium">
                            @include('components.password-visibility', ['inputId' => 'password_confirmation', 'label' => 'password confirmation'])
                        </div>
                    </div>
                </div>

                @include('components.password-strength-checklist', ['inputId' => 'password'])

                <!-- Terms & Conditions Scrollable Box -->
                <div class="space-y-1.5 pt-1.5">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-600">
                        <span class="flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-gradient-to-r from-orange-500 to-rose-500"></span>
                            Member Terms & Agreement
                        </span>
                        <span id="scroll-hint-badge" class="text-[10px] text-rose-700 bg-rose-50/90 px-2 py-0.5 rounded-full font-bold">
                            Scroll to bottom to agree
                        </span>
                    </div>

                    <div id="terms-scroll-container" onscroll="checkTermsScroll(this)"
                        class="h-16 overflow-y-auto bg-slate-50/80 border border-slate-200/60 rounded-xl p-2.5 text-[11px] text-slate-600 space-y-1 leading-relaxed">
                        <p class="font-bold text-slate-800">AfriCrew Member Agreement Highlights:</p>
                        <p>1. <strong>Verification:</strong> Profiles are reviewed and vetted by AfriCrew before activation for public discovery and client bookings.</p>
                        <p>2. <strong>Professional Integrity:</strong> Accurate experience records and professional conduct are mandatory on all assignments.</p>
                        <p>3. <strong>Escrow Protection:</strong> Shift payments are held in escrow and released directly to your verified payout account upon successful gig completion.</p>
                        <p class="font-bold text-rose-600">--- End of Agreement. Thank you for joining AfriCrew! ---</p>
                    </div>

                    <div class="pt-0.5">
                        <label class="flex items-start gap-2 cursor-pointer select-none">
                            <input type="checkbox" id="terms-checkbox" name="terms" value="1" disabled onchange="toggleSubmitButton()"
                                class="mt-0.5 w-3.5 h-3.5 text-rose-500 border-slate-300 rounded focus:ring-rose-400 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span class="text-[11px] text-slate-600 leading-tight font-medium">
                                I accept the <a href="{{ route('terms-conditions') }}" target="_blank" class="text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-rose-600 font-bold hover:underline">Terms & Conditions</a> and <a href="{{ route('privacy-policy') }}" target="_blank" class="text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-rose-600 font-bold hover:underline">Privacy Policy</a>.
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Submit Button: Signature Brand Gradient Button with Glow -->
                <button type="submit" id="submit-btn" disabled 
                    class="w-full py-3 px-6 rounded-xl bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500 hover:from-orange-600 hover:via-rose-600 hover:to-pink-600 active:scale-[0.99] text-white font-black text-sm shadow-md shadow-rose-500/25 hover:shadow-lg hover:shadow-rose-500/35 transition-all flex items-center justify-center gap-2 cursor-pointer border-0 mt-1 disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none">
                    <span>Create Account</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </form>

            <!-- Social Sign Up Buttons with Gradient Border Line -->
            <div class="grid grid-cols-2 gap-3 pt-0.5">
                <!-- Google with Gradient Border -->
                <a href="{{ route('social.redirect', ['provider' => 'google', 'type' => 'staff']) }}" data-social-signup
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

                <!-- LinkedIn with Gradient Border -->
                <a href="{{ route('social.redirect', ['provider' => 'linkedin', 'type' => 'staff']) }}" data-social-signup
                    class="p-[1px] rounded-xl bg-gradient-to-r from-slate-200 via-slate-200 to-slate-200 hover:from-orange-400 hover:via-rose-400 hover:to-pink-400 transition-all text-decoration-none group shadow-2xs">
                    <div class="bg-white group-hover:bg-rose-50/30 rounded-[11px] py-2 px-3 flex items-center justify-center gap-2 text-xs font-bold text-slate-700 transition-colors">
                        <svg class="w-3.5 h-3.5 fill-[#0A66C2] shrink-0" viewBox="0 0 24 24">
                            <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                        </svg>
                        <span>LinkedIn</span>
                    </div>
                </a>
            </div>

            <!-- Bottom Row: Sign In & Terms -->
            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
                <div>
                    <span>Already registered?</span>
                    <a href="{{ route('staff.login') }}" class="font-black text-transparent bg-clip-text bg-gradient-to-r from-orange-600 to-rose-600 hover:opacity-80 ml-1">Sign In</a>
                </div>
                <a href="{{ route('terms-conditions') }}" target="_blank" class="text-slate-400 hover:text-slate-600 hover:underline">
                    Terms & Conditions
                </a>
            </div>

        </div>

        <!-- RIGHT COLUMN: IMAGE ONLY (5 cols on lg) -->
        <div class="lg:col-span-5 rounded-[28px] overflow-hidden relative min-h-[380px] lg:min-h-full bg-slate-900 shadow-inner flex flex-col justify-between p-6">
            <!-- Full Bleed Photography (Image Only) -->
            <img src="{{ asset('images/hero_event_ushers.jpg') }}" alt="AfriCrew Event Production" class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-black/20 pointer-events-none"></div>

            <!-- Close / Home Link at Top Right -->
            <div class="relative z-10 flex justify-end">
                <a href="{{ route('home') }}" class="w-8 h-8 rounded-full bg-black/40 hover:bg-gradient-to-r hover:from-orange-500 hover:to-rose-500 backdrop-blur-md text-white flex items-center justify-center text-xs font-bold transition-all text-decoration-none shadow-sm" title="Back to Homepage">
                    ✕
                </a>
            </div>

            <!-- Clean Bottom Ambient Overlay -->
            <div class="relative z-10"></div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.12.2/build/js/intlTelInput.min.js"></script>
<script>
    let usernameTimeout = null;

    function onUsernameInput(val) {
        const handleSpan = document.getElementById('shortlink-handle');
        const validationMsg = document.getElementById('username-validation-msg');
        const spinner = document.getElementById('username-status-spinner');
        
        const cleanVal = val.trim().toLowerCase().replace(/[^a-z0-9_\-]/g, '');
        handleSpan.innerText = cleanVal || 'handle';

        if (!val.trim()) {
            validationMsg.innerText = '';
            return;
        }

        spinner.classList.remove('hidden');
        clearTimeout(usernameTimeout);

        usernameTimeout = setTimeout(() => {
            fetch(`/api/check-username?username=${encodeURIComponent(val.trim())}`)
                .then(res => res.json())
                .then(data => {
                    spinner.classList.add('hidden');
                    if (data.valid) {
                        validationMsg.className = 'text-[10px] font-bold text-emerald-600';
                        validationMsg.innerText = '✓ Available';
                    } else {
                        validationMsg.className = 'text-[10px] font-bold text-rose-600';
                        validationMsg.innerText = '✕ ' + data.message;
                    }
                })
                .catch(() => {
                    spinner.classList.add('hidden');
                });
        }, 400);
    }

    function checkTermsScroll(elem) {
        const scrollBottom = elem.scrollHeight - elem.scrollTop - elem.clientHeight;
        const checkbox = document.getElementById('terms-checkbox');
        const hintBadge = document.getElementById('scroll-hint-badge');

        if (scrollBottom <= 10) {
            checkbox.disabled = false;
            hintBadge.className = 'text-[10px] text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full font-bold';
            hintBadge.innerText = '✓ Unlocked! Please tick checkbox';
        }
    }

    function toggleSubmitButton() {
        const checkbox = document.getElementById('terms-checkbox');
        const submitBtn = document.getElementById('submit-btn');
        submitBtn.disabled = !checkbox.checked;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const phoneInput = document.getElementById('crew-phone-input');
        const phoneNumber = document.getElementById('crew-phone-number');
        const phoneCountry = document.getElementById('crew-phone-country');
        const phoneError = document.getElementById('crew-phone-error');
        const form = document.getElementById('crew-registration-form');
        const categorySelect = document.getElementById('crew-category-select');

        document.querySelectorAll('[data-social-signup]').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (!categorySelect.value) {
                    event.preventDefault();
                    categorySelect.reportValidity();
                    return;
                }

                const destination = new URL(link.href, window.location.origin);
                destination.searchParams.set('category', categorySelect.value);
                link.href = destination.toString();
            });
        });

        if (!window.intlTelInput) {
            phoneError.textContent = 'The country selector could not be loaded. Please refresh the page and try again.';
            form.querySelector('[type="submit"]').disabled = true;
            return;
        }

        const phoneInputInstance = window.intlTelInput(phoneInput, {
            initialCountry: phoneCountry.value.toLowerCase(),
            separateDialCode: true,
            nationalMode: true,
            countrySearch: true,
            showFlags: true,
            validationNumberType: null,
            loadUtils: () => import('https://cdn.jsdelivr.net/npm/intl-tel-input@25.12.2/build/js/utils.js'),
        });

        phoneInputInstance.promise.then(() => {
            if (phoneNumber.value) {
                phoneInputInstance.setNumber(phoneNumber.value);
            }
        });

        phoneInput.addEventListener('countrychange', () => {
            phoneCountry.value = phoneInputInstance.getSelectedCountryData().iso2.toUpperCase();
        });

        phoneInput.addEventListener('input', () => {
            phoneInput.setCustomValidity('');
            phoneError.textContent = '';
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            await phoneInputInstance.promise;

            const errContainer = document.getElementById('crew-ajax-error');
            const errList = document.getElementById('crew-ajax-error-list');
            errContainer.classList.add('hidden');
            errList.innerHTML = '';

            if (!phoneInput.value.trim() || !phoneInputInstance.isValidNumber()) {
                phoneInput.setCustomValidity('Enter a valid phone number for the selected country.');
                phoneInput.reportValidity();
                phoneError.textContent = 'Enter a valid phone number for the selected country.';
                return;
            }

            phoneNumber.value = phoneInputInstance.getNumber();
            phoneCountry.value = phoneInputInstance.getSelectedCountryData().iso2.toUpperCase();

            const submitBtn = document.getElementById('submit-btn');
            const originalContent = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="w-4 h-4 animate-spin text-white" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Sending OTP...</span>
            `;

            try {
                const formData = new FormData(form);
                formData.append('type', 'crew');

                const response = await fetch('{{ route("auth.phone.sendOtp") }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                });

                const data = await response.json();

                submitBtn.disabled = false;
                submitBtn.innerHTML = originalContent;

                if (response.ok && data.success) {
                    // Open OTP Verification Modal
                    openOtpModal(data.phone, data.phone_masked);
                } else {
                    // Show errors
                    let errors = [];
                    if (data.errors) {
                        for (const key in data.errors) {
                            errors.push(...data.errors[key]);
                        }
                    } else if (data.message) {
                        errors.push(data.message);
                    } else {
                        errors.push('Could not send verification code. Please check your details.');
                    }

                    errList.innerHTML = errors.map(err => `<li>${err}</li>`).join('');
                    errContainer.classList.remove('hidden');
                    errContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } catch (err) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalContent;
                errList.innerHTML = '<li>Network error while sending verification code. Please try again.</li>';
                errContainer.classList.remove('hidden');
            }
        });
    });
</script>

@include('components.otp-modal', ['type' => 'crew'])
@endsection
