<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $mode === 'edit' ? 'تعديل مستخدم' : 'إضافة مستخدم جديد' }} | PETROFLEET</title>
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
    .page-topbar-inner{display:flex;max-width:1160px;min-height:64px;margin:0 auto;align-items:center;justify-content:space-between;gap:16px;padding:0 24px}
    .page-topbar-left{display:flex;min-width:0;align-items:center;gap:12px}
    .page-topbar-title{margin:0;color:#111827;font-size:16px;font-weight:900;white-space:nowrap}
    .page-topbar-actions{display:flex;flex-shrink:0;align-items:center;gap:8px}

    main{width:100%;max-width:1160px;margin:0 auto;padding:20px 24px 40px;display:grid;gap:16px}

    .breadcrumb{display:flex;align-items:center;gap:8px;font-size:12.5px;color:#6b7280;margin:0}
    .breadcrumb a{color:#0047AB;text-decoration:none;font-weight:700}
    .breadcrumb a:hover{text-decoration:underline}

    /* ── Tabs Bar ── */
    .tabs-bar{display:flex;flex-wrap:wrap;gap:8px;padding:6px;background:#fff;border:1px solid #e5e7eb;border-radius:14px}
    .tab-btn{flex:1 1 180px;display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 16px;border:0;border-radius:10px;background:transparent;color:#4b5563;font-size:13px;font-weight:800;cursor:pointer;transition:background .15s,color .15s}
    .tab-btn:hover{background:#f3f4f6;color:#111827}
    .tab-btn.is-active{background:#0047AB;color:#fff}
    .tab-btn svg{width:16px;height:16px}
    .tab-step{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:999px;background:rgb(17 24 39 / 8%);font-size:11.5px;font-weight:900}
    .tab-btn.is-active .tab-step{background:rgb(255 255 255 / 22%);color:#fff}

    .tab-panel{display:none}
    .tab-panel.is-active{display:block;animation:fadeSlideUp .18s ease}
    @keyframes fadeSlideUp{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}

    /* ── Card ── */
    .form-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px}
    .form-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f3f4f6;flex-wrap:wrap}
    .form-card-title{margin:0;font-size:15px;font-weight:900;color:#111827;display:flex;align-items:center;gap:8px}
    .form-card-title svg{width:17px;height:17px;color:#0047AB}
    .form-card-desc{margin:4px 0 0;font-size:12.5px;color:#6b7280}

    .fields-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .field{display:flex;flex-direction:column;gap:6px}
    .field label{font-size:12px;font-weight:700;color:#374151}
    .field input,.field select{height:42px;padding:0 12px;border:1px solid #d1d5db;border-radius:10px;background:#fff;font-size:13.5px;color:#111827;outline:none;transition:border-color .15s,box-shadow .15s}
    .field input:focus,.field select:focus{border-color:#0047AB;box-shadow:0 0 0 3px rgb(0 71 171 / 12%)}
    .field input:disabled,.field select:disabled{background:#f3f4f6;color:#6b7280;cursor:not-allowed}
    .mono{font-family:Consolas,monospace;direction:ltr;text-align:right}

    /* ── Access Mode Cards ── */
    .mode-switch{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:18px}
    .mode-option{display:flex;align-items:flex-start;gap:12px;padding:14px 16px;border:1.5px solid #e5e7eb;border-radius:12px;background:#f9fafb;cursor:pointer;transition:border-color .15s,background .15s}
    .mode-option:hover{border-color:#93c5fd}
    .mode-option.is-selected{border-color:#0047AB;background:#eff6ff}
    .mode-option input{margin-top:3px;width:17px;height:17px;accent-color:#0047AB;cursor:pointer;flex:0 0 17px}
    .mode-option strong{display:block;font-size:13.5px;font-weight:800;color:#111827}
    .mode-option span{display:block;font-size:12px;color:#6b7280;margin-top:2px;line-height:1.45}

    /* ── CRUD Permissions Matrix ── */
    .perm-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
    .perm-count{font-size:12px;font-weight:800;color:#0047AB;background:#eff6ff;border:1px solid #bfdbfe;padding:5px 12px;border-radius:999px}
    .matrix-wrap{overflow-x:auto;border:1px solid #e5e7eb;border-radius:12px}
    .matrix-table{width:100%;border-collapse:collapse;font-size:13px;min-width:600px}
    .matrix-table thead th{background:#111827;color:#fff;padding:12px 14px;font-weight:800;text-align:center;white-space:nowrap}
    .matrix-table thead th:first-child{text-align:right;width:30%}
    .matrix-table tbody td{padding:11px 14px;border-bottom:1px solid #f3f4f6;text-align:center;vertical-align:middle}
    .matrix-table tbody tr:last-child td{border-bottom:0}
    .matrix-table tbody tr:hover{background:#f8faff}
    .matrix-page-cell{display:flex;align-items:center;gap:10px;text-align:right;font-weight:800;color:#111827}
    .matrix-page-icon{width:30px;height:30px;border-radius:8px;background:#f3f4f6;color:#374151;display:inline-flex;align-items:center;justify-content:center;flex:0 0 30px}
    .matrix-page-icon svg{width:15px;height:15px}
    .matrix-cb{width:18px;height:18px;accent-color:#0047AB;cursor:pointer;vertical-align:middle}
    .matrix-cb:disabled{cursor:default;opacity:.75}
    .col-toggle-btn{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border:1px solid rgb(255 255 255 / 25%);border-radius:6px;background:transparent;color:#fff;font-size:12px;font-weight:800;cursor:pointer;transition:background .15s}
    .col-toggle-btn:hover{background:rgb(255 255 255 / 15%)}

    .summary-box{background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;padding:16px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:18px}
    .summary-item span{display:block;font-size:11.5px;font-weight:700;color:#6b7280;margin-bottom:4px}
    .summary-item strong{display:block;font-size:14px;font-weight:900;color:#111827}

    .alert-box{padding:12px 14px;border-radius:10px;font-size:13px;font-weight:700}
    .alert-error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
    .alert-info{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;margin-bottom:14px}

    /* ── Footer Navigation ── */
    .form-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 18px;background:#fff;border:1px solid #e5e7eb;border-radius:14px}
    .btn-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .u-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:0 18px;border-radius:10px;font-size:13px;font-weight:800;cursor:pointer;border:1px solid transparent;text-decoration:none;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
    .u-btn:disabled{opacity:.6;cursor:not-allowed}
    .u-btn--sm{min-height:34px;padding:0 12px;font-size:12px;border-radius:8px}
    .u-btn--primary{background:#0047AB;color:#fff;border-color:#0047AB}
    .u-btn--primary:hover:not(:disabled){background:#003a8c;border-color:#003a8c}
    .u-btn--dark{background:#111827;color:#fff;border-color:#111827}
    .u-btn--dark:hover:not(:disabled){background:#1f2937}
    .u-btn--muted{background:#fff;color:#111827;border-color:#d1d5db}
    .u-btn--muted:hover:not(:disabled){border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .u-btn svg{width:15px;height:15px}

    .toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);padding:12px 20px;border-radius:10px;font-size:13px;font-weight:700;z-index:9999;display:none;box-shadow:0 6px 24px rgb(17 24 39 / 18%)}
    .toast.show{display:block}
    .toast-success{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .toast-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}

    @media(max-width:767.98px){
      .shell{display:block}
      .sidebar{position:fixed;top:0;bottom:0;height:100vh;max-height:100vh;border-right:0;border-left:1px solid #e5e7eb}
      .page-topbar-inner{padding:0 16px}
      main{padding:16px}
      .fields-grid,.mode-switch,.summary-box{grid-template-columns:1fr}
      .tab-btn{flex:1 1 100%}
    }
  </style>
</head>
<body>
<div class="shell">
  @php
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
  @endphp

  <aside id="admin-sidebar" class="sidebar offcanvas-md offcanvas-start" tabindex="-1" aria-labelledby="admin-sidebar-title">
    <div class="offcanvas-header sidebar-header">
      <a class="sidebar-brand" href="/admin">
        <span class="sidebar-brand-mark"><i data-lucide="fuel" class="h-4 w-4"></i></span>
        <span>
          <span class="block">PETROFLEET</span>
          <span id="admin-sidebar-title" style="display:block;font-size:11px;font-weight:700;color:#0047AB;letter-spacing:0">إدارة النظام</span>
        </span>
      </a>
      <button class="btn-close d-md-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="إغلاق القائمة"></button>
    </div>
    <div class="sidebar-caption">إدارة النظام</div>
    <nav class="sidebar-nav" aria-label="إدارة النظام">
      @foreach($sidebarLinks as [$label, $href, $icon])
        <a href="{{ $href }}" class="sidebar-link{{ $href === '/admin/users' ? ' is-active' : '' }}">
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
          <h1 class="page-topbar-title">{{ $mode === 'edit' ? 'تعديل مستخدم' : 'إضافة مستخدم جديد' }}</h1>
        </div>
        <div class="page-topbar-actions">
          <a href="/admin/users" class="u-btn u-btn--muted u-btn--sm">
            <i data-lucide="arrow-right"></i>
            <span>رجوع للمستخدمين</span>
          </a>
          @include('partials.notifications-bell')
        </div>
      </div>
    </header>

    <main>
      <p class="breadcrumb">
        <a href="/admin">لوحة المؤشرات</a>
        <span>/</span>
        <a href="/admin/users">إدارة المستخدمين</a>
        <span>/</span>
        <span>{{ $mode === 'edit' ? 'تعديل مستخدم' : 'إضافة مستخدم جديد' }}</span>
      </p>

      <div id="page-error" class="alert-box alert-error" hidden></div>

      {{-- Tabs Navigation --}}
      <div class="tabs-bar" role="tablist" aria-label="خطوات بيانات المستخدم">
        <button class="tab-btn is-active" type="button" role="tab" aria-selected="true" data-tab="basic">
          <span class="tab-step">1</span>
          <i data-lucide="user"></i>
          <span>البيانات الأساسية</span>
        </button>
        <button class="tab-btn" type="button" role="tab" aria-selected="false" data-tab="permissions">
          <span class="tab-step">2</span>
          <i data-lucide="shield-check"></i>
          <span>الدور والصلاحيات</span>
        </button>
        <button class="tab-btn" type="button" role="tab" aria-selected="false" data-tab="scope">
          <span class="tab-step">3</span>
          <i data-lucide="building-2"></i>
          <span>النطاق والربط</span>
        </button>
      </div>

      <form id="user-form" novalidate>
        {{-- ── Tab 1: Basic Info ── --}}
        <section class="tab-panel is-active" id="panel-basic" role="tabpanel">
          <div class="form-card">
            <div class="form-card-head">
              <div>
                <h2 class="form-card-title"><i data-lucide="user-plus"></i><span>البيانات الأساسية</span></h2>
                <p class="form-card-desc">بيانات الدخول ومعلومات المستخدم الأساسية.</p>
              </div>
            </div>

            <div class="fields-grid">
              <div class="field">
                <label for="f-full-name">الاسم الكامل *</label>
                <input id="f-full-name" name="full_name" type="text" required maxlength="150" placeholder="مثال: أحمد محمد">
              </div>

              <div class="field">
                <label for="f-username">اسم المستخدم *</label>
                <input id="f-username" name="username" type="text" required maxlength="100" class="mono" placeholder="ahmed_user" autocomplete="off">
              </div>

              <div class="field">
                <label for="f-password">{{ $mode === 'edit' ? 'كلمة المرور الجديدة (اختياري)' : 'كلمة المرور *' }}</label>
                <input id="f-password" name="password" type="password" {{ $mode === 'edit' ? '' : 'required' }} minlength="6" placeholder="6 أحرف على الأقل" autocomplete="new-password">
              </div>

              <div class="field">
                <label for="f-phone">رقم الهاتف</label>
                <input id="f-phone" name="phone" type="tel" maxlength="50" class="mono" placeholder="01000000000">
              </div>

              <div class="field">
                <label for="f-status">حالة الحساب</label>
                <select id="f-status" name="status">
                  <option value="active">نشط (active)</option>
                  <option value="suspended">موقوف (suspended)</option>
                </select>
              </div>
            </div>
          </div>
        </section>

        {{-- ── Tab 2: Role & Permissions Matrix ── --}}
        <section class="tab-panel" id="panel-permissions" role="tabpanel">
          <div class="form-card">
            <div class="form-card-head">
              <div>
                <h2 class="form-card-title"><i data-lucide="shield-check"></i><span>الدور والصلاحيات</span></h2>
                <p class="form-card-desc">اختر دورًا جاهزًا أو حدد صلاحيات (عرض / إضافة / تعديل / حذف) لكل صفحة على حدة.</p>
              </div>
              <span class="perm-count" id="perm-selected-count">0 صلاحية مختارة</span>
            </div>

            <div class="mode-switch">
              <label class="mode-option is-selected" id="mode-role-card">
                <input type="radio" name="access_mode" value="role" checked>
                <div>
                  <strong>دور جاهز (Role)</strong>
                  <span>يرث المستخدم صلاحيات الدور المختار تلقائيًا.</span>
                </div>
              </label>
              <label class="mode-option" id="mode-custom-card">
                <input type="radio" name="access_mode" value="custom">
                <div>
                  <strong>بدون دور — صلاحيات مخصصة</strong>
                  <span>تحكم كامل في (عرض / إضافة / تعديل / حذف) لكل صفحة.</span>
                </div>
              </label>
            </div>

            {{-- Role Picker --}}
            <div id="role-section" style="margin-bottom:16px">
              <div class="fields-grid">
                <div class="field">
                  <label for="f-role">اختر الدور *</label>
                  <select id="f-role" name="role">
                    <option value="super_admin">مدير النظام (super_admin)</option>
                    <option value="company_admin">مسؤول شركة (company_admin)</option>
                    <option value="station_admin">مدير محطة (station_admin)</option>
                    <option value="attendant">عامل محطة (attendant)</option>
                    <option value="worker">عامل POS (worker)</option>
                  </select>
                </div>
              </div>
            </div>

            {{-- Quick Toolbar (Custom mode only) --}}
            <div class="perm-toolbar" id="custom-toolbar" hidden>
              <span style="font-size:12.5px;font-weight:700;color:#4b5563">يمكنك الضغط على اسم العمود في الجدول لتحديد/إلغاء العمود بالكامل.</span>
              <div class="btn-row">
                <button type="button" class="u-btn u-btn--muted u-btn--sm" id="btn-perms-all">تحديد الكل</button>
                <button type="button" class="u-btn u-btn--muted u-btn--sm" id="btn-perms-none">إلغاء الكل</button>
              </div>
            </div>

            <div class="alert-box alert-info" id="role-readonly-note">
              الجدول أدناه يوضح الصلاحيات الممنوحة للدور المختار (للقراءة فقط). للتعديل اختر "بدون دور — صلاحيات مخصصة".
            </div>

            {{-- CRUD Matrix Table --}}
            <div class="matrix-wrap">
              <table class="matrix-table">
                <thead>
                  <tr>
                    <th>الصفحة</th>
                    <th><button type="button" class="col-toggle-btn" data-col-action="view">عرض</button></th>
                    <th><button type="button" class="col-toggle-btn" data-col-action="create">إضافة</button></th>
                    <th><button type="button" class="col-toggle-btn" data-col-action="edit">تعديل</button></th>
                    <th><button type="button" class="col-toggle-btn" data-col-action="delete">حذف</button></th>
                    <th>الكل</th>
                  </tr>
                </thead>
                <tbody id="matrix-body">
                  <tr><td colspan="6" style="padding:24px;color:#6b7280">جاري تحميل الصفحات والصلاحيات...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        {{-- ── Tab 3: Scope & Summary ── --}}
        <section class="tab-panel" id="panel-scope" role="tabpanel">
          <div class="form-card">
            <div class="form-card-head">
              <div>
                <h2 class="form-card-title"><i data-lucide="building-2"></i><span>النطاق والربط</span></h2>
                <p class="form-card-desc">ربط الحساب بالشركة أو المحطة المناسبة ثم مراجعة الملخص قبل الحفظ.</p>
              </div>
            </div>

            <div class="fields-grid">
              <div class="field" id="company-field">
                <label for="f-company" id="company-label">الشركة</label>
                <select id="f-company" name="company_id">
                  <option value="">— بدون شركة —</option>
                </select>
              </div>
              <div class="field" id="station-field">
                <label for="f-station" id="station-label">المحطة</label>
                <select id="f-station" name="station_id">
                  <option value="">— بدون محطة —</option>
                </select>
              </div>
            </div>

            <div id="scope-note" class="alert-box alert-info" style="margin-top:14px;margin-bottom:0" hidden>
              دور مدير النظام لا يتطلب ربطه بشركة أو محطة محددة.
            </div>

            <div class="summary-box">
              <div class="summary-item">
                <span>المستخدم</span>
                <strong id="sum-name">—</strong>
              </div>
              <div class="summary-item">
                <span>نظام الوصول</span>
                <strong id="sum-access">—</strong>
              </div>
              <div class="summary-item">
                <span>عدد الصلاحيات</span>
                <strong id="sum-perms">0</strong>
              </div>
            </div>
          </div>
        </section>

        {{-- Footer Navigation & Save --}}
        <div class="form-footer">
          <div class="btn-row">
            <button type="button" id="btn-prev-tab" class="u-btn u-btn--muted" hidden>
              <i data-lucide="arrow-right"></i>
              <span>السابق</span>
            </button>
            <a href="/admin/users" class="u-btn u-btn--muted" id="btn-cancel">إلغاء</a>
          </div>
          <div class="btn-row">
            <button type="button" id="btn-next-tab" class="u-btn u-btn--dark">
              <span>التالي</span>
              <i data-lucide="arrow-left"></i>
            </button>
            <button type="submit" id="btn-submit" class="u-btn u-btn--primary">
              <i data-lucide="save"></i>
              <span>{{ $mode === 'edit' ? 'حفظ التعديلات' : 'إنشاء المستخدم' }}</span>
            </button>
          </div>
        </div>
      </form>
    </main>
  </div>
</div>

<div id="toast" class="toast" role="alert" aria-live="polite"></div>

<script>
const API = '/api/v1';
const MODE = @json($mode);
const USER_ID = @json($userId ?? null);
const token = localStorage.getItem('petrofleet_token');
if (!token) window.location.replace('/login');

const TAB_ORDER = ['basic', 'permissions', 'scope'];
const ACTION_KEYS = ['view', 'create', 'edit', 'delete'];

let activeTab = 'basic';
let modules = [];
let rolePermissionsMap = {};
let selectedPermissions = new Set();

function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[c]);
}

function showToast(msg, ok = true) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className = 'toast show ' + (ok ? 'toast-success' : 'toast-error');
  clearTimeout(window.__t);
  window.__t = setTimeout(() => el.className = 'toast', 3500);
}

function showError(msg) {
  const el = document.getElementById('page-error');
  if (!msg) { el.hidden = true; el.textContent = ''; return; }
  el.textContent = msg;
  el.hidden = false;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function apiFetch(path, opts = {}) {
  const res = await fetch(API + path, {
    ...opts,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': 'Bearer ' + token,
      ...(opts.headers || {}),
    },
  });
  if (res.status === 401) {
    localStorage.removeItem('petrofleet_token');
    window.location.replace('/login');
  }
  const json = await res.json().catch(() => ({}));
  if (!res.ok) {
    const firstErr = json?.errors ? Object.values(json.errors)[0]?.[0] : null;
    throw new Error(firstErr || json?.message || 'حدث خطأ أثناء تنفيذ الطلب');
  }
  return json;
}

function getAccessMode() {
  return document.querySelector('input[name="access_mode"]:checked')?.value || 'role';
}

function switchTab(tab) {
  if (!TAB_ORDER.includes(tab)) return;
  activeTab = tab;

  document.querySelectorAll('.tab-btn').forEach(btn => {
    const isAct = btn.dataset.tab === tab;
    btn.classList.toggle('is-active', isAct);
    btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
  });
  document.querySelectorAll('.tab-panel').forEach(panel => {
    panel.classList.toggle('is-active', panel.id === 'panel-' + tab);
  });

  const idx = TAB_ORDER.indexOf(tab);
  document.getElementById('btn-prev-tab').hidden = idx === 0;
  document.getElementById('btn-next-tab').hidden = idx === TAB_ORDER.length - 1;

  updateSummary();
}

document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => switchTab(btn.dataset.tab));
});
document.getElementById('btn-prev-tab').addEventListener('click', () => {
  const idx = TAB_ORDER.indexOf(activeTab);
  if (idx > 0) switchTab(TAB_ORDER[idx - 1]);
});
document.getElementById('btn-next-tab').addEventListener('click', () => {
  const idx = TAB_ORDER.indexOf(activeTab);
  if (idx < TAB_ORDER.length - 1) switchTab(TAB_ORDER[idx + 1]);
});

function getEffectivePermSet() {
  if (getAccessMode() === 'custom') return selectedPermissions;
  const role = document.getElementById('f-role').value;
  return new Set(rolePermissionsMap[role] || []);
}

function updatePermCount() {
  const effective = getEffectivePermSet();
  const count = Array.from(effective).filter(name => ACTION_KEYS.some(a => name.endsWith('.' + a))).length;
  document.getElementById('perm-selected-count').textContent = `${count} صلاحية مختارة`;
}

function renderMatrix() {
  const tbody = document.getElementById('matrix-body');
  if (!modules.length) {
    tbody.innerHTML = '<tr><td colspan="6" style="padding:24px;color:#6b7280">لا توجد صفحات معرفة في النظام.</td></tr>';
    return;
  }

  const isCustom = getAccessMode() === 'custom';
  const activeSet = getEffectivePermSet();

  tbody.innerHTML = modules.map(mod => {
    const actionMap = Object.fromEntries((mod.actions || []).map(a => [a.action, a.name]));
    const modPermNames = ACTION_KEYS.map(a => actionMap[a]).filter(Boolean);
    const allChecked = modPermNames.length > 0 && modPermNames.every(n => activeSet.has(n));

    const cells = ACTION_KEYS.map(act => {
      const permName = actionMap[act];
      if (!permName) return '<td style="color:#d1d5db">—</td>';
      const checked = activeSet.has(permName);
      return `<td>
        <input type="checkbox" class="matrix-cb" data-perm="${esc(permName)}" data-mod="${esc(mod.key)}" data-act="${act}" ${checked ? 'checked' : ''} ${isCustom ? '' : 'disabled'}>
      </td>`;
    }).join('');

    return `
      <tr>
        <td>
          <div class="matrix-page-cell">
            <span class="matrix-page-icon"><i data-lucide="${esc(mod.icon || 'file')}"></i></span>
            <span>${esc(mod.label)}</span>
          </div>
        </td>
        ${cells}
        <td>
          <input type="checkbox" class="matrix-cb" data-row-all="${esc(mod.key)}" ${allChecked ? 'checked' : ''} ${isCustom ? '' : 'disabled'} title="تحديد الكل لهذه الصفحة">
        </td>
      </tr>
    `;
  }).join('');

  if (window.lucide) lucide.createIcons();

  if (isCustom) {
    tbody.querySelectorAll('input[data-perm]').forEach(cb => {
      cb.addEventListener('change', () => {
        if (cb.checked) selectedPermissions.add(cb.dataset.perm);
        else selectedPermissions.delete(cb.dataset.perm);
        renderMatrix();
      });
    });

    tbody.querySelectorAll('input[data-row-all]').forEach(cb => {
      cb.addEventListener('change', () => {
        const mod = modules.find(m => m.key === cb.dataset.rowAll);
        if (!mod) return;
        (mod.actions || []).forEach(a => {
          if (cb.checked) selectedPermissions.add(a.name);
          else selectedPermissions.delete(a.name);
        });
        renderMatrix();
      });
    });
  }

  updatePermCount();
  updateSummary();
}

function updateModeUI() {
  const isRole = getAccessMode() === 'role';
  document.getElementById('mode-role-card').classList.toggle('is-selected', isRole);
  document.getElementById('mode-custom-card').classList.toggle('is-selected', !isRole);
  document.getElementById('role-section').hidden = !isRole;
  document.getElementById('custom-toolbar').hidden = isRole;
  document.getElementById('role-readonly-note').hidden = !isRole;

  updateScopeFields();
  renderMatrix();
}

function updateScopeFields() {
  const mode = getAccessMode();
  const role = document.getElementById('f-role').value;
  const companyField = document.getElementById('company-field');
  const stationField = document.getElementById('station-field');
  const companySelect = document.getElementById('f-company');
  const stationSelect = document.getElementById('f-station');
  const companyLabel = document.getElementById('company-label');
  const stationLabel = document.getElementById('station-label');
  const scopeNote = document.getElementById('scope-note');

  if (mode === 'custom') {
    companyField.hidden = false;
    stationField.hidden = false;
    companySelect.disabled = false;
    stationSelect.disabled = false;
    companySelect.required = false;
    stationSelect.required = false;
    companyLabel.textContent = 'الشركة (اختياري)';
    stationLabel.textContent = 'المحطة (اختياري)';
    scopeNote.hidden = true;
    return;
  }

  const needsCompany = role === 'company_admin';
  const needsStation = ['station_admin', 'attendant', 'worker'].includes(role);

  companyField.hidden = !needsCompany;
  companySelect.disabled = !needsCompany;
  companySelect.required = needsCompany;
  companyLabel.textContent = 'الشركة *';

  stationField.hidden = !needsStation;
  stationSelect.disabled = !needsStation;
  stationSelect.required = needsStation;
  stationLabel.textContent = 'المحطة *';

  scopeNote.hidden = needsCompany || needsStation;
}

function updateSummary() {
  const name = document.getElementById('f-full-name').value.trim();
  const username = document.getElementById('f-username').value.trim();
  document.getElementById('sum-name').textContent = name || username || '—';

  const mode = getAccessMode();
  if (mode === 'custom') {
    document.getElementById('sum-access').textContent = 'صلاحيات مخصصة (بدون دور)';
  } else {
    const sel = document.getElementById('f-role');
    document.getElementById('sum-access').textContent = sel.options[sel.selectedIndex]?.text || sel.value;
  }

  const effective = getEffectivePermSet();
  const count = Array.from(effective).filter(n => ACTION_KEYS.some(a => n.endsWith('.' + a))).length;
  document.getElementById('sum-perms').textContent = `${count} صلاحية`;
}

document.querySelectorAll('input[name="access_mode"]').forEach(r => r.addEventListener('change', updateModeUI));
document.getElementById('f-role').addEventListener('change', () => {
  updateScopeFields();
  renderMatrix();
});
document.getElementById('f-full-name').addEventListener('input', updateSummary);
document.getElementById('f-username').addEventListener('input', updateSummary);

// Column toggle buttons in matrix header
document.querySelectorAll('.col-toggle-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    if (getAccessMode() !== 'custom') return;
    const act = btn.dataset.colAction;
    const colPerms = modules
      .map(m => (m.actions || []).find(a => a.action === act)?.name)
      .filter(Boolean);
    const allSelected = colPerms.length > 0 && colPerms.every(n => selectedPermissions.has(n));
    colPerms.forEach(n => {
      if (allSelected) selectedPermissions.delete(n);
      else selectedPermissions.add(n);
    });
    renderMatrix();
  });
});

document.getElementById('btn-perms-all').addEventListener('click', () => {
  modules.forEach(m => (m.actions || []).forEach(a => selectedPermissions.add(a.name)));
  renderMatrix();
});
document.getElementById('btn-perms-none').addEventListener('click', () => {
  selectedPermissions.clear();
  renderMatrix();
});

async function init() {
  try {
    const [permRes, compRes, statRes] = await Promise.all([
      apiFetch('/super-admin/permissions'),
      apiFetch('/super-admin/companies'),
      apiFetch('/super-admin/stations'),
    ]);

    modules = permRes.data?.modules || [];
    rolePermissionsMap = permRes.data?.role_permissions || {};

    const companies = Array.isArray(compRes.data) ? compRes.data : [];
    const stations = Array.isArray(statRes.data) ? statRes.data : [];

    document.getElementById('f-company').innerHTML =
      '<option value="">— اختر الشركة —</option>' +
      companies.map(c => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('');

    document.getElementById('f-station').innerHTML =
      '<option value="">— اختر المحطة —</option>' +
      stations.map(s => `<option value="${esc(s.id)}">${esc(s.name)}</option>`).join('');

    if (MODE === 'edit' && USER_ID) {
      const userRes = await apiFetch(`/super-admin/users/${USER_ID}`);
      const u = userRes.data || {};
      document.getElementById('f-full-name').value = u.full_name || '';
      document.getElementById('f-username').value = u.username || '';
      document.getElementById('f-phone').value = u.phone || '';
      document.getElementById('f-status').value = u.status || 'active';

      if (u.role) {
        document.querySelector('input[name="access_mode"][value="role"]').checked = true;
        document.getElementById('f-role').value = u.role;
      } else {
        document.querySelector('input[name="access_mode"][value="custom"]').checked = true;
        selectedPermissions = new Set(Array.isArray(u.direct_permissions) ? u.direct_permissions : []);
      }

      if (u.company_id) document.getElementById('f-company').value = String(u.company_id);
      if (u.station_id) document.getElementById('f-station').value = String(u.station_id);
    }

    updateModeUI();
  } catch (err) {
    showError(err.message);
  }
}

document.getElementById('user-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  showError('');

  const fullName = document.getElementById('f-full-name').value.trim();
  const username = document.getElementById('f-username').value.trim();
  const pw = document.getElementById('f-password').value;

  if (!fullName || !username) {
    switchTab('basic');
    showError('يرجى إدخال الاسم الكامل واسم المستخدم في تبويب البيانات الأساسية.');
    return;
  }
  if (MODE === 'create' && (!pw || pw.length < 6)) {
    switchTab('basic');
    showError('يرجى إدخال كلمة مرور مكونة من 6 أحرف على الأقل.');
    return;
  }

  const mode = getAccessMode();
  const payload = {
    full_name: fullName,
    username,
    phone: document.getElementById('f-phone').value.trim() || null,
    status: document.getElementById('f-status').value,
  };
  if (pw) payload.password = pw;

  if (mode === 'role') {
    const role = document.getElementById('f-role').value;
    payload.role = role;
    payload.permissions = [];
    if (role === 'company_admin') {
      const cid = document.getElementById('f-company').value;
      if (!cid) {
        switchTab('scope');
        showError('يرجى اختيار الشركة لمسؤول الشركة.');
        return;
      }
      payload.company_id = Number(cid);
    } else if (['station_admin', 'attendant', 'worker'].includes(role)) {
      const sid = document.getElementById('f-station').value;
      if (!sid) {
        switchTab('scope');
        showError('يرجى اختيار المحطة لهذا الدور.');
        return;
      }
      payload.station_id = Number(sid);
    }
  } else {
    payload.role = null;
    payload.permissions = Array.from(selectedPermissions);
    if (!payload.permissions.length) {
      switchTab('permissions');
      showError('يجب تحديد صلاحية واحدة على الأقل عند اختيار وضع "بدون دور".');
      return;
    }
    const cid = document.getElementById('f-company').value;
    const sid = document.getElementById('f-station').value;
    payload.company_id = cid ? Number(cid) : null;
    payload.station_id = sid ? Number(sid) : null;
  }

  const btn = document.getElementById('btn-submit');
  btn.disabled = true;
  try {
    const endpoint = MODE === 'edit' ? `/super-admin/users/${USER_ID}` : '/super-admin/users';
    const method = MODE === 'edit' ? 'PATCH' : 'POST';
    const res = await apiFetch(endpoint, { method, body: JSON.stringify(payload) });
    showToast(res.message || 'تم الحفظ بنجاح', true);
    setTimeout(() => window.location.href = '/admin/users', 650);
  } catch (err) {
    showError(err.message);
    showToast(err.message, false);
  } finally {
    btn.disabled = false;
  }
});

async function handleLogout(e) {
  e.preventDefault();
  try {
    await fetch('/api/v1/auth/logout', {
      method: 'POST',
      headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' },
    });
  } catch {}
  localStorage.removeItem('petrofleet_token');
  e.target.submit();
}

if (window.lucide) lucide.createIcons();
switchTab('basic');
init();
</script>
</body>
</html>
