<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PETROFLEET | بترو فليت</title>
  @vite('resources/css/app.css')
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body {
      font-family: Arial, 'Segoe UI', Tahoma, sans-serif;
      background-color: #ffffff;
      color: #111827;
    }

    @keyframes fadeSlideUp {
      0% {
        opacity: 0;
        transform: translateY(24px);
      }
      100% {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes stepHighlight {
      0%, 100% {
        border-color: #e5e7eb;
        background-color: #ffffff;
        transform: translateY(0);
      }
      33% {
        border-color: #0047AB;
        background-color: #eff6ff;
        transform: translateY(-4px);
      }
    }

    .anim-up-1 { animation: fadeSlideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
    .anim-up-2 { animation: fadeSlideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) 0.15s forwards; opacity: 0; }
    .anim-up-3 { animation: fadeSlideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) 0.3s forwards; opacity: 0; }

    .step-cycle-1 { animation: stepHighlight 6s ease-in-out infinite 0s; }
    .step-cycle-2 { animation: stepHighlight 6s ease-in-out infinite 2s; }
    .step-cycle-3 { animation: stepHighlight 6s ease-in-out infinite 4s; }

    /* Full-width PETROFLEET wordmark with per-letter hover zoom ONLY */
    .brand-wordmark {
      direction: ltr;
      display: flex;
      justify-content: space-between;
      align-items: center;
      width: 100%;
      user-select: none;
      line-height: 1;
    }

    .brand-letter {
      display: inline-block;
      font-size: clamp(2.8rem, 11vw, 10.5rem);
      font-weight: 900;
      color: #111827;
      cursor: default;
      transform-origin: center bottom;
      transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), color 0.2s ease, text-shadow 0.2s ease;
    }

    .brand-letter:hover {
      transform: scale(1.28) translateY(-8px);
      color: #0047AB;
      text-shadow: 0 14px 28px rgba(0, 71, 171, 0.2);
    }

    .brand-letter.accent-cobalt {
      color: #0047AB;
    }

    .brand-letter.accent-cobalt:hover {
      color: #d97706;
      text-shadow: 0 14px 28px rgba(217, 119, 6, 0.22);
    }
  </style>
</head>
<body class="bg-white text-neutral-900 min-h-screen flex flex-col justify-center px-4 sm:px-8 md:px-12 py-10 overflow-x-hidden selection:bg-[#0047AB] selection:text-white">

  <main class="w-full max-w-[1400px] mx-auto flex flex-col items-center gap-12 sm:gap-14">

    <div class="w-full flex justify-start">
      <a href="{{ route('download.worker-app') }}"
        download="petrofleet-worker.apk"
        class="inline-flex items-center gap-2 rounded-xl border border-[#0047AB] bg-white px-4 py-2.5 text-sm font-bold text-[#0047AB] transition hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-[#0047AB] focus:ring-offset-2"
        aria-label="تحميل تطبيق العامل على Android">
        <i data-lucide="download" class="w-4 h-4"></i>
        <span>تحميل التطبيق</span>
      </a>
    </div>

    <!-- 1. FULL-WIDTH PETROFLEET WORDMARK (SINGLE LETTER HOVER ZOOM) -->
    <div class="w-full anim-up-1 py-4" aria-label="PETROFLEET">
      <div class="brand-wordmark">
        <span class="brand-letter">P</span>
        <span class="brand-letter">E</span>
        <span class="brand-letter">T</span>
        <span class="brand-letter">R</span>
        <span class="brand-letter">O</span>
        <span class="brand-letter accent-cobalt text-[#0047AB]">F</span>
        <span class="brand-letter accent-cobalt text-[#0047AB]">L</span>
        <span class="brand-letter accent-cobalt text-[#0047AB]">E</span>
        <span class="brand-letter accent-cobalt text-[#0047AB]">E</span>
        <span class="brand-letter accent-cobalt text-[#0047AB]">T</span>
      </div>
    </div>

    <!-- 2. THE 3 ANIMATED CARDS -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 w-full max-w-4xl anim-up-2">
      
      <div class="step-cycle-1 border border-neutral-200 rounded-3xl p-6 shadow-sm text-center transition-all hover:shadow-md">
        <div class="w-12 h-12 rounded-2xl bg-neutral-900 text-white flex items-center justify-center mx-auto mb-3.5 shadow-sm">
          <i data-lucide="nfc" class="w-6 h-6 text-amber-400"></i>
        </div>
        <h2 class="text-base font-black text-neutral-900">1. مسح NFC المشفر</h2>
        <p class="text-xs text-neutral-500 mt-1.5 leading-relaxed">التحقق من السيارة وقفل نوع الوقود المسموح آلياً</p>
      </div>

      <div class="step-cycle-2 border border-neutral-200 rounded-3xl p-6 shadow-sm text-center transition-all hover:shadow-md">
        <div class="w-12 h-12 rounded-2xl bg-[#0047AB] text-white flex items-center justify-center mx-auto mb-3.5 shadow-sm">
          <i data-lucide="key-round" class="w-6 h-6"></i>
        </div>
        <h2 class="text-base font-black text-neutral-900">2. إقرار السائق بـ PIN</h2>
        <p class="text-xs text-neutral-500 mt-1.5 leading-relaxed">توقيع رقمي للسائق مع فحص الموقع الجغرافي GPS</p>
      </div>

      <a href="{{ route('download.worker-app') }}"
        download="petrofleet-worker.apk"
        class="step-cycle-3 border border-neutral-200 rounded-3xl p-6 shadow-sm text-center transition-all hover:shadow-md hover:border-[#0047AB] hover:-translate-y-1 focus:outline-none focus:ring-2 focus:ring-[#0047AB] focus:ring-offset-2"
        aria-label="تحميل تطبيق العامل على Android">
        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center mx-auto mb-3.5 shadow-sm">
          <i data-lucide="smartphone" class="w-6 h-6"></i>
        </div>
        <h2 class="text-base font-black text-neutral-900">3. تحميل تطبيق العامل</h2>
        <p class="text-xs text-neutral-500 mt-1.5 leading-relaxed">تطبيق Android للتموين وقراءة NFC وإصدار الإيصالات</p>
        <span class="inline-flex items-center gap-1.5 mt-3 text-xs font-black text-[#0047AB]">
          <i data-lucide="download" class="w-4 h-4"></i>
          تحميل APK
        </span>
      </a>

    </div>

    <!-- 3. LOGIN BUTTON ONLY -->
    <div class="anim-up-3">
      <a href="/login"
        class="group inline-flex items-center gap-3 px-10 py-4 rounded-2xl bg-[#0047AB] hover:bg-neutral-900 text-white font-black text-base shadow-xl shadow-blue-900/15 hover:shadow-neutral-900/20 transition-all duration-300 hover:-translate-y-0.5 active:translate-y-0">
        <i data-lucide="log-in" class="w-5 h-5 text-amber-300 transition-transform duration-300 group-hover:-translate-x-1"></i>
        <span>تسجيل الدخول</span>
      </a>
    </div>

  </main>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
    });
  </script>
</body>
</html>
