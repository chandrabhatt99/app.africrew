@extends('layouts.staff')

@section('content')
<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    .chip {
        background-color: #f1f5f9;
        color: #334155;
        transition: all 0.15s ease-in-out;
    }
    .chip:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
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

@php
    $isThreadSelected = request()->has('thread') || request()->has('request_id');
    $currentTab = request()->query('tab', 'chats');
    if (!in_array($currentTab, ['chats', 'groups', 'tickets', 'complaints'])) {
        $currentTab = 'chats';
    }
@endphp

<div class="space-y-5 mb-8">

    <!-- Top Connect Header matching Meta AI -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">Connect</h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">Chat crew, clients &amp; groups. Groups are per event.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold bg-slate-100 text-slate-700 px-3.5 py-1.5 rounded-full border border-slate-200/60 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span id="header-unread-count">{{ $totalUnread ?? 0 }} unread</span>
                <span class="text-slate-300">•</span>
                <span>{{ $groupsCount ?? count($eventGroups ?? []) }} groups</span>
                <span class="text-slate-300">•</span>
                <span>{{ $openTicketsCount ?? 0 }} open tickets</span>
            </span>
        </div>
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

    @if(session('warning'))
        <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 font-bold text-xs flex items-center justify-between shadow-2xs">
            <div class="flex items-center gap-2">
                <span class="text-base">⚠</span>
                <span>{{ session('warning') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-700 hover:text-amber-950 text-sm">✕</button>
        </div>
    @endif

    <!-- Category Tabs Navigation matching Meta AI -->
    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-1">
        <button type="button" onclick="switchMainTab('chats')" id="tab-btn-chats"
            class="tab-nav-btn shrink-0 px-5 py-2.5 rounded-full text-xs sm:text-[13px] font-bold cursor-pointer transition-all {{ $currentTab === 'chats' ? 'bg-[#111110] text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
            💬 Chats
        </button>

        <button type="button" onclick="switchMainTab('groups')" id="tab-btn-groups"
            class="tab-nav-btn shrink-0 px-5 py-2.5 rounded-full text-xs sm:text-[13px] font-bold cursor-pointer transition-all {{ $currentTab === 'groups' ? 'bg-[#111110] text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
            👥 Groups
            @if(($groupsCount ?? 0) > 0)
                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-slate-200 text-slate-800 text-[11px] font-extrabold">{{ $groupsCount }}</span>
            @endif
        </button>

        <button type="button" onclick="switchMainTab('tickets')" id="tab-btn-tickets"
            class="tab-nav-btn shrink-0 px-5 py-2.5 rounded-full text-xs sm:text-[13px] font-bold cursor-pointer transition-all {{ $currentTab === 'tickets' ? 'bg-[#111110] text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
            🎫 Support Tickets
            @if(($openTicketsCount ?? 0) > 0)
                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-extrabold">{{ $openTicketsCount }}</span>
            @endif
        </button>

        <button type="button" onclick="switchMainTab('complaints')" id="tab-btn-complaints"
            class="tab-nav-btn shrink-0 px-5 py-2.5 rounded-full text-xs sm:text-[13px] font-bold cursor-pointer transition-all {{ $currentTab === 'complaints' ? 'bg-[#111110] text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-100' }}">
            ⚠️ Complaints
            @if(isset($complaints) && count($complaints) > 0)
                <span class="ml-1.5 px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-extrabold">{{ count($complaints) }}</span>
            @endif
        </button>
    </div>

    <!-- ======================================================== -->
    <!-- TAB 1: CHATS (Direct & Booking Chats + Negotiation)      -->
    <!-- ======================================================== -->
    <div id="tab-pane-chats" class="tab-pane {{ $currentTab === 'chats' ? 'block' : 'hidden' }}">
        <div class="bg-white border border-slate-200/90 rounded-[24px] shadow-sm overflow-hidden h-[calc(100vh-12rem)] min-h-[580px] grid grid-cols-1 lg:grid-cols-12">

            <!-- LEFT COLUMN: Conversation Threads List (4 cols on lg) -->
            <div class="{{ $isThreadSelected ? 'hidden lg:flex' : 'flex' }} lg:col-span-4 border-r border-slate-200/80 flex-col h-full bg-white min-h-0">
                
                <!-- Search & Sub-filters -->
                <div class="p-4 border-b border-slate-100 bg-white space-y-3 shrink-0">
                    <div class="relative">
                        <input type="text" id="conversation-search" onkeyup="filterConversations()" placeholder="Search chats..." class="field w-full !pl-9 !py-2.5 text-xs text-slate-800 placeholder-slate-400">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>

                    <!-- Filter Sub-Tabs: All, Clients, Crew -->
                    <div class="flex gap-1.5">
                        <button type="button" onclick="filterChatType('all')" id="chat-filter-all" class="chat-filter-pill flex-1 px-3 py-1.5 rounded-full text-xs font-bold bg-[#111110] text-white transition-all">All</button>
                        <button type="button" onclick="filterChatType('clients')" id="chat-filter-clients" class="chat-filter-pill flex-1 px-3 py-1.5 rounded-full text-xs font-bold chip transition-all">Clients</button>
                        <button type="button" onclick="filterChatType('crew')" id="chat-filter-crew" class="chat-filter-pill flex-1 px-3 py-1.5 rounded-full text-xs font-bold chip transition-all">Crew</button>
                    </div>
                </div>

                <!-- Scrollable Conversation List -->
                <div class="flex-1 overflow-y-auto custom-scrollbar p-2.5 space-y-1 min-h-0">
                    @forelse($conversations ?? [] as $conv)
                        @php
                            $isActive = isset($activeConversation) && $activeConversation['id'] === $conv['id'];
                            $prop = $conv['proposal'];
                            $status = $conv['status'];
                            $msgTime = !empty($conv['last_message_at']) ? date('h:i A', strtotime($conv['last_message_at'])) : '';
                            $unread = $conv['unread_count'] ?? 0;
                            $roleLower = strtolower($conv['counterpart_role'] ?? 'client');
                            $chatType = str_contains($roleLower, 'crew') ? 'crew' : 'clients';

                            // Generate consistent background color based on name
                            $colors = ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#ec4899', '#06b6d4', '#f97316'];
                            $colorIndex = abs(crc32($conv['counterpart_name'] ?? 'U')) % count($colors);
                            $avatarBg = $colors[$colorIndex];
                            
                            $initials = collect(explode(' ', $conv['counterpart_name'] ?? 'User'))
                                ->map(fn($part) => strtoupper(substr($part, 0, 1)))
                                ->take(2)
                                ->implode('');
                        @endphp
                        <a href="{{ route('connect') }}?thread={{ $conv['id'] }}" 
                           class="conv-card block p-3 rounded-2xl transition-all text-decoration-none {{ $isActive ? 'bg-slate-100 shadow-2xs' : 'hover:bg-slate-50' }}"
                           data-thread="{{ $conv['id'] }}"
                           data-search="{{ strtolower($conv['counterpart_name'] . ' ' . $conv['title']) }}"
                           data-type="{{ $chatType }}">
                            
                            <div class="flex items-center gap-3">
                                <!-- Avatar -->
                                <div class="relative shrink-0">
                                    @if(!empty($conv['counterpart_photo']))
                                        <img src="{{ get_storage_url($conv['counterpart_photo']) }}" class="w-11 h-11 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-11 h-11 rounded-full text-white font-extrabold text-xs flex items-center justify-center shadow-2xs" style="background-color: {{ $avatarBg }};">
                                            {{ $initials }}
                                        </div>
                                    @endif
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute bottom-0 right-0 border-2 border-white"></span>
                                </div>

                                <!-- Details -->
                                <div class="flex-grow min-w-0">
                                    <div class="flex items-center justify-between gap-1 mb-0.5">
                                        <h4 class="text-xs sm:text-[13px] font-bold text-slate-900 truncate">{{ $conv['counterpart_name'] }}</h4>
                                        <span class="conv-time text-[10px] text-slate-400 font-medium shrink-0">{{ $msgTime }}</span>
                                    </div>

                                    <div class="flex items-center justify-between gap-2">
                                        <p class="conv-snippet text-[11px] text-slate-500 font-normal truncate flex-1 leading-snug">
                                            {{ $conv['last_message'] ?: 'Conversation opened' }}
                                        </p>
                                        @if($unread > 0)
                                            <span class="conv-unread-badge px-2 py-0.5 rounded-full bg-emerald-500 text-white text-[10px] font-extrabold min-w-[18px] text-center shrink-0 shadow-2xs">
                                                {{ $unread }}
                                            </span>
                                        @elseif($status === 'accepted')
                                            <span class="w-4 h-4 rounded-full bg-emerald-500 text-white font-bold text-[9px] flex items-center justify-center shrink-0" title="Booking Confirmed">✓</span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 mt-1">
                                        <span class="text-[10px] font-semibold text-slate-400 px-2 py-0.5 rounded-full bg-slate-100">{{ $conv['counterpart_role'] ?? 'Client' }}</span>
                                        @if(!empty($conv['title']) && $conv['title'] !== 'Direct Chat')
                                            <span class="text-[10px] text-slate-400 truncate max-w-[120px]">• {{ $conv['title'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="text-center py-16 text-slate-400 text-xs italic space-y-2">
                            <span class="text-3xl block">💬</span>
                            <p class="font-bold text-slate-700">No Chats Found</p>
                            <p class="text-[11px] max-w-[200px] mx-auto text-slate-400">When clients book you or message you, your conversations will show up here.</p>
                        </div>
                    @endforelse
                </div>

            </div>

            <!-- MIDDLE & RIGHT COLUMNS: Active Chat Thread & Collapsible Info Aside -->
            <div class="{{ $isThreadSelected ? 'flex' : 'hidden lg:flex' }} lg:col-span-8 flex-col h-full bg-[#f8fafc] min-h-0 relative">
                
                @if(isset($activeConversation) && $activeConversation)
                    @php
                        $activeProp = $activeConversation['proposal'];
                        $isAccepted = $activeProp ? ($activeProp->status === 'accepted' || ($activeProp->staffingRequest && $activeProp->staffingRequest->status === 'accepted')) : false;
                        $activePrice = $activeConversation['counter_amount'] ?? ($activeProp?->counter_amount > 0 ? $activeProp->counter_amount : (($activeProp?->custom_quote_amount ?: 0) + ($activeProp?->travel_fee ?: 0)));
                        $counterpartPhone = $activeConversation['counterpart_phone'] ?? '919924424746';

                        $activeColors = ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#ec4899', '#06b6d4'];
                        $activeColor = $activeColors[abs(crc32($activeConversation['counterpart_name'])) % count($activeColors)];
                        $activeInitials = collect(explode(' ', $activeConversation['counterpart_name']))
                            ->map(fn($part) => strtoupper(substr($part, 0, 1)))
                            ->take(2)
                            ->implode('');
                    @endphp

                    <div class="flex-1 flex flex-col min-h-0">
                        <!-- Top Active Chat Header -->
                        <div class="p-3.5 px-4 sm:px-5 bg-white border-b border-slate-200 flex items-center justify-between shrink-0 shadow-2xs z-10">
                            <div class="flex items-center gap-3 min-w-0">
                                <!-- Mobile Back Button -->
                                <a href="{{ route('connect') }}" class="lg:hidden p-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-full transition-all text-decoration-none shrink-0" title="Back to Chats List">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                    </svg>
                                </a>

                                <div class="relative shrink-0">
                                    @if(!empty($activeConversation['counterpart_photo']))
                                        <img src="{{ get_storage_url($activeConversation['counterpart_photo']) }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-10 h-10 rounded-full text-white font-extrabold text-xs flex items-center justify-center shadow-2xs" style="background-color: {{ $activeColor }};">
                                            {{ $activeInitials }}
                                        </div>
                                    @endif
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 absolute bottom-0 right-0 border-2 border-white"></span>
                                </div>
                                
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                                        <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight truncate">{{ $activeConversation['counterpart_name'] }}</h3>
                                    </div>
                                    <p class="text-[11px] text-slate-400 font-medium mt-0.5">
                                        <span>{{ $activeConversation['counterpart_role'] }}</span>
                                        <span class="text-slate-300">•</span>
                                        <span class="text-emerald-600 font-semibold">Online</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Header Actions matching Meta AI: Phone, Video, Toggle Info Drawer -->
                            <div class="flex items-center gap-2">
                                <a href="tel:{{ $counterpartPhone }}" class="w-9 h-9 rounded-full chip grid place-items-center text-slate-700 hover:text-slate-950 text-decoration-none" title="Call {{ $counterpartPhone }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                </a>

                                <button type="button" onclick="alert('Video meeting can be launched during scheduled event shifts.')" class="w-9 h-9 rounded-full chip grid place-items-center text-slate-700 hover:text-slate-950" title="Start Video Call">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                </button>

                                <button type="button" onclick="toggleContactDrawer()" class="w-9 h-9 rounded-full chip grid place-items-center text-slate-700 hover:text-slate-950" title="Contact & Event Info">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Price Negotiation Banner inside Chat Header -->
                        @if($activeProp)
                            @php
                                $isClient = $user->role === 'client' || ($activeProp->staffingRequest && $activeProp->staffingRequest->user_id === $user->id);
                                $lastCounterMsg = $messages->where('negotiation_status', 'countered')->last();
                                if ($lastCounterMsg) {
                                    $isOfferSender = ($lastCounterMsg->sender_id === $user->id);
                                } else {
                                    $isOfferSender = $isClient;
                                }
                            @endphp

                            @if($isAccepted)
                                <div class="bg-emerald-50/90 border-b border-emerald-200/80 p-2.5 px-4 sm:px-5 flex flex-wrap items-center justify-between gap-2 shrink-0">
                                    <div>
                                        <span class="text-xs font-bold text-emerald-950">🤝 Agreed Rate: <strong class="text-emerald-700 font-extrabold">KES {{ number_format($activePrice, 2) }}</strong></span>
                                    </div>
                                    <div>
                                        <span class="px-3 py-1 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center gap-1 shadow-2xs">
                                            ✓ Booking Rate Locked
                                        </span>
                                    </div>
                                </div>
                            @elseif($isOfferSender)
                                <div class="bg-amber-50/90 border-b border-amber-200/80 p-2.5 px-4 sm:px-5 flex flex-wrap items-center justify-between gap-2 shrink-0">
                                    <div>
                                        <span class="text-xs font-bold text-amber-950">🤝 Rate Proposal: <strong class="text-emerald-700 font-extrabold">KES {{ number_format($activePrice, 2) }}</strong></span>
                                    </div>
                                    <div>
                                        <span class="px-3 py-1 rounded-full bg-amber-200/80 text-amber-950 font-bold text-xs flex items-center gap-1 shadow-2xs border border-amber-300">
                                            ⏳ Awaiting {{ $isClient ? 'Crew' : 'Client' }} Response
                                        </span>
                                    </div>
                                </div>
                            @else
                                <div class="bg-amber-50/90 border-b border-amber-200/80 p-2.5 px-4 sm:px-5 flex flex-wrap items-center justify-between gap-2 shrink-0">
                                    <div>
                                        <span class="text-xs font-bold text-amber-950">🤝 Rate Proposal: <strong class="text-emerald-700 font-extrabold">KES {{ number_format($activePrice, 2) }}</strong></span>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button type="button" 
                                            onclick="openCounterModal({{ $activeProp->id }}, {{ $activeProp->custom_quote_amount ?: 3500 }}, {{ $activeProp->travel_fee ?: 0 }})" 
                                            class="px-3 py-1 rounded-full bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-2xs border-0 transition-all cursor-pointer">
                                            💬 Counter
                                        </button>

                                        <form method="POST" action="{{ route('messages.acceptPrice') }}">
                                            @csrf
                                            <input type="hidden" name="proposal_id" value="{{ $activeProp->id }}">
                                            <button type="submit" onclick="return confirm('Accept this price quote and confirm event booking?')" class="px-3.5 py-1 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-2xs transition-all border-0 cursor-pointer">
                                                ✓ Accept Quote
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @endif

                        <!-- Chat Messages Feed with Today separator pill -->
                        <div id="message-stream" class="flex-1 overflow-y-auto custom-scrollbar p-4 sm:p-5 space-y-3 relative min-h-0 bg-slate-50">
                            
                            <!-- Date Separator Pill matching Meta AI -->
                            <div class="text-center my-2">
                                <span class="text-[11px] font-bold bg-white text-slate-500 px-3 py-1 rounded-full border border-slate-200/70 shadow-2xs">Today</span>
                            </div>

                            @forelse($messages as $msg)
                                @php
                                    $isSelf = $msg->sender_id === $user->id;
                                    $msgTime = $msg->created_at ? $msg->created_at->format('h:i A') : 'Just now';
                                @endphp
                                <div class="flex flex-col {{ $isSelf ? 'items-end' : 'items-start' }}" id="msg-{{ $msg->id }}">
                                    
                                    <div class="max-w-[85%] sm:max-w-md lg:max-w-lg p-3 sm:p-3.5 text-xs shadow-2xs relative break-words text-wrap {{ $isSelf ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-medium rounded-2xl rounded-br-md' : 'bg-white text-slate-900 rounded-2xl rounded-bl-md border border-slate-200/80' }}">
                                        
                                        @if(!$isSelf)
                                            <div class="text-[10px] font-bold text-amber-700 mb-1 flex items-center justify-between gap-3">
                                                <span>{{ $msg->sender?->name ?: $activeConversation['counterpart_name'] }}</span>
                                            </div>
                                        @endif

                                        @if($msg->negotiation_status === 'countered')
                                            <div class="mb-2 p-2 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-950 font-bold text-[11px] flex items-center justify-between gap-2">
                                                <span>💼 Counter Price:</span>
                                                <span class="font-extrabold text-emerald-900">KES {{ number_format($msg->negotiated_price ?: 0, 2) }}</span>
                                            </div>
                                        @elseif($msg->negotiation_status === 'accepted')
                                            <div class="mb-2 p-2 rounded-xl bg-emerald-500/20 border border-emerald-600/40 text-emerald-950 font-extrabold text-[11px] flex items-center justify-between gap-2">
                                                <span>🎉 Booking Price Locked:</span>
                                                <span class="font-extrabold text-emerald-900">KES {{ number_format($msg->negotiated_price ?: 0, 2) }}</span>
                                            </div>
                                        @endif

                                        @if(!empty($msg->message))
                                            <p class="leading-relaxed whitespace-pre-wrap font-normal text-xs break-words overflow-hidden">{{ $msg->message }}</p>
                                        @endif

                                        @if($msg->attachment_path)
                                            <a href="{{ get_storage_url($msg->attachment_path) }}" target="_blank" download class="flex items-center gap-2 p-2 rounded-xl {{ $isSelf ? 'bg-amber-600/20 border border-amber-600/30 text-slate-950' : 'bg-slate-100 border border-slate-200 text-slate-900' }} text-xs font-bold my-1.5 text-decoration-none hover:opacity-90 transition-all max-w-full">
                                                <span class="text-base shrink-0">📎</span>
                                                <span class="truncate flex-1 min-w-0">{{ $msg->attachment_name ?: 'Download File Attachment' }}</span>
                                                <span class="text-[10px] {{ $isSelf ? 'text-slate-950 bg-amber-400' : 'text-emerald-700 bg-emerald-100' }} font-bold px-2 py-0.5 rounded-md shrink-0">Download ↓</span>
                                            </a>
                                        @endif

                                        <span class="text-[10px] {{ $isSelf ? 'text-amber-950/70' : 'text-slate-400' }} font-medium block text-right mt-1">{{ $msgTime }}</span>
                                    </div>
                                </div>
                            @empty
                                <div id="no-messages-prompt" class="text-center py-16 text-slate-400 space-y-2">
                                    <span class="text-3xl block">👋</span>
                                    <p class="text-xs font-bold text-slate-700">No Messages Yet</p>
                                    <p class="text-[11px] text-slate-400 max-w-xs mx-auto">Send a message below to connect regarding this event schedule and logistics.</p>
                                </div>
                            @endforelse
                        </div>

                        <!-- Chat Bottom Send Bar -->
                        <div class="p-3 bg-white border-t border-slate-200">
                            <!-- Attachment Selected Preview Pill -->
                            <div id="attachment-preview-badge" class="hidden items-center justify-between gap-2 p-2 px-3 mb-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold">
                                <div class="flex items-center gap-2 truncate">
                                    <span>📎</span>
                                    <span id="attachment-name-text" class="truncate font-bold text-slate-800"></span>
                                </div>
                                <button type="button" onclick="clearSelectedAttachment()" class="text-slate-400 hover:text-slate-700 font-bold px-1 text-sm">✕</button>
                            </div>

                            <form id="chat-send-form" method="POST" action="{{ route('messages.send') }}" enctype="multipart/form-data" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="receiver_id" value="{{ $activeConversation['counterpart_user_id'] }}">
                                <input type="hidden" name="staffing_request_id" value="{{ $activeConversation['staffing_request_id'] }}">

                                <!-- File Attachment Input Button -->
                                <label for="chat-attachment-input" class="w-10 h-10 rounded-full chip grid place-items-center cursor-pointer shrink-0" title="Attach Document">
                                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    <input type="file" id="chat-attachment-input" name="attachment" onchange="previewSelectedAttachment(this)" class="hidden">
                                </label>

                                <!-- Photo Upload Input Button -->
                                <label for="chat-photo-input" class="w-10 h-10 rounded-full chip grid place-items-center cursor-pointer shrink-0" title="Attach Photo">
                                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <input type="file" id="chat-photo-input" accept="image/*" onchange="previewSelectedAttachment(this)" class="hidden">
                                </label>

                                <!-- Text Message Input Field -->
                                <div class="relative flex-1">
                                    <input type="text" id="chat-input" name="message" placeholder="Type a message..." autocomplete="off" class="field w-full !py-2.5 !pr-10 text-xs font-medium text-slate-800 placeholder-slate-400">
                                    <button type="button" onclick="toggleEmojiPicker()" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600" title="Emoji">😊</button>

                                    <!-- Quick Emoji Picker -->
                                    <div id="emoji-picker-popup" class="hidden absolute bottom-12 right-0 bg-white border border-slate-200 rounded-2xl shadow-xl p-2.5 grid grid-cols-6 gap-1.5 z-30">
                                        @foreach(['👍', '🙏', '🎉', '🤝', '🔥', '❤️', '👏', '✅', '💼', '⭐', '💯', '😊'] as $emoji)
                                            <button type="button" onclick="insertEmoji('{{ $emoji }}')" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-base grid place-items-center">{{ $emoji }}</button>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Send Action Button -->
                                <button type="submit" id="send-btn" class="px-5 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs flex items-center gap-1.5 shadow-md shadow-amber-500/20 hover:brightness-105 transition-all shrink-0">
                                    <span>Send</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Collapsible Contact & Event Info Drawer matching Meta AI -->
                    <div id="contact-info-drawer" class="hidden absolute inset-y-0 right-0 w-80 bg-white border-l border-slate-200/90 shadow-2xl z-20 flex-col overflow-y-auto custom-scrollbar p-5 space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="font-extrabold text-sm text-slate-900">Contact / Event info</h3>
                            <button type="button" onclick="toggleContactDrawer()" class="p-1 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700">✕</button>
                        </div>

                        <!-- Large Avatar & Name -->
                        <div class="flex flex-col items-center text-center">
                            @if(!empty($activeConversation['counterpart_photo']))
                                <img src="{{ get_storage_url($activeConversation['counterpart_photo']) }}" class="w-20 h-20 rounded-full object-cover border-2 border-slate-200 shadow-sm">
                            @else
                                <div class="w-20 h-20 rounded-full text-white font-extrabold text-xl flex items-center justify-center shadow-sm" style="background-color: {{ $activeColor }};">
                                    {{ $activeInitials }}
                                </div>
                            @endif
                            <h4 class="font-bold text-slate-900 text-sm mt-3">{{ $activeConversation['counterpart_name'] }}</h4>
                            <span class="text-xs text-slate-500 font-semibold">{{ $activeConversation['counterpart_role'] }}</span>
                        </div>

                        <!-- Contact Details Card -->
                        <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/70 space-y-2 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-400 font-medium">Phone:</span>
                                <span class="text-slate-800 font-bold">{{ $counterpartPhone }}</span>
                            </div>
                            @if(!empty($activeConversation['title']))
                                <div class="flex justify-between">
                                    <span class="text-slate-400 font-medium">Event:</span>
                                    <span class="text-slate-800 font-bold truncate max-w-[150px]">{{ $activeConversation['title'] }}</span>
                                </div>
                            @endif
                            @if($activeProp)
                                <div class="flex justify-between">
                                    <span class="text-slate-400 font-medium">Booking Status:</span>
                                    <span class="text-emerald-700 font-extrabold uppercase text-[10px]">{{ $activeProp->status }}</span>
                                </div>
                            @endif
                        </div>

                        <!-- Actions -->
                        <div class="space-y-2 pt-2">
                            <a href="tel:{{ $counterpartPhone }}" class="w-full py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs flex items-center justify-center gap-2 text-decoration-none transition-all">
                                📞 Call Direct
                            </a>
                            @if(isset($prof))
                                <a href="{{ route('professional.profile') }}" class="w-full py-2.5 rounded-full border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs flex items-center justify-center gap-2 text-decoration-none transition-all">
                                    👤 My Digital CV
                                </a>
                            @endif
                        </div>
                    </div>

                @else
                    <div class="h-full flex flex-col items-center justify-center p-8 text-center text-slate-400">
                        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center text-2xl mb-3 shadow-2xs">💬</div>
                        <h3 class="font-extrabold text-slate-800 text-sm">Select a Conversation</h3>
                        <p class="text-xs text-slate-400 max-w-xs mt-1">Choose a conversation from the left to view messages, agree on gig pricing, and coordinate event shifts.</p>
                    </div>
                @endif

            </div>

        </div>
    </div>

    <!-- ======================================================== -->
    <!-- TAB 2: GROUPS (Per-Event Crew Group Chats)                -->
    <!-- ======================================================== -->
    <div id="tab-pane-groups" class="tab-pane {{ $currentTab === 'groups' ? 'block' : 'hidden' }}">
        
        <!-- Header & New Group Action -->
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base sm:text-lg">Event Crew Groups</h3>
                <p class="text-xs text-slate-500 font-medium">Crew coordination channels grouped by confirmed event gigs.</p>
            </div>
            <button type="button" onclick="openNewGroupModal()" class="px-4 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs flex items-center gap-1.5 shadow-md shadow-amber-500/20 hover:brightness-105 transition-all">
                <span>+</span>
                <span>New Group</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($eventGroups ?? [] as $group)
                <div class="bg-white border border-slate-200/90 rounded-[24px] p-5 hover:border-slate-400 transition-all shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-500 to-amber-400 text-slate-950 flex items-center justify-center font-black text-lg shadow-2xs">
                                👥
                            </div>
                            <span class="text-[11px] font-bold bg-slate-100 text-slate-700 px-3 py-1 rounded-full border border-slate-200/60">
                                {{ $group['members'] }} crew members
                            </span>
                        </div>

                        <h4 class="font-extrabold text-slate-900 text-sm mt-3">{{ $group['name'] }}</h4>
                        <p class="text-xs text-slate-400 font-medium mt-0.5">{{ $group['event'] }}</p>
                        <p class="text-xs text-slate-600 mt-2 line-clamp-2 leading-relaxed">{{ $group['desc'] }}</p>
                        
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Roster Preview:</span>
                            <p class="text-xs text-slate-700 font-semibold truncate">{{ $group['members_list'] }}</p>
                        </div>
                    </div>

                    <div class="mt-4 pt-3">
                        <a href="{{ route('connect') }}?thread=req_{{ $group['request_id'] }}" class="w-full py-2.5 rounded-full bg-slate-900 hover:bg-black text-white font-bold text-xs flex items-center justify-center gap-1 text-decoration-none transition-all">
                            <span>Open Crew Chat</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            @empty
                <!-- Demo fallback card if no staffing requests yet -->
                <div class="bg-white border border-slate-200/90 rounded-[24px] p-5 shadow-sm sm:col-span-2 lg:col-span-3 text-center py-12">
                    <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center text-3xl mx-auto mb-3">👥</div>
                    <h4 class="font-extrabold text-slate-900 text-sm">No Event Groups Assigned</h4>
                    <p class="text-xs text-slate-400 max-w-md mx-auto mt-1">Crew group channels activate automatically when you confirm gigs or event staffing assignments with clients.</p>
                    <button type="button" onclick="openNewGroupModal()" class="mt-4 px-5 py-2.5 rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-black transition-all">
                        + Create Custom Group
                    </button>
                </div>
            @endforelse
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- TAB 3: SUPPORT TICKETS (Operations & Help Desk)          -->
    <!-- ======================================================== -->
    <div id="tab-pane-tickets" class="tab-pane {{ $currentTab === 'tickets' ? 'block' : 'hidden' }}">
        
        <!-- Header & Action -->
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base sm:text-lg">Support Tickets</h3>
                <p class="text-xs text-slate-500 font-medium">Direct support assistance from the AfriCrew operations team.</p>
            </div>
            <button type="button" onclick="openNewTicketModal('support')" class="px-4 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs flex items-center gap-1.5 shadow-md shadow-amber-500/20 hover:brightness-105 transition-all">
                <span>+</span>
                <span>New Ticket</span>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Tickets List -->
            <div class="lg:col-span-5 space-y-3">
                @forelse($supportTickets ?? [] as $t)
                    @php
                        $statusColors = [
                            'open' => 'bg-amber-100 text-amber-900 border-amber-200',
                            'in progress' => 'bg-blue-100 text-blue-900 border-blue-200',
                            'resolved' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
                            'closed' => 'bg-slate-100 text-slate-700 border-slate-200',
                        ];
                        $statusClass = $statusColors[strtolower($t->status)] ?? 'bg-slate-100 text-slate-800';
                    @endphp
                    <div onclick="selectTicketView({{ $t->id }}, '{{ addslashes($t->subject) }}', '{{ $t->ticket_number }}', '{{ strtoupper($t->priority) }}', '{{ strtoupper($t->status) }}', '{{ addslashes(str_replace(["\r", "\n"], ' ', $t->description)) }}', '{{ addslashes(str_replace(["\r", "\n"], ' ', $t->admin_response ?? '')) }}')"
                         class="ticket-card bg-white border border-slate-200/90 rounded-[20px] p-4 hover:border-slate-400 transition-all cursor-pointer shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="font-bold text-slate-900 text-xs sm:text-[13px] truncate">{{ $t->subject }}</h4>
                            <span class="text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full border {{ $statusClass }}">
                                {{ $t->status }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 font-semibold mt-1">
                            {{ $t->ticket_number }} • Priority: {{ ucfirst($t->priority) }} • {{ ucfirst($t->category) }}
                        </p>
                        <p class="text-xs text-slate-600 mt-2 line-clamp-2 leading-relaxed">
                            {{ $t->description }}
                        </p>
                    </div>
                @empty
                    <div class="bg-white border border-slate-200/90 rounded-[24px] p-8 text-center shadow-sm">
                        <span class="text-3xl block mb-2">🎫</span>
                        <h4 class="font-extrabold text-slate-800 text-sm">No Active Tickets</h4>
                        <p class="text-xs text-slate-400 max-w-xs mx-auto mt-1">Need help with onboarding, payout adjustments, or bookings? Open a support ticket.</p>
                        <button type="button" onclick="openNewTicketModal('support')" class="mt-4 px-5 py-2.5 rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-black transition-all">
                            + Open Ticket
                        </button>
                    </div>
                @endforelse
            </div>

            <!-- Ticket Detail / Conversation Pane -->
            <div class="lg:col-span-7 bg-white border border-slate-200/90 rounded-[24px] p-5 shadow-sm flex flex-col justify-between min-h-[420px]">
                <div id="ticket-detail-container">
                    @if(isset($supportTickets) && count($supportTickets) > 0)
                        @php $firstTicket = $supportTickets->first(); @endphp
                        <div>
                            <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <h3 id="ticket-view-subject" class="font-extrabold text-slate-900 text-base">{{ $firstTicket->subject }}</h3>
                                    <p id="ticket-view-meta" class="text-xs text-slate-400 mt-0.5 font-medium">
                                        {{ $firstTicket->ticket_number }} • Priority: {{ ucfirst($firstTicket->priority) }}
                                    </p>
                                </div>
                                <span id="ticket-view-status" class="text-xs font-extrabold px-3 py-1 rounded-full bg-amber-100 text-amber-900 uppercase">
                                    {{ $firstTicket->status }}
                                </span>
                            </div>

                            <div class="mt-4 space-y-3">
                                <!-- User Ticket Question -->
                                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Your Inquiry:</span>
                                    <p id="ticket-view-desc" class="text-xs text-slate-800 leading-relaxed whitespace-pre-wrap">{{ $firstTicket->description }}</p>
                                </div>

                                <!-- Admin Response (if any) -->
                                <div id="ticket-admin-response-block" class="{{ !empty($firstTicket->admin_response) ? 'block' : 'hidden' }} bg-emerald-50 border border-emerald-200/80 rounded-2xl p-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 block mb-1">AfriCrew Support Response:</span>
                                    <p id="ticket-view-admin-response" class="text-xs text-emerald-950 font-semibold leading-relaxed whitespace-pre-wrap">{{ $firstTicket->admin_response }}</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-16 text-slate-400">
                            <span class="text-3xl block mb-2">📋</span>
                            <p class="font-bold text-slate-700 text-xs">No Ticket Selected</p>
                            <p class="text-[11px] text-slate-400 mt-1">Select a ticket from the left or create a new one to chat with support.</p>
                        </div>
                    @endif
                </div>

                <!-- Reply Bar -->
                <div class="mt-5 pt-3 border-t border-slate-100 flex gap-2">
                    <input type="text" placeholder="Reply privately..." class="field flex-1 text-xs">
                    <button type="button" onclick="alert('Reply sent to operations desk.')" class="px-5 py-2.5 rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-black transition-all">
                        Reply
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- TAB 4: COMPLAINTS (Client & Gig Complaints)              -->
    <!-- ======================================================== -->
    <div id="tab-pane-complaints" class="tab-pane {{ $currentTab === 'complaints' ? 'block' : 'hidden' }}">
        
        <!-- Header & Action -->
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base sm:text-lg">Complaints &amp; Disputes</h3>
                <p class="text-xs text-slate-500 font-medium">Report client disputes, gig misconduct, or payment withholding issues.</p>
            </div>
            <button type="button" onclick="openNewComplaintModal()" class="px-4 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs flex items-center gap-1.5 shadow-md shadow-amber-500/20 hover:brightness-105 transition-all">
                <span>+</span>
                <span>New Complaint</span>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Complaints List -->
            <div class="lg:col-span-5 space-y-3">
                @forelse($complaints ?? [] as $c)
                    <div onclick="selectComplaintView({{ $c->id }}, '{{ addslashes($c->subject) }}', '{{ $c->ticket_number }}', '{{ strtoupper($c->priority) }}', '{{ strtoupper($c->status) }}', '{{ addslashes(str_replace(["\r", "\n"], ' ', $c->description)) }}', '{{ addslashes(str_replace(["\r", "\n"], ' ', $c->admin_response ?? '')) }}')"
                         class="complaint-card bg-white border border-slate-200/90 rounded-[20px] p-4 hover:border-slate-400 transition-all cursor-pointer shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="font-bold text-slate-900 text-xs sm:text-[13px] truncate">{{ $c->subject }}</h4>
                            <span class="text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200">
                                {{ $c->status }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 font-semibold mt-1">
                            {{ $c->ticket_number }} • Priority: {{ ucfirst($c->priority) }}
                        </p>
                        <p class="text-xs text-slate-600 mt-2 line-clamp-2 leading-relaxed">
                            {{ $c->description }}
                        </p>
                    </div>
                @empty
                    <div class="bg-white border border-slate-200/90 rounded-[24px] p-8 text-center shadow-sm">
                        <span class="text-3xl block mb-2">🛡️</span>
                        <h4 class="font-extrabold text-slate-800 text-sm">No Active Complaints</h4>
                        <p class="text-xs text-slate-400 max-w-xs mx-auto mt-1">All gigs are currently running smoothly without pending disputes or escalations.</p>
                        <button type="button" onclick="openNewComplaintModal()" class="mt-4 px-5 py-2.5 rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-black transition-all">
                            + Lodge Complaint
                        </button>
                    </div>
                @endforelse
            </div>

            <!-- Complaint Detail Pane -->
            <div class="lg:col-span-7 bg-white border border-slate-200/90 rounded-[24px] p-5 shadow-sm flex flex-col justify-between min-h-[420px]">
                <div id="complaint-detail-container">
                    @if(isset($complaints) && count($complaints) > 0)
                        @php $firstC = $complaints->first(); @endphp
                        <div>
                            <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <h3 id="complaint-view-subject" class="font-extrabold text-slate-900 text-base">{{ $firstC->subject }}</h3>
                                    <p id="complaint-view-meta" class="text-xs text-slate-400 mt-0.5 font-medium">
                                        {{ $firstC->ticket_number }} • Priority: {{ ucfirst($firstC->priority) }}
                                    </p>
                                </div>
                                <span id="complaint-view-status" class="text-xs font-extrabold px-3 py-1 rounded-full bg-amber-100 text-amber-900 uppercase">
                                    {{ $firstC->status }}
                                </span>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Complaint Details:</span>
                                    <p id="complaint-view-desc" class="text-xs text-slate-800 leading-relaxed whitespace-pre-wrap">{{ $firstC->description }}</p>
                                </div>

                                <div id="complaint-admin-response-block" class="{{ !empty($firstC->admin_response) ? 'block' : 'hidden' }} bg-emerald-50 border border-emerald-200/80 rounded-2xl p-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 block mb-1">Investigation Update:</span>
                                    <p id="complaint-view-admin-response" class="text-xs text-emerald-950 font-semibold leading-relaxed whitespace-pre-wrap">{{ $firstC->admin_response }}</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-16 text-slate-400">
                            <span class="text-3xl block mb-2">⚖️</span>
                            <p class="font-bold text-slate-700 text-xs">No Complaint Selected</p>
                            <p class="text-[11px] text-slate-400 mt-1">Select a complaint from the left to view the status and resolution timeline.</p>
                        </div>
                    @endif
                </div>

                <!-- Complaint Reply Bar -->
                <div class="mt-5 pt-3 border-t border-slate-100 flex gap-2">
                    <input type="text" placeholder="Add confidential note..." class="field flex-1 text-xs">
                    <button type="button" onclick="alert('Note submitted to grievance committee.')" class="px-5 py-2.5 rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-black transition-all">
                        Submit Note
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ======================================================== -->
<!-- MODAL: Rate Negotiation Counter-Offer                     -->
<!-- ======================================================== -->
<div id="counter-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-[24px] max-w-md w-full p-6 shadow-2xl relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Propose Counter-Offer</h3>
            <button type="button" onclick="closeCounterModal()" class="text-slate-400 hover:text-slate-700 text-sm font-bold">✕</button>
        </div>

        <form method="POST" action="{{ route('messages.proposePrice') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="proposal_id" id="modal-proposal-id">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Base Rate Quote (KES)</label>
                <input type="number" step="50" name="custom_quote_amount" id="modal-quote-amount" required class="field w-full">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Travel &amp; Accommodation Allowance (KES)</label>
                <input type="number" step="50" name="travel_fee" id="modal-travel-fee" value="0" class="field w-full">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Notes / Negotiated Conditions</label>
                <textarea name="notes" rows="2" placeholder="e.g. Includes full day shift + airport transport fee..." class="field w-full"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeCounterModal()" class="px-4 py-2.5 rounded-full text-xs font-bold text-slate-600 hover:bg-slate-100">Cancel</button>
                <button type="submit" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md">Submit Counter-Offer</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: New Ticket Modal matching Meta AI                 -->
<!-- ======================================================== -->
<div id="new-ticket-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-[24px] max-w-[520px] w-full p-6 shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base sm:text-lg">New Support Ticket</h3>
            <button type="button" onclick="closeTicketModal()" class="p-2 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <form id="new-ticket-form" method="POST" action="{{ route('support.store') }}" class="space-y-3.5 mt-4">
            @csrf
            <input type="hidden" name="category" value="general">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Subject *</label>
                <input type="text" name="subject" required placeholder="Brief description of the issue" class="field w-full">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Priority</label>
                <select name="priority" class="field w-full">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Message / Details *</label>
                <textarea name="description" rows="4" required placeholder="Describe your question or issue in detail..." class="field w-full"></textarea>
            </div>

            <button type="submit" class="w-full py-3 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs shadow-md shadow-amber-500/20 hover:brightness-105 transition-all mt-2">
                Create Ticket
            </button>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: New Complaint Modal matching Meta AI              -->
<!-- ======================================================== -->
<div id="new-complaint-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-[24px] max-w-[520px] w-full p-6 shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base sm:text-lg">New Complaint</h3>
            <button type="button" onclick="closeComplaintModal()" class="p-2 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <form id="new-complaint-form" method="POST" action="{{ route('support.store') }}" class="space-y-3.5 mt-4">
            @csrf
            <input type="hidden" name="category" value="complaint">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Subject *</label>
                <input type="text" name="subject" required placeholder="e.g. Unfair shift cancellation or rate discrepancy" class="field w-full">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">About gig / client</label>
                    <input type="text" name="about" placeholder="e.g. Charity Gala" class="field w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Priority</label>
                    <select name="priority" class="field w-full">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Message / Incident Report *</label>
                <textarea name="description" rows="4" required placeholder="Provide facts, timestamps, and client names..." class="field w-full"></textarea>
            </div>

            <button type="submit" class="w-full py-3 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs shadow-md shadow-amber-500/20 hover:brightness-105 transition-all mt-2">
                Create Complaint
            </button>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: New Group Modal matching Meta AI                  -->
<!-- ======================================================== -->
<div id="new-group-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-[24px] max-w-[520px] w-full p-6 shadow-2xl relative" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base sm:text-lg">New Event Group</h3>
            <button type="button" onclick="closeNewGroupModal()" class="p-2 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <div class="space-y-3.5 mt-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Group name — after the event *</label>
                <input type="text" id="custom-group-name" placeholder="e.g. News Hour — 18 Nov" class="field w-full">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Event</label>
                <input type="text" id="custom-group-event" placeholder="Event • date • venue" class="field w-full">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Description / Notes</label>
                <textarea id="custom-group-desc" rows="3" placeholder="Brief note for the crew working on this event..." class="field w-full"></textarea>
            </div>

            <button type="button" onclick="createCustomGroupAction()" class="w-full py-3 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-bold text-xs shadow-md shadow-amber-500/20 hover:brightness-105 transition-all mt-2">
                Create Group
            </button>
        </div>
    </div>
</div>

<script>
    let lastMsgId = {{ count($messages ?? []) > 0 ? $messages->last()->id : 0 }};

    // Tab Switching
    function switchMainTab(tab) {
        document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-nav-btn').forEach(btn => {
            btn.classList.remove('bg-[#111110]', 'text-white', 'shadow-sm');
            btn.classList.add('bg-white', 'border', 'border-slate-200', 'text-slate-700');
        });

        const activePane = document.getElementById('tab-pane-' + tab);
        const activeBtn = document.getElementById('tab-btn-' + tab);
        if (activePane) activePane.classList.remove('hidden');
        if (activeBtn) {
            activeBtn.classList.add('bg-[#111110]', 'text-white', 'shadow-sm');
            activeBtn.classList.remove('bg-white', 'border', 'border-slate-200', 'text-slate-700');
        }

        // Update URL query parameter without full reload
        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
    }

    // Filter chats by search keyword
    function filterConversations() {
        const query = document.getElementById('conversation-search').value.toLowerCase();
        const activeType = window.currentChatFilter || 'all';
        const cards = document.querySelectorAll('.conv-card');
        
        cards.forEach(card => {
            const dataSearch = card.getAttribute('data-search') || '';
            const dataType = card.getAttribute('data-type') || 'clients';
            const matchesQuery = dataSearch.includes(query);
            const matchesType = (activeType === 'all') || (dataType === activeType);

            if (matchesQuery && matchesType) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Sub-Filter Chats by Type: All, Clients, Crew
    function filterChatType(type) {
        window.currentChatFilter = type;
        document.querySelectorAll('.chat-filter-pill').forEach(btn => {
            btn.classList.remove('bg-[#111110]', 'text-white');
            btn.classList.add('chip');
        });

        const activePill = document.getElementById('chat-filter-' + type);
        if (activePill) {
            activePill.classList.remove('chip');
            activePill.classList.add('bg-[#111110]', 'text-white');
        }

        filterConversations();
    }

    // Toggle Collapsible Contact / Event Info Drawer
    function toggleContactDrawer() {
        const drawer = document.getElementById('contact-info-drawer');
        if (drawer) {
            drawer.classList.toggle('hidden');
            drawer.classList.toggle('flex');
        }
    }

    // Rate Negotiation Counter Modal
    function openCounterModal(propId, currentQuote, currentTravel) {
        document.getElementById('modal-proposal-id').value = propId;
        document.getElementById('modal-quote-amount').value = currentQuote || 3500;
        document.getElementById('modal-travel-fee').value = currentTravel || 0;
        document.getElementById('counter-modal').classList.replace('hidden', 'flex');
    }

    function closeCounterModal() {
        document.getElementById('counter-modal').classList.replace('flex', 'hidden');
    }

    // Modals: Support Tickets & Complaints
    function openNewTicketModal() {
        document.getElementById('new-ticket-modal').classList.replace('hidden', 'flex');
    }
    function closeTicketModal() {
        document.getElementById('new-ticket-modal').classList.replace('flex', 'hidden');
    }
    function openNewComplaintModal() {
        document.getElementById('new-complaint-modal').classList.replace('hidden', 'flex');
    }
    function closeComplaintModal() {
        document.getElementById('new-complaint-modal').classList.replace('flex', 'hidden');
    }
    function openNewGroupModal() {
        document.getElementById('new-group-modal').classList.replace('hidden', 'flex');
    }
    function closeNewGroupModal() {
        document.getElementById('new-group-modal').classList.replace('flex', 'hidden');
    }

    function createCustomGroupAction() {
        const name = document.getElementById('custom-group-name').value.trim();
        if (!name) {
            alert('Please specify a group name.');
            return;
        }
        alert('Group "' + name + '" created successfully for crew coordination.');
        closeNewGroupModal();
    }

    // Dynamic Selection in Support Tickets Pane
    function selectTicketView(id, subject, num, priority, status, desc, adminResp) {
        document.getElementById('ticket-view-subject').textContent = subject;
        document.getElementById('ticket-view-meta').textContent = num + ' • Priority: ' + priority;
        document.getElementById('ticket-view-status').textContent = status;
        document.getElementById('ticket-view-desc').textContent = desc;
        
        const respBlock = document.getElementById('ticket-admin-response-block');
        const respText = document.getElementById('ticket-view-admin-response');
        if (adminResp && adminResp.trim() !== '') {
            respText.textContent = adminResp;
            respBlock.classList.remove('hidden');
        } else {
            respBlock.classList.add('hidden');
        }
    }

    // Dynamic Selection in Complaints Pane
    function selectComplaintView(id, subject, num, priority, status, desc, adminResp) {
        document.getElementById('complaint-view-subject').textContent = subject;
        document.getElementById('complaint-view-meta').textContent = num + ' • Priority: ' + priority;
        document.getElementById('complaint-view-status').textContent = status;
        document.getElementById('complaint-view-desc').textContent = desc;

        const respBlock = document.getElementById('complaint-admin-response-block');
        const respText = document.getElementById('complaint-view-admin-response');
        if (adminResp && adminResp.trim() !== '') {
            respText.textContent = adminResp;
            respBlock.classList.remove('hidden');
        } else {
            respBlock.classList.add('hidden');
        }
    }

    // Emoji Picker
    function toggleEmojiPicker() {
        const popup = document.getElementById('emoji-picker-popup');
        if (popup) popup.classList.toggle('hidden');
    }

    function insertEmoji(char) {
        const input = document.getElementById('chat-input');
        if (input) {
            input.value += char;
            input.focus();
        }
        document.getElementById('emoji-picker-popup')?.classList.add('hidden');
    }

    // Attachment Helpers
    function previewSelectedAttachment(input) {
        const badge = document.getElementById('attachment-preview-badge');
        const text = document.getElementById('attachment-name-text');
        if (input.files && input.files[0]) {
            text.textContent = input.files[0].name;
            badge.classList.remove('hidden');
            badge.classList.add('flex');
        } else {
            clearSelectedAttachment();
        }
    }

    function clearSelectedAttachment() {
        const docInput = document.getElementById('chat-attachment-input');
        const photoInput = document.getElementById('chat-photo-input');
        const badge = document.getElementById('attachment-preview-badge');
        if (docInput) docInput.value = '';
        if (photoInput) photoInput.value = '';
        if (badge) {
            badge.classList.add('hidden');
            badge.classList.remove('flex');
        }
    }

    function scrollToBottom() {
        const stream = document.getElementById('message-stream');
        if (stream) stream.scrollTop = stream.scrollHeight;
    }

    window.addEventListener('DOMContentLoaded', scrollToBottom);

    function escapeHtml(text) {
        if (!text) return '';
        const d = document.createElement('div');
        d.textContent = text;
        return d.innerHTML;
    }

    // Handle Enter key for fast sending
    const chatInput = document.getElementById('chat-input');
    if (chatInput) {
        chatInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                chatForm?.requestSubmit ? chatForm.requestSubmit() : chatForm.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        });
    }

    // Asynchronous Chat Form Submission Handler
    const chatForm = document.getElementById('chat-send-form');
    if (chatForm) {
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('chat-input');
            const fileInput = document.getElementById('chat-attachment-input');
            const photoInput = document.getElementById('chat-photo-input');
            const sendBtn = document.getElementById('send-btn');
            const text = input ? input.value.trim() : '';

            if (!text && (!fileInput || !fileInput.files.length) && (!photoInput || !photoInput.files.length)) {
                input?.focus();
                return;
            }

            const originalBtnHtml = sendBtn ? sendBtn.innerHTML : 'Send';
            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.innerHTML = `
                    <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Sending...</span>
                `;
            }

            const formData = new FormData(chatForm);
            if (photoInput && photoInput.files && photoInput.files.length) {
                formData.set('attachment', photoInput.files[0]);
            }

            try {
                const response = await fetch(chatForm.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();
                if (data.success && data.message) {
                    const msg = data.message;
                    if (input) input.value = '';
                    clearSelectedAttachment();
                    document.getElementById('emoji-picker-popup')?.classList.add('hidden');

                    if (msg.id > lastMsgId) {
                        lastMsgId = msg.id;
                        renderSingleMessage(msg);
                    }
                    if (data.unread_total !== undefined) {
                        const hCount = document.getElementById('header-unread-count');
                        if (hCount) hCount.textContent = data.unread_total + ' unread';
                    }
                } else if (data.error) {
                    alert(data.error);
                }
            } catch (err) {
                console.error('AJAX send error, falling back:', err);
                chatForm.submit();
            } finally {
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = originalBtnHtml;
                }
                if (input) input.focus();
            }
        });
    }

    function renderSingleMessage(msg) {
        const stream = document.getElementById('message-stream');
        if (!stream) return;

        const noMsg = document.getElementById('no-messages-prompt');
        if (noMsg) noMsg.remove();

        // Prevent duplicate DOM insertions
        if (document.getElementById(`msg-${msg.id}`)) {
            return;
        }

        const isSelf = parseInt(msg.sender_id) === {{ (int) $user->id }};
        const div = document.createElement('div');
        div.className = `flex flex-col ${isSelf ? 'items-end' : 'items-start'}`;
        div.id = `msg-${msg.id}`;

        let badgeHtml = '';
        if (msg.negotiation_status === 'countered') {
            badgeHtml = `<div class="mb-2 p-2 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-950 font-bold text-[11px] flex items-center justify-between gap-2"><span>💼 Counter Price:</span><span class="font-extrabold text-emerald-900">KES ${parseFloat(msg.negotiated_price || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</span></div>`;
        } else if (msg.negotiation_status === 'accepted') {
            badgeHtml = `<div class="mb-2 p-2 rounded-xl bg-emerald-500/20 border border-emerald-600/40 text-emerald-950 font-extrabold text-[11px] flex items-center justify-between gap-2"><span>🎉 Booking Price Locked:</span><span class="font-extrabold text-emerald-900">KES ${parseFloat(msg.negotiated_price || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</span></div>`;
            setTimeout(() => location.reload(), 1500);
        }

        let attachmentHtml = '';
        const fileUrl = msg.attachment_url || (msg.attachment_path ? `/storage/${msg.attachment_path}` : null);
        if (fileUrl) {
            attachmentHtml = `
                <a href="${fileUrl}" target="_blank" download class="flex items-center gap-2 p-2 rounded-xl ${isSelf ? 'bg-amber-600/20 border border-amber-600/30 text-slate-950' : 'bg-slate-100 border border-slate-200 text-slate-900'} text-xs font-bold my-1.5 text-decoration-none hover:opacity-90 transition-all max-w-full">
                    <span class="text-base shrink-0">📎</span>
                    <span class="truncate flex-1 min-w-0">${escapeHtml(msg.attachment_name || 'Download File Attachment')}</span>
                    <span class="text-[10px] ${isSelf ? 'text-slate-950 bg-amber-400' : 'text-emerald-700 bg-emerald-100'} font-bold px-2 py-0.5 rounded-md shrink-0">Download ↓</span>
                </a>
            `;
        }

        const msgText = msg.message ? `<p class="leading-relaxed whitespace-pre-wrap font-normal text-xs break-words overflow-hidden">${escapeHtml(msg.message)}</p>` : '';
        const timeStr = msg.time_formatted || (msg.created_at ? new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : 'Just now');
        const senderHeader = !isSelf ? `<div class="text-[10px] font-bold text-amber-700 mb-1">${escapeHtml(msg.sender ? msg.sender.name : 'Participant')}</div>` : '';

        div.innerHTML = `
            <div class="max-w-[85%] sm:max-w-md lg:max-w-lg p-3 sm:p-3.5 text-xs shadow-2xs relative break-words text-wrap ${isSelf ? 'bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950 font-medium rounded-2xl rounded-br-md' : 'bg-white text-slate-900 rounded-2xl rounded-bl-md border border-slate-200/80'}">
                ${senderHeader}
                ${badgeHtml}
                ${msgText}
                ${attachmentHtml}
                <span class="text-[10px] ${isSelf ? 'text-amber-950/70' : 'text-slate-400'} font-medium block text-right mt-1">${timeStr}</span>
            </div>
        `;
        stream.appendChild(div);
        scrollToBottom();

        // Live update active conversation snippet in left list
        const activeThreadId = '{{ $activeConversation["id"] ?? "" }}';
        if (activeThreadId) {
            const card = document.querySelector(`.conv-card[data-thread="${activeThreadId}"]`);
            if (card) {
                const snippet = card.querySelector('.conv-snippet');
                if (snippet) snippet.textContent = msg.message || 'File attachment';
                const timeEl = card.querySelector('.conv-time');
                if (timeEl) timeEl.textContent = timeStr;
                const unreadBadge = card.querySelector('.conv-unread-badge');
                if (unreadBadge) unreadBadge.remove();
            }
        }
    }

    // Auto-Fetch Stream Polling for Real-Time Reading & Updates
    const activeReqId = '{{ $activeConversation["staffing_request_id"] ?? "" }}';
    const activeCpId = '{{ $activeConversation["counterpart_user_id"] ?? "" }}';

    setInterval(async () => {
        try {
            let pollUrl = `{{ route('messages.fetch') }}?last_id=${lastMsgId}`;
            if (activeReqId) {
                pollUrl += `&request_id=${activeReqId}`;
            } else if (activeCpId) {
                pollUrl += `&counterpart_id=${activeCpId}`;
            }

            const res = await fetch(pollUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data.success && data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    if (parseInt(msg.id) > lastMsgId) {
                        lastMsgId = parseInt(msg.id);
                        renderSingleMessage(msg);
                    }
                });
            }
            if (data.unread_total !== undefined) {
                const hCount = document.getElementById('header-unread-count');
                if (hCount) hCount.textContent = data.unread_total + ' unread';
            }
        } catch (e) {}
    }, 2500);
</script>
@endsection
