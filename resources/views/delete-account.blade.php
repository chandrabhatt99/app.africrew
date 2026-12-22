<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Account — AfriCrew</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl">
        <div class="mb-6">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30 mb-3">
                AfriCrew Account &amp; Data Deletion
            </span>
            <h1 class="text-2xl font-black text-white">Request Account Deletion</h1>
            <p class="text-sm text-slate-400 mt-1">
                Submit this form to permanently delete your AfriCrew Client or Crew account and associated personal data.
            </p>
        </div>

        @if(session('success'))
            <div class="mb-5 p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ url('/delete-account') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Registered Email *</label>
                <input type="email" name="email" required value="{{ old('email') }}"
                    placeholder="you@example.com"
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:border-amber-400">
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Account Type *</label>
                <select name="account_type" required
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:border-amber-400">
                    <option value="crew">Crew / Professional</option>
                    <option value="client">Client</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Reason (Optional)</label>
                <textarea name="reason" rows="3" placeholder="Tell us why you are leaving..."
                    class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:outline-none focus:border-amber-400">{{ old('reason') }}</textarea>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-400 leading-relaxed">
                <strong class="text-slate-200">What gets deleted:</strong> Profile details, contact info, portfolio photos, and login credentials are deleted within 7 business days. Completed financial/escrow records may be retained only as required by law.
            </div>

            <button type="submit"
                class="w-full py-3.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-sm transition cursor-pointer">
                Submit Deletion Request
            </button>
        </form>
    </div>
</body>
</html>
