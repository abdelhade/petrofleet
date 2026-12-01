<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>نظام إدارة ومراقبة تموين أساطيل السيارات | URCA PetroFleet</title>
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Lucide Icons -->
  <script src="https://unpkg.com/lucide@latest"></script>
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- SheetJS for Excel export/import -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="bg-neutral-50 text-neutral-900 min-h-screen flex flex-col selection:bg-[#0047AB] selection:text-white">

  <!-- TOP NAVBAR & ROLE PERSONA BAR (PURE WHITE + CHARCOAL + COBALT) -->
  <header class="bg-white border-b border-neutral-200 sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16 gap-3">
        
        <!-- Brand Logo & Live Pulse -->
        <div class="flex items-center space-x-3 space-x-reverse">
          <div class="w-10 h-10 rounded-xl bg-neutral-900 flex items-center justify-center text-white shadow-sm">
            <i data-lucide="fuel" class="w-5 h-5 stroke-[2.2]"></i>
          </div>
          <div>
            <h1 class="font-extrabold text-base sm:text-lg text-neutral-900 leading-tight flex items-center gap-2">
              بترو فليت <span class="text-[#0047AB] text-[11px] px-2 py-0.5 rounded-full bg-blue-50 border border-blue-200 font-bold">URCA - عبدالهادي العدوي</span>
            </h1>
            <p class="text-[11px] text-neutral-500 hidden sm:block">نظام الرقابة والتموين اللحظي | محطة بترومين أجا</p>
          </div>
        </div>

        <!-- Quick Persona Switcher for Live Demo & Testing -->
        <div class="flex items-center gap-1.5 bg-neutral-100 p-1 rounded-xl border border-neutral-200 overflow-x-auto">
          <span class="text-[11px] text-neutral-600 font-bold px-2 hidden lg:inline">الدور:</span>
          
          <button onclick="switchRole('admin')" id="btn-role-admin" 
            class="role-btn px-2.5 py-1.5 text-xs rounded-lg font-bold transition flex items-center gap-1.5 bg-[#0047AB] text-white shadow-sm whitespace-nowrap">
            <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
            <span>صاحب النظام</span>
          </button>

          <button onclick="switchRole('alnoor')" id="btn-role-alnoor" 
            class="role-btn px-2.5 py-1.5 text-xs rounded-lg font-bold transition flex items-center gap-1.5 text-neutral-700 hover:bg-white whitespace-nowrap">
            <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
            <span>شركة النور (مسبق)</span>
          </button>

          <button onclick="switchRole('orascom')" id="btn-role-orascom" 
            class="role-btn px-2.5 py-1.5 text-xs rounded-lg font-bold transition flex items-center gap-1.5 text-neutral-700 hover:bg-white whitespace-nowrap">
            <i data-lucide="briefcase" class="w-3.5 h-3.5"></i>
            <span>أوراسكوم (آجل)</span>
          </button>

          <button onclick="switchRole('attendant')" id="btn-role-attendant" 
            class="role-btn px-2.5 py-1.5 text-xs rounded-lg font-bold transition flex items-center gap-1.5 text-neutral-700 hover:bg-white whitespace-nowrap">
            <i data-lucide="smartphone" class="w-3.5 h-3.5"></i>
            <span>جهاز العامل (POS)</span>
          </button>
        </div>

        <!-- Connection Pulse, Links & Notifications -->
        <div class="flex items-center gap-2">
          <!-- Client Presentation Direct Link -->
          <a href="/presentation.html" target="_blank" class="hidden xl:flex px-2.5 py-1.5 bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold rounded-xl transition items-center gap-1.5 shadow-sm">
            <i data-lucide="presentation" class="w-3.5 h-3.5 text-amber-400"></i>
            <span>العرض التقديمي</span>
          </a>

          <!-- Notification Bell -->
          <div class="relative">
            <button onclick="toggleNotificationDrawer()" class="p-2 rounded-xl bg-white hover:bg-neutral-100 text-neutral-700 relative border border-neutral-200 transition" title="الإشعارات">
              <i data-lucide="bell" class="w-4 h-4"></i>
              <span id="notification-badge" class="hidden absolute -top-1 -right-1 w-4 h-4 bg-amber-600 text-white rounded-full text-[10px] flex items-center justify-center font-bold">0</span>
            </button>
          </div>

          <!-- Documentation Link -->
          <a href="/docs.html" target="_blank" class="p-2 rounded-xl bg-white hover:bg-neutral-100 text-neutral-700 border border-neutral-200 transition hidden sm:flex items-center gap-1 text-xs font-bold" title="التوثيق الفني">
            <i data-lucide="book-open" class="w-4 h-4 text-[#0047AB]"></i>
            <span class="hidden md:inline">Docs</span>
          </a>

          <!-- Logout Button -->
          <a href="/" onclick="localStorage.removeItem('petrofleet_token');" class="p-2 rounded-xl bg-neutral-100 hover:bg-red-50 text-neutral-700 hover:text-red-700 border border-neutral-200 hover:border-red-200 transition flex items-center gap-1 text-xs font-bold" title="تسجيل الخروج">
            <i data-lucide="log-out" class="w-4 h-4"></i>
            <span class="hidden md:inline">خروج</span>
          </a>
        </div>

      </div>
    </div>
  </header>

  <!-- NOTIFICATION TOAST DRAWER (WHITE + BORDER) -->
  <div id="notification-drawer" class="fixed top-20 left-4 z-50 w-96 max-w-[90vw] bg-white border border-neutral-200 rounded-2xl shadow-xl p-4 hidden flex-col gap-2 transition-all">
    <div class="flex items-center justify-between pb-2 border-b border-neutral-200">
      <h3 class="font-bold text-sm text-neutral-900 flex items-center gap-2">
        <i data-lucide="bell-ring" class="w-4 h-4 text-[#0047AB]"></i>
        إشعارات التموين اللحظية (Push Alerts)
      </h3>
      <button onclick="toggleNotificationDrawer()" class="text-neutral-400 hover:text-neutral-900">
        <i data-lucide="x" class="w-4 h-4"></i>
      </button>
    </div>
    <div id="notification-list" class="max-h-80 overflow-y-auto flex flex-col gap-2 pt-2 text-xs text-neutral-700">
      <div class="text-neutral-400 text-center py-4">لا توجد إشعارات جديدة حالياً</div>
    </div>
  </div>

  <!-- MAIN CONTAINER -->
  <main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 lg:p-8 space-y-6">

    <!-- USER CONTEXT BANNER (CHARCOAL BLACK CONTRAST BAR) -->
    <div id="user-context-banner" class="bg-neutral-900 text-white p-4 sm:p-5 rounded-2xl border border-neutral-800 flex flex-wrap items-center justify-between gap-4 shadow-md">
      <div class="flex items-center gap-3.5">
        <div id="user-avatar" class="w-12 h-12 rounded-xl bg-[#0047AB] text-white flex items-center justify-center text-lg font-black shadow-sm">
          SA
        </div>
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h2 id="current-user-name" class="font-bold text-base text-white">المدير التنفيذي للنظام</h2>
            <span id="current-user-role-badge" class="px-2.5 py-0.5 text-xs font-bold rounded-md bg-white/10 text-amber-300 border border-white/15">
              صاحب النظام (Super Admin)
            </span>
          </div>
          <p id="current-user-sub" class="text-xs text-neutral-300 mt-0.5">تحكم شامل في كافة الشركات، المحطات، والتسعير</p>
        </div>
      </div>

      <!-- Financial Metric Pill -->
      <div id="header-balance-card" class="flex items-center gap-4 bg-white text-neutral-900 px-4 py-2.5 rounded-xl shadow-sm">
        <div>
          <div id="header-balance-title" class="text-[11px] text-neutral-500 font-bold">إجمالي مبيعات اليوم</div>
          <div id="header-balance-value" class="text-base font-black text-[#0047AB]">0.00 ج.م</div>
        </div>
        <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600">
          <i data-lucide="coins" class="w-4 h-4"></i>
        </div>
      </div>
    </div>

    <!-- VIEW 1: SUPER ADMIN MODULE -->
    <div id="view-super-admin" class="space-y-6 view-section">
      
      <!-- KPI Stats Grid (Pure White Cards) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm hover:border-neutral-300 transition">
          <div class="flex items-center justify-between text-neutral-500 mb-2">
            <span class="text-xs font-bold">إجمالي الشركات المسجلة</span>
            <i data-lucide="building" class="w-4 h-4 text-[#0047AB]"></i>
          </div>
          <div class="text-2xl font-black text-neutral-900" id="sa-total-companies">0</div>
          <div class="text-xs text-emerald-700 mt-1 flex items-center gap-1 font-bold">
            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
            <span id="sa-active-companies">0 شركة نشطة</span>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm hover:border-neutral-300 transition">
          <div class="flex items-center justify-between text-neutral-500 mb-2">
            <span class="text-xs font-bold">محطات الوقود العاملة</span>
            <i data-lucide="map-pin" class="w-4 h-4 text-neutral-900"></i>
          </div>
          <div class="text-2xl font-black text-neutral-900" id="sa-total-stations">0</div>
          <div class="text-xs text-neutral-500 mt-1">نطاق Geofence مراقب</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm hover:border-neutral-300 transition">
          <div class="flex items-center justify-between text-neutral-500 mb-2">
            <span class="text-xs font-bold">لترات الوقود المستهلكة اليوم</span>
            <i data-lucide="droplet" class="w-4 h-4 text-amber-600"></i>
          </div>
          <div class="text-2xl font-black text-[#0047AB]" id="sa-today-liters">0.00 L</div>
          <div class="text-xs text-neutral-500 mt-1" id="sa-today-tx-count">0 عملية تموين</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm hover:border-neutral-300 transition">
          <div class="flex items-center justify-between text-neutral-500 mb-2">
            <span class="text-xs font-bold">العمليات المشبوهة / خارج النطاق</span>
            <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
          </div>
          <div class="text-2xl font-black text-amber-700" id="sa-flagged-count">0</div>
          <div class="text-xs text-neutral-500 mt-1 font-semibold">تنبيهات Geofence نشطة</div>
        </div>

      </div>

      <!-- Super Admin Tabs -->
      <div class="border-b border-neutral-200 flex gap-2 overflow-x-auto bg-white px-4 pt-2 rounded-t-2xl border-x border-t">
        <button onclick="switchAdminTab('companies')" id="admin-tab-companies" class="admin-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap">
          الشركات والأرصدة
        </button>
        <button onclick="switchAdminTab('stations')" id="admin-tab-stations" class="admin-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">
          المحطات ونقاط البيع
        </button>
        <button onclick="switchAdminTab('fuel')" id="admin-tab-fuel" class="admin-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">
          أسعار الوقود والتاريخ
        </button>
        <button onclick="switchAdminTab('transactions')" id="admin-tab-transactions" class="admin-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">
          الرقابة اللحظية والمعاملات
        </button>
      </div>

      <!-- TAB CONTENT: COMPANIES -->
      <div id="admin-content-companies" class="admin-tab-content space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-lg text-neutral-900">إدارة الشركات المتعاقدة ونظم المحاسبة</h3>
          <button onclick="openModal('modal-add-company')" class="bg-[#0047AB] hover:bg-[#003380] text-white font-bold px-4 py-2 rounded-xl text-xs flex items-center gap-1.5 transition shadow-sm">
            <i data-lucide="plus" class="w-4 h-4"></i>
            إضافة شركة جديدة
          </button>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3.5">اسم الشركة</th>
                  <th class="p-3.5">نظام المحاسبة</th>
                  <th class="p-3.5">الرصيد الحالي</th>
                  <th class="p-3.5">الحد الائتماني</th>
                  <th class="p-3.5">السيارات</th>
                  <th class="p-3.5">السائقين</th>
                  <th class="p-3.5">الحالة</th>
                  <th class="p-3.5 text-center">إجراءات</th>
                </tr>
              </thead>
              <tbody id="sa-companies-table-body" class="divide-y divide-neutral-200 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB CONTENT: STATIONS -->
      <div id="admin-content-stations" class="admin-tab-content space-y-4 hidden">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-lg text-neutral-900">محطات الوقود وعمال الـ POS</h3>
          <div class="flex gap-2">
            <button onclick="openModal('modal-add-attendant')" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
              <i data-lucide="user-plus" class="w-4 h-4 text-amber-400"></i>
              تكويد عامل محطة
            </button>
            <button onclick="openModal('modal-add-station')" class="bg-[#0047AB] hover:bg-[#003380] text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
              <i data-lucide="plus" class="w-4 h-4"></i>
              إضافة محطة وقود
            </button>
          </div>
        </div>

        <div id="sa-stations-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <!-- Dynamically populated -->
        </div>
      </div>

      <!-- TAB CONTENT: FUEL -->
      <div id="admin-content-fuel" class="admin-tab-content space-y-4 hidden">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="font-bold text-lg text-neutral-900">تسعير الوقود والسجل التاريخي للأسعار</h3>
            <p class="text-xs text-neutral-500">تحديث الأسعار فوري ويوثق مع المستخدم والطابع الزمني لحماية العمليات السابقة</p>
          </div>
        </div>

        <div id="sa-fuel-types-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <!-- Dynamically populated -->
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-5 mt-6 shadow-sm">
          <h4 class="font-bold text-sm text-neutral-900 mb-3 flex items-center gap-2">
            <i data-lucide="history" class="w-4 h-4 text-[#0047AB]"></i>
            سجل التغييرات التاريخية لأسعار الوقود
          </h4>
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="text-neutral-500 font-bold border-b border-neutral-200">
                <tr>
                  <th class="pb-2">نوع الوقود</th>
                  <th class="pb-2">السعر الجديد للتر</th>
                  <th class="pb-2">تاريخ التفعيل</th>
                  <th class="pb-2">المسؤول عن التعديل</th>
                </tr>
              </thead>
              <tbody id="sa-fuel-history-table" class="divide-y divide-neutral-100 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB CONTENT: TRANSACTIONS MONITOR -->
      <div id="admin-content-transactions" class="admin-tab-content space-y-4 hidden">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-lg text-neutral-900">شاشة المراقبة اللحظية الشاملة لكافة المحطات</h3>
          <div class="flex items-center gap-2">
            <button onclick="loadSuperAdminTransactions(true)" class="bg-amber-50 border border-amber-300 text-amber-800 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-amber-100">
              عرض العمليات المشبوهة فقط
            </button>
            <button onclick="loadSuperAdminTransactions(false)" class="bg-neutral-900 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-neutral-800">
              عرض كافة العمليات
            </button>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3">كود المعاملة</th>
                  <th class="p-3">التاريخ والوقت</th>
                  <th class="p-3">الشركة</th>
                  <th class="p-3">السيارة واللوحة</th>
                  <th class="p-3">المحطة والعامل</th>
                  <th class="p-3">السائق</th>
                  <th class="p-3">نوع الوقود</th>
                  <th class="p-3">اللترات</th>
                  <th class="p-3">الإجمالي</th>
                  <th class="p-3">فحص Geofence</th>
                </tr>
              </thead>
              <tbody id="sa-transactions-table-body" class="divide-y divide-neutral-200 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

    <!-- VIEW 2: COMPANY ADMIN MODULE -->
    <div id="view-company-admin" class="space-y-6 view-section hidden">
      
      <!-- Company Liquidity & Quota Summary -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        
        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm">
          <div class="text-xs text-neutral-500 font-bold mb-1">الرصيد والحد المالي</div>
          <div id="ca-balance-display" class="text-2xl font-black text-[#0047AB]">0.00 ج.م</div>
          <div id="ca-billing-badge" class="text-xs text-neutral-500 mt-1">نظام المحاسبة</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm">
          <div class="text-xs text-neutral-500 font-bold mb-1">استهلاك الأسطول هذا الشهر</div>
          <div id="ca-month-liters" class="text-2xl font-black text-neutral-900">0.00 L</div>
          <div id="ca-month-cost" class="text-xs text-amber-700 mt-1 font-bold">0.00 ج.م إجمالي التكلفة</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm">
          <div class="text-xs text-neutral-500 font-bold mb-1">أسطول السيارات النشطة</div>
          <div id="ca-vehicles-count" class="text-2xl font-black text-neutral-900">0</div>
          <div id="ca-nfc-active-count" class="text-xs text-[#0047AB] mt-1 font-bold">0 شريحة NFC مفعلة</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm">
          <div class="text-xs text-neutral-500 font-bold mb-1">السائقون المعتمدون</div>
          <div id="ca-drivers-count" class="text-2xl font-black text-neutral-900">0</div>
          <div class="text-xs text-neutral-500 mt-1">محميون بكود PIN مشفر</div>
        </div>

      </div>

      <!-- Company Admin Tabs -->
      <div class="border-b border-neutral-200 flex gap-2 overflow-x-auto bg-white px-4 pt-2 rounded-t-2xl border-x border-t">
        <button onclick="switchCompanyTab('vehicles')" id="company-tab-vehicles" class="company-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap">
          إدارة السيارات وشرائح NFC
        </button>
        <button onclick="switchCompanyTab('drivers')" id="company-tab-drivers" class="company-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">
          إدارة السائقين وأكواد PIN
        </button>
        <button onclick="switchCompanyTab('transactions')" id="company-tab-transactions" class="company-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">
          سجل التموين اللحظي
        </button>
        <button onclick="switchCompanyTab('ledger')" id="company-tab-ledger" class="company-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">
          كشف الحساب المالي والتسويات
        </button>
      </div>

      <!-- TAB CONTENT: VEHICLES -->
      <div id="company-content-vehicles" class="company-tab-content space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-lg text-neutral-900">السيارات، الحصص، وربط بطاقات NFC</h3>
          <div class="flex gap-2">
            <button onclick="openModal('modal-bulk-import')" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
              <i data-lucide="file-spreadsheet" class="w-4 h-4 text-amber-400"></i>
              استيراد جماعي Excel
            </button>
            <button onclick="openModal('modal-add-vehicle')" class="bg-[#0047AB] hover:bg-[#003380] text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
              <i data-lucide="plus" class="w-4 h-4"></i>
              إضافة سيارة جديدة
            </button>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3.5">رقم اللوحة</th>
                  <th class="p-3.5">الموديل / النوع</th>
                  <th class="p-3.5">الوقود المسموح</th>
                  <th class="p-3.5">شريحة NFC والتشفير</th>
                  <th class="p-3.5">الحد الأقصى للعملية</th>
                  <th class="p-3.5">الحصة اليومية</th>
                  <th class="p-3.5">الحصة الشهرية</th>
                  <th class="p-3.5">المستهلك هذا الشهر</th>
                  <th class="p-3.5 text-center">إجراءات</th>
                </tr>
              </thead>
              <tbody id="ca-vehicles-table-body" class="divide-y divide-neutral-200 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB CONTENT: DRIVERS -->
      <div id="company-content-drivers" class="company-tab-content space-y-4 hidden">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="font-bold text-lg text-neutral-900">السائقون، أكواد الـ PIN، وصلاحيات القيادة</h3>
            <p class="text-xs text-neutral-500">تأمين كود السائق مع قفل آلي 15 دقيقة عند تكرار الخطأ 3 مرات</p>
          </div>
          <button onclick="openModal('modal-add-driver')" class="bg-[#0047AB] hover:bg-[#003380] text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
            <i data-lucide="plus" class="w-4 h-4"></i>
            إضافة سائق جديد
          </button>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3.5">اسم السائق</th>
                  <th class="p-3.5">رقم الهاتف</th>
                  <th class="p-3.5">الرقم القومي</th>
                  <th class="p-3.5">حالة الـ PIN والقفل</th>
                  <th class="p-3.5">السيارات المصرح بقيادتها</th>
                  <th class="p-3.5">إجمالي الرحلات</th>
                  <th class="p-3.5 text-center">إجراءات</th>
                </tr>
              </thead>
              <tbody id="ca-drivers-table-body" class="divide-y divide-neutral-200 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB CONTENT: COMPANY TRANSACTIONS -->
      <div id="company-content-transactions" class="company-tab-content space-y-4 hidden">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-lg text-neutral-900">سجل عمليات تموين أسطول الشركة</h3>
          <button onclick="exportCompanyTransactionsExcel()" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3 py-1.5 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
            <i data-lucide="download" class="w-4 h-4 text-amber-400"></i>
            تصدير تقرير Excel
          </button>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3">كود العملية</th>
                  <th class="p-3">التاريخ والوقت</th>
                  <th class="p-3">المحطة</th>
                  <th class="p-3">السيارة</th>
                  <th class="p-3">السائق</th>
                  <th class="p-3">نوع الوقود</th>
                  <th class="p-3">اللترات</th>
                  <th class="p-3">سعر اللتر</th>
                  <th class="p-3">المبلغ الإجمالي</th>
                </tr>
              </thead>
              <tbody id="ca-transactions-table-body" class="divide-y divide-neutral-200 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB CONTENT: COMPANY LEDGER -->
      <div id="company-content-ledger" class="company-tab-content space-y-4 hidden">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="font-bold text-lg text-neutral-900">كشف الحساب المالي وحركة الأرصدة (Ledger)</h3>
            <p class="text-xs text-neutral-500">توثيق دقيق لكل عملية شحن/إيداع أو خصم تموين مع الرصيد بعد الحركة</p>
          </div>
          <button onclick="window.print()" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3 py-1.5 rounded-xl text-xs flex items-center gap-1.5 shadow-sm">
            <i data-lucide="printer" class="w-4 h-4 text-amber-400"></i>
            طباعة كشف الحساب
          </button>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3.5">تاريخ الحركة</th>
                  <th class="p-3.5">نوع القيد</th>
                  <th class="p-3.5">المبلغ</th>
                  <th class="p-3.5">الرصيد بعد الحركة</th>
                  <th class="p-3.5">البيان والتفاصيل</th>
                  <th class="p-3.5">المرجع</th>
                </tr>
              </thead>
              <tbody id="ca-ledger-table-body" class="divide-y divide-neutral-200 text-neutral-700">
                <!-- Dynamically populated -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

    <!-- VIEW 3: STATION ATTENDANT HANDHELD POS APP -->
    <div id="view-attendant" class="view-section hidden flex justify-center py-4">
      
      <!-- Handheld POS Device Frame (White Screen + Charcoal Bezel + Cobalt Accents) -->
      <div class="w-full max-w-md bg-white border-[6px] border-neutral-900 rounded-[2.5rem] p-5 shadow-2xl relative flex flex-col gap-4 overflow-hidden">
        
        <!-- Hardware Speaker & Camera Cutout -->
        <div class="w-28 h-3.5 bg-neutral-900 rounded-full mx-auto mb-1 flex items-center justify-center gap-2">
          <span class="w-1.5 h-1.5 rounded-full bg-neutral-700"></span>
          <span class="w-8 h-1 bg-neutral-800 rounded-full"></span>
        </div>

        <!-- POS App Header -->
        <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
          <div>
            <div class="flex items-center gap-1.5 text-xs font-extrabold text-[#0047AB]">
              <i data-lucide="radio" class="w-3.5 h-3.5 animate-pulse"></i>
              <span id="pos-station-name">محطة بترومين - أجا (الدقهلية)</span>
            </div>
            <div class="text-[11px] text-neutral-500 mt-0.5 font-semibold" id="pos-attendant-name">العامل: محمود رجب</div>
          </div>
          <div class="text-left">
            <span class="px-2 py-0.5 text-[10px] bg-neutral-900 text-white rounded font-mono font-semibold">POS-ONLINE</span>
          </div>
        </div>

        <!-- GPS Geofence Hardware Status Pill -->
        <div id="pos-gps-pill" class="bg-neutral-50 border border-neutral-200 p-2.5 rounded-xl flex items-center justify-between text-xs">
          <div class="flex items-center gap-2">
            <i data-lucide="map-pin" class="w-4 h-4 text-[#0047AB]"></i>
            <div>
              <div class="font-bold text-neutral-900">نطاق المحطة الجغرافي (GPS)</div>
              <div id="pos-gps-coords" class="text-[10px] text-neutral-500 font-mono">30.0131, 31.4328 (المسافة: 12 متر)</div>
            </div>
          </div>
          <span id="pos-geofence-badge" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">داخل النطاق ✓</span>
        </div>

        <!-- STEP 1: NFC CARD SCANNER -->
        <div id="pos-step-scan" class="space-y-3">
          <div class="text-center py-5 bg-neutral-50 rounded-2xl border-2 border-dashed border-[#0047AB]/40 p-4 hover:border-[#0047AB] transition">
            <div class="w-16 h-16 rounded-full bg-blue-50 border border-blue-200 flex items-center justify-center mx-auto mb-3 text-[#0047AB] animate-pulse">
              <i data-lucide="nfc" class="w-8 h-8"></i>
            </div>
            <h4 class="font-extrabold text-sm text-neutral-900">جاهز لقراءة شريحة الـ NFC للسيارة</h4>
            <p class="text-xs text-neutral-500 mt-1">قرّب كارت أو ملصق السيارة المشفر (NTAG 424 DNA)</p>
          </div>

          <!-- Quick NFC Card Simulator Selector -->
          <div>
            <label class="block text-xs font-bold text-neutral-700 mb-1.5">اختر سيارة من الأسطول لمحاكاة مسح الكارت:</label>
            <select id="pos-demo-nfc-select" class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2.5 text-xs text-neutral-900 font-semibold focus:outline-none focus:border-[#0047AB]">
              <option value="NFC-424-DNA-001">ط س ر 4821 - تويوتا هايس (سولار) - شركة النور</option>
              <option value="NFC-424-DNA-002">ق د و 9154 - شيفروليه فان (بنزين 92) - شركة النور</option>
              <option value="NFC-424-DNA-003">ج هـ م 7332 - إيسوزو ديماكس (سولار) - شركة النور</option>
              <option value="NFC-424-DNA-004">ن ف ص 6612 - مرسيدس أكتروس نقل ثقيل (سولار) - أوراسكوم</option>
              <option value="NFC-424-DNA-005">ب ل ر 3309 - فورتشنر إشراف (بنزين 95) - أوراسكوم</option>
            </select>
          </div>

          <button onclick="executePosNfcScan()" id="btn-scan-nfc" class="w-full bg-[#0047AB] hover:bg-[#003380] text-white font-extrabold py-3 rounded-xl text-sm flex items-center justify-center gap-2 shadow-md transition">
            <i data-lucide="scan" class="w-4 h-4"></i>
            مسح الشريحة والتحقق من السيرفر
          </button>
        </div>

        <!-- STEP 2: VERIFIED DETAILS & FUELING INPUT (HIDDEN UNTIL SCAN) -->
        <div id="pos-step-fuel" class="space-y-3 hidden">
          
          <!-- Vehicle Verified Card -->
          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3.5 space-y-2">
            <div class="flex items-center justify-between">
              <div>
                <span class="text-[10px] text-neutral-500 font-bold">رقم اللوحة والشركة</span>
                <div class="text-base font-extrabold text-neutral-900 flex items-center gap-2">
                  <span id="pos-res-plate">ط س ر 4821</span>
                  <span class="text-xs px-2 py-0.5 rounded bg-neutral-900 text-white font-semibold" id="pos-res-company">شركة النور</span>
                </div>
              </div>
              <button onclick="resetPosScanner()" class="text-xs text-[#0047AB] font-bold hover:underline">مسح كارت آخر</button>
            </div>

            <!-- Locked Fuel Type & Quota -->
            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-neutral-200 text-xs">
              <div class="bg-white border border-neutral-200 p-2 rounded-xl">
                <span class="text-neutral-500 text-[10px] font-bold">نوع الوقود المعتمد (مقفل)</span>
                <div class="font-bold text-[#0047AB] flex items-center gap-1 mt-0.5">
                  <i data-lucide="lock" class="w-3 h-3 text-amber-600"></i>
                  <span id="pos-res-fuel-name">سولار</span>
                  <span class="text-[10px] text-neutral-500 font-normal">(<span id="pos-res-fuel-price">13.50</span> ج.م)</span>
                </div>
              </div>
              <div class="bg-white border border-neutral-200 p-2 rounded-xl">
                <span class="text-neutral-500 text-[10px] font-bold">الحد الأقصى المتاح</span>
                <div class="font-bold text-neutral-900 mt-0.5">
                  <span id="pos-res-max-liters">65.00</span> لتر
                </div>
              </div>
            </div>
          </div>

          <!-- Liters Input & Quick Presets -->
          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3.5 space-y-2">
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold text-neutral-800">أدخل عدد اللترات:</label>
              <span id="pos-total-calc" class="text-sm font-black text-[#0047AB]">0.00 ج.م</span>
            </div>

            <div class="flex items-center gap-2">
              <input type="number" id="pos-input-liters" step="0.5" min="1" max="1000" placeholder="مثال: 40" oninput="calculatePosTotal()" 
                class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-base font-extrabold text-neutral-900 text-center focus:outline-none focus:border-[#0047AB]">
              <span class="text-xs font-bold text-neutral-600 px-2">لتر</span>
            </div>

            <!-- Quick presets buttons -->
            <div class="flex gap-1.5 pt-1">
              <button onclick="setPosLiters(20)" class="flex-1 bg-white hover:bg-neutral-100 border border-neutral-200 text-xs py-1 rounded-lg font-bold text-neutral-800">20L</button>
              <button onclick="setPosLiters(40)" class="flex-1 bg-white hover:bg-neutral-100 border border-neutral-200 text-xs py-1 rounded-lg font-bold text-neutral-800">40L</button>
              <button onclick="setPosLiters(60)" class="flex-1 bg-white hover:bg-neutral-100 border border-neutral-200 text-xs py-1 rounded-lg font-bold text-neutral-800">60L</button>
              <button onclick="setPosLiters('max')" class="flex-1 bg-amber-50 text-amber-800 hover:bg-amber-100 text-xs py-1 rounded-lg font-bold border border-amber-300">الحد الأقصى</button>
            </div>
          </div>

          <!-- Driver Selection & Driver PIN Digital Pad -->
          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3.5 space-y-2">
            <label class="block text-xs font-bold text-neutral-800">اختر السائق المستلم:</label>
            <select id="pos-select-driver" class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs text-neutral-900 font-semibold focus:outline-none focus:border-[#0047AB]">
              <!-- Dynamically populated with eligible drivers -->
            </select>

            <div class="pt-2">
              <div class="flex items-center justify-between mb-1.5">
                <span class="text-xs font-bold text-neutral-800">إدخال كود السائق السري (Driver PIN):</span>
                <span class="text-[10px] text-amber-700 font-bold" id="pos-pin-attempts-note">حماية الإقرار الرقمي</span>
              </div>

              <!-- PIN display circles -->
              <div class="flex justify-center items-center gap-3 py-2 bg-white rounded-xl border border-neutral-300 mb-2">
                <input type="password" id="pos-input-pin" maxlength="6" readonly placeholder="• • • •" 
                  class="bg-transparent text-center text-xl font-mono tracking-[0.5em] text-[#0047AB] font-bold w-32 focus:outline-none">
              </div>

              <!-- Virtual Numeric Keypad for POS screen -->
              <div class="grid grid-cols-3 gap-1.5 text-sm font-bold">
                <button onclick="posAppendPin('1')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">1</button>
                <button onclick="posAppendPin('2')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">2</button>
                <button onclick="posAppendPin('3')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">3</button>
                <button onclick="posAppendPin('4')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">4</button>
                <button onclick="posAppendPin('5')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">5</button>
                <button onclick="posAppendPin('6')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">6</button>
                <button onclick="posAppendPin('7')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">7</button>
                <button onclick="posAppendPin('8')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">8</button>
                <button onclick="posAppendPin('9')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">9</button>
                <button onclick="posClearPin()" class="bg-amber-50 text-amber-800 border border-amber-200 py-2.5 rounded-xl text-xs font-bold">مسح</button>
                <button onclick="posAppendPin('0')" class="bg-white hover:bg-neutral-100 active:bg-neutral-900 active:text-white border border-neutral-200 py-2.5 rounded-xl text-neutral-900">0</button>
                <button onclick="posBackspacePin()" class="bg-neutral-900 hover:bg-neutral-800 py-2.5 rounded-xl flex items-center justify-center text-white">
                  <i data-lucide="delete" class="w-4 h-4"></i>
                </button>
              </div>

            </div>
          </div>

          <!-- Commit Action Button with Auto Idempotency Key -->
          <button onclick="executePosFuelingConfirm()" id="btn-confirm-fueling" class="w-full bg-neutral-900 hover:bg-[#0047AB] text-white font-black py-3 rounded-xl text-sm flex items-center justify-center gap-2 shadow-md transition">
            <i data-lucide="check-check" class="w-5 h-5 text-amber-400"></i>
            تأكيد التموين وخصم الرصيد لحظياً
          </button>
        </div>

        <!-- POS RECEIPT PRINTER POPUP (HIDDEN UNTIL CONFIRM) -->
        <div id="pos-receipt-modal" class="hidden absolute inset-0 bg-neutral-900/90 p-6 flex flex-col justify-between z-20 overflow-y-auto">
          <div class="bg-white text-neutral-900 p-5 rounded-2xl shadow-xl font-mono text-xs space-y-2.5">
            <div class="text-center pb-2 border-b-2 border-dashed border-neutral-300">
              <h3 class="font-extrabold text-sm text-[#0047AB]">بترو فليت - إيصال تموين رسمي</h3>
              <p class="text-[10px] text-neutral-500" id="receipt-station-name">محطة بترومين - أجا (الدقهلية)</p>
              <p class="text-[10px] text-neutral-700 font-bold" id="receipt-code">TX-20261130-9981</p>
            </div>

            <div class="space-y-1 text-[11px] pt-1">
              <div class="flex justify-between"><span>الشركة:</span><span id="receipt-company" class="font-bold">شركة النور</span></div>
              <div class="flex justify-between"><span>رقم اللوحة:</span><span id="receipt-plate" class="font-bold">ط س ر 4821</span></div>
              <div class="flex justify-between"><span>السائق:</span><span id="receipt-driver" class="font-bold">أحمد محمود</span></div>
              <div class="flex justify-between"><span>نوع الوقود:</span><span id="receipt-fuel" class="font-bold">سولار</span></div>
              <div class="flex justify-between"><span>سعر اللتر:</span><span id="receipt-unit-price">13.50 ج.م</span></div>
              <div class="flex justify-between"><span>الكمية:</span><span id="receipt-liters" class="font-bold">40.0 L</span></div>
            </div>

            <div class="pt-2 border-t-2 border-dashed border-neutral-300 flex justify-between text-sm font-extrabold">
              <span>الإجمالي المخصوم:</span>
              <span id="receipt-total" class="text-[#0047AB]">540.00 ج.م</span>
            </div>

            <div class="text-[10px] text-neutral-500 text-center pt-2">
              <div id="receipt-time">2026-11-30 14:30</div>
              <div class="mt-1">معتمد إلكترونياً عبر Driver PIN المشفر</div>
            </div>
          </div>

          <div class="flex gap-2 pt-4">
            <button onclick="closePosReceipt()" class="flex-1 bg-[#0047AB] hover:bg-[#003380] text-white font-bold py-2.5 rounded-xl text-xs">
              عملية جديدة
            </button>
            <button onclick="window.print()" class="bg-white hover:bg-neutral-100 text-neutral-900 font-bold px-4 py-2.5 rounded-xl text-xs flex items-center gap-1">
              <i data-lucide="printer" class="w-4 h-4"></i>
              طباعة
            </button>
          </div>
        </div>

      </div>

    </div>

  </main>

  <!-- MODALS (PURE WHITE + CHARCOAL + COBALT) -->

  <!-- Modal: Add Company -->
  <div id="modal-add-company" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-lg p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">تكويد شركة عميلة جديدة</h3>
        <button onclick="closeModal('modal-add-company')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-add-company" onsubmit="submitAddCompany(event)" class="space-y-3 text-xs">
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">اسم الشركة:</label>
          <input type="text" id="comp-name" required placeholder="مثال: شركة الأهرام للنقل" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 focus:outline-none focus:border-[#0047AB]">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">نظام المحاسبة:</label>
            <select id="comp-billing" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
              <option value="prepaid">رصيد مسبق الدفع (Prepaid)</option>
              <option value="postpaid">حد ائتماني آجل (Postpaid)</option>
            </select>
          </div>
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">الرصيد الافتتاحي / الحد الائتماني (ج.م):</label>
            <input type="number" id="comp-initial-balance" value="10000" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
          </div>
        </div>
        <div class="border-t border-neutral-200 pt-3">
          <span class="font-bold text-neutral-800 block mb-2">بيانات حساب مدير الأسطول (Company Admin):</span>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-neutral-600 mb-1">اسم المستخدم:</label>
              <input type="text" id="comp-admin-user" required placeholder="username" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
            </div>
            <div>
              <label class="block text-neutral-600 mb-1">كلمة المرور:</label>
              <input type="password" id="comp-admin-pass" required placeholder="password" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
            </div>
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-add-company')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">حفظ وتكويد الشركة</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Top-up Company Balance (Deposit) -->
  <div id="modal-deposit" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">إيداع وتغذية رصيد شركة</h3>
        <button onclick="closeModal('modal-deposit')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-deposit" onsubmit="submitDeposit(event)" class="space-y-3 text-xs">
        <input type="hidden" id="deposit-company-id">
        <div>
          <label class="block text-neutral-500 mb-1">الشركة:</label>
          <div id="deposit-company-name" class="font-bold text-sm text-neutral-900">شركة النور</div>
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">مبلغ الإيداع (ج.م):</label>
          <input type="number" id="deposit-amount" required step="100" min="100" placeholder="مثال: 25000" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-bold text-sm">
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">بيان الحركة / رقم الشيك أو التحويل:</label>
          <input type="text" id="deposit-desc" value="إيداع نقدي / تحويل بنكي لتغذية الرصيد" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-deposit')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">تأكيد الإيداع وإضافة الرصيد</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Add Station -->
  <div id="modal-add-station" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">إضافة محطة وقود جديدة</h3>
        <button onclick="closeModal('modal-add-station')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-add-station" onsubmit="submitAddStation(event)" class="space-y-3 text-xs">
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">اسم المحطة:</label>
          <input type="text" id="station-name" required placeholder="مثال: محطة التعاون - المعادي" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">كود المحطة:</label>
          <input type="text" id="station-code" required placeholder="STN-MAADI-04" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-mono">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">خط العرض (Latitude):</label>
            <input type="number" id="station-lat" step="0.0001" required value="29.9602" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-mono">
          </div>
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">خط الطول (Longitude):</label>
            <input type="number" id="station-lng" step="0.0001" required value="31.2569" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-mono">
          </div>
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">نصف قطر الـ Geofence (بالمتر):</label>
          <input type="number" id="station-radius" value="200" required class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-add-station')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">حفظ المحطة</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Add Attendant -->
  <div id="modal-add-attendant" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">تكويد حساب عامل محطة</h3>
        <button onclick="closeModal('modal-add-attendant')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-add-attendant" onsubmit="submitAddAttendant(event)" class="space-y-3 text-xs">
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">المحطة التابع لها:</label>
          <select id="attendant-station-select" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
            <!-- Dynamically populated -->
          </select>
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">اسم العامل بالكامل:</label>
          <input type="text" id="attendant-fullname" required placeholder="مثال: أحمد عبد الله" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">اسم المستخدم:</label>
            <input type="text" id="attendant-username" required placeholder="attendant1" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
          </div>
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">كلمة المرور:</label>
            <input type="password" id="attendant-password" required placeholder="••••••••" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-add-attendant')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">إنشاء حساب العامل</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Add Vehicle -->
  <div id="modal-add-vehicle" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">إضافة سيارة جديدة لأسطول الشركة</h3>
        <button onclick="closeModal('modal-add-vehicle')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-add-vehicle" onsubmit="submitAddVehicle(event)" class="space-y-3 text-xs">
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">رقم اللوحة المعدنية:</label>
          <input type="text" id="veh-plate" required placeholder="مثال: ر و ق 6241" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-bold">
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">موديل / طراز السيارة:</label>
          <input type="text" id="veh-model" required placeholder="مثال: مرسيدس سبرنتر فان 2024" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">نوع الوقود المسموح (حصري):</label>
          <select id="veh-fuel-type" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
            <option value="4">سولار (Diesel)</option>
            <option value="2">بنزين 92</option>
            <option value="3">بنزين 95</option>
            <option value="1">بنزين 80</option>
          </select>
        </div>
        <div class="grid grid-cols-3 gap-2">
          <div>
            <label class="block text-neutral-600 mb-1 text-[11px]">حد التموين الواحد:</label>
            <input type="number" id="veh-max-tx" value="80" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-1.5 text-neutral-900">
          </div>
          <div>
            <label class="block text-neutral-600 mb-1 text-[11px]">الحصة اليومية:</label>
            <input type="number" id="veh-daily" value="150" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-1.5 text-neutral-900">
          </div>
          <div>
            <label class="block text-neutral-600 mb-1 text-[11px]">الحصة الشهرية:</label>
            <input type="number" id="veh-monthly" value="2000" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-1.5 text-neutral-900">
          </div>
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">معرّف شريحة NFC (اختياري للربط الفوري):</label>
          <input type="text" id="veh-nfc-uid" placeholder="NFC-424-DNA-xxx" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-mono">
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-add-vehicle')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">حفظ السيارة</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Add Driver -->
  <div id="modal-add-driver" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">إضافة سائق وتعيين كود PIN</h3>
        <button onclick="closeModal('modal-add-driver')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-add-driver" onsubmit="submitAddDriver(event)" class="space-y-3 text-xs">
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">اسم السائق:</label>
          <input type="text" id="driver-name" required placeholder="مثال: سامح إبراهيم عبد الله" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">رقم الهاتف:</label>
            <input type="text" id="driver-phone" placeholder="010xxxxxxxx" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
          </div>
          <div>
            <label class="block text-neutral-800 mb-1 font-bold">كود PIN السري (4-6 أرقام):</label>
            <input type="password" id="driver-pin" required maxlength="6" pattern="[0-9]{4,6}" placeholder="مثال: 7890" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-[#0047AB] font-mono text-center font-bold tracking-widest">
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-add-driver')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">حفظ السائق وتشفير الـ PIN</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Bulk Excel Import -->
  <div id="modal-bulk-import" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-lg p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">استيراد جماعي للسيارات والسائقين (Excel Import)</h3>
        <button onclick="closeModal('modal-bulk-import')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <div class="space-y-3 text-xs">
        <p class="text-neutral-600">يمكنك رفع ملف Excel (.xlsx) أو إدخال بيانات سريعة بتنسيق JSON / جدول للاستيراد الفوري في قاعدة البيانات:</p>
        
        <div class="border-2 border-dashed border-neutral-300 rounded-xl p-4 text-center bg-neutral-50">
          <input type="file" id="bulk-excel-file" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleExcelFileUpload(event)">
          <button type="button" onclick="document.getElementById('bulk-excel-file').click()" class="bg-neutral-900 hover:bg-neutral-800 text-white px-4 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2">
            <i data-lucide="upload" class="w-4 h-4 text-amber-400"></i>
            اختر ملف Excel من جهازك
          </button>
          <div id="bulk-file-name" class="text-[11px] text-neutral-500 mt-2">أو حمّل نموذج بيانات تمهيدي جاهز بنقرة واحدة:</div>
        </div>

        <button type="button" onclick="loadSampleBulkData()" class="w-full bg-blue-50 hover:bg-blue-100 text-[#0047AB] py-2 rounded-xl text-xs font-bold border border-blue-200">
          تعبئة نموذج تجريبي (3 سيارات جديدة + 2 سائقين)
        </button>

        <textarea id="bulk-json-preview" rows="5" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl p-2.5 font-mono text-[11px] text-neutral-800" placeholder="معاينة البيانات قبل الإرسال..."></textarea>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-bulk-import')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="button" onclick="submitBulkImport()" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">تنفيذ الاستيراد في النظام</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Pair NFC Card -->
  <div id="modal-pair-nfc" class="fixed inset-0 bg-neutral-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-base">ربط وتشفير شريحة NFC للسيارة</h3>
        <button onclick="closeModal('modal-pair-nfc')" class="text-neutral-400 hover:text-neutral-900"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="form-pair-nfc" onsubmit="submitPairNfc(event)" class="space-y-3 text-xs">
        <input type="hidden" id="pair-vehicle-id">
        <div>
          <label class="block text-neutral-500 mb-1">السيارة:</label>
          <div id="pair-vehicle-plate" class="font-bold text-base text-neutral-900">ط س ر 4821</div>
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">معرّف الشريحة الجديد (NFC Tag UID):</label>
          <input type="text" id="pair-tag-uid" required placeholder="مثال: NFC-424-DNA-999" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900 font-mono font-bold">
        </div>
        <div>
          <label class="block text-neutral-800 mb-1 font-bold">بروتوكول الشريحة الأمني:</label>
          <select id="pair-tag-type" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-neutral-900">
            <option value="NTAG424_DNA">NTAG 424 DNA (تشفير AES-128 ومضاد للاستنساخ)</option>
            <option value="NTAG215">NTAG 213/215 (محمي بكلمة مرور)</option>
          </select>
        </div>
        <div class="flex justify-end gap-2 pt-3">
          <button type="button" onclick="closeModal('modal-pair-nfc')" class="px-4 py-2 bg-neutral-100 text-neutral-700 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-[#003380] font-bold text-white rounded-xl">ربط الشريحة وتفعيلها</button>
        </div>
      </form>
    </div>
  </div>

  <footer class="bg-white border-t border-neutral-200 py-4 text-center text-xs text-neutral-500">
    نظام بترو فليت المتكامل لإدارة ومراقبة تموين الأساطيل | <strong class="text-neutral-900">URCA - م. عبدالهادي العدوي</strong> &copy; 2026
  </footer>

  <script src="/app.js"></script>
</body>
</html>
