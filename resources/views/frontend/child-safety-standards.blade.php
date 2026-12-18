@php
    $brandLogoUrl = asset('assets/images/branding/logo.svg');
    try {
        $brandLogoUrl = \App\Models\AppSetting::getBrandLogoUrl();
    } catch (\Throwable $e) {}
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="index, follow">
    <title>Child Safety Standards - chinchins.live</title>
    <meta name="description" content="Child Safety Standards and zero-tolerance CSAE/CSAM policy for chinchins.live (com.chinchins.chinchins_live), developed by BD IT POINT.">
    <link rel="icon" href="{{ $brandLogoUrl }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --accent: #2563eb;
            --accent-soft: #eff6ff;
            --accent-border: #bfdbfe;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-page);
            color: var(--text-primary);
            line-height: 1.7;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .site-header {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            padding: 16px 24px;
        }

        .header-inner {
            max-width: 860px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-primary);
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .brand-link img {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 8px;
        }

        .badge-public {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--accent);
            background: var(--accent-soft);
            border: 1px solid var(--accent-border);
            padding: 4px 12px;
            border-radius: 999px;
        }

        main {
            flex: 1;
            padding: 40px 20px 56px;
        }

        .policy-card {
            max-width: 860px;
            margin: 0 auto;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 40px 44px;
            box-shadow: 0 10px 30px -12px rgba(15, 23, 42, 0.08);
        }

        h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.25;
            margin-bottom: 18px;
        }

        .intro {
            font-size: 1.02rem;
            color: var(--text-secondary);
            margin-bottom: 28px;
            padding-bottom: 24px;
            border-bottom: 1px solid var(--border-color);
        }

        .policy-section {
            margin-bottom: 26px;
        }

        .policy-section h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 1.22rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .policy-section p {
            color: var(--text-secondary);
            font-size: 0.98rem;
        }

        .contact-box {
            margin-top: 12px;
            padding: 18px 20px;
            background: var(--accent-soft);
            border: 1px solid var(--accent-border);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 0.96rem;
        }

        .contact-box p {
            color: var(--text-primary);
            margin-bottom: 6px;
        }

        .contact-box p:last-child {
            margin-bottom: 0;
        }

        .contact-box a {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }

        .contact-box a:hover {
            text-decoration: underline;
        }

        .last-updated {
            margin-top: 32px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        .site-footer {
            background: var(--bg-card);
            border-top: 1px solid var(--border-color);
            padding: 20px 24px;
            font-size: 0.86rem;
            color: var(--text-muted);
        }

        .footer-inner {
            max-width: 860px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .footer-links {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
        }

        .footer-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
        }

        .footer-links a:hover {
            color: var(--accent);
            text-decoration: underline;
        }

        @media (max-width: 640px) {
            .policy-card {
                padding: 26px 20px;
            }

            h1 {
                font-size: 1.55rem;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a href="{{ url('/') }}" class="brand-link">
                <img src="{{ $brandLogoUrl }}" alt="chinchins.live" onerror="this.style.display='none';">
                <span>chinchins.live</span>
            </a>
            <span class="badge-public">Safety &amp; Compliance</span>
        </div>
    </header>

    <main>
        <article class="policy-card">
            <h1>Child Safety Standards - chinchins.live</h1>

            <p class="intro">
                At chinchins.live (developed by BD IT POINT), we are committed to maintaining a safe environment for all users. We have a zero-tolerance policy regarding Child Sexual Abuse and Exploitation (CSAE) and Child Sexual Abuse Material (CSAM).
            </p>

            <section class="policy-section">
                <h2>1. Prohibition of CSAE and CSAM</h2>
                <p>
                    chinchins.live strictly prohibits any content, behavior, or interaction that involves, promotes, or facilitates Child Sexual Abuse and Exploitation (CSAE) or Child Sexual Abuse Material (CSAM). This includes grooming, sextortion, trafficking, or any form of sexualization of minors on our platform, including in live streams, voice chat rooms, 1-on-1 video calls, and direct messages.
                </p>
            </section>

            <section class="policy-section">
                <h2>2. In-App Reporting &amp; User Feedback</h2>
                <p>
                    Users can report any suspicious activity, inappropriate behavior, or suspected CSAE/CSAM directly inside the chinchins.live app using the built-in Report button available on user profiles, live rooms, and chat screens. Reports are reviewed promptly by our moderation team.
                </p>
            </section>

            <section class="policy-section">
                <h2>3. Handling CSAM &amp; Legal Compliance</h2>
                <p>
                    chinchins.live complies with all applicable child safety laws and regulations. Any confirmed CSAM or CSAE content will be immediately removed, the offending user accounts will be permanently banned, and we will report the incident to the relevant regional and national authorities (including NCMEC, where applicable).
                </p>
            </section>

            <section class="policy-section">
                <h2>4. Child Safety Point of Contact</h2>
                <p>
                    If you have any questions, concerns, or wish to report a child safety issue related to chinchins.live, please contact our dedicated Child Safety Point of Contact:
                </p>
                <div class="contact-box">
                    <p><strong>Email:</strong> <a href="mailto:nazmulhossain3691215@gmail.com">nazmulhossain3691215@gmail.com</a></p>
                    <p><strong>Developer:</strong> BD IT POINT</p>
                    <p><strong>App:</strong> chinchins.live (com.chinchins.chinchins_live)</p>
                </div>
            </section>

            <p class="last-updated">Last Updated: December 2026</p>
        </article>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div>&copy; {{ date('Y') }} BD IT POINT &mdash; chinchins.live. All rights reserved.</div>
            <div class="footer-links">
                <a href="{{ route('child-safety-standards') }}">Child Safety Standards</a>
                <a href="mailto:nazmulhossain3691215@gmail.com">Contact Safety Team</a>
            </div>
        </div>
    </footer>
</body>
</html>
