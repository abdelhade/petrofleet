<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>تسجيل الدخول | PETROFLEET</title>
  @vite('resources/css/app.css')
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="bg-neutral-50 text-neutral-900 min-h-screen flex flex-col justify-between p-4 sm:p-6 selection:bg-[#0047AB] selection:text-white">

  <!-- Minimal Top Bar -->
  <div class="w-full max-w-md mx-auto flex items-center justify-between pt-2">
    <a href="/" class="flex items-center gap-2 text-neutral-900 hover:text-[#0047AB] transition">
      <div class="w-8 h-8 rounded-lg bg-neutral-900 text-white flex items-center justify-center">
        <i data-lucide="fuel" class="w-4 h-4"></i>
      </div>
      <span class="font-black text-base tracking-tight">PETROFLEET</span>
    </a>
    <a href="/" class="text-xs font-bold text-neutral-500 hover:text-neutral-900 flex items-center gap-1 transition">
      <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
      <span>رجوع</span>
    </a>
  </div>

  <!-- Focused Login Card -->
  <main class="w-full max-w-md mx-auto my-auto py-8">
    <div class="bg-white border border-neutral-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
      
      <div>
        <h1 class="text-xl font-black text-neutral-900">تسجيل الدخول</h1>
        <p class="text-xs text-neutral-500 mt-1">أدخل بيانات حسابك للمتابعة</p>
      </div>

      <!-- Alert Box -->
      <div id="login-alert" class="hidden p-3 rounded-xl text-xs font-bold flex items-center gap-2 border">
        <i id="alert-icon" data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
        <span id="alert-msg"></span>
      </div>

      <!-- Form -->
      <form id="login-form" class="space-y-4" onsubmit="handleFormSubmit(event)">
        <div>
          <label for="username" class="block text-xs font-bold text-neutral-700 mb-1.5">اسم المستخدم</label>
          <input type="text" id="username" required placeholder="username"
            class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-4 py-3 text-sm text-neutral-900 focus:outline-none focus:bg-white focus:border-[#0047AB] transition">
        </div>

        <div>
          <label for="password" class="block text-xs font-bold text-neutral-700 mb-1.5">كلمة المرور</label>
          <div class="relative">
            <input type="password" id="password" required placeholder="••••••••"
              class="w-full bg-neutral-50 border border-neutral-200 rounded-xl pl-10 pr-4 py-3 text-sm text-neutral-900 focus:outline-none focus:bg-white focus:border-[#0047AB] transition">
            <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-neutral-400 hover:text-neutral-900">
              <i id="eye-icon" data-lucide="eye" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <div id="mfa-code-container" class="hidden">
          <label for="mfa-code" class="block text-xs font-bold text-neutral-700 mb-1.5">رمز المصادقة الثنائية</label>
          <input type="text" id="mfa-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}"
            class="w-full bg-neutral-50 border border-neutral-200 rounded-xl px-4 py-3 text-sm text-neutral-900 focus:outline-none focus:bg-white focus:border-[#0047AB] transition">
        </div>

        <button type="submit" id="submit-btn"
          class="w-full py-3.5 rounded-xl bg-[#0047AB] hover:bg-neutral-900 text-white font-bold text-sm transition flex items-center justify-center gap-2">
          <span id="btn-text">دخول</span>
          <svg id="btn-spinner" class="hidden animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
        </button>
      </form>

      @if(app()->environment('local', 'testing'))
      <div class="pt-4 border-t border-neutral-100 space-y-2.5">
        <span class="text-[11px] font-bold text-neutral-400 block">دخول سريع للتجربة:</span>
        <div class="grid grid-cols-2 gap-2 text-xs">
          <button type="button" onclick="quickLogin('admin', 'admin123')" class="py-2 px-3 rounded-xl bg-neutral-50 hover:bg-neutral-900 hover:text-white border border-neutral-200 font-bold text-neutral-800 transition">
            صاحب النظام
          </button>
          <button type="button" onclick="quickLogin('alnoor_admin', 'password123')" class="py-2 px-3 rounded-xl bg-neutral-50 hover:bg-[#0047AB] hover:text-white border border-neutral-200 font-bold text-neutral-800 transition">
            شركة النور
          </button>
          <button type="button" onclick="quickLogin('orascom_admin', 'password123')" class="py-2 px-3 rounded-xl bg-neutral-50 hover:bg-amber-600 hover:text-white border border-neutral-200 font-bold text-neutral-800 transition">
            أوراسكوم (آجل)
          </button>
          <button type="button" onclick="quickLogin('attendant_tagamoa', 'station123')" class="py-2 px-3 rounded-xl bg-neutral-50 hover:bg-neutral-900 hover:text-white border border-neutral-200 font-bold text-neutral-800 transition">
            عامل المحطة (POS)
          </button>
        </div>
        @endif
      </div>

    </div>
  </main>

  <footer class="text-center text-[11px] text-neutral-400 pb-2">
    URCA - م. عبدالهادي العدوي • محطة بترومين أجا
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
    });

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
        btnText.textContent = 'دخول';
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
          } else {
            window.location.href = '/dashboard';
          }
        } else {
          if (data.code === 'MFA_REQUIRED') {
            const mfaContainer = document.getElementById('mfa-code-container');
            mfaContainer.classList.remove('hidden');
            document.getElementById('mfa-code').focus();
          }
          showAlert(data.message || 'بيانات الدخول غير صحيحة');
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

    function quickLogin(username, password) {
      document.getElementById('username').value = username;
      document.getElementById('password').value = password;
      executeLogin(username, password);
    }
  </script>
</body>
</html>
