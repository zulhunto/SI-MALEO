<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isActive ? 'Sistem Dimatikan' : 'Sistem Online' }} | SI MALEO</title>
    <link rel="icon" type="image/png" href="/logo aplikasi/maleo_bird_logo.png">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --brand-green: #499a13;
            --brand-green-hover: #3d8210;
            --brand-green-bg: #f0fdf4;
            --brand-green-border: #bbf7d0;
            --brand-green-text: #166534;

            --brand-red: #ef4444;
            --brand-red-hover: #dc2626;
            --brand-red-bg: #fef2f2;
            --brand-red-border: #fecaca;
            --brand-red-text: #991b1b;

            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --bg-input: #f8fafc;
            --border-card: #e2e8f0;
            --border-input: #e2e8f0;
            --text-title: #0f172a;
            --text-body: #475569;
            --text-sub: #64748b;
            --text-muted: #94a3b8;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg-page: #0b0f19;
                --bg-card: #111827;
                --bg-input: #162032;
                --border-card: #1f293d;
                --border-input: #1f293d;
                --text-title: #f8fafc;
                --text-body: #cbd5e1;
                --text-sub: #94a3b8;
                --text-muted: #64748b;

                --brand-green-bg: rgba(73, 154, 19, 0.12);
                --brand-green-border: rgba(73, 154, 19, 0.3);
                --brand-green-text: #86efac;

                --brand-red-bg: rgba(239, 68, 68, 0.12);
                --brand-red-border: rgba(239, 68, 68, 0.3);
                --brand-red-text: #fca5a5;
            }
        }

        html, body {
            height: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-title);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            line-height: 1.4;
            -webkit-font-smoothing: antialiased;
        }

        .control-wrapper {
            max-width: 420px;
            width: 100%;
            margin: auto;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
            padding: 24px 24px 20px;
            text-align: center;
            position: relative;
        }

        /* Brand Header */
        .brand-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 14px;
        }

        .logo-box {
            width: 54px;
            height: 54px;
            border-radius: 16px;
            background: #ffffff;
            border: 1.5px solid {{ $isActive ? 'var(--brand-red-border)' : 'var(--brand-green-border)' }};
            box-shadow: 0 4px 14px {{ $isActive ? 'rgba(239, 68, 68, 0.12)' : 'rgba(73, 154, 19, 0.14)' }};
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            margin-bottom: 8px;
        }

        @media (prefers-color-scheme: dark) {
            .logo-box {
                background: #1e293b;
            }
        }

        .logo-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-title {
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -0.3px;
            color: var(--text-title);
        }

        .brand-subtitle {
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.6px;
            color: var(--text-sub);
            text-transform: uppercase;
            margin-top: 1px;
        }

        /* Compact Status Pill */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.3px;
            background: {{ $isActive ? 'var(--brand-red-bg)' : 'var(--brand-green-bg)' }};
            border: 1px solid {{ $isActive ? 'var(--brand-red-border)' : 'var(--brand-green-border)' }};
            color: {{ $isActive ? 'var(--brand-red-text)' : 'var(--brand-green-text)' }};
            margin-top: 10px;
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: {{ $isActive ? 'var(--brand-red)' : 'var(--brand-green)' }};
            position: relative;
        }

        .pulse-dot::after {
            content: '';
            position: absolute;
            inset: -3px;
            border-radius: 50%;
            background: inherit;
            opacity: 0.4;
            animation: pulse-ring 1.8s infinite cubic-bezier(0.66, 0, 0, 1);
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 0.8; }
            70% { transform: scale(2.2); opacity: 0; }
            100% { transform: scale(2.2); opacity: 0; }
        }

        /* Compact Alerts */
        .alert {
            padding: 9px 12px;
            border-radius: 10px;
            font-size: 11.5px;
            font-weight: 600;
            text-align: left;
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            line-height: 1.4;
        }

        .alert-error {
            background: var(--brand-red-bg);
            border: 1px solid var(--brand-red-border);
            color: var(--brand-red-text);
        }

        .alert-success {
            background: var(--brand-green-bg);
            border: 1px solid var(--brand-green-border);
            color: var(--brand-green-text);
        }

        /* Form */
        .control-form {
            margin-top: 16px;
            text-align: left;
        }

        .input-label-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--text-title);
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 12px;
            color: var(--text-muted);
            pointer-events: none;
            display: flex;
            align-items: center;
        }

        .secret-input {
            width: 100%;
            height: 40px;
            padding: 0 40px 0 38px;
            border-radius: 10px;
            border: 1.5px solid var(--border-input);
            background: var(--bg-input);
            color: var(--text-title);
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            font-size: 13px;
            letter-spacing: 1px;
            outline: none;
            transition: all 0.15s ease;
        }

        .secret-input:focus {
            border-color: {{ $isActive ? 'var(--brand-green)' : 'var(--brand-red)' }};
            background: var(--bg-card);
            box-shadow: 0 0 0 3px {{ $isActive ? 'rgba(73, 154, 19, 0.15)' : 'rgba(239, 68, 68, 0.15)' }};
        }

        .secret-input.error-shake {
            border-color: var(--brand-red) !important;
            animation: shake 0.35s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        .toggle-btn {
            position: absolute;
            right: 8px;
            background: transparent;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 6px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .toggle-btn:hover {
            color: var(--text-title);
        }

        /* Main Action Button */
        .btn-action-main {
            width: 100%;
            height: 42px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.2px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 10px;
            transition: all 0.15s ease;
            color: #ffffff;
        }

        .btn-turn-off {
            background: var(--brand-red);
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.25);
        }

        .btn-turn-off:hover {
            background: var(--brand-red-hover);
            box-shadow: 0 4px 14px rgba(239, 68, 68, 0.35);
        }

        .btn-turn-on {
            background: var(--brand-green);
            box-shadow: 0 3px 10px rgba(73, 154, 19, 0.25);
        }

        .btn-turn-on:hover {
            background: var(--brand-green-hover);
            box-shadow: 0 4px 14px rgba(73, 154, 19, 0.35);
        }

        .btn-action-main:active {
            transform: scale(0.99);
        }

        /* Secondary Links */
        .links-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 10px;
        }

        .btn-link-subtle {
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--text-sub);
            background: var(--bg-input);
            border: 1px solid var(--border-card);
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-link-subtle:hover {
            background: var(--bg-card);
            color: var(--text-title);
            border-color: #cbd5e1;
        }

        /* Minimal Footer Info */
        .card-footer {
            margin-top: 14px;
            padding-top: 10px;
            border-top: 1px dashed var(--border-card);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 10.5px;
            color: var(--text-muted);
        }

        .card-footer span {
            font-family: ui-monospace, SFMono-Regular, monospace;
        }

        /* ========================================================
           CUSTOM CONFIRMATION / VALIDATION MODAL
           ======================================================== */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .modal-box {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 18px;
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.25);
            max-width: 360px;
            width: 100%;
            padding: 24px 20px 20px;
            text-align: center;
            transform: scale(0.94);
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .modal-overlay.active .modal-box {
            transform: scale(1);
        }

        .modal-icon-badge {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
        }

        .modal-icon-badge.danger {
            background: var(--brand-red-bg);
            border: 1px solid var(--brand-red-border);
            color: var(--brand-red);
        }

        .modal-icon-badge.success {
            background: var(--brand-green-bg);
            border: 1px solid var(--brand-green-border);
            color: var(--brand-green);
        }

        .modal-title {
            font-size: 15.5px;
            font-weight: 800;
            color: var(--text-title);
            margin-bottom: 6px;
        }

        .modal-desc {
            font-size: 12px;
            color: var(--text-sub);
            line-height: 1.5;
            margin-bottom: 18px;
        }

        .modal-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .btn-modal {
            height: 38px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }

        .btn-modal-cancel {
            background: var(--bg-input);
            border: 1px solid var(--border-card);
            color: var(--text-body);
        }

        .btn-modal-cancel:hover {
            background: var(--bg-card);
            color: var(--text-title);
        }

        .btn-modal-confirm-off {
            background: var(--brand-red);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(239, 68, 68, 0.3);
        }

        .btn-modal-confirm-off:hover {
            background: var(--brand-red-hover);
        }

        .btn-modal-confirm-on {
            background: var(--brand-green);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(73, 154, 19, 0.3);
        }

        .btn-modal-confirm-on:hover {
            background: var(--brand-green-hover);
        }
    </style>
</head>
<body>

    <div class="control-wrapper">
        <div class="card">
            
            <!-- Brand Header -->
            <div class="brand-header">
                <div class="logo-box">
                    <img src="/logo aplikasi/maleo_bird_logo.png" alt="Maleo Logo" class="logo-img">
                </div>
                <div class="brand-title">SI MALEO</div>
                <div class="brand-subtitle">SMK NEGERI 1 GORONTALO</div>

                <!-- Status Badge -->
                <div class="status-pill">
                    <span class="pulse-dot"></span>
                    <span>{{ $isActive ? 'Maintenance Aktif' : 'Sistem Online' }}</span>
                </div>
            </div>

            <!-- Flash Alert (Compact) -->
            @if(session('error'))
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink: 0;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink: 0;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Form: Token + Toggle Action -->
            <form action="{{ route('system.control') }}" method="POST" class="control-form" id="controlForm">
                @csrf
                
                @if($isActive)
                    <input type="hidden" name="action" value="nyala">
                @else
                    <input type="hidden" name="action" value="mati">
                @endif

                <div class="input-label-row">
                    <span>Tokenya Tanggal Ultah Developer Yaaa....</span>
                </div>

                <div class="input-group">
                    <span class="input-icon-left">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </span>

                    <input 
                        type="password" 
                        name="secret" 
                        id="secretInput" 
                        class="secret-input" 
                        placeholder="Masukkan token..." 
                        value="{{ old('secret', $secret ?? '') }}" 
                        required 
                        autocomplete="off"
                    >

                    <button type="button" class="toggle-btn" id="toggleSecretBtn" title="Tampilkan / Sembunyikan Token">
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>

                <!-- Primary Action Button (Opens Validation Modal) -->
                @if($isActive)
                    <button type="button" class="btn-action-main btn-turn-on" id="triggerActionBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M12 3v9" />
                        </svg>
                        Nyalakan Sistem Kembali
                    </button>
                @else
                    <button type="button" class="btn-action-main btn-turn-off" id="triggerActionBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 4.243a9 9 0 01-2.828-6.364 9 9 0 012.828-6.364m4.243 4.243a5 5 0 010-7.072M3 3l18 18" />
                        </svg>
                        Matikan Sistem
                    </button>
                @endif
            </form>

            <!-- Secondary Links -->
            <div class="links-row">
                <a href="/" target="_blank" class="btn-link-subtle">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Buka Aplikasi
                </a>

                <a href="{{ url('/system-preview-503') }}" target="_blank" class="btn-link-subtle">
                    <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    Preview Error 503
                </a>
            </div>

            <!-- Minimal Footer -->
            <div class="card-footer">
                <span>{{ request()->getHost() }}</span>
                <span>{{ $isActive ? 'HTTP 503' : 'HTTP 200 OK' }}</span>
            </div>

        </div>
    </div>

    <!-- Custom Validation / Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-box">
            @if($isActive)
                <!-- Modal for Nyalakan Sistem -->
                <div class="modal-icon-badge success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M12 3v9" />
                    </svg>
                </div>
                <h3 class="modal-title">Konfirmasi Nyalakan Sistem</h3>
                <p class="modal-desc">
                    Apakah Anda yakin ingin menyalakan kembali sistem? Aplikasi SI MALEO akan kembali online dan dapat diakses normal oleh seluruh pengguna.
                </p>
                <div class="modal-actions">
                    <button type="button" class="btn-modal btn-modal-cancel" id="cancelModalBtn">Batal</button>
                    <button type="button" class="btn-modal btn-modal-confirm-on" id="confirmSubmitBtn">Ya, Nyalakan</button>
                </div>
            @else
                <!-- Modal for Matikan Sistem -->
                <div class="modal-icon-badge danger">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="modal-title">Konfirmasi Matikan Sistem</h3>
                <p class="modal-desc">
                    Apakah Anda yakin ingin mematikan sistem? Seluruh pengunjung publik akan dialihkan ke halaman pemeliharaan (Error 503).
                </p>
                <div class="modal-actions">
                    <button type="button" class="btn-modal btn-modal-cancel" id="cancelModalBtn">Batal</button>
                    <button type="button" class="btn-modal btn-modal-confirm-off" id="confirmSubmitBtn">Ya, Matikan</button>
                </div>
            @endif
        </div>
    </div>

    <script>
        // Password Visibility Toggle
        const secretInput = document.getElementById('secretInput');
        const toggleSecretBtn = document.getElementById('toggleSecretBtn');
        const eyeIcon = document.getElementById('eyeIcon');

        toggleSecretBtn.addEventListener('click', function() {
            if (secretInput.type === 'password') {
                secretInput.type = 'text';
                eyeIcon.innerHTML = `
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                `;
            } else {
                secretInput.type = 'password';
                eyeIcon.innerHTML = `
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                `;
            }
        });

        // Custom Validation / Confirmation Modal Logic
        const controlForm = document.getElementById('controlForm');
        const triggerActionBtn = document.getElementById('triggerActionBtn');
        const confirmModal = document.getElementById('confirmModal');
        const cancelModalBtn = document.getElementById('cancelModalBtn');
        const confirmSubmitBtn = document.getElementById('confirmSubmitBtn');

        // When user clicks the main action button
        triggerActionBtn.addEventListener('click', function() {
            const tokenVal = secretInput.value.trim();

            if (!tokenVal) {
                // Highlight input and shake if empty
                secretInput.classList.remove('error-shake');
                void secretInput.offsetWidth; // trigger reflow
                secretInput.classList.add('error-shake');
                secretInput.focus();
                return;
            }

            // Open clean modal
            confirmModal.classList.add('active');
        });

        // Close modal on cancel
        cancelModalBtn.addEventListener('click', function() {
            confirmModal.classList.remove('active');
        });

        // Close modal when clicking on dark backdrop
        confirmModal.addEventListener('click', function(e) {
            if (e.target === confirmModal) {
                confirmModal.classList.remove('active');
            }
        });

        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && confirmModal.classList.contains('active')) {
                confirmModal.classList.remove('active');
            }
        });

        // Submit form when confirmed
        confirmSubmitBtn.addEventListener('click', function() {
            confirmSubmitBtn.disabled = true;
            confirmSubmitBtn.style.opacity = '0.7';
            confirmSubmitBtn.innerText = 'Memproses...';
            controlForm.submit();
        });
    </script>
</body>
</html>
