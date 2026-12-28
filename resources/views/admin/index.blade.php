<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>لوحة مؤشرات الإدارة | PETROFLEET</title>
  @vite(['resources/css/app.css', 'resources/js/admin-dashboard.js'])
  <link rel="stylesheet" href="/style.css">
</head>
<body class="min-h-screen bg-neutral-50 text-neutral-900">
  <div class="admin-shell">
    @php
      $sidebarLinks = [
        ['لوحة المؤشرات', '/admin', 'fa-chart-pie'],
        ['الشركات', '/admin/companies', 'fa-building'],
        ['المحطات والأجهزة', '/admin/stations', 'fa-gas-pump'],
        ['المستخدمون', '/admin/users', 'fa-users'],
        ['العمال', '/admin/workers', 'fa-user-gear'],
        ['الشيفتات', '/admin/shifts', 'fa-clock'],
        ['المركبات', '/admin/vehicles', 'fa-car'],
        ['السائقون', '/admin/drivers', 'fa-id-card'],
        ['الوقود والأسعار', '/admin/fuel-types', 'fa-droplet'],
        ['سجل التفويلات', '/admin/transactions', 'fa-receipt'],
        ['سجل التدقيق', '/admin/audit-logs', 'fa-clipboard-list'],
        ['الإعدادات', '/settings', 'fa-gear'],
      ];
    @endphp
    <aside id="admin-sidebar" class="admin-sidebar offcanvas-md offcanvas-start" tabindex="-1" aria-labelledby="admin-sidebar-title">
      <div class="offcanvas-header admin-sidebar-header">
        <a href="/admin" class="admin-sidebar-brand">
          <span class="admin-sidebar-brand-mark"><i class="fa-solid fa-gas-pump" aria-hidden="true"></i></span>
          <span>
            <span class="block">PETROFLEET</span>
            <span id="admin-sidebar-title" class="admin-sidebar-brand-caption">إدارة النظام</span>
          </span>
        </a>
        <button class="btn-close d-md-none" type="button" data-sidebar-close aria-label="إغلاق القائمة"></button>
      </div>
      <p class="admin-sidebar-section-title">الإدارة</p>
      <nav class="admin-sidebar-nav" aria-label="أقسام الإدارة">
        @foreach($sidebarLinks as [$label, $href, $icon])
          <a href="{{ $href }}" class="admin-sidebar-link{{ request()->is(ltrim($href, '/')) ? ' is-active' : '' }}" @if(request()->is(ltrim($href, '/'))) aria-current="page" @endif>
            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
            <span>{{ $label }}</span>
          </a>
        @endforeach
      </nav>
      <div class="admin-sidebar-footer">
        <form id="admin-logout-form" method="POST" action="/logout">@csrf
          <button class="admin-sidebar-logout" type="submit">
            <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
            <span>تسجيل الخروج</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="admin-main-column">
      <header class="admin-dashboard-header">
        <div class="admin-dashboard-header-inner">
          <div class="admin-dashboard-title">
            <button class="btn btn-outline-secondary d-md-none sidebar-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="فتح القائمة">
              <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <span class="admin-dashboard-topbar-title">لوحة مؤشرات الإدارة</span>
          </div>
          <div class="admin-dashboard-header-actions">
            @include('partials.notifications-bell')
          </div>
        </div>
      </header>

  <main class="admin-dashboard mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
    <section class="dashboard-intro">
      <div>
        <h1 class="text-xl font-black text-neutral-900">لوحة مؤشرات الإدارة</h1>
        <p class="mt-1 text-sm text-neutral-600">ملخص الشركات والأسطول والتشغيل والتمويل من بيانات النظام.</p>
        <p id="dashboard-last-updated" class="dashboard-last-updated" aria-live="polite"></p>
      </div>
      <div class="dashboard-export-actions">
        <button id="dashboard-export-excel" class="dashboard-export-button" type="button" disabled title="تنزيل ملف CSV متوافق مع Excel">
          <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
          <span>Excel</span>
        </button>
        <button id="dashboard-export-pdf" class="dashboard-export-button" type="button" title="طباعة أو حفظ كملف PDF">
          <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
          <span>PDF</span>
        </button>
        <button id="dashboard-refresh" class="dashboard-refresh" type="button">
          <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
          <span>تحديث البيانات</span>
        </button>
      </div>
    </section>

    <div id="dashboard-error" class="dashboard-error" role="alert" hidden></div>

    <section class="dashboard-kpis" aria-label="الإجماليات">
      <article class="kpi-card">
        <span class="kpi-label">إجمالي المبيعات</span>
        <strong class="kpi-value" data-kpi="total-sales">—</strong>
        <span class="kpi-note">جميع المعاملات المكتملة</span>
      </article>
      <article class="kpi-card">
        <span class="kpi-label">إجمالي اللترات</span>
        <strong class="kpi-value" data-kpi="total-liters">—</strong>
        <span class="kpi-note">جميع المعاملات المكتملة</span>
      </article>
      <article class="kpi-card">
        <span class="kpi-label">المعاملات المكتملة</span>
        <strong class="kpi-value" data-kpi="total-transactions">—</strong>
        <span class="kpi-note">إجمالي سجل التموين</span>
      </article>
      <article class="kpi-card kpi-card--accent">
        <span class="kpi-label">الشركات المسجلة</span>
        <strong class="kpi-value" data-kpi="total-companies">—</strong>
        <span class="kpi-note">تشمل الشركات المؤرشفة</span>
      </article>
    </section>

    <section class="today-panel" aria-labelledby="today-title">
      <h2 id="today-title">ملخص اليوم</h2>
      <dl class="today-grid">
        <div><dt>المعاملات</dt><dd data-kpi="today-transactions">—</dd></div>
        <div><dt>اللترات</dt><dd data-kpi="today-liters">—</dd></div>
        <div><dt>المبيعات</dt><dd data-kpi="today-sales">—</dd></div>
        <div><dt>المعاملات المعلّمة</dt><dd data-kpi="today-flagged">—</dd></div>
      </dl>
    </section>

    <section class="charts-grid" aria-label="الرسوم البيانية">
      <article class="chart-card" aria-labelledby="resource-counts-title">
        <header class="chart-heading">
          <h2 id="resource-counts-title">حجم موارد النظام</h2>
        </header>
        <div id="resource-counts-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>

      <article class="chart-card" aria-labelledby="company-status-title">
        <header class="chart-heading">
          <h2 id="company-status-title">حالة الشركات</h2>
          <a href="/admin/companies" class="chart-link">إدارة الشركات</a>
        </header>
        <div class="donut-layout">
          <div id="company-status-chart" class="donut-chart" role="img" aria-label="حالة الشركات"></div>
          <ul id="company-status-legend" class="chart-legend"></ul>
        </div>
      </article>

      <article class="chart-card" aria-labelledby="operational-status-title">
        <header class="chart-heading">
          <h2 id="operational-status-title">الحالة التشغيلية</h2>
        </header>
        <div id="operational-status-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>

      <article class="chart-card" aria-labelledby="station-sales-title">
        <header class="chart-heading">
          <h2 id="station-sales-title">المبيعات حسب المحطة</h2>
          <a href="/admin/stations" class="chart-link">إدارة المحطات</a>
        </header>
        <p class="chart-caption">إجمالي المبيعات المسجلة حسب المحطة.</p>
        <div id="station-sales-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>

      <article class="chart-card" aria-labelledby="company-sales-title">
        <header class="chart-heading">
          <h2 id="company-sales-title">المبيعات حسب الشركة</h2>
          <a href="/admin/companies" class="chart-link">إدارة الشركات</a>
        </header>
        <p class="chart-caption">إجمالي المبيعات المسجلة حسب الشركة.</p>
        <div id="company-sales-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>

      <article class="chart-card" aria-labelledby="fuel-prices-title">
        <header class="chart-heading">
          <h2 id="fuel-prices-title">سعر اللتر حسب نوع الوقود</h2>
          <a href="/admin/fuel-types" class="chart-link">إدارة الأسعار</a>
        </header>
        <div id="fuel-prices-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>

      <article class="chart-card" aria-labelledby="staff-status-title">
        <header class="chart-heading">
          <h2 id="staff-status-title">العاملون حسب الدور والحالة</h2>
          <a href="/admin/workers" class="chart-link">إدارة العاملين</a>
        </header>
        <div id="staff-status-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>

      <article class="chart-card" aria-labelledby="audit-summary-title">
        <header class="chart-heading">
          <h2 id="audit-summary-title">سجل التدقيق (آخر 50 سجلًا)</h2>
          <a href="/admin/audit-logs" class="chart-link">عرض السجل</a>
        </header>
        <div id="audit-summary-chart" class="chart-body" aria-live="polite">جاري تحميل البيانات...</div>
      </article>
    </section>

  </main>
    </div>
  </div>
</body>
</html>
