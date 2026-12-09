@extends('layouts.admin')
@section('title', 'Admin wallet')
@section('nav', 'wallet')

@section('content')
@php
    $m = fn ($n) => \App\Support\Money::format($n);
    $icons = ['topup' => '➕', 'payment' => '🛍️', 'refund' => '↩️', 'earning' => '🛵', 'remittance' => '💸', 'adjustment' => '🛠️', 'sale' => '🏪', 'fee' => '🧾', 'cashout' => '💸'];
@endphp
<main class="wrap page">
    <div class="page-head">
        <div><div class="eyebrow">Admin</div><h1>Wallet</h1>
            <p>The transaction fee of every delivered order lands here. You also approve everyone's top-ups and cash-outs.</p></div>
    </div>

    <div class="kpis">
        <div class="kpi"><small>Admin wallet</small><b>{{ $m($balance) }}</b><span>available</span></div>
        <div class="kpi"><small>Transaction fees earned</small><b>{{ $m($fees) }}</b><span>all time</span></div>
        <div class="kpi {{ $pending->count() ? 'alert-kpi' : '' }}"><small>Waiting for approval</small><b>{{ $pending->count() }}</b><span>top-ups and cash-outs</span></div>
    </div>

    <section class="panel" style="margin-bottom:24px">
        <div class="panel-head"><h2>Requests waiting for approval ({{ $pending->count() }})</h2></div>
        @forelse($pending as $r)
            <div class="vendor-card" style="flex-wrap:wrap;align-items:center">
                <div class="grow">
                    <b>{{ $r->kind === 'topup' ? '➕ Add money' : '💸 Cash out' }}: {{ $m($r->amount) }}</b>
                    <small style="display:block">{{ $r->user->name }} ({{ \App\Models\User::ROLES[$r->user->role] ?? $r->user->role }}) · {{ $r->user->email }}<br>
                        via {{ $r->method_label }}{{ $r->account ? ' · send to: ' . $r->account : '' }} · {{ $r->created_at->format('M j, g:i A') }}</small>
                    @if($r->kind === 'cashout')<small style="display:block;color:var(--muted)">This amount is already held, so it isn't spendable. Send the money, then approve.</small>@endif
                </div>
                <div class="row-actions">
                    <form method="POST" action="{{ route('admin.wallet.approve', $r) }}">@csrf @method('PATCH')<button class="btn btn-ok btn-sm" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('admin.wallet.reject', $r) }}" onsubmit="return confirm('Reject this request?')">@csrf @method('PATCH')<button class="btn btn-danger btn-sm" type="submit">Reject</button></form>
                </div>
            </div>
        @empty
            <div style="padding:30px;text-align:center;color:var(--muted)">Nothing waiting.</div>
        @endforelse
    </section>

    <div class="two-col">
        <section class="panel">
            <div class="panel-head"><h2>Admin wallet activity</h2></div>
            @forelse($transactions as $t)
                <div class="vendor-card">
                    <div style="font-size:1.4rem">{{ $icons[$t->type] ?? '💳' }}</div>
                    <div class="grow"><b>{{ $t->description }}</b><small style="display:block">{{ $t->type_label }} · {{ $t->created_at->format('M j, g:i A') }}</small></div>
                    <div style="text-align:right"><b style="color:{{ $t->amount >= 0 ? '#1a9d6a' : '#d64545' }}">{{ $t->amount >= 0 ? '+' : '−' }}{{ $m(abs($t->amount)) }}</b><small style="display:block">Balance {{ $m($t->balance_after) }}</small></div>
                </div>
            @empty
                <div style="padding:30px;text-align:center;color:var(--muted)">No fees yet. They arrive when orders are delivered.</div>
            @endforelse
        </section>

        <div>
            <section class="panel" style="margin-bottom:24px"><div class="sec">
                <h2 class="sub">Withdraw your earnings</h2>
                <form method="POST" action="{{ route('admin.wallet.withdraw') }}">@csrf
                    <div class="field"><label class="lbl" for="amount">Amount (₱)</label><input class="input" id="amount" name="amount" type="number" min="1" max="{{ $balance }}" step="0.01" required>
                        @error('amount')<div class="err">{{ $message }}</div>@enderror</div>
                    <button class="btn btn-dark btn-block" type="submit">Record withdrawal</button>
                </form>
            </div></section>

            @if($reviewed->isNotEmpty())
            <section class="panel">
                <div class="panel-head"><h2>Recently reviewed</h2></div>
                @foreach($reviewed as $r)
                    <div class="vendor-card"><div class="grow"><b>{{ $r->user->name }}</b><small style="display:block">{{ $r->kind_label }} · {{ $m($r->amount) }} · {{ $r->reviewed_at?->format('M j, g:i A') }}</small></div>
                        <span class="role {{ $r->status === 'approved' ? '' : 'pending' }}">{{ ucfirst($r->status) }}</span></div>
                @endforeach
            </section>
            @endif
        </div>
    </div>
</main>
@endsection
