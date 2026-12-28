<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>سجل التفويلات | PETROFLEET</title>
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
    .page-topbar-inner{display:flex;max-width:1400px;min-height:64px;margin:0 auto;align-items:center;justify-content:space-between;gap:16px;padding:0 24px}
    .page-topbar-left{display:flex;min-width:0;align-items:center;gap:12px}
    .page-topbar-title{margin:0;color:#111827;font-size:16px;font-weight:900;white-space:nowrap}
    .page-topbar-actions{display:flex;flex-shrink:0;align-items:center;gap:8px}

    /* ── Main ── */
    main{width:100%;max-width:1400px;margin:0 auto;padding:20px 24px 24px;min-width:0}

    /* ── Buttons ── */
    .btn{border:0;border-radius:9px;min-height:38px;padding:7px 14px;font-weight:700;font-size:12.5px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;white-space:nowrap;transition:background .15s,border-color .15s,color .15s}
    .btn-primary{background:#0047AB;color:#fff;border:1px solid #0047AB}
    .btn-primary:hover{background:#003a8c;border-color:#003a8c}
    .btn-muted{background:#fff;color:#111827;border:1px solid #d1d5db}
    .btn-muted:hover{border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .btn-danger{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .btn-danger:hover{background:#fee2e2}

    /* ── KPI strip ── */
    .kpi-strip{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}
    .kpi{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:10px}
    .kpi-label{font-size:12px;font-weight:700;color:#6b7280}
    .kpi-value{font-size:20px;font-weight:900;color:#111827;line-height:1.1;font-variant-numeric:tabular-nums;white-space:nowrap}
    .kpi--blue .kpi-value{color:#0047AB}
    .kpi--green .kpi-value{color:#047857}
    .kpi--amber .kpi-value{color:#b45309}

    /* ── Filter panel ── */
    .filter-panel{background:#f9fafb;border-bottom:1px solid #e5e7eb;padding:12px 16px;display:grid;gap:10px}
    .filter-panel[hidden]{display:none}
    .filter-row{display:grid;gap:10px;align-items:end}
    .filter-row--top{grid-template-columns:minmax(220px,2fr) repeat(4,minmax(0,1fr))}
    .filter-row--bottom{grid-template-columns:repeat(4,minmax(0,1fr)) auto}
    .filter-item{display:flex;flex-direction:column;gap:4px;min-width:0}
    .filter-item label{font-size:11px;font-weight:700;color:#6b7280;white-space:nowrap}
    .filter-item input,.filter-item select{height:36px;padding:6px 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:12px;outline:none;width:100%;background:#fff;color:#111827;transition:border-color .15s,background .15s}
    .filter-item input:focus,.filter-item select:focus{border-color:#0047AB;background:#fff}
    .filter-actions{display:flex;gap:6px;align-items:center}
    .filter-actions .btn{height:36px;min-height:36px;padding:0 14px}
    .filter-toggle-btn{height:34px;padding:0 12px;display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid #d1d5db;border-radius:9px;background:#fff;color:#111827;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;transition:background .15s,border-color .15s,color .15s}
    .filter-toggle-btn:hover,.filter-toggle-btn[aria-expanded="true"],.filter-toggle-btn.has-active{border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .filter-active-badge{display:inline-flex;min-width:18px;height:18px;padding:0 5px;align-items:center;justify-content:center;border-radius:999px;background:#0047AB;color:#fff;font-size:10.5px;font-weight:800;line-height:1;font-variant-numeric:tabular-nums}
    .filter-active-badge[hidden]{display:none}

    /* ── Table ── */
    .table-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden}
    .table-card-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;border-bottom:1px solid #e5e7eb;background:#fff}
    .table-card-heading{display:inline-flex;align-items:center;gap:8px;min-width:0}
    .table-card-title{margin:0;color:#111827;font-size:13.5px;font-weight:800;white-space:nowrap}
    .table-count-badge{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#f3f4f6;color:#4b5563;font-size:11px;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap}
    .table-card-actions{display:inline-flex;align-items:center;gap:6px}
    .table-export-icon{width:34px;height:34px;padding:0;display:inline-flex;align-items:center;justify-content:center;border:1px solid #e5e7eb;border-radius:9px;background:#fff;color:#4b5563;font-size:14px;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
    .table-export-icon:hover:not(:disabled){border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .table-export-icon:disabled{opacity:.55;cursor:wait}
    .table-export-icon--excel{color:#047857;border-color:#a7f3d0;background:#ecfdf5}
    .table-export-icon--excel:hover:not(:disabled){background:#047857;border-color:#047857;color:#fff}
    .table-export-icon--pdf{color:#b91c1c;border-color:#fecaca;background:#fef2f2}
    .table-export-icon--pdf:hover:not(:disabled){background:#b91c1c;border-color:#b91c1c;color:#fff}
    .table-scroll{overflow-x:auto}
    .per-page-wrap{display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#6b7280;font-weight:700}
    .per-page-wrap select{height:32px;padding:0 8px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:12px;color:#111827;outline:none;cursor:pointer}
    .per-page-wrap select:focus{border-color:#0047AB}
    table{width:100%;border-collapse:collapse;font-size:12px}
    thead th{background:#111827;color:#fff;text-align:right;padding:11px 12px;font-weight:700;white-space:nowrap;position:sticky;top:0;z-index:1}
    tbody tr{transition:background .1s}
    tbody tr:hover{background:#f8faff}
    tbody td{border-bottom:1px solid #f3f4f6;padding:11px 12px;vertical-align:middle}
    tbody tr:last-child td{border-bottom:0}
    .td-code{font-family:monospace;font-size:11px;color:#0047AB;font-weight:700}
    .td-amount{font-weight:800;color:#111827}
    .td-muted{color:#6b7280;font-size:11px}

    /* ── Badges ── */
    .badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap}
    .badge-green{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .badge-red{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .badge-amber{background:#fffbeb;color:#b45309;border:1px solid #fde68a}
    .badge-blue{background:#eff6ff;color:#0047AB;border:1px solid #bfdbfe}
    .badge-gray{background:#f3f4f6;color:#374151;border:1px solid #e5e7eb}

    /* ── Verification method icons ── */
    .method-badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;padding:3px 8px;border-radius:6px}
    .method-nfc{background:#eff6ff;color:#0047AB}
    .method-qr{background:#ecfdf5;color:#047857}
    .method-manual{background:#fffbeb;color:#b45309}

    /* ── Action button ── */
    .btn-view{width:30px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center;border:1px solid #e5e7eb;border-radius:8px;background:#fff;color:#374151;cursor:pointer;transition:all .15s}
    .btn-view:hover{border-color:#0047AB;color:#0047AB;background:#eff6ff}
    .btn-reverse{width:30px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center;border:1px solid #fecaca;border-radius:8px;background:#fef2f2;color:#b91c1c;cursor:pointer;transition:all .15s}
    .btn-reverse:hover{background:#b91c1c;color:#fff}

    /* ── Pagination ── */
    .pagination-bar{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-top:1px solid #f3f4f6;flex-wrap:wrap;gap:8px}
    .pagination-info{font-size:12px;color:#6b7280}
    .pagination-btns{display:flex;gap:6px}
    .page-btn{width:34px;height:34px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;transition:all .15s}
    .page-btn:hover:not(:disabled){border-color:#0047AB;color:#0047AB}
    .page-btn.active{background:#0047AB;color:#fff;border-color:#0047AB}
    .page-btn:disabled{opacity:.4;cursor:default}

    /* ── Detail Modal ── */
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1050;display:none;align-items:center;justify-content:center;padding:16px}
    .modal-overlay.open{display:flex}
    .modal-box{background:#fff;border-radius:16px;width:100%;max-width:680px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.25)}
    .modal-header{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid #e5e7eb;position:sticky;top:0;background:#fff;z-index:1}
    .modal-header h2{margin:0;font-size:16px;font-weight:900}
    .modal-close{width:32px;height:32px;border:1px solid #e5e7eb;border-radius:8px;background:#f9fafb;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:16px}
    .modal-close:hover{background:#f3f4f6}
    .modal-body{padding:20px}
    .detail-section{margin-bottom:20px}
    .detail-section-title{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid #f3f4f6}
    .detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .detail-item dt{font-size:11px;color:#6b7280;font-weight:700;margin-bottom:3px}
    .detail-item dd{margin:0;font-size:13px;font-weight:600;color:#111827;word-break:break-word}
    .detail-item dd.muted{color:#6b7280;font-weight:400}
    .detail-item.full{grid-column:1/-1}
    .amount-highlight{font-size:28px;font-weight:900;color:#0047AB;text-align:center;padding:16px;background:#eff6ff;border-radius:12px;margin-bottom:16px}
    .amount-highlight span{display:block;font-size:12px;font-weight:700;color:#6b7280;margin-top:4px}
    .flag-banner{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;margin-bottom:16px}
    .flag-banner-icon{font-size:18px;flex-shrink:0;margin-top:1px}
    .flag-banner strong{display:block;font-size:12px;color:#b91c1c;font-weight:700}
    .flag-banner p{margin:3px 0 0;font-size:12px;color:#b91c1c}
    .reversal-banner{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;margin-bottom:16px}
    .reversal-banner strong{display:block;font-size:12px;color:#b45309;font-weight:700}
    .reversal-banner p{margin:3px 0 0;font-size:12px;color:#b45309}

    /* ── Columns Modal ── */
    .columns-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
    .col-toggle-card{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid #e5e7eb;border-radius:10px;background:#fff;cursor:pointer;transition:border-color .15s,background .15s;user-select:none}
    .col-toggle-card:hover{border-color:#0047AB;background:#f8faff}
    .col-toggle-card.is-visible{border-color:#bfdbfe;background:#eff6ff}
    .col-toggle-label{display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:700;color:#111827}
    .col-toggle-label input{width:16px;height:16px;accent-color:#0047AB;cursor:pointer}
    .col-state-pill{font-size:10.5px;font-weight:800;padding:2px 8px;border-radius:999px;white-space:nowrap}
    .col-state-pill--on{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .col-state-pill--off{background:#f3f4f6;color:#6b7280;border:1px solid #e5e7eb}
    .columns-modal-actions{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px solid #e5e7eb}
    @media(max-width:520px){.columns-grid{grid-template-columns:1fr}}
    .map-link{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;color:#0047AB;text-decoration:none;padding:6px 10px;border:1px solid #bfdbfe;border-radius:8px;background:#eff6ff;margin-top:6px}
    .map-link:hover{background:#dbeafe}
    .reversal-form{margin-top:16px;padding-top:16px;border-top:1px solid #f3f4f6}
    .reversal-form label{display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:6px}
    .reversal-form textarea{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:8px;font-size:13px;resize:vertical;min-height:70px;outline:none}
    .reversal-form textarea:focus{border-color:#0047AB}

    /* ── Message toast ── */
    .toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);padding:12px 20px;border-radius:10px;font-size:13px;font-weight:700;z-index:9999;display:none;white-space:nowrap;box-shadow:0 4px 20px rgba(0,0,0,.2)}
    .toast.show{display:block}
    .toast-success{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .toast-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}

    /* ── Responsive ── */
    @media(max-width:1100px){
      .filter-row--top{grid-template-columns:repeat(2,minmax(0,1fr))}
      .filter-row--top .filter-item:first-child{grid-column:1 / -1}
      .filter-row--bottom{grid-template-columns:repeat(2,minmax(0,1fr))}
      .filter-row--bottom .filter-actions{grid-column:1 / -1;justify-content:flex-end}
    }
    @media(max-width:1024px){.kpi-strip{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:767.98px){
      .shell{display:block}
      .sidebar{position:fixed;top:0;bottom:0;height:100vh;max-height:100vh;border-right:0;border-left:1px solid #e5e7eb}
      .page-topbar-inner{padding:0 16px}
      .page-topbar-title{font-size:15px}
      .kpi-strip{grid-template-columns:repeat(2,1fr)}
      .detail-grid{grid-template-columns:1fr}
      main{padding:16px}
    }
    @media(max-width:480px){
      .kpi-strip,.filter-row--top,.filter-row--bottom{grid-template-columns:1fr}
      .kpi{padding:12px 14px}
    }
    @media print{
      .sidebar,.page-topbar-actions,.filter-panel,.table-card-actions,.pagination-bar{display:none!important}
      .shell{display:block!important}
      .main-column{background:#fff!important}
      main{max-width:none!important;padding:0!important}
      .table-card{border:0!important}
    }
  </style>
</head>
<body>
<div class="shell">

  {{-- ── Sidebar ── --}}
  @php
    $sidebarLinks = [
      ['لوحة المؤشرات',    '/admin',             'layout-dashboard'],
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

  {{-- ── Main ── --}}
  <div class="main-column">
    <header class="page-topbar">
      <div class="page-topbar-inner">
        <div class="page-topbar-left">
          <button class="btn btn-outline-secondary d-md-none sidebar-toggle" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="فتح القائمة">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <h1 class="page-topbar-title">سجل التفويلات</h1>
        </div>
        <div class="page-topbar-actions">
          @include('partials.notifications-bell')
        </div>
      </div>
    </header>
    <main>

    {{-- KPI strip --}}
    <div class="kpi-strip">
      <div class="kpi kpi--blue">
        <span class="kpi-label">إجمالي العمليات</span>
        <span class="kpi-value" id="kpi-count">—</span>
      </div>
      <div class="kpi kpi--green">
        <span class="kpi-label">إجمالي المبيعات</span>
        <span class="kpi-value" id="kpi-amount">—</span>
      </div>
      <div class="kpi">
        <span class="kpi-label">إجمالي اللترات</span>
        <span class="kpi-value" id="kpi-liters">—</span>
      </div>
      <div class="kpi kpi--amber">
        <span class="kpi-label">مشبوهة</span>
        <span class="kpi-value" id="kpi-flagged">—</span>
      </div>
    </div>

    {{-- Table --}}
    <div class="table-card">
      <div class="table-card-header">
        <div class="table-card-heading">
          <h2 class="table-card-title">سجل العمليات</h2>
          <span class="table-count-badge" id="filter-count" aria-live="polite">—</span>
        </div>
        <div class="table-card-actions">
          <button class="filter-toggle-btn" id="btn-columns-modal" type="button" title="تخصيص الأعمدة الظاهرة">
            <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
            <span>الأعمدة</span>
            <span class="filter-active-badge" id="columns-count-badge">15/15</span>
          </button>
          <button class="filter-toggle-btn" id="btn-toggle-filters" type="button" aria-expanded="false" aria-controls="filter-panel">
            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
            <span>فلاتر</span>
            <span class="filter-active-badge" id="filter-active-badge" hidden>0</span>
          </button>
          <button class="table-export-icon" id="btn-refresh" type="button" title="تحديث البيانات" aria-label="تحديث البيانات">
            <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
          </button>
          <button class="table-export-icon table-export-icon--excel" id="btn-export-excel" type="button" title="تصدير ملف Excel" aria-label="تصدير ملف Excel">
            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
          </button>
          <button class="table-export-icon table-export-icon--pdf" id="btn-print" type="button" title="تصدير PDF / طباعة" aria-label="تصدير PDF أو طباعة" onclick="window.print()">
            <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      {{-- Collapsible filter panel --}}
      <div class="filter-panel" id="filter-panel" role="search" aria-label="فلاتر سجل التفويلات" hidden>
        <div class="filter-row filter-row--top">
          <div class="filter-item">
            <label for="f-search">بحث</label>
            <input id="f-search" type="search" placeholder="رقم اللوحة، الكود، السائق، الشركة أو العامل..." autocomplete="off">
          </div>
          <div class="filter-item">
            <label for="f-company">الشركة</label>
            <select id="f-company">
              <option value="">الكل</option>
            </select>
          </div>
          <div class="filter-item">
            <label for="f-station">المحطة</label>
            <select id="f-station">
              <option value="">الكل</option>
            </select>
          </div>
          <div class="filter-item">
            <label for="f-attendant">العامل</label>
            <select id="f-attendant">
              <option value="">الكل</option>
            </select>
          </div>
          <div class="filter-item">
            <label for="f-fuel">نوع الوقود</label>
            <select id="f-fuel">
              <option value="">الكل</option>
            </select>
          </div>
        </div>
        <div class="filter-row filter-row--bottom">
          <div class="filter-item">
            <label for="f-status">الحالة</label>
            <select id="f-status">
              <option value="">الكل</option>
              <option value="completed">مكتملة</option>
              <option value="reversed">معكوسة</option>
            </select>
          </div>
          <div class="filter-item">
            <label for="f-flagged">المشبوهة</label>
            <select id="f-flagged">
              <option value="">الكل</option>
              <option value="1">مشبوهة فقط</option>
              <option value="0">غير مشبوهة</option>
            </select>
          </div>
          <div class="filter-item">
            <label for="f-from">من تاريخ</label>
            <input id="f-from" type="date">
          </div>
          <div class="filter-item">
            <label for="f-to">إلى تاريخ</label>
            <input id="f-to" type="date">
          </div>
          <div class="filter-actions">
            <button class="btn btn-primary" id="btn-search" type="button">
              <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> بحث
            </button>
            <button class="btn btn-muted" id="btn-clear-filters" type="button" title="مسح الفلاتر">مسح</button>
          </div>
        </div>
      </div>
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th data-col="index">#</th>
              <th data-col="code">الكود</th>
              <th data-col="time">الوقت</th>
              <th data-col="company">الشركة</th>
              <th data-col="vehicle">اللوحة / الطراز</th>
              <th data-col="driver">السائق</th>
              <th data-col="station">المحطة</th>
              <th data-col="attendant">العامل</th>
              <th data-col="fuel">الوقود</th>
              <th data-col="liters">اللترات</th>
              <th data-col="total">الإجمالي</th>
              <th data-col="method">طريقة التحقق</th>
              <th data-col="odometer">صورة العداد</th>
              <th data-col="status">الحالة</th>
              <th data-col="actions">إجراء</th>
            </tr>
          </thead>
          <tbody id="tx-body">
            <tr><td colspan="15" style="text-align:center;padding:32px;color:#9ca3af">جاري التحميل...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination-bar" id="pagination-bar" style="display:none">
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
          <span class="pagination-info" id="pagination-info"></span>
          <label class="per-page-wrap" for="f-per-page">
            <span>لكل صفحة</span>
            <select id="f-per-page">
              <option value="25">25</option>
              <option value="50" selected>50</option>
              <option value="100">100</option>
            </select>
          </label>
        </div>
        <div class="pagination-btns" id="pagination-btns"></div>
      </div>
    </div>

  </main>
  </div>
</div>

{{-- ── Detail Modal ── --}}
<div class="modal-overlay" id="detail-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="modal-title">تفاصيل عملية التفويل</h2>
      <button class="modal-close" id="modal-close" type="button" aria-label="إغلاق">✕</button>
    </div>
    <div class="modal-body" id="modal-body"></div>
  </div>
</div>

{{-- ── Columns Modal ── --}}
<div class="modal-overlay" id="columns-modal" role="dialog" aria-modal="true" aria-labelledby="columns-modal-title">
  <div class="modal-box" style="max-width:560px">
    <div class="modal-header">
      <h2 id="columns-modal-title">تخصيص أعمدة سجل التفويلات</h2>
      <button class="modal-close" id="columns-modal-close" type="button" aria-label="إغلاق">✕</button>
    </div>
    <div class="modal-body">
      <p style="margin:0 0 12px;font-size:12px;color:#6b7280">اختر الأعمدة التي تريد إظهارها أو إخفاءها في الجدول:</p>
      <div class="columns-grid" id="columns-grid"></div>
      <div class="columns-modal-actions">
        <div style="display:flex;gap:6px;flex-wrap:wrap">
          <button class="btn btn-muted" type="button" id="btn-cols-show-all">تحديد الكل</button>
          <button class="btn btn-muted" type="button" id="btn-cols-reset">إعادة الافتراضي</button>
        </div>
        <button class="btn btn-primary" type="button" id="btn-cols-done">تم</button>
      </div>
    </div>
  </div>
</div>

{{-- ── Toast ── --}}
<div class="toast" id="toast" role="alert" aria-live="polite"></div>

<script>
const API    = '/api/v1';
const token  = localStorage.getItem('petrofleet_token');
if(!token) window.location.replace('/login');

let allRows      = [];   // الصفحة الحالية من الـ API
let currentPage  = 1;
let lastMeta     = null; // pagination meta
let lookups      = { companies:[], stations:[], attendants:[], fuelTypes:[] };

// ──────────────────────────────────────────────────────────────
// Helpers
// ──────────────────────────────────────────────────────────────
async function apiFetch(path, opts={}){
  const res = await fetch(API+path, {
    ...opts,
    headers:{'Content-Type':'application/json','Accept':'application/json',
             'Authorization':'Bearer '+token,...(opts.headers||{})}
  });
  if(res.status===401){ localStorage.removeItem('petrofleet_token'); window.location.replace('/login'); }
  const json = await res.json();
  if(!res.ok) throw new Error(json?.message || 'حدث خطأ');
  return json;
}

function esc(v){ return String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]); }

function fmt(n, digits=2){ return (Number(n)||0).toLocaleString('en-US',{minimumFractionDigits:digits,maximumFractionDigits:digits}); }

function fmtDate(iso){
  if(!iso) return '—';
  const d = new Date(iso);
  return d.toLocaleDateString('ar-EG',{year:'numeric',month:'short',day:'numeric'})
        +' '+d.toLocaleTimeString('ar-EG',{hour:'2-digit',minute:'2-digit'});
}

function statusBadge(status){
  if(status==='completed') return '<span class="badge badge-green"><i class="fa-solid fa-check" style="font-size:9px"></i> مكتملة</span>';
  if(status==='reversed')  return '<span class="badge badge-amber"><i class="fa-solid fa-rotate-left" style="font-size:9px"></i> معكوسة</span>';
  return `<span class="badge badge-gray">${esc(status)}</span>`;
}

function methodBadge(m){
  if(m==='nfc')    return '<span class="method-badge method-nfc"><i class="fa-solid fa-wifi" style="font-size:9px"></i> NFC</span>';
  if(m==='qr')     return '<span class="method-badge method-qr"><i class="fa-solid fa-qrcode" style="font-size:9px"></i> QR</span>';
  if(m==='manual') return '<span class="method-badge method-manual"><i class="fa-solid fa-keyboard" style="font-size:9px"></i> يدوي</span>';
  return '<span class="method-badge" style="background:#f3f4f6;color:#374151">'+esc(m||'—')+'</span>';
}

function showToast(msg, success=true){
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className = 'toast show '+(success?'toast-success':'toast-error');
  setTimeout(()=>el.className='toast',3500);
}

// ──────────────────────────────────────────────────────────────
// Load lookups (companies, stations, attendants, fuel types)
// ──────────────────────────────────────────────────────────────
async function loadLookups(){
  try{
    const [companies, stations, workers, fuels] = await Promise.all([
      apiFetch('/super-admin/companies'),
      apiFetch('/super-admin/stations'),
      apiFetch('/super-admin/workers'),
      apiFetch('/super-admin/fuel-types'),
    ]);
    lookups.companies  = Array.isArray(companies.data)  ? companies.data  : [];
    lookups.stations   = Array.isArray(stations.data)   ? stations.data   : [];
    lookups.attendants = Array.isArray(workers.data)    ? workers.data    : [];
    // fuel-types returns {data:{fuels:[...]}}
    lookups.fuelTypes  = Array.isArray(fuels.data?.fuels) ? fuels.data.fuels
                       : Array.isArray(fuels.data) ? fuels.data : [];

    const fill = (id, items, valKey, labelKey, placeholder) => {
      const sel = document.getElementById(id);
      sel.innerHTML = `<option value="">${placeholder}</option>`
        + items.map(i=>`<option value="${esc(i[valKey])}">${esc(i[labelKey]||i.name||i.full_name||'')}</option>`).join('');
    };
    fill('f-company',  lookups.companies,  'id', 'name',      'كل الشركات');
    fill('f-station',  lookups.stations,   'id', 'name',      'كل المحطات');
    fill('f-attendant',lookups.attendants, 'id', 'full_name', 'كل العمال');
    fill('f-fuel',     lookups.fuelTypes,  'id', 'name',      'كل الأنواع');
  }catch(e){ console.error('Lookups error', e); }
}

// ──────────────────────────────────────────────────────────────
// Build query string from filters
// ──────────────────────────────────────────────────────────────
function buildQuery(page=1){
  const p = new URLSearchParams();
  const v = id => document.getElementById(id).value;
  if(v('f-search'))   p.set('search',      v('f-search'));
  if(v('f-company'))  p.set('company_id',  v('f-company'));
  if(v('f-station'))  p.set('station_id',  v('f-station'));
  if(v('f-attendant'))p.set('attendant_id',v('f-attendant'));
  if(v('f-fuel'))     p.set('fuel_type_id',v('f-fuel'));
  if(v('f-status'))   p.set('status',      v('f-status'));
  if(v('f-flagged')!=='') p.set('is_flagged', v('f-flagged'));
  if(v('f-from'))     p.set('date_from',   v('f-from'));
  if(v('f-to'))       p.set('date_to',     v('f-to'));
  p.set('per_page', v('f-per-page')||'50');
  p.set('page', page);
  return p.toString();
}

// ──────────────────────────────────────────────────────────────
// Load transactions
// ──────────────────────────────────────────────────────────────
async function loadTransactions(page=1){
  document.getElementById('btn-refresh').disabled = true;
  document.getElementById('btn-search').disabled  = true;
  try{
    const qs  = buildQuery(page);
    const res = await apiFetch(`/super-admin/transactions?${qs}`);
    const meta = res.data?.meta ?? res.data?.data ?? null;

    // الصفوف — Laravel pagination يضعها في data.data
    allRows = Array.isArray(res.data?.data)
      ? res.data.data
      : (Array.isArray(res.data) ? res.data : []);

    lastMeta = {
      current_page: res.data?.current_page ?? page,
      last_page:    res.data?.last_page    ?? 1,
      total:        res.data?.total        ?? allRows.length,
      from:         res.data?.from         ?? 1,
      to:           res.data?.to           ?? allRows.length,
    };

    // KPIs
    if(res.stats){
      document.getElementById('kpi-count').textContent   = fmt(res.stats.total_count, 0);
      document.getElementById('kpi-amount').textContent  = fmt(res.stats.total_amount)+' ج.م';
      document.getElementById('kpi-liters').textContent  = fmt(res.stats.total_liters)+' ل';
      document.getElementById('kpi-flagged').textContent = fmt(res.stats.flagged_count, 0);
    }

    document.getElementById('filter-count').textContent = `${fmt(lastMeta.total,0)} سجل`;

    renderTable();
    renderPagination();
    currentPage = lastMeta.current_page;
  }catch(e){ showToast(e.message, false); }
  finally{
    document.getElementById('btn-refresh').disabled = false;
    document.getElementById('btn-search').disabled  = false;
  }
}

// ──────────────────────────────────────────────────────────────
const COLUMNS_STORAGE_KEY = 'petrofleet_admin_tx_columns';
const TABLE_COLUMNS = [
  { key: 'index',     label: '#' },
  { key: 'code',      label: 'الكود' },
  { key: 'time',      label: 'الوقت' },
  { key: 'company',   label: 'الشركة' },
  { key: 'vehicle',   label: 'اللوحة / الطراز' },
  { key: 'driver',    label: 'السائق' },
  { key: 'station',   label: 'المحطة' },
  { key: 'attendant', label: 'العامل' },
  { key: 'fuel',      label: 'الوقود' },
  { key: 'liters',    label: 'اللترات' },
  { key: 'total',     label: 'الإجمالي' },
  { key: 'method',    label: 'طريقة التحقق' },
  { key: 'odometer',  label: 'صورة العداد' },
  { key: 'status',    label: 'الحالة' },
  { key: 'actions',   label: 'إجراء' },
];

function loadColumnPrefs(){
  const defaults = Object.fromEntries(TABLE_COLUMNS.map(c => [c.key, true]));
  try {
    const saved = JSON.parse(localStorage.getItem(COLUMNS_STORAGE_KEY) || '{}');
    if (saved && typeof saved === 'object') {
      return { ...defaults, ...saved };
    }
  } catch {}
  return defaults;
}

let columnPrefs = loadColumnPrefs();

function saveColumnPrefs(){
  try {
    localStorage.setItem(COLUMNS_STORAGE_KEY, JSON.stringify(columnPrefs));
  } catch {}
}

function applyColumnVisibility(){
  let visibleCount = 0;
  TABLE_COLUMNS.forEach(col => {
    const isVisible = columnPrefs[col.key] !== false;
    if (isVisible) visibleCount++;
    document.querySelectorAll(`[data-col="${col.key}"]`).forEach(el => {
      el.style.display = isVisible ? '' : 'none';
    });
  });

  const badge = document.getElementById('columns-count-badge');
  if (badge) {
    badge.textContent = `${visibleCount}/${TABLE_COLUMNS.length}`;
  }
  const emptyCell = document.querySelector('#tx-body tr td[colspan]');
  if (emptyCell) {
    emptyCell.setAttribute('colspan', String(Math.max(1, visibleCount)));
  }
}

function renderColumnsModal(){
  const grid = document.getElementById('columns-grid');
  if (!grid) return;
  grid.innerHTML = TABLE_COLUMNS.map(col => {
    const isVisible = columnPrefs[col.key] !== false;
    return `
      <label class="col-toggle-card ${isVisible ? 'is-visible' : ''}">
        <span class="col-toggle-label">
          <input type="checkbox" data-col-toggle="${col.key}" ${isVisible ? 'checked' : ''}>
          <span>${esc(col.label)}</span>
        </span>
        <span class="col-state-pill ${isVisible ? 'col-state-pill--on' : 'col-state-pill--off'}">
          ${isVisible ? 'ظاهر' : 'مخفي'}
        </span>
      </label>
    `;
  }).join('');

  grid.querySelectorAll('input[data-col-toggle]').forEach(input => {
    input.addEventListener('change', () => {
      const key = input.getAttribute('data-col-toggle');
      const nextVisibleCount = TABLE_COLUMNS.filter(c =>
        c.key === key ? input.checked : columnPrefs[c.key] !== false
      ).length;
      if (nextVisibleCount === 0) {
        input.checked = true;
        showToast('يجب إبقاء عمود واحد ظاهر على الأقل', 'error');
        return;
      }
      columnPrefs[key] = input.checked;
      saveColumnPrefs();
      applyColumnVisibility();
      renderColumnsModal();
    });
  });
}

// ──────────────────────────────────────────────────────────────
// Render table rows
// ──────────────────────────────────────────────────────────────
function renderTable(){
  const tbody = document.getElementById('tx-body');
  if(!allRows.length){
    tbody.innerHTML='<tr><td colspan="15" style="text-align:center;padding:32px;color:#9ca3af">لا توجد نتائج مطابقة للفلاتر المحددة</td></tr>';
    applyColumnVisibility();
    return;
  }
  tbody.innerHTML = allRows.map((tx,i)=>`
    <tr>
      <td data-col="index" class="td-muted">${esc((lastMeta?.from??1)+i)}</td>
      <td data-col="code" class="td-code">${esc(tx.transaction_code)}</td>
      <td data-col="time" class="td-muted" style="white-space:nowrap">${fmtDate(tx.created_at)}</td>
      <td data-col="company"><strong style="font-size:12px">${esc(tx.company_name??'—')}</strong></td>
      <td data-col="vehicle">
        <div style="font-weight:700;font-size:12px">${esc(tx.plate_number??'—')}</div>
        <div class="td-muted">${esc(tx.vehicle_model??'')}</div>
      </td>
      <td data-col="driver" style="font-size:12px">${esc(tx.driver_name??'—')}</td>
      <td data-col="station" style="font-size:12px">${esc(tx.station_name??'—')}</td>
      <td data-col="attendant" style="font-size:12px">${esc(tx.attendant_name??'—')}</td>
      <td data-col="fuel">
        <span class="badge badge-blue" style="font-size:10px">${esc(tx.fuel_type_name??'—')}</span>
      </td>
      <td data-col="liters" class="td-amount">${fmt(tx.liters)} ل</td>
      <td data-col="total" class="td-amount" style="color:#047857">${fmt(tx.total_amount)} ج.م</td>
      <td data-col="method">${methodBadge(tx.verification_method)}</td>
      <td data-col="odometer">
        ${tx.odometer_image_url
          ? `<a href="${esc(tx.odometer_image_url)}" target="_blank" rel="noopener" title="عرض صورة العداد">
               <img src="${esc(tx.odometer_image_url)}" alt="صورة العداد" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;display:block">
             </a>`
          : '<span class="td-muted">—</span>'}
      </td>
      <td data-col="status">
        ${statusBadge(tx.status)}
        ${tx.is_flagged?'<br><span class="badge badge-red" style="margin-top:3px;font-size:10px"><i class="fa-solid fa-triangle-exclamation" style="font-size:9px"></i> مشبوهة</span>':''}
      </td>
      <td data-col="actions">
        <div style="display:flex;gap:5px">
          <button class="btn-view" type="button" onclick="openDetail(${i})" title="تفاصيل كاملة">
            <i class="fa-solid fa-eye" style="font-size:11px"></i>
          </button>
          ${tx.status==='completed'?`<button class="btn-reverse" type="button" onclick="openDetail(${i},true)" title="عكس العملية">
            <i class="fa-solid fa-rotate-left" style="font-size:11px"></i>
          </button>`:''}
        </div>
      </td>
    </tr>`).join('');
  applyColumnVisibility();
}

// ──────────────────────────────────────────────────────────────
// Pagination
// ──────────────────────────────────────────────────────────────
function renderPagination(){
  if(!lastMeta) return;
  const bar  = document.getElementById('pagination-bar');
  const info = document.getElementById('pagination-info');
  const btns = document.getElementById('pagination-btns');
  bar.style.display = 'flex';
  if((lastMeta.total??0) === 0){
    info.textContent = 'لا توجد سجلات';
    btns.innerHTML = '';
    return;
  }
  info.textContent  = `عرض ${fmt(lastMeta.from??1,0)}–${fmt(lastMeta.to??0,0)} من ${fmt(lastMeta.total,0)}`;

  const cur  = lastMeta.current_page;
  const last = lastMeta.last_page;
  if(last <= 1){
    btns.innerHTML = '';
    return;
  }
  let pages  = [];
  pages.push(1);
  for(let p=Math.max(2,cur-1); p<=Math.min(last-1,cur+1); p++) pages.push(p);
  if(last>1) pages.push(last);
  pages = [...new Set(pages)];

  let html = `<button class="page-btn" ${cur<=1?'disabled':''} onclick="loadTransactions(${cur-1})">‹</button>`;
  let prev = 0;
  for(const p of pages){
    if(p-prev>1) html+=`<button class="page-btn" disabled>…</button>`;
    html+=`<button class="page-btn${p===cur?' active':''}" onclick="loadTransactions(${p})">${p}</button>`;
    prev=p;
  }
  html+=`<button class="page-btn" ${cur>=last?'disabled':''} onclick="loadTransactions(${cur+1})">›</button>`;
  btns.innerHTML = html;
}

// ──────────────────────────────────────────────────────────────
// Detail Modal
// ──────────────────────────────────────────────────────────────
function openDetail(index, scrollToReversal=false){
  const tx = allRows[index];
  if(!tx) return;

  const mapUrl = tx.gps_lat && tx.gps_lng
    ? `https://www.google.com/maps?q=${tx.gps_lat},${tx.gps_lng}`
    : null;

  document.getElementById('modal-body').innerHTML = `

    ${tx.is_flagged?`<div class="flag-banner">
      <span class="flag-banner-icon">⚠️</span>
      <div><strong>عملية مشبوهة</strong><p>${esc(tx.flag_reason||'لم يُحدَّد سبب')}</p></div>
    </div>`:''}

    ${tx.status==='reversed'?`<div class="reversal-banner">
      <div><strong>تم عكس هذه العملية</strong>
        <p>السبب: ${esc(tx.reversal_reason||'—')} · في: ${fmtDate(tx.reversed_at)}</p></div>
    </div>`:''}

    <div class="amount-highlight">
      ${fmt(tx.total_amount)} <small>جنيه مصري</small>
      <span>${fmt(tx.liters)} لتر × ${fmt(tx.unit_price)} ج.م/لتر</span>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">بيانات العملية</div>
      <dl class="detail-grid">
        <div class="detail-item"><dt>كود العملية</dt><dd style="font-family:monospace;color:#0047AB">${esc(tx.transaction_code)}</dd></div>
        <div class="detail-item"><dt>الحالة</dt><dd>${statusBadge(tx.status)}</dd></div>
        <div class="detail-item"><dt>وقت الإنشاء</dt><dd>${fmtDate(tx.created_at)}</dd></div>
        <div class="detail-item"><dt>طريقة التحقق</dt><dd>${methodBadge(tx.verification_method)}</dd></div>
        <div class="detail-item"><dt>كود الجهاز</dt><dd>${esc(tx.device_id||'—')}</dd></div>
        <div class="detail-item"><dt>العملة</dt><dd>${esc(tx.currency||'EGP')}</dd></div>
      </dl>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">الشركة والمحطة</div>
      <dl class="detail-grid">
        <div class="detail-item"><dt>الشركة</dt><dd>${esc(tx.company_name||'—')}</dd></div>
        <div class="detail-item"><dt>المحطة</dt><dd>${esc(tx.station_name||'—')}</dd></div>
        <div class="detail-item"><dt>العامل المسؤول</dt><dd>${esc(tx.attendant_name||'—')}</dd></div>
        <div class="detail-item"><dt>نوع الوقود</dt><dd><span class="badge badge-blue">${esc(tx.fuel_type_name||'—')}</span></dd></div>
      </dl>
    </div>

    <div class="detail-section">
      <div class="detail-section-title">المركبة والسائق</div>
      <dl class="detail-grid">
        <div class="detail-item"><dt>رقم اللوحة</dt><dd style="font-weight:800">${esc(tx.plate_number||'—')}</dd></div>
        <div class="detail-item"><dt>طراز المركبة</dt><dd>${esc(tx.vehicle_model||'—')}</dd></div>
        <div class="detail-item"><dt>السائق</dt><dd>${esc(tx.driver_name||'—')}</dd></div>
        <div class="detail-item"><dt>المسافة عن المحطة</dt><dd>${tx.distance_to_station_meters>0?fmt(tx.distance_to_station_meters)+' م':'—'}</dd></div>
      </dl>
    </div>

    ${tx.odometer_image_url?`<div class="detail-section">
      <div class="detail-section-title">صورة العداد</div>
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
        <a href="${esc(tx.odometer_image_url)}" target="_blank" rel="noopener">
          <img src="${esc(tx.odometer_image_url)}" alt="صورة العداد" style="width:200px;height:200px;object-fit:cover;border-radius:12px;border:1px solid #e5e7eb">
        </a>
        <a class="map-link" href="${esc(tx.odometer_image_url)}" target="_blank" rel="noopener">
          <i class="fa-solid fa-up-right-from-square"></i> فتح الصورة بالحجم الكامل
        </a>
      </div>
    </div>`:''}

    ${mapUrl?`<div class="detail-section">
      <div class="detail-section-title">الموقع الجغرافي</div>
      <p style="margin:0 0 6px;font-size:12px;color:#374151">
        خط العرض: <strong>${tx.gps_lat}</strong> &nbsp;|&nbsp; خط الطول: <strong>${tx.gps_lng}</strong>
      </p>
      <a class="map-link" href="${mapUrl}" target="_blank" rel="noopener">
        <i class="fa-solid fa-location-dot"></i> عرض على خرائط Google
      </a>
    </div>`:''}

    ${tx.status==='completed'?`<div class="detail-section reversal-form" id="reversal-section">
      <div class="detail-section-title">عكس العملية</div>
      <label for="reversal-reason">سبب العكس</label>
      <textarea id="reversal-reason" placeholder="اكتب سبب عكس هذه العملية..."></textarea>
      <div style="margin-top:10px">
        <button class="btn btn-danger" type="button" onclick="reverseTransaction(${tx.id})">
          <i class="fa-solid fa-rotate-left"></i> تأكيد العكس
        </button>
      </div>
    </div>`:''}
  `;

  document.getElementById('detail-modal').classList.add('open');
  document.getElementById('modal-title').textContent = `تفاصيل عملية ${tx.transaction_code}`;
  if(scrollToReversal){
    setTimeout(()=>{
      document.getElementById('reversal-section')?.scrollIntoView({behavior:'smooth', block:'center'});
    }, 100);
  }
}

document.getElementById('modal-close').addEventListener('click', ()=>{
  document.getElementById('detail-modal').classList.remove('open');
});
document.getElementById('detail-modal').addEventListener('click', e=>{
  if(e.target === document.getElementById('detail-modal'))
    document.getElementById('detail-modal').classList.remove('open');
});

const columnsModal = document.getElementById('columns-modal');
document.getElementById('btn-columns-modal')?.addEventListener('click', () => {
  renderColumnsModal();
  columnsModal?.classList.add('open');
});
document.getElementById('columns-modal-close')?.addEventListener('click', () => {
  columnsModal?.classList.remove('open');
});
document.getElementById('btn-cols-done')?.addEventListener('click', () => {
  columnsModal?.classList.remove('open');
});
columnsModal?.addEventListener('click', e => {
  if (e.target === columnsModal) columnsModal.classList.remove('open');
});
document.getElementById('btn-cols-show-all')?.addEventListener('click', () => {
  TABLE_COLUMNS.forEach(c => { columnPrefs[c.key] = true; });
  saveColumnPrefs();
  applyColumnVisibility();
  renderColumnsModal();
});
document.getElementById('btn-cols-reset')?.addEventListener('click', () => {
  columnPrefs = Object.fromEntries(TABLE_COLUMNS.map(c => [c.key, true]));
  saveColumnPrefs();
  applyColumnVisibility();
  renderColumnsModal();
});
applyColumnVisibility();
document.addEventListener('keydown', e=>{
  if(e.key==='Escape') document.getElementById('detail-modal').classList.remove('open');
});

// ──────────────────────────────────────────────────────────────
// Reverse transaction
// ──────────────────────────────────────────────────────────────
async function reverseTransaction(txId){
  const reason = (document.getElementById('reversal-reason')?.value||'').trim();
  if(!reason){ showToast('أدخل سبب العكس أولاً', false); return; }
  if(!confirm(`هل تريد عكس هذه العملية؟ لا يمكن التراجع عن هذا الإجراء.`)) return;
  try{
    const res = await apiFetch(`/super-admin/transactions/${txId}/reverse`, {
      method:'POST',
      body: JSON.stringify({ reason })
    });
    showToast(res.message||'تم عكس العملية بنجاح', true);
    document.getElementById('detail-modal').classList.remove('open');
    loadTransactions(currentPage);
  }catch(e){ showToast(e.message, false); }
}

// ──────────────────────────────────────────────────────────────
// Excel export
// ──────────────────────────────────────────────────────────────
document.getElementById('btn-export-excel').addEventListener('click', ()=>{
  if(!allRows.length){ showToast('لا توجد بيانات للتصدير', false); return; }
  const headers = ['الكود','الوقت','الشركة','اللوحة','الطراز','السائق','المحطة','العامل','الوقود','اللترات','سعر اللتر','الإجمالي','طريقة التحقق','الحالة','مشبوهة','سبب التعليم'];
  const rows = allRows.map(tx=>[
    tx.transaction_code, fmtDate(tx.created_at),
    tx.company_name, tx.plate_number, tx.vehicle_model,
    tx.driver_name, tx.station_name, tx.attendant_name,
    tx.fuel_type_name, tx.liters, tx.unit_price, tx.total_amount,
    tx.verification_method, tx.status, tx.is_flagged?'نعم':'لا', tx.flag_reason||''
  ]);
  const csv = [headers,...rows].map(r=>r.map(c=>`"${String(c??'').replace(/"/g,'""')}"`).join(',')).join('\n');
  const bom  = '\uFEFF';
  const blob = new Blob([bom+csv],{type:'text/csv;charset=utf-8'});
  const a    = document.createElement('a');
  a.href     = URL.createObjectURL(blob);
  a.download = `transactions-${new Date().toISOString().slice(0,10)}.csv`;
  a.click();
  URL.revokeObjectURL(a.href);
});

// ──────────────────────────────────────────────────────────────
// Event listeners
// ──────────────────────────────────────────────────────────────
const FILTER_IDS = ['f-search','f-company','f-station','f-attendant','f-fuel','f-status','f-flagged','f-from','f-to'];
const filterPanel = document.getElementById('filter-panel');
const filterToggleBtn = document.getElementById('btn-toggle-filters');
const filterActiveBadge = document.getElementById('filter-active-badge');

function updateFilterBadge(){
  const count = FILTER_IDS.reduce((total, id)=>total + (document.getElementById(id).value.trim() !== '' ? 1 : 0), 0);
  filterActiveBadge.textContent = String(count);
  filterActiveBadge.hidden = count === 0;
  filterToggleBtn.classList.toggle('has-active', count > 0);
}

filterToggleBtn.addEventListener('click', ()=>{
  const isOpen = filterPanel.hidden;
  filterPanel.hidden = !isOpen;
  filterToggleBtn.setAttribute('aria-expanded', String(isOpen));
  if(isOpen) document.getElementById('f-search').focus();
});

FILTER_IDS.forEach(id=>{
  const el = document.getElementById(id);
  el.addEventListener('input', updateFilterBadge);
  el.addEventListener('change', updateFilterBadge);
});

document.getElementById('btn-search').addEventListener('click', ()=>{
  updateFilterBadge();
  loadTransactions(1);
});
document.getElementById('btn-refresh').addEventListener('click', ()=>loadTransactions(currentPage));

document.getElementById('btn-clear-filters').addEventListener('click', ()=>{
  ['f-search','f-from','f-to'].forEach(id=>document.getElementById(id).value='');
  ['f-company','f-station','f-attendant','f-fuel','f-status','f-flagged'].forEach(id=>{
    document.getElementById(id).value='';
  });
  updateFilterBadge();
  loadTransactions(1);
});

// بحث بـ Enter وتغيير عدد السجلات
document.getElementById('f-search').addEventListener('keydown', e=>{
  if(e.key==='Enter') loadTransactions(1);
});
document.getElementById('f-per-page').addEventListener('change', ()=>loadTransactions(1));

async function handleLogout(event){
  event.preventDefault();
  const form=event.currentTarget;
  try{
    if(token) await fetch(API+'/auth/logout',{method:'POST',headers:{'Accept':'application/json','Authorization':'Bearer '+token}});
  }catch(e){}
  localStorage.removeItem('petrofleet_token');
  localStorage.removeItem('petrofleet_user');
  form.submit();
}

// ──────────────────────────────────────────────────────────────
// Init
// ──────────────────────────────────────────────────────────────
(async ()=>{
  await loadLookups();
  await loadTransactions(1);
})();
</script>
<script>lucide.createIcons();</script>
</body>
</html>
