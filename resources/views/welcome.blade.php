<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PETRO FLEET | بترو فليت</title>
  <link rel="icon" href="/favicon.ico">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    :root {
      --ink: #111827;
      --cobalt: #0047AB;
    }

    * { box-sizing: border-box; }

    html, body {
      margin: 0;
      min-height: 100%;
    }

    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      background: #ffffff;
      color: var(--ink);
      font-family: Arial, "Segoe UI", Tahoma, sans-serif;
      overflow: hidden;
    }

    .app-row {
      margin-top: 2.4rem;
      display: flex;
      align-items: flex-start;
      justify-content: center;
      gap: 1.15rem;
    }

    .app-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.55rem;
      min-width: 86px;
    }

    .app-icon {
      width: 72px;
      height: 72px;
      border-radius: 20px;
      background: var(--ink);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      box-shadow: 0 16px 32px rgba(17, 24, 39, 0.16);
      opacity: 0;
      transform: translateY(-18px) scale(0.82);
      animation: iconIn 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
      transition: background 0.2s ease, transform 0.2s ease;
    }

    .app-item:nth-child(1) .app-icon { animation-delay: 0.08s; }
    .app-item:nth-child(2) .app-icon { animation-delay: 0.16s; }
    .app-item:nth-child(3) .app-icon { animation-delay: 0.24s; }

    .app-icon.is-ready {
      animation: none;
      opacity: 1;
      transform: none;
    }

    .app-icon:hover {
      background: var(--cobalt);
    }

    .app-icon.is-ready:hover {
      transform: translateY(-2px);
    }

    .app-icon:focus-visible {
      outline: 2px solid var(--cobalt);
      outline-offset: 3px;
    }

    .app-icon svg {
      width: 32px;
      height: 32px;
      stroke-width: 2.1;
    }

    .app-label {
      color: #6b7280;
      font-size: 0.78rem;
      font-weight: 800;
      text-align: center;
      line-height: 1.35;
      opacity: 0;
      animation: iconIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .app-item:nth-child(1) .app-label { animation-delay: 0.22s; }
    .app-item:nth-child(2) .app-label { animation-delay: 0.30s; }
    .app-item:nth-child(3) .app-label { animation-delay: 0.38s; }

    .app-version {
      color: #9ca3af;
      font-size: 0.65rem;
      font-weight: 600;
      text-align: center;
      letter-spacing: 0.03em;
      opacity: 0;
      animation: iconIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .app-item:nth-child(1) .app-version { animation-delay: 0.28s; }
    .app-item:nth-child(2) .app-version { animation-delay: 0.36s; }
    .app-item:nth-child(3) .app-version { animation-delay: 0.44s; }

    .stage {
      flex: 1;
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 0 1.25rem 4.5rem;
      gap: 2.4rem;
    }

    .brand {
      direction: ltr;
      display: flex;
      align-items: baseline;
      justify-content: center;
      gap: 0.38em;
      user-select: none;
      line-height: 1;
    }

    .brand-word {
      display: flex;
    }

    .brand-letter {
      display: inline-block;
      font-size: clamp(2.35rem, 9.4vw, 7.4rem);
      font-weight: 900;
      letter-spacing: -0.04em;
      color: var(--ink);
      opacity: 0;
      transform: translateY(28px);
      animation: letterIn 0.72s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .brand-word.fleet .brand-letter {
      color: var(--cobalt);
    }

    .login-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 220px;
      padding: 0.95rem 2.4rem;
      border-radius: 16px;
      background: var(--cobalt);
      color: #fff;
      text-decoration: none;
      font-size: 1.05rem;
      font-weight: 800;
      box-shadow: 0 14px 28px rgba(0, 71, 171, 0.18);
      opacity: 0;
      transform: translateY(16px);
      animation: buttonIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) 1.55s forwards;
      transition: background 0.2s ease, transform 0.2s ease;
    }

    .login-btn:hover {
      background: var(--ink);
      transform: translateY(-1px);
    }

    .login-btn:focus-visible {
      outline: 2px solid var(--cobalt);
      outline-offset: 3px;
    }

    @keyframes iconIn {
      to {
        opacity: 1;
        transform: translateY(0) scale(1);
      }
    }

    @keyframes letterIn {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes buttonIn {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @media (max-width: 420px) {
      .app-row { gap: 0.7rem; }
      .app-item { min-width: 0; }
      .app-icon {
        width: 64px;
        height: 64px;
        border-radius: 18px;
      }
      .app-icon svg {
        width: 28px;
        height: 28px;
      }
      .app-label { font-size: 0.7rem; }
      .app-version { font-size: 0.6rem; }
    }

    @media (prefers-reduced-motion: reduce) {
      .app-icon,
      .app-label,
      .app-version,
      .brand-letter,
      .login-btn {
        animation: none;
        opacity: 1;
        transform: none;
      }

      .app-icon:hover {
        transform: translateY(-2px);
      }
    }
  </style>
</head>
<body>
  <nav class="app-row" aria-label="تحميل تطبيقات أندرويد">
    <div class="app-item">
      <a href="{{ route('download.all-app') }}"
        class="app-icon"
        style="background:#0047AB;"
        download="petrofleet-all.apk"
        aria-label="تحميل التطبيق الموحّد"
        title="تحميل التطبيق الموحّد (كل الصلاحيات)">
        <i data-lucide="download"></i>
      </a>
      <span class="app-label">التطبيق الموحّد</span>
      <span class="app-version">v1.3.0</span>
    </div>
    <div class="app-item">
      <a href="{{ route('download.manager-app') }}"
        class="app-icon"
        download="petrofleet-manager.apk"
        aria-label="تحميل تطبيق المدير"
        title="تحميل تطبيق المدير">
        <i data-lucide="download"></i>
      </a>
      <span class="app-label">تطبيق المدير</span>
      <span class="app-version">v1.3.0</span>
    </div>
    <div class="app-item">
      <a href="{{ route('download.worker-app') }}"
        class="app-icon"
        download="petrofleet-worker.apk"
        aria-label="تحميل تطبيق العامل"
        title="تحميل تطبيق العامل">
        <i data-lucide="download"></i>
      </a>
      <span class="app-label">تطبيق العامل</span>
      <span class="app-version">v1.3.0</span>
    </div>
    <div class="app-item">
      <a href="{{ route('download.company-app') }}"
        class="app-icon"
        download="petrofleet-company.apk"
        aria-label="تحميل تطبيق مدير الشركة"
        title="تحميل تطبيق مدير الشركة">
        <i data-lucide="download"></i>
      </a>
      <span class="app-label">تطبيق مدير الشركة</span>
      <span class="app-version">v1.3.0</span>
    </div>
  </nav>

  <main class="stage">
    <h1 class="brand" aria-label="PETRO FLEET">
      <span class="brand-word">
        <span class="brand-letter" style="animation-delay: 0.42s">P</span>
        <span class="brand-letter" style="animation-delay: 0.50s">E</span>
        <span class="brand-letter" style="animation-delay: 0.58s">T</span>
        <span class="brand-letter" style="animation-delay: 0.66s">R</span>
        <span class="brand-letter" style="animation-delay: 0.74s">O</span>
      </span>
      <span class="brand-word fleet">
        <span class="brand-letter" style="animation-delay: 0.88s">F</span>
        <span class="brand-letter" style="animation-delay: 0.96s">L</span>
        <span class="brand-letter" style="animation-delay: 1.04s">E</span>
        <span class="brand-letter" style="animation-delay: 1.12s">E</span>
        <span class="brand-letter" style="animation-delay: 1.20s">T</span>
      </span>
    </h1>

    <a href="/login" class="login-btn">تسجيل الدخول</a>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
      document.querySelectorAll('.app-icon').forEach((icon) => {
        icon.addEventListener('animationend', () => {
          icon.classList.add('is-ready');
        }, { once: true });
      });
    });
  </script>
</body>
</html>
