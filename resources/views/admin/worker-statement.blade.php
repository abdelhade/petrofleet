<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>كشف حساب العامل | PETROFLEET</title>
  @vite(['resources/css/app.css', 'resources/css/admin-crud.css'])
  @vite(['resources/js/app.js', 'resources/js/admin-crud-bootstrap.js'])
  <link rel="stylesheet" href="/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    *{box-sizing:border-box}
    body{margin:0;background:#f9fafb;font-family:Arial,"Segoe UI",Tahoma,sans-serif;color:#111827}
    .shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}

    .sidebar{--bs-offcanvas-width:min(280px,85vw);position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column;padding:18px 12px;background:#fff !important;border-left:1px solid #e5e7eb}
    .sidebar-header{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:4px 8px 16px;border-bottom:1px solid #f3f4f6}
    .sidebar-brand{display:flex;align-items:center;gap:10px;color:#111827;text-decoration:none;font-size:14.4px;font-weight:900;letter-spacing:.03em}
    .sidebar-brand-mark{width:36px;height:36px;flex:0 0 36px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#111827;color:#fff}
    .sidebar-caption{margin:16px 10px 8px;color:#6b7280;font-size:11px;font-weight:700}
    .sidebar-nav{display:grid;gap:4px}
    .sidebar-link{display:flex;min-height:42px;align-items:center;gap:10px;padding:9.5px 12px;border-radius:10px;color:#374151;text-decoration:none;font-size:13px;font-weight:700;white-space:nowrap}
    .sidebar-link:hover{background:#f3f4f6;color:#111827}
    .sidebar-link.is-active{background:#eff6ff;color:#0047AB;box-shadow:inset -3px 0 0 #0047AB}
    .sidebar-link i,.sidebar-link svg{width:16px;height:16px;flex:0 0 16px}
    .sidebar-footer{margin-top:auto;padding-top:12px;border-top:1px solid #e5e7eb}
    .sidebar-logout{display:flex;width:100%;min-height:42px;align-items:center;gap:10px;background:#f3f4f6;color:#111827;border:0;border-radius:10px;padding:9.5px 12px;font-size:13px;font-weight:700;cursor:pointer}

    .main-column{min-width:0;display:flex;flex-direction:column;min-height:100vh}
    .page-topbar{position:sticky;top:0;z-index:1020;border-bottom:1px solid #e5e7eb;background:#fff}
    .page-topbar-inner{display:flex;max-width:1400px;min-height:64px;margin:0 auto;align-items:center;justify-content:space-between;gap:16px;padding:0 24px}
    .page-topbar-title{margin:0;color:#111827;font-size:16px;font-weight:900}

    main{width:100%;max-width:1400px;margin:0 auto;padding:20px 24px 32px;display:grid;gap:16px}
    .breadcrumb{font-size:12px;color:#6b7280;display:flex;gap:6px;align-items:center}
    .breadcrumb a{color:#0047AB;text-decoration:none;font-weight:700}

    .filters-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}
    .filter-group{display:flex;flex-direction:column;gap:4px;min-width:160px}
    .filter-group label{font-size:11px;font-weight:700;color:#6b7280}
    .filter-group select,.filter-group input{height:38px;border:1px solid #d1d5db;border-radius:9px;padding:6px 10px;font-size:12.5px;background:#fff;color:#111827}
    .btn{border:0;border-radius:9px;height:38px;padding:0 14px;font-size:12.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none}
    .btn-primary{background:#0047AB;color:#fff}
    .btn-dark{background:#111827;color:#fff}
    .btn-muted{background:#f3f4f6;color:#111827;border:1px solid #e5e7eb}

    .worker-banner{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .worker-banner h2{margin:0;font-size:17px;font-weight:900;color:#111827}
    .worker-banner p{margin:4px 0 0;font-size:12px;color:#6b7280}

    .summary-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px}
    .kpi{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px}
    .kpi-label{font-size:11px;font-weight:700;color:#6b7280;margin-bottom:4px}
    .kpi-value{font-size:19px;font-weight:900;color:#111827;font-variant-numeric:tabular-nums}
    .kpi-value.blue{color:#0047AB}
    .kpi-value.green{color:#047857}
    .kpi-value.amber{color:#b45309}
    .kpi-value.red{color:#b91c1c}

    .table-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden}
    .table-header{padding:12px 16px;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between}
    .table-header h3{margin:0;font-size:14px;font-weight:800;color:#111827}
    .table-scroll{overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:12px}
    thead th{background:#111827;color:#fff;text-align:right;padding:10px 12px;white-space:nowrap}
    tbody td{border-bottom:1px solid #f3f4f6;padding:10px 12px;vertical-align:middle}
    tbody tr:last-child td{border-bottom:0}
    tbody tr.row-warn{background:#fffbeb}
    .mono{font-family:Consolas,monospace;font-size:11.5px;color:#0047AB;font-weight:700}
    .badge{display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:2px 9px;font-size:11px;font-weight:700;white-space:nowrap}
    .badge-green{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
    .badge-gray{background:#f3f4f6;color:#374151;border:1px solid #e5e7eb}
    .badge-red{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .badge-amber{background:#fffbeb;color:#b45309;border:1px solid #fde68a}
    .print-header{display:none;border-bottom:2px solid #111827;padding-bottom:10px;margin-bottom:8px}

    @media (max-width:767.98px){
      .shell{grid-template-columns:1fr}
      main{padding:14px}
    }
    @media print{
      .sidebar,.page-topbar,.filters-card,.breadcrumb,.no-print{display:none!important}
      .shell{display:block}
      body{background:#fff}
      main{padding:0;max-width:100%}
      .print-header{display:block!important}
      th{background:#111827!important;color:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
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

  <aside id="admin-sidebar" class="sidebar offcanvas-md offcanvas-start">
    <div class="sidebar-header">
      <a class="sidebar-brand" href="/admin">
        <span class="sidebar-brand-mark"><i data-lucide="fuel" class="h-4 w-4"></i></span>
        <span>
          <span class="block">PETROFLEET</span>
          <span style="display:block;font-size:11px;font-weight:700;color:#0047AB">إدارة النظام</span>
        </span>
      </a>
    </div>
    <div class="sidebar-caption">الإدارة</div>
    <nav class="sidebar-nav">
      @foreach($sidebarLinks as [$label, $href, $icon])
        <a href="{{ $href }}" class="sidebar-link{{ $href === '/admin/workers' ? ' is-active' : '' }}">
          <i data-lucide="{{ $icon }}"></i>
          <span>{{ $label }}</span>
        </a>
      @endforeach
    </nav>
    <div class="sidebar-footer">
      <form method="POST" action="/logout">@csrf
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
        <h1 class="page-topbar-title">كشف حساب العامل</h1>
        <div style="display:flex;gap:8px;align-items:center">
          @include('partials.notifications-bell')
        </div>
      </div>
    </header>

    <main>
      <div class="print-header">
        <h2>PETROFLEET — كشف حساب العامل</h2>
        <p id="print-meta"></p>
      </div>

      <div class="breadcrumb">
        <a href="/admin/workers">العمال</a>
        <span>/</span>
        <span id="bc-worker">كشف الحساب</span>
      </div>

      <form class="filters-card" id="filter-form">
        <div class="filter-group">
          <label for="f-worker">العامل</label>
          <select id="f-worker"></select>
        </div>
        <div class="filter-group">
          <label for="f-from">من تاريخ</label>
          <input type="date" id="f-from">
        </div>
        <div class="filter-group">
          <label for="f-to">إلى تاريخ</label>
          <input type="date" id="f-to">
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i> عرض الكشف</button>
        <button type="button" class="btn btn-muted" id="btn-reset">مسح التاريخ</button>
        <button type="button" class="btn btn-dark no-print" onclick="window.print()" style="margin-right:auto">
          <i class="fa-solid fa-print"></i> طباعة PDF
        </button>
      </form>

      <div class="worker-banner">
        <div>
          <h2 id="worker-name">جاري التحميل...</h2>
          <p id="worker-meta">—</p>
        </div>
        <span class="badge badge-green" id="worker-status">—</span>
      </div>

      <div class="summary-grid">
        <div class="kpi"><div class="kpi-label">إجمالي الشيفتات</div><div class="kpi-value blue" id="s-shifts">—</div></div>
        <div class="kpi"><div class="kpi-label">لترات العداد (بداية/نهاية)</div><div class="kpi-value blue" id="s-meter-liters">—</div></div>
        <div class="kpi"><div class="kpi-label">إجمالي العمليات</div><div class="kpi-value" id="s-tx-count">—</div></div>
        <div class="kpi"><div class="kpi-label">لترات العمليات</div><div class="kpi-value" id="s-tx-liters">—</div></div>
        <div class="kpi"><div class="kpi-label">إجمالي المبيعات</div><div class="kpi-value green" id="s-sales">—</div></div>
        <div class="kpi"><div class="kpi-label">إجمالي عهدة البداية</div><div class="kpi-value" id="s-open-cash">—</div></div>
        <div class="kpi"><div class="kpi-label">إجمالي النقدية المسلمة</div><div class="kpi-value amber" id="s-close-cash">—</div></div>
        <div class="kpi"><div class="kpi-label">فروقات العداد</div><div class="kpi-value red" id="s-disc">—</div></div>
      </div>

      <div class="table-card">
        <div class="table-header">
          <h3>سجل الشيفتات وقراءات العداد</h3>
          <span class="badge badge-gray" id="shifts-count-badge">0 شيفت</span>
        </div>
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>الحالة</th>
                <th>المحطة / الجهاز</th>
                <th>بداية الشيفت</th>
                <th>نهاية الشيفت</th>
                <th>عداد البداية</th>
                <th>عداد النهاية</th>
                <th>لترات العداد</th>
                <th>عهدة البداية</th>
                <th>النقدية المسلمة</th>
                <th>ملاحظات</th>
              </tr>
            </thead>
            <tbody id="shifts-tbody">
              <tr><td colspan="11" style="text-align:center;padding:24px;color:#6b7280">جاري التحميل...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="table-card">
        <div class="table-header">
          <h3>تفاصيل عمليات التموين</h3>
          <span class="badge badge-gray" id="tx-count-badge">0 عملية</span>
        </div>
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>الكود</th>
                <th>التاريخ</th>
                <th>الشركة</th>
                <th>المركبة</th>
                <th>السائق</th>
                <th>الوقود</th>
                <th>اللترات</th>
                <th>الإجمالي</th>
              </tr>
            </thead>
            <tbody id="tx-tbody">
              <tr><td colspan="8" style="text-align:center;padding:24px;color:#6b7280">جاري التحميل...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

<script>
const API = '/api/v1';
const token = localStorage.getItem('petrofleet_token');
if (!token) window.location.replace('/login');

let currentWorkerId = Number(@json((int) $workerId));

async function apiFetch(path) {
  const res = await fetch(API + path, {
    headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + token },
  });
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

async function loadWorkersDropdown() {
  const res = await apiFetch('/super-admin/workers?per_page=200');
  const list = res.data?.data ?? res.data ?? [];
  const sel = document.getElementById('f-worker');
  sel.innerHTML = '';
  list.forEach(w => {
    const opt = new Option(`${w.full_name || w.username} (${w.username})`, w.id);
    if (Number(w.id) === currentWorkerId) opt.selected = true;
    sel.add(opt);
  });
}

async function loadStatement() {
  const params = new URLSearchParams();
  const from = document.getElementById('f-from').value;
  const to = document.getElementById('f-to').value;
  if (from) params.set('from', from);
  if (to) params.set('to', to);

  try {
    const qs = params.toString();
    const res = await apiFetch(`/super-admin/workers/${currentWorkerId}/statement${qs ? '?' + qs : ''}`);
    const d = res.data;
    const w = d.worker;
    const s = d.summary;

    document.getElementById('worker-name').textContent = w.full_name;
    document.getElementById('bc-worker').textContent = `كشف حساب: ${w.full_name}`;
    document.getElementById('worker-meta').textContent = `اسم المستخدم: ${w.username} • المحطة: ${w.station_name}`;
    const stBadge = document.getElementById('worker-status');
    stBadge.textContent = w.status === 'active' ? 'نشط' : w.status;
    stBadge.className = 'badge ' + (w.status === 'active' ? 'badge-green' : 'badge-gray');

    document.getElementById('print-meta').textContent =
      `العامل: ${w.full_name} (${w.username}) • المحطة: ${w.station_name} • الفترة: ${from || 'البداية'} إلى ${to || 'اليوم'}`;

    document.getElementById('s-shifts').textContent = `${s.total_shifts} (${s.active_shifts} نشط)`;
    document.getElementById('s-meter-liters').textContent = `${fmt(s.meter_liters)} لتر`;
    document.getElementById('s-tx-count').textContent = s.tx_count;
    document.getElementById('s-tx-liters').textContent = `${fmt(s.tx_liters, 1)} لتر`;
    document.getElementById('s-sales').textContent = `${fmt(s.total_sales)} ج.م`;
    document.getElementById('s-open-cash').textContent = `${fmt(s.total_opening_cash)} ج.م`;
    document.getElementById('s-close-cash').textContent = `${fmt(s.total_closing_cash)} ج.م`;
    document.getElementById('s-disc').textContent = s.discrepancy_count;

    document.getElementById('shifts-count-badge').textContent = `${d.shifts.length} شيفت`;
    document.getElementById('shifts-tbody').innerHTML = d.shifts.length
      ? d.shifts.map(sh => {
          const isAct = sh.status === 'active';
          const openImg = sh.opening_meter_image_url ? ` <a href="${esc(sh.opening_meter_image_url)}" target="_blank" class="mono">[صورة]</a>` : '';
          const closeImg = sh.closing_meter_image_url ? ` <a href="${esc(sh.closing_meter_image_url)}" target="_blank" class="mono">[صورة]</a>` : '';
          const note = sh.has_meter_discrepancy
            ? `<span class="badge badge-red">فرق: ${sh.meter_discrepancy > 0 ? '+' : ''}${fmt(sh.meter_discrepancy)}</span>`
            : '—';
          return `<tr class="${sh.has_meter_discrepancy ? 'row-warn' : ''}">
            <td class="mono">#${sh.id}</td>
            <td>${isAct ? '<span class="badge badge-green">نشط</span>' : '<span class="badge badge-gray">مغلق</span>'}</td>
            <td>${esc(sh.station_name)}${sh.device_code ? '<div style="font-size:10.5px;color:#6b7280">' + esc(sh.device_code) + '</div>' : ''}</td>
            <td>${esc(fmtDate(sh.started_at))}</td>
            <td>${isAct ? '<span class="badge badge-amber">مستمر</span>' : esc(fmtDate(sh.ended_at))}</td>
            <td>${sh.opening_meter_reading !== null ? fmt(sh.opening_meter_reading) : '—'}${openImg}</td>
            <td>${sh.closing_meter_reading !== null ? fmt(sh.closing_meter_reading) : '—'}${closeImg}</td>
            <td style="font-weight:800;color:#0047AB">${sh.meter_liters !== null ? fmt(sh.meter_liters) + ' لتر' : '—'}</td>
            <td>${fmt(sh.opening_cash)} ج.م</td>
            <td>${sh.closing_cash !== null ? fmt(sh.closing_cash) + ' ج.م' : '—'}</td>
            <td>${note}</td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="11" style="text-align:center;padding:24px;color:#6b7280">لا توجد شيفتات في هذه الفترة</td></tr>';

    document.getElementById('tx-count-badge').textContent = `${d.transactions.length} عملية`;
    document.getElementById('tx-tbody').innerHTML = d.transactions.length
      ? d.transactions.map(t => `<tr>
          <td class="mono">${esc(t.transaction_code)}</td>
          <td>${esc(fmtDate(t.created_at))}</td>
          <td>${esc(t.company_name)}</td>
          <td>${esc(t.plate_number)}</td>
          <td>${esc(t.driver_name)}</td>
          <td>${esc(t.fuel_type_name)}</td>
          <td>${fmt(t.liters, 1)} لتر</td>
          <td style="font-weight:800">${fmt(t.total_amount)} ج.م</td>
        </tr>`).join('')
      : '<tr><td colspan="8" style="text-align:center;padding:24px;color:#6b7280">لا توجد عمليات في هذه الفترة</td></tr>';
  } catch (err) {
    document.getElementById('worker-name').textContent = 'تعذر تحميل كشف الحساب';
    document.getElementById('worker-meta').textContent = err.message;
  }
}

document.getElementById('f-worker').addEventListener('change', (e) => {
  currentWorkerId = Number(e.target.value);
  window.history.replaceState({}, '', `/admin/workers/${currentWorkerId}/statement`);
  loadStatement();
});
document.getElementById('filter-form').addEventListener('submit', (e) => { e.preventDefault(); loadStatement(); });
document.getElementById('btn-reset').addEventListener('click', () => {
  document.getElementById('f-from').value = '';
  document.getElementById('f-to').value = '';
  loadStatement();
});

if (window.lucide) lucide.createIcons();
loadWorkersDropdown().then(loadStatement);
</script>
</body>
</html>
