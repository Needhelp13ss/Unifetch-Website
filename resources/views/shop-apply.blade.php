@extends('layouts.shop')

@section('title', 'Apply for a shop account')
@section('nav', 'home')
@section('inline-errors', '1')

@section('content')
<main class="wrap page" style="max-width:820px">
    <div class="page-head">
        <div>
            <div class="eyebrow">Shop application</div>
            <h1>Apply for a shop account</h1>
            <p>Sell your products on UniFetch. The admin reviews every application. Once approved, your account becomes a shop account: you manage your products and orders, and you can no longer place orders with it.</p>
        </div>
        <a class="link-arrow" href="{{ route('dashboard') }}">← Back</a>
    </div>

    @if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('shop.apply') }}" novalidate>
        @csrf
        <section class="panel" style="margin-bottom:24px">
            <div class="panel-head"><h2>🏪 About your shop</h2></div>
            <div class="form-pad">
                <div class="field">
                    <label class="lbl" for="shop_name">Shop name</label>
                    <input class="input" id="shop_name" name="shop_name" value="{{ old('shop_name') }}" maxlength="100" required>
                    @error('shop_name')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label class="lbl" for="tagline">Short tagline <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
                    <input class="input" id="tagline" name="tagline" value="{{ old('tagline') }}" maxlength="120" placeholder="e.g. Hot meals and snacks">
                </div>
                <div class="row2">
                    <div class="field" style="margin-bottom:0">
                        <label class="lbl" for="campus_location_id">Where is it on campus?</label>
                        <select class="input" id="campus_location_id" name="campus_location_id" required>
                            <option value="">Pick a place…</option>
                            @foreach($places as $p)<option value="{{ $p->id }}" @selected((string) old('campus_location_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach
                        </select>
                        @error('campus_location_id')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="field" style="margin-bottom:0">
                        <label class="lbl" for="location">Details <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
                        <input class="input" id="location" name="location" value="{{ old('location') }}" maxlength="120" placeholder="e.g. Ground floor, near the stairs">
                    </div>
                </div>
                <div class="row2" style="margin-top:16px">
                    <div class="field" style="margin-bottom:0">
                        <label class="lbl" for="phone">Contact number</label>
                        <input class="input" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" required>
                        @error('phone')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="field" style="margin-top:16px;margin-bottom:0">
                    <label class="lbl" for="details">What do you sell?</label>
                    <textarea class="input" id="details" name="details" rows="4" maxlength="1000" required placeholder="Tell the admin what products you sell.">{{ old('details') }}</textarea>
                    @error('details')<div class="err">{{ $message }}</div>@enderror
                </div>
            </div>
        </section>
        <button class="btn btn-primary" type="submit">Send application</button>
    </form>
</main>
@endsection
