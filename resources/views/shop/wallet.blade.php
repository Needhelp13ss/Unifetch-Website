@extends('layouts.admin')
@section('title', 'Shop wallet')
@section('nav', 'wallet')

@section('content')
@php $m = fn ($n) => \App\Support\Money::format($n); @endphp
<main class="wrap page">
    <div class="page-head">
        <div><div class="eyebrow">{{ $vendor->name }}</div><h1>Shop wallet</h1>
            <p>The price of your items is paid straight into this wallet when an order is delivered.</p></div>
    </div>

    <div class="kpis">
        <div class="kpi"><small>Wallet balance</small><b>{{ $m($balance) }}</b><span>available to cash out</span></div>
        <div class="kpi"><small>Total sales</small><b>{{ $m($sales) }}</b><span>paid into your wallet</span></div>
        <div class="kpi {{ $pending->count() ? 'alert-kpi' : '' }}"><small>Cash outs waiting</small><b>{{ $pending->count() }}</b><span>for admin approval</span></div>
    </div>

    <div class="two-col">
        <section class="panel">
            <div class="panel-head"><h2>Wallet activity</h2></div>
            @foreach($pending as $r)
                <div class="vendor-card"><div style="font-size:1.4rem">⏳</div><div class="grow"><b>Cash out via {{ $r->method_label }} ({{ $r->account }})</b><small style="display:block">Waiting for admin approval · {{ $r->created_at->format('M j, g:i A') }}</small></div><b>{{ $m($r->amount) }}</b></div>
            @endforeach
            @forelse($transactions as $t)
                <div class="vendor-card">
                    <div style="font-size:1.4rem">{{ $t->type === 'sale' ? '🏪' : '💸' }}</div>
                    <div class="grow"><b>{{ $t->description }}</b><small style="display:block">{{ $t->type_label }} · {{ $t->created_at->format('M j, g:i A') }}</small></div>
                    <div style="text-align:right"><b style="color:{{ $t->amount >= 0 ? '#1a9d6a' : '#d64545' }}">{{ $t->amount >= 0 ? '+' : '−' }}{{ $m(abs($t->amount)) }}</b><small style="display:block">Balance {{ $m($t->balance_after) }}</small></div>
                </div>
            @empty
                <div style="padding:30px;text-align:center;color:var(--muted)">No sales yet.</div>
            @endforelse
        </section>

        <section class="panel"><div class="sec">
            <h2 class="sub">Cash out</h2>
            <p class="mutedp">The amount is held right away. The admin approves it before it is sent. If it is rejected, it returns to your wallet.</p>
            <form method="POST" action="{{ route('shop.wallet.cashout') }}">@csrf
                <div class="field"><label class="lbl" for="amount">Amount (₱, minimum 50)</label><input class="input" id="amount" name="amount" type="number" min="50" max="{{ $balance }}" step="1" value="{{ old('amount') }}" required>
                    @error('amount')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label class="lbl" for="method">Send it to</label>
                    <select class="input" id="method" name="method" required><option value="gcash" @selected(old('method') === 'gcash')>GCash</option><option value="qr_ph" @selected(old('method') === 'qr_ph')>QR PH</option></select></div>
                <div class="field"><label class="lbl" for="account">GCash number or account name</label><input class="input" id="account" name="account" value="{{ old('account') }}" maxlength="100" required>
                    @error('account')<div class="err">{{ $message }}</div>@enderror</div>
                <button class="btn btn-primary btn-block" type="submit">Send cash out request</button>
            </form>
        </div></section>
    </div>
</main>
@endsection
