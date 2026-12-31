<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | PETROFLEET</title>
  @vite(['resources/css/app.css', 'resources/css/admin-crud.css'])
  @vite(['resources/js/app.js', 'resources/js/admin-crud-bootstrap.js'])
  <link rel="stylesheet" href="/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body{margin:0;background:#f9fafb;font-family:Arial,"Segoe UI",Tahoma,sans-serif;color:#111827}
    .shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}
    .sidebar{--bs-offcanvas-width:min(280px,85vw);position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column;padding:18px 12px;background:#fff !important;border-left:1px solid #e5e7eb}
    .sidebar.offcanvas-md .sidebar-header{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:4px 8px 16px;border-bottom:1px solid #f3f4f6}
    .sidebar-brand{display:flex;align-items:center;gap:10px;color:#111827;text-decoration:none;font-size:14.4px;font-weight:900;letter-spacing:.03em}
    .sidebar-brand-mark{width:36px;height:36px;flex:0 0 36px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#111827;color:#fff}
    .sidebar-caption{margin:16px 10px 8px;color:#6b7280;font-size:11px;font-weight:700}
    .sidebar-nav{display:grid;gap:4px}
    .sidebar-link{display:flex;min-height:42px;align-items:center;gap:10px;padding:9.5px 12px;border-radius:10px;color:#374151;text-decoration:none;font-size:13px;font-weight:700;white-space:nowrap;transition:background .15s,color .15s}
    .sidebar-link:hover{background:#f3f4f6;color:#111827}
    .sidebar-link.is-active{background:#eff6ff;color:#0047AB;box-shadow:inset -3px 0 0 #0047AB}
    .sidebar-link i,.sidebar-link svg{width:16px;height:16px;flex:0 0 16px}
    .sidebar-footer{margin-top:auto;padding-top:12px;border-top:1px solid #e5e7eb}
    .sidebar-footer form{margin:0}
    .sidebar-logout{display:flex;width:100%;min-height:42px;align-items:center;gap:10px;padding:9.5px 12px;border:0;border-radius:10px;text-align:right;background:#f3f4f6;color:#111827;font-size:13px;font-weight:700;cursor:pointer;transition:background .15s,color .15s}
    .sidebar-logout:hover{background:#e5e7eb;color:#111827}
    .sidebar-logout i,.sidebar-logout svg{width:16px;height:16px;flex:0 0 16px}
    .main-column{min-width:0;display:flex;flex-direction:column;min-height:100vh;background:#f9fafb}
    .page-topbar{position:sticky;top:0;z-index:1020;border-bottom:1px solid #e5e7eb;background:#fff;box-shadow:0 1px 3px rgb(17 24 39 / 4%)}
    .page-topbar-inner{display:flex;max-width:1280px;min-height:64px;margin:0 auto;align-items:center;justify-content:space-between;gap:16px;padding:0 24px}
    .top-heading{display:flex;min-width:0;align-items:center;gap:12px}
    .page-topbar-title{margin:0;color:#111827;font-size:16px;font-weight:900;white-space:nowrap}
    .page-topbar-actions{display:flex;flex-shrink:0;align-items:center;gap:8px}
    .sidebar-toggle{display:inline-flex;align-items:center;justify-content:center;gap:8px;white-space:nowrap}
    .action-icon-group{display:inline-flex;align-items:center;justify-content:center;gap:6px}
    .action-icon-button{width:34px;height:34px;padding:0;display:inline-flex;align-items:center;justify-content:center;border:1px solid;border-radius:9px;transition:background .15s,color .15s;cursor:pointer}
    .action-icon-button--view{background:#fff;border-color:#e5e7eb;color:#374151}
    .action-icon-button--view:hover{border-color:#0047AB;color:#0047AB}
    .action-icon-button--edit{background:#eff6ff;border-color:#bfdbfe;color:#0047AB}
    .action-icon-button--edit:hover{background:#0047AB;color:#fff}
    .action-icon-button--delete{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
    .action-icon-button--delete:hover{background:#b91c1c;color:#fff}
    .action-icon-button--toggle{background:#fffbeb;border-color:#fde68a;color:#b45309}
    .action-icon-button--toggle:hover{background:#d97706;color:#fff}
    .action-icon-button--restore{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
    .action-icon-button--restore:hover{background:#047857;color:#fff}
    /* ===== Filter Bar ===== */
    .filter-bar{display:flex;align-items:center;flex-wrap:wrap;gap:8px;padding:10px 14px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;margin-bottom:14px}
    .filter-bar label{font-size:11px;font-weight:700;color:#6b7280;white-space:nowrap}
    .filter-search{flex:1 1 180px;min-width:140px;padding:7px 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:12px;outline:none;transition:border-color .15s}
    .filter-search:focus{border-color:#0047AB}
    .filter-select{padding:7px 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:12px;outline:none;cursor:pointer;background:#f9fafb;min-width:100px;transition:border-color .15s}
    .filter-select:focus{border-color:#0047AB}
    .filter-count{margin-right:auto;font-size:11px;font-weight:700;color:#6b7280;white-space:nowrap}
    .filter-clear{padding:6px 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:11px;font-weight:700;background:#f9fafb;color:#374151;cursor:pointer;white-space:nowrap;transition:background .15s}
    .filter-clear:hover{background:#f3f4f6;border-color:#d1d5db}
    main{width:100%;max-width:1280px;margin:0 auto;padding:20px 24px 24px;min-width:0}
    .top{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px}
    .top:not(:has(.top-context > :not(.hidden))){display:none}
    .top-context{display:flex;align-items:center;flex-wrap:wrap;gap:8px}
    .top-context label:not(.hidden){display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#4b5563}
    .top-context label.hidden{display:none}
    .top-context select{min-height:38px;padding:6px 10px;border:1px solid #d1d5db;border-radius:9px;background:#fff;font-size:12px;color:#111827}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px}
    .table-card{padding:0;overflow:hidden}
    .table-card-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:12px 16px;border-bottom:1px solid #e5e7eb;background:#fff}
    .table-card-title{margin:0;color:#111827;font-size:13.5px;font-weight:800}
    .table-card-actions{display:inline-flex;align-items:center;flex-wrap:wrap;gap:6px}
    .table-card-actions button:not(.table-export-icon):not(.hidden),.table-card-actions .button:not(.hidden){display:inline-flex;min-height:34px;align-items:center;justify-content:center;gap:6px;padding:0 12px;font-size:12px;white-space:nowrap;transition:background .15s,border-color .15s,color .15s}
    .table-card-actions button:disabled{opacity:.55;cursor:not-allowed}
    .table-export-icon{width:34px;height:34px;padding:0;display:inline-flex;align-items:center;justify-content:center;border:1px solid #e5e7eb;border-radius:9px;background:#fff;color:#4b5563;font-size:14px;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
    .table-export-icon--excel{color:#047857;border-color:#a7f3d0;background:#ecfdf5}
    .table-export-icon--excel:hover{background:#047857;border-color:#047857;color:#fff}
    .table-export-icon--pdf{color:#b91c1c;border-color:#fecaca;background:#fef2f2}
    .table-export-icon--pdf:hover{background:#b91c1c;border-color:#b91c1c;color:#fff}
    .actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-right:auto}
    button,.button{border:0;border-radius:9px;padding:9px 12px;font-weight:700;text-decoration:none;cursor:pointer}
    .top button,.top .button{display:inline-flex;min-height:38px;align-items:center;justify-content:center;gap:6px;padding:7px 13px;font-size:12.5px;white-space:nowrap;transition:background .15s,border-color .15s,color .15s}
    .primary{background:#0047AB;color:#fff;border:1px solid #0047AB}.primary:hover{background:#003a8c;border-color:#003a8c}
    .dark{background:#111827;color:#fff;border:1px solid #111827}.dark:hover{background:#1f2937}
    .muted{background:#fff;color:#111827;border:1px solid #d1d5db}.muted:hover{border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .table-wrap{overflow:auto} table{width:100%;border-collapse:collapse;font-size:12px} th{background:#111827;color:#fff;text-align:right;padding:10px} td{border-bottom:1px solid #e5e7eb;padding:10px}
    .hidden{display:none}.error{color:#b91c1c}.success{color:#047857}.badge{border-radius:999px;padding:3px 8px;background:#f3f4f6}
    .form-error{margin:0 0 12px;padding:10px 12px;border:1px solid #fecaca;border-radius:10px;background:#fef2f2;color:#b91c1c;font-size:13px;font-weight:700}
    @media(max-width:767.98px){
      .shell{display:block}
      .sidebar{position:fixed;top:0;bottom:0;height:100vh;max-height:100vh;padding:18px 12px;border-right:0;border-left:1px solid #e5e7eb}
      .sidebar-header{display:flex}
      .sidebar-caption{margin:12px 10px 8px}
      .sidebar-nav{grid-template-columns:1fr;overflow:visible;padding-bottom:0}
      .sidebar-link{min-height:42px;white-space:normal}
      .sidebar-footer{margin-top:auto;padding-top:12px}
      .page-topbar-inner{padding:0 16px}
      .page-topbar-title{font-size:15px}
      main{padding:16px}
    }
    @media(max-width:640px){
      main{padding:16px}
      .top{align-items:stretch;flex-direction:column}
      .actions{margin-right:0}
      .table-wrap table{min-width:640px}
    }
  </style>
</head>
<body class="{{ request()->is('admin/*') ? 'admin-export-page' : '' }}">
<div class="shell">
  @php
    $currentUser = auth()->user();
    if ($currentUser?->hasRole('super_admin')) {
      $sidebarTitle = 'إدارة النظام';
      $sidebarLinks = [
        ['لوحة المؤشرات', '/admin', 'layout-dashboard'],
        ['الشركات', '/admin/companies', 'building-2'],
        ['المحطات والأجهزة', '/admin/stations', 'fuel'],
        ['المستخدمون', '/admin/users', 'users'],
        ['العمال', '/admin/workers', 'hard-hat'],
        ['الشيفتات', '/admin/shifts', 'clock'],
        ['المركبات', '/admin/vehicles', 'car-front'],
        ['السائقون', '/admin/drivers', 'id-card'],
        ['الوقود والأسعار', '/admin/fuel-types', 'droplet'],
        ['سجل التفويلات', '/admin/transactions', 'receipt-text'],
        ['سجل التدقيق', '/admin/audit-logs', 'clipboard-list'],
        ['الإعدادات', '/settings', 'settings'],
      ];
    } elseif ($currentUser?->hasRole('company_admin')) {
      $sidebarTitle = 'إدارة الشركة';
      $sidebarLinks = [
        ['لوحة الشركة', '/dashboard', 'layout-dashboard'],
        ['المركبات', '/company/vehicles', 'car-front'],
        ['السائقون', '/company/drivers', 'users'],
        ['بطاقات NFC', '/company/cards', 'contactless'],
        ['المحفظة', '/company/wallet', 'wallet'],
        ['كشف الحساب', '/company/statement', 'file-text'],
        ['المعاملات', '/company/transactions', 'receipt-text'],
        ['الإعدادات', '/settings', 'settings'],
      ];
    } else {
      $sidebarTitle = 'إدارة المحطة';
      $sidebarLinks = [
        ['تطبيق العامل', '/worker/app', 'fuel'],
        ['لوحة المحطة', '/station/dashboard', 'layout-dashboard'],
        ['عمال المحطة', '/station/workers', 'users'],
        ['أجهزة POS', '/station/devices', 'tablet'],
        ['الشيفت وPOS', '/worker/shift', 'credit-card'],
        ['سجل العامل', '/worker/history', 'history'],
        ['الإعدادات', '/settings', 'settings'],
      ];
    }
  @endphp
  <aside id="admin-sidebar" class="sidebar offcanvas-md offcanvas-start" tabindex="-1" aria-labelledby="admin-sidebar-title">
    <div class="offcanvas-header sidebar-header">
      <a class="sidebar-brand" href="{{ $currentUser?->hasRole('super_admin') ? '/admin' : '/dashboard' }}">
        <span class="sidebar-brand-mark"><i data-lucide="fuel" class="h-4 w-4"></i></span>
        <span><span class="block">PETROFLEET</span><span id="admin-sidebar-title" style="display:block;font-size:11px;font-weight:700;color:#0047AB;letter-spacing:0">{{ $sidebarTitle }}</span></span>
      </a>
      <button class="btn-close d-md-none" type="button" data-sidebar-close aria-label="إغلاق القائمة"></button>
    </div>
    <div class="sidebar-caption">{{ $sidebarTitle }}</div>
    <nav class="sidebar-nav" aria-label="{{ $sidebarTitle }}">
      @foreach($sidebarLinks as [$label, $href, $icon])
        <a href="{{ $href }}" class="sidebar-link{{ request()->is(ltrim($href, '/')) ? ' is-active' : '' }}" @if(request()->is(ltrim($href, '/'))) aria-current="page" @endif>
          <i data-lucide="{{ $icon }}"></i>
          <span>{{ $label }}</span>
        </a>
      @endforeach
    </nav>
    <div class="sidebar-footer">
      <form method="POST" action="/logout" onsubmit="handleLogout(event)">@csrf
        <button class="sidebar-logout" type="submit">
          <i data-lucide="log-out"></i>
          <span>تسجيل الخروج</span>
        </button>
      </form>
    </div>
  </aside>
  <div class="main-column">
    <header class="page-topbar">
      <div class="page-topbar-inner">
        <div class="top-heading">
          <button class="btn btn-outline-secondary d-md-none sidebar-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="فتح القائمة">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <h1 class="page-topbar-title">{{ $title }}</h1>
        </div>
        <div class="page-topbar-actions">
          @include('partials.notifications-bell')
        </div>
      </div>
    </header>
    <main>
      <div class="top">
        <div class="top-context">
          <label id="wallet-company-filter" class="hidden">الشركة
            <select id="wallet-company-select"></select>
          </label>
          <label id="cards-company-filter" class="hidden">الشركة
            <select id="cards-company-select"></select>
          </label>
        </div>
      </div>
    <div id="message" class="card hidden"></div>

    {{-- Filter Bar --}}
    <div id="filter-bar" class="filter-bar" role="search" aria-label="فلاتر البحث">
      <label for="filter-search" class="visually-hidden">بحث</label>
      <input id="filter-search" class="filter-search" type="search" placeholder="بحث..." autocomplete="off" aria-label="بحث في النتائج">

      <label for="filter-status" class="visually-hidden">الحالة</label>
      <select id="filter-status" class="filter-select" aria-label="فلتر الحالة">
        <option value="">كل الحالات</option>
        <option value="active">نشط</option>
        <option value="suspended">موقوف</option>
        <option value="inactive">غير نشط</option>
      </select>

      <label for="filter-company" class="visually-hidden">الشركة</label>
      <select id="filter-company" class="filter-select hidden" aria-label="فلتر الشركة"></select>

      <label for="filter-station" class="visually-hidden">المحطة</label>
      <select id="filter-station" class="filter-select hidden" aria-label="فلتر المحطة"></select>

      <label for="filter-role" class="visually-hidden">الدور</label>
      <select id="filter-role" class="filter-select hidden" aria-label="فلتر الدور">
        <option value="">كل الأدوار</option>
        <option value="company_admin">مدير شركة</option>
        <option value="station_admin">مدير محطة</option>
        <option value="super_admin">سوبر أدمن</option>
        <option value="attendant">عامل محطة</option>
        <option value="worker">عامل POS</option>
      </select>

      <label for="filter-fuel-type" class="visually-hidden">نوع الوقود</label>
      <select id="filter-fuel-type" class="filter-select hidden" aria-label="فلتر نوع الوقود"></select>

      <span id="filter-count" class="filter-count" aria-live="polite"></span>
      <button id="filter-clear" class="filter-clear" type="button" title="مسح الفلاتر">مسح الفلاتر</button>
    </div>
    <div class="modal fade crud-modal" id="crud-modal" tabindex="-1" aria-labelledby="crud-modal-title" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form id="crud-form" class="modal-content">
          <div class="modal-header">
            <h2 id="crud-modal-title" class="modal-title">إضافة / تعديل</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
          </div>
          <div class="modal-body">
            <div id="form-error" class="form-error hidden" role="alert"></div>
            <div class="row g-3" id="form-fields"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-primary px-4" type="submit">حفظ</button>
            <button class="btn btn-outline-secondary px-4" id="cancel-btn" type="button">إلغاء</button>
          </div>
        </form>
      </div>
    </div>
    <div class="modal fade crud-modal" id="record-view-modal" tabindex="-1" aria-labelledby="record-view-title" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <section class="modal-content">
          <div class="modal-header">
            <h2 id="record-view-title" class="modal-title">تفاصيل السجل</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
          </div>
          <dl id="record-view-fields" class="modal-body row g-3 mb-0"></dl>
        </section>
      </div>
    </div>
    <div class="card table-card">
      <div class="table-card-header">
        <h2 class="table-card-title">{{ $title }}</h2>
        <div class="table-card-actions">
          <button class="primary" id="new-btn" type="button">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>إضافة جديد</span>
          </button>
          @if(($resource ?? null) === 'companies')
            <a class="button muted" href="{{ ($archived ?? false) ? '/admin/companies' : '/admin/companies/archived' }}">
              <i class="fa-solid {{ ($archived ?? false) ? 'fa-arrow-right' : 'fa-box-archive' }}" aria-hidden="true"></i>
              <span>{{ ($archived ?? false) ? 'الشركات الحالية' : 'الشركات المؤرشفة' }}</span>
            </a>
          @endif
          @if(($resource ?? null) === 'users')
            <a class="button muted" href="{{ ($archived ?? false) ? '/admin/users' : '/admin/users/archived' }}">
              <i class="fa-solid {{ ($archived ?? false) ? 'fa-arrow-right' : 'fa-box-archive' }}" aria-hidden="true"></i>
              <span>{{ ($archived ?? false) ? 'المستخدمون الحاليون' : 'المستخدمون المؤرشفون' }}</span>
            </a>
          @endif
          <button class="muted" id="reload-btn" type="button">
            <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
            <span>تحديث</span>
          </button>
          @if(($resource ?? null) === 'vehicles')
            <button class="button" id="print-all-qr-btn" type="button" onclick="printVisibleVehiclesQr()" title="طباعة باركود جميع المركبات الظاهرة" style="background:#111827;color:#fff;border:1px solid #111827;display:inline-flex;align-items:center;gap:6px;cursor:pointer">
              <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
              <span>طباعة كل الباركودات</span>
            </button>
          @endif
          @if(request()->is('admin/*'))
            <button class="table-export-icon table-export-icon--excel" id="export-excel" type="button" title="تصدير ملف Excel" aria-label="تصدير ملف Excel">
              <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
            </button>
            <button class="table-export-icon table-export-icon--pdf" id="export-pdf" type="button" title="تصدير PDF / طباعة" aria-label="تصدير PDF أو طباعة">
              <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
            </button>
          @endif
        </div>
      </div>
      <div class="table-wrap"><table>
        <thead><tr id="table-head"></tr></thead>
        <tbody id="table-body"><tr><td>جاري التحميل...</td></tr></tbody>
      </table></div>
    </div>
    <section id="qr-codes-panel" class="card hidden" style="margin-top:16px">
      <h2 style="margin:0 0 12px;font-size:18px">رموز QR للسيارات</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>رقم اللوحة</th><th>الطراز</th><th>الحالة</th><th>الرمز</th></tr></thead>
        <tbody id="qr-codes-body"></tbody>
      </table></div>
      <div id="qr-preview" class="card hidden" style="margin-top:12px">
        <canvas id="qr-canvas" width="220" height="220" aria-label="QR للسيارة"></canvas>
        <div>
          <strong id="qr-vehicle-label"></strong>
          <p id="qr-payload" class="font-mono" style="overflow-wrap:anywhere"></p>
          <a id="qr-download" class="button primary" download="petrofleet-vehicle-qr.png">تحميل QR</a>
        </div>
      </div>
    </section>
  </main>
  </div>
</div>
<script>
const RESOURCE = @json($resource);
const PAGE_TITLE = @json($title);
const IS_ARCHIVED = @json($archived ?? false);
const CURRENT_ROLE = @json(auth()->user()?->getRoleNames()->first());
const API = '/api/v1';
const token = localStorage.getItem('petrofleet_token');
let currentEditId = null;
let rows = [];
let qrVehicles = [];
let selectedCompanyId = '';
const isSuperAdmin = CURRENT_ROLE === 'super_admin';
const vehicleEndpoint = isSuperAdmin ? '/super-admin/vehicles' : '/company/vehicles';
const driverEndpoint = isSuperAdmin ? '/super-admin/drivers' : '/company/drivers';
const fuelTypeEndpoint = isSuperAdmin ? '/super-admin/fuel-types' : '/company/fuel-types';
const arabicColumns = {
  id:'المعرف', name:'الاسم', billing_type:'نظام الدفع', balance:'الرصيد', credit_limit:'الحد الائتماني',
  status:'الحالة', code:'الكود', latitude:'خط العرض', longitude:'خط الطول',
  archived_at:'تاريخ الأرشفة',
  geofence_radius_meters:'نطاق الجغرافية', username:'اسم المستخدم', full_name:'الاسم الكامل',
  role:'الدور',
  role_display:'الدور / الصلاحيات', company_id:'الشركة', station_id:'المحطة', station_name:'المحطة', plate_number:'رقم اللوحة',
  company_name:'الشركة', model:'الطراز', fuel_type_id:'نوع الوقود', fuel_type_name:'نوع الوقود',
  max_liters_per_tx:'حد العملية (لتر)', daily_limit_liters:'الحد اليومي (لتر)',
  monthly_limit_liters:'الحد الشهري (لتر)', phone:'الهاتف', national_id:'الرقم القومي', is_locked:'مقفل',
  whitelisted_vehicle_names:'المركبات المصرح بها', whitelisted_driver_names:'السائقون المصرح لهم',
  price_per_liter:'سعر اللتر', action:'الإجراء', entity_type:'نوع الكيان', entity_id:'معرف الكيان',
  ip_address:'عنوان IP', created_at:'وقت الإنشاء', tag_uid:'كود البطاقة', vehicle_id:'المركبة',
  device_code:'كود الجهاز',
  last_scanned_at:'آخر مسح', available:'الرصيد المتاح', transaction_code:'رقم المعاملة',
  liters:'اللترات', total_amount:'الإجمالي', station_name:'المحطة', transactions:'عدد المعاملات',
  sales:'المبيعات', active_workers:'العمال النشطون', device_id:'الجهاز', started_at:'بداية الشيفت'
};

const config = {
  companies: { endpoint:'/super-admin/companies', columns:IS_ARCHIVED
    ?['id','name','billing_type','balance','credit_limit','status','archived_at']
    :['id','name','billing_type','balance','credit_limit','status'], fields:[
    ['billing_type','نظام الدفع','select:prepaid,postpaid'],['credit_limit','الحد الائتماني','number'],['status','الحالة','select:active,suspended']
  ], createFields:[
    ['name','اسم الشركة','text'],['admin_username','اسم المدير','text'],['admin_password','كلمة مرور المدير','password'],
    ['billing_type','نظام الدفع','select:prepaid,postpaid'],['initial_balance','الرصيد الافتتاحي','number'],['credit_limit','الحد الائتماني','number']
  ], createRequiredFields:['name','admin_username','admin_password'], create:'/super-admin/companies', update:'/super-admin/companies' },
  stations: { endpoint:'/super-admin/stations', columns:['id','name','code','latitude','longitude','geofence_radius_meters','status'], fields:[
    ['name','اسم المحطة','text'],['latitude','خط العرض','number'],['longitude','خط الطول','number'],
    ['geofence_radius_meters','نطاق الجغرافيا','number'],['city','المدينة','text'],['address','العنوان','text'],['status','الحالة','select:active,inactive,suspended']
  ], createFields:[
    ['name','اسم المحطة','text'],['code','كود المحطة','text'],['latitude','خط العرض','number'],['longitude','خط الطول','number'],
    ['geofence_radius_meters','نطاق الجغرافيا','number'],['city','المدينة','text'],['address','العنوان','text']
  ], createRequiredFields:['name','code','latitude','longitude'], create:'/super-admin/stations', update:'/super-admin/stations' },
  users: { endpoint:'/super-admin/users', columns:IS_ARCHIVED
    ?['id','username','full_name','role_display','status','company_id','station_id','archived_at']
    :['id','username','full_name','role_display','status','company_id','station_id'], fields:[
    ['username','اسم المستخدم','text'],['password','كلمة المرور الجديدة (اختياري)','password'],
    ['full_name','الاسم','text'],['role','الدور','select:roles'],['company_id','الشركة','select:companies'],
    ['station_id','المحطة','select:stations'],['status','الحالة','select:active,suspended'],['phone','الهاتف','text']
  ], createFields:[
    ['full_name','الاسم','text'],['username','اسم المستخدم','text'],['password','كلمة المرور','password'],
    ['role','الدور','select:roles'],['company_id','الشركة','select:companies'],['station_id','المحطة','select:stations'],
    ['phone','الهاتف','text'],['status','الحالة','select:active,suspended']
  ], lookups:{companies:'/super-admin/companies',stations:'/super-admin/stations'},
  createRequiredFields:['full_name','username','password','role'], requiredFields:['username','role'],
  create:'/super-admin/users', update:'/super-admin/users' },
  workers: { endpoint:'/super-admin/workers', columns:['id','full_name','username','phone','role','station_name','status'], fields:[
    ['full_name','الاسم الكامل','text'],['username','اسم المستخدم','text'],['password','كلمة المرور الجديدة (اختياري)','password'],
    ['role','نوع حساب العامل','select:worker_roles'],['station_id','المحطة','select:stations'],
    ['phone','الهاتف','text'],['status','الحالة','select:active,suspended']
  ], createFields:[
    ['full_name','الاسم الكامل','text'],['username','اسم المستخدم','text'],['password','كلمة المرور','password'],
    ['role','نوع حساب العامل','select:worker_roles'],['station_id','المحطة','select:stations'],
    ['phone','الهاتف','text'],['status','الحالة','select:active,suspended']
  ], lookups:{stations:'/super-admin/stations'},
  createRequiredFields:['full_name','username','password','role','station_id'],
  requiredFields:['full_name','username','role','station_id'],
  create:'/super-admin/workers', update:'/super-admin/workers', delete:'/super-admin/workers' },
  vehicles: {
    endpoint:vehicleEndpoint,
    columns:isSuperAdmin?['id','company_name','plate_number','model','fuel_type_name','status']:['id','plate_number','model','fuel_type_name','status'],
    fields:isSuperAdmin?[
      ['plate_number','رقم اللوحة','text'],['model','الطراز','text'],['fuel_type_id','نوع الوقود','select:fuel-types'],
      ['max_liters_per_tx','حد العملية (لتر)','number'],['daily_limit_liters','الحد اليومي (لتر)','number'],
      ['monthly_limit_liters','الحد الشهري (لتر)','number'],['status','الحالة','select:active,suspended']
    ]:[
      ['model','الطراز','text'],['fuel_type_id','نوع الوقود','select:fuel-types'],
      ['max_liters_per_tx','حد العملية (لتر)','number'],['daily_limit_liters','الحد اليومي (لتر)','number'],
      ['monthly_limit_liters','الحد الشهري (لتر)','number'],['status','الحالة','select:active,suspended']
    ],
    createFields:[
      ...(isSuperAdmin?[['company_id','الشركة','select:companies']]:[]),
      ['plate_number','رقم اللوحة','text'],['model','الطراز','text'],['fuel_type_id','نوع الوقود','select:fuel-types'],
      ['max_liters_per_tx','حد العملية (لتر)','number'],['daily_limit_liters','الحد اليومي (لتر)','number'],
      ['monthly_limit_liters','الحد الشهري (لتر)','number']
    ],
    lookups:{...(isSuperAdmin?{companies:'/super-admin/companies'}:{}),'fuel-types':fuelTypeEndpoint},
    createRequiredFields:[...(isSuperAdmin?['company_id']:[]),'plate_number','model','fuel_type_id'],
    create:vehicleEndpoint,update:vehicleEndpoint
  },
  drivers: {
    endpoint:driverEndpoint,
    columns:isSuperAdmin
      ?['id','company_name','name','phone','national_id','whitelisted_vehicle_names','status','is_locked']
      :['id','name','phone','national_id','whitelisted_vehicle_names','status','is_locked'],
    fields:[
      ['name','اسم السائق','text'],['phone','الهاتف','text'],['national_id','الرقم القومي','text'],
      ['pin','PIN جديد (اختياري)','password'],['status','الحالة','select:active,suspended']
    ],
    createFields:[
      ...(isSuperAdmin?[['company_id','الشركة','select:companies']]:[]),
      ['name','اسم السائق','text'],['phone','الهاتف','text'],['national_id','الرقم القومي','text'],['pin','PIN','password']
    ],
    lookups:{...(isSuperAdmin?{companies:'/super-admin/companies'}:{}),vehicles:vehicleEndpoint},
    createRequiredFields:[...(isSuperAdmin?['company_id']:[]),'name','pin'],
    create:driverEndpoint,update:driverEndpoint
  },
  'fuel-types': { endpoint:'/super-admin/fuel-types', columns:['id','code','name','price_per_liter'], fields:[
    ['price_per_liter','سعر لتر الوقود','number']
  ], createFields:[
    ['code','كود الوقود','text'],['name','اسم الوقود','text'],['price_per_liter','سعر لتر الوقود','number']
  ], createRequiredFields:['code','name','price_per_liter'], requiredFields:['price_per_liter'],
  create:'/super-admin/fuel-types', update:'/super-admin/fuel-types', updateMethod:'PUT' },
  'audit-logs': { endpoint:'/super-admin/audit-logs', columns:['id','action','entity_type','entity_id','ip_address','created_at'], fields:[] },
  cards: { endpoint:'/company/cards', columns:['id','tag_uid','status','vehicle_id','last_scanned_at'], fields:[
    ['status','الحالة','select:active,suspended,revoked,lost,replaced'],['reason','السبب','text'],['replacement_tag_uid','UID البديل','text']
  ], createFields:[
    ['vehicle_id','السيارة','select:vehicles'],['tag_uid','UID بطاقة NFC','text'],
    ['tag_type','نوع البطاقة','text']
  ], lookups:{vehicles:'/company/vehicles'}, createRequiredFields:['vehicle_id','tag_uid'],
  create:'/company/cards', update:'/company/cards' },
  wallet: { endpoint:'/company/wallet', columns:isSuperAdmin?['name','balance','billing_type','credit_limit','available']:['balance','billing_type','credit_limit','available'], fields:[] },
  transactions: { endpoint:'/company/transactions', columns:['id','transaction_code','created_at','plate_number','liters','total_amount','station_name'], fields:[] },
  'station-dashboard': { endpoint:'/station/dashboard', columns:['station_id','transactions','liters','sales','active_workers'], fields:[] },
  'station-workers': { endpoint:'/station/workers', columns:['id','username','full_name','role','status'], fields:[] },
  'station-devices': {
    endpoint:'/station/devices', columns:['id','station_name','device_code','name','status'],
    fields:isSuperAdmin?[
      ['name','اسم الجهاز','text'],['device_type','نوع الجهاز','text'],['status','الحالة','select:active,inactive,suspended']
    ]:[],
    createFields:isSuperAdmin?[
      ['station_id','المحطة','select:stations'],['device_code','كود الجهاز','text'],
      ['name','اسم الجهاز','text'],['device_type','نوع الجهاز','text']
    ]:null,
    lookups:isSuperAdmin?{stations:'/super-admin/stations'}:{},
    createRequiredFields:['station_id','device_code','name'],
    create:isSuperAdmin?'/super-admin/devices':null,
    update:isSuperAdmin?'/super-admin/devices':null
  },
  'worker-shift': {
    endpoint:'/worker/shift', columns:['id','station_id','device_id','started_at','status'], fields:[],
    createFields:CURRENT_ROLE==='super_admin'?null:[
      ['device_code','كود جهاز POS','text'],['opening_cash','رصيد بداية الشيفت','number']
    ],
    create:CURRENT_ROLE==='super_admin'?null:'/worker/shift/start',
    createRequiredFields:['device_code']
  },
  'worker-history': { endpoint:'/worker/history', columns:['id','transaction_code','plate_number','liters','total_amount','created_at'], fields:[] }
};

function friendlyMessage(message, fallback='حدث خطأ. حاول مرة أخرى.'){
  const text=String(message||'').trim();
  if(!text || /SQLSTATE|Integrity constraint|Duplicate entry|UNIQUE constraint|Stack trace/i.test(text)){
    return fallback;
  }
  return text;
}

async function api(path, options={}) {
  if(typeof path!=='string'||!path.startsWith('/')){
    throw new Error('مسار API غير مضبوط لهذه الصفحة');
  }
  const response = await fetch(API + path, {
    ...options,
    headers:{'Content-Type':'application/json','Accept':'application/json','Authorization':'Bearer '+token,...(options.headers||{})}
  });
  let data;
  try{data=await response.json()}catch(e){data={success:false,message:'تعذر قراءة رد الخادم. حاول مرة أخرى.'}}
  if(response.status===401){
    localStorage.removeItem('petrofleet_token');
    localStorage.removeItem('petrofleet_user');
    window.location.replace('/login');
  }
  if(!response.ok){
    const fieldError=data?.errors ? Object.values(data.errors).flat().find(Boolean) : null;
    throw new Error(friendlyMessage(fieldError || data.message, 'تعذر إكمال العملية. راجع البيانات ثم أعد المحاولة.'));
  }
  return data;
}

function flattenData(data){
  if(Array.isArray(data?.data?.fuels))return data.data.fuels;
  if(Array.isArray(data))return data;
  if(data?.data?.data && Array.isArray(data.data.data))return data.data.data;
  if(Array.isArray(data?.data))return data.data;
  if(data?.data && typeof data.data==='object')return [data.data];
  if(data?.success && typeof data.data==='object')return [data.data];
  return [];
}

function displayValue(row,key){
  if(key==='transactions' && row.transactions===undefined && row.today)return row.today.transactions;
  if(key==='liters' && row.liters===undefined && row.today)return row.today.liters;
  if(key==='sales' && row.sales===undefined && row.today)return row.today.sales;
  if(key==='active_workers' && row.active_workers===undefined && row.today)return row.active_workers;
  if((key==='whitelisted_vehicle_names'||key==='whitelisted_driver_names') && !row[key])return '—';
  if(row[key]===null||row[key]===undefined)return '-';
  if(typeof row[key]==='object')return JSON.stringify(row[key]);
  return row[key];
}

async function load(){
  const c=config[RESOURCE];
  if(!c)return;
  try{
    document.getElementById('reload-btn').disabled=true;
    let endpoint=IS_ARCHIVED&&RESOURCE==='companies'
      ?'/super-admin/companies/archived'
      :(IS_ARCHIVED&&RESOURCE==='users'?'/super-admin/users/archived':c.endpoint);
    if(RESOURCE==='cards'&&isSuperAdmin){
      const selector=document.getElementById('cards-company-select');
      const previousCompany=selector.value;
      const companies=flattenData(await api('/super-admin/companies'));
      selector.innerHTML='<option value="">اختر الشركة</option>'+companies.map(company=>
        `<option value="${escapeHtml(company.id)}">${escapeHtml(company.name)}</option>`
      ).join('');
      selectedCompanyId=companies.some(company=>String(company.id)===previousCompany)
        ?previousCompany
        :String(companies.find(company=>Number(company.vehicle_count)>0)?.id??companies[0]?.id??'');
      selector.value=selectedCompanyId;
      document.getElementById('cards-company-filter').classList.remove('hidden');
      document.getElementById('new-btn').disabled=!selectedCompanyId;
      if(!selectedCompanyId){
        rows=[];
        renderTable(c,rows);
        await loadQrCodes('');
        return;
      }
      endpoint+=`?company_id=${encodeURIComponent(selectedCompanyId)}`;
    }else if(RESOURCE==='wallet'&&isSuperAdmin){
      const selector=document.getElementById('wallet-company-select');
      const selectedCompany=selector.value;
      const companies=flattenData(await api('/super-admin/companies'));
      selector.innerHTML=companies.map(company=>
        `<option value="${escapeHtml(company.id)}">${escapeHtml(company.name)}</option>`
      ).join('');
      selector.value=companies.some(company=>String(company.id)===selectedCompany)
        ?selectedCompany
        :String(companies[0]?.id??'');
      document.getElementById('wallet-company-filter').classList.remove('hidden');
      if(!selector.value){
        rows=[];
        renderTable(c,rows);
        return;
      }
      endpoint+=`?company_id=${encodeURIComponent(selector.value)}`;
    }
    const res=await api(endpoint);
    rows=RESOURCE==='wallet'?(res.data?.company?[res.data.company]:[]):flattenData(res);
    setupFilterDropdowns();
    filterAndRender();
    if(RESOURCE==='cards')await loadQrCodes(selectedCompanyId);
  }catch(e){showMessage(e.message,false)}finally{document.getElementById('reload-btn').disabled=false}
}

// =========================================================================
// Filter helpers
// =========================================================================

// الصفحات التي تظهر فيها فلاتر إضافية
const FILTER_COMPANY_RESOURCES  = ['vehicles','drivers','users','workers','transactions'];
const FILTER_STATION_RESOURCES  = ['workers','users'];
const FILTER_ROLE_RESOURCES     = ['users'];
const FILTER_FUELTYPE_RESOURCES = ['vehicles'];
// الصفحات التي لا تحتاج فلتر حالة (بياناتها ليس بها حقل status منطقي)
const NO_STATUS_RESOURCES = ['audit-logs','fuel-types','transactions','wallet','station-dashboard','worker-shift','worker-history'];

function setupFilterDropdowns(){
  // فلتر الشركة
  const companyFilter = document.getElementById('filter-company');
  if(isSuperAdmin && FILTER_COMPANY_RESOURCES.includes(RESOURCE)){
    const companies=[...new Set(rows.map(r=>r.company_name).filter(Boolean))].sort();
    if(companies.length>1){
      companyFilter.innerHTML='<option value="">كل الشركات</option>'+
        companies.map(n=>`<option value="${escapeHtml(n)}">${escapeHtml(n)}</option>`).join('');
      companyFilter.classList.remove('hidden');
    }else{
      companyFilter.classList.add('hidden');
    }
  }else{
    companyFilter.classList.add('hidden');
  }

  // فلتر المحطة
  const stationFilter = document.getElementById('filter-station');
  if(isSuperAdmin && FILTER_STATION_RESOURCES.includes(RESOURCE)){
    const stations=[...new Set(rows.map(r=>r.station_name).filter(Boolean))].sort();
    if(stations.length>1){
      stationFilter.innerHTML='<option value="">كل المحطات</option>'+
        stations.map(n=>`<option value="${escapeHtml(n)}">${escapeHtml(n)}</option>`).join('');
      stationFilter.classList.remove('hidden');
    }else{
      stationFilter.classList.add('hidden');
    }
  }else{
    stationFilter.classList.add('hidden');
  }

  // فلتر الدور
  const roleFilter = document.getElementById('filter-role');
  roleFilter.classList.toggle('hidden', !FILTER_ROLE_RESOURCES.includes(RESOURCE));

  // فلتر نوع الوقود
  const fuelFilter = document.getElementById('filter-fuel-type');
  if(FILTER_FUELTYPE_RESOURCES.includes(RESOURCE)){
    const fuels=[...new Set(rows.map(r=>r.fuel_type_name).filter(Boolean))].sort();
    if(fuels.length>1){
      fuelFilter.innerHTML='<option value="">كل أنواع الوقود</option>'+
        fuels.map(n=>`<option value="${escapeHtml(n)}">${escapeHtml(n)}</option>`).join('');
      fuelFilter.classList.remove('hidden');
    }else{
      fuelFilter.classList.add('hidden');
    }
  }else{
    fuelFilter.classList.add('hidden');
  }

  // فلتر الحالة
  const statusFilter = document.getElementById('filter-status');
  statusFilter.classList.toggle('hidden', NO_STATUS_RESOURCES.includes(RESOURCE));

  // إخفاء filter-bar كلها لو لا توجد بيانات ومحتاج تُخفى
  document.getElementById('filter-bar').classList.toggle(
    'hidden',
    ['station-dashboard','station-workers','station-devices','worker-shift','worker-history','wallet','transactions'].includes(RESOURCE) && !isSuperAdmin
  );
}

function getActiveFilters(){
  return {
    search:   (document.getElementById('filter-search').value||'').trim().toLowerCase(),
    status:   document.getElementById('filter-status').value,
    company:  document.getElementById('filter-company').value,
    station:  document.getElementById('filter-station').value,
    role:     document.getElementById('filter-role').value,
    fuelType: document.getElementById('filter-fuel-type').value,
  };
}

function rowMatchesFilters(row, filters){
  const c = config[RESOURCE];

  // بحث نصي: نبحث في كل قيم الصف المعروضة
  if(filters.search){
    const haystack = c.columns.map(k=>String(displayValue(row,k)||'')).join(' ').toLowerCase();
    // أضيف أيضاً حقول مهمة غير معروضة كـ username, full_name, name
    const extra = [row.username,row.full_name,row.name,row.phone,row.national_id,row.tag_uid,row.transaction_code]
      .filter(Boolean).join(' ').toLowerCase();
    if(!haystack.includes(filters.search) && !extra.includes(filters.search)) return false;
  }

  // حالة
  if(filters.status && row.status !== filters.status) return false;

  // شركة
  if(filters.company && row.company_name !== filters.company) return false;

  // محطة
  if(filters.station && row.station_name !== filters.station) return false;

  // دور
  if(filters.role && row.role !== filters.role) return false;

  // نوع وقود
  if(filters.fuelType && row.fuel_type_name !== filters.fuelType) return false;

  return true;
}

function filterAndRender(){
  const c=config[RESOURCE];
  if(!c) return;
  const filters = getActiveFilters();
  const filtered = rows.filter(r=>rowMatchesFilters(r,filters));
  const countEl = document.getElementById('filter-count');
  if(rows.length !== filtered.length){
    countEl.textContent = `${filtered.length} من ${rows.length}`;
  }else{
    countEl.textContent = `${rows.length} سجل`;
  }
  renderTable(c,filtered);
}

let visibleRows = [];

function renderTable(c,data){
  visibleRows = Array.isArray(data) ? data : [];
  const canEdit=Boolean(!IS_ARCHIVED&&c.update&&c.fields.length);
  const canDelete=Boolean(c.delete);
  const canArchiveCompany=RESOURCE==='companies'&&!IS_ARCHIVED;
  const canArchiveUser=RESOURCE==='users'&&!IS_ARCHIVED;
  const canRestoreCompany=RESOURCE==='companies'&&IS_ARCHIVED;
  const canRestoreUser=RESOURCE==='users'&&IS_ARCHIVED;
  const canToggleCompanyStatus=canArchiveCompany;
  document.getElementById('table-head').innerHTML=c.columns.map(k=>`<th>${arabicColumns[k]||k}</th>`).join('')+'<th>إجراء</th>';
  document.getElementById('table-body').innerHTML=data.length?data.map((r,i)=>`
    <tr>${c.columns.map(k=>`<td>${displayValue(r,k)}</td>`).join('')}
    <td><div class="action-icon-group"><button class="action-icon-button action-icon-button--view" type="button" onclick="viewRow(${i})" title="عرض" aria-label="عرض"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
    ${canEdit?`<button class="action-icon-button action-icon-button--edit" type="button" onclick="editRow(${i})" title="تعديل" aria-label="تعديل"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>`:''}
    ${RESOURCE==='vehicles'&&r.qr_payload?`<button class="action-icon-button action-icon-button--view" type="button" onclick="printVehicleQrById(${r.id})" title="طباعة QR" aria-label="طباعة QR" style="color:#0047AB;background:#eff6ff;border-color:#bfdbfe"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></button>`:''}
    ${canDelete?`<button class="action-icon-button action-icon-button--delete" type="button" onclick="deleteRow(${i})" title="حذف" aria-label="حذف"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`:''}
    ${canArchiveCompany?`<button class="action-icon-button action-icon-button--delete" type="button" onclick="archiveCompany(${i})" title="حذف الشركة إلى الأرشيف" aria-label="حذف الشركة إلى الأرشيف"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`:''}
    ${canArchiveUser?`<button class="action-icon-button action-icon-button--delete" type="button" onclick="archiveUser(${i})" title="حذف المستخدم إلى الأرشيف" aria-label="حذف المستخدم إلى الأرشيف"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`:''}
    ${canToggleCompanyStatus?`<button class="action-icon-button action-icon-button--toggle" type="button" onclick="toggleCompanyStatus(${i})" title="${r.status==='active'?'تعطيل الشركة':'تفعيل الشركة'}" aria-label="${r.status==='active'?'تعطيل الشركة':'تفعيل الشركة'}"><i class="fa-solid ${r.status==='active'?'fa-ban':'fa-circle-check'}" aria-hidden="true"></i></button>`:''}
    ${canArchiveCompany?`<a class="action-icon-button action-icon-button--view" href="/admin/companies/${r.id}/statement" title="كشف الحساب" aria-label="كشف الحساب" style="text-decoration:none"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></a>`:''}
    ${RESOURCE==='workers'?`<a class="action-icon-button action-icon-button--view" href="/admin/workers/${r.id}/statement" title="كشف حساب العامل" aria-label="كشف حساب العامل" style="text-decoration:none"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></a>`:''}
    ${canRestoreCompany?`<button class="action-icon-button action-icon-button--restore" type="button" onclick="restoreCompany(${i})" title="استعادة الشركة" aria-label="استعادة الشركة"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>`:''}
    ${canRestoreUser?`<button class="action-icon-button action-icon-button--restore" type="button" onclick="restoreUser(${i})" title="استعادة المستخدم" aria-label="استعادة المستخدم"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>`:''}
    ${canRestoreCompany&&r.can_force_delete?`<button class="action-icon-button action-icon-button--delete" type="button" onclick="forceDeleteCompany(${i})" title="مسح نهائي" aria-label="مسح نهائي"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>`:''}</div></td>
    </tr>`).join(''):`<tr><td colspan="${c.columns.length+1}">لا توجد بيانات</td></tr>`;
  if(typeof lucide!=='undefined')lucide.createIcons();
}

function showMessage(text,success=true){
  const el=document.getElementById('message');el.className='card '+(success?'success':'error');
  el.textContent=text;
  setTimeout(()=>el.classList.add('hidden'),5000);
}

function showFormError(text){
  const el=document.getElementById('form-error');
  if(!el)return;
  el.textContent=text;
  el.classList.remove('hidden');
}

function clearFormError(){
  const el=document.getElementById('form-error');
  if(!el)return;
  el.textContent='';
  el.classList.add('hidden');
}

function escapeHtml(value){
  return String(value).replace(/[&<>"']/g,character=>({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  })[character]);
}

async function openForm(row=null){
  const c=config[RESOURCE];currentEditId=row?.id??null;
  const creating=!row;
  if(RESOURCE==='cards'&&isSuperAdmin&&!selectedCompanyId){
    showMessage('اختر الشركة أولاً لعرض سياراتها',false);
    return;
  }
  const fields=creating?(c.createFields||[]):c.fields;
  const lookupOptions={};
  if(c.lookups){
    await Promise.all(Object.entries(c.lookups).map(async([name,path])=>{
      const lookupPath=RESOURCE==='cards'&&isSuperAdmin&&name==='vehicles'
        ?`${path}?company_id=${encodeURIComponent(selectedCompanyId)}`
        :path;
      lookupOptions[name]=flattenData(await api(lookupPath));
    }));
  }
  const formFields=document.getElementById('form-fields');
  const fieldColumn=RESOURCE==='cards'?'col-12':'col-12 col-md-6';
  formFields.innerHTML=fields.map(([key,label,type])=>{
    if(type.startsWith('select:')){
      const source=type.slice('select:'.length);
      if(source==='roles'||source==='worker_roles'){
        const roleLabels=source==='worker_roles'?{
          attendant:'عامل محطة',
          worker:'عامل POS'
        }:{
          company_admin:'مدير شركة',
          station_admin:'مدير محطة',
          super_admin:'مدير النظام (سوبر أدمن)',
          attendant:'مستخدم / عامل محطة',
          worker:'مستخدم POS'
        };
        const options=Object.entries(roleLabels).map(([value,text])=>
          `<option value="${value}" ${row?.role===value||(!row&&value==='attendant')?'selected':''}>${text}</option>`
        ).join('');
        return `<div class="${fieldColumn}"><label class="form-label" for="field-${key}">${label}</label><select class="form-select" id="field-${key}" name="${key}" required>${options}</select></div>`;
      }
      if(lookupOptions[source]){
        const entries=lookupOptions[source];
        const options=entries.map(entry=>{
          const value=source==='fuel-types'?entry.id:entry.id;
          const text=source==='vehicles'
            ?`${entry.plate_number} — ${entry.model}`
            :entry.name;
          return `<option value="${escapeHtml(value)}" ${String(row?.[key]??'')===String(value)?'selected':''}>${escapeHtml(text)}</option>`;
        }).join('');
        const needsScope=key==='company_id'||key==='station_id';
        const required=creating
          ?(c.createRequiredFields||[]).includes(key)
          :(c.requiredFields||[]).includes(key);
        const placeholder=required?'<option value="">اختر...</option>':'';
        return `<div class="${fieldColumn}"${needsScope?` data-user-scope="${key==='company_id'?'company':'station'}"`:''}><label class="form-label" for="field-${key}">${label}</label><select class="form-select" id="field-${key}" name="${key}" ${required?'required':''}>${placeholder}${options}</select></div>`;
      }
      const values=type.split(':')[1].split(',');
      const required=!creating&&(c.requiredFields||[]).includes(key);
      return `<div class="${fieldColumn}"><label class="form-label" for="field-${key}">${label}</label><select class="form-select" id="field-${key}" name="${key}" ${required?'required':''}>${values.map(v=>`<option value="${v}" ${row?.[key]==v||(!row&&key==='status'&&v==='active')?'selected':''}>${v}</option>`).join('')}</select></div>`;
    }
    const required=creating
      ?(c.createRequiredFields||[]).includes(key)
      :(c.requiredFields||[]).includes(key);
    return `<div class="${fieldColumn}"><label class="form-label" for="field-${key}">${label}</label><input class="form-control" id="field-${key}" name="${key}" type="${type==='number'?'number':type==='password'?'password':'text'}" value="${row?.[key]??''}" ${required?'required':''}></div>`;
  }).join('');

  // ---- أسعار الوقود الخاصة بالشركة (إنشاء + تعديل) ----
  if(RESOURCE==='companies'){
    let fuelTypesList=[];
    try{
      const ftRes=await api('/super-admin/fuel-types');
      fuelTypesList=flattenData(ftRes);
    }catch(_){}

    // الأسعار الحالية (عند التعديل)
    const existingPrices={};
    if(row&&row.fuel_prices){
      row.fuel_prices.forEach(function(fp){ existingPrices[fp.fuel_type_id]=fp.price_per_liter; });
    }

    if(fuelTypesList.length>0){
      const section=document.createElement('div');
      section.className='col-12';
      section.id='fuel-prices-section';
      section.innerHTML=
        '<hr class="my-2">'+
        '<div class="fw-bold mb-2" style="font-size:13px;color:#374151">'+
          '<i class="fa-solid fa-tag" style="color:#0047AB;margin-left:6px"></i>'+
          ' أسعار الوقود الخاصة بالشركة '+
          '<span style="font-size:11px;font-weight:400;color:#6b7280;margin-right:6px">(اختياري — إذا تُرك فارغاً يُستخدم السعر العالمي)</span>'+
        '</div>'+
        '<div class="row g-2">'+
          fuelTypesList.map(function(ft){
            return '<div class="col-12 col-md-4">'+
              '<label class="form-label" style="font-size:12px" for="fp-'+ft.id+'">'+
                escapeHtml(ft.name)+
                ' <span style="color:#6b7280;font-weight:400">(عالمي: '+parseFloat(ft.price_per_liter).toFixed(2)+' ج.م)</span>'+
              '</label>'+
              '<input class="form-control form-control-sm"'+
                ' id="fp-'+ft.id+'"'+
                ' data-fuel-type-id="'+ft.id+'"'+
                ' name="fuel_price_'+ft.id+'"'+
                ' type="number"'+
                ' step="0.01" min="0.01"'+
                ' placeholder="'+parseFloat(ft.price_per_liter).toFixed(2)+'"'+
                ' value="'+(existingPrices[ft.id]??'')+'">'+
            '</div>';
          }).join('')+
        '</div>';
      formFields.appendChild(section);
    }
  }
  // ---- نهاية أسعار الوقود ----

  // ---- المركبات المصرح بها للسائق (إنشاء + تعديل) ----
  if(RESOURCE==='drivers'){
    const allVehicles=Array.isArray(lookupOptions.vehicles)?lookupOptions.vehicles:[];
    const selectedVehicleIds=new Set((row?.whitelisted_vehicle_ids||[]).map(id=>String(id)));
    const section=document.createElement('div');
    section.className='col-12';
    section.id='driver-vehicles-section';
    formFields.appendChild(section);

    const renderDriverVehicles=(companyFilterId)=>{
      const filtered=isSuperAdmin
        ?allVehicles.filter(v=>companyFilterId!==''&&String(v.company_id)===String(companyFilterId))
        :allVehicles;
      const bodyHtml=isSuperAdmin&&companyFilterId===''
        ?'<div class="text-muted small py-2">اختر الشركة أولاً لعرض المركبات التابعة لها.</div>'
        :filtered.length===0
          ?'<div class="text-muted small py-2">لا توجد مركبات مسجلة لهذه الشركة حالياً.</div>'
          :'<div class="row g-2" style="max-height:210px;overflow-y:auto">'+
            filtered.map(v=>{
              const checked=selectedVehicleIds.has(String(v.id))?'checked':'';
              return `<div class="col-12 col-md-6">
                <label class="d-flex align-items-center gap-2 p-2 rounded border" style="cursor:pointer;background:#f9fafb;border-color:#e5e7eb;font-size:12.5px">
                  <input class="form-check-input m-0" type="checkbox" name="whitelisted_vehicle_ids[]" value="${escapeHtml(v.id)}" ${checked}>
                  <span><strong style="color:#111827">${escapeHtml(v.plate_number)}</strong>${v.model?` <span style="color:#6b7280">— ${escapeHtml(v.model)}</span>`:''}</span>
                </label>
              </div>`;
            }).join('')+
          '</div>';
      section.innerHTML=
        '<hr class="my-2">'+
        '<div class="fw-bold mb-2" style="font-size:13px;color:#374151">'+
          '<i class="fa-solid fa-car" style="color:#0047AB;margin-left:6px"></i>'+
          ' المركبات المصرح بها للسائق '+
          '<span style="font-size:11px;font-weight:400;color:#6b7280;margin-right:6px">(يمكن تعيين أكثر من سيارة للسائق وأكثر من سائق لنفس السيارة)</span>'+
        '</div>'+
        bodyHtml;
      section.querySelectorAll('input[name="whitelisted_vehicle_ids[]"]').forEach(cb=>{
        cb.addEventListener('change',()=>{
          if(cb.checked)selectedVehicleIds.add(String(cb.value));
          else selectedVehicleIds.delete(String(cb.value));
        });
      });
    };

    if(isSuperAdmin&&creating){
      const companySelect=formFields.querySelector('select[name="company_id"]');
      renderDriverVehicles(companySelect?.value||'');
      companySelect?.addEventListener('change',()=>{
        selectedVehicleIds.clear();
        renderDriverVehicles(companySelect.value||'');
      });
    }else if(isSuperAdmin){
      renderDriverVehicles(row?.company_id??'');
    }else{
      renderDriverVehicles('');
    }
  }
  // ---- نهاية المركبات المصرح بها ----

  if(RESOURCE==='users'){
    const roleSelect=document.querySelector('#form-fields select[name="role"]');
    const companySelect=document.querySelector('#form-fields select[name="company_id"]');
    const stationSelect=document.querySelector('#form-fields select[name="station_id"]');
    const updateScopeFields=()=>{
      if(!roleSelect)return;
      const role=roleSelect.value;
      const companyField=companySelect?.closest('[data-user-scope]');
      const stationField=stationSelect?.closest('[data-user-scope]');
      const needsCompany=role==='company_admin';
      const needsStation=['station_admin','attendant','worker'].includes(role);
      if(companyField)companyField.hidden=!needsCompany;
      if(companySelect){
        companySelect.disabled=!needsCompany;
        companySelect.required=needsCompany&&(creating||(c.requiredFields||[]).includes('company_id'));
      }
      if(stationField)stationField.hidden=!needsStation;
      if(stationSelect){
        stationSelect.disabled=!needsStation;
        stationSelect.required=needsStation&&(creating||(c.requiredFields||[]).includes('station_id'));
      }
    };
    if(roleSelect){
      roleSelect.addEventListener('change',updateScopeFields);
      updateScopeFields();
    }
  }
  document.getElementById('crud-modal-title').textContent=
    `${creating?'إضافة':'تعديل'} — ${PAGE_TITLE}`;
  clearFormError();
  window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('crud-modal')).show();
}

function editRow(index){
  if(RESOURCE==='users'&&rows[index]?.id){
    window.location.href=`/admin/users/${rows[index].id}/edit`;
    return;
  }
  openForm(rows[index]).catch(error=>showMessage(error.message,false));
}

async function archiveUser(index){
  const user=rows[index];
  if(!user||RESOURCE!=='users'||IS_ARCHIVED)return;
  const confirmed=window.confirm(
    `سيتم حذف "${user.full_name||user.username}" من قائمة المستخدمين الحالية وأرشفته. يمكن استعادته لاحقًا. هل تريد المتابعة؟`
  );
  if(!confirmed)return;
  try{
    const result=await api(`/super-admin/users/${user.id}`,{method:'DELETE'});
    showMessage(result.message||'تمت أرشفة المستخدم بنجاح',true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

async function restoreUser(index){
  const user=rows[index];
  if(!user||RESOURCE!=='users'||!IS_ARCHIVED)return;
  if(!window.confirm(`هل تريد استعادة المستخدم "${user.full_name||user.username}" إلى قائمة المستخدمين الحالية؟`))return;
  try{
    const result=await api(`/super-admin/users/${user.id}/restore`,{method:'POST'});
    showMessage(result.message||'تمت استعادة المستخدم بنجاح',true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

async function archiveCompany(index){
  const company=rows[index];
  if(!company||RESOURCE!=='companies')return;
  const confirmed=window.confirm(
    `سيتم حذف "${company.name}" من قائمة الشركات الحالية وأرشفتها مع بياناتها المالية والتشغيلية. يمكن استعادتها لاحقًا. هل تريد المتابعة؟`
  );
  if(!confirmed)return;
  try{
    const result=await api(`/super-admin/companies/${company.id}`,{method:'DELETE'});
    showMessage(result.message||'تمت أرشفة الشركة بنجاح',true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

async function toggleCompanyStatus(index){
  const company=rows[index];
  if(!company||RESOURCE!=='companies'||IS_ARCHIVED)return;
  const status=company.status==='active'?'suspended':'active';
  const action=status==='suspended'?'تعطيل':'تفعيل';
  if(!window.confirm(`هل تريد ${action} الشركة "${company.name}"؟`))return;
  try{
    const result=await api(`/super-admin/companies/${company.id}`,{
      method:'PATCH',
      body:JSON.stringify({status})
    });
    showMessage(result.message||`تم ${action} الشركة بنجاح`,true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

async function restoreCompany(index){
  const company=rows[index];
  if(!company||RESOURCE!=='companies'||!IS_ARCHIVED)return;
  if(!window.confirm(`هل تريد استعادة الشركة "${company.name}" إلى قائمة الشركات الحالية؟`))return;
  try{
    const result=await api(`/super-admin/companies/${company.id}/restore`,{
      method:'POST'
    });
    showMessage(result.message||'تمت استعادة الشركة بنجاح',true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

async function forceDeleteCompany(index){
  const company=rows[index];
  if(!company||RESOURCE!=='companies'||!IS_ARCHIVED||!company.can_force_delete)return;
  if(!window.confirm(`سيتم مسح الشركة "${company.name}" نهائياً مع حساباتها. لا يمكن استعادتها بعد ذلك. هل تريد المتابعة؟`))return;
  try{
    const result=await api(`/super-admin/companies/${company.id}/force`,{method:'DELETE'});
    showMessage(result.message||'تم المسح النهائي للشركة بنجاح',true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

function getBarcodePrintPreset(){
  const sizeKey=localStorage.getItem('petrofleet_barcode_size')==='40x58'?'40x58':'38x50';
  return sizeKey==='40x58'
    ?{key:'40x58',w:'40mm',h:'58mm',qr:'34mm',qrPx:520,title:'7.5pt',plate:'10.5pt',meta:'6.5pt',pad:'2.5mm',gap:'1.8mm'}
    :{key:'38x50',w:'38mm',h:'50mm',qr:'30mm',qrPx:480,title:'6.5pt',plate:'9.5pt',meta:'6pt',pad:'2mm',gap:'1.4mm'};
}

async function openQrPrintWindow(targetRows,titleText){
  if(!window.PetroFleetQRCode){
    showMessage('مكتبة إنشاء رمز QR غير جاهزة حالياً',false);
    return;
  }
  const printable=(targetRows||[]).filter(r=>r&&r.qr_payload);
  if(!printable.length){
    showMessage('لا توجد مركبات ظاهرة تحتوي على رمز QR للطباعة',false);
    return;
  }
  const preset=getBarcodePrintPreset();
  try{
    const items=[];
    for(const row of printable){
      const offscreen=document.createElement('canvas');
      await window.PetroFleetQRCode.toCanvas(offscreen,row.qr_payload,{
        width:preset.qrPx,
        margin:0,
        errorCorrectionLevel:'M',
        color:{dark:'#000000',light:'#FFFFFF'}
      });
      items.push({
        dataUrl:offscreen.toDataURL('image/png'),
        plate:row.plate_number||'—',
        company:row.company_name||''
      });
    }
    const w=window.open('','_blank','width=420,height=560');
    if(!w){
      showMessage('يرجى السماح بالنوافذ المنبثقة للطباعة',false);
      return;
    }
    const labelsHtml=items.map(item=>`
      <div class="label">
        <div class="brand">PETROFLEET</div>
        <img class="qr" src="${item.dataUrl}" alt="QR ${escapeHtml(item.plate)}">
        <div class="plate">${escapeHtml(item.plate)}</div>
        ${item.company?`<div class="company">${escapeHtml(item.company)}</div>`:''}
      </div>`).join('');
    w.document.write(`<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="UTF-8">
      <title>${escapeHtml(titleText)}</title>
      <style>
        @page{size:${preset.w} ${preset.h};margin:0}
        *{box-sizing:border-box;-webkit-print-color-adjust:exact;print-color-adjust:exact}
        html,body{margin:0;padding:0;width:${preset.w};background:#fff;color:#000;font-family:Arial,"Segoe UI",Tahoma,sans-serif}
        .label{width:${preset.w};height:${preset.h};padding:${preset.pad};display:flex;flex-direction:column;align-items:center;justify-content:center;gap:${preset.gap};text-align:center;overflow:hidden;page-break-inside:avoid;break-inside:avoid;page-break-after:always;break-after:page}
        .label:last-child{page-break-after:auto;break-after:auto}
        .brand{font-size:${preset.title};font-weight:900;letter-spacing:.08em;color:#000;direction:ltr;line-height:1}
        .qr{width:${preset.qr};height:${preset.qr};display:block;image-rendering:pixelated}
        .plate{font-size:${preset.plate};font-weight:900;line-height:1.15;max-width:100%;word-break:break-word;color:#000}
        .company{font-size:${preset.meta};font-weight:800;color:#000;line-height:1.15;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
      </style></head>
      <body>${labelsHtml}
      <script>
        (function(){
          var imgs=Array.prototype.slice.call(document.images);
          var done=function(){setTimeout(function(){window.focus();window.print();},80);};
          var left=imgs.length;
          if(!left){done();return;}
          imgs.forEach(function(img){
            if(img.complete){if(--left===0)done();}
            else{img.onload=img.onerror=function(){if(--left===0)done();};}
          });
          window.onafterprint=function(){window.close();};
        })();
      <\/script></body></html>`);
    w.document.close();
  }catch(err){
    console.error('QR print error',err);
    showMessage(`تعذر طباعة رمز QR: ${err.message}`,false);
  }
}

function printVehicleQrByRow(row){
  return openQrPrintWindow([row],`QR — ${row?.plate_number||''}`);
}

function printVisibleVehiclesQr(){
  if(RESOURCE!=='vehicles')return;
  return openQrPrintWindow(visibleRows,`QR المركبات (${visibleRows.length})`);
}

function printVehicleQrById(id){
  const row=rows.find(r=>String(r.id)===String(id));
  if(row)printVehicleQrByRow(row);
}

function viewRow(index){
  const row=rows[index];
  if(!row)return;
  const c=config[RESOURCE];
  document.getElementById('record-view-title').textContent=
    `تفاصيل ${PAGE_TITLE}`;

  if(RESOURCE==='vehicles'){
    const fields=[
      ...(isSuperAdmin?[['الشركة',row.company_name]]:[]),
      ['رقم اللوحة',row.plate_number],
      ['الطراز',row.model],
      ['نوع الوقود',row.fuel_type_name],
      ['حد العملية (لتر)',row.max_liters_per_tx],
      ['الحد اليومي (لتر)',row.daily_limit_liters],
      ['الحد الشهري (لتر)',row.monthly_limit_liters],
      ['الحالة',row.status],
      ['السائقون المصرح لهم',row.whitelisted_driver_names||'—'],
      ['كود NFC',row.tag_uid||'—'],
      ['حالة NFC',row.nfc_status||'—'],
    ];
    document.getElementById('record-view-fields').innerHTML=
      fields.map(([label,value])=>`
        <div class="col-12 col-md-6">
          <dt class="small fw-bold text-secondary">${escapeHtml(label)}</dt>
          <dd class="mb-0 mt-1 text-break">${escapeHtml(String(value??'—'))}</dd>
        </div>`).join('')
      +(row.qr_payload?`
        <div class="col-12 mt-2">
          <dt class="small fw-bold text-secondary mb-2">رمز QR</dt>
          <dd class="mb-0 d-flex flex-column align-items-start gap-2">
            <canvas id="veh-qr-canvas" width="200" height="200"
              style="border:1px solid #e5e7eb;border-radius:10px"
              aria-label="رمز QR للمركبة ${escapeHtml(row.plate_number)}"></canvas>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <a id="veh-qr-dl" download="qr-${escapeHtml(row.plate_number)}.png"
                style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9px;background:#0047AB;color:#fff;font-weight:700;font-size:13px;text-decoration:none">
                <i class="fa-solid fa-download" aria-hidden="true"></i> تحميل
              </a>
              <button id="veh-qr-print" type="button"
                style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:9px;background:#111827;color:#fff;font-weight:700;font-size:13px;border:0;cursor:pointer">
                <i class="fa-solid fa-print" aria-hidden="true"></i> طباعة
              </button>
            </div>
          </dd>
        </div>`:'');

    window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('record-view-modal')).show();

    if(row.qr_payload&&window.PetroFleetQRCode){
      requestAnimationFrame(async()=>{
        const canvas=document.getElementById('veh-qr-canvas');
        if(!canvas)return;
        try{
          await window.PetroFleetQRCode.toCanvas(canvas,row.qr_payload,{width:200,margin:2});
          const dataUrl=canvas.toDataURL('image/png');
          document.getElementById('veh-qr-dl').href=dataUrl;
          document.getElementById('veh-qr-print')?.addEventListener('click',()=>printVehicleQrByRow(row));
        }catch(err){console.error('QR error',err)}
      });
    }
    return;
  }

  document.getElementById('record-view-fields').innerHTML=c.columns.map(key=>`
    <div class="col-12 col-md-6">
      <dt class="small fw-bold text-secondary">${escapeHtml(arabicColumns[key]||key)}</dt>
      <dd class="mb-0 mt-1 text-break">${escapeHtml(displayValue(row,key))}</dd>
    </div>`).join('')
  // أسعار الوقود الخاصة بالشركة في modal العرض
  +(RESOURCE==='companies'&&Array.isArray(row.fuel_prices)&&row.fuel_prices.length>0
    ? '<div class="col-12"><hr class="my-2">'+
        '<dt class="small fw-bold text-secondary mb-2">'+
          '<i class="fa-solid fa-tag" style="color:#0047AB;margin-left:5px"></i>'+
          ' أسعار الوقود الخاصة'+
        '</dt>'+
        '<dd class="mb-0"><div class="d-flex flex-wrap gap-2">'+
          row.fuel_prices.map(fp=>
            '<span style="display:inline-flex;align-items:center;gap:5px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:5px 10px;font-size:12px">'+
              '<strong>'+escapeHtml(fp.fuel_type_name||'')+'</strong>'+
              '<span style="color:#0047AB;font-weight:700">'+parseFloat(fp.price_per_liter).toFixed(2)+' ج.م/لتر</span>'+
            '</span>'
          ).join('')+
        '</div></dd>'+
      '</div>'
    : (RESOURCE==='companies'
        ? '<div class="col-12"><hr class="my-2"><dt class="small fw-bold text-secondary">أسعار الوقود الخاصة</dt><dd class="mb-0 text-secondary" style="font-size:12px">لم تُضبط — يُستخدم السعر العالمي</dd></div>'
        : '')
  );
  window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('record-view-modal')).show();
}

async function loadQrCodes(companyId=''){
  const panel=document.getElementById('qr-codes-panel');
  panel.classList.remove('hidden');
  if(isSuperAdmin&&!companyId){
    qrVehicles=[];
    document.getElementById('qr-codes-body').innerHTML='<tr><td colspan="4">اختر شركة لعرض السيارات</td></tr>';
    return;
  }
  const endpoint=isSuperAdmin
    ?`/company/qr-codes?company_id=${encodeURIComponent(companyId)}`
    :'/company/qr-codes';
  const result=await api(endpoint);
  qrVehicles=flattenData(result);
  document.getElementById('qr-codes-body').innerHTML=qrVehicles.length
    ?qrVehicles.map((vehicle,index)=>`
      <tr>
        <td>${escapeHtml(vehicle.plate_number)}</td>
        <td>${escapeHtml(vehicle.model)}</td>
        <td>${escapeHtml(vehicle.status)}</td>
        <td><button class="muted" type="button" onclick="showVehicleQr(${index})">عرض / تحميل QR</button></td>
      </tr>`).join('')
    :'<tr><td colspan="4">لا توجد سيارات لإنشاء رموز QR لها</td></tr>';
}

async function showVehicleQr(index){
  const vehicle=qrVehicles[index];
  if(!vehicle)return;
  const canvas=document.getElementById('qr-canvas');
  try{
    await window.PetroFleetQRCode.toCanvas(canvas,vehicle.qr_payload,{width:220,margin:2});
    document.getElementById('qr-vehicle-label').textContent=`${vehicle.plate_number} — ${vehicle.model}`;
    document.getElementById('qr-payload').textContent=vehicle.qr_payload;
    document.getElementById('qr-download').href=canvas.toDataURL('image/png');
    document.getElementById('qr-preview').classList.remove('hidden');
  }catch(error){
    showMessage(`تعذر إنشاء رمز QR: ${error.message}`,false);
  }
}

async function deleteRow(index){
  const row=rows[index];
  const endpoint=config[RESOURCE]?.delete;
  if(!row||!endpoint||!window.confirm(`هل تريد حذف العامل "${row.full_name}"؟`))return;
  try{
    const result=await api(`${endpoint}/${row.id}`,{method:'DELETE'});
    showMessage(result.message||'تم الحذف بنجاح',true);
    await load();
  }catch(error){showMessage(error.message,false)}
}

const newButton=document.getElementById('new-btn');
if(RESOURCE==='cards')newButton.textContent='إضافة بطاقة NFC';
if(IS_ARCHIVED)newButton.classList.add('hidden');
if(!config[RESOURCE]?.create||!Array.isArray(config[RESOURCE]?.createFields)){
  newButton.classList.add('hidden');
}
newButton.addEventListener('click',()=>{
  if(!config[RESOURCE]?.create||!Array.isArray(config[RESOURCE]?.createFields))return;
  if(RESOURCE==='users'){
    window.location.href='/admin/users/create';
    return;
  }
  openForm().catch(error=>showMessage(error.message,false));
});
document.getElementById('cancel-btn').addEventListener('click',()=>window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('crud-modal')).hide());
document.getElementById('reload-btn').addEventListener('click',load);
document.getElementById('export-excel')?.addEventListener('click',()=>{
  const c=config[RESOURCE];
  if(!c||!Array.isArray(c.columns)){
    showMessage('لا توجد أعمدة قابلة للتصدير في هذه الصفحة',false);
    return;
  }
  const title=PAGE_TITLE;
  const exportRows=[
    c.columns.map(key=>arabicColumns[key]||key),
    ...rows.map(row=>c.columns.map(key=>displayValue(row,key)))
  ];
  try{
    window.PetroFleetAdminExport.downloadExcelCsv(exportRows,`${title}-${new Date().toISOString().slice(0,10)}`);
  }catch(error){
    console.error('Admin Excel export failed:',error);
    showMessage(error.message||'تعذر تصدير البيانات إلى Excel',false);
  }
});
document.getElementById('export-pdf')?.addEventListener('click',()=>window.print());
const walletCompanySelect=document.getElementById('wallet-company-select');
if(isSuperAdmin&&RESOURCE==='wallet'){
  walletCompanySelect.addEventListener('change',load);
}
const cardsCompanySelect=document.getElementById('cards-company-select');
if(isSuperAdmin&&RESOURCE==='cards'){
  cardsCompanySelect.addEventListener('change',load);
}
document.getElementById('crud-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const c=config[RESOURCE];const fd=new FormData(e.target);const body={};
  fd.forEach((value,key)=>{
    if(value==='')return;
    // نتجاهل حقول fuel_price_* من الـ FormData — هنتعامل معها تحت
    if(key.startsWith('fuel_price_'))return;
    // نتجاهل حقول المركبات المصرح بها — هنتعامل معها كمصفوفة تحت
    if(key==='whitelisted_vehicle_ids[]')return;
    body[key]=value;
  });

  if(RESOURCE==='drivers'){
    body['whitelisted_vehicle_ids']=Array.from(
      document.querySelectorAll('#driver-vehicles-section input[name="whitelisted_vehicle_ids[]"]:checked')
    ).map(inp=>parseInt(inp.value,10)).filter(n=>!Number.isNaN(n));
  }

  // تجميع أسعار الوقود الخاصة بالشركة
  if(RESOURCE==='companies'){
    const priceSections=document.querySelectorAll('#fuel-prices-section input[data-fuel-type-id]');
    if(priceSections.length>0){
      const fuelPrices=[];
      priceSections.forEach(function(inp){
        const v=inp.value.trim();
        if(v!==''&&parseFloat(v)>0){
          fuelPrices.push({fuel_type_id:parseInt(inp.dataset.fuelTypeId),price_per_liter:parseFloat(v)});
        }
      });
      if(fuelPrices.length>0) body['fuel_prices']=fuelPrices;
    }
  }

  let path=currentEditId?c.update:c.create;
  let method=currentEditId?(c.updateMethod||'PATCH'):'POST';
  if(!path){showMessage('لا يوجد مسار حفظ لهذا النموذج',false);return}
  if(currentEditId)path=path+'/'+currentEditId;
  if(RESOURCE==='cards'&&isSuperAdmin){
    path+=`?company_id=${encodeURIComponent(selectedCompanyId)}`;
  }

  // لو تعديل شركة وفيه أسعار وقود → أرسلهم على endpoint منفصل
  if(RESOURCE==='companies'&&currentEditId&&body['fuel_prices']){
    try{
      await api(`/super-admin/companies/${currentEditId}/fuel-prices`,{
        method:'PUT',
        body:JSON.stringify({prices:body['fuel_prices']})
      });
    }catch(_){}
    delete body['fuel_prices'];
  }

  try{
    const res=await api(path,{method,body:JSON.stringify(body)});
    clearFormError();
    showMessage(res.message||'تم الحفظ بنجاح',true);
    window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('crud-modal')).hide();
    e.target.reset();
    await load();
  }
  catch(err){
    showFormError(err.message);
    showMessage(err.message,false);
  }
});
if(token)load();else window.location.replace('/login');

// ربط أحداث الفلاتر
['filter-search','filter-status','filter-company','filter-station','filter-role','filter-fuel-type']
  .forEach(id=>{
    const el=document.getElementById(id);
    if(!el)return;
    el.addEventListener('input',filterAndRender);
    el.addEventListener('change',filterAndRender);
  });

document.getElementById('filter-clear').addEventListener('click',()=>{
  document.getElementById('filter-search').value='';
  document.getElementById('filter-status').value='';
  document.getElementById('filter-company').value='';
  document.getElementById('filter-station').value='';
  document.getElementById('filter-role').value='';
  document.getElementById('filter-fuel-type').value='';
  filterAndRender();
});

async function handleLogout(event){
  event.preventDefault();
  const form=event.currentTarget;
  try{
    if(token) await fetch(API+'/auth/logout',{method:'POST',headers:{'Accept':'application/json','Authorization':'Bearer '+token}});
  }catch(error){console.error('Logout token revocation failed:',error)}
  localStorage.removeItem('petrofleet_token');
  localStorage.removeItem('petrofleet_user');
  localStorage.removeItem('petrofleet_persona');
  form.submit();
}
</script>
<script>lucide.createIcons();</script>
</body>
</html>
