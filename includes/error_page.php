<?php

if (!function_exists('goguide_render_error_page')) {
    function goguide_render_error_page(array $config): void
    {
        $statusCode = (string)($config['status_code'] ?? 'Error');
        $headline = (string)($config['headline'] ?? 'Something went wrong');
        $message = (string)($config['message'] ?? 'The page could not be loaded.');
        $accent = (string)($config['accent'] ?? '#ec5f1e');
        $eyebrow = (string)($config['eyebrow'] ?? 'Go Guide');
        $secondary = (string)($config['secondary'] ?? 'Try going back or head to routes.');
        $showHome = array_key_exists('show_home', $config) ? (bool)$config['show_home'] : true;
        $showBack = array_key_exists('show_back', $config) ? (bool)$config['show_back'] : true;
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($statusCode . ' ' . $headline, ENT_QUOTES); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --accent: <?php echo htmlspecialchars($accent, ENT_QUOTES); ?>;
      --ink: #101113;
      --muted: #6e727a;
      --surface: rgba(255,255,255,0.84);
      --line: rgba(16,17,19,0.08);
      --shadow: 0 24px 60px rgba(16,17,19,0.14);
    }
    * { box-sizing: border-box; }
    html, body { min-height: 100%; }
    body {
      margin: 0;
      font-family: "Space Grotesk", system-ui, sans-serif;
      color: var(--ink);
      background:
        radial-gradient(circle at top left, rgba(236,95,30,0.18), transparent 32%),
        radial-gradient(circle at top right, rgba(255,205,160,0.45), transparent 28%),
        linear-gradient(180deg, #f6f1eb 0%, #f3f4f7 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px;
    }
    .shell {
      width: min(100%, 980px);
      display: grid;
      grid-template-columns: 1.1fr 0.9fr;
      gap: 22px;
      align-items: stretch;
    }
    .panel, .art {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 30px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(14px);
    }
    .panel {
      padding: 34px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 560px;
    }
    .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
    }
    .dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: var(--accent);
      box-shadow: 0 0 0 6px rgba(236,95,30,0.14);
    }
    .code {
      margin-top: 28px;
      font-size: clamp(76px, 12vw, 148px);
      line-height: 0.95;
      font-weight: 700;
      letter-spacing: -0.06em;
    }
    .headline {
      margin: 18px 0 10px;
      font-size: clamp(30px, 5vw, 56px);
      line-height: 0.96;
      letter-spacing: -0.05em;
      max-width: 12ch;
    }
    .message {
      max-width: 40ch;
      font-size: 17px;
      line-height: 1.6;
      color: var(--muted);
    }
    .secondary {
      margin-top: 14px;
      font-size: 14px;
      color: var(--muted);
    }
    .actions {
      margin-top: 28px;
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }
    .btn {
      appearance: none;
      border: none;
      border-radius: 999px;
      padding: 15px 18px;
      font: inherit;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      transition: transform 140ms ease, box-shadow 140ms ease, background 140ms ease;
    }
    .btn:hover { transform: translateY(-1px); }
    .btn-primary {
      background: var(--accent);
      color: #fff;
      box-shadow: 0 12px 30px rgba(236,95,30,0.24);
    }
    .btn-secondary {
      background: rgba(16,17,19,0.05);
      color: var(--ink);
    }
    .art {
      padding: 24px;
      position: relative;
      overflow: hidden;
      min-height: 560px;
      background:
        radial-gradient(circle at 20% 20%, rgba(236,95,30,0.18), transparent 25%),
        linear-gradient(180deg, rgba(255,255,255,0.96), rgba(255,255,255,0.82));
    }
    .card-stack {
      position: absolute;
      inset: 24px;
      border-radius: 26px;
      overflow: hidden;
      border: 1px solid rgba(16,17,19,0.06);
      background: linear-gradient(180deg, #f8efe6 0%, #ffffff 48%);
    }
    .terrain {
      position: absolute;
      inset: 0;
      opacity: 0.9;
      background:
        radial-gradient(ellipse at 18% 18%, rgba(126,170,108,0.45), transparent 28%),
        radial-gradient(ellipse at 72% 22%, rgba(190,214,170,0.7), transparent 22%),
        radial-gradient(ellipse at 55% 48%, rgba(133,178,118,0.5), transparent 26%),
        linear-gradient(180deg, #e9f0df 0%, #dde7d6 100%);
    }
    .route-line {
      position: absolute;
      inset: 14% 8% auto 10%;
      height: 52%;
    }
    .route-line svg {
      width: 100%;
      height: 100%;
      overflow: visible;
    }
    @media (max-width: 860px) {
      .shell { grid-template-columns: 1fr; }
      .panel, .art { min-height: auto; }
      .art {
        min-height: 220px;
        max-height: 220px;
        order: -1;
      }
      .panel { padding: 26px; }
      .card-stack { inset: 14px; border-radius: 22px; }
      .route-line { inset: 16% 10% auto 12%; height: 46%; }
    }
  </style>
</head>
<body>
  <main class="shell">
    <section class="panel">
      <div>
        <div class="eyebrow">
          <span class="dot"></span>
          <span><?php echo htmlspecialchars($eyebrow, ENT_QUOTES); ?></span>
        </div>
        <div class="code"><?php echo htmlspecialchars($statusCode, ENT_QUOTES); ?></div>
        <h1 class="headline"><?php echo htmlspecialchars($headline, ENT_QUOTES); ?></h1>
        <p class="message"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></p>
        <p class="secondary"><?php echo htmlspecialchars($secondary, ENT_QUOTES); ?></p>
        <div class="actions">
          <?php if ($showHome): ?>
            <a class="btn btn-primary" href="/home.php">Go To Routes</a>
          <?php endif; ?>
          <?php if ($showBack): ?>
            <button class="btn btn-secondary" type="button" onclick="window.history.back()">Go Back</button>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <aside class="art" aria-hidden="true">
      <div class="card-stack">
        <div class="terrain"></div>
        <div class="route-line">
          <svg viewBox="0 0 360 280" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M37 149C87 129 93 76 139 78C184 81 192 158 242 160C289 162 291 96 328 85" stroke="rgba(236,95,30,0.18)" stroke-width="24" stroke-linecap="round"/>
            <path d="M37 149C87 129 93 76 139 78C184 81 192 158 242 160C289 162 291 96 328 85" stroke="#2f76f6" stroke-width="8" stroke-linecap="round"/>
            <circle cx="37" cy="149" r="9" fill="#ec5f1e" stroke="white" stroke-width="5"/>
            <circle cx="328" cy="85" r="9" fill="#34a853" stroke="white" stroke-width="5"/>
          </svg>
        </div>
      </div>
    </aside>
  </main>
</body>
</html>
        <?php
    }
}
