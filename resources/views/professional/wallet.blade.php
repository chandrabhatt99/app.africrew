@extends('layouts.staff')

@section('content')
<div class="space-y-6 sm:space-y-8 pb-16 max-w-7xl mx-auto">

    <!-- Top Header: MyWallet Title, Subtitle & Global Action Buttons -->
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200/80 pb-5">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-flex bg-amber-500/15 text-amber-900 border border-amber-300 text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full">
                    Crew Finances
                </span>
                <span class="text-xs text-slate-400 font-bold">•</span>
                <span class="text-xs text-emerald-700 font-extrabold flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Escrow Protected
                </span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">MyWallet</h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Held means the client has paid, AfriCrew is holding it until the gig is done.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-center">
            <button type="button" onclick="scrollToWithdrawPanel()"
                class="px-5 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-xs sm:text-sm shadow-sm hover:shadow-md transition-all border-0 cursor-pointer">
                Withdraw
            </button>
            <button type="button" onclick="openPayoutMethodModal()"
                class="px-5 py-2.5 rounded-full bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] font-bold text-xs sm:text-sm shadow-2xs transition-all border-0 cursor-pointer flex items-center gap-1.5">
                <span>+</span>
                <span>Add Payout Method</span>
            </button>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if(session('success'))
        <div id="flash-success-banner" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-extrabold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <span class="text-base">✓</span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-black">&times;</button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-bold shadow-xs space-y-1">
            @foreach($errors->all() as $err)
                <div>• {{ $err }}</div>
            @endforeach
        </div>
    @endif

    <!-- In-page Live Toast Banner -->
    <div id="live-wallet-toast" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-black shadow-xs hidden flex items-center justify-between animate-fadeIn">
        <div class="flex items-center gap-2">
            <span class="text-base text-emerald-600">✓</span>
            <span id="live-wallet-toast-text"></span>
        </div>
        <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-emerald-700 hover:text-emerald-900 font-black">&times;</button>
    </div>

    <!-- 3 Metric Cards: Available to Withdraw, Held, Cleared Gigs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <!-- Card 1: Available to Withdraw -->
        <div class="bg-[#e8f8f0] rounded-[24px] p-5 sm:p-6 transition-all hover:shadow-sm border border-emerald-200/50">
            <p class="text-[12px] font-bold text-[#555]">Available to Withdraw</p>
            <p id="stat-available-val" data-raw="{{ $availableBalance }}" class="text-2xl sm:text-3xl font-black text-[#111] mt-1.5 tracking-tight maskable-fig">
                KES {{ number_format($availableBalance, 0) }}
            </p>
            <p class="text-[12px] text-[#555] font-semibold mt-1 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Ready now
            </p>
        </div>

        <!-- Card 2: Held (Client Escrow) -->
        <div class="bg-[#fff7e0] rounded-[24px] p-5 sm:p-6 transition-all hover:shadow-sm border border-amber-200/50">
            <p class="text-[12px] font-bold text-[#555]">Held</p>
            <p id="stat-held-val" data-raw="{{ $heldBalance }}" class="text-2xl sm:text-3xl font-black text-[#111] mt-1.5 tracking-tight maskable-fig">
                KES {{ number_format($heldBalance, 0) }}
            </p>
            <p class="text-[12px] text-[#555] font-semibold mt-1">
                Client paid • held until gig done
            </p>
        </div>

        <!-- Card 3: Cleared Gigs -->
        <div class="bg-[#111110] text-white rounded-[24px] p-5 sm:p-6 transition-all hover:shadow-sm">
            <p class="text-[12px] font-bold text-white/60">Cleared Gigs</p>
            <p id="stat-cleared-val" data-raw="{{ $clearedBalance }}" class="text-2xl sm:text-3xl font-black text-white mt-1.5 tracking-tight maskable-fig">
                KES {{ number_format($clearedBalance, 0) }}
            </p>
            <p class="text-[12px] text-white/60 font-semibold mt-1">
                <span id="cleared-gigs-count-label">{{ $clearedGigsCount }}</span> cleared gigs
            </p>
        </div>
    </div>

    <!-- Controls Row: Timeframe, Figure Masking & Transaction Counter -->
    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <div class="flex flex-wrap items-center gap-3">
            <!-- Timeframe select -->
            <div class="relative">
                <select id="timeframe-select" onchange="filterTimeframe(this.value)"
                    class="appearance-none bg-[#f4f4f2] text-[#111110] font-bold text-[13px] pl-4 pr-9 py-2.5 rounded-full border-0 focus:ring-2 focus:ring-amber-500 outline-none cursor-pointer">
                    <option value="all" selected>All time</option>
                    <option value="week">This week</option>
                    <option value="month">This month</option>
                </select>
                <svg class="w-3.5 h-3.5 text-slate-500 absolute right-3.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path>
                </svg>
            </div>

            <!-- Hide / Show figures toggle -->
            <button type="button" onclick="toggleMaskFigures()" id="toggle-figures-btn"
                class="px-4 py-2.5 rounded-full bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] font-bold text-[13px] transition-all flex items-center gap-2 border-0 cursor-pointer">
                <svg id="eye-icon-visible" class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <svg id="eye-icon-hidden" class="w-4 h-4 text-slate-700 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                </svg>
                <span id="toggle-figures-text">Hide figures</span>
            </button>
        </div>

        <span id="tx-shown-counter" class="text-[12.5px] text-slate-500 font-semibold">
            All time • {{ count($transactions) }} transactions shown
        </span>
    </div>

    <!-- Main 12-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- ==================== LEFT COLUMN: TRANSACTIONS TABLE (8 COLS) ==================== -->
        <section class="lg:col-span-8 bg-white rounded-[24px] border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-4">
            
            <!-- Table Header & Live Search Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-black text-slate-900 tracking-tight">Transactions</h2>
                <div class="relative w-full sm:w-auto">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" id="tx-search-input" onkeyup="handleTxSearch(this.value)" placeholder="Search gig or client"
                        class="bg-[#f4f4f2] text-slate-900 font-bold text-[13px] pl-9 pr-4 py-2 rounded-full border-0 focus:ring-2 focus:ring-amber-500 outline-none w-full sm:w-[230px] transition-all">
                </div>
            </div>

            <!-- Filter Category Pills: All, Held, Cleared, Withdrawals -->
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
                <button type="button" onclick="setCategoryFilter('all', this)"
                    class="tx-filter-btn shrink-0 px-4 py-2 rounded-full text-[13px] font-bold bg-[#111110] text-white transition-all border-0 cursor-pointer">
                    All
                </button>
                <button type="button" onclick="setCategoryFilter('Held', this)"
                    class="tx-filter-btn shrink-0 px-4 py-2 rounded-full text-[13px] font-bold bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] transition-all border-0 cursor-pointer">
                    Held
                </button>
                <button type="button" onclick="setCategoryFilter('Cleared', this)"
                    class="tx-filter-btn shrink-0 px-4 py-2 rounded-full text-[13px] font-bold bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] transition-all border-0 cursor-pointer">
                    Cleared
                </button>
                <button type="button" onclick="setCategoryFilter('Withdrawals', this)"
                    class="tx-filter-btn shrink-0 px-4 py-2 rounded-full text-[13px] font-bold bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] transition-all border-0 cursor-pointer">
                    Withdrawals
                </button>
            </div>

            <!-- Table Container -->
            <div class="overflow-x-auto -mx-5 sm:mx-0 px-5 sm:px-0">
                <table class="w-full text-left text-[13.5px] min-w-[560px]">
                    <thead>
                        <tr class="text-[12px] text-slate-400 font-bold border-b border-slate-100">
                            <th class="py-2.5 pr-3">Date</th>
                            <th class="py-2.5 pr-3">Gig / Client</th>
                            <th class="py-2.5 pr-3">Type</th>
                            <th class="py-2.5 pr-3 text-right">Amount</th>
                            <th class="py-2.5 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody id="tx-tbody" class="divide-y divide-slate-100">
                        @forelse($transactions as $tx)
                            @php
                                $isWithdrawal = ($tx['type'] === 'Withdrawal' || $tx['amount'] < 0);
                                $rawAmount = abs($tx['amount']);
                                $statusStyle = match($tx['status']) {
                                    'Held' => 'bg-[#fff7e0] text-[#92400e]',
                                    'Cleared' => 'bg-[#e8f8f0] text-[#0f7a55]',
                                    'Paid' => 'bg-[#111110] text-white',
                                    'Rejected' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-[#f4f4f2] text-slate-700'
                                };
                            @endphp
                            <tr class="tx-row transition-colors hover:bg-slate-50/70"
                                data-status="{{ $tx['status'] }}"
                                data-type="{{ $tx['type'] }}"
                                data-date="{{ $tx['date'] }}"
                                data-search="{{ strtolower($tx['gig'] . ' ' . $tx['type'] . ' ' . $tx['status']) }}">
                                
                                <td class="py-3.5 pr-3 whitespace-nowrap text-slate-600 font-medium text-xs">
                                    {{ $tx['date_label'] }}
                                </td>
                                
                                <td class="py-3.5 pr-3 font-bold text-slate-900">
                                    {{ $tx['gig'] }}
                                </td>
                                
                                <td class="py-3.5 pr-3 text-slate-500 font-medium text-xs">
                                    {{ $tx['type'] }}
                                </td>
                                
                                <td class="py-3.5 pr-3 text-right font-black text-xs sm:text-sm {{ $isWithdrawal ? 'text-red-500' : 'text-slate-900' }}">
                                    @if($isWithdrawal)
                                        <span class="mr-0.5">−</span>
                                    @endif
                                    <span class="maskable-fig" data-raw="{{ $rawAmount }}">
                                        {{ $tx['currency'] ?? 'KES' }} {{ number_format($rawAmount, 0) }}
                                    </span>
                                </td>
                                
                                <td class="py-3.5 text-right">
                                    <span class="text-[11px] font-black px-2.5 py-1 rounded-full {{ $statusStyle }}">
                                        {{ $tx['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr id="tx-empty-state">
                                <td colspan="5" class="py-8 text-center text-slate-400 font-bold text-xs">
                                    No transactions recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div id="tx-no-results-msg" class="py-8 text-center text-slate-400 font-bold text-xs hidden">
                    No transactions match this filter.
                </div>
            </div>
        </section>

        <!-- ==================== RIGHT COLUMN: ASIDE PANELS (4 COLS) ==================== -->
        <aside class="lg:col-span-4 flex flex-col gap-4">

            <!-- Aside Panel 1: Withdraw Panel -->
            <section id="withdraw-panel" class="bg-white rounded-[24px] border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Withdraw</h3>
                    <span class="text-[11px] font-black text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
                        Instant Request
                    </span>
                </div>

                <form id="withdraw-form" onsubmit="event.preventDefault(); submitWithdrawal();" class="space-y-4">
                    @csrf
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[12.5px] font-bold text-slate-800">Amount (KES)</span>
                            <button type="button" onclick="setWithdrawAmount({{ $availableBalance }})"
                                class="text-[11px] font-black text-amber-700 hover:text-amber-800 underline border-0 bg-transparent cursor-pointer">
                                Max (KES {{ number_format($availableBalance, 0) }})
                            </button>
                        </div>
                        <input type="number" id="withdraw-amount-input" name="amount" min="10" max="{{ max(10, $availableBalance + ((float)$professional->wallet_pending * 0.5)) }}" step="50"
                            value="{{ min(5000, $availableBalance > 0 ? $availableBalance : 5000) }}" required
                            class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 font-black text-slate-950 text-sm focus:ring-2 focus:ring-amber-500 outline-none">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[12.5px] font-bold text-slate-800">Payout method</span>
                            <button type="button" onclick="openPayoutMethodModal()"
                                class="text-[11px] font-black text-amber-600 hover:text-amber-700 underline border-0 bg-transparent cursor-pointer">
                                + New Method
                            </button>
                        </div>
                        <select id="withdraw-payout-select" name="payout_method"
                            class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 font-bold text-slate-950 text-xs sm:text-sm focus:ring-2 focus:ring-amber-500 outline-none cursor-pointer">
                            @foreach($payoutMethods as $method)
                                <option value="{{ $method }}">{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" id="withdraw-submit-btn"
                        class="w-full py-3 rounded-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-sm shadow-sm hover:shadow-md transition-all border-0 cursor-pointer">
                        Withdraw
                    </button>
                </form>

                <p class="text-[12px] text-slate-400 font-medium leading-relaxed">
                    Withdrawals arrive in 1–2 working days.
                </p>

                <div id="withdraw-feedback-box" class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-black hidden">
                    <span id="withdraw-feedback-text"></span>
                </div>
            </section>

            <!-- Aside Panel 2: Payout Methods List & Add Method Button -->
            <section class="bg-white rounded-[24px] border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-3.5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h3 class="text-base font-black text-slate-900 tracking-tight">Payout Methods</h3>
                    <span id="payout-methods-count" class="text-xs text-slate-400 font-bold">{{ count($payoutMethods) }} Saved</span>
                </div>

                <div id="payout-methods-container" class="space-y-2">
                    @foreach($payoutMethods as $method)
                        <div class="payout-method-row flex items-center justify-between bg-[#f4f4f2] rounded-2xl px-4 py-2.5 transition-all">
                            <span class="text-[13px] font-bold text-slate-900 truncate mr-2">{{ $method }}</span>
                            <span class="text-[11px] font-black bg-[#e8f8f0] text-[#0f7a55] px-2.5 py-0.5 rounded-full shrink-0">
                                Active
                            </span>
                        </div>
                    @endforeach
                </div>

                <button type="button" onclick="openPayoutMethodModal()" id="btn-toggle-add-payout"
                    class="w-full mt-2 py-2.5 rounded-full bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] font-bold text-[13px] transition-all border-0 cursor-pointer flex items-center justify-center gap-1.5">
                    <span>+</span>
                    <span>Add Payout Method</span>
                </button>

                <p class="text-[12px] text-slate-400 font-medium">
                    M-Pesa / Bank — choose where your money goes.
                </p>
            </section>

            <!-- Aside Panel 3: Recent Withdrawals -->
            <section class="bg-white rounded-[24px] border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h3 class="text-base font-black text-slate-900 tracking-tight">Recent withdrawals</h3>
                    <span class="text-xs text-slate-400 font-bold">Latest 5</span>
                </div>

                <div id="recent-withdrawals-list" class="space-y-2.5">
                    @forelse($withdrawals->take(5) as $w)
                        <div class="flex items-center justify-between text-[13px] py-1 border-b border-slate-100 last:border-0">
                            <div>
                                <span class="text-slate-500 font-medium text-xs block">
                                    {{ $w->created_at ? $w->created_at->format('j M Y') : 'Recent' }}
                                </span>
                                <span class="text-[11px] text-slate-400 font-medium">
                                    {{ $w->payout_method ?? 'M-Pesa' }}
                                </span>
                            </div>
                            <div class="text-right">
                                <b class="text-slate-900 text-xs sm:text-sm block maskable-fig" data-raw="{{ $w->amount }}">
                                    KES {{ number_format($w->amount, 0) }}
                                </b>
                                <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full {{ in_array($w->status, ['approved', 'processed', 'completed']) ? 'bg-[#111110] text-white' : (in_array($w->status, ['rejected', 'declined']) ? 'bg-rose-100 text-rose-800' : 'bg-[#fff7e0] text-[#92400e]') }}">
                                    {{ ucfirst($w->status) }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div id="no-recent-withdrawals-msg" class="py-4 text-center text-slate-400 font-bold text-xs">
                            No recent withdrawals.
                        </div>
                    @endforelse
                </div>
            </section>

        </aside>

    </div>

</div>

<!-- ==================== ADD PAYOUT METHOD MODAL ==================== -->
<div id="add-payout-modal" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl p-6 sm:p-8 space-y-5 relative max-h-[92vh] overflow-y-auto">
        
        <!-- Modal Header -->
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-flex bg-amber-500/15 text-amber-900 border border-amber-300 text-[10px] font-black uppercase px-2 py-0.5 rounded-full">
                        Financial Setup
                    </span>
                    <span class="text-xs text-slate-400 font-bold">•</span>
                    <span class="text-xs text-emerald-700 font-extrabold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Direct Payouts
                    </span>
                </div>
                <h3 class="text-xl sm:text-2xl font-black text-slate-950 tracking-tight">Add Payout Method</h3>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Link your mobile wallet or bank account for instant gig disbursements.
                </p>
            </div>
            <button type="button" onclick="closePayoutMethodModal()"
                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 text-lg font-black flex items-center justify-center transition-all border-0 cursor-pointer">
                &times;
            </button>
        </div>

        <!-- Tab Switcher: Mobile Money vs Bank Account -->
        <div class="flex bg-[#f4f4f2] p-1.5 rounded-2xl gap-1">
            <button type="button" id="tab-btn-mobile" onclick="switchPayoutModalTab('mobile_money')"
                class="flex-1 py-2.5 rounded-xl text-xs font-black transition-all bg-[#111110] text-white shadow-xs border-0 cursor-pointer flex items-center justify-center gap-2">
                <span>📱</span>
                <span>M-Pesa / Mobile Money</span>
            </button>
            <button type="button" id="tab-btn-bank" onclick="switchPayoutModalTab('bank_account')"
                class="flex-1 py-2.5 rounded-xl text-xs font-bold transition-all text-[#111110] hover:text-slate-900 border-0 cursor-pointer flex items-center justify-center gap-2">
                <span>🏦</span>
                <span>Bank Transfer</span>
            </button>
        </div>

        <!-- Payout Method Form -->
        <form id="modal-payout-form" onsubmit="event.preventDefault(); submitModalPayoutMethod();" class="space-y-4">
            @csrf
            <input type="hidden" name="account_type" id="modal-account-type" value="mobile_money">

            <!-- TAB 1: MOBILE MONEY (M-PESA / AIRTEL) -->
            <div id="modal-mobile-fields" class="space-y-3.5">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                        Mobile Provider *
                    </label>
                    <select name="mobile_provider" id="modal-mobile-provider"
                        class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none cursor-pointer">
                        <option value="M-Pesa" selected>Safaricom M-Pesa (Kenya)</option>
                        <option value="Airtel Money">Airtel Money (Kenya)</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-600">
                            Registered Mobile Phone Number *
                        </label>
                        <span class="text-[11px] font-bold text-slate-400">e.g. 0712 345 678</span>
                    </div>
                    <div class="relative">
                        <span class="absolute left-4 top-3 text-xs font-black text-slate-400 select-none">🇰🇪 +254</span>
                        <input type="tel" name="mobile_number" id="modal-mobile-number"
                            value="{{ $professional->phone ? preg_replace('/^\+?254/', '', $professional->phone) : '' }}"
                            placeholder="712 345 678" required
                            class="w-full bg-[#f4f4f2] border-0 rounded-2xl pl-20 pr-4 py-3 text-xs sm:text-sm font-black text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                        Registered Account Holder Name *
                    </label>
                    <input type="text" name="mobile_name" id="modal-mobile-name"
                        value="{{ $professional->full_name }}" required
                        class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none">
                    <p class="text-[11px] text-slate-400 font-medium mt-1">
                        Must match the government name registered on your SIM card for automated Safaricom Daraja B2C disbursement.
                    </p>
                </div>

                <!-- Live M-Pesa Integration Badge -->
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-950 text-xs flex items-start gap-2.5">
                    <span class="text-base text-emerald-600">⚡</span>
                    <div>
                        <b class="font-black text-emerald-900 block">Safaricom Daraja Gateway Ready</b>
                        <span class="text-[11.5px] text-emerald-800">
                            Withdrawal disbursements are initiated via Safaricom Daraja B2C directly to this registered M-Pesa line.
                        </span>
                    </div>
                </div>
            </div>

            <!-- TAB 2: BANK ACCOUNT (EFT / RTGS) -->
            <div id="modal-bank-fields" class="space-y-3.5 hidden">
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                        Bank Name *
                    </label>
                    <select name="bank_name" id="modal-bank-name"
                        class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none cursor-pointer">
                        <option value="Equity Bank" selected>Equity Bank Kenya</option>
                        <option value="KCB Bank">KCB Bank (Kenya Commercial Bank)</option>
                        <option value="Co-operative Bank">Co-operative Bank of Kenya</option>
                        <option value="Standard Chartered">Standard Chartered Bank Kenya</option>
                        <option value="Absa Bank">Absa Bank Kenya</option>
                        <option value="NCBA Bank">NCBA Bank Kenya</option>
                        <option value="Stanbic Bank">Stanbic Bank Kenya</option>
                        <option value="Diamond Trust Bank">Diamond Trust Bank (DTB)</option>
                        <option value="I&M Bank">I&M Bank</option>
                        <option value="Family Bank">Family Bank</option>
                        <option value="Other Bank">Other Bank</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                        Account Number *
                    </label>
                    <input type="text" name="account_number" id="modal-bank-account" placeholder="e.g. 0123456789012"
                        class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 text-xs sm:text-sm font-black text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                        Account Holder Full Name *
                    </label>
                    <input type="text" name="bank_account_name" id="modal-bank-holder" value="{{ $professional->full_name }}"
                        class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-3 text-xs sm:text-sm font-bold text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                            Branch Code / Name
                        </label>
                        <input type="text" name="branch_code" id="modal-bank-branch" placeholder="e.g. Westlands"
                            class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-600 mb-1.5">
                            SWIFT / BIC Code
                        </label>
                        <input type="text" name="swift_ifsc" id="modal-bank-swift" placeholder="e.g. EQBLKENA"
                            class="w-full bg-[#f4f4f2] border-0 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-950 focus:ring-2 focus:ring-amber-500 outline-none">
                    </div>
                </div>
            </div>

            <!-- Set as Default Checkbox -->
            <div class="pt-1">
                <label class="flex items-center gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="is_default" value="1" checked
                        class="w-4 h-4 rounded text-amber-500 focus:ring-amber-500 border-slate-300">
                    <span class="text-xs font-bold text-slate-700">
                        Set as active withdrawal method for upcoming payouts
                    </span>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closePayoutMethodModal()"
                    class="px-5 py-2.5 rounded-full bg-[#f4f4f2] hover:bg-[#e8e8e6] text-[#111110] font-bold text-xs sm:text-sm transition-all border-0 cursor-pointer">
                    Cancel
                </button>
                <button type="submit" id="modal-submit-btn"
                    class="px-6 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-xs sm:text-sm shadow-sm hover:shadow-md transition-all border-0 cursor-pointer flex items-center gap-2">
                    <span>Save Payout Method</span>
                </button>
            </div>
        </form>

    </div>
</div>

<!-- Meta AI MyWallet Client-Side Script -->
<script>
    let figuresVisible = true;
    let currentCategory = 'all';
    let currentTimeframe = 'all';
    let searchQuery = '';

    // Scroll to withdraw card
    function scrollToWithdrawPanel() {
        const panel = document.getElementById('withdraw-panel');
        if (panel) {
            panel.scrollIntoView({ behavior: 'smooth' });
            const input = document.getElementById('withdraw-amount-input');
            if (input) {
                setTimeout(() => input.focus(), 400);
            }
        }
    }

    // Set withdraw amount helper
    function setWithdrawAmount(val) {
        const input = document.getElementById('withdraw-amount-input');
        if (input) {
            input.value = Math.max(0, Math.floor(val));
            input.focus();
        }
    }

    // ==================== MODAL CONTROLS ====================
    function openPayoutMethodModal() {
        const modal = document.getElementById('add-payout-modal');
        if (modal) {
            modal.classList.remove('hidden');
            const phoneInput = document.getElementById('modal-mobile-number');
            if (phoneInput && !phoneInput.value) {
                setTimeout(() => phoneInput.focus(), 200);
            }
        }
    }

    function closePayoutMethodModal() {
        const modal = document.getElementById('add-payout-modal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    // Close on backdrop click
    document.getElementById('add-payout-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closePayoutMethodModal();
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closePayoutMethodModal();
        }
    });

    // Switch between Mobile Money and Bank Account tabs in modal
    function switchPayoutModalTab(type) {
        const accountTypeInput = document.getElementById('modal-account-type');
        const mobileFields = document.getElementById('modal-mobile-fields');
        const bankFields = document.getElementById('modal-bank-fields');
        const btnMobile = document.getElementById('tab-btn-mobile');
        const btnBank = document.getElementById('tab-btn-bank');

        accountTypeInput.value = type;

        if (type === 'mobile_money') {
            mobileFields.classList.remove('hidden');
            bankFields.classList.add('hidden');
            btnMobile.className = 'flex-1 py-2.5 rounded-xl text-xs font-black transition-all bg-[#111110] text-white shadow-xs border-0 cursor-pointer flex items-center justify-center gap-2';
            btnBank.className = 'flex-1 py-2.5 rounded-xl text-xs font-bold transition-all text-[#111110] hover:text-slate-900 border-0 cursor-pointer flex items-center justify-center gap-2';
            
            const mobNum = document.getElementById('modal-mobile-number');
            if (mobNum) mobNum.setAttribute('required', 'required');
            const bankAcc = document.getElementById('modal-bank-account');
            if (bankAcc) bankAcc.removeAttribute('required');
        } else {
            mobileFields.classList.add('hidden');
            bankFields.classList.remove('hidden');
            btnBank.className = 'flex-1 py-2.5 rounded-xl text-xs font-black transition-all bg-[#111110] text-white shadow-xs border-0 cursor-pointer flex items-center justify-center gap-2';
            btnMobile.className = 'flex-1 py-2.5 rounded-xl text-xs font-bold transition-all text-[#111110] hover:text-slate-900 border-0 cursor-pointer flex items-center justify-center gap-2';
            
            const mobNum = document.getElementById('modal-mobile-number');
            if (mobNum) mobNum.removeAttribute('required');
            const bankAcc = document.getElementById('modal-bank-account');
            if (bankAcc) bankAcc.setAttribute('required', 'required');
        }
    }

    // Submit Modal Payout Method via AJAX
    async function submitModalPayoutMethod() {
        const form = document.getElementById('modal-payout-form');
        const submitBtn = document.getElementById('modal-submit-btn');
        const accountType = document.getElementById('modal-account-type').value;

        const origBtnText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-slate-950 inline" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span>Saving...</span>
        `;

        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                || document.querySelector('input[name="_token"]')?.value;

            const res = await fetch("{{ route('professional.payment-details.update') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();

            if (res.ok && data.success) {
                const methodLabel = data.method || (accountType === 'mobile_money' ? 'M-Pesa Payout' : 'Bank Payout');

                // 1. Append to Payout Methods aside container
                const container = document.getElementById('payout-methods-container');
                if (container) {
                    const row = document.createElement('div');
                    row.className = 'payout-method-row flex items-center justify-between bg-[#f4f4f2] rounded-2xl px-4 py-2.5 transition-all animate-fadeIn';
                    row.innerHTML = `
                        <span class="text-[13px] font-bold text-slate-900 truncate mr-2">${methodLabel}</span>
                        <span class="text-[11px] font-black bg-[#e8f8f0] text-[#0f7a55] px-2.5 py-0.5 rounded-full shrink-0">
                            Active
                        </span>
                    `;
                    container.appendChild(row);
                }

                // 2. Add and select option in the withdraw select dropdown
                const select = document.getElementById('withdraw-payout-select');
                if (select) {
                    const opt = document.createElement('option');
                    opt.value = methodLabel;
                    opt.textContent = methodLabel;
                    opt.selected = true;
                    select.appendChild(opt);
                }

                // 3. Update count
                const countBadge = document.getElementById('payout-methods-count');
                if (countBadge && data.methods) {
                    countBadge.textContent = `${data.methods.length} Saved`;
                }

                // 4. Show live toast
                showLiveToast(data.message || `Payout method "${methodLabel}" linked successfully!`);

                // 5. Close modal
                closePayoutMethodModal();
            } else {
                alert(data.message || 'Could not link payout method. Please verify all required fields.');
            }
        } catch (err) {
            console.error('Modal payout submit error:', err);
            // Fallback: regular submit
            form.submit();
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origBtnText;
        }
    }

    function showLiveToast(msg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: msg,
                timer: 4000,
                showConfirmButton: false
            });
        }
        const banner = document.getElementById('live-wallet-toast');
        const text = document.getElementById('live-wallet-toast-text');
        if (banner && text) {
            text.textContent = msg;
            banner.classList.remove('hidden');
            setTimeout(() => {
                banner.classList.add('hidden');
            }, 6000);
        }
    }

    // Toggle Hide/Show Figures
    function toggleMaskFigures() {
        figuresVisible = !figuresVisible;
        const textSpan = document.getElementById('toggle-figures-text');
        const iconVis = document.getElementById('eye-icon-visible');
        const iconHid = document.getElementById('eye-icon-hidden');

        if (figuresVisible) {
            textSpan.textContent = 'Hide figures';
            iconVis.classList.remove('hidden');
            iconHid.classList.add('hidden');
        } else {
            textSpan.textContent = 'Show figures';
            iconVis.classList.add('hidden');
            iconHid.classList.remove('hidden');
        }

        document.querySelectorAll('.maskable-fig').forEach(el => {
            const raw = el.getAttribute('data-raw');
            if (figuresVisible) {
                const num = parseFloat(raw) || 0;
                el.textContent = 'KES ' + num.toLocaleString();
            } else {
                el.textContent = '••••••';
            }
        });
    }

    // Timeframe Filter (All time, This week, This month)
    function filterTimeframe(val) {
        currentTimeframe = val;
        applyFilters();
    }

    // Category Filter: All, Held, Cleared, Withdrawals
    function setCategoryFilter(cat, btn) {
        currentCategory = cat;
        document.querySelectorAll('.tx-filter-btn').forEach(b => {
            b.classList.remove('bg-[#111110]', 'text-white');
            b.classList.add('bg-[#f4f4f2]', 'text-[#111110]');
        });
        btn.classList.remove('bg-[#f4f4f2]', 'text-[#111110]');
        btn.classList.add('bg-[#111110]', 'text-white');
        applyFilters();
    }

    // Search query filter
    function handleTxSearch(val) {
        searchQuery = (val || '').toLowerCase().trim();
        applyFilters();
    }

    // Master filter runner
    function applyFilters() {
        const rows = document.querySelectorAll('.tx-row');
        let visibleCount = 0;
        const now = new Date();

        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const type = row.getAttribute('data-type');
            const search = row.getAttribute('data-search') || '';
            const dateStr = row.getAttribute('data-date');
            
            // Category check
            let matchesCategory = false;
            if (currentCategory === 'all') {
                matchesCategory = true;
            } else if (currentCategory === 'Withdrawals') {
                matchesCategory = (type === 'Withdrawal');
            } else {
                matchesCategory = (status === currentCategory);
            }

            // Search check
            let matchesSearch = true;
            if (searchQuery) {
                matchesSearch = search.includes(searchQuery);
            }

            // Timeframe check
            let matchesTimeframe = true;
            if (currentTimeframe !== 'all' && dateStr) {
                const rowDate = new Date(dateStr);
                const diffDays = (now - rowDate) / (1000 * 60 * 60 * 24);
                if (currentTimeframe === 'week' && diffDays > 7) {
                    matchesTimeframe = false;
                } else if (currentTimeframe === 'month' && diffDays > 31) {
                    matchesTimeframe = false;
                }
            }

            if (matchesCategory && matchesSearch && matchesTimeframe) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noRes = document.getElementById('tx-no-results-msg');
        if (noRes) {
            noRes.classList.toggle('hidden', visibleCount > 0);
        }

        // Update counter label
        const counter = document.getElementById('tx-shown-counter');
        if (counter) {
            const tfLabel = currentTimeframe === 'week' ? 'This week' : (currentTimeframe === 'month' ? 'This month' : 'All time');
            counter.textContent = `${tfLabel} • ${visibleCount} transactions shown`;
        }
    }

    // Submit Withdrawal Request via AJAX
    async function submitWithdrawal() {
        const amountInput = document.getElementById('withdraw-amount-input');
        const payoutSelect = document.getElementById('withdraw-payout-select');
        const submitBtn = document.getElementById('withdraw-submit-btn');
        const feedbackBox = document.getElementById('withdraw-feedback-box');
        const feedbackText = document.getElementById('withdraw-feedback-text');

        const amount = parseFloat(amountInput.value);
        if (!amount || amount < 10) {
            alert('Please enter a valid amount of at least KES 10.');
            return;
        }

        const payoutMethod = payoutSelect.value;
        const origBtnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing withdrawal...';
        feedbackBox.classList.add('hidden');

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                || document.querySelector('input[name="_token"]')?.value;

            const res = await fetch("{{ route('professional.wallet.withdraw') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    amount: amount,
                    payout_method: payoutMethod
                })
            });

            const data = await res.json();

            if (res.ok && data.success) {
                // Update live available balance card
                const statAvailable = document.getElementById('stat-available-val');
                if (statAvailable && typeof data.new_available !== 'undefined') {
                    statAvailable.setAttribute('data-raw', data.new_available);
                    statAvailable.textContent = figuresVisible ? ('KES ' + data.new_available.toLocaleString()) : '••••••';
                }

                // Show feedback
                feedbackText.textContent = data.message || `Withdrawal request of KES ${amount.toLocaleString()} submitted successfully!`;
                feedbackBox.classList.remove('hidden');

                // Prepend to Recent Withdrawals list
                const recList = document.getElementById('recent-withdrawals-list');
                const noRecMsg = document.getElementById('no-recent-withdrawals-msg');
                if (noRecMsg) noRecMsg.remove();

                const newRecDiv = document.createElement('div');
                newRecDiv.className = 'flex items-center justify-between text-[13px] py-1 border-b border-slate-100 last:border-0 animate-fadeIn';
                newRecDiv.innerHTML = `
                    <div>
                        <span class="text-slate-500 font-medium text-xs block">Today</span>
                        <span class="text-[11px] text-slate-400 font-medium">${payoutMethod}</span>
                    </div>
                    <div class="text-right">
                        <b class="text-slate-900 text-xs sm:text-sm block maskable-fig" data-raw="${amount}">
                            ${figuresVisible ? ('KES ' + amount.toLocaleString()) : '••••••'}
                        </b>
                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-[#fff7e0] text-[#92400e]">
                            Pending
                        </span>
                    </div>
                `;
                if (recList) recList.prepend(newRecDiv);

                // Prepend to Transactions Table
                const tbody = document.getElementById('tx-tbody');
                const emptyRow = document.getElementById('tx-empty-state');
                if (emptyRow) emptyRow.remove();

                const tr = document.createElement('tr');
                tr.className = 'tx-row transition-colors hover:bg-slate-50/70 animate-fadeIn';
                tr.setAttribute('data-status', 'Held');
                tr.setAttribute('data-type', 'Withdrawal');
                tr.setAttribute('data-date', new Date().toISOString().slice(0, 10));
                tr.setAttribute('data-search', `withdrawal ${payoutMethod} pending held`.toLowerCase());
                tr.innerHTML = `
                    <td class="py-3.5 pr-3 whitespace-nowrap text-slate-600 font-medium text-xs">Today</td>
                    <td class="py-3.5 pr-3 font-bold text-slate-900">Withdrawal — ${payoutMethod}</td>
                    <td class="py-3.5 pr-3 text-slate-500 font-medium text-xs">Withdrawal</td>
                    <td class="py-3.5 pr-3 text-right font-black text-xs sm:text-sm text-red-500">
                        <span class="mr-0.5">−</span>
                        <span class="maskable-fig" data-raw="${amount}">${figuresVisible ? ('KES ' + amount.toLocaleString()) : '••••••'}</span>
                    </td>
                    <td class="py-3.5 text-right">
                        <span class="text-[11px] font-black px-2.5 py-1 rounded-full bg-[#fff7e0] text-[#92400e]">
                            Held
                        </span>
                    </td>
                `;
                if (tbody) tbody.prepend(tr);

                feedbackBox.className = 'p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-black block';
                applyFilters();
            } else {
                const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Withdrawal could not be processed.');
                feedbackText.textContent = errMsg;
                feedbackBox.className = 'p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold block';
            }
        } catch (err) {
            console.error('Withdrawal error:', err);
            // Fallback: standard submit
            document.getElementById('withdraw-form').submit();
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = origBtnText;
        }
    }
</script>
@endsection