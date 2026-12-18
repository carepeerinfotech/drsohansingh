{{--
    The admin sign-in. It's the app's own page, not the CMS's: it only borrows the CMS's
    branding config (name, logo, accent, light or dark) so it looks like the panel it opens.
--}}
@php
$appName = config('cms.branding.name') ?: (CMS::settings()->get('general.app_name') ?: config('app.name'));
$logo = config('cms.branding.logo');
// Branding::accent(), not config: the Dashboard's picker stores the chosen colour as a
// setting, and config only ever holds the default the site shipped with. It's set on
// <html>'s style attribute, not in <style>, so a CSS formatter can't split the echo.
$accent = \Peer\CMS\Support\Branding::accent();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ config('cms.branding.theme') === 'dark' ? 'dark' : 'light' }}" style="--accent: {{ $accent }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in &middot; {{ $appName }}</title>
    <style>
        :root {
            --accent-hover: color-mix(in srgb, var(--accent) 85%, #000);
            --accent-soft: color-mix(in srgb, var(--accent) 20%, transparent);
            --bg: #f6f7f9;
            --card: #fff;
            --border: #e3e6ea;
            --text: #111827;
            --muted: #4b5563;
            --muted-2: #6b7280;
            --error: #e11d48;
        }

        [data-theme='dark'] {
            --bg: #0f1115;
            --card: #171a21;
            --border: #2a2f3a;
            --text: #f3f4f6;
            --muted: #c3c8d1;
            --muted-2: #8b93a1;
            --error: #fb7185;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            box-sizing: border-box;
            background: var(--bg);
            color: var(--text);
            font-family: ui-sans-serif, system-ui, sans-serif;
        }

        .login {
            width: 100%;
            max-width: 24rem;
        }

        .login-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .75rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .login-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: .75rem;
            background: var(--accent);
            color: #fff;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .login-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: .75rem;
        }

        .login-brand strong {
            font-size: 1.125rem;
            font-weight: 600;
        }

        .login-card {
            border: 1px solid var(--border);
            border-radius: .75rem;
            background: var(--card);
            padding: 1.75rem;
        }

        .login-card h1 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .login-card>p {
            margin: .25rem 0 1.5rem;
            font-size: .875rem;
            color: var(--muted);
        }

        .login-form {
            display: grid;
            gap: 1rem;
        }

        .login-form label {
            display: block;
            margin-bottom: .375rem;
            font-size: .875rem;
            color: var(--muted);
        }

        .login-form input[type=email],
        .login-form input[type=password],
        .login-form input[type=text] {
            box-sizing: border-box;
            width: 100%;
            padding: .625rem .75rem;
            border: 1px solid var(--border);
            border-radius: .5rem;
            background: var(--bg);
            color: var(--text);
            font: inherit;
        }

        .login-form input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .login-password {
            position: relative;
        }

        .login-form .login-password input {
            padding-right: 2.75rem;
        }

        .login-password-toggle {
            position: absolute;
            top: 50%;
            right: .375rem;
            transform: translateY(-50%);
            display: flex;
            padding: .375rem;
            border: 0;
            border-radius: .375rem;
            background: none;
            color: var(--muted-2);
            cursor: pointer;
        }

        .login-password-toggle:hover {
            color: var(--text);
        }

        .login-password-toggle:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .login-password-toggle svg {
            width: 1.25rem;
            height: 1.25rem;
        }

        .login-password-toggle [hidden] {
            display: none;
        }

        .login-form .login-remember {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin: 0;
        }

        .login-form input[type=checkbox] {
            accent-color: var(--accent);
        }

        .login-form button[type=submit] {
            padding: .625rem;
            border: 0;
            border-radius: .5rem;
            background: var(--accent);
            color: #fff;
            font: inherit;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s;
        }

        .login-form button[type=submit]:hover {
            background: var(--accent-hover);
        }

        .login-error {
            margin: 0;
            padding: .625rem .75rem;
            border-radius: .5rem;
            font-size: .875rem;
            color: var(--error);
            background: color-mix(in srgb, var(--error) 10%, transparent);
            border: 1px solid color-mix(in srgb, var(--error) 30%, transparent);
        }

        .login-foot {
            margin-top: 1.5rem;
            text-align: center;
            font-size: .75rem;
            color: var(--muted-2);
        }
    </style>
</head>

<body>
    <main class="login">
        <div class="login-brand">
            <div class="login-logo">
                @if ($logo)
                <img src="{{ $logo }}" alt="">
                @else
                {{ Str::upper(Str::substr($appName, 0, 1)) }}
                @endif
            </div>
            <strong>{{ $appName }}</strong>
        </div>

        <div class="login-card">
            <h1>Sign in</h1>
            <p>Use your admin account to open the CMS.</p>

            <form method="POST" action="{{ route('admin.login.submit') }}" class="login-form">
                @csrf
                @error('email')
                <p class="login-error" role="alert">{{ $message }}</p>
                @enderror
                <div>
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" required autofocus autocomplete="username" value="{{ old('email') }}">
                </div>
                <div>
                    <label for="password">Password</label>
                    <div class="login-password">
                        <input id="password" name="password" type="password" required autocomplete="current-password">
                        <button type="button" class="login-password-toggle" aria-controls="password" aria-label="Show password" aria-pressed="false">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" hidden>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>
                <label class="login-remember">
                    <input type="checkbox" name="remember" value="1">
                    Remember me
                </label>
                <button type="submit">Sign in</button>
            </form>
        </div>

        <p class="login-foot">&copy; {{ date('Y') }} {{ $appName }}</p>
    </main>
    <script>
        document.querySelector('.login-password-toggle').addEventListener('click', function() {
            const password = document.getElementById(this.getAttribute('aria-controls'));
            const isShowing = password.type === 'password';
            const [eye, eyeOff] = this.querySelectorAll('svg');

            password.type = isShowing ? 'text' : 'password';
            // toggleAttribute, not .hidden: SVG elements have no hidden property to set.
            eye.toggleAttribute('hidden', isShowing);
            eyeOff.toggleAttribute('hidden', !isShowing);
            this.setAttribute('aria-pressed', String(isShowing));
            this.setAttribute('aria-label', isShowing ? 'Hide password' : 'Show password');
        });
    </script>
</body>

</html>