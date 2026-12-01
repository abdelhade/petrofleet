<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} | PETROFLEET</title>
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
    .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap10px;margin-bottom:14px}
    input,select{width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius8px;padding9px;background:#fff}
    .hidden{display:none}.error{color:#b91c1c}.success{color:#047857}.badge{border-radius:999px;padding3px 8px;background:#f3f4f6}
    @media(max-width:800px){.shell{grid-template-columns:1fr}aside{display:none}.form-grid{grid-template-columns:1fr}}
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
        <button class="muted" id="reload-btn" type="button">تحديث</button>
        <button class="primary" id="new-btn" type="button">إضافة جديد</button>
      </div>
    </div>
    <div id="message" class="card hidden"></div>
    <form id="crud-form" class="card hidden" style="margin-bottom14px">
      <div class="form-grid" id="form-fields"></div>
      <div class="actions">
        <button class="primary" type="submit">حفظ</button>
        <button class="muted" id="cancel-btn" type="button">إلغاء</button>
      </div>
    </form>
    <div class="card">
      <div class="table-wrap"><table>
        <thead><tr id="table-head"></tr></thead>
        <tbody id="table-body"><tr><td>جاري التحميل...</td></tr></tbody>
      </table></div>
    </div>
  </main>
</div>
<script>
const RESOURCE = @json($resource);
const CURRENT_ROLE = @json(auth()->user()?->getRoleNames()->first());
const API = '/api/v1';
const token = localStorage.getItem('petrofleet_token');
let currentEditId = null;
let rows = [];
const arabicColumns = {
  id:'المعرف', name:'الاسم', billing_type:'نظام الدفع', balance:'الرصيد', credit_limit:'الحد الائتماني',
  status:'الحالة', code:'الكود', latitude:'خط العرض', longitude:'خط الطول',
  geofence_radius_meters:'نطاق الجغرافية', username:'اسم المستخدم', full_name:'الاسم الكامل',
  role:'الدور', company_id:'الشركة', station_id:'المحطة', plate_number:'رقم اللوحة',
  model:'الطراز', phone:'الهاتف', national_id:'الرقم القومي', is_locked:'مقفل',
  price_per_liter:'سعر اللتر', action:'الإجراء', entity_type:'نوع الكيان', entity_id:'معرف الكيان',
  ip_address:'عنوان IP', created_at:'وقت الإنشاء', tag_uid:'كود البطاقة', vehicle_id:'المركبة',
  last_scanned_at:'آخر مسح', available:'الرصيد المتاح', transaction_code:'رقم المعاملة',
  liters:'اللترات', total_amount:'الإجمالي', station_name:'المحطة', transactions:'عدد المعاملات',
  sales:'المبيعات', active_workers:'العمال النشطون', device_id:'الجهاز', started_at:'بداية الشيفت'
};

const config = {
  companies: { endpoint:'/super-admin/companies', columns:['id','name','billing_type','balance','credit_limit','status'], fields:[
    ['name','اسم الشركة','text'],['admin_username','اسم المدير','text'],['admin_password','كلمة مرور المدير','password'],
    ['billing_type','نظام الدفع','select:prepaid,postpaid'],['initial_balance','الرصيد الافتتاحي','number'],['credit_limit','الحد الائتماني','number']
  ], create:'/super-admin/companies' },
  stations: { endpoint:'/super-admin/stations', columns:['id','name','code','latitude','longitude','geofence_radius_meters','status'], fields:[
    ['name','اسم المحطة','text'],['code','كود المحطة','text'],['latitude','خط العرض','number'],['longitude','خط الطول','number'],
    ['geofence_radius_meters','نطاق الجيofence','number'],['city','المدينة','text'],['address','العنوان','text']
  ], create:'/super-admin/stations', update:'/super-admin/stations' },
  users: { endpoint:'/super-admin/users', columns:['id','username','full_name','role','status','company_id','station_id'], fields:[
    ['full_name','الاسم','text'],['status','الحالة','select:active,suspended'],['phone','الهاتف','text']
  ], update:'/super-admin/users' },
  vehicles: { endpoint:'/super-admin/transactions', columns:['id','plate_number','model','status'], fields:[
    ['plate_number','رقمة اللوحة','text'],['model','الطراز','text'],['fuel_type_id','نوع الوقود','number'],['status','الحالة','select:active,suspended']
  ] },
  drivers: { endpoint:'/company/drivers', columns:['id','name','phone','national_id','status','is_locked'], fields:[
    ['name','اسم السائق','text'],['phone','الهاتف','text'],['national_id','الرقم القومي','text'],['pin','PIN','password']
  ], create:'/company/drivers' },
  'fuel-types': { endpoint:'/super-admin/fuel-types', columns:['id','code','name','price_per_liter'], fields:[
    ['price_per_liter','سعر لتر الوقود','number']
  ] },
  'audit-logs': { endpoint:'/super-admin/audit-logs', columns:['id','action','entity_type','entity_id','ip_address','created_at'], fields:[] },
  cards: { endpoint:'/company/cards', columns:['id','tag_uid','status','vehicle_id','last_scanned_at'], fields:[
    ['status','الحالة','select:active,suspended,revoked,lost,replaced'],['reason','السبب','text'],['replacement_tag_uid','UID البديل','text']
  ], update:'/company/cards' },
  wallet: { endpoint:'/company/wallet', columns:['balance','billing_type','credit_limit','available'], fields:[] },
  transactions: { endpoint:'/company/transactions', columns:['id','transaction_code','created_at','plate_number','liters','total_amount','station_name'], fields:[] },
  'station-dashboard': { endpoint:'/station/dashboard', columns:['station_id','transactions','liters','sales','active_workers'], fields:[] },
  'station-workers': { endpoint:'/station/workers', columns:['id','username','full_name','role','status'], fields:[] },
  'station-devices': { endpoint:'/station/transactions', columns:['id','transaction_code','liters','total_amount','created_at'], fields:[] },
  'worker-shift': { endpoint:'/worker/shift', columns:['id','station_id','device_id','started_at','status'], fields:[
    ['device_code','كود جهاز POS','text'],['opening_cash','رصيد بداية الشيفت','number']
  ] },
  'worker-history': { endpoint:'/worker/history', columns:['id','transaction_code','plate_number','liters','total_amount','created_at'], fields:[] }
};

async function api(path, options={}) {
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
    const res=await api(c.endpoint);
    rows=flattenData(res);
    renderTable(c,rows);
  }catch(e){showMessage(e.message,false)}finally{document.getElementById('reload-btn').disabled=false}
}

function renderTable(c,data){
  document.getElementById('table-head').innerHTML=c.columns.map(k=>`<th>${arabicColumns[k]||k}</th>`).join('')+(c.fields.length?'<th>إجراء</th>':'');
  document.getElementById('table-body').innerHTML=data.length?data.map((r,i)=>`
    <tr>${c.columns.map(k=>`<td>${displayValue(r,k)}</td>`).join('')}
    ${c.fields.length?`<td><button class="muted" type="button" onclick="editRow(${i})">تعديل</button></td>`:''}
    </tr>`).join(''):`<tr><td>لا توجد بيانات</td></tr>`;
  if(typeof lucide!=='undefined')lucide.createIcons();
}

function showMessage(text,success=true){
  const el=document.getElementById('message');el.className='card '+(success?'success':'error');
  el.textContent=text;
  setTimeout(()=>el.classList.add('hidden'),5000);
}

function openForm(row=null){
  const c=config[RESOURCE];currentEditId=row?.id??null;
  document.getElementById('crud-form').classList.remove('hidden');
  document.getElementById('form-fields').innerHTML=c.fields.map(([key,label,type])=>{
    if(type.startsWith('select:')){
      const values=type.split(':')[1].split(',');
      return `<label>${label}<select name="${key}">${values.map(v=>`<option value="${v}" ${row?.[key]==v?'selected':''}>${v}</option>`).join('')}</select></label>`;
    }
    return `<label>${label}<input name="${key}" type="${type==='number'?'number':type==='password'?'password':'text'}" value="${row?.[key]??''}" ${key==='plate_number'||key==='name'?'required':''}></label>`;
  }).join('');
}

function editRow(index){openForm(rows[index])}

document.getElementById('new-btn').addEventListener('click',()=>{
  if(!config[RESOURCE].fields.length || ['wallet','transactions','audit-logs','station-dashboard','station-workers','station-devices','worker-history'].includes(RESOURCE))return;
  openForm();
});
document.getElementById('cancel-btn').addEventListener('click',()=>document.getElementById('crud-form').classList.add('hidden'));
document.getElementById('reload-btn').addEventListener('click',load);
document.getElementById('crud-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const c=config[RESOURCE];const fd=new FormData(e.target);const body={};
  fd.forEach((value,key)=>{
    if(value==='')return;
    const item=c.fields.find(([field])=>field===key);
    body[key]=item?.[2]==='number'||item?.[2]==='password'?value:value;
  });
  let path=c.create;let method='POST';
  if(currentEditId && c.update){path=c.update+'/'+currentEditId;method='PATCH';if(RESOURCE==='stations')method='PATCH'}
  try{await api(path,{method,body:JSON.stringify(body)});showMessage('تم الحفظ بنجاح',true);document.getElementById('crud-form').classList.add('hidden');await load()}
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
