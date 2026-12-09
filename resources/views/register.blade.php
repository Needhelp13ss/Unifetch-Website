
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | UniFetch</title>

    <style>
       :root {
    --red: #ff6633;
    --red-dark: #ed5425;
    --navy: #1b1a2e;
    --text: #25243a;
    --muted: #77778d;
    --border: #e3e5ed;
    --background: #f5f5f8;
}

        .type-pick { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .type-opt { position: relative; display: block; cursor: pointer; }
        .type-opt input, .form-group .type-opt input { position: absolute; opacity: 0; width: 0; height: 0; min-height: 0; padding: 0; border: 0; }
        .type-opt span { display: block; height: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 12px; background: #fff; transition: .15s; }
        .type-opt b { display: block; font-size: 14px; color: var(--navy); }
        .type-opt small { display: block; margin-top: 2px; font-size: 12px; color: var(--muted); line-height: 1.35; }
        .type-opt input:checked + span { border-color: var(--red); background: #fff6f2; box-shadow: 0 0 0 3px rgba(255, 102, 51, .12); }
        .type-opt input:focus-visible + span { outline: 3px solid rgba(255, 102, 51, .35); }
        @media (max-width: 480px) { .type-pick { grid-template-columns: 1fr; } }

        .runner-fields { margin: 4px 0 18px; padding: 16px; border: 1.5px dashed #f4b79f; border-radius: 14px; background: #fff9f6; }
        .runner-fields .rf-title { font-weight: 800; color: var(--navy); font-size: 14px; }
        .runner-fields .rf-note { margin: 4px 0 14px; font-size: 12px; color: var(--muted); line-height: 1.45; }
        .runner-fields .form-group select { display: block; width: 100%; min-height: 46px; padding: 12px 14px; color: var(--text); background: #fbfcfe; border: 1px solid var(--border); border-radius: 9px; font: inherit; font-size: 13px; }
        .runner-fields .form-group input[type=file] { padding: 10px; background: #fff; }
        .runner-fields .rf-check { display: flex; gap: 10px; align-items: flex-start; font-size: 13px; font-weight: 600; color: var(--navy); cursor: pointer; }
        .runner-fields .rf-check input { width: 18px; height: 18px; margin-top: 1px; accent-color: var(--red); flex: none; }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text);
            background: var(--background);
        }

        a {
            text-decoration: none;
        }

        .page {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
        }

        /* Left branding panel */
        .brand-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            min-height: 100vh;
            padding: 38px 9%;
            color: white;
            background:
                linear-gradient(145deg, rgba(16,29,51,.91), rgba(23,36,59,.78)),
                url('{{ asset("images/image_6deb76.jpg") }}') center / cover no-repeat,
                var(--navy);
        }

        .brand-panel::after {
            content: "";
            position: absolute;
            width: 360px;
            height: 360px;
            right: -150px;
            bottom: -120px;
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 50%;
            box-shadow:
                0 0 0 45px rgba(255,255,255,.035),
                0 0 0 90px rgba(255,255,255,.025);
            pointer-events: none;
        }

        .brand-logo {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            width: fit-content;
            color: white;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.8px;
        }

        .logo-mark {
            display: grid;
            place-items: center;
            width: 43px;
            height: 43px;
            color: white;
            background: var(--red);
            border-radius: 13px;
            font-size: 22px;
            box-shadow: 0 7px 18px rgba(230,57,70,.3);
        }

        .brand-content {
            position: relative;
            z-index: 1;
            max-width: 490px;
            margin: 60px 0;
        }

        .eyebrow {
            display: inline-block;
            margin-bottom: 22px;
            padding: 9px 13px;
            color: #ffdadd;
            background: rgba(230,57,70,.17);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .brand-content h1 {
            margin-bottom: 22px;
            font-size: clamp(36px, 4vw, 56px);
            line-height: 1.12;
            letter-spacing: -1.8px;
        }

        .brand-content h1 span {
            color: #ff737d;
        }

        .brand-content p {
            max-width: 420px;
            color: #d0d8e5;
            font-size: 16px;
            line-height: 1.9;
        }

        .brand-features {
            display: grid;
            gap: 17px;
            margin-top: 34px;
        }

        .feature {
            display: flex;
            align-items: center;
            gap: 13px;
            color: #f2f5fa;
            font-size: 14px;
        }

        .feature-icon {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 34px;
            height: 34px;
            color: #ff9ca3;
            background: rgba(255,255,255,.09);
            border-radius: 10px;
            font-size: 17px;
        }

        .brand-footer {
            position: relative;
            z-index: 1;
            color: #aeb9ca;
            font-size: 12px;
        }

        /* Registration form */
        .form-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 28px;
            background: var(--background);
        }

        .auth-card {
            width: 100%;
            max-width: 470px;
            padding: 35px 38px;
            background: #fff;
            border: 1px solid rgba(226,232,240,.8);
            border-radius: 22px;
            box-shadow: 0 18px 55px rgba(23,36,59,.07);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 25px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
            transition: color .2s;
        }

        .back-link:hover {
            color: var(--red);
        }

        .welcome-label {
            margin-bottom: 9px;
            color: var(--red);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .auth-card h2 {
            margin-bottom: 9px;
            color: var(--navy);
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -.8px;
        }

        .subtitle {
            margin-bottom: 25px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .form-row {
            display: flex;
            gap: 14px;
        }

        .form-row .form-group {
            flex: 1;
            min-width: 0;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #344054;
            font-size: 13px;
            font-weight: 700;
        }

        .form-group input {
            display: block;
            width: 100%;
            min-height: 46px;
            padding: 12px 14px;
            color: var(--text);
            background: #fbfcfe;
            border: 1px solid var(--border);
            border-radius: 9px;
            outline: none;
            font: inherit;
            font-size: 13px;
            transition: border-color .2s, box-shadow .2s, background .2s;
        }

        .form-group input::placeholder {
            color: #a0aaba;
        }

        .form-group input:hover {
            border-color: #c5ceda;
        }

        .form-group input:focus {
            background: #fff;
            border-color: var(--red);
            box-shadow: 0 0 0 4px rgba(230,57,70,.09);
        }

        .form-hint {
            margin-top: 7px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.5;
        }

        .btn-submit {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 49px;
            margin-top: 10px;
            padding: 13px 20px;
            color: white;
            background: var(--red);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 7px 16px rgba(230,57,70,.18);
            transition: background .2s, transform .2s, box-shadow .2s;
        }

        .btn-submit:hover {
            background: var(--red-dark);
            box-shadow: 0 9px 22px rgba(230,57,70,.25);
            transform: translateY(-1px);
        }

        .auth-links {
            margin-top: 23px;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
            line-height: 1.8;
        }

        .auth-links a {
            color: var(--red);
            font-weight: 700;
        }

        .auth-links a:hover {
            color: var(--red-dark);
            text-decoration: underline;
        }

        .security-note {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
            margin-top: 20px;
            color: #8a96a8;
            font-size: 11px;
            text-align: center;
        }

        @media (max-width: 900px) {
            .page {
                grid-template-columns: .85fr 1.15fr;
            }

            .brand-panel {
                padding: 30px 8%;
            }

            .brand-content h1 {
                font-size: 38px;
            }

            .auth-card {
                padding: 29px 25px;
            }
        }

        @media (max-width: 680px) {
            .page {
                display: block;
            }

            .brand-panel {
                min-height: auto;
                padding: 22px 24px;
            }

            .brand-content {
                margin: 27px 0 12px;
            }

            .brand-content h1 {
                margin-bottom: 10px;
                font-size: 29px;
                letter-spacing: -.7px;
            }

            .brand-content p,
            .brand-features,
            .brand-footer {
                display: none;
            }

            .eyebrow {
                margin-bottom: 12px;
                padding: 7px 10px;
                font-size: 10px;
            }

            .logo-mark {
                width: 37px;
                height: 37px;
                border-radius: 11px;
            }

            .brand-logo {
                font-size: 22px;
            }

            .form-panel {
                padding: 22px 15px 32px;
            }

            .auth-card {
                max-width: 480px;
                padding: 27px 21px;
                border-radius: 18px;
            }

            .back-link {
                margin-bottom: 23px;
            }

            .auth-card h2 {
                font-size: 27px;
            }

            .form-row {
                gap: 11px;
            }

            .form-row .form-group {
                width: 50%;
            }
        }

        @media (max-width: 360px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }

            .form-row .form-group {
                width: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition: none !important;
            }
        }
    </style>
</head>
<body>
    <main class="page">

        <section class="brand-panel">
            <a class="brand-logo" href="{{ route('home') }}" aria-label="UniFetch home">
                <span class="logo-mark">U</span>
                <span>UniFetch</span>
            </a>

            <div class="brand-content">
                <span class="eyebrow">Your campus, made easier</span>

                <h1>Make campus life<br><span>a little easier.</span></h1>

                <p>
                    Create your UniFetch account and discover a more convenient
                    way to order what you need and access helpful errand services around campus.
                </p>

                <div class="brand-features">
                    <div class="feature">
                        <span class="feature-icon">✓</span>
                        <span>Simple account registration</span>
                    </div>
                    <div class="feature">
                        <span class="feature-icon">↗</span>
                        <span>Ordering and campus errands</span>
                    </div>
                    <div class="feature">
                        <span class="feature-icon">⌂</span>
                        <span>Designed for the UCLM community</span>
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                © {{ date('Y') }} UniFetch · University of Cebu Lapu-Lapu and Mandaue
            </div>
        </section>

        <section class="form-panel">
            <div class="auth-card">

                <a class="back-link" href="{{ route('home') }}">
                    <span aria-hidden="true">←</span>
                    Back to UniFetch
                </a>

                <div class="welcome-label">Get started</div>
                <h2>Create your account</h2>
                <p class="subtitle">
                    Fill in your details to get started with UniFetch.
                </p>

                <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data">
                    @csrf
@if ($errors->any())
    <div style="color: #dc2626; margin-bottom: 15px;">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input
                                type="text"
                                id="first_name"
                                name="first_name"
                                value="{{ old('first_name') }}"
                                placeholder="Juan"
                                autocomplete="given-name"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input
                                type="text"
                                id="last_name"
                                name="last_name"
                                value="{{ old('last_name') }}"
                                placeholder="Dela Cruz"
                                autocomplete="family-name"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-group" id="studentIdGroup">
                        <label for="student_id">Student ID</label>
                        <input
                            type="text"
                            id="student_id"
                            name="student_id"
                                value="{{ old('student_id') }}"
                            placeholder="Enter your student ID"
                            autocomplete="off"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                                value="{{ old('email') }}"
                            placeholder="you@example.com"
                            autocomplete="email"
                            required
                        >
                        <div class="form-hint">
                            Any email address you use is fine.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>I want to join as</label>
                        <div class="type-pick">
                            <label class="type-opt">
                                <input type="radio" name="account_type" value="customer" {{ old('account_type', 'customer') === 'customer' ? 'checked' : '' }}>
                                <span><b>🍔 Customer</b><small>Order what you need and use errand services.</small></span>
                            </label>
                            <label class="type-opt">
                                <input type="radio" name="account_type" value="runner" {{ old('account_type') === 'runner' ? 'checked' : '' }}>
                                <span><b>🛵 Runner</b><small>Run orders and errands, and earn. Needs admin approval.</small></span>
                            </label>
                        </div>
                    </div>

                    {{-- Only for people who want to become a runner --}}
                    <div id="runnerFields" class="runner-fields" style="{{ old('account_type') === 'runner' ? '' : 'display:none' }}">
                        <div class="rf-title">🛵 Runner verification</div>
                        <p class="rf-note">Runners must be currently enrolled UCLM students. The admin checks this before approving you.</p>

                        <div class="form-group">
                            <label for="portal_id">UCLM Portal ID</label>
                            <input type="text" id="portal_id" name="portal_id" value="{{ old('portal_id') }}" placeholder="Your student portal ID" autocomplete="off">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="course">Course</label>
                                <input type="text" id="course" name="course" value="{{ old('course') }}" placeholder="e.g. BS Information Technology">
                            </div>
                            <div class="form-group">
                                <label for="year_level">Year level</label>
                                <select id="year_level" name="year_level">
                                    <option value="">Choose…</option>
                                    @foreach(\App\Http\Controllers\ProfileController::YEAR_LEVELS as $level)
                                        <option value="{{ $level }}" @selected(old('year_level') === $level)>{{ $level }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="id_photo">Photo of your school ID</label>
                            <input type="file" id="id_photo" name="id_photo" accept="image/png,image/jpeg">
                            <div class="form-hint">A clear JPG or PNG (up to 4 MB). Only the admin can see it.</div>
                        </div>

                        <label class="rf-check">
                            <input type="checkbox" name="enrolled_confirmed" value="1" {{ old('enrolled_confirmed') ? 'checked' : '' }}>
                            <span>I am a currently enrolled UCLM student.</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-submit">
                        Create Account <span aria-hidden="true" style="margin-left: 9px;">→</span>
                    </button>
                </form>

                <div class="auth-links">
                    Already have an account?
                    <a href="{{ route('login') }}">Sign in here</a>
                </div>

                <div class="security-note">
                    <span aria-hidden="true">▣</span>
                    Start your UniFetch journey today.
                </div>
            </div>
        </section>

    </main>
<script>
    // show the runner verification fields only when "Runner" is picked
    (function () {
        var box = document.getElementById('runnerFields');
        function sync() {
            var runner = document.querySelector('input[name=account_type][value=runner]').checked;
            box.style.display = runner ? '' : 'none';
            box.querySelectorAll('input, select').forEach(function (el) { el.disabled = !runner; });
            // runners give their UCLM Portal ID below, so the Student ID box is not needed for them
            var sid = document.getElementById('student_id');
            document.getElementById('studentIdGroup').style.display = runner ? 'none' : '';
            sid.disabled = runner;
            sid.required = !runner;
        }
        document.querySelectorAll('input[name=account_type]').forEach(function (r) { r.addEventListener('change', sync); });
        sync();
    })();
</script>
</body>
</html>
