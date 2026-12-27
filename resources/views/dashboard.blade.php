<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>PETROFLEET | لوحة التشغيل</title>
  @vite('resources/css/app.css')
  @vite('resources/js/app.js')
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <link rel="stylesheet" href="/style.css">
</head>
<body data-company-id="{{ $companyId ?? '' }}" class="dashboard-page bg-neutral-50 text-neutral-900 min-h-screen flex flex-col selection:bg-[#0047AB] selection:text-white">

  <!-- MINIMAL TOP NAVBAR -->
  <header class="dashboard-topbar bg-white border-b border-neutral-200 sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      
      <!-- Brand -->
      <a href="/" class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-neutral-900 text-white flex items-center justify-center">
          <i class="fa-solid fa-gas-pump text-sm" aria-hidden="true"></i>
        </div>
        <div class="leading-none">
          <span class="font-black text-base text-neutral-900 block">PETROFLEET</span>
          <span class="text-[10px] font-bold text-[#0047AB]">بترومين أجا</span>
        </div>
      </a>

      <!-- Minimal Actions -->
      <div class="flex items-center gap-2">
        @if(auth()->user()?->hasRole('super_admin'))
          <a href="/admin" aria-label="إدارة النظام" title="إدارة النظام"
            class="inline-flex items-center gap-2 rounded-xl bg-[#0047AB] px-3 py-2 text-white hover:bg-blue-800 transition">
            <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i>
            <span class="hidden sm:inline text-xs font-bold">إدارة النظام</span>
          </a>
        @endif
        <button onclick="toggleNotificationDrawer()" title="الإشعارات" aria-label="الإشعارات"
          class="w-9 h-9 rounded-xl bg-white hover:bg-neutral-100 text-neutral-700 relative border border-neutral-200 flex items-center justify-center transition">
          <i class="fa-solid fa-bell text-sm" aria-hidden="true"></i>
          <span id="notification-badge" class="hidden absolute -top-1 -right-1 w-4 h-4 bg-amber-600 text-white rounded-full text-[10px] flex items-center justify-center font-bold">0</span>
        </button>
        <form method="POST" action="/logout" onsubmit="handleLogout(event)">
          @csrf
          <button type="submit" title="تسجيل الخروج" aria-label="تسجيل الخروج"
            class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl bg-neutral-100 hover:bg-red-50 text-neutral-700 hover:text-red-700 border border-neutral-200 text-xs font-bold transition">
            <i class="fa-solid fa-right-from-bracket text-sm" aria-hidden="true"></i>
            <span class="hidden sm:inline">خروج</span>
          </button>
        </form>
      </div>

    </div>
  </header>

  <!-- NOTIFICATION DRAWER -->
  <div id="notification-drawer" class="fixed top-20 left-4 z-50 w-80 max-w-[90vw] bg-white border border-neutral-200 rounded-2xl shadow-xl p-4 hidden flex-col gap-2">
    <div class="flex items-center justify-between pb-2 border-b border-neutral-200">
      <h3 class="font-bold text-xs text-neutral-900">الإشعارات اللحظية</h3>
      <button onclick="toggleNotificationDrawer()" class="text-neutral-400 hover:text-neutral-900" aria-label="إغلاق"><i class="fa-solid fa-xmark text-sm"></i></button>
    </div>
    <div id="notification-list" class="max-h-72 overflow-y-auto flex flex-col gap-2 pt-1 text-xs">
      <div class="text-neutral-400 text-center py-4">لا توجد إشعارات جديدة</div>
    </div>
  </div>

  <!-- MAIN CONTAINER -->
  <main class="dashboard-content flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 space-y-5">

    <!-- COMPACT CONTEXT BAR -->
    <div id="user-context-banner" class="bg-neutral-900 text-white px-5 py-4 rounded-2xl border border-neutral-800 shadow-xs flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div id="user-avatar" class="w-10 h-10 rounded-xl bg-[#0047AB] text-white flex items-center justify-center text-sm font-black">SA</div>
        <div>
          <div class="flex items-center gap-2">
            <h2 id="current-user-name" class="font-bold text-sm text-white">المدير التنفيذي للنظام</h2>
            <span id="current-user-role-badge" class="px-2 py-0.5 text-[11px] font-bold rounded bg-white/10 text-amber-300">Super Admin</span>
          </div>
          <p id="current-user-sub" class="text-[11px] text-neutral-400 mt-0.5">إدارة الشركات والمحطات والتسعير</p>
        </div>
      </div>

      <div id="header-balance-card" class="flex items-center gap-3 bg-white text-neutral-900 px-3.5 py-2 rounded-xl">
        <div>
          <div id="header-balance-title" class="text-[10px] text-neutral-500 font-bold">مبيعات اليوم</div>
          <div id="header-balance-value" class="text-sm font-black text-[#0047AB]">0.00 ج.م</div>
        </div>
        <i class="fa-solid fa-coins text-sm text-amber-600" aria-hidden="true"></i>
      </div>
    </div>

    <!-- VIEW 1: SUPER ADMIN -->
    <div id="view-super-admin" class="space-y-5 view-section">
      
      <!-- 4 Clean KPI Cards -->
      <div id="admin-overview-kpis" class="dashboard-kpis grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border border-neutral-200 rounded-2xl p-4">
          <span class="text-[11px] font-bold text-neutral-500">الشركات</span>
          <div class="text-2xl font-black text-neutral-900 mt-1" id="sa-total-companies">0</div>
          <div class="text-[11px] text-emerald-700 font-bold mt-1" id="sa-active-companies">0 نشطة</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4">
          <span class="text-[11px] font-bold text-neutral-500">المحطات</span>
          <div class="text-2xl font-black text-neutral-900 mt-1" id="sa-total-stations">0</div>
          <div class="text-[11px] text-neutral-400 mt-1">Geofence مفعل</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4">
          <span class="text-[11px] font-bold text-neutral-500">لترات اليوم</span>
          <div class="text-2xl font-black text-[#0047AB] mt-1" id="sa-today-liters">0.00 L</div>
          <div class="text-[11px] text-neutral-400 mt-1" id="sa-today-tx-count">0 عملية</div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4">
          <span class="text-[11px] font-bold text-neutral-500">تنبيهات النطاق</span>
          <div class="text-2xl font-black text-amber-700 mt-1" id="sa-flagged-count">0</div>
          <div class="text-[11px] text-neutral-400 mt-1">خارج المحطة</div>
        </div>
      </div>

      <!-- Tabs -->
      <div id="admin-main-tabs" class="dashboard-tabs border-b border-neutral-200 flex gap-2 overflow-x-auto bg-white px-4 pt-1.5 rounded-t-2xl border-x border-t">
        <button onclick="switchAdminTab('companies')" id="admin-tab-companies" class="admin-tab-btn px-4 py-2.5 text-xs font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap">الشركات</button>
        <button onclick="switchAdminTab('stations')" id="admin-tab-stations" class="admin-tab-btn px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">المحطات والعمال</button>
        <button onclick="switchAdminTab('fuel')" id="admin-tab-fuel" class="admin-tab-btn px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">أسعار الوقود</button>
        <button onclick="switchAdminTab('transactions')" id="admin-tab-transactions" class="admin-tab-btn px-4 py-2.5 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">سجل المعاملات</button>
      </div>

      <!-- TAB: COMPANIES -->
      <div id="admin-content-companies" class="admin-tab-content space-y-3">
        <!-- Companies List -->
        <div id="sa-companies-list-view" class="space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="font-bold text-sm text-neutral-900">الشركات المتعاقدة <span class="text-[11px] font-normal text-neutral-400 mr-1">(اضغط على الشركة للعرض)</span></h3>
            <button onclick="openModal('modal-add-company')" class="bg-[#0047AB] hover:bg-neutral-900 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              شركة جديدة
            </button>
          </div>

          <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-right text-xs">
                <thead class="bg-neutral-900 text-white font-bold">
                  <tr>
                    <th class="p-3">الشركة</th>
                    <th class="p-3">النظام</th>
                    <th class="p-3">الرصيد</th>
                    <th class="p-3">الحد الائتماني</th>
                    <th class="p-3">السيارات</th>
                    <th class="p-3">السائقين</th>
                    <th class="p-3">الحالة</th>
                    <th class="p-3 text-center">إجراء</th>
                  </tr>
                </thead>
                <tbody id="sa-companies-table-body" class="divide-y divide-neutral-200 text-neutral-700"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Single Company Detail View -->
        <div id="company-detail-page" class="company-detail-page hidden space-y-4">
          <div id="company-detail-loading" class="hidden rounded-2xl border border-neutral-200 bg-white p-6 text-center text-sm font-bold text-neutral-500" role="status">جارٍ تحميل بيانات الشركة...</div>
          <div id="company-detail-error" class="hidden rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700" role="alert"></div>
          <div id="sa-company-detail-view" class="space-y-4">
          <!-- Header Bar -->
          <div class="bg-white border border-neutral-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
              <button onclick="closeCompanyView()" class="px-3 py-1.5 rounded-xl bg-neutral-100 hover:bg-neutral-900 hover:text-white text-neutral-800 text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                <span>العودة للشركات</span>
              </button>
              <div>
                <div class="flex items-center gap-2">
                  <h3 id="cd-name" class="font-black text-base text-neutral-900">-</h3>
                  <span id="cd-billing-badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-[#0047AB] border border-blue-200">-</span>
                  <span id="cd-status-badge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-neutral-900 text-white">-</span>
                </div>
                <div id="cd-meta" class="text-[11px] text-neutral-500 mt-0.5">-</div>
              </div>
            </div>

            <div class="flex items-center gap-2">
              <button id="cd-btn-edit" type="button" aria-label="تعديل الحساب" title="تعديل الحساب" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-[#0047AB] transition hover:bg-blue-100">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
              </button>
              <button id="cd-btn-toggle-status" type="button" aria-label="تعطيل الشركة" title="تعطيل الشركة" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700 transition hover:bg-amber-100">
                <i class="fa-solid fa-ban" aria-hidden="true"></i>
              </button>
              <button id="cd-btn-archive" type="button" aria-label="حذف الشركة إلى الأرشيف" title="حذف الشركة إلى الأرشيف" class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-red-50 text-red-700 transition hover:bg-red-100">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
              </button>
              <button id="cd-btn-deposit" onclick="" class="px-3.5 py-2 rounded-xl bg-[#0047AB] hover:bg-neutral-900 text-white text-xs font-bold transition">تغذية رصيد</button>
            </div>
          </div>

          <!-- 4 Company KPI Cards -->
          <div class="dashboard-kpis grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white border border-neutral-200 rounded-2xl p-4">
              <span class="text-[11px] font-bold text-neutral-500">الرصيد الحالي</span>
              <div id="cd-balance" class="text-xl font-black text-[#0047AB] font-mono mt-1">0.00 ج.م</div>
              <div id="cd-credit-limit" class="text-[11px] text-neutral-400 mt-1">الحد: 0.00 ج.م</div>
            </div>
            <div class="bg-white border border-neutral-200 rounded-2xl p-4">
              <span class="text-[11px] font-bold text-neutral-500">استهلاك الشهر</span>
              <div id="cd-month-liters" class="text-xl font-black text-neutral-900 mt-1">0.0 L</div>
              <div id="cd-month-cost" class="text-[11px] text-amber-700 font-bold mt-1">0.00 ج.م</div>
            </div>
            <div class="bg-white border border-neutral-200 rounded-2xl p-4">
              <span class="text-[11px] font-bold text-neutral-500">السيارات</span>
              <div id="cd-vehicles-count" class="text-xl font-black text-neutral-900 mt-1">0</div>
              <div id="cd-nfc-count" class="text-[11px] text-[#0047AB] font-bold mt-1">0 NFC</div>
            </div>
            <div class="bg-white border border-neutral-200 rounded-2xl p-4">
              <span class="text-[11px] font-bold text-neutral-500">السائقون</span>
              <div id="cd-drivers-count" class="text-xl font-black text-neutral-900 mt-1">0</div>
              <div id="cd-tx-count" class="text-[11px] text-neutral-400 mt-1">0 عملية هذا الشهر</div>
            </div>
          </div>

          <!-- Company Detail Tabs -->
          <div class="dashboard-tabs border-b border-neutral-200 flex gap-2 overflow-x-auto bg-white px-4 pt-1.5 rounded-t-2xl border-x border-t">
            <button onclick="switchCompanyDetailTab('vehicles')" id="cd-tab-vehicles" class="cd-tab-btn px-4 py-2 text-xs font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap">السيارات</button>
            <button onclick="switchCompanyDetailTab('drivers')" id="cd-tab-drivers" class="cd-tab-btn px-4 py-2 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">السائقون</button>
            <button onclick="switchCompanyDetailTab('transactions')" id="cd-tab-transactions" class="cd-tab-btn px-4 py-2 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">العمليات</button>
            <button onclick="switchCompanyDetailTab('ledger')" id="cd-tab-ledger" class="cd-tab-btn px-4 py-2 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap">كشف الحساب</button>
          </div>

          <!-- Detail Tab: Vehicles -->
          <div id="cd-content-vehicles" class="cd-tab-content bg-white border border-neutral-200 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-right text-xs">
                <thead class="bg-neutral-900 text-white font-bold">
                  <tr>
                    <th class="p-3">اللوحة</th>
                    <th class="p-3">الطراز</th>
                    <th class="p-3">الوقود</th>
                    <th class="p-3">NFC</th>
                    <th class="p-3">يومي</th>
                    <th class="p-3">شهري</th>
                    <th class="p-3">المستهلك</th>
                    <th class="p-3 text-center">إجراء</th>
                  </tr>
                </thead>
                <tbody id="cd-vehicles-body" class="divide-y divide-neutral-200 text-neutral-700"></tbody>
              </table>
            </div>
          </div>

          <!-- Detail Tab: Drivers -->
          <div id="cd-content-drivers" class="cd-tab-content bg-white border border-neutral-200 rounded-2xl overflow-hidden hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-right text-xs">
                <thead class="bg-neutral-900 text-white font-bold">
                  <tr>
                    <th class="p-3">الاسم</th>
                    <th class="p-3">الهاتف</th>
                    <th class="p-3">الحالة</th>
                    <th class="p-3">الرحلات</th>
                    <th class="p-3 text-center">إجراء</th>
                  </tr>
                </thead>
                <tbody id="cd-drivers-body" class="divide-y divide-neutral-200 text-neutral-700"></tbody>
              </table>
            </div>
          </div>

          <!-- Detail Tab: Transactions -->
          <div id="cd-content-transactions" class="cd-tab-content bg-white border border-neutral-200 rounded-2xl overflow-hidden hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-right text-xs">
                <thead class="bg-neutral-900 text-white font-bold">
                  <tr>
                    <th class="p-3">الكود</th>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">المحطة</th>
                    <th class="p-3">السيارة</th>
                    <th class="p-3">السائق</th>
                    <th class="p-3">اللترات</th>
                    <th class="p-3">الإجمالي</th>
                    <th class="p-3 text-center">إجراء</th>
                  </tr>
                </thead>
                <tbody id="cd-transactions-body" class="divide-y divide-neutral-200 text-neutral-700"></tbody>
              </table>
            </div>
          </div>

          <!-- Detail Tab: Ledger -->
          <div id="cd-content-ledger" class="cd-tab-content bg-white border border-neutral-200 rounded-2xl overflow-hidden hidden">
            <div class="overflow-x-auto">
              <table class="w-full text-right text-xs">
                <thead class="bg-neutral-900 text-white font-bold">
                  <tr>
                    <th class="p-3">التاريخ</th>
                    <th class="p-3">النوع</th>
                    <th class="p-3">المبلغ</th>
                    <th class="p-3">الرصيد بعد</th>
                    <th class="p-3">البيان</th>
                    <th class="p-3 text-center">إجراء</th>
                  </tr>
                </thead>
                <tbody id="cd-ledger-body" class="divide-y divide-neutral-200 text-neutral-700"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB: STATIONS -->
      <div id="admin-content-stations" class="admin-tab-content space-y-3 hidden">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-sm text-neutral-900">المحطات وعمال نقاط البيع</h3>
          <div class="flex gap-2">
            <button onclick="openModal('modal-add-attendant')" class="bg-neutral-900 text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5">
              <i data-lucide="user-plus" class="w-3.5 h-3.5 text-amber-400"></i>
              إضافة عامل
            </button>
            <button onclick="openModal('modal-add-station')" class="bg-[#0047AB] text-white font-bold px-3 py-2 rounded-xl text-xs flex items-center gap-1.5">
              <i data-lucide="plus" class="w-3.5 h-3.5"></i>
              إضافة محطة
            </button>
          </div>
        </div>
        <div id="sa-stations-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>
      </div>

      <!-- TAB: FUEL -->
      <div id="admin-content-fuel" class="admin-tab-content space-y-4 hidden">
        <h3 class="font-bold text-sm text-neutral-900">تسعير الوقود الرسمي</h3>
        <div id="sa-fuel-types-grid" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5"></div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4">
          <h4 class="font-bold text-xs text-neutral-900 mb-3">السجل التاريخي للأسعار</h4>
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="text-neutral-500 font-bold border-b border-neutral-200">
                <tr>
                  <th class="pb-2">الوقود</th>
                  <th class="pb-2">السعر</th>
                  <th class="pb-2">التاريخ</th>
                  <th class="pb-2">المسؤول</th>
                  <th class="pb-2 text-center">إجراء</th>
                </tr>
              </thead>
              <tbody id="sa-fuel-history-table" class="divide-y divide-neutral-100 text-neutral-700"></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB: TRANSACTIONS -->
      <div id="admin-content-transactions" class="admin-tab-content space-y-3 hidden">
        <div class="flex items-center justify-between">
          <h3 class="font-bold text-sm text-neutral-900">الرقابة اللحظية على العمليات</h3>
          <div class="flex gap-2">
            <button onclick="loadSuperAdminTransactions(true)" class="bg-amber-50 border border-amber-300 text-amber-800 px-3 py-1.5 rounded-lg text-xs font-bold">المشبوهة فقط</button>
            <button onclick="loadSuperAdminTransactions(false)" class="bg-neutral-900 text-white px-3 py-1.5 rounded-lg text-xs font-bold">الكل</button>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
              <thead class="bg-neutral-900 text-white font-bold">
                <tr>
                  <th class="p-3">الكود</th>
                  <th class="p-3">الوقت</th>
                  <th class="p-3">الشركة</th>
                  <th class="p-3">السيارة</th>
                  <th class="p-3">المحطة</th>
                  <th class="p-3">السائق</th>
                  <th class="p-3">الوقود</th>
                  <th class="p-3">اللترات</th>
                  <th class="p-3">الإجمالي</th>
                  <th class="p-3">Geofence</th>
                  <th class="p-3 text-center">إجراء</th>
                </tr>
              </thead>
              <tbody id="sa-transactions-table-body" class="divide-y divide-neutral-200 text-neutral-700"></tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

    </div>

    <!-- VIEW 2: COMPANY ADMIN -->
    <div id="view-company-admin" class="space-y-5 view-section hidden">
      
      <!-- 4 KPI Cards -->
      <div class="dashboard-kpis grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white border border-neutral-200 rounded-2xl p-4 sm:p-5 shadow-xs hover:border-blue-200 transition flex items-start justify-between gap-3">
          <div>
            <span class="text-[11px] font-bold text-neutral-500">الرصيد المتاح</span>
            <div id="ca-balance-display" class="text-2xl font-black text-[#0047AB] mt-1.5 tracking-tight">0.00 ج.م</div>
            <div id="ca-billing-badge" class="text-[11px] text-neutral-500 mt-1.5 font-medium">الحساب</div>
          </div>
          <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0047AB] border border-blue-100 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-wallet text-sm" aria-hidden="true"></i>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 sm:p-5 shadow-xs hover:border-amber-200 transition flex items-start justify-between gap-3">
          <div>
            <span class="text-[11px] font-bold text-neutral-500">استهلاك الشهر</span>
            <div id="ca-month-liters" class="text-2xl font-black text-neutral-900 mt-1.5 tracking-tight">0.0 لتر</div>
            <div id="ca-month-cost" class="text-[11px] text-amber-700 font-bold mt-1.5">0.00 ج.م</div>
          </div>
          <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-gas-pump text-sm" aria-hidden="true"></i>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 sm:p-5 shadow-xs hover:border-neutral-300 transition flex items-start justify-between gap-3">
          <div>
            <span class="text-[11px] font-bold text-neutral-500">السيارات</span>
            <div id="ca-vehicles-count" class="text-2xl font-black text-neutral-900 mt-1.5 tracking-tight">0</div>
            <div id="ca-nfc-active-count" class="text-[11px] text-[#0047AB] font-bold mt-1.5">0 شريحة NFC</div>
          </div>
          <div class="w-10 h-10 rounded-xl bg-neutral-100 text-neutral-800 border border-neutral-200 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-car text-sm" aria-hidden="true"></i>
          </div>
        </div>

        <div class="bg-white border border-neutral-200 rounded-2xl p-4 sm:p-5 shadow-xs hover:border-neutral-300 transition flex items-start justify-between gap-3">
          <div>
            <span class="text-[11px] font-bold text-neutral-500">السائقون</span>
            <div id="ca-drivers-count" class="text-2xl font-black text-neutral-900 mt-1.5 tracking-tight">0</div>
            <div class="text-[11px] text-neutral-500 mt-1.5 font-medium">كود PIN مشفر</div>
          </div>
          <div class="w-10 h-10 rounded-xl bg-neutral-100 text-neutral-800 border border-neutral-200 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-id-card text-sm" aria-hidden="true"></i>
          </div>
        </div>
      </div>

      <!-- Unified Workspace Card -->
      <div class="bg-white border border-neutral-200 rounded-2xl shadow-xs overflow-hidden">
        <!-- Segmented Pill Tabs -->
        <div class="bg-neutral-50/80 border-b border-neutral-200 px-4 py-3 flex items-center gap-2 overflow-x-auto">
          <button onclick="switchCompanyTab('vehicles')" id="company-tab-vehicles" class="company-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold bg-[#0047AB] text-white shadow-xs whitespace-nowrap transition">
            <i class="fa-solid fa-car text-[11px]" aria-hidden="true"></i>
            السيارات والـ NFC
          </button>
          <button onclick="switchCompanyTab('drivers')" id="company-tab-drivers" class="company-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold text-neutral-600 hover:bg-neutral-200/60 hover:text-neutral-900 whitespace-nowrap transition">
            <i class="fa-solid fa-users text-[11px]" aria-hidden="true"></i>
            السائقون
          </button>
          <button onclick="switchCompanyTab('transactions')" id="company-tab-transactions" class="company-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold text-neutral-600 hover:bg-neutral-200/60 hover:text-neutral-900 whitespace-nowrap transition">
            <i class="fa-solid fa-receipt text-[11px]" aria-hidden="true"></i>
            سجل التموين
          </button>
          <button onclick="switchCompanyTab('ledger')" id="company-tab-ledger" class="company-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold text-neutral-600 hover:bg-neutral-200/60 hover:text-neutral-900 whitespace-nowrap transition">
            <i class="fa-solid fa-file-invoice-dollar text-[11px]" aria-hidden="true"></i>
            كشف الحساب
          </button>
        </div>

        <div class="p-4 sm:p-5">
          <!-- TAB: VEHICLES -->
          <div id="company-content-vehicles" class="company-tab-content space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="font-bold text-sm text-neutral-900">أسطول السيارات</h3>
                <p class="text-[11px] text-neutral-500 mt-0.5">إدارة المركبات، حدود الاستهلاك، وشرائح NFC / QR</p>
              </div>
              <div class="flex items-center gap-2">
                <button onclick="openModal('modal-bulk-import')" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition">
                  <i class="fa-solid fa-file-excel text-xs text-amber-400" aria-hidden="true"></i>
                  استيراد Excel
                </button>
                <button onclick="openModal('modal-add-vehicle')" class="bg-[#0047AB] hover:bg-blue-800 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition">
                  <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                  سيارة جديدة
                </button>
              </div>
            </div>

            <div class="border border-neutral-200 rounded-xl overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                  <thead class="bg-neutral-900 text-white font-bold">
                    <tr>
                      <th class="p-3">اللوحة</th>
                      <th class="p-3">الطراز</th>
                      <th class="p-3">الوقود</th>
                      <th class="p-3">NFC</th>
                      <th class="p-3 text-center">QR</th>
                      <th class="p-3">حد العملية</th>
                      <th class="p-3">يومي</th>
                      <th class="p-3">شهري</th>
                      <th class="p-3">المستهلك</th>
                      <th class="p-3 text-center">إجراء</th>
                    </tr>
                  </thead>
                  <tbody id="ca-vehicles-table-body" class="divide-y divide-neutral-200 text-neutral-700 bg-white"></tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- TAB: DRIVERS -->
          <div id="company-content-drivers" class="company-tab-content space-y-4 hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="font-bold text-sm text-neutral-900">السائقون وأكواد الـ PIN</h3>
                <p class="text-[11px] text-neutral-500 mt-0.5">تحديد صلاحيات المركبات وإدارة أكواد التحقق للسائقين</p>
              </div>
              <button onclick="openAddDriverModal()" class="bg-[#0047AB] hover:bg-blue-800 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                سائق جديد
              </button>
            </div>

            <div class="border border-neutral-200 rounded-xl overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                  <thead class="bg-neutral-900 text-white font-bold">
                    <tr>
                      <th class="p-3">الاسم</th>
                      <th class="p-3">الهاتف</th>
                      <th class="p-3">الرقم القومي</th>
                      <th class="p-3">الحالة</th>
                      <th class="p-3">الصلاحية</th>
                      <th class="p-3">الرحلات</th>
                      <th class="p-3 text-center">إجراء</th>
                    </tr>
                  </thead>
                  <tbody id="ca-drivers-table-body" class="divide-y divide-neutral-200 text-neutral-700 bg-white"></tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- TAB: COMPANY TRANSACTIONS -->
          <div id="company-content-transactions" class="company-tab-content space-y-4 hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="font-bold text-sm text-neutral-900">سجل التموين</h3>
                <p class="text-[11px] text-neutral-500 mt-0.5">متابعة عمليات التموين اللحظية بالمحطات</p>
              </div>
              <button onclick="exportCompanyTransactionsExcel()" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition">
                <i class="fa-solid fa-download text-xs text-amber-400" aria-hidden="true"></i>
                تصدير Excel
              </button>
            </div>

            <div class="border border-neutral-200 rounded-xl overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                  <thead class="bg-neutral-900 text-white font-bold">
                    <tr>
                      <th class="p-3">الكود</th>
                      <th class="p-3">التاريخ</th>
                      <th class="p-3">المحطة</th>
                      <th class="p-3">السيارة</th>
                      <th class="p-3">السائق</th>
                      <th class="p-3">الوقود</th>
                      <th class="p-3">اللترات</th>
                      <th class="p-3">السعر</th>
                      <th class="p-3">الإجمالي</th>
                      <th class="p-3 text-center">إجراء</th>
                    </tr>
                  </thead>
                  <tbody id="ca-transactions-table-body" class="divide-y divide-neutral-200 text-neutral-700 bg-white"></tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- TAB: COMPANY LEDGER -->
          <div id="company-content-ledger" class="company-tab-content space-y-4 hidden">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="font-bold text-sm text-neutral-900">كشف الحساب المالي</h3>
                <p class="text-[11px] text-neutral-500 mt-0.5">حركة الإيداعات والخصومات والرصيد التراكمي</p>
              </div>
              <button onclick="window.print()" class="bg-neutral-900 hover:bg-neutral-800 text-white font-bold px-3.5 py-2 rounded-xl text-xs flex items-center gap-1.5 transition">
                <i class="fa-solid fa-print text-xs text-amber-400" aria-hidden="true"></i>
                طباعة
              </button>
            </div>

            <div class="border border-neutral-200 rounded-xl overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                  <thead class="bg-neutral-900 text-white font-bold">
                    <tr>
                      <th class="p-3">التاريخ</th>
                      <th class="p-3">النوع</th>
                      <th class="p-3">المبلغ</th>
                      <th class="p-3">الرصيد بعد</th>
                      <th class="p-3">البيان</th>
                      <th class="p-3">المرجع</th>
                      <th class="p-3 text-center">إجراء</th>
                    </tr>
                  </thead>
                  <tbody id="ca-ledger-table-body" class="divide-y divide-neutral-200 text-neutral-700 bg-white"></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- VIEW 3: STATION ATTENDANT POS -->
    <div id="view-attendant" class="view-section hidden flex flex-col items-center gap-3 py-4">
      <a href="/worker/app" class="w-full max-w-md bg-[#0047AB] hover:bg-neutral-900 text-white font-extrabold py-3 px-4 rounded-2xl text-xs flex items-center justify-center gap-2 shadow-sm transition">
        <i data-lucide="smartphone" class="w-4 h-4 text-amber-300"></i>
        فتح تطبيق العامل الكامل (NFC / QR / يدوي)
      </a>

      <div class="w-full max-w-md bg-white border-[6px] border-neutral-900 rounded-[2.5rem] p-5 shadow-xl relative flex flex-col gap-4 overflow-hidden">
        
        <div class="w-24 h-3 bg-neutral-900 rounded-full mx-auto"></div>

        <!-- POS Header -->
        <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
          <div>
            <div class="text-xs font-extrabold text-[#0047AB]" id="pos-station-name">محطة بترومين - أجا</div>
            <div class="text-[11px] text-neutral-500" id="pos-attendant-name">العامل: محمود رجب</div>
          </div>
          <span class="px-2 py-0.5 text-[10px] bg-neutral-900 text-white rounded font-mono font-bold">POS</span>
        </div>

        <!-- GPS Pill -->
        <div id="pos-gps-pill" class="bg-neutral-50 border border-neutral-200 px-3 py-2 rounded-xl flex items-center justify-between text-xs">
          <div class="flex items-center gap-2">
            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#0047AB]"></i>
            <span id="pos-gps-coords" class="text-[10px] text-neutral-600 font-mono">الموقع غير متاح</span>
          </div>
          <span id="pos-geofence-badge" class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold">GPS مطلوب</span>
        </div>

        <!-- STEP 1: SCAN (NFC / QR / MANUAL) -->
        <div id="pos-step-scan" class="space-y-3">
          <div class="grid grid-cols-3 gap-1.5 bg-neutral-100 p-1 rounded-xl text-xs font-bold">
            <button type="button" onclick="switchPosMode('nfc')" id="pos-mode-nfc" class="py-1.5 rounded-lg bg-[#0047AB] text-white transition">NFC</button>
            <button type="button" onclick="switchPosMode('qr')" id="pos-mode-qr" class="py-1.5 rounded-lg text-neutral-700 transition">QR</button>
            <button type="button" onclick="switchPosMode('manual')" id="pos-mode-manual" class="py-1.5 rounded-lg text-neutral-700 transition">يدوي</button>
          </div>

          <div id="pos-panel-nfc" class="space-y-2.5">
            <div class="text-center py-4 bg-neutral-50 rounded-2xl border-2 border-dashed border-[#0047AB]/40 p-3">
              <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center mx-auto mb-2 text-[#0047AB]">
                <i data-lucide="nfc" class="w-6 h-6"></i>
              </div>
              <h4 class="font-extrabold text-xs text-neutral-900">قرّب كارت NFC أو أدخل UID</h4>
            </div>
            <input type="text" id="pos-nfc-uid-input" value="NFC-424-DNA-001" placeholder="NFC-424-DNA-001"
              class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-neutral-900">
            <select id="pos-demo-nfc-select" onchange="document.getElementById('pos-nfc-uid-input').value = this.value" class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs text-neutral-900 font-bold">
              <option value="NFC-424-DNA-001">ط س ر 4821 — سولار (شركة النور)</option>
              <option value="NFC-424-DNA-002">ق د و 9154 — بنزين 92 (شركة النور)</option>
              <option value="NFC-424-DNA-003">ج هـ م 7332 — سولار (شركة النور)</option>
              <option value="NFC-424-DNA-004">ن ف ص 6612 — سولار (أوراسكوم)</option>
              <option value="NFC-424-DNA-005">ب ل ر 3309 — بنزين 95 (أوراسكوم)</option>
            </select>
          </div>

          <div id="pos-panel-qr" class="space-y-2.5 hidden">
            <div class="text-center py-4 bg-neutral-50 rounded-2xl border-2 border-dashed border-[#0047AB]/40 p-3">
              <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center mx-auto mb-2 text-[#0047AB]">
                <i data-lucide="qr-code" class="w-6 h-6"></i>
              </div>
              <h4 class="font-extrabold text-xs text-neutral-900">أدخل أو امسح رمز QR للسيارة</h4>
            </div>
            <input type="text" id="pos-qr-payload-input" placeholder="PETROFLEET:VEH:1:... أو رقم اللوحة"
              class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2.5 text-xs font-mono font-bold text-neutral-900">
          </div>

          <div id="pos-panel-manual" class="space-y-2.5 hidden">
            <div class="text-center py-4 bg-neutral-50 rounded-2xl border-2 border-dashed border-[#0047AB]/40 p-3">
              <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center mx-auto mb-2 text-[#0047AB]">
                <i data-lucide="keyboard" class="w-6 h-6"></i>
              </div>
              <h4 class="font-extrabold text-xs text-neutral-900">أدخل رقم لوحة السيارة يدوياً</h4>
            </div>
            <input type="text" id="pos-manual-plate-input" placeholder="مثال: ط س ر 4821"
              class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2.5 text-xs font-bold text-neutral-900">
          </div>

          <button onclick="executePosNfcScan()" id="btn-scan-nfc" class="w-full bg-[#0047AB] hover:bg-neutral-900 text-white font-extrabold py-3 rounded-xl text-sm flex items-center justify-center gap-2 transition">
            <i data-lucide="scan" class="w-4 h-4"></i>
            التحقق من السيارة
          </button>
        </div>

        <!-- STEP 2: FUEL & PIN -->
        <div id="pos-step-fuel" class="space-y-3 hidden">
          
          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3 space-y-2">
            <div class="flex items-center justify-between">
              <div>
                <div class="text-sm font-black text-neutral-900" id="pos-res-plate">ط س ر 4821</div>
                <div class="text-[11px] text-[#0047AB] font-bold" id="pos-res-company">شركة النور</div>
              </div>
              <button onclick="resetPosScanner()" class="text-[11px] text-neutral-500 hover:text-neutral-900 font-bold">تغيير</button>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-neutral-200 text-xs">
              <div class="bg-white border border-neutral-200 p-2 rounded-xl">
                <span class="text-neutral-400 text-[10px] block">الوقود (مقفل)</span>
                <span class="font-bold text-[#0047AB]" id="pos-res-fuel-name">سولار</span>
                <span class="text-[10px] text-neutral-500">(<span id="pos-res-fuel-price">13.50</span>)</span>
              </div>
              <div class="bg-white border border-neutral-200 p-2 rounded-xl">
                <span class="text-neutral-400 text-[10px] block">الحد المتاح</span>
                <span class="font-bold text-neutral-900"><span id="pos-res-max-liters">65</span> لتر</span>
              </div>
            </div>
          </div>

          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3 space-y-2">
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold text-neutral-700">اللترات:</span>
              <span id="pos-total-calc" class="text-sm font-black text-[#0047AB]">0.00 ج.م</span>
            </div>

            <input type="number" id="pos-input-liters" step="0.5" min="1" max="1000" placeholder="0" oninput="calculatePosTotal()"
              class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-base font-black text-neutral-900 text-center focus:outline-none focus:border-[#0047AB]">

            <div class="flex gap-1.5">
              <button onclick="setPosLiters(20)" class="flex-1 bg-white border border-neutral-200 text-xs py-1 rounded-lg font-bold">20L</button>
              <button onclick="setPosLiters(40)" class="flex-1 bg-white border border-neutral-200 text-xs py-1 rounded-lg font-bold">40L</button>
              <button onclick="setPosLiters(60)" class="flex-1 bg-white border border-neutral-200 text-xs py-1 rounded-lg font-bold">60L</button>
              <button onclick="setPosLiters('max')" class="flex-1 bg-amber-50 text-amber-800 border border-amber-200 text-xs py-1 rounded-lg font-bold">الحد</button>
            </div>
          </div>

          <div class="bg-neutral-50 border border-neutral-200 rounded-2xl p-3 space-y-2">
            <select id="pos-select-driver" class="w-full bg-white border border-neutral-300 rounded-xl px-3 py-2 text-xs text-neutral-900 font-bold"></select>

            <input type="password" id="pos-input-pin" maxlength="6" readonly placeholder="PIN السائق"
              class="w-full bg-white border border-neutral-300 rounded-xl py-2 text-center text-lg font-mono tracking-[0.4em] text-[#0047AB] font-bold">

            <div class="grid grid-cols-3 gap-1.5 text-sm font-bold">
              <button onclick="posAppendPin('1')" class="bg-white border border-neutral-200 py-2 rounded-xl">1</button>
              <button onclick="posAppendPin('2')" class="bg-white border border-neutral-200 py-2 rounded-xl">2</button>
              <button onclick="posAppendPin('3')" class="bg-white border border-neutral-200 py-2 rounded-xl">3</button>
              <button onclick="posAppendPin('4')" class="bg-white border border-neutral-200 py-2 rounded-xl">4</button>
              <button onclick="posAppendPin('5')" class="bg-white border border-neutral-200 py-2 rounded-xl">5</button>
              <button onclick="posAppendPin('6')" class="bg-white border border-neutral-200 py-2 rounded-xl">6</button>
              <button onclick="posAppendPin('7')" class="bg-white border border-neutral-200 py-2 rounded-xl">7</button>
              <button onclick="posAppendPin('8')" class="bg-white border border-neutral-200 py-2 rounded-xl">8</button>
              <button onclick="posAppendPin('9')" class="bg-white border border-neutral-200 py-2 rounded-xl">9</button>
              <button onclick="posClearPin()" class="bg-amber-50 text-amber-800 border border-amber-200 py-2 rounded-xl text-xs">مسح</button>
              <button onclick="posAppendPin('0')" class="bg-white border border-neutral-200 py-2 rounded-xl">0</button>
              <button onclick="posBackspacePin()" class="bg-neutral-900 text-white py-2 rounded-xl flex items-center justify-center"><i data-lucide="delete" class="w-4 h-4"></i></button>
            </div>
          </div>

          <button onclick="executePosFuelingConfirm()" id="btn-confirm-fueling" class="w-full bg-neutral-900 hover:bg-[#0047AB] text-white font-black py-3 rounded-xl text-sm flex items-center justify-center gap-2 transition">
            <i data-lucide="check-check" class="w-4 h-4 text-amber-400"></i>
            تأكيد التموين
          </button>
        </div>

        <!-- ODOMETER MODAL -->
        <div id="pos-odometer-modal" class="hidden absolute inset-0 bg-neutral-900/90 p-5 flex flex-col justify-center z-20">
          <div class="bg-white text-neutral-900 p-4 rounded-2xl space-y-3">
            <div class="flex items-center justify-between border-b border-neutral-200 pb-2">
              <h4 class="font-black text-xs text-neutral-900">تأكيد العملية بصورة العداد</h4>
              <button type="button" onclick="closePosOdometerModal()" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-[11px] font-bold text-neutral-600">التقط أو ارفع صورة العداد لإتمام الخصم</span>
              <button type="button" id="pos-odometer-clear" onclick="posClearOdometerPhoto()" class="hidden text-[11px] font-bold text-red-600">حذف</button>
            </div>
            <label for="pos-odometer-photo" class="flex flex-col items-center justify-center gap-1.5 w-full bg-neutral-50 border-2 border-dashed border-[#0047AB]/40 hover:border-[#0047AB] rounded-xl py-4 px-3 text-xs font-bold text-[#0047AB] cursor-pointer transition">
              <i class="fa-solid fa-camera text-xl" aria-hidden="true"></i>
              <span id="pos-odometer-label">اضغط لالتقاط أو إرفاق صورة العداد</span>
            </label>
            <input type="file" id="pos-odometer-photo" accept="image/*" capture="environment" class="hidden" onchange="posPreviewOdometerPhoto(event)">
            <img id="pos-odometer-preview" src="" alt="معاينة العداد" class="hidden mx-auto object-cover rounded-xl border border-neutral-200" style="width:200px;height:200px;">
            <div class="grid grid-cols-3 gap-2">
              <button type="button" onclick="closePosOdometerModal()" class="col-span-1 bg-neutral-100 text-neutral-800 font-bold py-2.5 rounded-xl text-xs">رجوع</button>
              <button type="button" onclick="submitPosFinalWithOdometer()" id="btn-pos-final-confirm" class="col-span-2 bg-[#0047AB] hover:bg-neutral-900 text-white font-black py-2.5 rounded-xl text-xs flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-check-double text-amber-300" aria-hidden="true"></i>
                تأكيد نهائي
              </button>
            </div>
          </div>
        </div>

        <!-- RECEIPT POPUP -->
        <div id="pos-receipt-modal" class="hidden absolute inset-0 bg-neutral-900/90 p-5 flex flex-col justify-between z-20">
          <div class="bg-white text-neutral-900 p-4 rounded-2xl font-mono text-xs space-y-2">
            <div class="text-center pb-2 border-b border-dashed border-neutral-300">
              <div class="font-extrabold text-sm text-[#0047AB]">PETROFLEET</div>
              <div class="text-[10px] text-neutral-500" id="receipt-station-name">محطة بترومين أجا</div>
              <div class="text-[10px] font-bold" id="receipt-code">TX-000</div>
            </div>
            <div class="space-y-1 text-[11px]">
              <div class="flex justify-between"><span>الشركة:</span><span id="receipt-company" class="font-bold"></span></div>
              <div class="flex justify-between"><span>اللوحة:</span><span id="receipt-plate" class="font-bold"></span></div>
              <div class="flex justify-between"><span>السائق:</span><span id="receipt-driver" class="font-bold"></span></div>
              <div class="flex justify-between"><span>الوقود:</span><span id="receipt-fuel" class="font-bold"></span></div>
              <div class="flex justify-between"><span>السعر:</span><span id="receipt-unit-price"></span></div>
              <div class="flex justify-between"><span>الكمية:</span><span id="receipt-liters" class="font-bold"></span></div>
            </div>
            <div class="pt-2 border-t border-dashed border-neutral-300 flex justify-between text-sm font-black">
              <span>الإجمالي:</span>
              <span id="receipt-total" class="text-[#0047AB]"></span>
            </div>
            <div class="text-[10px] text-neutral-400 text-center" id="receipt-time"></div>
          </div>

          <div class="flex gap-2 pt-3">
            <button onclick="closePosReceipt()" class="flex-1 bg-[#0047AB] text-white font-bold py-2.5 rounded-xl text-xs">عملية جديدة</button>
            <button onclick="printPosReceipt()" class="bg-white text-neutral-900 font-bold px-4 py-2.5 rounded-xl text-xs">طباعة</button>
          </div>
        </div>

      </div>
    </div>

  </main>

  <!-- MODALS -->
  <div id="modal-add-company" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">إضافة شركة</h3>
        <button onclick="closeModal('modal-add-company')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-add-company" onsubmit="submitAddCompany(event)" class="space-y-3 text-xs">
        <div>
          <label for="comp-name" class="block text-neutral-700 font-bold mb-1">اسم الشركة</label>
          <input type="text" id="comp-name" required placeholder="مثال: شركة النور" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label for="comp-billing" class="block text-neutral-700 font-bold mb-1">نظام المحاسبة</label>
            <select id="comp-billing" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
              <option value="prepaid">مسبق الدفع</option>
              <option value="postpaid">آجل</option>
            </select>
          </div>
          <div>
            <label for="comp-initial-balance" class="block text-neutral-700 font-bold mb-1">الرصيد / الحد (ج.م)</label>
            <input type="number" id="comp-initial-balance" value="10000" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label for="comp-admin-user" class="block text-neutral-700 font-bold mb-1">اسم المستخدم</label>
            <input type="text" id="comp-admin-user" required placeholder="username" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
          </div>
          <div>
            <label for="comp-admin-pass" class="block text-neutral-700 font-bold mb-1">كلمة المرور</label>
            <input type="password" id="comp-admin-pass" required placeholder="••••••••" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-add-company')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-deposit" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-sm p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">تغذية رصيد</h3>
        <button onclick="closeModal('modal-deposit')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-deposit" onsubmit="submitDeposit(event)" class="space-y-3 text-xs">
        <input type="hidden" id="deposit-company-id">
        <div id="deposit-company-name" class="font-bold text-neutral-900"></div>
        <div>
          <label for="deposit-amount" class="block text-neutral-700 font-bold mb-1">المبلغ (ج.م)</label>
          <input type="number" id="deposit-amount" required step="100" min="100" placeholder="25000" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-bold">
        </div>
        <div>
          <label for="deposit-desc" class="block text-neutral-700 font-bold mb-1">البيان</label>
          <input type="text" id="deposit-desc" value="إيداع نقدي / تحويل بنكي" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-deposit')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">تأكيد</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-add-station" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">إضافة محطة</h3>
        <button onclick="closeModal('modal-add-station')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-add-station" onsubmit="submitAddStation(event)" class="space-y-3 text-xs">
        <div>
          <label for="station-name" class="block text-neutral-700 font-bold mb-1">اسم المحطة</label>
          <input type="text" id="station-name" required placeholder="مثال: محطة بترومين أجا" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
        </div>
        <div>
          <label for="station-code" class="block text-neutral-700 font-bold mb-1">كود المحطة</label>
          <input type="text" id="station-code" required placeholder="STN-AGA-01" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-mono">
        </div>
        <div class="grid grid-cols-3 gap-2">
          <div>
            <label for="station-lat" class="block text-neutral-700 font-bold mb-1">خط العرض</label>
            <input type="number" id="station-lat" step="0.0001" required value="29.9602" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-2 font-mono">
          </div>
          <div>
            <label for="station-lng" class="block text-neutral-700 font-bold mb-1">خط الطول</label>
            <input type="number" id="station-lng" step="0.0001" required value="31.2569" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-2 font-mono">
          </div>
          <div>
            <label for="station-radius" class="block text-neutral-700 font-bold mb-1">النطاق (م)</label>
            <input type="number" id="station-radius" value="200" required class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-2">
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-add-station')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-add-attendant" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">إضافة عامل محطة</h3>
        <button onclick="closeModal('modal-add-attendant')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-add-attendant" onsubmit="submitAddAttendant(event)" class="space-y-3 text-xs">
        <div>
          <label for="attendant-station-select" class="block text-neutral-700 font-bold mb-1">المحطة</label>
          <select id="attendant-station-select" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2"></select>
        </div>
        <div>
          <label for="attendant-fullname" class="block text-neutral-700 font-bold mb-1">الاسم بالكامل</label>
          <input type="text" id="attendant-fullname" required placeholder="مثال: محمود رجب" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label for="attendant-username" class="block text-neutral-700 font-bold mb-1">اسم المستخدم</label>
            <input type="text" id="attendant-username" required placeholder="attendant1" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
          </div>
          <div>
            <label for="attendant-password" class="block text-neutral-700 font-bold mb-1">كلمة المرور</label>
            <input type="password" id="attendant-password" required placeholder="••••••••" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-add-attendant')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-add-vehicle" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">إضافة سيارة</h3>
        <button onclick="closeModal('modal-add-vehicle')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-add-vehicle" onsubmit="submitAddVehicle(event)" class="space-y-3 text-xs">
        <div>
          <label for="veh-plate" class="block text-neutral-700 font-bold mb-1">رقم اللوحة</label>
          <input type="text" id="veh-plate" required placeholder="مثال: ط س ر 4821" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-bold">
        </div>
        <div>
          <label for="veh-model" class="block text-neutral-700 font-bold mb-1">الموديل</label>
          <input type="text" id="veh-model" required placeholder="مثال: تويوتا هايس 2024" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
        </div>
        <div>
          <label for="veh-fuel-type" class="block text-neutral-700 font-bold mb-1">نوع الوقود المسموح</label>
          <select id="veh-fuel-type" required disabled class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
            <option value="">جار تحميل أنواع الوقود...</option>
          </select>
        </div>
        <div class="grid grid-cols-3 gap-2">
          <div>
            <label for="veh-max-tx" class="block text-neutral-700 font-bold mb-1">حد العملية (لتر)</label>
            <input type="number" id="veh-max-tx" value="80" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-2">
          </div>
          <div>
            <label for="veh-daily" class="block text-neutral-700 font-bold mb-1">الحد اليومي (لتر)</label>
            <input type="number" id="veh-daily" value="150" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-2">
          </div>
          <div>
            <label for="veh-monthly" class="block text-neutral-700 font-bold mb-1">الحد الشهري (لتر)</label>
            <input type="number" id="veh-monthly" value="2000" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-2 py-2">
          </div>
        </div>
        <div>
          <label for="veh-nfc-uid" class="block text-neutral-700 font-bold mb-1">كود شريحة NFC (اختياري)</label>
          <input type="text" id="veh-nfc-uid" placeholder="NFC-424-DNA-xxx" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-mono">
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-add-vehicle')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-add-driver" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">إضافة سائق</h3>
        <button onclick="closeModal('modal-add-driver')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-add-driver" onsubmit="submitAddDriver(event)" class="space-y-3 text-xs">
        <div>
          <label for="driver-name" class="block text-neutral-700 font-bold mb-1">اسم السائق</label>
          <input type="text" id="driver-name" required placeholder="مثال: أحمد محمود" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
        </div>
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label for="driver-phone" class="block text-neutral-700 font-bold mb-1">رقم الهاتف</label>
            <input type="text" id="driver-phone" placeholder="010xxxxxxxx" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
          </div>
          <div>
            <label for="driver-pin" class="block text-neutral-700 font-bold mb-1">كود PIN (4-6 أرقام)</label>
            <input type="password" id="driver-pin" required maxlength="6" pattern="[0-9]{4,6}" placeholder="1234" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 text-center font-mono font-bold">
          </div>
        </div>
        <div>
          <span class="block text-neutral-700 font-bold mb-1">المركبات المصرح بها <span class="font-normal text-neutral-500">(يمكن اختيار أكثر من سيارة)</span></span>
          <div id="driver-vehicles-container" class="max-h-40 overflow-y-auto grid grid-cols-1 gap-1.5 p-2 rounded-xl bg-neutral-50 border border-neutral-200">
            <span class="text-[11px] text-neutral-400">جاري تحميل المركبات...</span>
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-add-driver')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-bulk-import" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-md p-6 space-y-3">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">استيراد Excel</h3>
        <button onclick="closeModal('modal-bulk-import')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <div class="space-y-3 text-xs">
        <input type="file" id="bulk-excel-file" accept=".xlsx, .xls, .csv" class="hidden" onchange="handleExcelFileUpload(event)">
        <div class="flex gap-2">
          <button type="button" onclick="document.getElementById('bulk-excel-file').click()" class="flex-1 bg-neutral-900 text-white py-2 rounded-xl font-bold">اختيار ملف Excel</button>
          <button type="button" onclick="loadSampleBulkData()" class="flex-1 bg-blue-50 text-[#0047AB] border border-blue-200 py-2 rounded-xl font-bold">نموذج تجريبي</button>
        </div>
        <div id="bulk-file-name" class="text-[11px] text-neutral-500"></div>
        <label for="bulk-json-preview" class="block text-neutral-700 font-bold">معاينة البيانات</label>
        <textarea id="bulk-json-preview" rows="4" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl p-2 font-mono text-[11px]" placeholder="معاينة البيانات..."></textarea>
        <div class="flex justify-end gap-2">
          <button type="button" onclick="closeModal('modal-bulk-import')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="button" onclick="submitBulkImport()" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">استيراد</button>
        </div>
      </div>
    </div>
  </div>

  <div id="modal-pair-nfc" class="fixed inset-0 bg-neutral-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white border border-neutral-200 rounded-2xl w-full max-w-sm p-6 space-y-4">
      <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h3 class="font-bold text-neutral-900 text-sm">ربط NFC</h3>
        <button onclick="closeModal('modal-pair-nfc')" class="text-neutral-400 hover:text-neutral-900"><i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i></button>
      </div>
      <form id="form-pair-nfc" onsubmit="submitPairNfc(event)" class="space-y-3 text-xs">
        <input type="hidden" id="pair-vehicle-id">
        <div id="pair-vehicle-plate" class="font-bold text-neutral-900"></div>
        <div>
          <label for="pair-tag-uid" class="block text-neutral-700 font-bold mb-1">كود الشريحة (NFC Tag UID)</label>
          <input type="text" id="pair-tag-uid" required placeholder="NFC-424-DNA-xxx" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2 font-mono font-bold">
        </div>
        <div>
          <label for="pair-tag-type" class="block text-neutral-700 font-bold mb-1">نوع الشريحة</label>
          <select id="pair-tag-type" class="w-full bg-neutral-50 border border-neutral-300 rounded-xl px-3 py-2">
            <option value="NTAG424_DNA">NTAG 424 DNA</option>
            <option value="NTAG215">NTAG 213/215</option>
          </select>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-pair-nfc')" class="px-4 py-2 bg-neutral-100 rounded-xl font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] text-white rounded-xl font-bold">تفعيل</button>
        </div>
      </form>
    </div>
  </div>

  <div id="modal-record-details" class="modal-layer modal-layer--details fixed inset-0 bg-neutral-900/50 backdrop-blur-sm items-center justify-center p-4 hidden" role="dialog" aria-modal="true" aria-labelledby="record-details-title">
    <section class="record-modal-panel bg-white border border-neutral-200 rounded-2xl w-full max-w-2xl max-h-[85vh] overflow-y-auto p-5 sm:p-6 space-y-4">
      <header class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h2 id="record-details-title" class="font-black text-neutral-900 text-base"></h2>
        <button type="button" onclick="closeModal('modal-record-details')" aria-label="إغلاق" class="p-2 rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900">
          <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
        </button>
      </header>
      <dl id="record-details-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></dl>
    </section>
  </div>

  <div id="modal-record-edit" class="modal-layer modal-layer--edit fixed inset-0 bg-neutral-900/50 backdrop-blur-sm items-center justify-center p-4 hidden" role="dialog" aria-modal="true" aria-labelledby="record-edit-title">
    <section class="record-modal-panel bg-white border border-neutral-200 rounded-2xl w-full max-w-xl max-h-[85vh] overflow-y-auto p-5 sm:p-6 space-y-4">
      <header class="flex items-center justify-between border-b border-neutral-200 pb-3">
        <h2 id="record-edit-title" class="font-black text-neutral-900 text-base"></h2>
        <button type="button" onclick="closeModal('modal-record-edit')" aria-label="إغلاق" class="p-2 rounded-lg text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900">
          <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
        </button>
      </header>
      <form id="record-edit-form" class="space-y-4">
        <div id="record-edit-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
        <p id="record-edit-error" class="hidden rounded-xl bg-red-50 border border-red-200 text-red-700 p-3 text-xs font-bold" role="alert"></p>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" onclick="closeModal('modal-record-edit')" class="px-4 py-2 bg-neutral-100 hover:bg-neutral-200 rounded-xl text-xs font-bold">إلغاء</button>
          <button type="submit" class="px-4 py-2 bg-[#0047AB] hover:bg-neutral-900 text-white rounded-xl text-xs font-bold">حفظ التعديلات</button>
        </div>
      </form>
    </section>
  </div>

  <script src="/app.js?v={{ filemtime(public_path('app.js')) }}"></script>
</body>
</html>
