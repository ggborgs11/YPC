<?php
declare(strict_types=1);
$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) { http_response_code(500); exit('YPC Portal is not configured. Copy config.example.php to config.php and configure it.'); }
$config = require $configFile;
require_once __DIR__ . '/includes/identity.php';
ypc_start_session($config);

/*
 * YPC Portal
 * Update these URLs if Carpass or MIS Ticketing System are hosted on
 * different domains or subdomains.
 */
$carpassUrl = 'auth.php?action=launch&app=carpass';
$misUrl = 'auth.php?action=launch&app=mis';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#f3f8fd">
<title>YPC Portal | Yumex Philippines Corporation</title>
<style>
:root {
    --blue: #62a9e4;
    --blue-dark: #24699f;
    --navy: #17324d;
    --muted: #66788a;
    --line: #e2eaf2;
}
* { box-sizing: border-box; }
html { min-height: 100%; }
body {
    margin: 0;
    min-height: 100vh;
    padding: 36px 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: Arial, Helvetica, sans-serif;
    color: var(--navy);
    background: #f3f8fd;
    position: relative;
    overflow-x: hidden;
}
body::before {
    content: "";
    position: fixed;
    inset: 0;
    background: url('assets/yumex-logo.svg') center 48% / min(68vw, 720px) auto no-repeat;
    opacity: .055;
    pointer-events: none;
}
body::after {
    content: "";
    position: fixed;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,.55), rgba(232,243,253,.22));
    pointer-events: none;
}
.portal {
    width: min(100%, 980px);
    position: relative;
    z-index: 1;
}
.brand {
    text-align: center;
    margin-bottom: 34px;
}
.brand img {
    display: block;
    width: min(300px, 72%);
    height: auto;
    margin: 0 auto 18px;
}
.eyebrow {
    color: var(--blue-dark);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .2em;
    text-transform: uppercase;
    margin: 0 0 10px;
}
h1 {
    margin: 0;
    font-size: clamp(30px, 5vw, 46px);
    letter-spacing: -.035em;
    color: var(--navy);
}
.subtitle {
    margin: 12px auto 0;
    max-width: 560px;
    color: var(--muted);
    font-size: 16px;
    line-height: 1.6;
}
.apps {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}
.app-card {
    display: flex;
    flex-direction: column;
    min-height: 270px;
    padding: 30px;
    color: inherit;
    text-decoration: none;
    background: rgba(255,255,255,.94);
    border: 1px solid rgba(214,227,239,.95);
    border-radius: 20px;
    box-shadow: 0 14px 38px rgba(29,70,105,.08);
    transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.app-card:hover, .app-card:focus-visible {
    transform: translateY(-5px);
    border-color: #a9d2f1;
    box-shadow: 0 20px 44px rgba(29,70,105,.14);
    outline: none;
}
.app-icon {
    width: 58px;
    height: 58px;
    display: grid;
    place-items: center;
    border-radius: 16px;
    color: var(--blue-dark);
    background: #eaf5fd;
    margin-bottom: 24px;
}
.app-icon svg { width: 30px; height: 30px; }
.app-card h2 {
    margin: 0 0 10px;
    font-size: 23px;
    color: var(--navy);
}
.app-card p {
    margin: 0;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.65;
}
.open-app {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    margin-top: auto;
    padding-top: 25px;
    color: var(--blue-dark);
    font-size: 13px;
    font-weight: 700;
}
.open-app svg { width: 16px; height: 16px; transition: transform .2s ease; }
.app-card:hover .open-app svg { transform: translateX(4px); }
.footer {
    text-align: center;
    margin-top: 30px;
    color: #8797a7;
    font-size: 12px;
    letter-spacing: .025em;
}
@media (max-width: 640px) {
    body { padding: 30px 16px; align-items: flex-start; }
    .brand { margin: 12px 0 28px; }
    .apps { grid-template-columns: 1fr; gap: 15px; }
    .app-card { min-height: 230px; padding: 25px; }
    body::before { background-size: 105vw auto; }
}
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { transition: none !important; }
}
</style>
</head>
<body>
<main class="portal">
    <header class="brand">
        <img src="assets/yumex-logo.svg" alt="Yumex Philippines Corporation">
        <p class="eyebrow">Yumex Philippines Corporation</p>
        <h1>YPC Portal</h1>
        <p class="subtitle">Welcome. Sign in once to access Carpass and MIS Ticketing with your YPC account.</p>
        <p><?php if (!empty($_SESSION['ypc_user'])): ?><strong><?= htmlspecialchars($_SESSION['ypc_user']['full_name'], ENT_QUOTES, 'UTF-8') ?></strong> · <a href="auth.php?action=logout">Sign out</a><?php else: ?><a href="auth.php?action=login">Sign in to YPC</a><?php endif; ?></p>
    </header>

    <section class="apps" aria-label="Available systems">
        <a class="app-card" href="<?= htmlspecialchars($carpassUrl, ENT_QUOTES, 'UTF-8') ?>">
            <span class="app-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 13.5 5 8a2 2 0 0 1 1.9-1.4h10.2A2 2 0 0 1 19 8l2 5.5"/>
                    <path d="M3 13.5h18v5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z"/>
                    <path d="M3 16h3m12 0h3M7 20v1m10-1v1M7 13.5l1-3h8l1 3"/>
                </svg>
            </span>
            <h2>Carpass</h2>
            <p>Vehicle and transportation request management. Submit vehicle applications, track approvals, and manage vehicle dispatch.</p>
            <span class="open-app">Open Carpass
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </span>
        </a>

        <a class="app-card" href="<?= htmlspecialchars($misUrl, ENT_QUOTES, 'UTF-8') ?>">
            <span class="app-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 3.5h10l4 4v13H5z"/>
                    <path d="M15 3.5v4h4M8 12h8M8 16h8M8 8.5h3"/>
                    <path d="m15.5 18 1.5 1.5 3-3"/>
                </svg>
            </span>
            <h2>MIS Ticketing System</h2>
            <p>IT support and service request management. Create tickets, follow approval progress, and monitor issue resolution.</p>
            <span class="open-app">Open MIS Ticketing
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </span>
        </a>
    </section>

    <footer class="footer">
        &copy; <?= date('Y') ?> Yumex Philippines Corporation. All rights reserved.
    </footer>
</main>
</body>
</html>
