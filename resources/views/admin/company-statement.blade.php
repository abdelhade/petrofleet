<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>كشف الحساب | PETROFLEET</title>
  @vite(['resources/css/app.css', 'resources/css/admin-crud.css'])
  @vite(['resources/js/app.js'])
  <link rel="stylesheet" href="/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    body{margin:0;background:#f9fafb;font-family:Arial,"Segoe UI",sans-serif;color:#111827}
    .shell{display:grid;grid-template-columns:240px minmax(0,1fr);min-height:100vh}
    .sidebar{position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column;padding:18px 12px;background:#fff;border-left:1px solid #e5e7eb}
    .sidebar-brand{display:flex;align-items:center;gap:10px;padding:4px 8px;color:#111827;text-decoration:none;font-size:14px;font-weight:900}
    .sidebar-brand-mark{width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#111827;color:#fff}
    .sidebar-caption{margin:22px 10px 8px;color:#6b7280;font-size:10px;font-weight:700;text-transform:uppercase}
    .sidebar-nav{display:grid;gap:4px}
    .sidebar-link{display:flex;align-items:center;gap:10px;padding:10px;border-radius:10px;color:#374151;text-decoration:none;font-size:12px;font-weight:700;white-space:nowrap;transition:background .15s,color .15s}
    .sidebar-link:hover{background:#f3f4f6;color:#111827}
    .sidebar-link.is-active{background:#eff6ff;color:#0047AB}
    .sidebar-footer{margin-top:auto;padding-top:12px;border-top:1px solid #e5e7eb}

    main{max-width:1300px;margin:0 auto;padding:24px}
    .topbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:20px;flex-wrap:wrap}
    .topbar h1{margin:0;font-size:18px;font-weight:900;color:#111827}
    .breadcrumb{font-size:12px;color:#6b7280;display:flex;align-items:center;gap:6px;margin-bottom:4px}
    .breadcrumb a{color:#0047AB;text-decoration:none}

    .filters-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px;margin-bottom:20px}
    .filters-row{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}
    .filter-group{display:flex;flex-direction:column;gap:4px;min-width:140px}
    .filter-group label{font-size:11px;font-weight:700;color:#6b7280}
    .filter-group select,.filter-group input{border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;font-size:12px;color:#111827;background:#fff;outline:none}
    .filter-group select:focus,.filter-group input:focus{border-color:#0047AB}
    .btn{border:0;border-radius:9px;padding:9px 14px;font-weight:700;font-size:12px;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
    .btn-primary{background:#0047AB;color:#fff}
    .btn-primary:hover{background:#003d99}
    .btn-muted{background:#f3f4f6;color:#111827}
    .btn-muted:hover{background:#e5e7eb}
    .btn-print{background:#111827;color:#fff}
    .btn-print:hover{background:#374151}

    .summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:20px}
    .kpi{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px}
    .kpi-label{font-size:11px;font-weight:700;color:#6b7280;margin-bottom:6px}
    .kpi-value{font-size:20px;font-weight:900;color:#111827}
    .kpi-value.green{color:#059669}
    .kpi-value.red{color:#dc2626}
    .kpi-value.blue{color:#0047AB}
    .kpi-value.amber{color:#d97706}

    .table-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden}
    .table-header{padding:14px 16px;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;gap:10px}
    .table-header h2{margin:0;font-size:14px;font-weight:900;color:#111827}
    .table-wrap{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:12px}
    th{background:#111827;color:#fff;text-align:right;padding:10px 12px;white-space:nowrap}
    td{border-bottom:1px solid #f3f4f6;padding:10px 12px;vertical-align:middle}
    tr:last-child td{border-bottom:none}
    tr:hover td{background:#f9fafb}
    .badge{display:inline-block;border-radius:999px;padding:3px 9px;font-size:11px;font-weight:700}
    .badge-green{background:#dcfce7;color:#15803d}
    .badge-red{background:#fee2e2;color:#b91c1c}
    .badge-blue{background:#dbeafe;color:#1d4ed8}
    .badge-gray{background:#f3f4f6;color:#374151}
    .badge-amber{background:#fef3c7;color:#b45309}
    .empty{text-align:center;padding:40px 16px;color:#6b7280;font-size:13px}
    .pagination{display:flex;align-items:center;justify-content:center;gap:8px;padding:14px;border-top:1px solid #e5e7eb}
    .page-btn{border:1px solid #e5e7eb;background:#fff;border-radius:8px;padding:5px 10px;font-size:12px;cursor:pointer;font-weight:700}
    .page-btn:hover{background:#f3f4f6}
    .page-btn.active{background:#0047AB;color:#fff;border-color:#0047AB}
    .page-info{font-size:12px;color:#6b7280}

    @media(max-width:767px){
      .shell{grid-template-columns:1fr}
      .sidebar{display:none}
      .filters-row{flex-direction:column}
      .summary-grid{grid-template-columns:1fr 1fr}
    }

    /* ---- طباعة PDF ---- */
    @media print{
      .sidebar,.filters-card,.btn,.pagination,.topbar .actions{display:none!important}
      body{background:#fff}
      .shell{display:block}
      main{padding:10px;max-width:100%}
      .topbar{margin-bottom:10px}
      .table-card{border:none}
      th{background:#111827!important;color:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
      .summary-grid{grid-template-columns:repeat(5,1fr);margin-bottom:10px}
      .kpi{border:1px solid #e5e7eb;padding:10px}
      table{font-size:11px}
      td,th{padding:7px 10px}
      .print-header{display:block!important}
    }
    .print-header{display:none;margin-bottom:16px;border-bottom:2px solid #111827;padding-bottom:10px}
    .print-header h2{margin:0 0 4px;font-size:16px}
    .print-header p{margin:0;font-size:12px;color:#6b7280}
  </style>
</head>
<body>
<div class="shell">

  {{-- Sidebar --}}
  <nav class="sidebar" aria-label="القائمة الجانبية">
    <a href="/" class="sidebar-brand">
      <div class="sidebar-brand-mark"><i data-lucide="fuel" style="width:16px;height:16px"></i></div>
      <div>
        <span style="display:block;font-size:13px">PETROFLEET</span>
        <span style="display:block;font-size:10px;color:#0047AB;font-weight:700">إدارة الأسطول</span>
      </div>
    </a>

    <div class="sidebar-caption">القائمة</div>
    <div class="sidebar-nav" id="sidebar-nav">
      {{-- تُبنى ديناميكياً بالـ JS --}}
    </div>

    <div class="sidebar-footer">
      <form method="POST" action="/logout">
        @csrf
        <button type="submit" class="sidebar-link" style="width:100%;background:none;border:0;cursor:pointer;text-align:right">
          <i data-lucide="log-out" style="width:16px;height:16px"></i>
          تسجيل الخروج
        </button>
      </form>
    </div>
  </nav>

  {{-- Main --}}
  <main>

    {{-- Print Header (hidden on screen, visible in print) --}}
    <div class="print-header" id="print-header">
      <h2>كشف حساب — <span id="ph-company"></span></h2>
      <p id="ph-period"></p>
    </div>

    <div class="topbar">
      <div>
        <div class="breadcrumb">
          <a href="/admin/companies">الشركات</a>
          <span>/</span>
          <span id="bc-company">...</span>
          <span>/</span>
          <span>كشف الحساب</span>
        </div>
        <h1>كشف الحساب</h1>
      </div>
      <div class="actions" style="display:flex;gap:8px">
        <button class="btn btn-print" onclick="printStatement()" id="btn-print" disabled>
          <i data-lucide="printer" style="width:14px;height:14px"></i>
          طباعة / PDF
        </button>
      </div>
    </div>

    {{-- Filters --}}
    <div class="filters-card">
      <div class="filters-row">
        <div class="filter-group">
          <label for="f-from">من تاريخ</label>
          <input type="date" id="f-from">
        </div>
        <div class="filter-group">
          <label for="f-to">إلى تاريخ</label>
          <input type="date" id="f-to">
        </div>
        <div class="filter-group">
          <label for="f-type">نوع القيد</label>
          <select id="f-type">
            <option value="all">الكل</option>
            <option value="credit">إيداعات</option>
            <option value="debit">خصميات</option>
          </select>
        </div>
        <div class="filter-group">
          <label for="f-fuel">نوع الوقود</label>
          <select id="f-fuel">
            <option value="">كل الأنواع</option>
          </select>
        </div>
        <div class="filter-group">
          <label for="f-per-page">عدد الصفوف</label>
          <select id="f-per-page">
            <option value="25">25</option>
            <option value="50" selected>50</option>
            <option value="100">100</option>
            <option value="500">500</option>
          </select>
        </div>
        <button class="btn btn-primary" onclick="load(1)">
          <i data-lucide="search" style="width:14px;height:14px"></i>
          بحث
        </button>
        <button class="btn btn-muted" onclick="resetFilters()">
          <i data-lucide="x" style="width:14px;height:14px"></i>
          إعادة تعيين
        </button>
      </div>
    </div>

    {{-- KPI Summary --}}
    <div class="summary-grid" id="summary-grid" style="display:none">
      <div class="kpi">
        <div class="kpi-label">الرصيد الافتتاحي</div>
        <div class="kpi-value blue" id="kpi-opening">—</div>
      </div>
      <div class="kpi">
        <div class="kpi-label">إجمالي الإيداعات</div>
        <div class="kpi-value green" id="kpi-credits">—</div>
      </div>
      <div class="kpi">
        <div class="kpi-label">إجمالي الخصميات</div>
        <div class="kpi-value red" id="kpi-debits">—</div>
      </div>
      <div class="kpi">
        <div class="kpi-label">صافي الفترة</div>
        <div class="kpi-value" id="kpi-net">—</div>
      </div>
      <div class="kpi">
        <div class="kpi-label">الرصيد الختامي</div>
        <div class="kpi-value blue" id="kpi-closing">—</div>
      </div>
    </div>

    {{-- Table --}}
    <div class="table-card">
      <div class="table-header">
        <h2>حركات الحساب <span id="entry-count" style="font-weight:400;color:#6b7280;font-size:12px"></span></h2>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr id="table-head">
              <th>#</th>
              <th>التاريخ</th>
              <th>النوع</th>
              <th>المصدر</th>
              <th>الوصف</th>
              <th>اللوحة</th>
              <th>الوقود</th>
              <th>اللترات</th>
              <th>المبلغ (ج.م)</th>
              <th>الرصيد بعده</th>
            </tr>
          </thead>
          <tbody id="table-body">
            <tr><td colspan="10" class="empty">اضغط «بحث» لعرض البيانات</td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" id="pagination" style="display:none"></div>
    </div>

  </main>
</div>

<script>
const TOKEN  = localStorage.getItem('petrofleet_token');
const USER   = JSON.parse(localStorage.getItem('petrofleet_user') || '{}');
const API    = '/api/v1';
const ROLE   = USER?.role || '';
const IS_SA  = ROLE === 'super_admin';

// company id — from blade or from URL
const COMPANY_ID = {{ $companyId ?? 'null' }};

let currentPage = 1;
let fuelTypesLoaded = false;

// ------------------------------------------------------------------ //
// Sidebar
// ------------------------------------------------------------------ //
function buildSidebar() {
  const links = IS_SA ? [
    ['/admin', 'الرئيسية', 'layout-dashboard'],
    ['/admin/companies', 'الشركات', 'building-2'],
    ['/admin/stations', 'المحطات وأجهزتها', 'fuel'],
    ['/admin/users', 'المستخدمون', 'users'],
    ['/admin/vehicles', 'المركبات', 'truck'],
  ] : [
    ['/dashboard', 'الرئيسية', 'layout-dashboard'],
    ['/company/vehicles', 'مركباتي', 'truck'],
    ['/company/drivers', 'السائقون', 'users'],
    ['/company/wallet', 'المحفظة', 'wallet'],
    ['/company/statement', 'كشف الحساب', 'file-text'],
    ['/company/transactions', 'المعاملات', 'receipt'],
  ];
  const nav = document.getElementById('sidebar-nav');
  nav.innerHTML = links.map(([href, label, icon]) =>
    `<a href="${href}" class="sidebar-link${location.pathname.startsWith(href) && href !== '/' ? ' is-active' : ''}">
      <i data-lucide="${icon}" style="width:16px;height:16px"></i>${label}
    </a>`
  ).join('');
  if (typeof lucide !== 'undefined') lucide.createIcons();
}

// ------------------------------------------------------------------ //
// API
// ------------------------------------------------------------------ //
async function api(path, options = {}) {
  if (!TOKEN) { location.replace('/login'); return; }
  const res = await fetch(API + path, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Authorization': 'Bearer ' + TOKEN,
      ...(options.headers || {})
    }
  });
  if (res.status === 401) { localStorage.removeItem('petrofleet_token'); location.replace('/login'); }
  const data = await res.json();
  if (!res.ok) throw new Error(data.message || 'خطأ في الخادم');
  return data;
}

// ------------------------------------------------------------------ //
// Format helpers
// ------------------------------------------------------------------ //
function fmt(n) { return Number(n).toLocaleString('ar-EG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function fmtL(n) { return n != null ? Number(n).toLocaleString('ar-EG', { minimumFractionDigits: 1 }) + ' ل' : '—'; }
function esc(v) { return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

// ------------------------------------------------------------------ //
// Load fuel types for filter
// ------------------------------------------------------------------ //
async function loadFuelTypes(fuelTypes) {
  const sel = document.getElementById('f-fuel');
  fuelTypes.forEach(ft => {
    const opt = document.createElement('option');
    opt.value = ft.id;
    opt.textContent = ft.name;
    sel.appendChild(opt);
  });
  fuelTypesLoaded = true;
}

// ------------------------------------------------------------------ //
// Main load
// ------------------------------------------------------------------ //
async function load(page = 1) {
  currentPage = page;
  document.getElementById('table-body').innerHTML =
    '<tr><td colspan="10" class="empty" style="padding:30px">جاري التحميل...</td></tr>';
  document.getElementById('pagination').style.display = 'none';
  document.getElementById('summary-grid').style.display = 'none';

  const from    = document.getElementById('f-from').value;
  const to      = document.getElementById('f-to').value;
  const type    = document.getElementById('f-type').value;
  const fuel    = document.getElementById('f-fuel').value;
  const perPage = document.getElementById('f-per-page').value;

  const params = new URLSearchParams({ type, per_page: perPage, page });
  if (from)   params.set('from', from);
  if (to)     params.set('to', to);
  if (fuel)   params.set('fuel_type_id', fuel);
  if (!IS_SA && !COMPANY_ID) params.set('company_id', '');

  let endpoint;
  if (IS_SA && COMPANY_ID) {
    endpoint = `/super-admin/companies/${COMPANY_ID}/statement?${params}`;
  } else {
    if (COMPANY_ID) params.set('company_id', COMPANY_ID);
    endpoint = `/company/statement?${params}`;
  }

  try {
    const res = await api(endpoint);
    const d = res.data;

    // company info
    const name = d.company?.name || '';
    document.getElementById('bc-company').textContent = name;
    document.getElementById('ph-company').textContent = name;
    document.getElementById('ph-period').textContent =
      (from || 'بداية') + ' ← ' + (to || 'اليوم') +
      ' | الرصيد الحالي: ' + fmt(d.company?.balance) + ' ج.م';

    // Print button
    document.getElementById('btn-print').disabled = false;

    // Fuel types (first load only)
    if (!fuelTypesLoaded && d.fuel_types?.length) {
      loadFuelTypes(d.fuel_types);
    }

    // Summary KPIs
    const s = d.summary;
    document.getElementById('summary-grid').style.display = '';
    document.getElementById('kpi-opening').textContent = fmt(s.opening_balance) + ' ج.م';
    document.getElementById('kpi-credits').textContent = fmt(s.total_credits)   + ' ج.م';
    document.getElementById('kpi-debits').textContent  = fmt(s.total_debits)    + ' ج.م';
    const net = s.net;
    const netEl = document.getElementById('kpi-net');
    netEl.textContent  = (net >= 0 ? '+' : '') + fmt(net) + ' ج.م';
    netEl.className    = 'kpi-value ' + (net >= 0 ? 'green' : 'red');
    document.getElementById('kpi-closing').textContent = fmt(s.closing_balance) + ' ج.م';
    document.getElementById('entry-count').textContent = `(${s.entry_count} قيد)`;

    // Table
    const rows = d.entries;
    if (!rows || rows.length === 0) {
      document.getElementById('table-body').innerHTML =
        '<tr><td colspan="10" class="empty">لا توجد حركات مطابقة للفلاتر المحددة</td></tr>';
      return;
    }
    document.getElementById('table-body').innerHTML = rows.map((r, i) => {
      const badge = r.entry_type === 'credit'
        ? `<span class="badge badge-green">${esc(r.entry_label)}</span>`
        : `<span class="badge badge-red">${esc(r.entry_label)}</span>`;
      const srcBadge = `<span class="badge badge-gray">${esc(r.source_label)}</span>`;
      const amount = r.entry_type === 'credit'
        ? `<span style="color:#059669;font-weight:700">+${fmt(r.amount)}</span>`
        : `<span style="color:#dc2626;font-weight:700">-${fmt(r.amount)}</span>`;
      return `<tr>
        <td style="color:#6b7280">${r.id}</td>
        <td style="white-space:nowrap">${esc(r.created_at || '—')}</td>
        <td>${badge}</td>
        <td>${srcBadge}</td>
        <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(r.description)}">${esc(r.description || '—')}</td>
        <td>${esc(r.plate_number || '—')}</td>
        <td>${esc(r.fuel_type_name || '—')}</td>
        <td>${fmtL(r.liters)}</td>
        <td style="font-weight:700;white-space:nowrap">${amount}</td>
        <td style="font-weight:700;color:#0047AB;white-space:nowrap">${fmt(r.balance_after)} ج.م</td>
      </tr>`;
    }).join('');

    // Pagination
    renderPagination(d.pagination);

  } catch(e) {
    document.getElementById('table-body').innerHTML =
      `<tr><td colspan="10" class="empty" style="color:#dc2626">${esc(e.message)}</td></tr>`;
  }
}

// ------------------------------------------------------------------ //
// Pagination
// ------------------------------------------------------------------ //
function renderPagination(p) {
  if (!p || p.last_page <= 1) {
    document.getElementById('pagination').style.display = 'none';
    return;
  }
  document.getElementById('pagination').style.display = 'flex';
  const pages = [];
  for (let i = 1; i <= p.last_page; i++) {
    if (i === 1 || i === p.last_page || Math.abs(i - p.current_page) <= 2) {
      pages.push(i);
    }
  }
  let html = `<span class="page-info">صفحة ${p.current_page} من ${p.last_page} (${p.total} قيد)</span>`;
  if (p.current_page > 1)
    html += `<button class="page-btn" onclick="load(${p.current_page - 1})">‹ السابق</button>`;
  let prev = 0;
  pages.forEach(n => {
    if (prev && n - prev > 1) html += `<span style="color:#6b7280">…</span>`;
    html += `<button class="page-btn${n === p.current_page ? ' active' : ''}" onclick="load(${n})">${n}</button>`;
    prev = n;
  });
  if (p.current_page < p.last_page)
    html += `<button class="page-btn" onclick="load(${p.current_page + 1})">التالي ›</button>`;
  document.getElementById('pagination').innerHTML = html;
}

// ------------------------------------------------------------------ //
// Reset filters
// ------------------------------------------------------------------ //
function resetFilters() {
  document.getElementById('f-from').value  = '';
  document.getElementById('f-to').value    = '';
  document.getElementById('f-type').value  = 'all';
  document.getElementById('f-fuel').value  = '';
  document.getElementById('f-per-page').value = '50';
}

// ------------------------------------------------------------------ //
// Print / PDF
// ------------------------------------------------------------------ //
function printStatement() {
  window.print();
}

// ------------------------------------------------------------------ //
// Init
// ------------------------------------------------------------------ //
if (!TOKEN) {
  location.replace('/login');
} else {
  buildSidebar();
  if (typeof lucide !== 'undefined') lucide.createIcons();

  // ضبط افتراضي: أول يوم الشهر → اليوم
  const now = new Date();
  const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
  document.getElementById('f-from').value = firstDay.toISOString().slice(0,10);
  document.getElementById('f-to').value   = now.toISOString().slice(0,10);

  // تحميل البيانات تلقائياً
  load(1);
}
</script>
</body>
</html>
