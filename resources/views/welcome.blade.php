<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>بترو فليت | تسجيل الدخول وبوابة النظام - URCA</title>
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="/style.css">
  <style>
    body { font-family: Arial, 'Segoe UI', Tahoma, sans-serif; }
  </style>
</head>
<body class="bg-white text-neutral-900 min-h-screen flex flex-col selection:bg-[#0047AB] selection:text-white relative overflow-x-hidden">

  <!-- TOP HEADER (WHITE & CHARCOAL BLACK) -->
  <header class="border-b border-neutral-200 bg-white sticky top-0 z-30 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
      
      <!-- Logo & Brand -->
      <a href="/" class="flex items-center gap-3.5 group">
        <div class="w-11 h-11 rounded-xl bg-neutral-900 flex items-center justify-center text-white shadow-md group-hover:bg-[#0047AB] transition-colors duration-300">
          <i data-lucide="fuel" class="w-6 h-6 stroke-[2.2]"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <span class="font-black text-xl text-neutral-900 tracking-wide">بترو فليت</span>
            <span class="text-[#0047AB] text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200">URCA - عبدالهادي العدوي</span>
          </div>
          <p class="text-xs text-neutral-500 hidden sm:block">منظومة مراقبة وتموين أساطيل المركبات | محطة بترومين أجا</p>
        </div>
      </a>

      <!-- Quick Header Links -->
      <div class="flex items-center gap-2.5">
        <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-neutral-100 border border-neutral-200 text-neutral-800 text-xs font-semibold">
          <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
          <span>الخادم نشط (Port 8000)</span>
        </div>

        <a href="/presentation.html" target="_blank" class="px-3.5 py-2 rounded-xl bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold flex items-center gap-2 transition shadow-sm">
          <i data-lucide="presentation" class="w-4 h-4 text-amber-400"></i>
          <span class="hidden sm:inline">العرض التقديمي</span>
        </a>

        <a href="/docs.html" target="_blank" class="px-3.5 py-2 rounded-xl bg-white hover:bg-neutral-100 border border-neutral-300 text-neutral-800 text-xs font-bold flex items-center gap-2 transition">
          <i data-lucide="book-open" class="w-4 h-4 text-[#0047AB]"></i>
          <span class="hidden sm:inline">التوثيق الفني</span>
        </a>

        <a href="/dashboard" class="px-4 py-2 rounded-xl bg-[#0047AB] hover:bg-[#003380] text-white font-bold text-xs flex items-center gap-1.5 transition shadow-sm">
          <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
          <span>لوحة التحكم</span>
        </a>
      </div>

    </div>
  </header>

  <!-- MAIN CONTENT AREA -->
  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 flex flex-col justify-center">

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <!-- RIGHT COLUMN: LOGIN FORM & QUICK PERSONAS (7 COLS) -->
      <div class="lg:col-span-7 space-y-6">

        <!-- Login Card (White Surface + Crisp Border) -->
        <div class="bg-white border border-neutral-200 rounded-3xl p-6 sm:p-8 shadow-lg relative overflow-hidden">
          
          <div class="flex items-center justify-between pb-5 border-b border-neutral-200">
            <div>
              <h2 class="text-xl sm:text-2xl font-black text-neutral-900 flex items-center gap-2.5">
                <i data-lucide="log-in" class="w-6 h-6 text-[#0047AB]"></i>
                تسجيل الدخول للنظام
              </h2>
              <p class="text-xs sm:text-sm text-neutral-500 mt-1">أدخل بيانات حسابك أو اختر أحد الأدوار للاختبار السريع</p>
            </div>
            <span class="px-3 py-1 rounded-xl bg-neutral-900 text-white text-xs font-semibold hidden sm:inline-flex items-center gap-1.5">
              <i data-lucide="shield-check" class="w-3.5 h-3.5 text-amber-400"></i>
              Sanctum Secured
            </span>
          </div>

          <!-- Alert Box -->
          <div id="login-alert" class="hidden my-4 p-3.5 rounded-xl text-xs font-semibold flex items-center gap-2.5 border">
            <i id="alert-icon" data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
            <span id="alert-msg"></span>
          </div>

          <!-- Login Form -->
          <form id="login-form" class="mt-6 space-y-5" onsubmit="handleFormSubmit(event)">
            
            <!-- Username Input -->
            <div>
              <label for="username" class="block text-xs font-bold text-neutral-800 mb-2">اسم المستخدم / كود الحساب</label>
              <div class="relative">
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-neutral-400">
                  <i data-lucide="user" class="w-5 h-5"></i>
                </div>
                <input 
                  type="text" 
                  id="username" 
                  name="username" 
                  required 
                  placeholder="مثال: admin أو alnoor_admin" 
                  class="w-full bg-neutral-50 border border-neutral-300 rounded-xl pr-11 pl-4 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:bg-white focus:border-[#0047AB] focus:ring-1 focus:ring-[#0047AB] transition"
                >
              </div>
            </div>

            <!-- Password Input -->
            <div>
              <div class="flex items-center justify-between mb-2">
                <label for="password" class="block text-xs font-bold text-neutral-800">كلمة المرور</label>
                <span class="text-[11px] text-[#0047AB] font-mono font-semibold">تشفير Bcrypt آمن</span>
              </div>
              <div class="relative">
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-neutral-400">
                  <i data-lucide="lock" class="w-5 h-5"></i>
                </div>
                <input 
                  type="password" 
                  id="password" 
                  name="password" 
                  required 
                  placeholder="••••••••" 
                  class="w-full bg-neutral-50 border border-neutral-300 rounded-xl pr-11 pl-12 py-3 text-sm text-neutral-900 placeholder-neutral-400 focus:outline-none focus:bg-white focus:border-[#0047AB] focus:ring-1 focus:ring-[#0047AB] transition"
                >
                <button 
                  type="button" 
                  onclick="togglePasswordVisibility()" 
                  class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-neutral-500 hover:text-neutral-900 transition"
                  title="إظهار / إخفاء كلمة المرور"
                >
                  <i id="eye-icon" data-lucide="eye" class="w-5 h-5"></i>
                </button>
              </div>
            </div>

            <!-- Submit Button (Cobalt Blue) -->
            <button 
              type="submit" 
              id="submit-btn" 
              class="w-full py-3.5 px-6 rounded-xl bg-[#0047AB] hover:bg-[#003380] text-white font-extrabold text-sm sm:text-base active:scale-[0.99] transition duration-200 shadow-md flex items-center justify-center gap-2 cursor-pointer"
            >
              <i data-lucide="arrow-right" class="w-5 h-5 stroke-[2.5]"></i>
              <span id="btn-text">دخول إلى النظام</span>
              <svg id="btn-spinner" class="hidden animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
            </button>

          </form>

          <!-- ONE-CLICK DEMO PERSONAS SECTION -->
          <div class="mt-8 pt-6 border-t border-neutral-200">
            <div class="flex items-center justify-between mb-4">
              <span class="text-xs font-bold text-neutral-800 flex items-center gap-1.5">
                <i data-lucide="zap" class="w-4 h-4 text-amber-600"></i>
                أدوار المعاينة والتجربة السريعة (One-Click Demo Personas):
              </span>
              <span class="text-[11px] text-neutral-500">اختر دورك للدخول المباشر</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              
              <!-- Persona 1: Super Admin -->
              <div 
                onclick="quickLogin('admin', 'admin123', 'admin')"
                class="group bg-neutral-50 hover:bg-white border border-neutral-200 hover:border-neutral-900 rounded-2xl p-3.5 cursor-pointer transition-all duration-200 hover:shadow-md"
              >
                <div class="flex items-start justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-neutral-900 flex items-center justify-center text-white">
                      <i data-lucide="shield-alert" class="w-4 h-4 text-amber-400"></i>
                    </div>
                    <div>
                      <h4 class="text-xs font-bold text-neutral-900 group-hover:text-[#0047AB] transition">صاحب النظام (Super Admin)</h4>
                      <p class="text-[11px] text-neutral-500">إدارة مركزية كاملة والأسعار</p>
                    </div>
                  </div>
                  <span class="text-[10px] bg-white border border-neutral-200 px-2 py-0.5 rounded text-neutral-700 font-mono">admin</span>
                </div>
                <div class="mt-2.5 flex items-center justify-between pt-2 border-t border-neutral-200 text-[11px]">
                  <span class="text-neutral-500">كلمة المرور: admin123</span>
                  <span class="text-[#0047AB] font-bold group-hover:translate-x-1 transition flex items-center gap-1">
                    دخول فوري ←
                  </span>
                </div>
              </div>

              <!-- Persona 2: Company Admin (Al Noor - Prepaid) -->
              <div 
                onclick="quickLogin('alnoor_admin', 'password123', 'alnoor')"
                class="group bg-neutral-50 hover:bg-white border border-neutral-200 hover:border-[#0047AB] rounded-2xl p-3.5 cursor-pointer transition-all duration-200 hover:shadow-md"
              >
                <div class="flex items-start justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#0047AB] flex items-center justify-center text-white">
                      <i data-lucide="building-2" class="w-4 h-4"></i>
                    </div>
                    <div>
                      <h4 class="text-xs font-bold text-neutral-900 group-hover:text-[#0047AB] transition">شركة النور (مسبق الدفع)</h4>
                      <p class="text-[11px] text-neutral-500">رصيد 45,000 ج.م و 3 شاحنات</p>
                    </div>
                  </div>
                  <span class="text-[10px] bg-white border border-neutral-200 px-2 py-0.5 rounded text-neutral-700 font-mono">alnoor_admin</span>
                </div>
                <div class="mt-2.5 flex items-center justify-between pt-2 border-t border-neutral-200 text-[11px]">
                  <span class="text-neutral-500">كلمة المرور: password123</span>
                  <span class="text-[#0047AB] font-bold group-hover:translate-x-1 transition flex items-center gap-1">
                    دخول فوري ←
                  </span>
                </div>
              </div>

              <!-- Persona 3: Company Admin (Orascom - Postpaid) -->
              <div 
                onclick="quickLogin('orascom_admin', 'password123', 'orascom')"
                class="group bg-neutral-50 hover:bg-white border border-neutral-200 hover:border-amber-600 rounded-2xl p-3.5 cursor-pointer transition-all duration-200 hover:shadow-md"
              >
                <div class="flex items-start justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 border border-amber-300 flex items-center justify-center text-amber-800">
                      <i data-lucide="briefcase" class="w-4 h-4"></i>
                    </div>
                    <div>
                      <h4 class="text-xs font-bold text-neutral-900 group-hover:text-amber-700 transition">أوراسكوم (آجل الدفع)</h4>
                      <p class="text-[11px] text-neutral-500">حد ائتماني 150,000 ج.م</p>
                    </div>
                  </div>
                  <span class="text-[10px] bg-white border border-neutral-200 px-2 py-0.5 rounded text-neutral-700 font-mono">orascom_admin</span>
                </div>
                <div class="mt-2.5 flex items-center justify-between pt-2 border-t border-neutral-200 text-[11px]">
                  <span class="text-neutral-500">كلمة المرور: password123</span>
                  <span class="text-amber-700 font-bold group-hover:translate-x-1 transition flex items-center gap-1">
                    دخول فوري ←
                  </span>
                </div>
              </div>

              <!-- Persona 4: Attendant POS -->
              <div 
                onclick="quickLogin('attendant_tagamoa', 'station123', 'attendant')"
                class="group bg-neutral-50 hover:bg-white border border-neutral-200 hover:border-neutral-900 rounded-2xl p-3.5 cursor-pointer transition-all duration-200 hover:shadow-md"
              >
                <div class="flex items-start justify-between">
                  <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-neutral-800 flex items-center justify-center text-white">
                      <i data-lucide="smartphone" class="w-4 h-4"></i>
                    </div>
                    <div>
                      <h4 class="text-xs font-bold text-neutral-900 group-hover:text-[#0047AB] transition">عامل المحطة (POS Attendant)</h4>
                      <p class="text-[11px] text-neutral-500">محطة بترومين أجا ومسح NFC</p>
                    </div>
                  </div>
                  <span class="text-[10px] bg-white border border-neutral-200 px-2 py-0.5 rounded text-neutral-700 font-mono">attendant</span>
                </div>
                <div class="mt-2.5 flex items-center justify-between pt-2 border-t border-neutral-200 text-[11px]">
                  <span class="text-neutral-500">كلمة المرور: station123</span>
                  <span class="text-[#0047AB] font-bold group-hover:translate-x-1 transition flex items-center gap-1">
                    دخول فوري ←
                  </span>
                </div>
              </div>

            </div>
          </div>

        </div>

      </div>

      <!-- LEFT COLUMN: DARK CHARCOAL HERO + WHITE FEATURE CARD (5 COLS) -->
      <div class="lg:col-span-5 space-y-6">

        <!-- Charcoal Black Accent Card -->
        <div class="bg-neutral-900 border border-neutral-800 rounded-3xl p-6 text-white shadow-xl">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-amber-300 text-xs font-bold mb-4">
            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
            <span>منصة الجيل القادم لتموين الأساطيل</span>
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight">
            مرحباً بك في منظومة <span class="text-sky-300">بترو فليت</span>
          </h1>
          <p class="text-neutral-300 text-xs sm:text-sm mt-3 leading-relaxed">
            حل سحابي متكامل يجمع بين الرقابة المشفرة بشرائح NFC المتقدمة، التحقق الجغرافي اللحظي لمنع التلاعب، والمعاملات المالية الفورية لضبط استهلاك الوقود بالجنيه المصري.
          </p>

          <div class="grid grid-cols-2 gap-3 mt-6">
            <div class="bg-neutral-950 border border-neutral-800 p-3.5 rounded-2xl">
              <div class="text-amber-400 font-black text-lg">4 أنماط</div>
              <div class="text-[11px] text-neutral-400 mt-0.5">تسعير لأنواع الوقود المختلفة</div>
            </div>
            <div class="bg-neutral-950 border border-neutral-800 p-3.5 rounded-2xl">
              <div class="text-sky-300 font-black text-lg">100% ACID</div>
              <div class="text-[11px] text-neutral-400 mt-0.5">منع الخصم المزدوج والتكرار</div>
            </div>
          </div>
        </div>

        <!-- System Architecture Highlights (White Surface) -->
        <div class="bg-white border border-neutral-200 rounded-3xl p-6 shadow-md space-y-4">
          <h3 class="text-sm font-bold text-neutral-900 flex items-center gap-2">
            <i data-lucide="layers" class="w-4 h-4 text-[#0047AB]"></i>
            الركائز التقنية والأمنية للنظام
          </h3>

          <div class="space-y-3">
            
            <div class="flex items-start gap-3 p-3 rounded-2xl bg-neutral-50 border border-neutral-200">
              <div class="w-8 h-8 rounded-xl bg-[#0047AB] text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                <i data-lucide="nfc" class="w-4 h-4"></i>
              </div>
              <div>
                <h4 class="text-xs font-bold text-neutral-900">تشفير NTAG424 DNA NFC</h4>
                <p class="text-[11px] text-neutral-600 mt-0.5">حماية ضد نسخ البطاقات وتثبيت الشريحة على زجاج السيارة</p>
              </div>
            </div>

            <div class="flex items-start gap-3 p-3 rounded-2xl bg-neutral-50 border border-neutral-200">
              <div class="w-8 h-8 rounded-xl bg-neutral-900 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                <i data-lucide="map-pin" class="w-4 h-4 text-amber-400"></i>
              </div>
              <div>
                <h4 class="text-xs font-bold text-neutral-900">التحقق الجغرافي (Geofencing)</h4>
                <p class="text-[11px] text-neutral-600 mt-0.5">حساب المسافة بين السيارة والمحطة ورصد أي محاولة تموين خارجية</p>
              </div>
            </div>

            <div class="flex items-start gap-3 p-3 rounded-2xl bg-neutral-50 border border-neutral-200">
              <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center flex-shrink-0 mt-0.5">
                <i data-lucide="lock" class="w-4 h-4"></i>
              </div>
              <div>
                <h4 class="text-xs font-bold text-neutral-900">قفل نوع الوقود الآلي</h4>
                <p class="text-[11px] text-neutral-600 mt-0.5">منع خلط الوقود بتحديد نوع الوقود المسموح آلياً من بيانات الشريحة</p>
              </div>
            </div>

          </div>

          <!-- Documentation & Presentation Quick Links -->
          <div class="pt-2 flex items-center gap-2">
            <a href="/docs.html" target="_blank" class="flex-1 py-2.5 px-3 rounded-xl bg-neutral-100 hover:bg-neutral-200 text-neutral-900 border border-neutral-200 text-xs font-bold flex items-center justify-center gap-1.5 transition">
              <i data-lucide="file-code" class="w-4 h-4 text-[#0047AB]"></i>
              <span>مستندات الـ API</span>
            </a>
            <a href="/presentation.html" target="_blank" class="flex-1 py-2.5 px-3 rounded-xl bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold flex items-center justify-center gap-1.5 transition">
              <i data-lucide="presentation" class="w-4 h-4 text-amber-400"></i>
              <span>عرض النظام للعميل</span>
            </a>
          </div>

        </div>

      </div>

    </div>

  </main>

  <!-- FOOTER -->
  <footer class="border-t border-neutral-200 bg-white py-5 text-center text-xs text-neutral-500">
    <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
      <div>
        منظومة <span class="text-neutral-900 font-bold">بترو فليت (PetroFleet)</span> | <span class="text-[#0047AB] font-bold">URCA - عبدالهادي العدوي</span> © 2026
      </div>
      <div class="flex items-center gap-4 text-[11px]">
        <span class="text-neutral-600">Laravel 12.x</span>
        <span>•</span>
        <span class="text-neutral-600">MySQL 8.x (ACID)</span>
        <span>•</span>
        <span class="text-neutral-600">Sanctum Token Auth</span>
      </div>
    </div>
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

      alertBox.classList.remove('hidden', 'bg-red-50', 'border-red-300', 'text-red-700', 'bg-emerald-50', 'border-emerald-300', 'text-emerald-700');

      if (isSuccess) {
        alertBox.classList.add('bg-emerald-50', 'border-emerald-300', 'text-emerald-800');
        alertIcon.setAttribute('data-lucide', 'check-circle-2');
      } else {
        alertBox.classList.add('bg-red-50', 'border-red-300', 'text-red-700');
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
        btnText.textContent = 'جاري التحقق والاتصال...';
        btnSpinner.classList.remove('hidden');
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
      } else {
        btnText.textContent = 'دخول إلى النظام';
        btnSpinner.classList.add('hidden');
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-80', 'cursor-not-allowed');
      }
    }

    async function executeLogin(username, password, personaKey = 'admin') {
      setLoading(true);
      try {
        const response = await fetch('/api/v1/auth/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({ username, password })
        });

        const data = await response.json();

        if (response.ok && data.success) {
          showAlert('تم تسجيل الدخول بنجاح! جاري تحويلك إلى لوحة التحكم...', true);
          localStorage.setItem('petrofleet_token', data.token);
          localStorage.setItem('petrofleet_user', JSON.stringify(data.user));
          localStorage.setItem('petrofleet_persona', personaKey);

          setTimeout(() => {
            window.location.href = '/dashboard';
          }, 500);
        } else {
          showAlert(data.message || 'بيانات تسجيل الدخول غير صحيحة، يرجى المحاولة مرة أخرى.');
        }
      } catch (err) {
        console.error('Login error:', err);
        showAlert('تعذر الاتصال بخادم النظام. تأكد من تشغيل السيرفر وحاول مجدداً.');
      } finally {
        setLoading(false);
      }
    }

    function handleFormSubmit(e) {
      e.preventDefault();
      const username = document.getElementById('username').value.trim();
      const password = document.getElementById('password').value;
      if (!username || !password) {
        showAlert('يرجى ملء جميع الحقول المطلوبة');
        return;
      }

      let personaKey = 'admin';
      if (username === 'alnoor_admin') personaKey = 'alnoor';
      else if (username === 'orascom_admin') personaKey = 'orascom';
      else if (username === 'attendant_tagamoa') personaKey = 'attendant';

      executeLogin(username, password, personaKey);
    }

    function quickLogin(username, password, personaKey) {
      document.getElementById('username').value = username;
      document.getElementById('password').value = password;
      executeLogin(username, password, personaKey);
    }
  </script>
</body>
</html>
