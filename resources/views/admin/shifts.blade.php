<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>إدارة الشيفتات | PETROFLEET</title>
  @vite(['resources/css/app.css', 'resources/css/admin-crud.css'])
  @vite(['resources/js/app.js', 'resources/js/admin-crud-bootstrap.js'])
  <link rel="stylesheet" href="/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    *{box-sizing:border-box}
    body{margin:0;background:#f9fafb;font-family:Arial,"Segoe UI",Tahoma,sans-serif;color:#111827}
    .shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}

    /* ── Sidebar ── */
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
    .sidebar-logout{display:flex;width:100%;min-height:42px;align-items:center;gap:10px;text-align:right;background:#f3f4f6;color:#111827;border:0;border-radius:10px;padding:9.5px 12px;font-size:13px;font-weight:700;cursor:pointer;transition:background .15s,color .15s}
    .sidebar-logout:hover{background:#e5e7eb;color:#111827}
    .sidebar-logout i,.sidebar-logout svg{width:16px;height:16px;flex:0 0 16px}

    /* ── Main column & topbar ── */
    .main-column{min-width:0;display:flex;flex-direction:column;min-height:100vh;background:#f9fafb}
    .page-topbar{position:sticky;top:0;z-index:1020;border-bottom:1px solid #e5e7eb;background:#fff;box-shadow:0 1px 3px rgb(17 24 39 / 4%)}
    .page-topbar-inner{display:flex;max-width:1440px;min-height:64px;margin:0 auto;align-items:center;justify-content:space-between;gap:16px;padding:0 24px}
    .page-topbar-left{display:flex;min-width:0;align-items:center;gap:12px}
    .page-topbar-title{margin:0;color:#111827;font-size:16px;font-weight:900;white-space:nowrap}
    .page-topbar-actions{display:flex;flex-shrink:0;align-items:center;gap:8px}

    /* ── Main ── */
    main{width:100%;max-width:1440px;margin:0 auto;padding:20px 24px 24px;min-width:0}

    /* ── Buttons ── */
    .btn{border:0;border-radius:9px;min-height:38px;padding:7px 14px;font-weight:700;font-size:12.5px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;white-space:nowrap;transition:background .15s,border-color .15s,color .15s}
    .btn:disabled{opacity:.6;cursor:not-allowed}
    .btn-primary{background:#0047AB;color:#fff;border:1px solid #0047AB}
    .btn-primary:hover:not(:disabled){background:#003a8c;border-color:#003a8c}
    .btn-dark{background:#111827;color:#fff;border:1px solid #111827}
    .btn-dark:hover:not(:disabled){background:#1f2937}
    .btn-muted{background:#fff;color:#111827;border:1px solid #d1d5db}
    .btn-muted:hover:not(:disabled){border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .btn-danger{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .btn-danger:hover:not(:disabled){background:#fee2e2}
    .btn-sm{min-height:32px;padding:5px 10px;font-size:11.5px;border-radius:8px}

    /* ── KPI strip ── */
    .kpi-strip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}
    .kpi{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;display:flex;flex-direction:column;gap:4px;min-width:0}
    .kpi-label{font-size:11.5px;font-weight:700;color:#6b7280}
    .kpi-value{font-size:20px;font-weight:900;color:#111827;line-height:1.15;font-variant-numeric:tabular-nums}
    .kpi--blue .kpi-value{color:#0047AB}
    .kpi--green .kpi-value{color:#047857}
    .kpi--amber .kpi-value{color:#b45309}

    /* ── Filter panel ── */
    .filter-panel{background:#f9fafb;border-bottom:1px solid #e5e7eb;padding:12px 16px}
    .filter-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr)) auto;gap:10px;align-items:end}
    .filter-item{display:flex;flex-direction:column;gap:4px;min-width:0}
    .filter-item label{font-size:11px;font-weight:700;color:#6b7280;white-space:nowrap}
    .filter-item input,.filter-item select{height:36px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:12px;outline:none;width:100%;background:#fff;color:#111827}
    .filter-item input:focus,.filter-item select:focus{border-color:#0047AB}

    /* ── Table ── */
    .table-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden}
    .table-card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-bottom:1px solid #e5e7eb;background:#fff;flex-wrap:wrap}
    .table-card-heading{display:inline-flex;align-items:center;gap:8px;min-width:0}
    .table-card-title{margin:0;color:#111827;font-size:13.5px;font-weight:800;white-space:nowrap}
    .table-count-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#f3f4f6;color:#4b5563;font-size:11px;font-weight:700;font-variant-numeric:tabular-nums}
    .table-card-actions{display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap}
    .table-scroll{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:12px;min-width:1080px}
    thead th{background:#111827;color:#fff;text-align:right;padding:11px 10px;font-weight:700;white-space:nowrap}
    tbody tr{transition:background .1s}
    tbody tr:hover{background:#f8faff}
    tbody tr.row-discrepancy{background:#fffbeb}
    tbody tr.row-discrepancy:hover{background:#fef3c7}
    tbody td{border-bottom:1px solid #f3f4f6;padding:10px;vertical-align:middle}
    tbody tr:last-child td{border-bottom:0}
    .mono{font-family:Consolas,monospace;font-size:11.5px;color:#0047AB;font-weight:700}
    .td-muted{color:#6b7280;font-size:11px}
    .meter-cell{display:flex;flex-direction:column;gap:3px}
    .meter-val{font-family:Consolas,monospace;font-weight:800;color:#111827;font-size:12px}
    .meter-thumb-link{display:inline-flex;align-items:center;gap:4px;font-size:10.5px;font-weight:700;color:#0047AB;text-decoration:none}
    .meter-thumb-link:hover{text-decoration:underline}

    /* ── Badges ── */
    .badge{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
    .badge-green{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .badge-gray{background:#f3f4f6;color:#374151;border:1px solid #e5e7eb}
    .badge-amber{background:#fffbeb;color:#b45309;border:1px solid #fde68a}
    .badge-red{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .pulse-dot{width:7px;height:7px;border-radius:999px;background:#059669;display:inline-block}

    /* ── Pagination ── */
    .pagination-bar{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-top:1px solid #e5e7eb;background:#fff;flex-wrap:wrap;font-size:12px;color:#6b7280}
    .pagination-btns{display:flex;gap:6px;align-items:center}

    /* ── Modal ── */
    .modal-overlay{position:fixed;inset:0;z-index:2000;background:rgb(17 24 39 / 45%);display:none;align-items:center;justify-content:center;padding:16px}
    .modal-overlay.is-open{display:flex}
    .modal-box{width:100%;max-width:520px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;box-shadow:0 20px 50px rgb(17 24 39 / 18%);max-height:92vh;display:flex;flex-direction:column}
    .modal-header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e5e7eb}
    .modal-header h2{margin:0;font-size:15px;font-weight:900;color:#111827}
    .modal-close{border:0;background:#f3f4f6;color:#111827;width:30px;height:30px;border-radius:8px;cursor:pointer;font-weight:700}
    .modal-body{padding:18px;display:grid;gap:12px;overflow-y:auto}
    .form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .form-group{display:flex;flex-direction:column;gap:5px}
    .form-group label{font-size:12px;font-weight:700;color:#374151}
    .form-group input,.form-group select{height:40px;padding:8px 12px;border:1px solid #d1d5db;border-radius:9px;font-size:13px;background:#fff;color:#111827;outline:none}
    .form-group input[type="file"]{height:auto;padding:7px 10px;font-size:12px}
    .form-group input:focus,.form-group select:focus{border-color:#0047AB}
    .summary-box{background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:12px;display:grid;grid-template-columns:repeat(4,1fr);gap:8px;text-align:center}
    .summary-box span{display:block;font-size:10.5px;color:#6b7280;font-weight:700}
    .summary-box strong{display:block;font-size:13.5px;color:#111827;font-weight:900;margin-top:2px}
    .summary-box .is-blue{color:#0047AB}
    .calc-preview{background:#eff6ff;border:1px solid #bfdbfe;color:#0047AB;border-radius:10px;padding:10px 12px;font-size:12.5px;font-weight:800;display:flex;justify-content:space-between;align-items:center}
    .modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:12px 18px;border-top:1px solid #e5e7eb;background:#f9fafb}

    /* ── Toast ── */
    .toast{position:fixed;bottom:20px;left:20px;z-index:3000;background:#111827;color:#fff;padding:10px 16px;border-radius:10px;font-size:12.5px;font-weight:700;opacity:0;pointer-events:none;transform:translateY(10px);transition:opacity .2s,transform .2s;max-width:420px}
    .toast.is-show{opacity:1;transform:translateY(0)}
    .toast.is-error{background:#b91c1c}
    .toast.is-success{background:#047857}
    .toast.is-warn{background:#b45309}

    @media (max-width:1100px){
      .filter-row{grid-template-columns:repeat(2,minmax(0,1fr))}
      .kpi-strip{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media (max-width:767.98px){
      .shell{grid-template-columns:minmax(0,1fr)}
      main{padding:14px}
      .kpi-strip{grid-template-columns:1fr 1fr}
      .filter-row{grid-template-columns:1fr}
      .form-grid-2{grid-template-columns:1fr}
      .summary-box{grid-template-columns:repeat(2,1fr)}
    }
  </style>
</head>
<body>
<div class="shell">

  @php
    $sidebarLinks = [
      ['لوحة المؤشرات',    '/admin',              'layout-dashboard'],
      ['الشركات',          '/admin/companies',    'building-2'],
      ['المحطات والأجهزة', '/admin/stations',     'fuel'],
      ['المستخدمون',       '/admin/users',        'users'],
      ['العمال',           '/admin/workers',      'hard-hat'],
      ['الشيفتات',         '/admin/shifts',       'clock'],
      ['المركبات',         '/admin/vehicles',     'car-front'],
      ['السائقون',         '/admin/drivers',      'id-card'],
      ['الوقود والأسعار',  '/admin/fuel-types',   'droplet'],
      ['سجل التفويلات',    '/admin/transactions', 'receipt-text'],
      ['سجل التدقيق',      '/admin/audit-logs',   'clipboard-list'],
      ['الإعدادات',        '/settings',           'settings'],
    ];
  @endphp

  <aside id="admin-sidebar" class="sidebar offcanvas-md offcanvas-start" tabindex="-1" aria-labelledby="sidebar-title">
    <div class="offcanvas-header sidebar-header">
      <a class="sidebar-brand" href="/admin">
        <span class="sidebar-brand-mark"><i data-lucide="fuel" class="h-4 w-4"></i></span>
        <span>
          <span class="block">PETROFLEET</span>
          <span id="sidebar-title" style="display:block;font-size:11px;font-weight:700;color:#0047AB;letter-spacing:0">إدارة النظام</span>
        </span>
      </a>
      <button class="btn-close d-md-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="إغلاق القائمة"></button>
    </div>
    <div class="sidebar-caption">الإدارة</div>
    <nav class="sidebar-nav" aria-label="أقسام الإدارة">
      @foreach($sidebarLinks as [$label, $href, $icon])
        <a href="{{ $href }}" class="sidebar-link{{ request()->is(ltrim($href,'/')) ? ' is-active' : '' }}" @if(request()->is(ltrim($href,'/'))) aria-current="page" @endif>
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
        <div class="page-topbar-left">
          <button class="btn btn-outline-secondary d-md-none sidebar-toggle" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="فتح القائمة">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <h1 class="page-topbar-title">إدارة الشيفتات (بداية ونهاية الشيفت)</h1>
        </div>
        <div class="page-topbar-actions">
          @include('partials.notifications-bell')
        </div>
      </div>
    </header>

    <main>
      {{-- KPI Strip --}}
      <div class="kpi-strip">
        <div class="kpi kpi--blue">
          <span class="kpi-label">إجمالي الشيفتات</span>
          <span class="kpi-value" id="kpi-total">—</span>
        </div>
        <div class="kpi kpi--green">
          <span class="kpi-label">الشيفتات النشطة الآن</span>
          <span class="kpi-value" id="kpi-active">—</span>
        </div>
        <div class="kpi">
          <span class="kpi-label">لترات العداد (الصفحة)</span>
          <span class="kpi-value" id="kpi-meter-liters">—</span>
        </div>
        <div class="kpi kpi--amber">
          <span class="kpi-label">فروقات قراءة العداد</span>
          <span class="kpi-value" id="kpi-discrepancies">—</span>
        </div>
      </div>

      {{-- Table Card --}}
      <div class="table-card">
        <div class="table-card-header">
          <div class="table-card-heading">
            <h2 class="table-card-title">سجل بداية ونهاية الشيفتات</h2>
            <span class="table-count-badge" id="shifts-count">—</span>
          </div>
          <div class="table-card-actions">
            <button type="button" class="btn btn-muted btn-sm" id="btn-refresh">
              <i class="fa-solid fa-rotate"></i>
              <span>تحديث</span>
            </button>
            <button type="button" class="btn btn-primary btn-sm" id="btn-open-start">
              <i class="fa-solid fa-play"></i>
              <span>بدء شيفت جديد</span>
            </button>
          </div>
        </div>

        {{-- Filters --}}
        <form class="filter-panel" id="filter-form">
          <div class="filter-row">
            <div class="filter-item">
              <label for="f-search">بحث (عامل / محطة / جهاز)</label>
              <input type="text" id="f-search" placeholder="ابحث...">
            </div>
            <div class="filter-item">
              <label for="f-status">الحالة</label>
              <select id="f-status">
                <option value="">الكل</option>
                <option value="active">نشط</option>
                <option value="closed">مغلق</option>
              </select>
            </div>
            <div class="filter-item">
              <label for="f-station">المحطة</label>
              <select id="f-station">
                <option value="">كل المحطات</option>
              </select>
            </div>
            <div class="filter-item">
              <label for="f-worker">العامل</label>
              <select id="f-worker">
                <option value="">كل العمال</option>
              </select>
            </div>
            <div class="filter-item">
              <label for="f-from">من تاريخ</label>
              <input type="date" id="f-from">
            </div>
            <div class="filter-item">
              <label for="f-to">إلى تاريخ</label>
              <input type="date" id="f-to">
            </div>
            <div class="filter-item">
              <label>&nbsp;</label>
              <div style="display:flex;gap:6px">
                <button type="submit" class="btn btn-dark btn-sm" style="height:36px">تطبيق</button>
                <button type="button" class="btn btn-muted btn-sm" id="btn-reset-filters" style="height:36px">مسح</button>
              </div>
            </div>
          </div>
        </form>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>الحالة</th>
                <th>العامل / المحطة</th>
                <th>بداية الشيفت</th>
                <th>نهاية الشيفت</th>
                <th>عداد البداية</th>
                <th>عداد النهاية</th>
                <th>لترات العداد (تلقائي)</th>
                <th>العهدة / النقدية</th>
                <th>العمليات / المبيعات (تلقائي)</th>
                <th>إجراء</th>
              </tr>
            </thead>
            <tbody id="shifts-tbody">
              <tr><td colspan="11" style="text-align:center;padding:28px;color:#6b7280">جاري تحميل الشيفتات...</td></tr>
            </tbody>
          </table>
        </div>

        <div class="pagination-bar">
          <span id="pagination-info">—</span>
          <div class="pagination-btns">
            <button type="button" class="btn btn-muted btn-sm" id="btn-prev" disabled>السابق</button>
            <button type="button" class="btn btn-muted btn-sm" id="btn-next" disabled>التالي</button>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

{{-- Start Shift Modal --}}
<div class="modal-overlay" id="start-modal" role="dialog" aria-modal="true" aria-labelledby="start-modal-title">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="start-modal-title">بدء شيفت جديد</h2>
      <button type="button" class="modal-close" data-close="start-modal" aria-label="إغلاق">✕</button>
    </div>
    <form id="start-shift-form">
      <div class="modal-body">
        <div class="form-grid-2">
          <div class="form-group">
            <label for="s-worker">العامل *</label>
            <select id="s-worker" required>
              <option value="">اختر العامل</option>
            </select>
          </div>
          <div class="form-group">
            <label for="s-station">المحطة *</label>
            <select id="s-station" required>
              <option value="">اختر المحطة</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="s-device">جهاز POS (اختياري)</label>
          <select id="s-device">
            <option value="">بدون تحديد جهاز</option>
          </select>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label for="s-opening-meter">قراءة العداد عند البداية *</label>
            <input type="number" id="s-opening-meter" min="0" step="0.01" placeholder="مثال: 15230.50" required>
          </div>
          <div class="form-group">
            <label for="s-opening-cash">عهدة بداية الشيفت (ج.م)</label>
            <input type="number" id="s-opening-cash" min="0" step="0.01" value="0">
          </div>
        </div>
        <div class="form-group">
          <label for="s-opening-image">صورة العداد عند البداية (اختياري للأدمن)</label>
          <input type="file" id="s-opening-image" accept="image/*" capture="environment">
        </div>
        <p style="margin:0;font-size:11.5px;color:#6b7280">
          يتم تلقائياً مقارنة قراءة البداية مع إغلاق آخر شيفت لنفس المحطة/الجهاز، وفي حال وجود أي خلاف يُرسل إشعار فوري للمدير.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-muted" data-close="start-modal">إلغاء</button>
        <button type="submit" class="btn btn-primary" id="btn-submit-start">بدء الشيفت الآن</button>
      </div>
    </form>
  </div>
</div>

{{-- End Shift Modal --}}
<div class="modal-overlay" id="end-modal" role="dialog" aria-modal="true" aria-labelledby="end-modal-title">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="end-modal-title">إنهاء الشيفت وتسليم العداد</h2>
      <button type="button" class="modal-close" data-close="end-modal" aria-label="إغلاق">✕</button>
    </div>
    <form id="end-shift-form">
      <input type="hidden" id="e-shift-id">
      <input type="hidden" id="e-opening-meter-hidden">
      <div class="modal-body">
        <div id="e-shift-label" style="font-size:13px;font-weight:800;color:#111827"></div>
        <div class="summary-box">
          <div>
            <span>بداية العداد</span>
            <strong id="e-opening-meter-display">—</strong>
          </div>
          <div>
            <span>العمليات</span>
            <strong id="e-tx-count">0</strong>
          </div>
          <div>
            <span>لترات العمليات</span>
            <strong id="e-liters">0.0</strong>
          </div>
          <div>
            <span>المبيعات</span>
            <strong class="is-blue" id="e-sales">0.00 ج.م</strong>
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label for="e-closing-meter">قراءة العداد النهائية *</label>
            <input type="number" id="e-closing-meter" min="0" step="0.01" placeholder="أدخل القراءة النهائية" required>
          </div>
          <div class="form-group">
            <label for="e-closing-cash">النقدية المستلمة / عهدة الإغلاق (ج.م) *</label>
            <input type="number" id="e-closing-cash" min="0" step="0.01" value="0" required>
          </div>
        </div>
        <div class="calc-preview" id="e-meter-diff-box" style="display:none">
          <span>عدد اللترات المحسوبة من العداد (تلقائي):</span>
          <span id="e-meter-diff-val" style="font-family:Consolas,monospace">0.00 لتر</span>
        </div>
        <div class="form-group">
          <label for="e-closing-image">صورة العداد النهائية</label>
          <input type="file" id="e-closing-image" accept="image/*" capture="environment">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-muted" data-close="end-modal">إلغاء</button>
        <button type="submit" class="btn btn-danger" id="btn-submit-end">تأكيد إنهاء الشيفت</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast" role="alert" aria-live="polite"></div>

<script>
const API = '/api/v1';
const token = localStorage.getItem('petrofleet_token');
if (!token) window.location.replace('/login');

let currentPage = 1;
let lastMeta = null;
let rows = [];
let stations = [];
let workers = [];

async function apiFetch(path, opts = {}) {
  const isFormData = opts.body instanceof FormData;
  const headers = {
    'Accept': 'application/json',
    'Authorization': 'Bearer ' + token,
    ...(opts.headers || {}),
  };
  if (!isFormData && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }
  const res = await fetch(API + path, { ...opts, headers });
  if (res.status === 401) {
    localStorage.removeItem('petrofleet_token');
    window.location.replace('/login');
  }
  const json = await res.json();
  if (!res.ok) throw new Error(json?.message || 'حدث خطأ');
  return json;
}

function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function fmt(n, digits = 2) {
  return (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits });
}

function fmtDate(iso) {
  if (!iso) return '—';
  const d = new Date(iso);
  return d.toLocaleDateString('ar-EG', { year:'numeric', month:'short', day:'numeric' })
    + ' ' + d.toLocaleTimeString('ar-EG', { hour:'2-digit', minute:'2-digit' });
}

function fmtDuration(mins) {
  const m = Math.max(0, Number(mins) || 0);
  const h = Math.floor(m / 60);
  const r = m % 60;
  return h > 0 ? `${h} س ${r} د` : `${r} د`;
}

function showToast(msg, type = 'success') {
  const el = document.getElementById('toast');
  el.textContent = msg;
  const cls = type === 'error' ? 'is-error' : (type === 'warn' ? 'is-warn' : 'is-success');
  el.className = 'toast is-show ' + cls;
  clearTimeout(showToast._t);
  showToast._t = setTimeout(() => { el.className = 'toast'; }, 4200);
}

function openModal(id) { document.getElementById(id).classList.add('is-open'); }
function closeModal(id) { document.getElementById(id).classList.remove('is-open'); }

document.querySelectorAll('[data-close]').forEach(btn => {
  btn.addEventListener('click', () => closeModal(btn.dataset.close));
});

async function handleLogout(e) {
  e.preventDefault();
  try { await apiFetch('/auth/logout', { method: 'POST' }); } catch {}
  localStorage.removeItem('petrofleet_token');
  e.target.submit();
}

async function loadLookups() {
  try {
    const [stRes, wkRes] = await Promise.all([
      apiFetch('/super-admin/stations?per_page=200'),
      apiFetch('/super-admin/workers?per_page=200'),
    ]);
    stations = stRes.data?.data ?? stRes.data ?? [];
    workers = wkRes.data?.data ?? wkRes.data ?? [];

    const fStation = document.getElementById('f-station');
    const sStation = document.getElementById('s-station');
    fStation.innerHTML = '<option value="">كل المحطات</option>';
    sStation.innerHTML = '<option value="">اختر المحطة</option>';
    stations.forEach(st => {
      fStation.add(new Option(st.name, st.id));
      sStation.add(new Option(st.name, st.id));
    });

    const fWorker = document.getElementById('f-worker');
    const sWorker = document.getElementById('s-worker');
    fWorker.innerHTML = '<option value="">كل العمال</option>';
    sWorker.innerHTML = '<option value="">اختر العامل</option>';
    workers.forEach(w => {
      const label = w.full_name ? `${w.full_name} (${w.username})` : w.username;
      fWorker.add(new Option(label, w.id));
      sWorker.add(new Option(label, w.id));
    });
  } catch (err) {
    showToast('تعذر تحميل المحطات أو العمال: ' + err.message, 'error');
  }
}

async function loadStationDevices(stationId) {
  const sel = document.getElementById('s-device');
  sel.innerHTML = '<option value="">بدون تحديد جهاز</option>';
  if (!stationId) return;
  try {
    const res = await apiFetch(`/super-admin/stations/${stationId}/devices`);
    const list = res.data?.data ?? res.data ?? [];
    list.filter(d => d.status === 'active').forEach(d => {
      sel.add(new Option(`${d.device_code}${d.name ? ' — ' + d.name : ''}`, d.id));
    });
  } catch {}
}

function renderMeterCell(val, imgUrl, discrepancy = null) {
  const valHtml = val !== null && val !== undefined
    ? `<span class="meter-val">${fmt(val)}</span>`
    : '<span class="td-muted">—</span>';
  const imgHtml = imgUrl
    ? `<a class="meter-thumb-link" href="${esc(imgUrl)}" target="_blank" rel="noopener"><i class="fa-solid fa-image"></i> عرض الصورة</a>`
    : '';
  const diffHtml = discrepancy
    ? `<span class="badge badge-red" title="${esc(discrepancy.note || '')}"><i class="fa-solid fa-triangle-exclamation"></i> فرق: ${discrepancy.val > 0 ? '+' : ''}${fmt(discrepancy.val)}</span>`
    : '';
  return `<div class="meter-cell">${valHtml}${imgHtml}${diffHtml}</div>`;
}

async function loadShifts(page = 1) {
  currentPage = page;
  const params = new URLSearchParams({ page, per_page: 30 });
  const search = document.getElementById('f-search').value.trim();
  const status = document.getElementById('f-status').value;
  const stationId = document.getElementById('f-station').value;
  const workerId = document.getElementById('f-worker').value;
  const from = document.getElementById('f-from').value;
  const to = document.getElementById('f-to').value;
  if (search) params.set('search', search);
  if (status) params.set('status', status);
  if (stationId) params.set('station_id', stationId);
  if (workerId) params.set('worker_id', workerId);
  if (from) params.set('date_from', from);
  if (to) params.set('date_to', to);

  const tbody = document.getElementById('shifts-tbody');
  tbody.innerHTML = '<tr><td colspan="11" style="text-align:center;padding:24px;color:#6b7280">جاري التحميل...</td></tr>';

  try {
    const res = await apiFetch('/super-admin/shifts?' + params.toString());
    const stats = res.stats || {};
    document.getElementById('kpi-total').textContent = stats.total_shifts ?? 0;
    document.getElementById('kpi-active').textContent = stats.active_shifts ?? 0;
    document.getElementById('kpi-meter-liters').textContent = fmt(stats.page_meter_liters ?? 0, 2) + ' لتر';
    document.getElementById('kpi-discrepancies').textContent = stats.discrepancy_count ?? 0;

    const pageData = res.data || {};
    rows = pageData.data || [];
    lastMeta = pageData;
    document.getElementById('shifts-count').textContent = `${pageData.total ?? rows.length} شيفت`;

    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="11" style="text-align:center;padding:28px;color:#6b7280">لا توجد شيفتات مطابقة</td></tr>';
    } else {
      tbody.innerHTML = rows.map(r => {
        const isActive = r.status === 'active';
        const statusBadge = isActive
          ? '<span class="badge badge-green"><span class="pulse-dot"></span> نشط</span>'
          : '<span class="badge badge-gray">مغلق</span>';
        const meterLitersHtml = r.meter_liters !== null && r.meter_liters !== undefined
          ? `<div style="font-weight:900;color:#0047AB">${fmt(r.meter_liters)} لتر</div>`
          : '<span class="td-muted">—</span>';
        const discInfo = r.has_meter_discrepancy
          ? { val: r.meter_discrepancy, note: r.discrepancy_note }
          : null;
        const action = `<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
          <a href="/admin/workers/${r.worker_id}/statement" class="btn btn-muted btn-sm" title="كشف حساب العامل">كشف حساب</a>
          ${isActive ? `<button type="button" class="btn btn-danger btn-sm" onclick="openEndShift(${r.id})">إنهاء الشيفت</button>` : ''}
        </div>`;
        return `
          <tr class="${r.has_meter_discrepancy ? 'row-discrepancy' : ''}">
            <td class="mono">#${r.id}</td>
            <td>${statusBadge}</td>
            <td>
              <div style="font-weight:700;color:#111827">${esc(r.worker_name)}</div>
              <div class="td-muted">${esc(r.station_name)}${r.device_code ? ' • ' + esc(r.device_code) : ''}</div>
            </td>
            <td>
              <div>${esc(fmtDate(r.started_at))}</div>
              <div class="td-muted">${fmtDuration(r.duration_minutes)}</div>
            </td>
            <td>${isActive ? '<span class="badge badge-amber">مستمر</span>' : esc(fmtDate(r.ended_at))}</td>
            <td>${renderMeterCell(r.opening_meter_reading, r.opening_meter_image_url, discInfo)}</td>
            <td>${renderMeterCell(r.closing_meter_reading, r.closing_meter_image_url)}</td>
            <td>${meterLitersHtml}</td>
            <td>
              <div style="font-size:11.5px">بداية: <strong>${fmt(r.opening_cash)}</strong> ج.م</div>
              <div class="td-muted">إغلاق: ${r.closing_cash !== null ? fmt(r.closing_cash) + ' ج.م' : '—'}</div>
            </td>
            <td>
              <div style="font-weight:700;color:#0047AB">${fmt(r.sales)} ج.م</div>
              <div class="td-muted">${r.tx_count} عملية • ${fmt(r.liters, 1)} لتر</div>
            </td>
            <td>${action}</td>
          </tr>
        `;
      }).join('');
    }

    document.getElementById('pagination-info').textContent =
      `صفحة ${pageData.current_page ?? 1} من ${pageData.last_page ?? 1} (إجمالي ${pageData.total ?? 0})`;
    document.getElementById('btn-prev').disabled = !(pageData.current_page > 1);
    document.getElementById('btn-next').disabled = !(pageData.current_page < pageData.last_page);
  } catch (err) {
    tbody.innerHTML = `<tr><td colspan="11" style="text-align:center;padding:24px;color:#b91c1c">${esc(err.message)}</td></tr>`;
    showToast(err.message, 'error');
  }
}

function updateEndMeterDiffPreview() {
  const openRaw = document.getElementById('e-opening-meter-hidden').value;
  const closeRaw = document.getElementById('e-closing-meter').value;
  const box = document.getElementById('e-meter-diff-box');
  const valEl = document.getElementById('e-meter-diff-val');
  if (openRaw === '' || closeRaw === '') {
    box.style.display = 'none';
    return;
  }
  const diff = Number(closeRaw) - Number(openRaw);
  box.style.display = 'flex';
  if (diff < 0) {
    box.style.background = '#fef2f2';
    box.style.borderColor = '#fecaca';
    box.style.color = '#b91c1c';
    valEl.textContent = `قيمة غير صالحة (${fmt(diff)} لتر)`;
  } else {
    box.style.background = '#eff6ff';
    box.style.borderColor = '#bfdbfe';
    box.style.color = '#0047AB';
    valEl.textContent = `${fmt(diff)} لتر`;
  }
}

function openEndShift(id) {
  const shift = rows.find(r => r.id === id);
  if (!shift) return;
  document.getElementById('end-shift-form').reset();
  document.getElementById('e-shift-id').value = shift.id;
  document.getElementById('e-opening-meter-hidden').value = shift.opening_meter_reading ?? '';
  document.getElementById('e-opening-meter-display').textContent =
    shift.opening_meter_reading !== null ? fmt(shift.opening_meter_reading) : 'غير مسجلة';
  document.getElementById('e-shift-label').textContent = `شيفت #${shift.id} — ${shift.worker_name} (${shift.station_name})`;
  document.getElementById('e-tx-count').textContent = shift.tx_count;
  document.getElementById('e-liters').textContent = fmt(shift.liters, 1);
  document.getElementById('e-sales').textContent = fmt(shift.sales) + ' ج.م';
  document.getElementById('e-closing-cash').value = shift.opening_cash ?? 0;
  document.getElementById('e-meter-diff-box').style.display = 'none';
  openModal('end-modal');
}

document.getElementById('e-closing-meter').addEventListener('input', updateEndMeterDiffPreview);

document.getElementById('s-worker').addEventListener('change', (e) => {
  const w = workers.find(x => String(x.id) === String(e.target.value));
  if (w?.station_id) {
    document.getElementById('s-station').value = String(w.station_id);
    loadStationDevices(w.station_id);
  }
});

document.getElementById('s-station').addEventListener('change', (e) => {
  loadStationDevices(e.target.value);
});

document.getElementById('btn-open-start').addEventListener('click', () => {
  document.getElementById('start-shift-form').reset();
  document.getElementById('s-opening-cash').value = '0';
  document.getElementById('s-device').innerHTML = '<option value="">بدون تحديد جهاز</option>';
  openModal('start-modal');
});

document.getElementById('start-shift-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btn-submit-start');
  btn.disabled = true;
  try {
    const fd = new FormData();
    fd.append('worker_id', document.getElementById('s-worker').value);
    fd.append('station_id', document.getElementById('s-station').value);
    fd.append('opening_cash', document.getElementById('s-opening-cash').value || '0');
    fd.append('opening_meter_reading', document.getElementById('s-opening-meter').value);
    const devId = document.getElementById('s-device').value;
    if (devId) fd.append('device_id', devId);
    const imgFile = document.getElementById('s-opening-image').files?.[0];
    if (imgFile) fd.append('opening_meter_image', imgFile);

    const res = await apiFetch('/super-admin/shifts/start', { method: 'POST', body: fd });
    closeModal('start-modal');
    showToast(res.message || 'تم بدء الشيفت بنجاح', res.discrepancy_detected ? 'warn' : 'success');
    await loadShifts(1);
  } catch (err) {
    showToast(err.message, 'error');
  } finally {
    btn.disabled = false;
  }
});

document.getElementById('end-shift-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btn-submit-end');
  const id = document.getElementById('e-shift-id').value;
  btn.disabled = true;
  try {
    const fd = new FormData();
    fd.append('closing_cash', document.getElementById('e-closing-cash').value || '0');
    fd.append('closing_meter_reading', document.getElementById('e-closing-meter').value);
    const imgFile = document.getElementById('e-closing-image').files?.[0];
    if (imgFile) fd.append('closing_meter_image', imgFile);

    const res = await apiFetch(`/super-admin/shifts/${id}/end`, { method: 'POST', body: fd });
    closeModal('end-modal');
    const extra = res.meter_liters !== null && res.meter_liters !== undefined
      ? ` — لترات العداد: ${fmt(res.meter_liters)} لتر`
      : '';
    showToast((res.message || 'تم إنهاء الشيفت بنجاح') + extra);
    await loadShifts(currentPage);
  } catch (err) {
    showToast(err.message, 'error');
  } finally {
    btn.disabled = false;
  }
});

document.getElementById('filter-form').addEventListener('submit', (e) => {
  e.preventDefault();
  loadShifts(1);
});

document.getElementById('btn-reset-filters').addEventListener('click', () => {
  document.getElementById('filter-form').reset();
  loadShifts(1);
});

document.getElementById('btn-refresh').addEventListener('click', () => loadShifts(currentPage));
document.getElementById('btn-prev').addEventListener('click', () => { if (currentPage > 1) loadShifts(currentPage - 1); });
document.getElementById('btn-next').addEventListener('click', () => { if (lastMeta && currentPage < lastMeta.last_page) loadShifts(currentPage + 1); });

if (window.lucide) lucide.createIcons();
loadLookups().then(() => loadShifts(1));
</script>
</body>
</html>
