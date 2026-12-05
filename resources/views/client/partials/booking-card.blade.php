<div class="bg-white border border-slate-200/90 rounded-3xl p-5 sm:p-6 hover:shadow-xl hover:border-slate-300 transition-all duration-300 space-y-4 shadow-xs relative overflow-hidden group">
    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 via-sky-500 to-emerald-500 opacity-85"></div>

    <!-- Top Header & Actions -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
        <div class="flex items-center gap-2.5 flex-wrap">
            <span class="w-2.5 h-2.5 rounded-full {{ $req->status === 'assigned' ? 'bg-emerald-500 animate-pulse' : ($req->status === 'new' ? 'bg-sky-500 animate-pulse' : 'bg-slate-400') }}"></span>
            <h3 class="text-lg sm:text-xl font-black text-slate-950 tracking-tight">{{ $req->event_name }}</h3>

            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider
                {{ $req->status === 'assigned' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : ($req->status === 'new' ? 'bg-sky-100 text-sky-800 border border-sky-200' : ($req->status === 'completed' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700 border border-slate-200')) }}">
                {{ strtoupper($req->status) }}
            </span>

            <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700 border border-slate-200">
                {{ ucfirst($req->rate_type ?? 'fixed') }} Rate
            </span>
        </div>

        <div class="flex items-center gap-2 flex-wrap shrink-0 self-end md:self-center">
            <span class="text-xs font-extrabold text-slate-700 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200">
                Order #{{ $req->id }}
            </span>

            <a href="{{ route('contracts.forRequest', $req->id) }}" class="text-xs text-slate-700 font-bold bg-white hover:bg-slate-900 hover:text-white px-3 py-1.5 rounded-xl border border-slate-200 transition-all">
                Agreement
            </a>

            <button type="button" onclick="openNegotiationModal({{ $req->id }}, {{ $req->budget ?: 250 }})" class="text-xs text-indigo-700 font-bold bg-indigo-50 hover:bg-indigo-600 hover:text-white px-3 py-1.5 rounded-xl border border-indigo-200 transition-all cursor-pointer">
                Negotiate Rate
            </button>

            @if(!in_array($req->status, ['completed', 'cancelled']))
                <button type="button" onclick="openRescheduleModal({{ $req->id }}, '{{ $req->event_date ? $req->event_date->format('Y-m-d') : date('Y-m-d') }}')" class="text-xs text-sky-700 font-bold bg-sky-50 hover:bg-sky-600 hover:text-white px-3 py-1.5 rounded-xl border border-sky-200 transition-all cursor-pointer">
                    Reschedule
                </button>

                <button type="button" onclick="confirmCancelBooking({{ $req->id }}, '{{ addslashes($req->event_name) }}')" class="text-xs text-rose-700 font-bold bg-rose-50 hover:bg-rose-600 hover:text-white px-3 py-1.5 rounded-xl border border-rose-200 transition-all cursor-pointer">
                    Cancel
                </button>
            @endif
        </div>
    </div>

    <!-- 4 Spec Mini-Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-3.5 flex items-start gap-3">
            <span class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </span>
            <div class="min-w-0">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Date & Location</span>
                <span class="font-black text-slate-900 text-xs sm:text-sm block mt-0.5">{{ $req->event_date ? $req->event_date->format('D, M j, Y') : 'TBD' }}</span>
                <span class="text-[11px] text-slate-600 font-semibold block truncate">{{ $req->location ?: 'TBD' }} • {{ str_replace('_', ' ', ucfirst($req->shift_duration ?? '1 Day')) }}</span>
            </div>
        </div>

        <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-3.5 flex items-start gap-3">
            <span class="w-8 h-8 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </span>
            <div class="min-w-0">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Talent & Category</span>
                <span class="font-black text-slate-900 text-xs sm:text-sm block mt-0.5">{{ $req->staff_count }} Member(s)</span>
                <span class="text-[11px] text-slate-600 font-semibold block truncate">{{ $req->category }}{{ $req->event_type ? ' • ' . $req->event_type : '' }}</span>
            </div>
        </div>

        <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-3.5 flex items-start gap-3">
            <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div class="min-w-0">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Budget</span>
                <span class="font-black text-slate-900 text-xs sm:text-sm block mt-0.5">
                    {{ ($req->currency ?? 'USD') === 'KES' ? 'KSh ' . number_format($req->budget ?: 3500) : '$' . number_format($req->budget ?: 250, 2) }}
                </span>
                <span class="text-[11px] text-slate-500 font-semibold block">AfriCrew Escrow</span>
            </div>
        </div>

        <div class="bg-slate-50/90 border border-slate-200/80 rounded-2xl p-3.5 flex items-start gap-3">
            <span class="w-8 h-8 rounded-xl {{ in_array($req->payment_status, ['paid', 'paid_to_admin', 'released_to_crew']) ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }} flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </span>
            <div class="min-w-0">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Payment Status</span>
                <span class="font-black text-xs sm:text-sm block mt-0.5 {{ in_array($req->payment_status, ['paid', 'paid_to_admin', 'released_to_crew']) ? 'text-emerald-700' : 'text-slate-900' }}">
                    @if(in_array($req->payment_status, ['paid', 'released_to_crew']))
                        Paid & Released
                    @elseif($req->payment_status === 'paid_to_admin')
                        50% Escrow Secured
                    @else
                        Pending Escrow
                    @endif
                </span>
                <span class="text-[11px] text-slate-500 font-semibold block">Escrow Protected</span>
            </div>
        </div>
    </div>

    <!-- Compact Escrow Bar + Interactive Toggle for Crew & Proposals -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-slate-900 text-white">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-lg bg-white/10 text-white flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </span>
            <div>
                <span class="font-bold text-xs text-white block">Escrow Protection (50% Deposit / 50% Balance)</span>
                <span class="text-[11px] text-slate-300">50% reserved upon confirmation; 50% after shift completion.</span>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <button type="button" onclick="const el = document.getElementById('crew-details-{{ $req->id }}'); if(el){ el.classList.toggle('hidden'); }" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition-all cursor-pointer">
                Crew & Proposals ({{ $req->assignments->count() + ($req->proposals ? $req->proposals->count() : 0) }}) ▾
            </button>
            @if(!in_array($req->payment_status, ['paid', 'paid_to_admin', 'released_to_crew']))
                <button type="button" onclick="openPaymentModal({{ $req->id }}, {{ $req->budget ?: 250 }}, '{{ $req->currency ?? 'USD' }}')" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-sm transition-all cursor-pointer">
                    Pay Escrow →
                </button>
            @else
                <span class="px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-bold text-xs">
                    ✓ Secured
                </span>
            @endif
        </div>
    </div>

    <!-- Interactive Crew & Proposals Panel -->
    <div id="crew-details-{{ $req->id }}" class="space-y-3 pt-1">
        @if($req->proposals && $req->proposals->count() > 0)
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-black uppercase text-slate-700 tracking-wider">Crew Quotations & Proposals</span>
                    <span class="text-[10px] font-bold text-slate-500">Direct Proposals</span>
                </div>

                @foreach($req->proposals as $prop)
                    <div class="p-3 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="font-black text-slate-950 text-xs">{{ $prop->professional->full_name ?? 'Crew Candidate' }}</span>
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ strtoupper($prop->status) }}</span>
                            </div>
                            <div class="text-[11px] text-slate-600 font-medium">
                                Proposed Rate: <strong class="text-slate-950 font-black">KES {{ number_format($prop->custom_quote_amount) }}</strong>
                                @if($prop->notes) <span class="italic text-slate-500">• "{{ $prop->notes }}"</span> @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            @if($prop->status === 'pending' || $prop->status === 'countered')
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]">
                                    {{ $prop->status === 'countered' ? 'Counter-Offer' : 'Awaiting Crew' }}
                                </span>
                                <button type="button" onclick="openProposalCounterModal({{ $prop->id }}, {{ $prop->custom_quote_amount ?: 250 }})" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-[11px] cursor-pointer">
                                    Counter Rate
                                </button>
                                <a href="{{ route('messages') }}" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px]">
                                    Chat
                                </a>
                                <form method="POST" action="{{ route('proposals.respond', $prop) }}" class="m-0">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" onclick="return confirm('Withdraw this booking request?');" class="px-3 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] border border-rose-200 cursor-pointer">
                                        Decline
                                    </button>
                                </form>
                            @else
                                <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold text-[11px]">✓ Agreed Proposal</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($req->assignments as $assign)
                @php $p = $assign->professional; @endphp
                @if($p)
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3 flex items-center justify-between gap-3 hover:border-slate-300 transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($p->profile_photo)
                                <img src="{{ get_storage_url($p->profile_photo) }}" alt="{{ $p->full_name }}" class="w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200">
                            @else
                                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white font-black text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($p->full_name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('crew.show', $p) }}" class="text-xs font-black text-slate-950 hover:text-indigo-700 truncate block">
                                    {{ $p->full_name }}
                                </a>
                                <span class="text-[10px] text-slate-600 font-bold block uppercase">{{ $p->category }}</span>
                                <span class="text-[10px] text-slate-500 font-medium block">{{ $p->phone ?: 'Assigned' }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($p->phone)
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $p->phone) }}?text={{ urlencode('Hello ' . $p->full_name . ', regarding event order #' . $req->id) }}" target="_blank" class="w-8 h-8 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white flex items-center justify-center transition-all" title="WhatsApp">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </a>
                            @endif
                            <button type="button" onclick="openDirectChatModal('{{ $p->full_name }}', {{ $p->id }})" class="w-8 h-8 rounded-lg bg-slate-900 hover:bg-slate-800 text-white flex items-center justify-center transition-all cursor-pointer" title="Direct In-App Chat">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            </button>
                        </div>
                    </div>
                @endif
            @empty
                <div class="col-span-full text-xs text-slate-500 font-semibold p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                    Our operations team is currently matching and assigning vetted talent for this request.
                </div>
            @endforelse
        </div>
    </div>
</div>
