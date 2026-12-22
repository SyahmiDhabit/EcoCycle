<?php

use Illuminate\Support\ViewErrorBag;

/** @var ViewErrorBag $errors */
$errors = $errors ?? session('errors', new ViewErrorBag);
$emailError = $errors->first('identifier');
$passwordError = $errors->first('password');
?>
<!doctype html>
<html lang="<?= e(app()->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sign in to your EcoCycle business workspace.">
    <title>Sign in - EcoCycle</title>
    <link rel="icon" type="image/svg+xml" href="/images/figma/ecocycle-leaf.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/auth/login.css">

    <link rel="stylesheet" href="/css/auth/page-header.css">
    <link rel="stylesheet" href="/css/site-preferences.css?v=<?= filemtime(public_path('css/site-preferences.css')) ?>">
    <link rel="stylesheet" href="/css/auth/eco-auth.css?v=<?= filemtime(public_path('css/auth/eco-auth.css')) ?>">
    <script src="/js/site-theme.js?v=<?= filemtime(public_path('js/site-theme.js')) ?>"></script>
    <script src="/js/language-switcher.js?v=<?= filemtime(public_path('js/language-switcher.js')) ?>" defer></script>
</head>
<body class="signin-page signin-login">
    <?php $backHref = "/"; include resource_path("views/components/auth-page-header.php"); ?>
    <main class="signin-shell">
        <aside class="auth-intro-panel" aria-label="About EcoCycle">
            <svg class="login-organic-art" viewBox="0 0 600 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <defs>
                    <linearGradient id="login-wave" x1="0" y1="0" x2="1" y2="1">
                        <stop stop-color="#b6df82"/>
                        <stop offset=".48" stop-color="#83d6c8"/>
                        <stop offset="1" stop-color="#79c4ed"/>
                    </linearGradient>
                    <linearGradient id="login-sage" x1="0" y1="0" x2="1" y2="1">
                        <stop stop-color="#e4ed99"/>
                        <stop offset="1" stop-color="#9bdac4"/>
                    </linearGradient>
                </defs>
                <path fill="url(#login-sage)" d="M0 200C160 130 255 320 410 232S560 120 600 135V700H0Z"/>
                <path fill="url(#login-wave)" d="M0 260C145 197 260 390 410 282S550 190 600 210V700H0Z"/>
                <path fill="url(#login-sage)" d="M0 575C160 510 295 690 455 536S560 450 600 461V700H0Z"/>
                <path fill="#8dcef0" fill-opacity=".65" d="M0 640C160 560 300 740 460 590S560 490 600 500V700H0Z"/>
            </svg>
            <svg class="login-cycle-art" viewBox="0 0 400 250" aria-hidden="true">
                <ellipse class="login-cycle-orbit" cx="200" cy="120" rx="142" ry="91" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="4 6"/>
                <g class="login-cycle-core">
                    <circle cx="200" cy="120" r="43" fill="#d9eab5"/>
                    <path d="M181 132c-7-24 12-34 39-34-1 26-14 42-39 34Zm0 0 26-24" fill="none" stroke="#246b45" stroke-width="3" stroke-linecap="round"/>
                </g>
                <g class="login-orbit-icon login-orbit-icon--first">
                    <circle r="24" fill="#fff4d6"/>
                    <path d="M-11 -1h22v14h-22z M-11 -1l11-9 11 9" fill="none" stroke="#246b45" stroke-width="2.5" stroke-linejoin="round"/>
                </g>
                <g class="login-orbit-icon login-orbit-icon--second">
                    <circle r="24" fill="#e5f1fc"/>
                    <path d="M-11 -5h19l-5-5m5 5-5 5m8 6h-19l5-5m-5 5 5 5" fill="none" stroke="#246b45" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
                <g class="login-orbit-icon login-orbit-icon--third">
                    <circle r="20" fill="#e5efdf"/>
                    <path d="m-10 3 10-14 10 14h-20m5 4h10" fill="none" stroke="#246b45" stroke-width="2.5" stroke-linejoin="round"/>
                </g>
            </svg>
            <h2 class="login-panel-welcome">Welcome<br>Back!</h2>
            <a class="auth-intro-brand" href="/" aria-label="EcoCycle home"><span><img src="/images/figma/ecocycle-leaf.svg" alt=""></span>EcoCycle</a>
            <p class="auth-intro-kicker">BUSINESS RESOURCE CIRCULARITY</p>
            <h2>Make more of what you already have.</h2>
            <p class="auth-intro-copy">Manage materials, reduce waste, and connect with Malaysian businesses to keep useful resources in circulation.</p>
            <div class="login-intro-message">
                <h2>Welcome Back!</h2>
                <p>Your materials, connections and opportunities are ready when you are.</p>
            </div>
        </aside>
        <section class="signin-content" aria-labelledby="signin-heading">
                <header class="signin-welcome">
                    <p class="signin-eyebrow">BUSINESS</p>
                    <h1 id="signin-heading">Sign In</h1>
                    <p>Sign in to keep your materials and operations moving.</p>
                </header>

                <?php if (session('status')) { ?>
                    <div style="padding:12px 16px;border-radius:7px;background:#eaf3e8;border:1px solid #c7dbc5;color:#285c44;font-size:12px;font-weight:600;margin-bottom:16px;" role="status">
                        <?= e(session('status')) ?>
                    </div>
                <?php } ?>

                <?php if (session('error')) { ?>
                    <div class="signin-error-summary" role="alert" aria-live="assertive" style="background:#f9eae6;border-color:#e0b2ac;margin-bottom:16px;">
                        <strong style="color:#a0483e;">Account Not Approved</strong>
                        <span style="color:#a0483e;"><?= e(session('error')) ?></span>
                    </div>
                <?php } ?>

                <?php if ($errors->any()) { ?>
                    <div class="signin-error-summary" role="alert" aria-live="assertive">
                        <strong>We couldn’t sign you in.</strong>
                        <span><?= e($emailError ?: ($passwordError ?: $errors->first())) ?></span>
                    </div>
                <?php } ?>

                <form class="signin-form" method="POST" action="/login">
                    <?= csrf_field() ?>
                    <div class="signin-field">
                        <label for="identifier">Email or Username</label>
                        <div class="signin-identifier-wrap">
                            <svg class="signin-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20v-2a7 7 0 0 1 14 0v2" stroke-linecap="round"/></svg>
                            <input id="identifier" name="identifier" type="text" value="<?= e(old('identifier')) ?>" placeholder="e.g. owner@business.com" autocomplete="username" maxlength="255" required aria-invalid="<?= $emailError ? 'true' : 'false' ?>" <?= $emailError ? 'aria-describedby="identifier-error"' : '' ?>>
                        </div>
                        <?php if ($emailError) { ?><small class="signin-field-error" id="identifier-error"><?= e($emailError) ?></small><?php } ?>
                    </div>

                    <div class="signin-field">
                        <label for="password">Password</label>
                        <div class="signin-password-wrap">
                            <svg class="signin-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-linecap="round"/></svg>
                            <input id="password" name="password" type="password" placeholder="e.g. Enter your password" autocomplete="current-password" required aria-invalid="<?= $passwordError ? 'true' : 'false' ?>" <?= $passwordError ? 'aria-describedby="password-error"' : '' ?>>
                            <button class="signin-password-toggle" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false" hidden>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="m4 4 16 16" stroke-linecap="round"/></svg>
                            </button>
                        </div>
                        <?php if ($passwordError) { ?><small class="signin-field-error" id="password-error"><?= e($passwordError) ?></small><?php } ?>
                    </div>

                    <div class="signin-options">
                        <a href="<?= e(route('password.request')) ?>">Forgot password?</a>
                    </div>

                    <button class="signin-submit" type="submit">
                        <span>Sign In</span><svg class="signin-button-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="signin-spinner" aria-hidden="true"></span>
                    </button>
                </form>

                <p class="signin-register-link">New to EcoCycle? <a href="/register">Register your business <span aria-hidden="true">&#8594;</span></a></p>
        </section>
    </main>
<script>
    (() => {
        const password = document.getElementById('password');
        const toggle = document.querySelector('.signin-password-toggle');

        toggle.addEventListener('click', () => {
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', String(show));
        });

        toggle.hidden = false;

        const form = document.querySelector('.signin-form');
        const submit = form.querySelector('.signin-submit');
        let submitting = false;
        form.addEventListener('submit', (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }
            submitting = true;
            submit.classList.add('is-loading');
            submit.disabled = true;
            form.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', () => {
            submitting = false;
            submit.disabled = false;
            submit.classList.remove('is-loading');
            form.removeAttribute('aria-busy');
        });

    })();
</script>
</body>
</html>
