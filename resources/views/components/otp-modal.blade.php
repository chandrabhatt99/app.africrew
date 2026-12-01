<!-- Reusable Mobile OTP Verification Modal Component -->
<div id="otp-verification-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-md hidden transition-opacity duration-200">
    <div class="w-full max-w-md bg-white rounded-[28px] shadow-2xl p-6 sm:p-7 relative border border-slate-100 transform transition-all scale-95 opacity-0 duration-200" id="otp-modal-box">
        
        <!-- Close button (Change phone number) -->
        <button type="button" onclick="closeOtpModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-sm font-bold transition-all">
            ✕
        </button>

        <div class="text-center space-y-2 mb-6">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-orange-500/10 via-rose-500/10 to-pink-500/10 text-rose-600 text-xs font-bold uppercase tracking-wider">
                <svg class="w-3.5 h-3.5 text-rose-500 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
                <span>Mobile Verification</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                Verify Your <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-500 to-rose-500">Number</span>
            </h2>
            <p class="text-xs text-slate-500 leading-relaxed">
                We sent a 6-digit code via SMS to<br>
                <span id="otp-phone-display" class="font-black text-slate-900 text-sm tracking-wide"></span>
            </p>
        </div>

        <!-- Error Notification -->
        <div id="otp-error-alert" class="hidden mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <span id="otp-error-message"></span>
        </div>

        <!-- 6-Digit OTP Form -->
        <form id="otp-verify-form" onsubmit="handleOtpSubmit(event)" class="space-y-5">
            <div class="flex justify-center items-center gap-2 sm:gap-2.5">
                <input type="text" maxlength="1" inputmode="numeric" class="otp-box w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-black rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-2xs transition-all text-slate-900" autofocus>
                <input type="text" maxlength="1" inputmode="numeric" class="otp-box w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-black rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-2xs transition-all text-slate-900">
                <input type="text" maxlength="1" inputmode="numeric" class="otp-box w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-black rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-2xs transition-all text-slate-900">
                <input type="text" maxlength="1" inputmode="numeric" class="otp-box w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-black rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-2xs transition-all text-slate-900">
                <input type="text" maxlength="1" inputmode="numeric" class="otp-box w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-black rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-2xs transition-all text-slate-900">
                <input type="text" maxlength="1" inputmode="numeric" class="otp-box w-11 h-13 sm:w-12 sm:h-14 text-center text-xl font-black rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 outline-none shadow-2xs transition-all text-slate-900">
            </div>

            <!-- Submit Button -->
            <button type="submit" id="otp-verify-submit" class="w-full py-3.5 px-6 rounded-xl bg-gradient-to-r from-orange-500 via-rose-500 to-pink-500 hover:from-orange-600 hover:via-rose-600 hover:to-pink-600 active:scale-[0.99] text-white font-black text-sm shadow-md shadow-rose-500/25 transition-all flex items-center justify-center gap-2 cursor-pointer border-0">
                <span id="otp-submit-label">Verify & Create Account</span>
                <svg id="otp-submit-spinner" class="w-4 h-4 animate-spin hidden" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </button>
        </form>

        <!-- Resend & Change Phone Controls -->
        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <div>
                <span id="otp-timer-container">
                    Resend code in <span id="otp-timer-countdown" class="font-bold text-rose-600">45</span>s
                </span>
                <button type="button" id="otp-resend-btn" onclick="resendOtpCode()" class="hidden font-bold text-rose-600 hover:text-rose-700 hover:underline">
                    Resend SMS Code
                </button>
            </div>
            <button type="button" onclick="closeOtpModal()" class="text-slate-400 hover:text-slate-600 hover:underline font-medium">
                Change Number
            </button>
        </div>

    </div>
</div>

<script>
    let otpPendingPhone = '';
    let otpRegistrationType = '{{ $type ?? "crew" }}';
    let otpTimerInterval = null;

    function openOtpModal(phone, phoneMasked) {
        otpPendingPhone = phone;
        document.getElementById('otp-phone-display').textContent = phoneMasked || phone;

        const modal = document.getElementById('otp-verification-modal');
        const box = document.getElementById('otp-modal-box');
        
        modal.classList.remove('hidden');
        setTimeout(() => {
            box.classList.remove('scale-95', 'opacity-0');
            box.classList.add('scale-100', 'opacity-100');
        }, 10);

        hideOtpError();
        clearOtpBoxes();
        startOtpCountdown(45);
        
        // Focus first box
        const firstBox = document.querySelectorAll('.otp-box')[0];
        if (firstBox) firstBox.focus();
    }

    function closeOtpModal() {
        const modal = document.getElementById('otp-verification-modal');
        const box = document.getElementById('otp-modal-box');
        
        box.classList.remove('scale-100', 'opacity-100');
        box.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);

        if (otpTimerInterval) clearInterval(otpTimerInterval);
    }

    function clearOtpBoxes() {
        document.querySelectorAll('.otp-box').forEach(box => box.value = '');
    }

    function getEnteredOtp() {
        let code = '';
        document.querySelectorAll('.otp-box').forEach(box => code += box.value);
        return code;
    }

    function showOtpError(msg) {
        const alert = document.getElementById('otp-error-alert');
        const text = document.getElementById('otp-error-message');
        text.textContent = msg;
        alert.classList.remove('hidden');
    }

    function hideOtpError() {
        document.getElementById('otp-error-alert').classList.add('hidden');
    }

    function startOtpCountdown(seconds) {
        if (otpTimerInterval) clearInterval(otpTimerInterval);
        
        let remaining = seconds;
        const timerContainer = document.getElementById('otp-timer-container');
        const countdownEl = document.getElementById('otp-timer-countdown');
        const resendBtn = document.getElementById('otp-resend-btn');

        timerContainer.classList.remove('hidden');
        resendBtn.classList.add('hidden');
        countdownEl.textContent = remaining;

        otpTimerInterval = setInterval(() => {
            remaining--;
            countdownEl.textContent = remaining;
            if (remaining <= 0) {
                clearInterval(otpTimerInterval);
                timerContainer.classList.add('hidden');
                resendBtn.classList.remove('hidden');
            }
        }, 1000);
    }

    // OTP Boxes Keyboard / Auto-focus navigation
    document.addEventListener('DOMContentLoaded', () => {
        const boxes = document.querySelectorAll('.otp-box');

        boxes.forEach((box, index) => {
            // Typing
            box.addEventListener('input', (e) => {
                const val = e.target.value.replace(/[^0-9]/g, '');
                e.target.value = val;

                if (val && index < boxes.length - 1) {
                    boxes[index + 1].focus();
                }

                // If all 6 digits entered, auto submit
                if (index === boxes.length - 1 && getEnteredOtp().length === 6) {
                    document.getElementById('otp-verify-form').dispatchEvent(new Event('submit'));
                }
            });

            // Backspace navigation
            box.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !box.value && index > 0) {
                    boxes[index - 1].focus();
                }
            });

            // Paste code support
            box.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                if (pasted) {
                    pasted.split('').forEach((char, i) => {
                        if (boxes[i]) boxes[i].value = char;
                    });
                    if (pasted.length === 6) {
                        boxes[5].focus();
                        document.getElementById('otp-verify-form').dispatchEvent(new Event('submit'));
                    } else if (boxes[pasted.length]) {
                        boxes[pasted.length].focus();
                    }
                }
            });
        });
    });

    // Handle Verify Submit
    async function handleOtpSubmit(e) {
        e.preventDefault();
        hideOtpError();

        const otp = getEnteredOtp();
        if (otp.length !== 6) {
            showOtpError('Please enter the full 6-digit verification code.');
            return;
        }

        const submitBtn = document.getElementById('otp-verify-submit');
        const submitLabel = document.getElementById('otp-submit-label');
        const submitSpinner = document.getElementById('otp-submit-spinner');

        submitBtn.disabled = true;
        submitLabel.textContent = 'Verifying Code...';
        submitSpinner.classList.remove('hidden');

        try {
            const response = await fetch('{{ route("auth.phone.verifyOtp") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    otp: otp,
                    type: otpRegistrationType,
                    phone: otpPendingPhone
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                submitLabel.textContent = 'Verified! Redirecting...';
                window.location.href = data.redirect_url;
            } else {
                showOtpError(data.message || 'Incorrect verification code. Please try again.');
                submitBtn.disabled = false;
                submitLabel.textContent = 'Verify & Create Account';
                submitSpinner.classList.add('hidden');
                clearOtpBoxes();
                document.querySelectorAll('.otp-box')[0]?.focus();
            }
        } catch (err) {
            showOtpError('Connection error. Please try verifying again.');
            submitBtn.disabled = false;
            submitLabel.textContent = 'Verify & Create Account';
            submitSpinner.classList.add('hidden');
        }
    }

    // Resend OTP
    async function resendOtpCode() {
        hideOtpError();
        const resendBtn = document.getElementById('otp-resend-btn');
        resendBtn.disabled = true;
        resendBtn.textContent = 'Sending...';

        try {
            const response = await fetch('{{ route("auth.phone.resendOtp") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    type: otpRegistrationType,
                    phone: otpPendingPhone
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                startOtpCountdown(45);
                clearOtpBoxes();
                document.querySelectorAll('.otp-box')[0]?.focus();
            } else {
                showOtpError(data.message || 'Could not resend OTP code right now.');
                resendBtn.disabled = false;
                resendBtn.textContent = 'Resend SMS Code';
            }
        } catch (err) {
            showOtpError('Network error while resending OTP.');
            resendBtn.disabled = false;
            resendBtn.textContent = 'Resend SMS Code';
        }
    }
</script>
