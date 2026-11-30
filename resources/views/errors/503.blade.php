<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ request()->getHost() }}</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: #ffffff;
            color: #202124;
            font-family: 'Segoe UI', Tahoma, Roboto, -apple-system, BlinkMacSystemFont, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            padding: 80px 24px 40px;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background-color: #202124;
                color: #e8eaed;
            }
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            text-align: left;
        }

        @media (min-width: 768px) {
            .container {
                margin: 0 0 0 100px;
            }
        }

        .icon {
            display: inline-block;
            color: #5f6368;
            margin-bottom: 24px;
        }

        @media (prefers-color-scheme: dark) {
            .icon {
                color: #9aa0a6;
            }
        }

        h1 {
            font-size: 24px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 16px;
            line-height: 1.3;
        }

        @media (prefers-color-scheme: dark) {
            h1 {
                color: #e8eaed;
            }
        }

        p {
            font-size: 15px;
            color: #5f6368;
            line-height: 1.5;
            margin-bottom: 8px;
            word-break: break-word;
        }

        @media (prefers-color-scheme: dark) {
            p {
                color: #9aa0a6;
            }
        }

        .error-code {
            font-size: 12px;
            color: #5f6368;
            text-transform: uppercase;
            margin-bottom: 32px;
            letter-spacing: 0.3px;
        }

        @media (prefers-color-scheme: dark) {
            .error-code {
                color: #9aa0a6;
            }
        }

        .btn-reload {
            display: inline-block;
            background-color: #1a73e8;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 24px;
            cursor: pointer;
            outline: none;
            user-select: none;
            font-family: inherit;
            transition: background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .btn-reload:hover {
            background-color: #185abc;
            box-shadow: 0 1px 2px 0 rgba(60, 64, 67, 0.3), 0 1px 3px 1px rgba(60, 64, 67, 0.15);
        }

        .btn-reload:active {
            background-color: #174ea6;
        }

        @media (prefers-color-scheme: dark) {
            .btn-reload {
                background-color: #8ab4f8;
                color: #202124;
            }
            .btn-reload:hover {
                background-color: #93bbf9;
                box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.4);
            }
            .btn-reload:active {
                background-color: #a8c7fa;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Chrome Sad Page Icon (Pixel-Exact) -->
        <div class="icon">
            <svg width="33" height="42" viewBox="0 0 33 42" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <rect x="0" y="0" width="27" height="3"/>
                <rect x="0" y="3" width="3" height="36"/>
                <rect x="18" y="3" width="3" height="12"/>
                <rect x="27" y="3" width="3" height="3"/>
                <rect x="30" y="6" width="3" height="33"/>
                <rect x="9" y="9" width="3" height="6"/>
                <rect x="18" y="12" width="15" height="3"/>
                <rect x="12" y="27" width="10" height="3"/>
                <rect x="9" y="30" width="3" height="3"/>
                <rect x="22" y="30" width="3" height="3"/>
                <rect x="0" y="39" width="33" height="3"/>
            </svg>
        </div>

        <!-- Heading -->
        <h1>This page isn’t working</h1>

        <!-- Subtitle with dynamic host -->
        <p><strong>{{ request()->getHost() }}</strong> is currently unable to handle this request.</p>

        <!-- Error Code -->
        <div class="error-code">HTTP ERROR 503</div>

        <!-- Reload Button -->
        <button type="button" class="btn-reload" onclick="window.location.reload()">Reload</button>
    </div>
</body>
</html>

