@extends('layouts.admin')
@section('title', 'Shop applications')
@section('nav', 'menu')

@section('content')
<main class="wrap page">
    <div class="page-head">
        <div><div class="eyebrow">Admin</div><h1>Shop applications</h1><p>Approving creates the shop and turns the applicant's account into its shop account.</p></div>
        <a class="link-arrow" href="{{ route('admin.menu') }}">← Menu</a>
    </div>

    <section class="panel" style="margin-bottom:24px">
        <div class="panel-head"><h2>Waiting for review ({{ $pending->count() }})</h2></div>
        @forelse($pending as $a)
            <div class="sec" style="border-top:1px solid var(--line)">
                <b style="font-size:1.05rem">{{ $a->shop_name }}</b> <small style="color:var(--muted)">applied {{ $a->created_at->diffForHumans() }}</small>
                <div class="kv" style="margin:10px 0">
                    <div><small>Applicant</small><b>{{ $a->user->name }}</b></div>
                    <div><small>Email · Student ID</small><b>{{ $a->user->email }} · {{ $a->user->student_id }}</b></div>
                    <div><small>Phone</small><b>{{ $a->phone }}</b></div>
                    <div><small>Where</small><b>{{ $a->place?->name }}{{ $a->location ? ' · ' . $a->location : '' }}</b></div>
                    @if($a->tagline)<div><small>Tagline</small><b>{{ $a->tagline }}</b></div>@endif
                    <div><small>What they sell</small><b>{{ $a->details }}</b></div>
                </div>
                <div class="row-actions">
                    <form method="POST" action="{{ route('admin.shop-applications.approve', $a) }}">@csrf @method('PATCH')<button class="btn btn-ok btn-sm" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('admin.shop-applications.reject', $a) }}" onsubmit="return confirm('Reject this application?')">@csrf @method('PATCH')<button class="btn btn-danger btn-sm" type="submit">Reject</button></form>
                </div>
            </div>
        @empty
            <div style="padding:30px;text-align:center;color:var(--muted)">No applications waiting.</div>
        @endforelse
    </section>

    @if($reviewed->isNotEmpty())
    <section class="panel">
        <div class="panel-head"><h2>Recently reviewed</h2></div>
        <div class="table-wrap"><table class="tbl"><thead><tr><th>Shop</th><th>Applicant</th><th>Result</th><th>When</th></tr></thead><tbody>
            @foreach($reviewed as $a)
                <tr><td>{{ $a->shop_name }}</td><td>{{ $a->user->name }}</td><td><span class="role {{ $a->status === 'approved' ? '' : 'pending' }}">{{ ucfirst($a->status) }}</span></td><td>{{ $a->reviewed_at?->format('M j, g:i A') }}</td></tr>
            @endforeach
        </tbody></table></div>
    </section>
    @endif
</main>
@endsection
