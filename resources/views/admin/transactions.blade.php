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
    body{margin:0;background:#f4f6fb;font-family:Arial,"Segoe UI",Tahoma,sans-serif;color:#111827}
    .shell{display:grid;grid-template-columns:240px minmax(0,1fr);min-height:100vh}

    /* ── Sidebar ── */
    .sidebar{--bs-offcanvas-width:min(280px,85vw);position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column;padding:18px 12px;background:#fff;border-left:1px solid #e5e7eb}
    .sidebar.offcanvas-md .sidebar-header{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:4px 8px}
    .sidebar-brand{display:flex;align-items:center;gap:10px;padding:4px 8px;color:#111827;text-decoration:none;font-size:14px;font-weight:900}
    .sidebar-brand-mark{width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:10px;background:#111827;color:#fff}
    .sidebar-caption{margin:22px 10px 8px;color:#6b7280;font-size:10px;font-weight:700}
    .sidebar-nav{display:grid;gap:4px}
    .sidebar-link{display:flex;align-items:center;gap:10px;padding:10px;border-radius:10px;color:#374151;text-decoration:none;font-size:12px;font-weight:700;white-space:nowrap;transition:background .15s,color .15s}
    .sidebar-link:hover{background:#f3f4f6;color:#111827}
    .sidebar-link.is-active{background:#eff6ff;color:#0047AB}
    .sidebar-link i{width:16px;height:16px;flex:0 0 16px}
    .sidebar-footer{margin-top:auto;padding-top:12px;border-top:1px solid #e5e7eb}
    .sidebar-footer form{margin-top:6px}
    .sidebar-logout{width:100%;text-align:right;background:#f3f4f6;color:#111827;border:0;border-radius:9px;padding:9px 12px;font-weight:700;cursor:pointer}

    /* ── Main ── */
    main{width:100%;max-width:1400px;margin:0 auto;padding:24px;min-width:0}

    /* ── Page header ── */
    .page-header{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:20px}
    .page-header-left{display:flex;align-items:center;gap:10px}
    .page-header h1{margin:0;font-size:20px;font-weight:900}
    .page-header p{margin:4px 0 0;font-size:12px;color:#6b7280}
    .header-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .btn{border:0;border-radius:9px;padding:8px 14px;font-weight:700;font-size:12px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;white-space:nowrap}
    .btn-primary{background:#0047AB;color:#fff}
    .btn-primary:hover{background:#003a8c}
    .btn-muted{background:#f3f4f6;color:#111827;border:1px solid #e5e7eb}
    .btn-muted:hover{background:#e9ecef}
    .btn-danger{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
    .btn-danger:hover{background:#fee2e2}

    /* ── KPI strip ── */
    .kpi-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
    .kpi{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px 18px}
    .kpi-label{font-size:11px;font-weight:700;color:#6b7280;margin-bottom:6px}
    .kpi-value{font-size:22px;font-weight:900;color:#111827;line-height:1}
    .kpi-sub{font-size:11px;color:#9ca3af;margin-top:4px}
    .kpi--blue .kpi-value{color:#0047AB}
    .kpi--green .kpi-value{color:#047857}
    .kpi--red .kpi-value{color:#b91c1c}
    .kpi--amber .kpi-value{color:#b45309}

    /* ── Filter panel ── */
    .filter-panel{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px 18px;margin-bottom:16px}
    .filter-panel-title{font-size:12px;font-weight:700;color:#374151;margin-bottom:12px;display:flex;align-items:center;gap:6px}
    .filter-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px}
    .filter-item{display:flex;flex-direction:column;gap:4px}
    .filter-item label{font-size:11px;font-weight:700;color:#6b7280}
    .filter-item input,.filter-item select{padding:8px 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:12px;outline:none;width:100%;background:#f9fafb;transition:border-color .15s}
    .filter-item input:focus,.filter-item select:focus{border-color:#0047AB;background:#fff}
    .filter-actions{display:flex;gap:8px;margin-top:12px;align-items:center}
    .filter-count{font-size:11px;font-weight:700;color:#6b7280;margin-right:auto}

    /* ── Table ── */
    .table-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden}
    .table-scroll{overflow-x:auto}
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
    @media(max-width:1024px){.kpi-strip{grid-template-columns:repeat(2,1fr)}}
    @media(max-width:767.98px){
      .shell{display:block}
      .sidebar{position:fixed;top:0;bottom:0;height:100vh;max-height:100vh;border-left:0;border-right:1px solid #e5e7eb}
      .kpi-strip{grid-template-columns:repeat(2,1fr)}
      .detail-grid{grid-template-columns:1fr}
      main{padding:16px}
    }
    @media(max-width:480px){.kpi-strip{grid-template-columns:1fr}}
  </style>
</head>
<body>
<div class="shell">

  {{-- ── Sidebar ── --}}
  @php
    $sidebarLinks = [
      ['الرئيسية',         '/admin',             'layout-dashboard'],
      ['الشركات',          '/admin/companies',    'building-2'],
      ['المحطات وأجهزتها', '/admin/stations',     'fuel'],
      ['المستخدمون',       '/admin/users',        'users'],
      ['العمال',           '/admin/workers',      'hard-hat'],
      ['المركبات',         '/admin/vehicles',     'car-front'],
      ['السائقون',         '/admin/drivers',      'id-card'],
      ['سجل التفويلات',    '/admin/transactions', 'receipt-text'],
      ['الوقود والأسعار',  '/admin/fuel-types',   'droplet'],
      ['سجل التدقيق',      '/admin/audit-logs',   'clipboard-list'],
    ];
  @endphp
  <aside id="admin-sidebar" class="sidebar offcanvas-md offcanvas-start" tabindex="-1" aria-labelledby="sidebar-title">
    <div class="offcanvas-header sidebar-header">
      <a class="sidebar-brand" href="/admin">
        <span class="sidebar-brand-mark"><i data-lucide="fuel" class="h-4 w-4"></i></span>
        <span>
          <span class="block">PETROFLEET</span>
          <span id="sidebar-title" style="font-size:10px;font-weight:700;color:#0047AB">إدارة النظام</span>
        </span>
      </a>
      <button class="btn-close d-md-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar"></button>
    </div>
    <div class="sidebar-caption">الإدارة</div>
    <nav class="sidebar-nav">
      @foreach($sidebarLinks as [$label, $href, $icon])
        <a href="{{ $href }}" class="sidebar-link{{ request()->is(ltrim($href,'/')) ? ' is-active' : '' }}">
          <i data-lucide="{{ $icon }}"></i>
          <span>{{ $label }}</span>
        </a>
      @endforeach
    </nav>
    <div class="sidebar-footer">
      <form method="POST" action="/logout" onsubmit="handleLogout(event)">@csrf
        <button class="sidebar-logout" type="submit">تسجيل الخروج</button>
      </form>
    </div>
  </aside>

  {{-- ── Main ── --}}
  <main>

    {{-- Page header --}}
    <div class="page-header">
      <div class="page-header-left">
        <button class="btn btn-muted d-md-none" type="button"
          data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar">
          <i class="fa-solid fa-bars"></i>
        </button>
        <div>
          <h1>سجل التفويلات</h1>
          <p>جميع عمليات تعبئة الوقود — مع التفاصيل الكاملة والفلاتر</p>
        </div>
      </div>
      <div class="header-actions">
        <button class="btn btn-muted" id="btn-export-excel" type="button">
          <i class="fa-solid fa-file-excel"></i> Excel
        </button>
        <button class="btn btn-muted" id="btn-print" type="button" onclick="window.print()">
          <i class="fa-solid fa-print"></i> طباعة
        </button>
        @include('partials.notifications-bell')
        <button class="btn btn-primary" id="btn-refresh" type="button">
          <i class="fa-solid fa-arrows-rotate"></i> تحديث
        </button>
      </div>
    </div>

    {{-- KPI strip --}}
    <div class="kpi-strip">
      <div class="kpi kpi--blue">
        <div class="kpi-label">إجمالي العمليات</div>
        <div class="kpi-value" id="kpi-count">—</div>
        <div class="kpi-sub">المكتملة حسب الفلتر</div>
      </div>
      <div class="kpi kpi--green">
        <div class="kpi-label">إجمالي المبيعات</div>
        <div class="kpi-value" id="kpi-amount">—</div>
        <div class="kpi-sub">جنيه مصري</div>
      </div>
      <div class="kpi">
        <div class="kpi-label">إجمالي اللترات</div>
        <div class="kpi-value" id="kpi-liters">—</div>
        <div class="kpi-sub">لتر وقود</div>
      </div>
      <div class="kpi kpi--amber">
        <div class="kpi-label">عمليات مشبوهة</div>
        <div class="kpi-value" id="kpi-flagged">—</div>
        <div class="kpi-sub">مُعلَّمة للمراجعة</div>
      </div>
    </div>

    {{-- Filter panel --}}
    <div class="filter-panel">
      <div class="filter-panel-title">
        <i class="fa-solid fa-filter" style="color:#0047AB"></i>
        فلاتر البحث
      </div>
      <div class="filter-grid">
        <div class="filter-item" style="grid-column:span 2 / span 2">
          <label for="f-search">بحث (رقم لوحة / كود / سائق / شركة / عامل)</label>
          <input id="f-search" type="search" placeholder="ابحث هنا..." autocomplete="off">
        </div>
        <div class="filter-item">
          <label for="f-company">الشركة</label>
          <select id="f-company">
            <option value="">كل الشركات</option>
          </select>
        </div>
        <div class="filter-item">
          <label for="f-station">المحطة</label>
          <select id="f-station">
            <option value="">كل المحطات</option>
          </select>
        </div>
        <div class="filter-item">
          <label for="f-attendant">العامل</label>
          <select id="f-attendant">
            <option value="">كل العمال</option>
          </select>
        </div>
        <div class="filter-item">
          <label for="f-fuel">نوع الوقود</label>
          <select id="f-fuel">
            <option value="">كل الأنواع</option>
          </select>
        </div>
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
        <div class="filter-item">
          <label for="f-per-page">سجلات في الصفحة</label>
          <select id="f-per-page">
            <option value="25">25</option>
            <option value="50" selected>50</option>
            <option value="100">100</option>
          </select>
        </div>
      </div>
      <div class="filter-actions">
        <button class="btn btn-primary" id="btn-search" type="button">
          <i class="fa-solid fa-magnifying-glass"></i> بحث
        </button>
        <button class="btn btn-muted" id="btn-clear-filters" type="button">مسح الفلاتر</button>
        <span class="filter-count" id="filter-count" aria-live="polite"></span>
      </div>
    </div>

    {{-- Table --}}
    <div class="table-card">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>الكود</th>
              <th>الوقت</th>
              <th>الشركة</th>
              <th>اللوحة / الطراز</th>
              <th>السائق</th>
              <th>المحطة</th>
              <th>العامل</th>
              <th>الوقود</th>
              <th>اللترات</th>
              <th>الإجمالي</th>
              <th>طريقة التحقق</th>
              <th>الحالة</th>
              <th>إجراء</th>
            </tr>
          </thead>
          <tbody id="tx-body">
            <tr><td colspan="14" style="text-align:center;padding:32px;color:#9ca3af">جاري التحميل...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination-bar" id="pagination-bar" style="display:none">
        <span class="pagination-info" id="pagination-info"></span>
        <div class="pagination-btns" id="pagination-btns"></div>
      </div>
    </div>

  </main>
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

function fmt(n, digits=2){ return Number(n).toLocaleString('ar-EG',{minimumFractionDigits:digits,maximumFractionDigits:digits}); }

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

    document.getElementById('filter-count').textContent =
      `${fmt(lastMeta.total,0)} سجل إجمالي — صفحة ${lastMeta.current_page} من ${lastMeta.last_page}`;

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
// Render table rows
// ──────────────────────────────────────────────────────────────
function renderTable(){
  const tbody = document.getElementById('tx-body');
  if(!allRows.length){
    tbody.innerHTML='<tr><td colspan="14" style="text-align:center;padding:32px;color:#9ca3af">لا توجد نتائج مطابقة للفلاتر المحددة</td></tr>';
    return;
  }
  tbody.innerHTML = allRows.map((tx,i)=>`
    <tr>
      <td class="td-muted">${esc((lastMeta?.from??1)+i)}</td>
      <td class="td-code">${esc(tx.transaction_code)}</td>
      <td class="td-muted" style="white-space:nowrap">${fmtDate(tx.created_at)}</td>
      <td><strong style="font-size:12px">${esc(tx.company_name??'—')}</strong></td>
      <td>
        <div style="font-weight:700;font-size:12px">${esc(tx.plate_number??'—')}</div>
        <div class="td-muted">${esc(tx.vehicle_model??'')}</div>
      </td>
      <td style="font-size:12px">${esc(tx.driver_name??'—')}</td>
      <td style="font-size:12px">${esc(tx.station_name??'—')}</td>
      <td style="font-size:12px">${esc(tx.attendant_name??'—')}</td>
      <td>
        <span class="badge badge-blue" style="font-size:10px">${esc(tx.fuel_type_name??'—')}</span>
      </td>
      <td class="td-amount">${fmt(tx.liters)} ل</td>
      <td class="td-amount" style="color:#047857">${fmt(tx.total_amount)} ج.م</td>
      <td>${methodBadge(tx.verification_method)}</td>
      <td>
        ${statusBadge(tx.status)}
        ${tx.is_flagged?'<br><span class="badge badge-red" style="margin-top:3px;font-size:10px"><i class="fa-solid fa-triangle-exclamation" style="font-size:9px"></i> مشبوهة</span>':''}
      </td>
      <td>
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
  info.textContent  = `عرض ${fmt(lastMeta.from??1,0)} – ${fmt(lastMeta.to??1,0)} من ${fmt(lastMeta.total,0)}`;

  const cur  = lastMeta.current_page;
  const last = lastMeta.last_page;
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
document.getElementById('btn-search').addEventListener('click',  ()=>loadTransactions(1));
document.getElementById('btn-refresh').addEventListener('click', ()=>loadTransactions(currentPage));

document.getElementById('btn-clear-filters').addEventListener('click', ()=>{
  ['f-search','f-from','f-to'].forEach(id=>document.getElementById(id).value='');
  ['f-company','f-station','f-attendant','f-fuel','f-status','f-flagged'].forEach(id=>{
    document.getElementById(id).value='';
  });
  loadTransactions(1);
});

// بحث بـ Enter
document.getElementById('f-search').addEventListener('keydown', e=>{
  if(e.key==='Enter') loadTransactions(1);
});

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
