<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>الإعدادات | PETROFLEET</title>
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

    /* ── Main Content ── */
    main{width:100%;max-width:1160px;margin:0 auto;padding:20px 24px 36px;display:grid;gap:18px}

    .settings-tabs{display:flex;flex-wrap:wrap;gap:8px;padding:6px;background:#fff;border:1px solid #e5e7eb;border-radius:12px}
    .settings-tab{display:inline-flex;align-items:center;gap:7px;min-height:38px;padding:0 14px;border:0;border-radius:9px;background:transparent;color:#4b5563;font-size:13px;font-weight:700;cursor:pointer;transition:background .15s,color .15s}
    .settings-tab:hover{background:#f3f4f6;color:#111827}
    .settings-tab.is-active{background:#0047AB;color:#fff}
    .settings-tab i,.settings-tab svg{width:15px;height:15px}

    .settings-panel{display:none;gap:16px}
    .settings-panel.is-active{display:grid}

    .settings-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:start}

    .s-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:20px}
    .s-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid #f3f4f6}
    .s-card-title{margin:0;font-size:15px;font-weight:900;color:#111827;display:flex;align-items:center;gap:8px}
    .s-card-title svg{width:17px;height:17px;color:#0047AB}
    .s-card-desc{margin:4px 0 0;font-size:12.5px;color:#6b7280;line-height:1.5}

    .info-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .info-item{background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:11px 13px}
    .info-label{display:block;font-size:11px;font-weight:700;color:#6b7280;margin-bottom:4px}
    .info-value{display:block;font-size:13.5px;font-weight:800;color:#111827;word-break:break-word}
    .mono{font-family:Consolas,monospace;direction:ltr;text-align:right}

    .form-grid{display:grid;gap:14px}
    .form-group{display:flex;flex-direction:column;gap:6px}
    .form-group label{font-size:12px;font-weight:700;color:#374151}
    .form-group input{height:42px;padding:0 12px;border:1px solid #d1d5db;border-radius:10px;background:#fff;font-size:13.5px;color:#111827;outline:none;transition:border-color .15s,box-shadow .15s}
    .form-group input:focus{border-color:#0047AB;box-shadow:0 0 0 3px rgb(0 71 171 / 12%)}
    .form-group input:disabled{background:#f3f4f6;color:#6b7280;cursor:not-allowed}
    .form-hint{font-size:11.5px;color:#6b7280}

    .alert-box{display:flex;align-items:flex-start;gap:10px;padding:11px 13px;border-radius:10px;font-size:12.5px;font-weight:700;line-height:1.5}
    .alert-box--amber{background:#fffbeb;border:1px solid #fde68a;color:#92400e}
    .alert-box--blue{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af}
    .alert-box--green{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
    .alert-box--red{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
    .alert-box svg{width:16px;height:16px;flex:0 0 16px;margin-top:2px}

    .status-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;font-size:11.5px;font-weight:800;white-space:nowrap}
    .status-badge--on{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .status-badge--off{background:#fffbeb;color:#b45309;border:1px solid #fde68a}

    .btn-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
    .s-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:0 16px;border-radius:10px;font-size:13px;font-weight:800;cursor:pointer;border:1px solid transparent;transition:background .15s,border-color .15s,color .15s;white-space:nowrap}
    .s-btn:disabled{opacity:.6;cursor:not-allowed}
    .s-btn--primary{background:#0047AB;color:#fff;border-color:#0047AB}
    .s-btn--primary:hover:not(:disabled){background:#003a8c;border-color:#003a8c}
    .s-btn--dark{background:#111827;color:#fff;border-color:#111827}
    .s-btn--dark:hover:not(:disabled){background:#1f2937}
    .s-btn--muted{background:#fff;color:#111827;border-color:#d1d5db}
    .s-btn--muted:hover:not(:disabled){border-color:#0047AB;background:#eff6ff;color:#0047AB}
    .s-btn--danger{background:#fef2f2;color:#b91c1c;border-color:#fecaca}
    .s-btn--danger:hover:not(:disabled){background:#fee2e2}
    .s-btn svg{width:15px;height:15px}

    .mfa-secret-box{background:#f9fafb;border:1px dashed #d1d5db;border-radius:10px;padding:12px;display:grid;gap:8px}
    .mfa-secret-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .mfa-code{flex:1;min-width:180px;padding:8px 10px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;font-family:Consolas,monospace;font-size:13px;font-weight:700;color:#111827;direction:ltr;text-align:center;letter-spacing:.08em;word-break:break-all}

    .action-item{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:14px;border:1px solid #e5e7eb;border-radius:12px;background:#f9fafb;flex-wrap:wrap}
    .action-item-text h3{margin:0;font-size:13.5px;font-weight:800;color:#111827}
    .action-item-text p{margin:3px 0 0;font-size:12px;color:#6b7280}

    .toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);padding:12px 20px;border-radius:10px;font-size:13px;font-weight:700;z-index:9999;display:none;box-shadow:0 6px 24px rgb(17 24 39 / 18%);max-width:92vw;text-align:center}
    .toast.show{display:block}
    .toast-success{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .toast-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}

    @media(max-width:900px){
      .settings-grid{grid-template-columns:1fr}
    }
    @media(max-width:767.98px){
      .shell{display:block}
      .sidebar{position:fixed;top:0;bottom:0;height:100vh;max-height:100vh;border-right:0;border-left:1px solid #e5e7eb}
      .page-topbar-inner{padding:0 16px}
      main{padding:16px}
      .info-list{grid-template-columns:1fr}
    }
  </style>
</head>
<body>
<div class="shell">
  @php
    $currentUser = auth()->user();
    if ($currentUser?->hasRole('super_admin')) {
      $sidebarTitle = 'إدارة النظام';
      $homeHref = '/admin';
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
      $homeHref = '/dashboard';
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
      $homeHref = '/worker/app';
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
      <a class="sidebar-brand" href="{{ $homeHref }}">
        <span class="sidebar-brand-mark"><i data-lucide="fuel" class="h-4 w-4"></i></span>
        <span>
          <span class="block">PETROFLEET</span>
          <span id="admin-sidebar-title" style="display:block;font-size:11px;font-weight:700;color:#0047AB;letter-spacing:0">{{ $sidebarTitle }}</span>
        </span>
      </a>
      <button class="btn-close d-md-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar" aria-label="إغلاق القائمة"></button>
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
        <div class="page-topbar-left">
          <button class="btn btn-outline-secondary d-md-none sidebar-toggle" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="فتح القائمة">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
          </button>
          <h1 class="page-topbar-title">الإعدادات</h1>
        </div>
        <div class="page-topbar-actions">
          @include('partials.notifications-bell')
        </div>
      </div>
    </header>

    <main>
      <div class="settings-tabs" role="tablist" aria-label="أقسام الإعدادات">
        <button class="settings-tab is-active" type="button" role="tab" aria-selected="true" data-tab="profile">
          <i data-lucide="user"></i>
          <span>الحساب</span>
        </button>
        <button class="settings-tab" type="button" role="tab" aria-selected="false" data-tab="security">
          <i data-lucide="shield-check"></i>
          <span>الأمان وكلمة المرور</span>
        </button>
        <button class="settings-tab" type="button" role="tab" aria-selected="false" data-tab="sessions">
          <i data-lucide="bell"></i>
          <span>الجلسات والإشعارات</span>
        </button>
        @if($currentUser?->hasRole('super_admin'))
        <button class="settings-tab" type="button" role="tab" aria-selected="false" data-tab="barcode">
          <i data-lucide="qr-code"></i>
          <span>طباعة الباركود</span>
        </button>
        @endif
      </div>

      {{-- ── Tab 1: Profile ── --}}
      <section class="settings-panel is-active" id="panel-profile" role="tabpanel">
        <div class="settings-grid">
          <article class="s-card">
            <div class="s-card-head">
              <div>
                <h2 class="s-card-title"><i data-lucide="user-cog"></i><span>تعديل بيانات الحساب</span></h2>
                <p class="s-card-desc">حدّث الاسم الكامل ورقم الهاتف المرتبط بحسابك.</p>
              </div>
            </div>
            <form id="profile-form" class="form-grid">
              <div class="form-group">
                <label for="profile-username">اسم المستخدم</label>
                <input id="profile-username" type="text" class="mono" disabled value="—">
              </div>
              <div class="form-group">
                <label for="profile-full-name">الاسم الكامل</label>
                <input id="profile-full-name" type="text" required maxlength="150" placeholder="أدخل الاسم الكامل">
              </div>
              <div class="form-group">
                <label for="profile-phone">رقم الهاتف</label>
                <input id="profile-phone" type="tel" maxlength="30" placeholder="01000000000" dir="ltr" style="text-align:right">
              </div>
              <div id="profile-feedback"></div>
              <div class="btn-row">
                <button id="btn-save-profile" class="s-btn s-btn--primary" type="submit">
                  <i data-lucide="save"></i>
                  <span>حفظ التغييرات</span>
                </button>
              </div>
            </form>
          </article>

          <article class="s-card">
            <div class="s-card-head">
              <div>
                <h2 class="s-card-title"><i data-lucide="badge-info"></i><span>ملخص الحساب</span></h2>
                <p class="s-card-desc">الصلاحية والجهة المرتبطة بحسابك الحالي.</p>
              </div>
            </div>
            <div class="info-list">
              <div class="info-item">
                <span class="info-label">الدور</span>
                <span class="info-value" id="info-role">—</span>
              </div>
              <div class="info-item">
                <span class="info-label">الحالة</span>
                <span class="info-value" id="info-status">—</span>
              </div>
              <div class="info-item" id="info-company-wrap">
                <span class="info-label">الشركة</span>
                <span class="info-value" id="info-company">—</span>
              </div>
              <div class="info-item" id="info-station-wrap">
                <span class="info-label">المحطة</span>
                <span class="info-value" id="info-station">—</span>
              </div>
              <div class="info-item" style="grid-column:1 / -1">
                <span class="info-label">آخر تغيير لكلمة المرور</span>
                <span class="info-value" id="info-pw-changed">—</span>
              </div>
            </div>
          </article>
        </div>
      </section>

      {{-- ── Tab 2: Security & 2FA ── --}}
      <section class="settings-panel" id="panel-security" role="tabpanel">
        <div class="settings-grid">
          <article class="s-card">
            <div class="s-card-head">
              <div>
                <h2 class="s-card-title"><i data-lucide="key-round"></i><span>تغيير كلمة المرور</span></h2>
                <p class="s-card-desc">اختر كلمة مرور قوية مكونة من 8 أحرف على الأقل.</p>
              </div>
            </div>
            <form id="password-form" class="form-grid">
              <div class="form-group">
                <label for="pw-current">كلمة المرور الحالية</label>
                <input id="pw-current" type="password" required autocomplete="current-password">
              </div>
              <div class="form-group">
                <label for="pw-new">كلمة المرور الجديدة</label>
                <input id="pw-new" type="password" required minlength="8" autocomplete="new-password">
              </div>
              <div class="form-group">
                <label for="pw-confirm">تأكيد كلمة المرور الجديدة</label>
                <input id="pw-confirm" type="password" required minlength="8" autocomplete="new-password">
              </div>
              <div class="alert-box alert-box--amber">
                <i data-lucide="alert-triangle"></i>
                <span>عند تغيير كلمة المرور سيتم إلغاء جميع جلسات الدخول القديمة وستحتاج لتسجيل الدخول مجددًا.</span>
              </div>
              <div id="password-feedback"></div>
              <div class="btn-row">
                <button id="btn-change-password" class="s-btn s-btn--dark" type="submit">
                  <i data-lucide="lock"></i>
                  <span>تحديث كلمة المرور</span>
                </button>
              </div>
            </form>
          </article>

          <article class="s-card">
            <div class="s-card-head">
              <div>
                <h2 class="s-card-title"><i data-lucide="smartphone"></i><span>المصادقة الثنائية (2FA)</span></h2>
                <p class="s-card-desc">طبقة حماية إضافية باستخدام تطبيق مصادقة مثل Google Authenticator.</p>
              </div>
              <span id="mfa-status-badge" class="status-badge status-badge--off">غير مفعّلة</span>
            </div>

            <div class="form-grid">
              <div id="mfa-setup-area" hidden>
                <div class="mfa-secret-box">
                  <span class="info-label">المفتاح السري (أدخله في تطبيق المصادقة)</span>
                  <div class="mfa-secret-row">
                    <div id="mfa-secret-value" class="mfa-code">—</div>
                    <button id="btn-copy-secret" class="s-btn s-btn--muted" type="button">
                      <i data-lucide="copy"></i>
                      <span>نسخ</span>
                    </button>
                  </div>
                  <span class="form-hint">أو استخدم الرابط المباشر:</span>
                  <div class="mfa-secret-row">
                    <div id="mfa-uri-value" class="mfa-code" style="font-size:11px;letter-spacing:0">—</div>
                    <button id="btn-copy-uri" class="s-btn s-btn--muted" type="button">
                      <i data-lucide="link"></i>
                      <span>نسخ الرابط</span>
                    </button>
                  </div>
                </div>
              </div>

              <div class="btn-row" id="mfa-init-row">
                <button id="btn-mfa-setup" class="s-btn s-btn--primary" type="button">
                  <i data-lucide="qr-code"></i>
                  <span>إعداد المصادقة الثنائية</span>
                </button>
              </div>

              <form id="mfa-verify-form" class="form-grid" hidden>
                <div class="form-group">
                  <label for="mfa-code-input">رمز التحقق (6 أرقام)</label>
                  <input id="mfa-code-input" type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" placeholder="123456" class="mono" style="text-align:center;letter-spacing:.25em;font-size:16px;font-weight:800" required>
                </div>
                <div class="btn-row">
                  <button id="btn-mfa-submit" class="s-btn s-btn--primary" type="submit">تفعيل المصادقة</button>
                </div>
              </form>

              <div id="mfa-feedback"></div>
            </div>
          </article>
        </div>
      </section>

      {{-- ── Tab 3: Sessions & Notifications ── --}}
      <section class="settings-panel" id="panel-sessions" role="tabpanel">
        <article class="s-card">
          <div class="s-card-head">
            <div>
              <h2 class="s-card-title"><i data-lucide="shield-alert"></i><span>الجلسات النشطة والإشعارات</span></h2>
              <p class="s-card-desc">إدارة رموز الدخول النشطة وتنظيف الإشعارات المقروءة.</p>
            </div>
          </div>

          <div class="form-grid">
            <div class="action-item">
              <div class="action-item-text">
                <h3>تعليم جميع الإشعارات كمقروءة</h3>
                <p>سيتم تحديث حالة كل الإشعارات غير المقروءة لحسابك.</p>
              </div>
              <button id="btn-read-all-notif" class="s-btn s-btn--muted" type="button">
                <i data-lucide="check-check"></i>
                <span>تعليم الكل</span>
              </button>
            </div>

            <div class="action-item">
              <div class="action-item-text">
                <h3>حذف الإشعارات المقروءة</h3>
                <p>إزالة الإشعارات التي سبق الاطلاع عليها لتخفيف قائمة الإشعارات.</p>
              </div>
              <button id="btn-delete-read-notif" class="s-btn s-btn--muted" type="button">
                <i data-lucide="trash-2"></i>
                <span>حذف المقروءة</span>
              </button>
            </div>

            <div class="action-item" style="border-color:#fecaca;background:#fef2f2">
              <div class="action-item-text">
                <h3 style="color:#991b1b">تسجيل الخروج من جميع الأجهزة</h3>
                <p style="color:#b91c1c">سيتم إلغاء كل رموز الدخول النشطة لحسابك على الويب والتطبيق.</p>
              </div>
              <button id="btn-revoke-tokens" class="s-btn s-btn--danger" type="button">
                <i data-lucide="log-out"></i>
                <span>إلغاء جميع الجلسات</span>
              </button>
            </div>
          </div>
        </article>
      </section>

      @if($currentUser?->hasRole('super_admin'))
      {{-- ── Tab 4: Barcode Printing ── --}}
      <section class="settings-panel" id="panel-barcode" role="tabpanel">
        <article class="s-card">
          <div class="s-card-head">
            <div>
              <h2 class="s-card-title"><i data-lucide="qr-code"></i><span>طباعة الباركود</span></h2>
              <p class="s-card-desc">اختر مقاس استيكر طباعة رمز QR للمركبات.</p>
            </div>
          </div>

          <form id="barcode-form" class="form-grid">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
              <label style="display:flex;align-items:center;gap:12px;padding:14px 16px;border:1.5px solid #e5e7eb;border-radius:12px;background:#fff;cursor:pointer;transition:border-color .15s,background .15s" class="barcode-option" data-size="38x50">
                <input type="radio" name="barcode_size" value="38x50" style="width:18px;height:18px;accent-color:#0047AB;flex-shrink:0">
                <div>
                  <div style="font-size:15px;font-weight:900;color:#111827;direction:ltr;text-align:right">38 × 50 mm</div>
                  <div style="font-size:12px;color:#6b7280;margin-top:2px">عرض 38 مم × ارتفاع 50 مم</div>
                </div>
              </label>

              <label style="display:flex;align-items:center;gap:12px;padding:14px 16px;border:1.5px solid #e5e7eb;border-radius:12px;background:#fff;cursor:pointer;transition:border-color .15s,background .15s" class="barcode-option" data-size="40x58">
                <input type="radio" name="barcode_size" value="40x58" style="width:18px;height:18px;accent-color:#0047AB;flex-shrink:0">
                <div>
                  <div style="font-size:15px;font-weight:900;color:#111827;direction:ltr;text-align:right">40 × 58 mm</div>
                  <div style="font-size:12px;color:#6b7280;margin-top:2px">عرض 40 مم × ارتفاع 58 مم</div>
                </div>
              </label>
            </div>

            <div id="barcode-preview-wrap" style="padding:14px;border:1px dashed #d1d5db;border-radius:12px;background:#f9fafb;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
              <div>
                <div style="font-size:13px;font-weight:800;color:#111827">معاينة مقاس الاستيكر المحدد</div>
                <div id="barcode-preview-dims" style="font-size:12px;color:#6b7280;margin-top:4px;direction:ltr;text-align:right">38 × 50 mm · QR 30×30 mm</div>
              </div>
              <div id="barcode-preview-box" style="width:76px;height:100px;background:#fff;border:1.5px solid #111827;border-radius:6px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;padding:4px">
                <div style="font-size:6px;font-weight:900;letter-spacing:.08em;direction:ltr">PETROFLEET</div>
                <div id="barcode-preview-qr" style="width:52px;height:52px;border:2px solid #111827;border-radius:2px;background:repeating-conic-gradient(#111827 0% 25%,#fff 0% 50%) 50%/10px 10px"></div>
                <div style="font-size:7px;font-weight:900;color:#111827;line-height:1.1">أ ب ج 123</div>
                <div style="font-size:6px;font-weight:700;color:#374151;line-height:1.1">اسم الشركة</div>
              </div>
            </div>

            <div class="btn-row">
              <button id="btn-save-barcode" class="s-btn s-btn--primary" type="submit">
                <i data-lucide="save"></i>
                <span>حفظ المقاس</span>
              </button>
            </div>
            <div id="barcode-feedback"></div>
          </form>
        </article>
      </section>
      @endif
    </main>
  </div>
</div>

<div id="toast" class="toast" role="alert" aria-live="polite"></div>

<script>
const API = '/api/v1';
const token = localStorage.getItem('petrofleet_token');
if (!token) window.location.replace('/login');

const ROLE_LABELS = {
  super_admin: 'مدير النظام',
  company_admin: 'مسؤول شركة',
  station_admin: 'مدير محطة',
  attendant: 'عامل محطة',
  worker: 'عامل محطة',
};

let currentUser = null;

function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[c]);
}

function showToast(msg, ok = true) {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className = 'toast show ' + (ok ? 'toast-success' : 'toast-error');
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => el.className = 'toast', 3500);
}

function setFeedback(id, msg, type = 'green') {
  const el = document.getElementById(id);
  if (!el) return;
  if (!msg) { el.innerHTML = ''; return; }
  el.innerHTML = `<div class="alert-box alert-box--${type}"><span>${esc(msg)}</span></div>`;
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
  if (res.status === 401 && !path.includes('mfa') && !path.includes('change-password')) {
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

// ── Tabs ──
document.querySelectorAll('.settings-tab').forEach(btn => {
  btn.addEventListener('click', () => {
    const tab = btn.dataset.tab;
    document.querySelectorAll('.settings-tab').forEach(b => {
      const active = b.dataset.tab === tab;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('.settings-panel').forEach(p => {
      p.classList.toggle('is-active', p.id === 'panel-' + tab);
    });
  });
});

// ── Load Profile ──
function renderMfaState(enabled) {
  const badge = document.getElementById('mfa-status-badge');
  const setupArea = document.getElementById('mfa-setup-area');
  const initRow = document.getElementById('mfa-init-row');
  const verifyForm = document.getElementById('mfa-verify-form');
  const submitBtn = document.getElementById('btn-mfa-submit');

  if (enabled) {
    badge.textContent = 'مفعّلة';
    badge.className = 'status-badge status-badge--on';
    setupArea.hidden = true;
    initRow.hidden = true;
    verifyForm.hidden = false;
    submitBtn.textContent = 'تعطيل المصادقة الثنائية';
    submitBtn.className = 's-btn s-btn--danger';
    verifyForm.dataset.mode = 'disable';
  } else {
    badge.textContent = 'غير مفعّلة';
    badge.className = 'status-badge status-badge--off';
    initRow.hidden = false;
    verifyForm.dataset.mode = 'enable';
    submitBtn.textContent = 'تفعيل المصادقة';
    submitBtn.className = 's-btn s-btn--primary';
    if (setupArea.hidden) {
      verifyForm.hidden = true;
    }
  }
}

async function loadProfile() {
  try {
    const res = await apiFetch('/auth/me');
    const u = res.user || {};
    currentUser = u;

    document.getElementById('profile-username').value = u.username || '';
    document.getElementById('profile-full-name').value = u.full_name || '';
    document.getElementById('profile-phone').value = u.phone || '';

    document.getElementById('info-role').textContent = ROLE_LABELS[u.role] || u.role || '—';
    document.getElementById('info-status').textContent = u.status === 'active' ? 'نشط' : (u.status || '—');
    document.getElementById('info-company').textContent = u.company_name || '—';
    document.getElementById('info-station').textContent = u.station_name || '—';
    document.getElementById('info-pw-changed').textContent = u.password_changed_at
      ? new Date(u.password_changed_at).toLocaleString('ar-EG')
      : 'لم يُسجّل تغيير بعد';

    renderMfaState(Boolean(u.mfa_enabled));
  } catch (e) {
    showToast(e.message, false);
  }
}

// ── Save Profile ──
document.getElementById('profile-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btn-save-profile');
  btn.disabled = true;
  setFeedback('profile-feedback', '');
  try {
    const res = await apiFetch('/auth/profile', {
      method: 'PATCH',
      body: JSON.stringify({
        full_name: document.getElementById('profile-full-name').value.trim(),
        phone: document.getElementById('profile-phone').value.trim(),
      }),
    });
    setFeedback('profile-feedback', res.message || 'تم الحفظ بنجاح', 'green');
    showToast(res.message || 'تم الحفظ بنجاح', true);
    if (res.user) {
      const saved = JSON.parse(localStorage.getItem('petrofleet_user') || '{}');
      localStorage.setItem('petrofleet_user', JSON.stringify({ ...saved, full_name: res.user.full_name }));
    }
  } catch (err) {
    setFeedback('profile-feedback', err.message, 'red');
    showToast(err.message, false);
  } finally {
    btn.disabled = false;
  }
});

// ── Change Password ──
document.getElementById('password-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btn-change-password');
  const current_password = document.getElementById('pw-current').value;
  const password = document.getElementById('pw-new').value;
  const password_confirmation = document.getElementById('pw-confirm').value;

  if (password !== password_confirmation) {
    setFeedback('password-feedback', 'كلمتا المرور غير متطابقتين', 'red');
    return;
  }

  btn.disabled = true;
  setFeedback('password-feedback', '');
  try {
    const res = await apiFetch('/auth/change-password', {
      method: 'POST',
      body: JSON.stringify({ current_password, password, password_confirmation }),
    });
    showToast(res.message || 'تم تغيير كلمة المرور', true);
    setFeedback('password-feedback', res.message + ' — جاري تحويلك لصفحة الدخول...', 'green');
    localStorage.removeItem('petrofleet_token');
    setTimeout(() => window.location.replace('/login'), 1500);
  } catch (err) {
    setFeedback('password-feedback', err.message, 'red');
    showToast(err.message, false);
  } finally {
    btn.disabled = false;
  }
});

// ── MFA Setup / Enable / Disable ──
document.getElementById('btn-mfa-setup').addEventListener('click', async () => {
  const btn = document.getElementById('btn-mfa-setup');
  btn.disabled = true;
  setFeedback('mfa-feedback', '');
  try {
    const res = await apiFetch('/auth/mfa/setup');
    const data = res.data || {};
    document.getElementById('mfa-secret-value').textContent = data.secret || '—';
    document.getElementById('mfa-uri-value').textContent = data.otpauth_uri || '—';
    document.getElementById('mfa-setup-area').hidden = false;
    document.getElementById('mfa-verify-form').hidden = false;
    document.getElementById('mfa-verify-form').dataset.mode = 'enable';
    renderMfaState(Boolean(data.enabled));
    document.getElementById('mfa-verify-form').hidden = false;
  } catch (err) {
    setFeedback('mfa-feedback', err.message, 'red');
    showToast(err.message, false);
  } finally {
    btn.disabled = false;
  }
});

document.getElementById('btn-copy-secret').addEventListener('click', async () => {
  const val = document.getElementById('mfa-secret-value').textContent;
  await navigator.clipboard.writeText(val).catch(() => {});
  showToast('تم نسخ المفتاح السري', true);
});

document.getElementById('btn-copy-uri').addEventListener('click', async () => {
  const val = document.getElementById('mfa-uri-value').textContent;
  await navigator.clipboard.writeText(val).catch(() => {});
  showToast('تم نسخ الرابط', true);
});

document.getElementById('mfa-verify-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.currentTarget;
  const mode = form.dataset.mode || 'enable';
  const code = document.getElementById('mfa-code-input').value.trim();
  const btn = document.getElementById('btn-mfa-submit');

  btn.disabled = true;
  setFeedback('mfa-feedback', '');
  try {
    const res = await apiFetch(mode === 'disable' ? '/auth/mfa/disable' : '/auth/mfa/enable', {
      method: 'POST',
      body: JSON.stringify({ code }),
    });
    document.getElementById('mfa-code-input').value = '';
    const nowEnabled = mode !== 'disable';
    if (!nowEnabled) {
      document.getElementById('mfa-setup-area').hidden = true;
    }
    renderMfaState(nowEnabled);
    setFeedback('mfa-feedback', res.message || 'تم التحديث بنجاح', 'green');
    showToast(res.message || 'تم التحديث بنجاح', true);
  } catch (err) {
    setFeedback('mfa-feedback', err.message, 'red');
    showToast(err.message, false);
  } finally {
    btn.disabled = false;
  }
});

// ── Notifications & Sessions ──
document.getElementById('btn-read-all-notif').addEventListener('click', async () => {
  try {
    const res = await apiFetch('/notifications/read-all', { method: 'POST' });
    showToast(res.message || 'تم تعليم الكل كمقروء', true);
  } catch (err) {
    showToast(err.message, false);
  }
});

document.getElementById('btn-delete-read-notif').addEventListener('click', async () => {
  if (!confirm('هل تريد حذف جميع الإشعارات المقروءة؟')) return;
  try {
    const res = await apiFetch('/notifications', { method: 'DELETE' });
    showToast(res.message || 'تم حذف الإشعارات المقروءة', true);
  } catch (err) {
    showToast(err.message, false);
  }
});

document.getElementById('btn-revoke-tokens').addEventListener('click', async () => {
  if (!confirm('سيتم إلغاء جميع جلسات الدخول النشطة وإعادتك لصفحة الدخول. متابعة؟')) return;
  try {
    await apiFetch('/auth/revoke-tokens', { method: 'POST' });
    localStorage.removeItem('petrofleet_token');
    showToast('تم إلغاء جميع الجلسات', true);
    setTimeout(() => window.location.replace('/login'), 800);
  } catch (err) {
    showToast(err.message, false);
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

// ── Barcode Print Size ──
(function initBarcodeSettings() {
  const form = document.getElementById('barcode-form');
  if (!form) return;
  const STORAGE_KEY = 'petrofleet_barcode_size';
  const saved = localStorage.getItem(STORAGE_KEY) === '40x58' ? '40x58' : '38x50';

  function syncStyles(selected) {
    document.querySelectorAll('.barcode-option').forEach(opt => {
      const active = opt.dataset.size === selected;
      opt.style.borderColor = active ? '#0047AB' : '#e5e7eb';
      opt.style.background = active ? '#eff6ff' : '#fff';
      const radio = opt.querySelector('input[type="radio"]');
      if (radio) radio.checked = active;
    });
    const dims = document.getElementById('barcode-preview-dims');
    const box = document.getElementById('barcode-preview-box');
    const qr = document.getElementById('barcode-preview-qr');
    if (dims && box && qr) {
      if (selected === '40x58') {
        dims.textContent = '40 × 58 mm · QR 34×34 mm · Margin 0';
        box.style.width = '80px';
        box.style.height = '116px';
        qr.style.width = '60px';
        qr.style.height = '60px';
      } else {
        dims.textContent = '38 × 50 mm · QR 30×30 mm · Margin 0';
        box.style.width = '76px';
        box.style.height = '100px';
        qr.style.width = '52px';
        qr.style.height = '52px';
      }
    }
  }

  syncStyles(saved);

  form.querySelectorAll('input[name="barcode_size"]').forEach(radio => {
    radio.addEventListener('change', () => syncStyles(radio.value));
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const chosen = form.querySelector('input[name="barcode_size"]:checked')?.value === '40x58' ? '40x58' : '38x50';
    localStorage.setItem(STORAGE_KEY, chosen);
    const label = chosen === '40x58' ? '40 × 58 مم' : '38 × 50 مم';
    setFeedback('barcode-feedback', `تم حفظ مقاس طباعة الباركود (${label}) بنجاح`, 'green');
    showToast(`تم حفظ المقاس: ${label}`, true);
  });
})();

if (window.lucide) lucide.createIcons();
loadProfile();
</script>
</body>
</html>
