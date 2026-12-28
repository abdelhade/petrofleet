<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#111827">
  <title>PETROFLEET | تطبيق العامل</title>
  @vite('resources/css/app.css')
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="bg-neutral-50 text-neutral-900 min-h-screen flex flex-col selection:bg-[#0047AB] selection:text-white">

  <!-- TOP APP BAR -->
  <header class="bg-white border-b border-neutral-200 sticky top-0 z-40">
    <div class="max-w-lg mx-auto px-4 h-14 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-neutral-900 text-white flex items-center justify-center flex-shrink-0">
          <i data-lucide="fuel" class="w-4 h-4"></i>
        </div>
        <div class="min-w-0">
          <div class="font-black text-sm text-neutral-900 leading-tight truncate" id="wa-station-name">تطبيق العامل</div>
          <div class="text-[11px] font-bold text-[#0047AB] truncate" id="wa-worker-name">جاري التحميل...</div>
        </div>
      </div>

      <div class="flex items-center gap-1.5 flex-shrink-0">
        <span id="wa-shift-pill" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
          بدون شيفت
        </span>
        <a href="/dashboard" title="لوحة التشغيل" class="p-2 rounded-xl bg-white hover:bg-neutral-100 text-neutral-700 border border-neutral-200 transition">
          <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
        </a>
        <form method="POST" action="/logout" onsubmit="handleWorkerLogout(event)">
          @csrf
          <button type="submit" title="تسجيل الخروج" class="p-2 rounded-xl bg-neutral-100 hover:bg-red-50 text-neutral-700 hover:text-red-700 border border-neutral-200 transition">
            <i data-lucide="log-out" class="w-4 h-4"></i>
          </button>
        </form>
      </div>
    </div>
  </header>

  <!-- MAIN APP SHELL -->
  <main class="flex-1 max-w-lg w-full mx-auto p-4 pb-24 space-y-4">

    <!-- ALERT BANNER -->
    <div id="wa-alert" class="hidden rounded-2xl p-3.5 text-xs font-bold border flex items-start gap-2.5 animate-[fadeSlideUp_0.2s_ease-out]">
      <i id="wa-alert-icon" data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0 mt-0.5"></i>
      <div class="flex-1" id="wa-alert-msg"></div>
      <button type="button" onclick="hideWorkerAlert()" class="text-current opacity-60 hover:opacity-100">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
      </button>
    </div>

    <!-- SECTION: POS TERMINAL -->
    <section id="wa-tab-pos" class="space-y-4">

      <!-- SHIFT START CARD (Visible when no active shift) -->
      <div id="wa-shift-start-card" class="bg-white border border-neutral-200 rounded-2xl p-4 space-y-3 hidden">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center border border-amber-200">
              <i data-lucide="power" class="w-4 h-4"></i>
            </div>
            <div>
              <h2 class="font-extrabold text-sm text-neutral-900">بدء شيفت العمل</h2>
              <p class="text-[11px] text-neutral-500">اختر جهاز POS المعتمد للمحطة لبدء التموين</p>
            </div>
          </div>
        </div>

        <form onsubmit="submitWorkerStartShift(event)" class="space-y-2.5 text-xs">
          <div>
            <label for="wa-device-select" class="block font-bold text-neutral-700 mb-1">جهاز نقطة البيع (POS)</label>
            <select id="wa-device-select" required class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2.5 text-xs font-bold text-neutral-900 focus:outline-none focus:border-[#0047AB]">
              <option value="">جاري تحميل الأجهزة...</option>
            </select>
          </div>
          <div>
            <label for="wa-opening-cash" class="block font-bold text-neutral-700 mb-1">عهدة بداية الشيفت (ج.م)</label>
            <input type="number" id="wa-opening-cash" min="0" step="0.01" value="0" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-neutral-900 focus:outline-none focus:border-[#0047AB]">
          </div>
          <div>
            <label for="wa-opening-meter" class="block font-bold text-neutral-700 mb-1">قراءة العداد عند بداية الشيفت *</label>
            <input type="number" id="wa-opening-meter" min="0" step="0.01" required placeholder="أدخل قراءة العداد" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-neutral-900 focus:outline-none focus:border-[#0047AB]">
          </div>
          <div>
            <label for="wa-opening-meter-photo" class="block font-bold text-neutral-700 mb-1">صورة عداد بداية الشيفت *</label>
            <input type="file" id="wa-opening-meter-photo" accept="image/*" capture="environment" required class="w-full bg-neutral-50 border border-dashed border-neutral-300 rounded-xl px-3 py-2 text-[11px] font-bold text-neutral-700">
          </div>
          <button type="submit" id="wa-start-shift-btn" class="w-full bg-[#0047AB] hover:bg-neutral-900 text-white font-extrabold py-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
            <i data-lucide="play" class="w-4 h-4"></i>
            بدء الشيفت الآن
          </button>
        </form>
      </div>

      <!-- ACTIVE SHIFT SUMMARY STRIP -->
      <div id="wa-shift-active-card" class="bg-neutral-900 text-white rounded-2xl p-4 space-y-3 hidden">
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="text-[10px] text-neutral-400 font-bold">الشيفت النشط • جهاز <span id="wa-active-device-code" class="font-mono text-amber-300">-</span></div>
            <div class="text-xs font-bold text-white mt-0.5" id="wa-shift-started-at">-</div>
          </div>
          <button type="button" onclick="openCloseShiftModal()" class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold transition">
            إنهاء الشيفت
          </button>
        </div>

        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/10 text-center">
          <div class="bg-white/5 rounded-xl py-2 px-1">
            <div class="text-[10px] text-neutral-400">العمليات</div>
            <div class="text-sm font-black text-white mt-0.5" id="wa-shift-tx-count">0</div>
          </div>
          <div class="bg-white/5 rounded-xl py-2 px-1">
            <div class="text-[10px] text-neutral-400">اللترات</div>
            <div class="text-sm font-black text-amber-300 mt-0.5" id="wa-shift-liters">0.0 L</div>
          </div>
          <div class="bg-white/5 rounded-xl py-2 px-1">
            <div class="text-[10px] text-neutral-400">المبيعات</div>
            <div class="text-sm font-black text-white mt-0.5" id="wa-shift-sales">0.00 ج.م</div>
          </div>
        </div>
      </div>

      <!-- GPS STATUS BAR -->
      <div class="bg-white border border-neutral-200 px-3.5 py-2.5 rounded-2xl flex items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-2 min-w-0">
          <i data-lucide="map-pin" class="w-4 h-4 text-[#0047AB] flex-shrink-0"></i>
          <span id="wa-gps-text" class="text-[11px] text-neutral-600 font-mono truncate">الموقع غير متاح</span>
        </div>
        <div class="flex items-center gap-1.5 flex-shrink-0">
          <span id="wa-geo-badge" class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">GPS مطلوب</span>
          <button type="button" onclick="refreshWorkerLocation()" title="تحديث الموقع" class="p-1 rounded-lg hover:bg-neutral-100 text-neutral-500">
            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </div>

      <!-- STEP 1: VEHICLE IDENTIFICATION (NFC | QR | MANUAL) -->
      <div id="wa-step-identify" class="bg-white border border-neutral-200 rounded-2xl p-4 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="font-black text-sm text-neutral-900">تحديد السيارة</h2>
          <span class="text-[11px] font-bold text-neutral-400">اختر طريقة القراءة</span>
        </div>

        <!-- 3 MODE TABS -->
        <div class="grid grid-cols-3 gap-2 bg-neutral-100 p-1 rounded-xl">
          <button type="button" onclick="switchIdentifyMode('nfc')" id="wa-mode-btn-nfc"
            class="wa-mode-btn py-2 px-2 rounded-lg text-xs font-extrabold flex items-center justify-center gap-1.5 bg-[#0047AB] text-white transition">
            <i data-lucide="nfc" class="w-4 h-4"></i>
            <span>NFC</span>
          </button>
          <button type="button" onclick="switchIdentifyMode('qr')" id="wa-mode-btn-qr"
            class="wa-mode-btn py-2 px-2 rounded-lg text-xs font-extrabold flex items-center justify-center gap-1.5 text-neutral-700 hover:text-neutral-900 transition">
            <i data-lucide="qr-code" class="w-4 h-4"></i>
            <span>QR</span>
          </button>
          <button type="button" onclick="switchIdentifyMode('manual')" id="wa-mode-btn-manual"
            class="wa-mode-btn py-2 px-2 rounded-lg text-xs font-extrabold flex items-center justify-center gap-1.5 text-neutral-700 hover:text-neutral-900 transition">
            <i data-lucide="keyboard" class="w-4 h-4"></i>
            <span>يدوي</span>
          </button>
        </div>

        <!-- MODE 1: NFC -->
        <div id="wa-panel-nfc" class="space-y-3">
          <div class="text-center py-5 bg-neutral-50 rounded-2xl border-2 border-dashed border-[#0047AB]/35 px-4 space-y-2">
            <div class="w-12 h-12 rounded-full bg-blue-50 text-[#0047AB] flex items-center justify-center mx-auto">
              <i data-lucide="nfc" class="w-6 h-6"></i>
            </div>
            <div class="font-extrabold text-sm text-neutral-900">قراءة بطاقة NFC</div>
            <p class="text-[11px] text-neutral-500" id="wa-webnfc-status">قرّب كارت السيارة من الهاتف أو استخدم قارئ NFC الخارجي</p>
            <button type="button" onclick="startWebNfcScan()" id="wa-btn-webnfc"
              class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-neutral-900 hover:bg-[#0047AB] text-white text-xs font-bold transition">
              <i data-lucide="radio" class="w-3.5 h-3.5 text-amber-400"></i>
              تشغيل قارئ NFC بالهاتف
            </button>
          </div>

          <form onsubmit="submitNfcVerify(event)" class="space-y-2.5">
            <div>
              <label for="wa-nfc-input" class="block text-[11px] font-bold text-neutral-700 mb-1">كود شريحة NFC (UID)</label>
              <input type="text" id="wa-nfc-input" placeholder="مثال: NFC-424-DNA-001"
                class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2.5 text-xs font-mono font-bold text-neutral-900 focus:outline-none focus:bg-white focus:border-[#0047AB]">
            </div>
            <div>
              <label for="wa-nfc-quick-select" class="block text-[11px] font-bold text-neutral-500 mb-1">أو اختيار سريع من البطاقات المسجلة</label>
              <select id="wa-nfc-quick-select" onchange="onQuickNfcSelect(this.value)"
                class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs font-bold text-neutral-900">
                <option value="">-- اختر بطاقة --</option>
              </select>
            </div>
            <button type="submit" id="wa-btn-verify-nfc"
              class="w-full bg-[#0047AB] hover:bg-neutral-900 text-white font-extrabold py-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
              <i data-lucide="scan" class="w-4 h-4"></i>
              التحقق من بطاقة NFC
            </button>
          </form>
        </div>

        <!-- MODE 2: QR CODE -->
        <div id="wa-panel-qr" class="space-y-3 hidden">
          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3 space-y-3">
            <div id="wa-qr-reader" class="rounded-xl overflow-hidden bg-white border border-neutral-200 hidden"></div>

            <div id="wa-qr-placeholder" class="text-center py-4 space-y-2">
              <div class="w-12 h-12 rounded-full bg-blue-50 text-[#0047AB] flex items-center justify-center mx-auto">
                <i data-lucide="camera" class="w-6 h-6"></i>
              </div>
              <div class="font-extrabold text-sm text-neutral-900">مسح رمز QR بالكاميرا</div>
              <p class="text-[11px] text-neutral-500">وجّه الكاميرا نحو ملصق QR على زجاج السيارة أو كارت السائق</p>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <button type="button" onclick="toggleQrCamera()" id="wa-btn-qr-camera"
                class="bg-neutral-900 hover:bg-[#0047AB] text-white font-bold py-2.5 px-3 rounded-xl text-xs flex items-center justify-center gap-1.5 transition">
                <i data-lucide="camera" class="w-4 h-4 text-amber-400"></i>
                <span id="wa-qr-camera-label">فتح الكاميرا</span>
              </button>
              <label class="bg-white hover:bg-neutral-100 text-neutral-900 border border-neutral-300 font-bold py-2.5 px-3 rounded-xl text-xs flex items-center justify-center gap-1.5 cursor-pointer transition">
                <i data-lucide="image" class="w-4 h-4 text-[#0047AB]"></i>
                <span>صورة QR</span>
                <input type="file" id="wa-qr-file-input" accept="image/*" class="hidden" onchange="scanQrFromFile(event)">
              </label>
            </div>
          </div>

          <form onsubmit="submitQrVerify(event)" class="space-y-2.5">
            <div>
              <label for="wa-qr-input" class="block text-[11px] font-bold text-neutral-700 mb-1">أو إدخال / لصق كود QR</label>
              <input type="text" id="wa-qr-input" placeholder="PETROFLEET:VEH:1:... أو رقم اللوحة"
                class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2.5 text-xs font-mono font-bold text-neutral-900 focus:outline-none focus:bg-white focus:border-[#0047AB]">
            </div>
            <div>
              <label for="wa-qr-quick-select" class="block text-[11px] font-bold text-neutral-500 mb-1">اختيار سريع لرمز QR سيارة</label>
              <select id="wa-qr-quick-select" onchange="onQuickQrSelect(this.value)"
                class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs font-bold text-neutral-900">
                <option value="">-- اختر سيارة لتجربة QR --</option>
              </select>
            </div>
            <button type="submit" id="wa-btn-verify-qr"
              class="w-full bg-[#0047AB] hover:bg-neutral-900 text-white font-extrabold py-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
              <i data-lucide="qr-code" class="w-4 h-4"></i>
              التحقق من رمز QR
            </button>
          </form>
        </div>

        <!-- MODE 3: MANUAL VEHICLE ENTRY -->
        <div id="wa-panel-manual" class="space-y-3 hidden">
          <form onsubmit="submitManualVerify(event)" class="space-y-2.5">
            <div>
              <label for="wa-manual-plate" class="block text-[11px] font-bold text-neutral-700 mb-1">رقم لوحة السيارة</label>
              <div class="relative">
                <input type="text" id="wa-manual-plate" placeholder="ابحث أو اكتب رقم اللوحة، مثال: ط س ر 4821"
                  oninput="debouncedVehicleSearch(this.value)"
                  class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2.5 text-sm font-bold text-neutral-900 focus:outline-none focus:bg-white focus:border-[#0047AB]">
              </div>
            </div>
            <button type="submit" id="wa-btn-verify-manual"
              class="w-full bg-[#0047AB] hover:bg-neutral-900 text-white font-extrabold py-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
              <i data-lucide="search-check" class="w-4 h-4"></i>
              التحقق باللوحة يدوياً
            </button>
          </form>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between text-[11px] font-bold text-neutral-500">
              <span>المركبات النشطة المطابقة</span>
              <button type="button" onclick="loadSearchVehicles('')" class="text-[#0047AB] hover:underline">تحديث القائمة</button>
            </div>
            <div id="wa-manual-results" class="space-y-1.5 max-h-60 overflow-y-auto">
              <div class="text-center text-xs text-neutral-400 py-4">جاري تحميل المركبات...</div>
            </div>
          </div>
        </div>
      </div>

      <!-- STEP 2: FUELING AMOUNT & DRIVER PIN -->
      <div id="wa-step-fuel" class="bg-white border border-neutral-200 rounded-2xl p-4 space-y-3.5 hidden">

        <!-- Vehicle Card -->
        <div class="bg-[#0047AB] rounded-2xl p-4 text-white">
          <div class="flex items-start justify-between gap-2">
            <div class="flex-1 min-w-0">
              <div class="text-[10px] font-bold text-blue-200 mb-1">السيارة المحددة</div>
              <div class="text-2xl font-black tracking-wide" id="wa-res-plate">-</div>
              <div class="text-sm font-bold text-blue-100 mt-0.5" id="wa-res-model">-</div>
              <div class="mt-2 flex items-center gap-2">
                <span class="text-[11px] font-bold text-blue-200">الشركة:</span>
                <span class="text-[11px] font-black text-white truncate" id="wa-res-company">-</span>
              </div>
            </div>
            <div class="flex flex-col items-end gap-2 flex-shrink-0">
              <span id="wa-res-method-badge" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-white/20 text-white border border-white/30">NFC</span>
              <button type="button" onclick="resetWorkerIdentify()"
                class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-[11px] font-bold transition border border-white/20">
                تغيير
              </button>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5 text-xs">
          <div class="bg-neutral-50 border border-neutral-200 rounded-xl p-2.5">
            <div class="text-[10px] text-neutral-500 font-bold flex items-center gap-1">
              <i data-lucide="lock" class="w-3 h-3 text-amber-600"></i>
              الوقود المعتمد
            </div>
            <div class="font-black text-[#0047AB] mt-0.5" id="wa-res-fuel-name">-</div>
            <div class="text-[10px] text-neutral-500 font-mono"><span id="wa-res-fuel-price">0.00</span> ج.م/لتر</div>
          </div>
          <div class="bg-neutral-50 border border-neutral-200 rounded-xl p-2.5">
            <div class="text-[10px] text-neutral-500 font-bold">الحد المتاح للعملية</div>
            <div class="font-black text-neutral-900 mt-0.5"><span id="wa-res-max-liters">0</span> لتر</div>
            <div class="text-[10px] text-neutral-500">المتبقي اليوم: <span id="wa-res-rem-daily">0</span> لتر</div>
          </div>
        </div>

        <!-- Liters Input -->
        <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3 space-y-2.5">
          <div class="flex items-center justify-between text-xs">
            <label for="wa-input-liters" class="font-bold text-neutral-700">كمية الوقود (لتر)</label>
            <span id="wa-total-calc" class="text-base font-black text-[#0047AB]">0.00 ج.م</span>
          </div>

          <input type="number" id="wa-input-liters" step="0.5" min="0.5" max="1000" placeholder="0.0" oninput="calculateWorkerTotal()"
            class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2.5 text-xl font-black text-neutral-900 text-center font-mono focus:outline-none focus:border-[#0047AB]">

          <div class="grid grid-cols-4 gap-1.5">
            <button type="button" onclick="setWorkerLiters(20)" class="bg-white hover:bg-neutral-100 border border-neutral-200 text-xs py-2 rounded-xl font-bold">20L</button>
            <button type="button" onclick="setWorkerLiters(40)" class="bg-white hover:bg-neutral-100 border border-neutral-200 text-xs py-2 rounded-xl font-bold">40L</button>
            <button type="button" onclick="setWorkerLiters(60)" class="bg-white hover:bg-neutral-100 border border-neutral-200 text-xs py-2 rounded-xl font-bold">60L</button>
            <button type="button" onclick="setWorkerLiters('max')" class="bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs py-2 rounded-xl font-bold">الحد</button>
          </div>
        </div>

        <!-- Driver & PIN -->
        <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3 space-y-2.5">
          <div>
            <label for="wa-select-driver" class="block text-[11px] font-bold text-neutral-700 mb-1">السائق المستلم</label>
            <select id="wa-select-driver" class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs font-bold text-neutral-900"></select>
          </div>

          <input type="password" id="wa-input-pin" maxlength="6" readonly placeholder="أدخل PIN السائق"
            class="w-full bg-white border border-neutral-300 rounded-xl py-2.5 text-center text-lg font-mono tracking-[0.4em] text-[#0047AB] font-black">

          <div class="grid grid-cols-3 gap-1.5 text-sm font-black">
            <button type="button" onclick="waAppendPin('1')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">1</button>
            <button type="button" onclick="waAppendPin('2')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">2</button>
            <button type="button" onclick="waAppendPin('3')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">3</button>
            <button type="button" onclick="waAppendPin('4')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">4</button>
            <button type="button" onclick="waAppendPin('5')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">5</button>
            <button type="button" onclick="waAppendPin('6')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">6</button>
            <button type="button" onclick="waAppendPin('7')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">7</button>
            <button type="button" onclick="waAppendPin('8')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">8</button>
            <button type="button" onclick="waAppendPin('9')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">9</button>
            <button type="button" onclick="waClearPin()" class="bg-amber-50 text-amber-800 border border-amber-200 py-2.5 rounded-xl text-xs">مسح</button>
            <button type="button" onclick="waAppendPin('0')" class="bg-white active:bg-neutral-100 border border-neutral-200 py-2.5 rounded-xl">0</button>
            <button type="button" onclick="waBackspacePin()" class="bg-neutral-900 text-white py-2.5 rounded-xl flex items-center justify-center">
              <i data-lucide="delete" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <button type="button" onclick="submitWorkerConfirm()" id="wa-btn-confirm"
          class="w-full bg-neutral-900 hover:bg-[#0047AB] text-white font-black py-3.5 rounded-xl text-sm flex items-center justify-center gap-2 transition">
          <i data-lucide="check-check" class="w-4 h-4 text-amber-400"></i>
          تأكيد التموين وخصم الرصيد
        </button>
      </div>
    </section>

    <!-- SECTION: WORKER HISTORY -->
    <section id="wa-tab-history" class="space-y-3 hidden">
      <div class="flex items-center justify-between">
        <h2 class="font-black text-sm text-neutral-900">سجل عمليات التموين</h2>
        <button type="button" onclick="loadWorkerHistory()" class="px-3 py-1.5 rounded-xl bg-white border border-neutral-200 text-xs font-bold text-neutral-700 hover:bg-neutral-100 flex items-center gap-1">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
          تحديث
        </button>
      </div>
      <div id="wa-history-list" class="space-y-2">
        <div class="bg-white border border-neutral-200 rounded-2xl p-6 text-center text-xs text-neutral-400">جاري تحميل السجل...</div>
      </div>
    </section>

  </main>

  <!-- BOTTOM NAVIGATION -->
  <nav class="fixed bottom-0 inset-x-0 bg-white border-t border-neutral-200 z-40">
    <div class="max-w-lg mx-auto grid grid-cols-2">
      <button type="button" onclick="switchWorkerView('pos')" id="wa-nav-pos"
        class="py-3 flex flex-col items-center justify-center gap-1 text-xs font-extrabold text-[#0047AB] border-t-2 border-[#0047AB]">
        <i data-lucide="fuel" class="w-4 h-4"></i>
        <span>نقطة التموين</span>
      </button>
      <button type="button" onclick="switchWorkerView('history')" id="wa-nav-history"
        class="py-3 flex flex-col items-center justify-center gap-1 text-xs font-bold text-neutral-500 border-t-2 border-transparent">
        <i data-lucide="receipt" class="w-4 h-4"></i>
        <span>سجل العمليات</span>
      </button>
    </div>
  </nav>

  <!-- ODOMETER PHOTO CONFIRMATION MODAL -->
  <div id="wa-odometer-modal" class="hidden fixed inset-0 z-50 bg-neutral-900/80 backdrop-blur-sm items-end sm:items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl p-5 space-y-4 shadow-2xl border border-neutral-200">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <div>
          <h3 class="font-black text-sm text-neutral-900">تأكيد العملية بصورة العداد</h3>
          <p id="wa-odometer-summary" class="text-[11px] text-neutral-500 mt-0.5"></p>
        </div>
        <button type="button" onclick="closeWorkerOdometerModal()" class="text-neutral-400 hover:text-neutral-900 p-1" aria-label="رجوع">
          <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
        </button>
      </div>

      <div id="wa-odometer-alert" class="hidden bg-red-50 border border-red-200 text-red-800 rounded-xl px-3 py-2 text-xs font-bold"></div>

      <div class="space-y-2.5">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold text-neutral-700">التقط أو ارفع صورة العداد لإتمام الخصم</span>
          <button type="button" id="wa-odometer-clear" onclick="waClearOdometerPhoto()" class="hidden text-xs font-bold text-red-600 hover:text-red-700">حذف الصورة</button>
        </div>
        <label for="wa-odometer-photo" class="flex flex-col items-center justify-center gap-2 w-full bg-neutral-50 border-2 border-dashed border-[#0047AB]/40 hover:border-[#0047AB] rounded-2xl py-5 px-4 text-xs font-bold text-[#0047AB] cursor-pointer transition">
          <i class="fa-solid fa-camera text-2xl" aria-hidden="true"></i>
          <span id="wa-odometer-label">اضغط لالتقاط أو اختيار صورة العداد</span>
        </label>
        <input type="file" id="wa-odometer-photo" accept="image/*" capture="environment" class="hidden" onchange="waPreviewOdometerPhoto(event)">
        <img id="wa-odometer-preview" src="" alt="معاينة صورة العداد" class="hidden mx-auto object-cover rounded-xl border border-neutral-200" style="width:200px;height:200px;">
      </div>

      <div class="grid grid-cols-3 gap-2 pt-1">
        <button type="button" onclick="closeWorkerOdometerModal()" class="col-span-1 bg-neutral-100 hover:bg-neutral-200 text-neutral-800 font-bold py-3 rounded-xl text-xs transition">
          رجوع
        </button>
        <button type="button" onclick="submitWorkerFinalWithOdometer()" id="wa-btn-final-confirm" class="col-span-2 bg-[#0047AB] hover:bg-neutral-900 text-white font-black py-3 rounded-xl text-xs flex items-center justify-center gap-2 transition">
          <i class="fa-solid fa-check-double text-amber-300" aria-hidden="true"></i>
          تأكيد نهائي وإتمام العملية
        </button>
      </div>
    </div>
  </div>

  <!-- THERMAL RECEIPT MODAL -->
  <div id="wa-receipt-modal" class="fixed inset-0 bg-neutral-900/75 backdrop-blur-sm z-50 p-4 hidden items-center justify-center">
    <div class="w-full max-w-sm bg-white rounded-3xl p-5 space-y-4 shadow-2xl">
      <div class="font-mono text-xs space-y-2.5 text-neutral-900">
        <div class="text-center pb-2.5 border-b border-dashed border-neutral-300">
          <div class="font-black text-base text-[#0047AB]">PETROFLEET</div>
          <div class="text-[11px] text-neutral-500" id="wa-rcpt-station">محطة بترومين أجا</div>
          <div class="text-[11px] font-bold mt-0.5" id="wa-rcpt-code">TX-000</div>
        </div>
        <div class="space-y-1.5 text-[11px]">
          <div class="flex justify-between"><span>طريقة التحقق:</span><span id="wa-rcpt-method" class="font-bold">NFC</span></div>
          <div class="flex justify-between"><span>الشركة:</span><span id="wa-rcpt-company" class="font-bold">-</span></div>
          <div class="flex justify-between"><span>اللوحة:</span><span id="wa-rcpt-plate" class="font-bold">-</span></div>
          <div class="flex justify-between"><span>السائق:</span><span id="wa-rcpt-driver" class="font-bold">-</span></div>
          <div class="flex justify-between"><span>الوقود:</span><span id="wa-rcpt-fuel" class="font-bold">-</span></div>
          <div class="flex justify-between"><span>سعر اللتر:</span><span id="wa-rcpt-unit-price">-</span></div>
          <div class="flex justify-between"><span>الكمية:</span><span id="wa-rcpt-liters" class="font-bold">-</span></div>
        </div>
        <div class="pt-2.5 border-t border-dashed border-neutral-300 flex justify-between text-sm font-black">
          <span>الإجمالي:</span>
          <span id="wa-rcpt-total" class="text-[#0047AB]">0.00 ج.م</span>
        </div>
        <div class="text-[10px] text-neutral-400 text-center" id="wa-rcpt-time">-</div>
      </div>

      <div class="flex gap-2">
        <button type="button" onclick="closeWorkerReceipt()" class="flex-1 bg-[#0047AB] text-white font-bold py-2.5 rounded-xl text-xs">عملية جديدة</button>
        <button type="button" onclick="printWorkerReceipt()" class="bg-neutral-100 text-neutral-900 font-bold px-4 py-2.5 rounded-xl text-xs border border-neutral-200">طباعة</button>
      </div>
    </div>
  </div>

  <!-- END SHIFT MODAL -->
  <div id="wa-close-shift-modal" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 p-4 hidden items-center justify-center">
    <div class="w-full max-w-sm bg-white border border-neutral-200 rounded-2xl p-5 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-sm text-neutral-900">إغلاق الشيفت الحالي</h3>
        <button type="button" onclick="closeModalById('wa-close-shift-modal')" class="text-neutral-400 hover:text-neutral-900">
          <i data-lucide="x" class="w-4 h-4"></i>
        </button>
      </div>
      <form onsubmit="submitWorkerEndShift(event)" class="space-y-3 text-xs">
        <div class="bg-neutral-50 border border-neutral-200 rounded-xl px-3 py-2 flex items-center justify-between">
          <span class="text-neutral-600 font-bold">قراءة بداية الشيفت:</span>
          <span id="wa-close-opening-meter" class="font-mono font-black text-neutral-900">—</span>
        </div>
        <div>
          <label for="wa-closing-meter" class="block font-bold text-neutral-700 mb-1">قراءة العداد النهائية *</label>
          <input type="number" id="wa-closing-meter" min="0" step="0.01" required oninput="updateWorkerCloseMeterDiff()" placeholder="أدخل القراءة النهائية" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-mono font-bold">
        </div>
        <div id="wa-close-diff-box" class="hidden bg-blue-50 border border-blue-200 rounded-xl px-3 py-2 items-center justify-between text-[#0047AB] font-extrabold">
          <span>لترات العداد (تلقائي):</span>
          <span id="wa-close-diff-val" class="font-mono">0.00 لتر</span>
        </div>
        <div>
          <label for="wa-closing-cash" class="block font-bold text-neutral-700 mb-1">النقدية المستلمة عند الإغلاق (ج.م) *</label>
          <input type="number" id="wa-closing-cash" min="0" step="0.01" value="0" required class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-mono font-bold">
        </div>
        <div>
          <label for="wa-closing-meter-photo" class="block font-bold text-neutral-700 mb-1">صورة العداد النهائية *</label>
          <input type="file" id="wa-closing-meter-photo" accept="image/*" capture="environment" required class="w-full bg-neutral-50 border border-dashed border-neutral-300 rounded-xl px-3 py-2 text-[11px] font-bold text-neutral-700">
        </div>
        <div class="flex gap-2 pt-1">
          <button type="button" onclick="closeModalById('wa-close-shift-modal')" class="flex-1 py-2.5 bg-neutral-100 rounded-xl font-bold text-neutral-700">إلغاء</button>
          <button type="submit" class="flex-1 py-2.5 bg-neutral-900 hover:bg-red-700 text-white rounded-xl font-bold transition">تأكيد الإغلاق</button>
        </div>
      </form>
    </div>
  </div>

  <script src="/worker-app.js?v={{ filemtime(public_path('worker-app.js')) }}"></script>
</body>
</html>
