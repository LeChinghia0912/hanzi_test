<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="{{ asset('css/dialog.css') }}">
    <script src="{{ asset('js/dialog.js') }}" defer></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Giao diện API Từ điển đa ngôn ngữ - Tra cứu từ, gợi ý, phát âm TTS. Dựa trên minhqnd/dictionary REST API v1.">
    <title>API Từ Điển Đa Ngôn Ngữ — minhqnd/dictionary v1</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Noto+Sans+SC:wght@400;500;700&display=swap" rel="stylesheet">

    <style>
        /* ═══════════════════════════════════════════
           Design System Tokens
           ═══════════════════════════════════════════ */
        :root {
            --bg-primary: #0a0e1a;
            --bg-secondary: #111827;
            --bg-card: rgba(17, 24, 39, 0.8);
            --bg-card-hover: rgba(31, 41, 55, 0.9);
            --bg-input: rgba(17, 24, 39, 0.6);
            --bg-glass: rgba(255, 255, 255, 0.03);

            --accent-primary: #6366f1;
            --accent-primary-light: #818cf8;
            --accent-secondary: #a855f7;
            --accent-glow: rgba(99, 102, 241, 0.15);
            --accent-gradient: linear-gradient(135deg, #6366f1, #a855f7, #ec4899);
            --accent-gradient-subtle: linear-gradient(135deg, rgba(99,102,241,0.1), rgba(168,85,247,0.1));

            --text-primary: #f9fafb;
            --text-secondary: #9ca3af;
            --text-muted: #6b7280;
            --text-accent: #a5b4fc;

            --border-default: rgba(255, 255, 255, 0.06);
            --border-hover: rgba(255, 255, 255, 0.12);
            --border-focus: rgba(99, 102, 241, 0.5);

            --success: #34d399;
            --warning: #fbbf24;
            --error: #f87171;
            --info: #60a5fa;

            --shadow-sm: 0 1px 2px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.4);
            --shadow-lg: 0 8px 32px rgba(0,0,0,0.5);
            --shadow-glow: 0 0 40px rgba(99,102,241,0.15);

            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;

            --transition-fast: 0.15s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-smooth: 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --transition-spring: 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        /* ═══════════════════════════════════════════
           Reset & Base
           ═══════════════════════════════════════════ */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html {
            scroll-behavior: smooth;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
            line-height: 1.6;
        }

        /* Animated background */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background:
                radial-gradient(ellipse 80% 50% at 20% 20%, rgba(99,102,241,0.08), transparent),
                radial-gradient(ellipse 60% 40% at 80% 80%, rgba(168,85,247,0.06), transparent),
                radial-gradient(ellipse 50% 30% at 50% 50%, rgba(236,72,153,0.04), transparent);
            pointer-events: none;
            z-index: 0;
        }

        /* ═══════════════════════════════════════════
           Layout
           ═══════════════════════════════════════════ */
        .app-container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 20px 60px;
        }

        /* ═══════════════════════════════════════════
           Header
           ═══════════════════════════════════════════ */
        .app-header {
            text-align: center;
            padding: 48px 0 40px;
            position: relative;
        }

        .app-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            height: 1px;
            background: var(--accent-gradient);
            opacity: 0.4;
        }

        .logo-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            background: var(--accent-gradient-subtle);
            border: 1px solid var(--border-default);
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-accent);
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .logo-badge .dot {
            width: 6px; height: 6px;
            background: var(--accent-primary);
            border-radius: 50%;
            animation: pulse-dot 2s ease-in-out infinite;
        }

        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.3); }
        }

        .app-title {
            font-size: clamp(28px, 5vw, 42px);
            font-weight: 800;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin-bottom: 12px;
        }

        .app-subtitle {
            font-size: 15px;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
        }

        .app-subtitle code {
            background: rgba(99,102,241,0.15);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 13px;
            color: var(--text-accent);
            font-family: 'SF Mono', 'Fira Code', monospace;
        }

        /* ═══════════════════════════════════════════
           Tab Navigation
           ═══════════════════════════════════════════ */
        .tab-nav {
            display: flex;
            gap: 4px;
            padding: 4px;
            background: var(--bg-card);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            margin: 32px auto;
            max-width: 500px;
            backdrop-filter: blur(20px);
        }

        .tab-btn {
            flex: 1;
            padding: 12px 16px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            border-radius: var(--radius-md);
            transition: all var(--transition-smooth);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .tab-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--accent-gradient);
            opacity: 0;
            transition: opacity var(--transition-smooth);
            border-radius: var(--radius-md);
        }

        .tab-btn:hover { color: var(--text-secondary); }
        .tab-btn:hover::before { opacity: 0.05; }

        .tab-btn.active {
            color: var(--text-primary);
            background: var(--accent-gradient);
            box-shadow: var(--shadow-glow);
        }
        .tab-btn.active::before { opacity: 0; }

        .tab-btn .tab-icon {
            font-size: 16px;
            line-height: 1;
        }

        .tab-btn .method-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 4px;
            background: rgba(52, 211, 153, 0.15);
            color: var(--success);
            letter-spacing: 0.5px;
        }

        .tab-btn.active .method-badge {
            background: rgba(255,255,255,0.2);
            color: #fff;
        }

        /* ═══════════════════════════════════════════
           Tab Content Panels
           ═══════════════════════════════════════════ */
        .tab-content {
            display: none;
            animation: fadeSlideIn 0.4s ease;
        }
        .tab-content.active { display: block; }

        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ═══════════════════════════════════════════
           Cards
           ═══════════════════════════════════════════ */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            padding: 28px;
            backdrop-filter: blur(20px);
            transition: all var(--transition-smooth);
        }
        .card:hover {
            border-color: var(--border-hover);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-default);
        }

        .card-header-icon {
            width: 40px; height: 40px;
            display: flex; align-items: center; justify-content: center;
            background: var(--accent-gradient-subtle);
            border-radius: var(--radius-sm);
            font-size: 18px;
        }

        .card-header-title {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -0.01em;
        }

        .card-header-subtitle {
            font-size: 12px;
            color: var(--text-muted);
            font-family: 'SF Mono', 'Fira Code', monospace;
        }

        /* ═══════════════════════════════════════════
           API Info Bar
           ═══════════════════════════════════════════ */
        .api-endpoint-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-sm);
            margin-bottom: 24px;
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 13px;
            overflow-x: auto;
        }

        .method-tag {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }
        .method-tag.get {
            background: rgba(52,211,153,0.15);
            color: var(--success);
        }

        .endpoint-url {
            color: var(--text-secondary);
        }
        .endpoint-url .highlight {
            color: var(--text-accent);
        }

        /* ═══════════════════════════════════════════
           Form Elements
           ═══════════════════════════════════════════ */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-label .required {
            font-size: 10px;
            padding: 1px 5px;
            border-radius: 3px;
            background: rgba(248,113,113,0.15);
            color: var(--error);
            font-weight: 700;
        }

        .form-label .optional {
            font-size: 10px;
            padding: 1px 5px;
            border-radius: 3px;
            background: rgba(156,163,175,0.1);
            color: var(--text-muted);
            font-weight: 600;
        }

        .form-input, .form-select {
            padding: 10px 14px;
            background: var(--bg-input);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-sm);
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            transition: all var(--transition-fast);
            outline: none;
        }

        .form-input:focus, .form-select:focus {
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
        }

        .form-input::placeholder {
            color: var(--text-muted);
        }

        .form-select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 32px;
        }

        .form-hint {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* ═══════════════════════════════════════════
           Buttons
           ═══════════════════════════════════════════ */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 28px;
            background: var(--accent-gradient);
            border: none;
            border-radius: var(--radius-sm);
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-smooth);
            box-shadow: 0 2px 12px rgba(99,102,241,0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-primary::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
            opacity: 0;
            transition: opacity var(--transition-fast);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 20px rgba(99,102,241,0.4);
        }
        .btn-primary:hover::after { opacity: 1; }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: transparent;
            border: 1px solid var(--border-default);
            border-radius: var(--radius-sm);
            color: var(--text-secondary);
            font-family: inherit;
            font-size: 13px;
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        .btn-secondary:hover {
            border-color: var(--border-hover);
            color: var(--text-primary);
            background: var(--bg-glass);
        }

        .btn-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* ═══════════════════════════════════════════
           Loading Spinner
           ═══════════════════════════════════════════ */
        .spinner {
            width: 18px; height: 18px;
            border: 2px solid rgba(255,255,255,0.2);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ═══════════════════════════════════════════
           Response Panel
           ═══════════════════════════════════════════ */
        .response-panel {
            margin-top: 24px;
        }

        .response-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .response-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            letter-spacing: 0.3px;
        }
        .status-badge.success {
            background: rgba(52,211,153,0.15);
            color: var(--success);
        }
        .status-badge.error {
            background: rgba(248,113,113,0.15);
            color: var(--error);
        }
        .status-badge.warning {
            background: rgba(251,191,36,0.15);
            color: var(--warning);
        }

        .response-meta {
            font-size: 11px;
            color: var(--text-muted);
            display: flex;
            gap: 12px;
        }

        .response-body {
            background: rgba(0,0,0,0.4);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-sm);
            padding: 20px;
            font-family: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
            font-size: 13px;
            line-height: 1.7;
            color: var(--text-secondary);
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 500px;
            overflow-y: auto;
            position: relative;
        }

        .response-body::-webkit-scrollbar {
            width: 6px; height: 6px;
        }
        .response-body::-webkit-scrollbar-track {
            background: transparent;
        }
        .response-body::-webkit-scrollbar-thumb {
            background: var(--border-hover);
            border-radius: 3px;
        }

        /* JSON Syntax Highlighting */
        .json-key { color: #a5b4fc; }
        .json-string { color: #86efac; }
        .json-number { color: #fde68a; }
        .json-boolean { color: #f9a8d4; }
        .json-null { color: var(--text-muted); font-style: italic; }

        /* ═══════════════════════════════════════════
           Result Cards (Lookup)
           ═══════════════════════════════════════════ */
        .result-visual {
            margin-top: 24px;
        }

        .result-word-header {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 24px;
            background: var(--accent-gradient-subtle);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            margin-bottom: 16px;
        }

        .result-word-char {
            font-family: 'Noto Sans SC', 'Inter', sans-serif;
            font-size: 48px;
            font-weight: 700;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .result-word-info {
            flex: 1;
        }

        .result-word-lang {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }

        .result-word-ipa {
            font-size: 15px;
            color: var(--text-accent);
            font-style: italic;
        }

        .btn-audio {
            width: 44px; height: 44px;
            display: flex; align-items: center; justify-content: center;
            background: var(--accent-gradient);
            border: none;
            border-radius: 50%;
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            transition: all var(--transition-smooth);
            box-shadow: 0 2px 12px rgba(99,102,241,0.3);
            flex-shrink: 0;
        }
        .btn-audio:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 20px rgba(99,102,241,0.4);
        }
        .btn-audio.playing {
            animation: pulse-audio 1s ease-in-out infinite;
        }
        @keyframes pulse-audio {
            0%, 100% { box-shadow: 0 0 0 0 rgba(99,102,241,0.4); }
            50% { box-shadow: 0 0 0 10px rgba(99,102,241,0); }
        }

        .meaning-card {
            padding: 20px;
            background: var(--bg-glass);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-md);
            margin-bottom: 12px;
            transition: all var(--transition-fast);
        }
        .meaning-card:hover {
            border-color: var(--border-hover);
            background: var(--bg-card-hover);
        }

        .meaning-pos {
            display: inline-flex;
            padding: 3px 10px;
            background: rgba(168,85,247,0.15);
            color: #c084fc;
            font-size: 11px;
            font-weight: 600;
            border-radius: 4px;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .meaning-def {
            font-size: 16px;
            color: var(--text-primary);
            margin-bottom: 8px;
            line-height: 1.5;
        }

        .meaning-example {
            font-size: 14px;
            color: var(--text-muted);
            font-style: italic;
            padding-left: 12px;
            border-left: 2px solid var(--accent-primary);
            margin-top: 8px;
        }

        .meaning-source {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .meaning-links {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 10px;
        }

        .meaning-link-tag {
            padding: 3px 10px;
            background: rgba(96,165,250,0.1);
            border: 1px solid rgba(96,165,250,0.2);
            border-radius: 100px;
            font-size: 12px;
            color: var(--info);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        .meaning-link-tag:hover {
            background: rgba(96,165,250,0.2);
            border-color: rgba(96,165,250,0.3);
        }

        .relations-section {
            margin-top: 16px;
            padding: 16px;
            background: var(--bg-glass);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-md);
        }

        .relations-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 10px;
        }

        .relation-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .relation-tag {
            padding: 4px 12px;
            background: rgba(251,191,36,0.1);
            border: 1px solid rgba(251,191,36,0.2);
            border-radius: 100px;
            font-size: 12px;
            color: var(--warning);
            cursor: pointer;
            transition: all var(--transition-fast);
        }
        .relation-tag:hover {
            background: rgba(251,191,36,0.2);
        }

        /* ═══════════════════════════════════════════
           Suggest Results
           ═══════════════════════════════════════════ */
        .suggest-results {
            margin-top: 24px;
        }

        .suggest-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 8px;
        }

        .suggest-item {
            padding: 12px 16px;
            background: var(--bg-glass);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-sm);
            text-align: center;
            font-family: 'Noto Sans SC', 'Inter', sans-serif;
            font-size: 18px;
            color: var(--text-primary);
            cursor: pointer;
            transition: all var(--transition-smooth);
        }
        .suggest-item:hover {
            border-color: var(--accent-primary);
            background: var(--accent-gradient-subtle);
            transform: translateY(-2px);
            box-shadow: var(--shadow-glow);
        }

        /* ═══════════════════════════════════════════
           TTS Audio Player
           ═══════════════════════════════════════════ */
        .audio-player-card {
            margin-top: 24px;
            padding: 24px;
            background: var(--accent-gradient-subtle);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-lg);
            text-align: center;
        }

        .audio-player-card .word-display {
            font-family: 'Noto Sans SC', 'Inter', sans-serif;
            font-size: 36px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 16px;
        }

        .audio-player-card audio {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            display: block;
            border-radius: var(--radius-sm);
        }

        .audio-error {
            color: var(--error);
            font-size: 13px;
            margin-top: 10px;
        }

        /* ═══════════════════════════════════════════
           Params Table (Documentation)
           ═══════════════════════════════════════════ */
        .params-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }
        .params-table th {
            text-align: left;
            padding: 8px 12px;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-default);
        }
        .params-table td {
            padding: 10px 12px;
            font-size: 13px;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-default);
            vertical-align: top;
        }
        .params-table td:first-child {
            font-family: 'SF Mono', 'Fira Code', monospace;
            color: var(--text-accent);
            font-weight: 500;
        }

        /* ═══════════════════════════════════════════
           Empty & Error States
           ═══════════════════════════════════════════ */
        .empty-state {
            text-align: center;
            padding: 48px 20px;
            color: var(--text-muted);
        }
        .empty-state .icon {
            font-size: 40px;
            margin-bottom: 12px;
            opacity: 0.5;
        }
        .empty-state p {
            font-size: 14px;
        }

        /* ═══════════════════════════════════════════
           Attribution footer
           ═══════════════════════════════════════════ */
        .attribution {
            text-align: center;
            padding: 32px 20px;
            font-size: 12px;
            color: var(--text-muted);
            border-top: 1px solid var(--border-default);
            margin-top: 48px;
        }
        .attribution a {
            color: var(--text-accent);
            text-decoration: none;
        }
        .attribution a:hover { text-decoration: underline; }

        /* ═══════════════════════════════════════════
           Responsive
           ═══════════════════════════════════════════ */
        @media (max-width: 640px) {
            .app-container { padding: 16px 12px 40px; }
            .app-header { padding: 32px 0 28px; }
            .card { padding: 20px; }
            .form-grid { grid-template-columns: 1fr; }
            .tab-btn { padding: 10px 8px; font-size: 12px; }
            .tab-btn .method-badge { display: none; }
            .result-word-header { flex-direction: column; text-align: center; }
            .response-meta { flex-direction: column; gap: 4px; }
        }

        /* ═══════════════════════════════════════════
           Copy button
           ═══════════════════════════════════════════ */
        .copy-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            padding: 4px 10px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-default);
            border-radius: 4px;
            color: var(--text-muted);
            font-size: 11px;
            cursor: pointer;
            transition: all var(--transition-fast);
            font-family: inherit;
        }
        .copy-btn:hover {
            background: rgba(255,255,255,0.1);
            color: var(--text-primary);
        }

        /* URL preview */
        .url-preview {
            margin-top: 12px;
            padding: 8px 14px;
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border-default);
            border-radius: var(--radius-sm);
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 12px;
            color: var(--text-muted);
            word-break: break-all;
            display: none;
        }
        .url-preview.visible { display: block; }
        .url-preview .label {
            color: var(--text-accent);
            font-weight: 600;
            margin-right: 6px;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Header -->
        <header class="app-header">
            <div class="logo-badge">
                <span class="dot"></span>
                REST API v1
            </div>
            <h1 class="app-title">Từ Điển Đa Ngôn Ngữ</h1>
            <p class="app-subtitle">
                Giao diện API của <code>minhqnd/dictionary</code> — tra cứu từ, gợi ý autocomplete &amp; phát âm TTS
            </p>
        </header>

        <!-- Tab Navigation -->
        <nav class="tab-nav" role="tablist">
            <button class="tab-btn active" data-tab="lookup" role="tab" aria-selected="true" id="tab-lookup">
                <span class="tab-icon">📖</span>
                Tra cứu
                <span class="method-badge">GET</span>
            </button>
            <button class="tab-btn" data-tab="suggest" role="tab" aria-selected="false" id="tab-suggest">
                <span class="tab-icon">💡</span>
                Gợi ý
                <span class="method-badge">GET</span>
            </button>
            <button class="tab-btn" data-tab="tts" role="tab" aria-selected="false" id="tab-tts">
                <span class="tab-icon">🔊</span>
                TTS
                <span class="method-badge">GET</span>
            </button>
        </nav>

        <!-- ═══════════ LOOKUP TAB ═══════════ -->
        <div class="tab-content active" id="panel-lookup" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon">📖</div>
                    <div>
                        <div class="card-header-title">Tra cứu từ — Lookup</div>
                        <div class="card-header-subtitle">/api/v1/lookup</div>
                    </div>
                </div>

                <div class="api-endpoint-bar">
                    <span class="method-tag get">GET</span>
                    <span class="endpoint-url">
                        <span class="highlight">https://dict.minhqnd.com</span>/api/v1/lookup?word=<em>{word}</em>&amp;lang=<em>{lang}</em>&amp;def_lang=<em>{def_lang}</em>
                    </span>
                </div>

                <!-- Params documentation -->
                <table class="params-table">
                    <thead>
                        <tr>
                            <th>Tham số</th>
                            <th>Bắt buộc</th>
                            <th>Kiểu</th>
                            <th>Mô tả</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>word</td>
                            <td><span class="form-label"><span class="required">Có</span></span></td>
                            <td>string</td>
                            <td>Từ hoặc cụm từ cần tìm. URL-encode UTF-8.</td>
                        </tr>
                        <tr>
                            <td>lang</td>
                            <td><span class="form-label"><span class="optional">Không</span></span></td>
                            <td>string</td>
                            <td>Mã ngôn ngữ mục từ (zh, vi, en...)</td>
                        </tr>
                        <tr>
                            <td>def_lang</td>
                            <td><span class="form-label"><span class="optional">Không</span></span></td>
                            <td>string</td>
                            <td>Lọc nghĩa theo ngôn ngữ (vi/en). Filter rỗng → 404.</td>
                        </tr>
                    </tbody>
                </table>

                <hr style="border: none; border-top: 1px solid var(--border-default); margin: 24px 0;">

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="lookup-word">
                            word <span class="required">Bắt buộc</span>
                        </label>
                        <input type="text" class="form-input" id="lookup-word" placeholder="你好" value="你好" autocomplete="off">
                        <span class="form-hint">Từ hoặc cụm từ cần tra</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="lookup-lang">
                            lang (Ngôn ngữ của từ) <span class="optional">Tùy chọn</span>
                        </label>
                        <select class="form-select" id="lookup-lang">
                            <option value="" selected>Tự động nhận diện (Khuyến nghị)</option>
                            <option value="vi">vi — Từ tiếng Việt (Vd: học sinh, xin chào)</option>
                            <option value="zh">zh — Từ tiếng Trung (Vd: 你好, 學生)</option>
                            <option value="en">en — Từ tiếng Anh (Vd: student, hello)</option>
                        </select>
                        <span class="form-hint">Ngôn ngữ của từ cần tra (không phải ngôn ngữ cần dịch sang)</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="lookup-deflang">
                            def_lang (Ngôn ngữ nghĩa) <span class="optional">Tùy chọn</span>
                        </label>
                        <select class="form-select" id="lookup-deflang">
                            <option value="">Tất cả ngôn ngữ</option>
                            <option value="vi">vi — Giải nghĩa bằng tiếng Việt</option>
                            <option value="en">en — Giải nghĩa bằng tiếng Anh</option>
                        </select>
                        <span class="form-hint">Lọc ngôn ngữ của phần giải nghĩa</span>
                    </div>
                </div>

                <div class="btn-actions">
                    <button class="btn-primary" id="btn-lookup" onclick="doLookup()">
                        <span class="spinner" id="lookup-spinner"></span>
                        🔍 Tra cứu
                    </button>
                    <button class="btn-secondary" onclick="showUrlPreview('lookup')">
                        📋 Xem URL
                    </button>
                </div>

                <div class="url-preview" id="lookup-url-preview"></div>

                <!-- Visual Result -->
                <div class="result-visual" id="lookup-visual-result"></div>

                <!-- Raw JSON Response -->
                <div class="response-panel" id="lookup-response" style="display: none;">
                    <div class="response-header">
                        <div class="response-title">
                            📦 Raw JSON Response
                            <span class="status-badge" id="lookup-status"></span>
                        </div>
                        <div class="response-meta">
                            <span id="lookup-time"></span>
                            <span id="lookup-size"></span>
                        </div>
                    </div>
                    <div class="response-body" id="lookup-json">
                        <button class="copy-btn" onclick="copyJson('lookup-json')">Copy</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ SUGGEST TAB ═══════════ -->
        <div class="tab-content" id="panel-suggest" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon">💡</div>
                    <div>
                        <div class="card-header-title">Gợi ý từ — Suggest</div>
                        <div class="card-header-subtitle">/api/v1/suggest</div>
                    </div>
                </div>

                <div class="api-endpoint-bar">
                    <span class="method-tag get">GET</span>
                    <span class="endpoint-url">
                        <span class="highlight">https://dict.minhqnd.com</span>/api/v1/suggest?q=<em>{prefix}</em>&amp;limit=<em>{limit}</em>
                    </span>
                </div>

                <table class="params-table">
                    <thead>
                        <tr><th>Tham số</th><th>Bắt buộc</th><th>Kiểu</th><th>Mô tả</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>q</td>
                            <td><span class="form-label"><span class="required">Có</span></span></td>
                            <td>string</td>
                            <td>Tiền tố tìm kiếm (prefix autocomplete).</td>
                        </tr>
                        <tr>
                            <td>limit</td>
                            <td><span class="form-label"><span class="optional">Không</span></span></td>
                            <td>integer</td>
                            <td>Mặc định 5; giới hạn 1–20. Giá trị vượt bị clamp.</td>
                        </tr>
                    </tbody>
                </table>

                <hr style="border: none; border-top: 1px solid var(--border-default); margin: 24px 0;">

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="suggest-q">
                            q <span class="required">Bắt buộc</span>
                        </label>
                        <input type="text" class="form-input" id="suggest-q" placeholder="你" value="你" autocomplete="off">
                        <span class="form-hint">Tiền tố để tìm gợi ý</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="suggest-limit">
                            limit <span class="optional">Tùy chọn</span>
                        </label>
                        <input type="number" class="form-input" id="suggest-limit" placeholder="10" value="10" min="1" max="20">
                        <span class="form-hint">Số lượng kết quả (1–20)</span>
                    </div>
                </div>

                <div class="btn-actions">
                    <button class="btn-primary" id="btn-suggest" onclick="doSuggest()">
                        <span class="spinner" id="suggest-spinner"></span>
                        💡 Gợi ý
                    </button>
                    <button class="btn-secondary" onclick="showUrlPreview('suggest')">
                        📋 Xem URL
                    </button>
                </div>

                <div class="url-preview" id="suggest-url-preview"></div>

                <!-- Visual Suggestions -->
                <div class="suggest-results" id="suggest-visual-result"></div>

                <!-- Raw JSON -->
                <div class="response-panel" id="suggest-response" style="display: none;">
                    <div class="response-header">
                        <div class="response-title">
                            📦 Raw JSON Response
                            <span class="status-badge" id="suggest-status"></span>
                        </div>
                        <div class="response-meta">
                            <span id="suggest-time"></span>
                            <span id="suggest-size"></span>
                        </div>
                    </div>
                    <div class="response-body" id="suggest-json">
                        <button class="copy-btn" onclick="copyJson('suggest-json')">Copy</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════ TTS TAB ═══════════ -->
        <div class="tab-content" id="panel-tts" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <div class="card-header-icon">🔊</div>
                    <div>
                        <div class="card-header-title">Phát âm — Text-to-Speech</div>
                        <div class="card-header-subtitle">/api/v1/tts</div>
                    </div>
                </div>

                <div class="api-endpoint-bar">
                    <span class="method-tag get">GET</span>
                    <span class="endpoint-url">
                        <span class="highlight">https://dict.minhqnd.com</span>/api/v1/tts?word=<em>{word}</em>&amp;lang=<em>{lang}</em>
                    </span>
                </div>

                <table class="params-table">
                    <thead>
                        <tr><th>Tham số</th><th>Bắt buộc</th><th>Mặc định</th><th>Mô tả</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>word</td>
                            <td><span class="form-label"><span class="required">Có</span></span></td>
                            <td>—</td>
                            <td>Văn bản cần đọc; URL-encode UTF-8.</td>
                        </tr>
                        <tr>
                            <td>lang</td>
                            <td><span class="form-label"><span class="optional">Không</span></span></td>
                            <td>vi</td>
                            <td>Mã ngôn ngữ giọng đọc. Fallback: en → vi.</td>
                        </tr>
                    </tbody>
                </table>

                <hr style="border: none; border-top: 1px solid var(--border-default); margin: 24px 0;">

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="tts-word">
                            word <span class="required">Bắt buộc</span>
                        </label>
                        <input type="text" class="form-input" id="tts-word" placeholder="你好" value="你好" autocomplete="off">
                        <span class="form-hint">Văn bản cần phát âm</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tts-lang">
                            lang <span class="optional">Tùy chọn</span>
                        </label>
                        <select class="form-select" id="tts-lang">
                            <option value="zh">zh — Tiếng Trung</option>
                            <option value="vi">vi — Tiếng Việt</option>
                            <option value="en">en — Tiếng Anh</option>
                        </select>
                    </div>
                </div>

                <div class="btn-actions">
                    <button class="btn-primary" id="btn-tts" onclick="doTTS()">
                        <span class="spinner" id="tts-spinner"></span>
                        🔊 Phát âm
                    </button>
                    <button class="btn-secondary" onclick="showUrlPreview('tts')">
                        📋 Xem URL
                    </button>
                </div>

                <div class="url-preview" id="tts-url-preview"></div>

                <!-- Audio Player -->
                <div id="tts-visual-result"></div>

                <!-- Response info -->
                <div class="response-panel" id="tts-response" style="display: none;">
                    <div class="response-header">
                        <div class="response-title">
                            📦 Response Info
                            <span class="status-badge" id="tts-status"></span>
                        </div>
                        <div class="response-meta">
                            <span id="tts-time"></span>
                            <span id="tts-content-type"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attribution -->
        <footer class="attribution">
            Dữ liệu từ điển cung cấp bởi <a href="https://dict.minhqnd.com" target="_blank" rel="noopener">@minhqnd</a>,
            theo <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener">CC BY-SA 4.0</a>.
            Mã nguồn: <a href="https://github.com/minhqnd/dictionary" target="_blank" rel="noopener">minhqnd/dictionary</a>.
        </footer>
    </div>

    <script>
        // ═══════════════════════════════════════════
        // Configuration
        // ═══════════════════════════════════════════
        const API_BASE = 'https://dict.minhqnd.com/api/v1';

        // ═══════════════════════════════════════════
        // Tab Navigation
        // ═══════════════════════════════════════════
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(b => {
                    b.classList.remove('active');
                    b.setAttribute('aria-selected', 'false');
                });
                document.querySelectorAll('.tab-content').forEach(p => p.classList.remove('active'));

                btn.classList.add('active');
                btn.setAttribute('aria-selected', 'true');
                document.getElementById(`panel-${btn.dataset.tab}`).classList.add('active');
            });
        });

        // ═══════════════════════════════════════════
        // Utilities
        // ═══════════════════════════════════════════
        function setLoading(section, loading) {
            const btn = document.getElementById(`btn-${section}`);
            const spinner = document.getElementById(`${section}-spinner`);
            if (loading) {
                btn.disabled = true;
                spinner.style.display = 'inline-block';
            } else {
                btn.disabled = false;
                spinner.style.display = 'none';
            }
        }

        function formatJson(obj) {
            const json = JSON.stringify(obj, null, 2);
            return json
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"([^"]+)":/g, '<span class="json-key">"$1"</span>:')
                .replace(/: "([^"]*)"/g, ': <span class="json-string">"$1"</span>')
                .replace(/: (\d+\.?\d*)/g, ': <span class="json-number">$1</span>')
                .replace(/: (true|false)/g, ': <span class="json-boolean">$1</span>')
                .replace(/: (null)/g, ': <span class="json-null">null</span>');
        }

        function showStatus(section, status) {
            const badge = document.getElementById(`${section}-status`);
            badge.textContent = `HTTP ${status}`;
            badge.className = 'status-badge';
            if (status >= 200 && status < 300) badge.classList.add('success');
            else if (status === 404) badge.classList.add('warning');
            else badge.classList.add('error');
        }

        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            return (bytes / 1024).toFixed(1) + ' KB';
        }

        function copyJson(elementId) {
            const el = document.getElementById(elementId);
            const text = el.textContent.replace('Copy', '').trim();
            navigator.clipboard.writeText(text).then(() => {
                const btn = el.querySelector('.copy-btn');
                btn.textContent = '✓ Copied!';
                setTimeout(() => btn.textContent = 'Copy', 1500);
            });
        }

        function buildUrl(base, params) {
            const url = new URL(base);
            for (const [key, val] of Object.entries(params)) {
                if (val !== '' && val != null) url.searchParams.set(key, val);
            }
            return url.toString();
        }

        function showUrlPreview(section) {
            let url;
            if (section === 'lookup') {
                url = buildUrl(API_BASE + '/lookup', {
                    word: document.getElementById('lookup-word').value,
                    lang: document.getElementById('lookup-lang').value,
                    def_lang: document.getElementById('lookup-deflang').value,
                });
            } else if (section === 'suggest') {
                url = buildUrl(API_BASE + '/suggest', {
                    q: document.getElementById('suggest-q').value,
                    limit: document.getElementById('suggest-limit').value,
                });
            } else {
                url = buildUrl(API_BASE + '/tts', {
                    word: document.getElementById('tts-word').value,
                    lang: document.getElementById('tts-lang').value,
                });
            }
            const el = document.getElementById(`${section}-url-preview`);
            el.innerHTML = `<span class="label">URL:</span>${url}`;
            el.classList.toggle('visible');
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        // ═══════════════════════════════════════════
        // LOOKUP
        // ═══════════════════════════════════════════
        async function doLookup() {
            const word = document.getElementById('lookup-word').value.trim();
            if (!word) {
                window.HoaNguDialog.notify('Vui lòng nhập từ cần tra!');
                return;
            }

            setLoading('lookup', true);
            const startTime = performance.now();

            const url = buildUrl(API_BASE + '/lookup', {
                word,
                lang: document.getElementById('lookup-lang').value,
                def_lang: document.getElementById('lookup-deflang').value,
            });

            try {
                const response = await fetch(url);
                const elapsed = (performance.now() - startTime).toFixed(0);
                const data = await response.json();
                const jsonStr = JSON.stringify(data);

                // Show response panel
                const panel = document.getElementById('lookup-response');
                panel.style.display = 'block';
                showStatus('lookup', response.status);
                document.getElementById('lookup-time').textContent = `⏱ ${elapsed}ms`;
                document.getElementById('lookup-size').textContent = `📦 ${formatBytes(jsonStr.length)}`;

                const jsonEl = document.getElementById('lookup-json');
                jsonEl.innerHTML = `<button class="copy-btn" onclick="copyJson('lookup-json')">Copy</button>` + formatJson(data);

                // Visual result
                renderLookupResult(data, response.status);

            } catch (err) {
                document.getElementById('lookup-visual-result').innerHTML = `
                    <div class="empty-state">
                        <div class="icon">⚠️</div>
                        <p>Lỗi kết nối: ${escapeHtml(err.message)}</p>
                    </div>
                `;
            } finally {
                setLoading('lookup', false);
            }
        }

        function renderLookupResult(data, status) {
            const container = document.getElementById('lookup-visual-result');

            if (status === 404 || !data.exists) {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="icon">🔍</div>
                        <p>Không tìm thấy "<strong>${escapeHtml(data.word)}</strong>"</p>
                        <p style="font-size:12px; margin-top:6px;">Thử từ khác hoặc bỏ bộ lọc def_lang.</p>
                    </div>
                `;
                return;
            }

            if (!data.results || !data.results.length) {
                container.innerHTML = `<div class="empty-state"><div class="icon">📭</div><p>Không có kết quả.</p></div>`;
                return;
            }

            let html = '';

            for (const result of data.results) {
                // IPA
                const ipas = (result.pronunciations || [])
                    .filter(p => p.ipa)
                    .map(p => `${p.ipa}${p.region ? ' (' + escapeHtml(p.region) + ')' : ''}`)
                    .join('  ·  ');

                // Audio URL
                const audioUrl = result.audio
                    ? (result.audio.startsWith('http') ? result.audio : `https://dict.minhqnd.com${result.audio}`)
                    : null;

                html += `
                    <div class="result-word-header">
                        <div class="result-word-char">${escapeHtml(data.word)}</div>
                        <div class="result-word-info">
                            <div class="result-word-lang">${escapeHtml(result.lang_name || result.lang_code)}</div>
                            ${ipas ? `<div class="result-word-ipa">${escapeHtml(ipas)}</div>` : ''}
                        </div>
                        ${audioUrl ? `<button class="btn-audio" onclick="playAudio(this, '${audioUrl.replace(/'/g, "\\'")}')" title="Nghe phát âm">🔊</button>` : ''}
                    </div>
                `;

                // Meanings
                for (const meaning of (result.meanings || [])) {
                    html += `<div class="meaning-card">`;
                    if (meaning.pos) html += `<div class="meaning-pos">${escapeHtml(meaning.pos)}${meaning.sub_pos ? ' · ' + escapeHtml(meaning.sub_pos) : ''}</div>`;
                    html += `<div class="meaning-def">${escapeHtml(meaning.definition)}</div>`;
                    if (meaning.example) html += `<div class="meaning-example">${escapeHtml(meaning.example)}</div>`;
                    if (meaning.source) html += `<div class="meaning-source">📚 ${escapeHtml(meaning.source)}</div>`;
                    if (meaning.links && meaning.links.length) {
                        html += `<div class="meaning-links">`;
                        for (const link of meaning.links) {
                            html += `<span class="meaning-link-tag" onclick="lookupWord('${escapeHtml(link)}')">${escapeHtml(link)}</span>`;
                        }
                        html += `</div>`;
                    }
                    html += `</div>`;
                }

                // Relations
                if (result.relations && result.relations.length) {
                    html += `<div class="relations-section">
                        <div class="relations-title">📎 Từ liên quan</div>
                        <div class="relation-tags">`;
                    for (const rel of result.relations) {
                        html += `<span class="relation-tag" onclick="lookupWord('${escapeHtml(rel.related_word)}')" title="${escapeHtml(rel.relation_type)}">${escapeHtml(rel.related_word)}</span>`;
                    }
                    html += `</div></div>`;
                }

                // Translations
                if (result.translations && result.translations.length) {
                    html += `<div class="relations-section" style="margin-top:12px;">
                        <div class="relations-title">🌐 Bản dịch (Bấm vào từ để tra nghĩa/nghe phát âm)</div>
                        <div class="relation-tags">`;
                    for (const tr of result.translations) {
                        html += `<span class="meaning-link-tag" onclick="lookupWord('${escapeHtml(tr.translation)}', '${escapeHtml(tr.lang_code)}')" style="cursor:pointer;" title="Bấm để tra từ này">${escapeHtml(tr.translation)} <small>(${escapeHtml(tr.lang_name || tr.lang_code)})</small></span>`;
                    }
                    html += `</div></div>`;
                }
            }

            container.innerHTML = html;
        }

        function lookupWord(word, lang = '') {
            document.getElementById('lookup-word').value = word;
            if (lang) {
                const langSelect = document.getElementById('lookup-lang');
                if (langSelect) langSelect.value = lang;
            }

            // Switch to lookup tab
            document.querySelector('[data-tab="lookup"]').click();
            doLookup();
        }

        // ═══════════════════════════════════════════
        // SUGGEST
        // ═══════════════════════════════════════════
        async function doSuggest() {
            const q = document.getElementById('suggest-q').value.trim();
            if (!q) {
                window.HoaNguDialog.notify('Vui lòng nhập tiền tố tìm kiếm!');
                return;
            }

            setLoading('suggest', true);
            const startTime = performance.now();

            const url = buildUrl(API_BASE + '/suggest', {
                q,
                limit: document.getElementById('suggest-limit').value,
            });

            try {
                const response = await fetch(url);
                const elapsed = (performance.now() - startTime).toFixed(0);
                const data = await response.json();
                const jsonStr = JSON.stringify(data);

                // Response panel
                const panel = document.getElementById('suggest-response');
                panel.style.display = 'block';
                showStatus('suggest', response.status);
                document.getElementById('suggest-time').textContent = `⏱ ${elapsed}ms`;
                document.getElementById('suggest-size').textContent = `📦 ${formatBytes(jsonStr.length)}`;

                const jsonEl = document.getElementById('suggest-json');
                jsonEl.innerHTML = `<button class="copy-btn" onclick="copyJson('suggest-json')">Copy</button>` + formatJson(data);

                // Visual result
                const container = document.getElementById('suggest-visual-result');
                const suggestions = data.suggestions || [];

                if (!suggestions.length) {
                    container.innerHTML = `<div class="empty-state"><div class="icon">📭</div><p>Không có gợi ý cho "${escapeHtml(q)}".</p></div>`;
                } else {
                    let html = `<div class="suggest-list">`;
                    for (const s of suggestions) {
                        html += `<div class="suggest-item" onclick="lookupWord('${escapeHtml(s)}')" title="Click để tra cứu">${escapeHtml(s)}</div>`;
                    }
                    html += `</div>`;
                    container.innerHTML = html;
                }

            } catch (err) {
                document.getElementById('suggest-visual-result').innerHTML = `
                    <div class="empty-state"><div class="icon">⚠️</div><p>Lỗi: ${escapeHtml(err.message)}</p></div>
                `;
            } finally {
                setLoading('suggest', false);
            }
        }

        // ═══════════════════════════════════════════
        // TTS
        // ═══════════════════════════════════════════
        let currentAudio = null;

        async function doTTS() {
            const word = document.getElementById('tts-word').value.trim();
            if (!word) {
                window.HoaNguDialog.notify('Vui lòng nhập văn bản cần phát âm!');
                return;
            }

            setLoading('tts', true);
            const startTime = performance.now();

            const url = buildUrl(API_BASE + '/tts', {
                word,
                lang: document.getElementById('tts-lang').value,
            });

            try {
                const response = await fetch(url);
                const elapsed = (performance.now() - startTime).toFixed(0);
                const contentType = response.headers.get('Content-Type') || '';

                const panel = document.getElementById('tts-response');
                panel.style.display = 'block';
                showStatus('tts', response.status);
                document.getElementById('tts-time').textContent = `⏱ ${elapsed}ms`;
                document.getElementById('tts-content-type').textContent = `📄 ${contentType}`;

                const container = document.getElementById('tts-visual-result');

                if (response.ok && contentType.includes('audio')) {
                    const blob = await response.blob();
                    const audioUrl = URL.createObjectURL(blob);

                    container.innerHTML = `
                        <div class="audio-player-card">
                            <div class="word-display">${escapeHtml(word)}</div>
                            <audio controls autoplay src="${audioUrl}" style="width:100%; max-width:400px; margin:0 auto; display:block;">
                                Trình duyệt không hỗ trợ audio.
                            </audio>
                        </div>
                    `;
                } else {
                    const data = await response.json().catch(() => ({}));
                    container.innerHTML = `
                        <div class="empty-state">
                            <div class="icon">🔇</div>
                            <p>Không thể tạo âm thanh</p>
                            <p class="audio-error">${escapeHtml(data.error || 'Lỗi không xác định')}</p>
                        </div>
                    `;
                }

            } catch (err) {
                document.getElementById('tts-visual-result').innerHTML = `
                    <div class="empty-state"><div class="icon">⚠️</div><p>Lỗi: ${escapeHtml(err.message)}</p></div>
                `;
            } finally {
                setLoading('tts', false);
            }
        }

        function playAudio(btn, url) {
            if (currentAudio) {
                currentAudio.pause();
                currentAudio = null;
                document.querySelectorAll('.btn-audio.playing').forEach(b => b.classList.remove('playing'));
            }

            btn.classList.add('playing');
            const audio = new Audio(url);
            currentAudio = audio;

            audio.addEventListener('ended', () => {
                btn.classList.remove('playing');
                currentAudio = null;
            });

            audio.addEventListener('error', () => {
                btn.classList.remove('playing');
                currentAudio = null;
            });

            audio.play().catch(() => {
                btn.classList.remove('playing');
            });
        }

        // ═══════════════════════════════════════════
        // Keyboard shortcuts
        // ═══════════════════════════════════════════
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                const active = document.querySelector('.tab-content.active');
                if (active.id === 'panel-lookup') doLookup();
                else if (active.id === 'panel-suggest') doSuggest();
                else if (active.id === 'panel-tts') doTTS();
            }
        });
    </script>
</body>
</html>
