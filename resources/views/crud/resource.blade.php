<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | PETROFLEET</title>
  @vite(['resources/css/app.css', 'resources/css/admin-crud.css'])
  @vite(['resources/js/app.js', 'resources/js/admin-crud-bootstrap.js'])
  <link rel="stylesheet" href="/style.css">
  <style>
    body{margin:0;background:#f9fafb;font-family:Arial,"Segoe UI",Tahoma,sans-serif;color:#111827}
    .shell{display:grid;grid-template-columns:240px 1fr;min-height:100vh}
    aside{background:#111827;color:#fff;padding:20px}
    aside a{display:block;color:#e5e7eb;text-decoration:none;padding:9px 10px;border-radius:8px;margin:4px 0;font-size:13px}
    aside a:hover{background:#0047AB;color:#fff}
    main{padding:24px;min-width:0}
    .top{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:16px}
    .actions{display:flex;gap:8px}
    button,.button{border:0;border-radius:9px;padding:9px 12px;font-weight:700;text-decoration:none;cursor:pointer}
    .primary{background:#0047AB;color:#fff}.dark{background:#111827;color:#fff}.muted{background:#f3f4f6;color:#111827}
    .table-wrap{overflow:auto} table{width:100%;border-collapse:collapse;font-size:12px} th{background:#111827;color:#fff;text-align:right;padding10px} td{border-bottom:1px solid #e5e7eb;padding10px}
    .hidden{display:none}.error{color:#b91c1c}.success{color:#047857}.badge{border-radius:999px;padding3px 8px;background:#f3f4f6}
    @media(max-width:800px){.shell{grid-template-columns:1fr}aside{display:none}}
  </style>
</head>
<body>
<div class="shell">
  <aside>
    <a href="/dashboard"><b>PETROFLEET</b></a>
    @if(auth()->user()?->hasRole('super_admin'))
      <a href="/admin/companies">الشركات</a>
      <a href="/admin/stations">المحطات وأجهزتها</a>
      <a href="/admin/users">المستخدمون</a>
      <a href="/admin/workers">العمال</a>
      <a href="/admin/vehicles">المركبات</a>
      <a href="/admin/drivers">السائقون</a>
      <a href="/admin/fuel-types">الوقود والأسعار</a>
      <a href="/admin/audit-logs">سجل التدقيق</a>
    @endif
    @if(auth()->user()?->hasAnyRole(['company_admin','super_admin']))
      <a href="/company/vehicles">مركبات الشركة</a>
      <a href="/company/drivers">سائقو الشركة</a>
      <a href="/company/cards">بطاقات NFC</a>
      <a href="/company/wallet">محفظة الشركة</a>
      <a href="/company/transactions">معاملات الشركة</a>
    @endif
    @if(auth()->user()?->hasAnyRole(['attendant','worker','station_admin','super_admin']))
      <a href="/worker/app">تطبيق العامل (NFC / QR / يدوي)</a>
      <a href="/station/dashboard">لوحة المحطة</a>
      <a href="/station/workers">عمال المحطة</a>
      <a href="/station/devices">أجهزة POS</a>
      <a href="/worker/shift">الشيفت وPOS</a>
      <a href="/worker/history">سجل العامل</a>
    @endif
    <form method="POST" action="/logout" style="margin-top:12px" onsubmit="handleLogout(event)">@csrf
      <button class="muted" type="submit" style="width:100%">تسجيل الخروج</button>
    </form>
  </aside>
  <main>
    <div class="top">
      <h1 style="margin:0;font-size20px">{{ $title }}</h1>
      <div class="actions">
        <label id="wallet-company-filter" class="hidden">الشركة
          <select id="wallet-company-select"></select>
        </label>
        <label id="cards-company-filter" class="hidden">الشركة
          <select id="cards-company-select"></select>
        </label>
        <button class="muted" id="reload-btn" type="button">تحديث</button>
        <button class="primary" id="new-btn" type="button">إضافة جديد</button>
      </div>
    </div>
    <div id="message" class="card hidden"></div>
    <div class="modal fade crud-modal" id="crud-modal" tabindex="-1" aria-labelledby="crud-modal-title" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form id="crud-form" class="modal-content">
          <div class="modal-header">
            <h2 id="crud-modal-title" class="modal-title">إضافة / تعديل</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3" id="form-fields"></div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-primary px-4" type="submit">حفظ</button>
            <button class="btn btn-outline-secondary px-4" id="cancel-btn" type="button">إلغاء</button>
          </div>
        </form>
      </div>
    </div>
    <div class="card">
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
<script>
const RESOURCE = @json($resource);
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
  geofence_radius_meters:'نطاق الجغرافية', username:'اسم المستخدم', full_name:'الاسم الكامل',
  role:'الدور', company_id:'الشركة', station_id:'المحطة', station_name:'المحطة', plate_number:'رقم اللوحة',
  company_name:'الشركة', model:'الطراز', fuel_type_id:'نوع الوقود', fuel_type_name:'نوع الوقود',
  max_liters_per_tx:'حد العملية (لتر)', daily_limit_liters:'الحد اليومي (لتر)',
  monthly_limit_liters:'الحد الشهري (لتر)', phone:'الهاتف', national_id:'الرقم القومي', is_locked:'مقفل',
  price_per_liter:'سعر اللتر', action:'الإجراء', entity_type:'نوع الكيان', entity_id:'معرف الكيان',
  ip_address:'عنوان IP', created_at:'وقت الإنشاء', tag_uid:'كود البطاقة', vehicle_id:'المركبة',
  device_code:'كود الجهاز',
  last_scanned_at:'آخر مسح', available:'الرصيد المتاح', transaction_code:'رقم المعاملة',
  liters:'اللترات', total_amount:'الإجمالي', station_name:'المحطة', transactions:'عدد المعاملات',
  sales:'المبيعات', active_workers:'العمال النشطون', device_id:'الجهاز', started_at:'بداية الشيفت'
};

const config = {
  companies: { endpoint:'/super-admin/companies', columns:['id','name','billing_type','balance','credit_limit','status'], fields:[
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
  users: { endpoint:'/super-admin/users', columns:['id','username','full_name','role','status','company_id','station_id'], fields:[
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
    columns:isSuperAdmin?['id','company_name','name','phone','national_id','status','is_locked']:['id','name','phone','national_id','status','is_locked'],
    fields:[
      ['name','اسم السائق','text'],['phone','الهاتف','text'],['national_id','الرقم القومي','text'],
      ['pin','PIN جديد (اختياري)','password'],['status','الحالة','select:active,suspended']
    ],
    createFields:[
      ...(isSuperAdmin?[['company_id','الشركة','select:companies']]:[]),
      ['name','اسم السائق','text'],['phone','الهاتف','text'],['national_id','الرقم القومي','text'],['pin','PIN','password']
    ],
    lookups:isSuperAdmin?{companies:'/super-admin/companies'}:{},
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

async function api(path, options={}) {
  if(typeof path!=='string'||!path.startsWith('/')){
    throw new Error('مسار API غير مضبوط لهذه الصفحة');
  }
  const response = await fetch(API + path, {
    ...options,
    headers:{'Content-Type':'application/json','Accept':'application/json','Authorization':'Bearer '+token,...(options.headers||{})}
  });
  let data;
  try{data=await response.json()}catch(e){data={success:false,message:'استجابة غير صالحة'}}
  if(response.status===401){
    localStorage.removeItem('petrofleet_token');
    localStorage.removeItem('petrofleet_user');
    window.location.replace('/login');
  }
  if(!response.ok) throw new Error(data.message || 'حدث خطأ');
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
  if(row[key]===null||row[key]===undefined)return '-';
  if(typeof row[key]==='object')return JSON.stringify(row[key]);
  return row[key];
}

async function load(){
  const c=config[RESOURCE];
  if(!c)return;
  try{
    document.getElementById('reload-btn').disabled=true;
    let endpoint=c.endpoint;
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
    renderTable(c,rows);
    if(RESOURCE==='cards')await loadQrCodes(selectedCompanyId);
  }catch(e){showMessage(e.message,false)}finally{document.getElementById('reload-btn').disabled=false}
}

function renderTable(c,data){
  const canEdit=Boolean(c.update&&c.fields.length);
  const canDelete=Boolean(c.delete);
  document.getElementById('table-head').innerHTML=c.columns.map(k=>`<th>${arabicColumns[k]||k}</th>`).join('')+(canEdit||canDelete?'<th>إجراء</th>':'');
  document.getElementById('table-body').innerHTML=data.length?data.map((r,i)=>`
    <tr>${c.columns.map(k=>`<td>${displayValue(r,k)}</td>`).join('')}
    ${canEdit||canDelete?`<td>${canEdit?`<button class="muted" type="button" onclick="editRow(${i})">تعديل</button>`:''}
    ${canDelete?`<button class="muted" type="button" onclick="deleteRow(${i})">حذف</button>`:''}</td>`:''}
    </tr>`).join(''):`<tr><td>لا توجد بيانات</td></tr>`;
  if(typeof lucide!=='undefined')lucide.createIcons();
}

function showMessage(text,success=true){
  const el=document.getElementById('message');el.className='card '+(success?'success':'error');
  el.textContent=text;
  setTimeout(()=>el.classList.add('hidden'),5000);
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
  if(RESOURCE==='users'){
    const roleSelect=document.querySelector('#form-fields select[name="role"]');
    const updateScopeFields=()=>{
      const role=roleSelect.value;
      const companySelect=document.querySelector('#form-fields select[name="company_id"]');
      const stationSelect=document.querySelector('#form-fields select[name="station_id"]');
      const companyField=companySelect.closest('[data-user-scope]');
      const stationField=stationSelect.closest('[data-user-scope]');
      const needsCompany=role==='company_admin';
      const needsStation=['station_admin','attendant','worker'].includes(role);
      companyField.hidden=!needsCompany;
      companySelect.disabled=!needsCompany;
      companySelect.required=needsCompany&&(creating||(c.requiredFields||[]).includes('company_id'));
      stationField.hidden=!needsStation;
      stationSelect.disabled=!needsStation;
      stationSelect.required=needsStation&&(creating||(c.requiredFields||[]).includes('station_id'));
    };
    roleSelect.addEventListener('change',updateScopeFields);
    updateScopeFields();
  }
  document.getElementById('crud-modal-title').textContent=
    `${creating?'إضافة':'تعديل'} — ${document.querySelector('main .top h1').textContent.trim()}`;
  window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('crud-modal')).show();
}

function editRow(index){openForm(rows[index]).catch(error=>showMessage(error.message,false))}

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
if(!config[RESOURCE]?.create||!Array.isArray(config[RESOURCE]?.createFields)){
  newButton.classList.add('hidden');
}
newButton.addEventListener('click',()=>{
  if(!config[RESOURCE]?.create||!Array.isArray(config[RESOURCE]?.createFields))return;
  openForm().catch(error=>showMessage(error.message,false));
});
document.getElementById('cancel-btn').addEventListener('click',()=>window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('crud-modal')).hide());
document.getElementById('reload-btn').addEventListener('click',load);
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
    body[key]=value;
  });
  let path=currentEditId?c.update:c.create;
  let method=currentEditId?(c.updateMethod||'PATCH'):'POST';
  if(!path){showMessage('لا يوجد مسار حفظ لهذا النموذج',false);return}
  if(currentEditId)path=path+'/'+currentEditId;
  if(RESOURCE==='cards'&&isSuperAdmin){
    path+=`?company_id=${encodeURIComponent(selectedCompanyId)}`;
  }
  try{
    const res=await api(path,{method,body:JSON.stringify(body)});
    showMessage(res.message||'تم الحفظ بنجاح',true);
    window.PetroFleetAdminModal.getOrCreateInstance(document.getElementById('crud-modal')).hide();
    e.target.reset();
    await load();
  }
  catch(err){showMessage(err.message,false)}
});
if(token)load();else window.location.replace('/login');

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
</body>
</html>
