<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Puri Abadi Distribution</title>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('armada_theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/armada-admin.css') }}">

    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: var(--bg-main);
            padding: 20px;
        }

        .login-card {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            width: 100%;
            max-width: 400px;
            box-shadow: var(--shadow-md);
            padding: 28px;
        }

        .login-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
        }

        .login-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .login-title {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .login-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 20px;
        }

        .password-toggle-wrap {
            position: relative;
        }

        .password-toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }

        .login-footer {
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid var(--border-subtle);
            font-size: 11px;
            color: var(--text-muted);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-top-bar">
            <div class="login-brand">
                <div class="brand-logo-mark">PA</div>
                <span style="font-size: 13px; font-weight: 700; color: var(--text-primary);">ARMADA DISTRIBUTION</span>
            </div>
            <button type="button" id="login-theme-btn" class="theme-toggle-btn" onclick="toggleLoginTheme()">
                Mode Gelap
            </button>
        </div>

        <h1 class="login-title">Masuk Panel Admin</h1>
        <p class="login-subtitle">Puri Abadi — Sistem Manajemen Distribusi Barang</p>

        @if(session('error'))
            <div class="alert alert-danger">
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info">
                <span>{{ session('info') }}</span>
            </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <input type="text"
                       id="username"
                       name="username"
                       class="form-control"
                       placeholder="Masukkan username admin"
                       value="{{ old('username', $defaultUsername) }}"
                       required
                       autofocus>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <div class="password-toggle-wrap">
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           style="padding-right: 72px;"
                           placeholder="Masukkan kata sandi"
                           value="{{ $defaultPassword }}"
                           required>
                    <button type="button" id="toggle-pass-btn" class="password-toggle-btn" onclick="togglePasswordVisibility()">
                        Tampilkan
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 6px; padding: 10px;">
                Masuk
            </button>
        </form>

        <div class="login-footer">
            <span>API: <code>{{ config('armada.api_base_url') }}</code></span>
            @if(!empty($defaultUsername))
                <button type="button" onclick="fillTestCredentials()" style="background: none; border: none; color: var(--text-link); font-size: 11px; font-weight: 600; cursor: pointer;">
                    Isi Akun Demo
                </button>
            @endif
        </div>
    </div>

    <script>
        function syncLoginThemeBtn() {
            var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            var btn = document.getElementById('login-theme-btn');
            if (btn) btn.textContent = isDark ? 'Mode Cerah' : 'Mode Gelap';
        }

        function toggleLoginTheme() {
            var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('armada_theme', next); } catch (e) {}
            syncLoginThemeBtn();
        }

        function fillTestCredentials() {
            document.getElementById('username').value = @json($defaultUsername);
            document.getElementById('password').value = @json($defaultPassword);
        }

        function togglePasswordVisibility() {
            var passInput = document.getElementById('password');
            var btn = document.getElementById('toggle-pass-btn');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                btn.textContent = 'Sembunyikan';
            } else {
                passInput.type = 'password';
                btn.textContent = 'Tampilkan';
            }
        }

        syncLoginThemeBtn();
    </script>
</body>
</html>
