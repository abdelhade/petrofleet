<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>تسجيل الدخول | PETRO FLEET</title>
  <link rel="icon" href="/favicon.ico">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    :root {
      --ink: #111827;
      --cobalt: #0047AB;
      --line: #e5e7eb;
      --muted: #6b7280;
      --soft: #f8fafc;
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
      background: #ffffff;
      color: var(--ink);
      font-family: Arial, "Segoe UI", Tahoma, sans-serif;
    }

    .hidden { display: none !important; }

    .topbar {
      width: min(920px, 100%);
      margin: 0 auto;
      padding: 1.35rem 1.25rem 0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }

    .download-icon {
      width: 48px;
      height: 48px;
      border-radius: 14px;
      background: var(--ink);
      color: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      box-shadow: 0 10px 22px rgba(17, 24, 39, 0.14);
      transition: background 0.2s ease, transform 0.2s ease;
    }

    .download-icon:hover {
      background: var(--cobalt);
      transform: translateY(-1px);
    }

    .download-icon svg {
      width: 22px;
      height: 22px;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      color: var(--muted);
      text-decoration: none;
      font-size: 0.86rem;
      font-weight: 700;
      transition: color 0.2s ease;
    }

    .back-link:hover { color: var(--ink); }

    .back-link svg {
      width: 16px;
      height: 16px;
    }

    .shell {
      flex: 1;
      width: min(440px, calc(100% - 2rem));
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 1.5rem 0 2rem;
    }

    .brand {
      direction: ltr;
      display: flex;
      justify-content: center;
      align-items: baseline;
      gap: 0.32em;
      margin: 0 0 1.6rem;
      line-height: 1;
      user-select: none;
    }

    .brand span {
      font-size: clamp(1.7rem, 6vw, 2.35rem);
      font-weight: 900;
      letter-spacing: -0.04em;
    }

    .brand .fleet { color: var(--cobalt); }

    .card {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 28px;
      padding: 1.7rem 1.4rem 1.5rem;
      box-shadow: 0 18px 40px rgba(17, 24, 39, 0.06);
    }

    h1 {
      margin: 0;
      font-size: 1.45rem;
      font-weight: 900;
    }

    .lead {
      margin: 0.4rem 0 1.35rem;
      color: var(--muted);
      font-size: 0.9rem;
    }

    #login-alert {
      margin-bottom: 1rem;
      padding: 0.8rem 0.9rem;
      border-radius: 14px;
      font-size: 0.82rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      border: 1px solid transparent;
    }

    #login-alert svg {
      width: 16px;
      height: 16px;
      flex-shrink: 0;
    }

    .bg-red-50 { background: #fef2f2; }
    .border-red-200 { border-color: #fecaca; }
    .text-red-700 { color: #b91c1c; }
    .bg-emerald-50 { background: #ecfdf5; }
    .border-emerald-200 { border-color: #a7f3d0; }
    .text-emerald-800 { color: #065f46; }

    form {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    label {
      display: block;
      margin-bottom: 0.45rem;
      font-size: 0.82rem;
      font-weight: 800;
      color: #374151;
    }

    input {
      width: 100%;
      border: 1px solid var(--line);
      background: var(--soft);
      border-radius: 14px;
      padding: 0.95rem 1rem;
      font-size: 0.95rem;
      color: var(--ink);
      outline: none;
      transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
    }

    input::placeholder { color: #9ca3af; }

    input:focus {
      background: #fff;
      border-color: var(--cobalt);
      box-shadow: 0 0 0 4px rgba(0, 71, 171, 0.12);
    }

    .password-wrap { position: relative; }

    .password-wrap input { padding-left: 2.8rem; }

    .eye-btn {
      position: absolute;
      inset-block: 0;
      left: 0;
      width: 2.8rem;
      border: 0;
      background: transparent;
      color: #9ca3af;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }

    .eye-btn:hover { color: var(--ink); }

    .eye-btn svg {
      width: 18px;
      height: 18px;
    }

    #submit-btn {
      margin-top: 0.35rem;
      width: 100%;
      border: 0;
      border-radius: 16px;
      background: var(--cobalt);
      color: #fff;
      font-size: 1rem;
      font-weight: 800;
      padding: 0.98rem 1rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      cursor: pointer;
      box-shadow: 0 14px 28px rgba(0, 71, 171, 0.18);
      transition: background 0.2s ease, transform 0.2s ease;
    }

    #submit-btn:hover:not(:disabled) {
      background: var(--ink);
      transform: translateY(-1px);
    }

    #submit-btn:disabled {
      opacity: 0.75;
      cursor: wait;
    }

    #submit-btn:focus-visible,
    .download-icon:focus-visible,
    .back-link:focus-visible,
    .eye-btn:focus-visible {
      outline: 2px solid var(--cobalt);
      outline-offset: 3px;
    }

    footer {
      padding: 0 1rem 1.2rem;
      text-align: center;
      color: #9ca3af;
      font-size: 0.75rem;
    }

    .animate-spin {
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    @media (min-width: 640px) {
      .card { padding: 2rem 1.8rem 1.7rem; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <a href="{{ route('download.worker-app') }}"
      class="download-icon"
      download="petrofleet-worker.apk"
      aria-label="تحميل التطبيق"
      title="تحميل التطبيق">
      <i data-lucide="download"></i>
    </a>
    <a href="/" class="back-link">
      <i data-lucide="arrow-right"></i>
      <span>رجوع</span>
    </a>
  </header>

  <main class="shell">
    <p class="brand" aria-label="PETRO FLEET">
      <span>PETRO</span>
      <span class="fleet">FLEET</span>
    </p>

    <section class="card">
      <h1>تسجيل الدخول</h1>
      <p class="lead">أدخل بيانات حسابك للمتابعة</p>

      <div id="login-alert" class="hidden" role="alert" aria-live="polite">
        <i id="alert-icon" data-lucide="alert-circle"></i>
        <span id="alert-msg"></span>
      </div>

      <form id="login-form" onsubmit="handleFormSubmit(event)">
        <div>
          <label for="username">اسم المستخدم</label>
          <input type="text" id="username" name="username" required autocomplete="username" placeholder="اسم المستخدم">
        </div>

        <div>
          <label for="password">كلمة المرور</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="كلمة المرور">
            <button type="button" class="eye-btn" onclick="togglePasswordVisibility()" aria-label="إظهار كلمة المرور">
              <i id="eye-icon" data-lucide="eye"></i>
            </button>
          </div>
        </div>

        <div id="mfa-code-container" class="hidden">
          <label for="mfa-code">رمز المصادقة الثنائية</label>
          <input type="text" id="mfa-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="000000">
        </div>

        <button type="submit" id="submit-btn">
          <span id="btn-text">تسجيل الدخول</span>
          <svg id="btn-spinner" class="hidden animate-spin" width="16" height="16" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"></circle>
            <path fill="currentColor" opacity="0.75" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
        </button>
      </form>
    </section>
  </main>

  <footer>URCA · محطة بترومين أجا</footer>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
    });

    function togglePasswordVisibility() {
      const passInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eye-icon');
      const eyeBtn = document.querySelector('.eye-btn');
      if (passInput.type === 'password') {
        passInput.type = 'text';
        eyeIcon.setAttribute('data-lucide', 'eye-off');
        eyeBtn.setAttribute('aria-label', 'إخفاء كلمة المرور');
      } else {
        passInput.type = 'password';
        eyeIcon.setAttribute('data-lucide', 'eye');
        eyeBtn.setAttribute('aria-label', 'إظهار كلمة المرور');
      }
      if (window.lucide) window.lucide.createIcons();
    }

    function showAlert(msg, isSuccess = false) {
      const alertBox = document.getElementById('login-alert');
      const alertMsg = document.getElementById('alert-msg');
      const alertIcon = document.getElementById('alert-icon');

      alertBox.classList.remove('hidden', 'bg-red-50', 'border-red-200', 'text-red-700', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
      if (isSuccess) {
        alertBox.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
        alertIcon.setAttribute('data-lucide', 'check-circle-2');
      } else {
        alertBox.classList.add('bg-red-50', 'border-red-200', 'text-red-700');
        alertIcon.setAttribute('data-lucide', 'alert-circle');
      }
      alertMsg.textContent = msg;
      if (window.lucide) window.lucide.createIcons();
    }

    function setLoading(isLoading) {
      const btnText = document.getElementById('btn-text');
      const btnSpinner = document.getElementById('btn-spinner');
      const submitBtn = document.getElementById('submit-btn');
      if (isLoading) {
        btnText.textContent = 'جاري الدخول...';
        btnSpinner.classList.remove('hidden');
        submitBtn.disabled = true;
      } else {
        btnText.textContent = 'تسجيل الدخول';
        btnSpinner.classList.add('hidden');
        submitBtn.disabled = false;
      }
    }

    async function executeLogin(username, password) {
      setLoading(true);
      try {
        const response = await fetch('/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
          },
          body: JSON.stringify({
            username,
            password,
            mfa_code: document.getElementById('mfa-code').value
          })
        });
        const data = await response.json();
        if (response.ok && data.success) {
          showAlert('تم تسجيل الدخول بنجاح', true);
          localStorage.setItem('petrofleet_token', data.token);
          localStorage.setItem('petrofleet_user', JSON.stringify(data.user));
          localStorage.removeItem('petrofleet_persona');
          if (['attendant', 'worker'].includes(data.user?.role)) {
            window.location.href = '/worker/app';
          } else if (data.user?.role === 'super_admin' || (data.user?.roles || []).includes('super_admin')) {
            window.location.href = '/admin';
          } else {
            window.location.href = '/dashboard';
          }
        } else {
          if (data.code === 'MFA_REQUIRED') {
            const mfaContainer = document.getElementById('mfa-code-container');
            mfaContainer.classList.remove('hidden');
            document.getElementById('mfa-code').focus();
          }
          const loginMessage = String(data.message || '');
          showAlert(/SQLSTATE|Integrity constraint|Duplicate entry/i.test(loginMessage)
            ? 'تعذر تسجيل الدخول الآن. حاول مرة أخرى.'
            : (loginMessage || 'بيانات الدخول غير صحيحة'));
        }
      } catch (err) {
        showAlert('تعذر إكمال تسجيل الدخول، يرجى المحاولة مرة أخرى');
      } finally {
        setLoading(false);
      }
    }

    function handleFormSubmit(e) {
      e.preventDefault();
      const username = document.getElementById('username').value.trim();
      const password = document.getElementById('password').value;
      executeLogin(username, password);
    }
  </script>
</body>
</html>
