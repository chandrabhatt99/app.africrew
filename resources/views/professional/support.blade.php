@extends('layouts.staff')

@section('content')
<style>
    .field {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        padding: 0.75rem 1rem;
        font-size: 0.8125rem;
        font-weight: 500;
        outline: none;
        transition: all 0.15s ease;
    }
    .field:focus {
        border-color: #f59e0b;
        background-color: #ffffff;
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.15);
    }
</style>

<div class="space-y-6 mb-8">

    <!-- Top Header matching Meta AI -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">Support Desk &amp; Dispute Center</h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">Submit tickets for payment queries, shift issues, or account assistance.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 text-xs font-bold bg-slate-100 text-slate-700 px-3.5 py-1.5 rounded-full border border-slate-200/60 shadow-2xs">
            🎫 Ticket Desk
        </span>
    </div>

    @if(session('success'))
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 font-bold text-xs flex items-center justify-between shadow-2xs">
            <div class="flex items-center gap-2">
                <span class="text-base">✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 text-sm">✕</button>
        </div>
    @endif

    @if(session('error') || (isset($errors) && $errors->any()))
        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 font-bold text-xs flex items-center justify-between shadow-2xs">
            <div class="flex items-center gap-2">
                <span class="text-base">⚠</span>
                <span>{{ session('error') ?: $errors->first() }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 text-sm">✕</button>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        
        <!-- Left: Submit New Support Ticket (Col Span 5) matching Meta AI -->
        <section class="lg:col-span-5 bg-white border border-slate-200/90 rounded-[24px] p-5 sm:p-6 shadow-sm">
            <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100">
                <div class="w-10 h-10 rounded-2xl bg-[#e8f8f0] text-[#0f7a55] flex items-center justify-center font-bold text-lg shadow-2xs">
                    🎫
                </div>
                <div>
                    <h2 class="font-extrabold text-sm sm:text-base text-slate-900">Submit New Support Ticket</h2>
                    <p class="text-xs text-slate-400 font-medium mt-0.5">We usually reply within one working day.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('professional.support.store') }}" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Subject *</label>
                    <input type="text" name="subject" value="{{ old('subject') }}" placeholder="e.g. Payment inquiry for Shift #12" required class="field w-full">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category *</label>
                        <select name="category" required class="field w-full">
                            <option value="Payments & Wallet" @selected(old('category') == 'Payments & Wallet')>Payments &amp; Wallet</option>
                            <option value="Shift Issues" @selected(old('category') == 'Shift Issues')>Shift Issues</option>
                            <option value="Account Assistance" @selected(old('category') == 'Account Assistance')>Account Assistance</option>
                            <option value="Booking Dispute" @selected(old('category') == 'Booking Dispute')>Booking Dispute</option>
                            <option value="Other" @selected(old('category') == 'Other')>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Priority *</label>
                        <select name="priority" required class="field w-full">
                            <option value="low" @selected(old('priority') == 'low')>Low</option>
                            <option value="medium" @selected(old('priority', 'medium') == 'medium')>Medium</option>
                            <option value="high" @selected(old('priority') == 'high')>High</option>
                            <option value="urgent" @selected(old('priority') == 'urgent')>Urgent</option>
                        </select>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-700">Description / Details *</label>
                        <span id="char-counter" class="text-[11px] text-slate-400 font-medium">Min 10 chars</span>
                    </div>
                    <textarea name="description" id="ticket-description" rows="5" minlength="10" maxlength="3000" placeholder="Describe your issue or question in detail..." required 
                        oninput="document.getElementById('char-counter').textContent = `${this.value.length} / 3000 chars`"
                        class="field w-full">{{ old('description') }}</textarea>
                </div>

                <button type="submit" id="ticket-submit-btn" class="w-full py-3.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs sm:text-sm shadow-md shadow-amber-500/20 hover:brightness-105 transition-all mt-2 cursor-pointer border-0 flex items-center justify-center gap-2">
                    <span>Submit Ticket</span>
                </button>
            </form>
            <script>
                document.querySelector('form[action="{{ route('professional.support.store') }}"]').addEventListener('submit', function() {
                    const btn = document.getElementById('ticket-submit-btn');
                    btn.disabled = true;
                    btn.innerHTML = '<span>⏳ Submitting ticket...</span>';
                });
            </script>
        </section>

        <!-- Right: My Support Tickets List (Col Span 7) matching Meta AI -->
        <section class="lg:col-span-7 bg-white border border-slate-200/90 rounded-[24px] p-5 sm:p-6 shadow-sm">
            <div class="flex items-center justify-between gap-2 pb-4 border-b border-slate-100">
                <h2 class="font-extrabold text-sm sm:text-base text-slate-900">My Support Tickets</h2>
                <span class="text-xs font-bold bg-slate-100 text-slate-700 px-3 py-1 rounded-full border border-slate-200/60">
                    {{ count($tickets ?? []) }} tickets
                </span>
            </div>

            <div class="mt-4 space-y-3">
                @forelse($tickets ?? [] as $tck)
                    @php
                        $st = strtolower($tck->status ?? 'open');
                        $badgeClass = match($st) {
                            'open' => 'bg-[#fff7e0] text-[#92400e] border-[#fde68a]',
                            'resolved' => 'bg-[#e8f8f0] text-[#0f7a55] border-[#a7f3d0]',
                            'in progress' => 'bg-blue-50 text-blue-800 border-blue-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    @endphp
                    <article class="bg-slate-50 border border-slate-200/70 rounded-2xl p-4 transition-all hover:border-slate-300">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-bold text-slate-400">#{{ $tck->ticket_number ?: $tck->id }}</p>
                                <h4 class="font-extrabold text-sm sm:text-[15px] text-slate-900 mt-0.5 truncate">{{ $tck->subject }}</h4>
                            </div>
                            <span class="text-[10px] font-extrabold uppercase px-2.5 py-1 rounded-full border {{ $badgeClass }} shrink-0">
                                {{ $tck->status }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed whitespace-pre-wrap">{{ $tck->description }}</p>
                        
                        <p class="text-[11px] font-bold text-slate-400 mt-3 pt-2 border-t border-slate-200/50">
                            {{ ucfirst($tck->category) }} • Priority: {{ ucfirst($tck->priority) }} • {{ $tck->created_at ? $tck->created_at->format('d M Y, h:i A') : '' }}
                        </p>

                        @if(!empty($tck->admin_response))
                            <div class="bg-emerald-50/90 border border-emerald-200 rounded-xl p-3 text-xs text-emerald-950 mt-2.5 font-medium">
                                <div class="flex items-center gap-1.5 font-bold text-emerald-900 text-[11px] mb-1">
                                    <span>🛡️</span>
                                    <span>AfriCrew Support Response:</span>
                                </div>
                                <p class="whitespace-pre-wrap leading-relaxed">{{ $tck->admin_response }}</p>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="text-center py-16 text-slate-400 space-y-2">
                        <span class="text-3xl block">🎫</span>
                        <h4 class="font-extrabold text-slate-800 text-sm">No Support Tickets Yet</h4>
                        <p class="text-xs text-slate-400 max-w-xs mx-auto">Have a question about shifts, payouts, or your profile? Submit a ticket using the form on the left.</p>
                    </div>
                @endforelse
            </div>
        </section>

    </div>
</div>
@endsection
