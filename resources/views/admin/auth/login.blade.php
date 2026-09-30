<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator - Armada Distribution System</title>

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Armada Enterprise Admin CSS -->
    <link rel="stylesheet" href="{{ asset('css/armada-admin.css') }}">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: radial-gradient(circle at 50% 20%, #1e293b 0%, #0b0f19 80%);
            padding: 20px;
        }

        .login-card {
            background: rgba(17, 24, 39, 0.95);
            border: 1px solid var(--border-prominent);
            border-radius: 14px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.7);
            padding: 36px 32px;
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #6366f1, #10b981);
        }

        .login-brand-header {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-logo {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: 800;
            box-shadow: 0 0 20px var(--brand-glow);
            margin-bottom: 14px;
        }

        .login-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .quick-fill-box {
            background-color: rgba(59, 130, 246, 0.08);
            border: 1px dashed rgba(59, 130, 246, 0.3);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 24px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .quick-fill-box:hover {
            background-color: rgba(59, 130, 246, 0.15);
            border-color: var(--brand-primary);
        }

        .quick-fill-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #60a5fa;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .quick-fill-meta {
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--text-secondary);
            margin-top: 4px;
        }

        .password-toggle-wrap {
            position: relative;
        }

        .password-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-brand-header">
            <div class="login-logo">A</div>
            <h1 class="login-title">ARMADA DISTRIBUTION</h1>
            <p class="login-subtitle">Command Center & Fleet Administration Portal</p>
        </div>

        @if(session('error'))
            <div class="alert alert-danger">
                <i data-lucide="alert-triangle" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info">
                <i data-lucide="info" style="width: 18px; height: 18px; flex-shrink: 0;"></i>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        <!-- Quick Test Autofill Pill -->
        <div class="quick-fill-box" onclick="fillTestCredentials()" title="Klik untuk mengisi akun administrator pengujian resmi">
            <div class="quick-fill-label">
                <i data-lucide="zap" style="width: 14px; height: 14px;"></i>
                <span>Gunakan Akun Test Admin Resmi</span>
            </div>
            <div class="quick-fill-meta">
                User: <strong>{{ $defaultUsername }}</strong> | Sandi: <strong>••••••••••••</strong>
            </div>
        </div>

        <form action="{{ route('admin.login.submit') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="username" class="form-label">Username Administrator</label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-control" 
                       placeholder="Masukkan username" 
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
                           placeholder="Masukkan kata sandi" 
                           value="{{ $defaultPassword }}" 
                           required>
                    <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility()">
                        <i data-lucide="eye" id="eye-icon" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 11px;">
                <i data-lucide="shield-check" style="width: 16px; height: 16px;"></i>
                <span>Masuk ke Admin Portal</span>
            </button>
        </form>

        <div style="margin-top: 24px; text-align: center; font-size: 11px; color: var(--text-muted);">
            Sistem Terhubung Langsung ke Backend NestJS API & PostGIS<br>
            Base URL: <code>{{ config('armada.api_base_url') }}</code>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function fillTestCredentials() {
            document.getElementById('username').value = "{{ $defaultUsername }}";
            document.getElementById('password').value = "{{ $defaultPassword }}";
        }

        function togglePasswordVisibility() {
            const passInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                eyeIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                passInput.type = 'password';
                eyeIcon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }
    </script>
</body>
</html>
