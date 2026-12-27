/**
 * PetroFleet Frontend Application
 * Real-time Fleet Fuel Management System
 */

const API_BASE = '/api/v1';

let currentToken = null;
let currentUser = null;
let socket = null;
let unreadNotificationsCount = 0;
let verifiedPosData = null; // Stored payload from /verify-tag
let posGps = { lat: null, lng: null, capturedAt: null };
let pendingPosConfirmation = null;
let companyFuelOptions = [];
let adminFuelOptions = [];
let activeEditRecord = null;

// ----------------------------------------------------
// INITIALIZATION & REAL-TIME SOCKET
// ----------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) window.lucide.createIcons();
  document.querySelectorAll('.modal-layer').forEach(modal => {
    modal.addEventListener('click', event => {
      if (event.target !== modal) return;
      closeModal(modal.id);
    });
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const openModalIds = ['modal-record-edit', 'modal-record-details'];
    const openId = openModalIds.find(id => !document.getElementById(id).classList.contains('hidden'));
    if (!openId) return;
    closeModal(openId);
  });
  currentToken = localStorage.getItem('petrofleet_token');
  if (!currentToken) {
    window.location.replace('/login');
    return;
  }
  initSocket();
  initializeDashboard();
});

async function initializeDashboard() {
  try {
    const response = await authFetch(`${API_BASE}/auth/me`);
    if (!response.success || !response.user?.role) {
      throw new Error('الحساب غير مصرح له بالدخول');
    }

    currentUser = response.user;
    updateContextBanner();
    showRoleView(currentUser.role);
    if (socket && socket.connected) {
      socket.emit('join_channel', {
        role: currentUser.role,
        company_id: currentUser.company_id
      });
    }
  } catch (error) {
    console.error('Dashboard authentication failed:', error);
    localStorage.removeItem('petrofleet_token');
    localStorage.removeItem('petrofleet_user');
    window.location.replace('/login');
  }
}

function initSocket() {
  if (typeof io === 'undefined') {
    console.log('[Socket] Socket.io client not loaded, continuing without live push');
    return;
  }
  try {
    socket = io();

    socket.on('connect', () => {
      console.log('[Socket] Connected to real-time server:', socket.id);
      if (currentUser) {
        socket.emit('join_channel', {
          role: currentUser.role,
          company_id: currentUser.company_id
        });
      }
    });

  // Real-time Event: Fueling Completed
  socket.on('fueling:completed', (tx) => {
    console.log('[Socket Event] Fueling Completed:', tx);
    addNotificationToast({
      title: 'عملية تموين جديدة ناجحة',
      text: `تم تموين سيارة [${tx.plate_number}] بالمحطة (${tx.station_name}) بمبلغ ${tx.total_amount} ج.م (${tx.liters} لتر ${tx.fuel_name})`,
      time: new Date().toLocaleTimeString(),
      isFlagged: tx.is_flagged
    });

    // Auto-refresh active views
    if (currentUser.role === 'super_admin') {
      loadSuperAdminDashboard();
      loadSuperAdminTransactions(false);
    } else if (currentUser.role === 'company_admin' && currentUser.company_id === tx.company_id) {
      loadCompanyDashboard();
      loadCompanyTransactions();
      loadCompanyLedger();
      loadCompanyVehicles();
    }
  });

  // Real-time Event: Security Alert (Geofence Breach)
  socket.on('fueling:flagged_alert', (tx) => {
    console.warn('[Socket Event] Security Alert Flagged:', tx);
    addNotificationToast({
      title: '🚨 تنبيه أمني: خرق النطاق الجغرافي (Geofence Breach)',
      text: `تم رصد عملية للسيارة [${tx.plate_number}] خارج نطاق المحطة (${tx.flag_reason})`,
      time: new Date().toLocaleTimeString(),
      isFlagged: true
    });
  });
  } catch (e) {
    console.warn('[Socket] Could not initialize socket connection:', e);
  }
}

function addNotificationToast(item) {
  unreadNotificationsCount++;
  const badge = document.getElementById('notification-badge');
  badge.textContent = unreadNotificationsCount;
  badge.classList.remove('hidden');

  const list = document.getElementById('notification-list');
  const emptyNote = list.querySelector('.text-slate-500');
  if (emptyNote) emptyNote.remove();

  const toast = document.createElement('div');
  toast.className = `p-2.5 rounded-xl border text-xs flex flex-col gap-1 transition ${
    item.isFlagged 
      ? 'bg-amber-50 border-amber-300 text-amber-900' 
      : 'bg-neutral-50 border-neutral-200 text-neutral-900'
  }`;
  toast.innerHTML = `
    <div class="flex items-center justify-between font-bold">
      <span class="flex items-center gap-1.5">
        <span class="w-1.5 h-1.5 rounded-full ${item.isFlagged ? 'bg-amber-600' : 'bg-[#0047AB]'}"></span>
        ${item.title}
      </span>
      <span class="text-[10px] text-neutral-500 font-mono">${item.time}</span>
    </div>
    <p class="text-[11px] text-neutral-700">${item.text}</p>
  `;
  list.prepend(toast);

  // Play brief alert sound or haptic feedback simulation
  if (navigator.vibrate) navigator.vibrate(100);
}

function toggleNotificationDrawer() {
  const drawer = document.getElementById('notification-drawer');
  drawer.classList.toggle('hidden');
  drawer.classList.toggle('flex');
  if (!drawer.classList.contains('hidden')) {
    unreadNotificationsCount = 0;
    document.getElementById('notification-badge').classList.add('hidden');
  }
}

function updateContextBanner() {
  const nameEl = document.getElementById('current-user-name');
  const roleBadge = document.getElementById('current-user-role-badge');
  const subEl = document.getElementById('current-user-sub');
  const avatarEl = document.getElementById('user-avatar');
  const balCard = document.getElementById('header-balance-card');
  const balTitle = document.getElementById('header-balance-title');
  const balVal = document.getElementById('header-balance-value');

  nameEl.textContent = currentUser.full_name;

  if (currentUser.role === 'super_admin') {
    avatarEl.textContent = 'SA';
    avatarEl.className = 'w-12 h-12 rounded-xl bg-[#0047AB] text-white flex items-center justify-center text-lg font-black shadow-sm';
    roleBadge.textContent = 'صاحب النظام (Super Admin)';
    roleBadge.className = 'px-2.5 py-0.5 text-xs font-bold rounded-md bg-white/10 text-amber-300 border border-white/15';
    subEl.textContent = 'تحكم شامل في كافة الشركات، المحطات، والتسعير';
    balTitle.textContent = 'مبيعات النظام اليوم';
  } else if (currentUser.role === 'company_admin') {
    avatarEl.textContent = 'CA';
    avatarEl.className = 'w-12 h-12 rounded-xl bg-[#0047AB] text-white flex items-center justify-center text-lg font-black shadow-sm';
    roleBadge.textContent = `مدير أسطول (${currentUser.company_name})`;
    roleBadge.className = 'px-2.5 py-0.5 text-xs font-bold rounded-md bg-white/10 text-sky-300 border border-white/15';
    subEl.textContent = `نظام المحاسبة: ${currentUser.billing_type === 'prepaid' ? 'مسبق الدفع (Prepaid)' : 'آجل بحد ائتماني (Postpaid)'}`;
    balTitle.textContent = currentUser.billing_type === 'prepaid' ? 'الرصيد المتبقي المتاح' : 'الرصيد / الذمة الحالية';
  } else if (['attendant', 'worker', 'station_admin'].includes(currentUser.role)) {
    avatarEl.textContent = 'POS';
    avatarEl.className = 'w-12 h-12 rounded-xl bg-[#0047AB] text-white flex items-center justify-center text-sm font-black shadow-sm';
    roleBadge.textContent = `عامل محطة (${currentUser.station_name})`;
    roleBadge.className = 'px-2.5 py-0.5 text-xs font-bold rounded-md bg-white/10 text-amber-300 border border-white/15';
    subEl.textContent = 'واجهة التموين والتحقق الميداني من شرائح NFC';
    balTitle.textContent = 'المحطة المعينة';
    balVal.textContent = currentUser.station_name;
  }
}

function showRoleView(role) {
  document.querySelectorAll('.view-section').forEach(s => s.classList.add('hidden'));

  if (role === 'super_admin') {
    document.getElementById('view-super-admin').classList.remove('hidden');
    const companyId = document.body.dataset.companyId;
    if (companyId) {
      document.getElementById('admin-overview-kpis').classList.add('hidden');
      document.getElementById('admin-main-tabs').classList.add('hidden');
      document.getElementById('sa-companies-list-view').classList.add('hidden');
      document.getElementById('company-detail-page').classList.remove('hidden');
      document.getElementById('company-detail-loading').classList.remove('hidden');
      openCompanyView(companyId);
      return;
    }
    loadSuperAdminDashboard();
    loadSuperAdminCompanies();
    loadSuperAdminStations();
    loadSuperAdminFuel();
    loadSuperAdminTransactions(false);
  } else if (role === 'company_admin') {
    document.getElementById('view-company-admin').classList.remove('hidden');
    loadCompanyDashboard();
    loadCompanyFuelTypes();
    loadCompanyVehicles();
    loadCompanyDrivers();
    loadCompanyTransactions();
    loadCompanyLedger();
  } else if (role === 'station_admin') {
    window.location.replace('/station/dashboard');
    return;
  } else if (['attendant', 'worker'].includes(role)) {
    document.getElementById('view-attendant').classList.remove('hidden');
    initAttendantPos();
  }

  if (window.lucide) window.lucide.createIcons();
}

// Helper for authenticated API calls
async function authFetch(url, options = {}) {
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
  const headers = {
    'Accept': 'application/json',
    'Authorization': `Bearer ${currentToken}`,
    ...(options.headers || {})
  };
  if (!isFormData && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }
  const res = await fetch(url, { ...options, headers });
  if (res.status === 401) {
    localStorage.removeItem('petrofleet_token');
    localStorage.removeItem('petrofleet_user');
    window.location.replace('/login');
  }

  const contentType = res.headers.get('content-type') || '';
  if (!contentType.toLowerCase().includes('application/json')) {
    if (res.redirected && new URL(res.url).pathname === '/login') {
      localStorage.removeItem('petrofleet_token');
      localStorage.removeItem('petrofleet_user');
      window.location.replace('/login');
    }
    throw new Error('تعذر الاتصال بالخادم. حدّث الصفحة ثم أعد المحاولة.');
  }

  let data;
  try {
    data = await res.json();
  } catch {
    throw new Error('تعذر قراءة رد الخادم. حاول مرة أخرى.');
  }
  if (data?.message && /SQLSTATE|Integrity constraint|Duplicate entry|UNIQUE constraint/i.test(String(data.message))) {
    data.message = 'تعذر إكمال العملية. راجع البيانات ثم أعد المحاولة.';
  }
  return data;
}

async function handleLogout(event) {
  event.preventDefault();
  const form = event.currentTarget;
  try {
    if (currentToken) {
      await fetch(`${API_BASE}/auth/logout`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Authorization': `Bearer ${currentToken}` }
      });
    }
  } catch (error) {
    console.error('Logout token revocation failed:', error);
  } finally {
    localStorage.removeItem('petrofleet_token');
    localStorage.removeItem('petrofleet_user');
    localStorage.removeItem('petrofleet_persona');
    form.submit();
  }
}

// ----------------------------------------------------
// 1. SUPER ADMIN CONTROLLER
// ----------------------------------------------------
let currentViewedCompanyId = null;

function switchAdminTab(tabKey) {
  document.querySelectorAll('.admin-tab-btn').forEach(b => {
    b.className = 'admin-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap';
  });
  document.querySelectorAll('.admin-tab-content').forEach(c => c.classList.add('hidden'));

  document.getElementById(`admin-tab-${tabKey}`).className = 'admin-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap';
  document.getElementById(`admin-content-${tabKey}`).classList.remove('hidden');

  if (tabKey === 'companies') {
    closeCompanyView();
  }

  if (window.lucide) window.lucide.createIcons();
}

async function loadSuperAdminDashboard() {
  try {
    const res = await authFetch(`${API_BASE}/super-admin/dashboard`);
    if (!res.success) return;

    const d = res.data;
    document.getElementById('sa-total-companies').textContent = d.companies.total_companies || 0;
    document.getElementById('sa-active-companies').textContent = `${d.companies.active_companies || 0} شركة نشطة`;
    document.getElementById('sa-total-stations').textContent = d.stations || 0;
    document.getElementById('sa-today-liters').textContent = `${Number(d.today.liters_today).toLocaleString('en-US', { minimumFractionDigits: 1 })} L`;
    document.getElementById('sa-today-tx-count').textContent = `${d.today.tx_count_today} عملية تموين`;
    document.getElementById('sa-flagged-count').textContent = d.today.flagged_today || 0;

    document.getElementById('header-balance-value').textContent = `${Number(d.today.revenue_today).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م`;
  } catch (err) {
    console.error('Load SA Dashboard Error:', err);
  }
}

async function loadSuperAdminCompanies() {
  try {
    const res = await authFetch(`${API_BASE}/super-admin/companies`);
    if (!res.success) return;

    const tbody = document.getElementById('sa-companies-table-body');
    tbody.innerHTML = '';

    res.data.forEach(c => {
      const tr = document.createElement('tr');
      tr.className = 'hover:bg-blue-50/40 transition cursor-pointer';
      tr.onclick = () => openCompanyView(c.id);
      tr.innerHTML = `
        <td class="p-3.5 font-bold text-[#0047AB] hover:underline">
          ${c.name}
          <div class="text-[10px] text-neutral-500 font-normal no-underline">مدير الحساب: ${c.admin_username || '-'}</div>
        </td>
        <td class="p-3.5">
          <span class="px-2 py-0.5 rounded text-[11px] font-bold ${c.billing_type === 'prepaid' ? 'bg-blue-50 text-[#0047AB] border border-blue-200' : 'bg-amber-50 text-amber-800 border border-amber-200'}">
            ${c.billing_type === 'prepaid' ? 'مسبق الدفع (Prepaid)' : 'آجل (Credit Limit)'}
          </span>
        </td>
        <td class="p-3.5 font-bold ${Number(c.balance) < 0 ? 'text-amber-700 font-mono' : 'text-neutral-900 font-mono'}">
          ${Number(c.balance).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م
        </td>
        <td class="p-3.5 font-mono text-neutral-600">
          ${Number(c.credit_limit).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م
        </td>
        <td class="p-3.5">${c.vehicle_count} سيارة</td>
        <td class="p-3.5">${c.driver_count} سائق</td>
        <td class="p-3.5">
          <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${c.status === 'active' ? 'bg-neutral-900 text-white' : 'bg-amber-100 text-amber-800 border border-amber-300'}">
            ${c.status === 'active' ? 'نشط' : 'موقوف'}
          </span>
        </td>
        <td class="p-3.5 text-center"></td>
      `;
      addRowActions(tr, [
        { label: 'عرض', tone: 'primary', action: () => openCompanyView(c.id) },
        { label: 'تعديل', tone: 'neutral', action: () => openRecordEditModal('company', c) },
        { label: c.status === 'active' ? 'تعطيل' : 'تفعيل', tone: 'neutral', action: () => toggleCompanyStatusFromDashboard(c) },
        { label: 'حذف', tone: 'neutral', action: () => archiveCompanyFromDashboard(c) },
        { label: 'تغذية رصيد', tone: 'neutral', action: () => openDepositModal(c.id, c.name) }
      ]);
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load SA Companies Error:', err);
  }
}

async function archiveCompanyFromDashboard(company) {
  if (!window.confirm(`سيتم حذف "${company.name}" من قائمة الشركات الحالية وأرشفتها مع بياناتها المالية والتشغيلية. يمكن استعادتها لاحقًا. هل تريد المتابعة؟`)) {
    return;
  }

  try {
    const response = await authFetch(`${API_BASE}/super-admin/companies/${company.id}`, {
      method: 'DELETE'
    });
    if (!response.success) {
      alert(response.message || 'تعذر أرشفة الشركة');
      return;
    }

    alert(response.message || 'تمت أرشفة الشركة بنجاح');
    if (Number(document.body.dataset.companyId) === Number(company.id)) {
      window.location.assign('/admin/companies/archived');
      return;
    }
    loadSuperAdminCompanies();
    loadSuperAdminDashboard();
  } catch (error) {
    alert(error.message || 'تعذر أرشفة الشركة');
  }
}

async function toggleCompanyStatusFromDashboard(company) {
  const status = company.status === 'active' ? 'suspended' : 'active';
  const action = status === 'suspended' ? 'تعطيل' : 'تفعيل';
  if (!window.confirm(`هل تريد ${action} الشركة "${company.name}"؟`)) {
    return;
  }

  try {
    const response = await authFetch(`${API_BASE}/super-admin/companies/${company.id}`, {
      method: 'PATCH',
      body: JSON.stringify({ status })
    });
    if (!response.success) {
      alert(response.message || `تعذر ${action} الشركة`);
      return;
    }

    alert(response.message || `تم ${action} الشركة بنجاح`);
    if (Number(document.body.dataset.companyId) === Number(company.id)) {
      await openCompanyView(company.id);
      return;
    }
    loadSuperAdminCompanies();
  } catch (error) {
    alert(error.message || `تعذر ${action} الشركة`);
  }
}

async function openCompanyView(companyId) {
  const parsedCompanyId = Number(companyId);
  if (!Number.isInteger(parsedCompanyId) || parsedCompanyId < 1) {
    alert('رقم الشركة غير صحيح');
    return;
  }
  if (Number(document.body.dataset.companyId) !== parsedCompanyId) {
    window.location.assign(`/admin/companies/${parsedCompanyId}`);
    return;
  }

  try {
    const res = await authFetch(`${API_BASE}/super-admin/companies/${parsedCompanyId}`);
    if (!res.success) {
      document.getElementById('company-detail-loading').classList.add('hidden');
      const error = document.getElementById('company-detail-error');
      error.textContent = res.message || 'تعذر تحميل بيانات الشركة';
      error.classList.remove('hidden');
      return;
    }

    currentViewedCompanyId = parsedCompanyId;
    const { company, stats, vehicles, drivers, transactions, ledger } = res.data;

    document.getElementById('company-detail-error').classList.add('hidden');
    document.getElementById('company-detail-loading').classList.add('hidden');
    document.title = `${company.name} | تفاصيل الشركة | PETROFLEET`;

    document.getElementById('cd-name').textContent = company.name;
    document.getElementById('cd-billing-badge').textContent = company.billing_type === 'prepaid' ? 'مسبق الدفع' : 'آجل';
    document.getElementById('cd-status-badge').textContent = company.is_archived
      ? 'مؤرشفة'
      : (company.status === 'active' ? 'نشط' : 'موقوف');
    document.getElementById('cd-status-badge').className = !company.is_archived && company.status === 'active'
      ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-neutral-900 text-white'
      : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300';
    document.getElementById('cd-meta').textContent = `مدير الأسطول: ${company.admin_name || '-'} (${company.admin_username || '-'})`;

    document.getElementById('cd-btn-deposit').onclick = () => openDepositModal(company.id, company.name);
    document.getElementById('cd-btn-edit').onclick = () => openRecordEditModal('company', company);
    const archived = Boolean(company.is_archived);
    const toggleStatusButton = document.getElementById('cd-btn-toggle-status');
    const nextAction = company.status === 'active' ? 'تعطيل' : 'تفعيل';
    toggleStatusButton.classList.toggle('hidden', archived);
    toggleStatusButton.setAttribute('aria-label', `${nextAction} الشركة`);
    toggleStatusButton.title = `${nextAction} الشركة`;
    toggleStatusButton.innerHTML = `<i class="fa-solid ${company.status === 'active' ? 'fa-ban' : 'fa-circle-check'}" aria-hidden="true"></i>`;
    toggleStatusButton.onclick = () => toggleCompanyStatusFromDashboard(company);
    document.getElementById('cd-btn-archive').classList.toggle('hidden', archived);
    document.getElementById('cd-btn-archive').onclick = () => archiveCompanyFromDashboard(company);
    document.getElementById('cd-btn-edit').classList.toggle('hidden', archived);
    document.getElementById('cd-btn-deposit').classList.toggle('hidden', archived);

    document.getElementById('cd-balance').textContent = `${Number(company.balance).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م`;
    document.getElementById('cd-credit-limit').textContent = `الحد الائتماني: ${Number(company.credit_limit).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م`;
    document.getElementById('cd-month-liters').textContent = `${Number(stats.month_liters).toLocaleString('en-US', { minimumFractionDigits: 1 })} L`;
    document.getElementById('cd-month-cost').textContent = `${Number(stats.month_cost).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م`;
    document.getElementById('cd-vehicles-count').textContent = stats.vehicles_count;
    document.getElementById('cd-nfc-count').textContent = `${stats.active_nfc_tags} NFC مفعلة`;
    document.getElementById('cd-drivers-count').textContent = stats.drivers_count;
    document.getElementById('cd-tx-count').textContent = `${stats.month_tx_count} عملية هذا الشهر`;

    // Vehicles table
    const vBody = document.getElementById('cd-vehicles-body');
    vBody.innerHTML = vehicles.length ? vehicles.map(v => `
      <tr class="hover:bg-neutral-50">
        <td class="p-3 font-bold text-neutral-900">${v.plate_number}</td>
        <td class="p-3">${v.model}</td>
        <td class="p-3"><span class="px-2 py-0.5 rounded bg-blue-50 text-[#0047AB] font-bold">${v.fuel_name || '-'}</span></td>
        <td class="p-3 font-mono">${v.tag_uid || '<span class="text-neutral-400">غير مربوط</span>'}</td>
        <td class="p-3 font-mono">${Number(v.daily_limit_liters)} L</td>
        <td class="p-3 font-mono">${Number(v.monthly_limit_liters)} L</td>
        <td class="p-3 font-mono font-bold text-amber-700">${Number(v.consumed_month_liters).toFixed(1)} L</td>
        <td class="p-3 text-center"></td>
      </tr>
    `).join('') : '<tr><td colspan="8" class="p-4 text-center text-neutral-400">لا توجد سيارات مسجلة</td></tr>';
    vBody.querySelectorAll('tr').forEach((row, index) => {
      const vehicle = vehicles[index];
      if (vehicle) addRowActions(row, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`السيارة ${vehicle.plate_number}`, [
          ['رقم اللوحة', vehicle.plate_number], ['الموديل', vehicle.model], ['نوع الوقود', vehicle.fuel_name],
          ['رقم NFC', vehicle.tag_uid || 'غير مربوط'], ['حد العملية', `${vehicle.max_liters_per_tx} لتر`],
          ['الحد اليومي', `${vehicle.daily_limit_liters} لتر`], ['الحد الشهري', `${vehicle.monthly_limit_liters} لتر`],
          ['السائقون المصرح لهم', vehicle.whitelisted_driver_names || '—'],
          ['الحالة', vehicle.status === 'active' ? 'نشطة' : 'موقوفة']
        ]) },
        { label: 'تعديل', tone: 'neutral', action: () => openRecordEditModal('adminVehicle', vehicle) }
      ]);
    });

    // Drivers table
    const dBody = document.getElementById('cd-drivers-body');
    dBody.innerHTML = drivers.length ? drivers.map(d => `
      <tr class="hover:bg-neutral-50">
        <td class="p-3 font-bold text-neutral-900">${d.name}</td>
        <td class="p-3 font-mono">${d.phone || '-'}</td>
        <td class="p-3">${d.is_locked ? '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">مقفل</span>' : '<span class="px-2 py-0.5 rounded bg-neutral-900 text-white font-bold text-[10px]">نشط</span>'}</td>
        <td class="p-3 font-mono font-bold">${d.total_trips || 0}</td>
        <td class="p-3 text-center"></td>
      </tr>
    `).join('') : '<tr><td colspan="5" class="p-4 text-center text-neutral-400">لا يوجد سائقون مسجلون</td></tr>';
    dBody.querySelectorAll('tr').forEach((row, index) => {
      const driver = drivers[index];
      if (driver) addRowActions(row, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`السائق ${driver.name}`, [
          ['الاسم', driver.name], ['الهاتف', driver.phone || '-'], ['الرقم القومي', driver.national_id || '-'],
          ['المركبات المصرح بها', driver.whitelisted_vehicle_names || 'لا توجد سيارات معينة'],
          ['الحالة', driver.is_locked ? 'مقفل' : (driver.status === 'active' ? 'نشط' : 'موقوف')],
          ['عدد الرحلات', driver.total_trips || 0]
        ]) },
        { label: 'تعديل', tone: 'neutral', action: () => openRecordEditModal('adminDriver', { ...driver, company_id: companyId, _companyVehicles: vehicles }) }
      ]);
    });

    // Transactions table
    const tBody = document.getElementById('cd-transactions-body');
    tBody.innerHTML = transactions.length ? transactions.map(tx => `
      <tr class="hover:bg-neutral-50">
        <td class="p-3 font-mono font-bold">${tx.transaction_code}</td>
        <td class="p-3 text-neutral-500">${new Date(tx.created_at).toLocaleString('ar-EG')}</td>
        <td class="p-3">${tx.station_name || '-'}</td>
        <td class="p-3 font-bold text-[#0047AB]">${tx.plate_number || '-'}</td>
        <td class="p-3">${tx.driver_name || '-'}</td>
        <td class="p-3 font-mono font-bold">${Number(tx.liters).toFixed(1)} L</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(tx.total_amount).toFixed(2)} ج.م</td>
        <td class="p-3 text-center"></td>
      </tr>
    `).join('') : '<tr><td colspan="8" class="p-4 text-center text-neutral-400">لا توجد عمليات مسجلة</td></tr>';
    tBody.querySelectorAll('tr').forEach((row, index) => {
      const transaction = transactions[index];
      if (transaction) addRowActions(row, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`عملية ${transaction.transaction_code}`, [
          ['كود العملية', transaction.transaction_code], ['التاريخ', new Date(transaction.created_at).toLocaleString('ar-EG')],
          ['المحطة', transaction.station_name || '-'], ['السيارة', transaction.plate_number || '-'],
          ['السائق', transaction.driver_name || '-'], ['الوقود', transaction.fuel_type_name || '-'],
          ['الكمية', `${transaction.liters} لتر`], ['الإجمالي', `${transaction.total_amount} ج.م`]
        ]) }
      ]);
    });

    // Ledger table
    const lBody = document.getElementById('cd-ledger-body');
    lBody.innerHTML = ledger.length ? ledger.map(l => `
      <tr class="hover:bg-neutral-50">
        <td class="p-3 text-neutral-500">${new Date(l.created_at).toLocaleString('ar-EG')}</td>
        <td class="p-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${l.entry_type === 'credit' ? 'bg-blue-50 text-[#0047AB]' : 'bg-amber-50 text-amber-800'}">${l.entry_type === 'credit' ? 'إيداع' : 'خصم'}</span></td>
        <td class="p-3 font-mono font-bold ${l.entry_type === 'credit' ? 'text-[#0047AB]' : 'text-amber-700'}">${l.entry_type === 'credit' ? '+' : '-'}${Number(l.amount).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(l.balance_after).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م</td>
        <td class="p-3">${l.description}</td>
        <td class="p-3 text-center"></td>
      </tr>
    `).join('') : '<tr><td colspan="6" class="p-4 text-center text-neutral-400">لا توجد قيود مالية</td></tr>';
    lBody.querySelectorAll('tr').forEach((row, index) => {
      const entry = ledger[index];
      if (entry) addRowActions(row, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails('تفاصيل القيد المالي', [
          ['التاريخ', new Date(entry.created_at).toLocaleString('ar-EG')],
          ['النوع', entry.entry_type === 'credit' ? 'إيداع' : 'خصم'],
          ['المبلغ', `${entry.amount} ج.م`], ['الرصيد بعد القيد', `${entry.balance_after} ج.م`],
          ['البيان', entry.description || '-']
        ]) }
      ]);
    });

    switchCompanyDetailTab('vehicles');
    if (window.lucide) window.lucide.createIcons();
  } catch (err) {
    console.error('Open Company View Error:', err);
    document.getElementById('company-detail-loading').classList.add('hidden');
    const error = document.getElementById('company-detail-error');
    error.textContent = err.message || 'تعذر تحميل بيانات الشركة';
    error.classList.remove('hidden');
  }
}

function closeCompanyView() {
  window.location.assign(currentUser?.role === 'super_admin' ? '/admin' : '/dashboard');
}

function switchCompanyDetailTab(tabKey) {
  document.querySelectorAll('.cd-tab-btn').forEach(b => {
    b.className = 'cd-tab-btn px-4 py-2 text-xs font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap';
  });
  document.querySelectorAll('.cd-tab-content').forEach(c => c.classList.add('hidden'));

  const btn = document.getElementById(`cd-tab-${tabKey}`);
  const content = document.getElementById(`cd-content-${tabKey}`);
  if (btn) btn.className = 'cd-tab-btn px-4 py-2 text-xs font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap';
  if (content) content.classList.remove('hidden');
}

function openDepositModal(companyId, companyName) {
  document.getElementById('deposit-company-id').value = companyId;
  document.getElementById('deposit-company-name').textContent = companyName;
  document.getElementById('deposit-amount').value = '';
  openModal('modal-deposit');
}

async function submitDeposit(e) {
  e.preventDefault();
  const companyId = document.getElementById('deposit-company-id').value;
  const amount = document.getElementById('deposit-amount').value;
  const description = document.getElementById('deposit-desc').value;

  const res = await authFetch(`${API_BASE}/super-admin/companies/${companyId}/deposit`, {
    method: 'POST',
    body: JSON.stringify({ amount, description })
  });

  if (res.success) {
    alert(res.message);
    closeModal('modal-deposit');
    loadSuperAdminCompanies();
    loadSuperAdminDashboard();
    if (currentViewedCompanyId === Number(companyId)) {
      openCompanyView(companyId);
    }
  } else {
    alert(res.message);
  }
}

async function submitAddCompany(e) {
  e.preventDefault();
  const payload = {
    name: document.getElementById('comp-name').value,
    billing_type: document.getElementById('comp-billing').value,
    initial_balance: document.getElementById('comp-initial-balance').value,
    credit_limit: document.getElementById('comp-initial-balance').value,
    admin_username: document.getElementById('comp-admin-user').value,
    admin_password: document.getElementById('comp-admin-pass').value
  };

  const res = await authFetch(`${API_BASE}/super-admin/companies`, {
    method: 'POST',
    body: JSON.stringify(payload)
  });

  if (res.success) {
    alert(res.message);
    closeModal('modal-add-company');
    document.getElementById('form-add-company').reset();
    loadSuperAdminCompanies();
    loadSuperAdminDashboard();
  } else {
    alert(res.message);
  }
}

async function loadSuperAdminStations() {
  try {
    const res = await authFetch(`${API_BASE}/super-admin/stations`);
    if (!res.success) return;

    const grid = document.getElementById('sa-stations-grid');
    grid.innerHTML = '';

    const select = document.getElementById('attendant-station-select');
    if (select) select.innerHTML = '';

    res.data.forEach(st => {
      if (select) {
        const opt = document.createElement('option');
        opt.value = st.id;
        opt.textContent = `${st.name} (${st.city})`;
        select.appendChild(opt);
      }

      const card = document.createElement('div');
      card.className = 'bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm space-y-3';
      card.innerHTML = `
        <div class="flex items-start justify-between">
          <div>
            <h4 class="font-bold text-neutral-900 text-sm">${st.name}</h4>
            <span class="text-[11px] text-[#0047AB] font-mono font-bold">${st.code}</span>
          </div>
          <span class="px-2 py-0.5 rounded text-[10px] font-bold ${st.status === 'active' ? 'bg-neutral-900 text-white' : 'bg-amber-100 text-amber-800'}">
            ${st.status === 'active' ? 'نشطة' : 'متوقفة'}
          </span>
        </div>

        <div class="text-xs text-neutral-600 space-y-1">
          <div class="flex items-center gap-1.5">
            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#0047AB]"></i>
            <span>${st.city} - ${st.address || 'طريق رئيسي'}</span>
          </div>
          <div class="flex items-center gap-1.5 font-mono text-[11px] text-neutral-500">
            <span>GPS: ${Number(st.latitude).toFixed(4)}, ${Number(st.longitude).toFixed(4)}</span>
            <span class="text-amber-700 font-bold">(نطاق: ${st.geofence_radius_meters}م)</span>
          </div>
        </div>

        <div class="pt-2 border-t border-neutral-200 flex items-center justify-between text-xs">
          <span class="text-neutral-500">العمال المرتبطون: <strong class="text-neutral-900">${st.attendants_count}</strong></span>
          <span class="text-neutral-500">المبيعات: <strong class="text-[#0047AB]">${Number(st.total_station_sales).toLocaleString('en-US')} ج.م</strong></span>
        </div>
      `;
      addCardActions(card, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`المحطة ${st.name}`, [
          ['اسم المحطة', st.name], ['الكود', st.code], ['المدينة', st.city],
          ['العنوان', st.address || '-'], ['الإحداثيات', `${st.latitude}, ${st.longitude}`],
          ['نطاق التحقق', `${st.geofence_radius_meters} متر`],
          ['الحالة', st.status === 'active' ? 'نشطة' : 'متوقفة'],
          ['العمال المرتبطون', st.attendants_count], ['إجمالي المبيعات', `${st.total_station_sales || 0} ج.م`]
        ]) },
        { label: 'تعديل', tone: 'neutral', action: () => openRecordEditModal('station', st) }
      ]);
      grid.appendChild(card);
    });

    if (window.lucide) window.lucide.createIcons();
  } catch (err) {
    console.error('Load Stations Error:', err);
  }
}

async function submitAddStation(e) {
  e.preventDefault();
  const payload = {
    name: document.getElementById('station-name').value,
    code: document.getElementById('station-code').value,
    latitude: document.getElementById('station-lat').value,
    longitude: document.getElementById('station-lng').value,
    geofence_radius_meters: document.getElementById('station-radius').value
  };

  const res = await authFetch(`${API_BASE}/super-admin/stations`, {
    method: 'POST',
    body: JSON.stringify(payload)
  });

  if (res.success) {
    alert(res.message);
    closeModal('modal-add-station');
    document.getElementById('form-add-station').reset();
    loadSuperAdminStations();
  } else {
    alert(res.message);
  }
}

async function submitAddAttendant(e) {
  e.preventDefault();
  const payload = {
    station_id: document.getElementById('attendant-station-select').value,
    full_name: document.getElementById('attendant-fullname').value,
    username: document.getElementById('attendant-username').value,
    password: document.getElementById('attendant-password').value
  };

  const res = await authFetch(`${API_BASE}/super-admin/attendants`, {
    method: 'POST',
    body: JSON.stringify(payload)
  });

  if (res.success) {
    alert(res.message);
    closeModal('modal-add-attendant');
    document.getElementById('form-add-attendant').reset();
    loadSuperAdminStations();
  } else {
    alert(res.message);
  }
}

async function loadSuperAdminFuel() {
  try {
    const res = await authFetch(`${API_BASE}/super-admin/fuel-types`);
    if (!res.success) return;

    adminFuelOptions = res.data.fuels;
    const grid = document.getElementById('sa-fuel-types-grid');
    grid.innerHTML = '';

    res.data.fuels.forEach(f => {
      const card = document.createElement('div');
      card.className = 'bg-white border border-neutral-200 rounded-2xl p-4 shadow-sm space-y-3';
      card.innerHTML = `
        <div class="flex items-center justify-between">
          <span class="font-bold text-base text-neutral-900">${f.name}</span>
          <span class="text-xs px-2 py-0.5 rounded bg-neutral-900 text-white font-mono">${f.code}</span>
        </div>
        <div class="text-3xl font-black text-[#0047AB] font-mono">
          ${Number(f.price_per_liter).toFixed(2)} <span class="text-xs font-normal text-neutral-500">ج.م / لتر</span>
        </div>
      `;
      addCardActions(card, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`سعر ${f.name}`, [
          ['نوع الوقود', f.name], ['الكود', f.code], ['السعر الحالي', `${Number(f.price_per_liter).toFixed(2)} ج.م / لتر`]
        ]) },
        { label: 'تعديل السعر', tone: 'neutral', action: () => openRecordEditModal('fuel', f) }
      ]);
      grid.appendChild(card);
    });

    const hTable = document.getElementById('sa-fuel-history-table');
    hTable.innerHTML = '';
    res.data.history.forEach(h => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="py-2 font-bold text-neutral-900">${h.fuel_name}</td>
        <td class="py-2 text-[#0047AB] font-mono font-bold">${Number(h.price_per_liter).toFixed(2)} ج.م</td>
        <td class="py-2 text-[11px] text-neutral-500">${new Date(h.effective_from).toLocaleString('ar-EG')}</td>
        <td class="py-2 text-[11px] text-neutral-700">${h.changed_by_name || 'المدير التنفيذي'}</td>
        <td class="py-2 text-center"></td>
      `;
      addRowActions(tr, [{
        label: 'عرض',
        tone: 'primary',
        action: () => showRecordDetails(`تغيير سعر ${h.fuel_name}`, [
          ['نوع الوقود', h.fuel_name], ['السعر', `${Number(h.price_per_liter).toFixed(2)} ج.م / لتر`],
          ['ساري من', new Date(h.effective_from).toLocaleString('ar-EG')],
          ['تم التعديل بواسطة', h.changed_by_name || 'المدير التنفيذي']
        ])
      }]);
      hTable.appendChild(tr);
    });
  } catch (err) {
    console.error('Load Fuel Error:', err);
  }
}

async function loadSuperAdminTransactions(flaggedOnly = false) {
  try {
    const url = flaggedOnly 
      ? `${API_BASE}/super-admin/transactions?is_flagged=true` 
      : `${API_BASE}/super-admin/transactions`;
    
    const res = await authFetch(url);
    if (!res.success) return;

    const tbody = document.getElementById('sa-transactions-table-body');
    tbody.innerHTML = '';

    res.data.forEach(tx => {
      const tr = document.createElement('tr');
      tr.className = `hover:bg-neutral-50 transition ${tx.is_flagged ? 'bg-amber-50/70' : ''}`;
      tr.innerHTML = `
        <td class="p-3 font-mono text-[11px] font-bold text-neutral-700">${tx.transaction_code}</td>
        <td class="p-3 text-[11px] text-neutral-500">${new Date(tx.created_at).toLocaleString('ar-EG')}</td>
        <td class="p-3 font-bold text-neutral-900">${tx.company_name}</td>
        <td class="p-3 font-bold text-[#0047AB]">
          ${tx.plate_number}
          <div class="text-[10px] text-neutral-500 font-normal">${tx.vehicle_model}</div>
        </td>
        <td class="p-3 text-neutral-700">
          ${tx.station_name}
          <div class="text-[10px] text-neutral-500">${tx.attendant_name}</div>
        </td>
        <td class="p-3 text-neutral-700">${tx.driver_name}</td>
        <td class="p-3 font-semibold text-neutral-800">${tx.fuel_type_name}</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(tx.liters).toFixed(1)} L</td>
        <td class="p-3 font-mono font-bold text-[#0047AB]">${Number(tx.total_amount).toFixed(2)} ج.م</td>
        <td class="p-3">
          ${tx.is_flagged 
            ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300" title="${tx.flag_reason}">خارج النطاق ⚠️ (${Math.round(tx.distance_to_station_meters)}م)</span>` 
            : `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-neutral-900 text-white">مطابق ✓ (${Math.round(tx.distance_to_station_meters || 10)}م)</span>`}
        </td>
        <td class="p-2 text-center"></td>
      `;
      addRowActions(tr, [{
        label: 'عرض',
        tone: 'primary',
        action: () => showRecordDetails(`عملية ${tx.transaction_code}`, [
          ['كود العملية', tx.transaction_code], ['التاريخ', new Date(tx.created_at).toLocaleString('ar-EG')],
          ['الشركة', tx.company_name], ['المركبة', `${tx.plate_number} - ${tx.vehicle_model}`],
          ['المحطة', tx.station_name], ['العامل', tx.attendant_name], ['السائق', tx.driver_name],
          ['الوقود', tx.fuel_type_name], ['الكمية', `${tx.liters} لتر`],
          ['الإجمالي', `${tx.total_amount} ج.م`],
          ['حالة النطاق', tx.is_flagged ? `تنبيه: ${tx.flag_reason || 'خارج النطاق'}` : 'مطابق']
        ])
      }]);
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load SA Transactions Error:', err);
  }
}

// ----------------------------------------------------
// 2. COMPANY ADMIN CONTROLLER
// ----------------------------------------------------
function switchCompanyTab(tabKey) {
  document.querySelectorAll('.company-tab-btn').forEach(b => {
    b.className = 'company-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold text-neutral-600 hover:bg-neutral-200/60 hover:text-neutral-900 whitespace-nowrap transition';
  });
  document.querySelectorAll('.company-tab-content').forEach(c => c.classList.add('hidden'));

  document.getElementById(`company-tab-${tabKey}`).className = 'company-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold bg-[#0047AB] text-white shadow-xs whitespace-nowrap transition';
  document.getElementById(`company-content-${tabKey}`).classList.remove('hidden');

  if (window.lucide) window.lucide.createIcons();
}

async function loadCompanyDashboard() {
  try {
    const res = await authFetch(`${API_BASE}/company/dashboard`);
    if (!res.success) return;

    const { company, fleet, monthUsage } = res.data;

    document.getElementById('ca-balance-display').textContent = `${Number(company.balance).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م`;
    document.getElementById('header-balance-value').textContent = `${Number(company.balance).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م`;
    
    document.getElementById('ca-billing-badge').textContent = company.billing_type === 'prepaid' 
      ? 'رصيد مسبق الدفع (Prepaid)' 
      : `حد ائتماني آجل: ${Number(company.credit_limit).toLocaleString('en-US')} ج.م`;

    document.getElementById('ca-month-liters').textContent = `${Number(monthUsage.total_liters_month).toLocaleString('en-US', { minimumFractionDigits: 1 })} لتر`;
    document.getElementById('ca-month-cost').textContent = `${Number(monthUsage.total_cost_month).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م تكلفة الشهر`;

    document.getElementById('ca-vehicles-count').textContent = fleet.total_vehicles || 0;
    document.getElementById('ca-nfc-active-count').textContent = `${fleet.active_nfc_tags || 0} شريحة NFC مفعلة`;
    document.getElementById('ca-drivers-count').textContent = fleet.total_drivers || 0;
  } catch (err) {
    console.error('Load CA Dashboard Error:', err);
  }
}

async function loadCompanyFuelTypes() {
  const select = document.getElementById('veh-fuel-type');
  if (!select) return;

  select.disabled = true;
  select.replaceChildren();
  const placeholder = document.createElement('option');
  placeholder.value = '';
  placeholder.textContent = 'جار تحميل أنواع الوقود...';
  select.appendChild(placeholder);

  try {
    const res = await authFetch(`${API_BASE}/company/fuel-types`);
    if (!res.success || !Array.isArray(res.data)) {
      throw new Error(res.message || 'تعذر تحميل أنواع الوقود');
    }

    companyFuelOptions = res.data;
    select.replaceChildren();
    const prompt = document.createElement('option');
    prompt.value = '';
    prompt.textContent = res.data.length ? 'اختر نوع الوقود' : 'لا توجد أنواع وقود';
    select.appendChild(prompt);

    res.data.forEach(fuelType => {
      const option = document.createElement('option');
      option.value = String(fuelType.id);
      option.textContent = fuelType.name;
      select.appendChild(option);
    });

    select.disabled = res.data.length === 0;
  } catch (error) {
    select.replaceChildren();
    const failed = document.createElement('option');
    failed.value = '';
    failed.textContent = 'تعذر تحميل أنواع الوقود';
    select.appendChild(failed);
    console.error('Load company fuel types failed:', error);
  }
}

async function loadCompanyVehicles() {
  try {
    const res = await authFetch(`${API_BASE}/company/vehicles`);
    if (!res.success) return;

    const tbody = document.getElementById('ca-vehicles-table-body');
    tbody.innerHTML = '';

    if (!res.data.length) {
      tbody.innerHTML = '<tr><td colspan="10" class="p-6 text-center text-neutral-400">لا توجد مركبات مسجلة حالياً</td></tr>';
      return;
    }

    for (const v of res.data) {
      let qrImage = null;
      try {
        if (!v.qr_payload || !window.PetroFleetQRCode?.toDataURL) {
          throw new Error('بيانات أو مكتبة QR غير متاحة');
        }
        qrImage = await window.PetroFleetQRCode.toDataURL(v.qr_payload, { width: 180, margin: 2 });
      } catch (error) {
        console.error(`Vehicle QR generation failed for vehicle ${v.id}:`, error);
      }

      const tr = document.createElement('tr');
      tr.className = 'hover:bg-neutral-50 transition';
      tr.innerHTML = `
        <td class="p-3.5 font-bold text-neutral-900 text-sm">${v.plate_number}</td>
        <td class="p-3.5 text-neutral-700">${v.model}</td>
        <td class="p-3.5">
          <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-blue-50 text-[#0047AB] border border-blue-200">
            ${v.fuel_name} (${v.price_per_liter} ج.م)
          </span>
        </td>
        <td class="p-3.5">
          ${v.tag_uid 
            ? `<div class="font-mono text-[11px] text-neutral-900 flex items-center gap-1 font-bold">
                 <i class="fa-solid fa-circle-check text-[#0047AB] text-xs" aria-hidden="true"></i>
                 <span>${v.tag_uid}</span>
               </div>
               <span class="text-[9px] text-neutral-500">NTAG 424 DNA مشفر</span>`
            : `<span class="text-xs text-neutral-500">غير مربوط</span>`
          }
        </td>
        <td class="p-2 text-center">
          ${qrImage
            ? `<a href="${qrImage}" download="petrofleet-vehicle-${Number(v.id)}-qr.png" title="تحميل رمز QR للسيارة">
                 <img src="${qrImage}" alt="رمز QR" class="w-12 h-12 inline-block rounded border border-neutral-200 hover:scale-105 transition">
               </a>`
            : '<span class="text-xs text-red-700" role="alert">تعذر إنشاء QR</span>'
          }
        </td>
        <td class="p-3.5 font-mono text-neutral-700">${Number(v.max_liters_per_tx)} لتر</td>
        <td class="p-3.5 font-mono text-neutral-700">${Number(v.daily_limit_liters)} لتر</td>
        <td class="p-3.5 font-mono text-neutral-700">${Number(v.monthly_limit_liters)} لتر</td>
        <td class="p-3.5 font-mono font-bold text-amber-700">${Number(v.consumed_month_liters).toFixed(1)} لتر</td>
        <td class="p-2 text-center"></td>
      `;
      addRowActions(tr, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`المركبة ${v.plate_number}`, [
          ['رقم اللوحة', v.plate_number], ['الموديل', v.model], ['الوقود', v.fuel_name],
          ['السعر للتر', `${v.price_per_liter} ج.م`], ['NFC', v.tag_uid || 'غير مربوط'],
          ['حد العملية', `${v.max_liters_per_tx} لتر`], ['الحد اليومي', `${v.daily_limit_liters} لتر`],
          ['الحد الشهري', `${v.monthly_limit_liters} لتر`], ['استهلاك الشهر', `${v.consumed_month_liters} لتر`],
          ['الحالة', v.status === 'active' ? 'نشطة' : 'موقوفة']
        ]) },
        { label: 'تعديل', tone: 'neutral', action: () => openRecordEditModal('companyVehicle', v) },
        { label: v.tag_uid ? 'تحديث NFC' : 'ربط NFC', tone: 'neutral', action: () => openPairNfcModal(v.id, v.plate_number) }
      ]);
      tbody.appendChild(tr);
    }

    if (window.lucide) window.lucide.createIcons();
  } catch (err) {
    console.error('Load CA Vehicles Error:', err);
  }
}

async function submitAddVehicle(e) {
  e.preventDefault();
  const payload = {
    plate_number: document.getElementById('veh-plate').value,
    model: document.getElementById('veh-model').value,
    fuel_type_id: document.getElementById('veh-fuel-type').value,
    max_liters_per_tx: document.getElementById('veh-max-tx').value,
    daily_limit_liters: document.getElementById('veh-daily').value,
    monthly_limit_liters: document.getElementById('veh-monthly').value,
    nfc_tag_uid: document.getElementById('veh-nfc-uid').value
  };

  try {
    const res = await authFetch(`${API_BASE}/company/vehicles`, {
      method: 'POST',
      body: JSON.stringify(payload)
    });

    if (res.success) {
      alert(res.message);
      closeModal('modal-add-vehicle');
      document.getElementById('form-add-vehicle').reset();
      loadCompanyVehicles();
      loadCompanyDashboard();
    } else {
      alert(res.message || 'تعذر إضافة السيارة');
    }
  } catch (error) {
    console.error('Add vehicle failed:', error);
    alert(error.message || 'تعذر إضافة السيارة');
  }
}

function openPairNfcModal(vehicleId, plate) {
  document.getElementById('pair-vehicle-id').value = vehicleId;
  document.getElementById('pair-vehicle-plate').textContent = plate;
  document.getElementById('pair-tag-uid').value = `NFC-424-DNA-${Math.floor(100 + Math.random() * 900)}`;
  openModal('modal-pair-nfc');
}

async function submitPairNfc(e) {
  e.preventDefault();
  const vehicleId = document.getElementById('pair-vehicle-id').value;
  const tag_uid = document.getElementById('pair-tag-uid').value;
  const tag_type = document.getElementById('pair-tag-type').value;

  const res = await authFetch(`${API_BASE}/company/vehicles/${vehicleId}/nfc-tag`, {
    method: 'POST',
    body: JSON.stringify({ tag_uid, tag_type })
  });

  if (res.success) {
    alert(res.message);
    closeModal('modal-pair-nfc');
    loadCompanyVehicles();
    loadCompanyDashboard();
  } else {
    alert(res.message);
  }
}

async function loadCompanyDrivers() {
  try {
    const res = await authFetch(`${API_BASE}/company/drivers`);
    if (!res.success) return;

    const tbody = document.getElementById('ca-drivers-table-body');
    tbody.innerHTML = '';

    if (!res.data.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-neutral-400">لا يوجد سائقون مسجلون حالياً</td></tr>';
      return;
    }

    res.data.forEach(d => {
      const tr = document.createElement('tr');
      tr.className = 'hover:bg-neutral-50 transition';
      tr.innerHTML = `
        <td class="p-3.5 font-bold text-neutral-900">${d.name}</td>
        <td class="p-3.5 font-mono text-neutral-600">${d.phone || '-'}</td>
        <td class="p-3.5 font-mono text-neutral-500">${d.national_id || '-'}</td>
        <td class="p-3.5">
          ${d.is_locked 
            ? `<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300 font-bold text-[10px]">
                 مقفل حتى: ${new Date(d.locked_until).toLocaleTimeString()}
               </span>`
            : `<span class="px-2 py-0.5 rounded bg-neutral-900 text-white font-bold text-[10px]">
                 نشط وجاهز ✓
               </span>`
          }
        </td>
        <td class="p-3.5">
          ${d.whitelisted_vehicle_ids.length > 0 
            ? `<span class="text-[#0047AB] text-xs font-bold">${d.whitelisted_vehicle_names || `(${d.whitelisted_vehicle_ids.length}) سيارات`}</span>` 
            : `<span class="text-neutral-500 text-xs">لا توجد سيارات معينة</span>`}
        </td>
        <td class="p-3.5 font-mono font-bold text-neutral-900">${d.total_trips || 0}</td>
        <td class="p-2 text-center"></td>
      `;
      addRowActions(tr, [
        { label: 'عرض', tone: 'primary', action: () => showRecordDetails(`السائق ${d.name}`, [
          ['الاسم', d.name], ['الهاتف', d.phone || '-'], ['الرقم القومي', d.national_id || '-'],
          ['الحالة', d.is_locked ? `مقفل حتى ${new Date(d.locked_until).toLocaleString('ar-EG')}` : (d.status === 'active' ? 'نشط' : 'موقوف')],
          ['المركبات المسموح بها', d.whitelisted_vehicle_names || 'لا توجد سيارات معينة'],
          ['عدد الرحلات', d.total_trips || 0]
        ]) },
        { label: 'تعديل', tone: 'neutral', action: () => openRecordEditModal('companyDriver', d) },
        { label: 'تغيير PIN', tone: 'neutral', action: () => openRecordEditModal('driverPin', d) }
      ]);
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load CA Drivers Error:', err);
  }
}

async function openAddDriverModal() {
  const container = document.getElementById('driver-vehicles-container');
  container.innerHTML = '<span class="text-[11px] text-neutral-400">جاري تحميل المركبات...</span>';
  openModal('modal-add-driver');
  try {
    const res = await authFetch(`${API_BASE}/company/vehicles`);
    const vehicles = res?.success && Array.isArray(res.data) ? res.data : [];
    container.replaceChildren();
    if (!vehicles.length) {
      const empty = document.createElement('span');
      empty.className = 'text-[11px] text-neutral-400';
      empty.textContent = 'لا توجد مركبات مسجلة للشركة حالياً';
      container.appendChild(empty);
      return;
    }
    vehicles.forEach(v => {
      const label = document.createElement('label');
      label.className = 'flex items-center gap-2 rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs cursor-pointer hover:border-[#0047AB]';
      const checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.name = 'whitelisted_vehicle_ids[]';
      checkbox.value = String(v.id);
      checkbox.className = 'accent-[#0047AB]';
      const text = document.createElement('span');
      text.textContent = v.model ? `${v.plate_number} — ${v.model}` : v.plate_number;
      label.append(checkbox, text);
      container.appendChild(label);
    });
  } catch {
    container.innerHTML = '<span class="text-[11px] text-red-600">تعذر تحميل المركبات</span>';
  }
}

async function submitAddDriver(e) {
  e.preventDefault();
  const vehicleIds = Array.from(
    document.querySelectorAll('#driver-vehicles-container input[name="whitelisted_vehicle_ids[]"]:checked')
  ).map(inp => Number(inp.value)).filter(n => !Number.isNaN(n));
  const payload = {
    name: document.getElementById('driver-name').value,
    phone: document.getElementById('driver-phone').value,
    pin: document.getElementById('driver-pin').value,
    whitelisted_vehicle_ids: vehicleIds
  };

  const res = await authFetch(`${API_BASE}/company/drivers`, {
    method: 'POST',
    body: JSON.stringify(payload)
  });

  if (res.success) {
    alert(res.message);
    closeModal('modal-add-driver');
    document.getElementById('form-add-driver').reset();
    loadCompanyDrivers();
    loadCompanyDashboard();
  } else {
    alert(res.message);
  }
}

async function loadCompanyTransactions() {
  try {
    const res = await authFetch(`${API_BASE}/company/transactions`);
    if (!res.success) return;

    const tbody = document.getElementById('ca-transactions-table-body');
    tbody.innerHTML = '';

    if (!res.data.length) {
      tbody.innerHTML = '<tr><td colspan="10" class="p-6 text-center text-neutral-400">لا توجد عمليات تموين مسجلة حالياً</td></tr>';
      return;
    }

    res.data.forEach(tx => {
      const tr = document.createElement('tr');
      tr.className = 'hover:bg-neutral-50 transition';
      tr.innerHTML = `
        <td class="p-3 font-mono text-[11px] font-bold text-neutral-700">${tx.transaction_code}</td>
        <td class="p-3 text-[11px] text-neutral-500">${new Date(tx.created_at).toLocaleString('ar-EG')}</td>
        <td class="p-3 font-semibold text-neutral-900">${tx.station_name}</td>
        <td class="p-3 font-bold text-[#0047AB]">${tx.plate_number} (${tx.vehicle_model})</td>
        <td class="p-3 text-neutral-700">${tx.driver_name}</td>
        <td class="p-3 text-neutral-700">${tx.fuel_type_name}</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(tx.liters).toFixed(1)} لتر</td>
        <td class="p-3 font-mono text-neutral-500">${Number(tx.unit_price).toFixed(2)} ج.م</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(tx.total_amount).toFixed(2)} ج.م</td>
        <td class="p-2 text-center"></td>
      `;
      addRowActions(tr, [
        ...(tx.odometer_image_url ? [{
          label: 'صورة العداد',
          tone: 'neutral',
          action: () => window.open(tx.odometer_image_url, '_blank', 'noopener')
        }] : []),
        {
          label: 'عرض',
          tone: 'primary',
          action: () => showRecordDetails(`عملية ${tx.transaction_code}`, [
            ['كود العملية', tx.transaction_code], ['التاريخ', new Date(tx.created_at).toLocaleString('ar-EG')],
            ['المحطة', tx.station_name], ['المركبة', `${tx.plate_number} - ${tx.vehicle_model}`],
            ['السائق', tx.driver_name], ['الوقود', tx.fuel_type_name],
            ['الكمية', `${tx.liters} لتر`], ['سعر اللتر', `${tx.unit_price} ج.م`],
            ['الإجمالي', `${tx.total_amount} ج.م`]
          ])
        }
      ]);
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load CA Transactions Error:', err);
  }
}

async function loadCompanyLedger() {
  try {
    const res = await authFetch(`${API_BASE}/company/ledger`);
    if (!res.success) return;

    const tbody = document.getElementById('ca-ledger-table-body');
    tbody.innerHTML = '';

    if (!res.data.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-neutral-400">لا توجد قيود مالية مسجلة حالياً</td></tr>';
      return;
    }

    res.data.forEach(l => {
      const tr = document.createElement('tr');
      tr.className = 'hover:bg-neutral-50 transition';
      tr.innerHTML = `
        <td class="p-3.5 text-xs text-neutral-500">${new Date(l.created_at).toLocaleString('ar-EG')}</td>
        <td class="p-3.5">
          <span class="px-2 py-0.5 rounded text-[10px] font-bold ${l.entry_type === 'credit' ? 'bg-blue-50 text-[#0047AB] border border-blue-200' : 'bg-amber-50 text-amber-800 border border-amber-200'}">
            ${l.entry_type === 'credit' ? '+ إيداع / شحن رصيد' : '- خصم تموين وقود'}
          </span>
        </td>
        <td class="p-3.5 font-mono font-bold ${l.entry_type === 'credit' ? 'text-[#0047AB]' : 'text-amber-700'}">
          ${l.entry_type === 'credit' ? '+' : '-'}${Number(l.amount).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م
        </td>
        <td class="p-3.5 font-mono font-bold text-neutral-900">
          ${Number(l.balance_after).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م
        </td>
        <td class="p-3.5 text-neutral-700 text-xs">${l.description}</td>
        <td class="p-3.5 font-mono text-[11px] text-neutral-500">${l.transaction_code || '-'}</td>
        <td class="p-2 text-center"></td>
      `;
      addRowActions(tr, [{
        label: 'عرض',
        tone: 'primary',
        action: () => showRecordDetails('تفاصيل القيد المالي', [
          ['التاريخ', new Date(l.created_at).toLocaleString('ar-EG')],
          ['النوع', l.entry_type === 'credit' ? 'إيداع / شحن رصيد' : 'خصم تموين وقود'],
          ['المبلغ', `${l.amount} ج.م`], ['الرصيد بعد القيد', `${l.balance_after} ج.م`],
          ['البيان', l.description || '-'], ['المرجع', l.transaction_code || '-']
        ])
      }]);
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load CA Ledger Error:', err);
  }
}

function exportCompanyTransactionsExcel() {
  authFetch(`${API_BASE}/company/transactions`).then(res => {
    if (!res.success || !res.data) return;

    const sheetData = res.data.map(tx => ({
      'كود المعاملة': tx.transaction_code,
      'تاريخ العملية': new Date(tx.created_at).toLocaleDateString('ar-EG'),
      'وقت العملية': new Date(tx.created_at).toLocaleTimeString('ar-EG'),
      'المحطة': tx.station_name,
      'رقم لوحة السيارة': tx.plate_number,
      'طراز السيارة': tx.vehicle_model,
      'اسم السائق': tx.driver_name,
      'نوع الوقود': tx.fuel_type_name,
      'الكمية (لتر)': Number(tx.liters),
      'سعر اللتر (ج.م)': Number(tx.unit_price),
      'إجمالي المبلغ (ج.م)': Number(tx.total_amount),
      'حالة المطابقة': tx.is_flagged ? 'خارج النطاق' : 'معتمدة ومطابقة'
    }));

    const ws = XLSX.utils.json_to_sheet(sheetData);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Fuel_Transactions');
    XLSX.writeFile(wb, `PetroFleet_Report_${new Date().toISOString().slice(0, 10)}.xlsx`);
  });
}

// Bulk Import Helpers
function loadSampleBulkData() {
  const sample = {
    vehicles: [
      { plate_number: 'أ ب ج 1122', model: 'نيسان بيك أب 2024', fuel_type: 'diesel', max_liters_per_tx: 70, daily_limit_liters: 140, monthly_limit_liters: 2000, nfc_tag_uid: 'NFC-424-DNA-010' },
      { plate_number: 'م ن هـ 4455', model: 'هيونداي إلنترا 2023', fuel_type: 'gas_92', max_liters_per_tx: 50, daily_limit_liters: 100, monthly_limit_liters: 1200, nfc_tag_uid: 'NFC-424-DNA-011' },
      { plate_number: 'س ع ص 7788', model: 'ميتسوبيشي كانتر نقل', fuel_type: 'diesel', max_liters_per_tx: 100, daily_limit_liters: 200, monthly_limit_liters: 3000, nfc_tag_uid: 'NFC-424-DNA-012' }
    ],
    drivers: [
      { name: 'ياسر كمال المنشاوي', phone: '01099887766', pin: '2468' },
      { name: 'طارق عبد العظيم', phone: '01122446688', pin: '1357' }
    ]
  };
  document.getElementById('bulk-json-preview').value = JSON.stringify(sample, null, 2);
}

function handleExcelFileUpload(e) {
  const file = e.target.files[0];
  if (!file) return;
  document.getElementById('bulk-file-name').textContent = `الملف المختار: ${file.name}`;

  const reader = new FileReader();
  reader.onload = (evt) => {
    const data = new Uint8Array(evt.target.result);
    const workbook = XLSX.read(data, { type: 'array' });
    const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
    const rows = XLSX.utils.sheet_to_json(firstSheet);
    
    // Map Excel rows to vehicles structure
    const vehicles = rows.map(r => ({
      plate_number: r['رقم اللوحة'] || r['plate_number'] || r['Plate'],
      model: r['الموديل'] || r['model'] || 'سيارة أسطول',
      fuel_type: r['نوع الوقود'] || r['fuel_type'] || 'diesel',
      max_liters_per_tx: Number(r['حد العملية'] || r['max_liters'] || 80),
      daily_limit_liters: Number(r['الحصة اليومية'] || r['daily_limit'] || 150),
      monthly_limit_liters: Number(r['الحصة الشهرية'] || r['monthly_limit'] || 2000),
      nfc_tag_uid: r['كود NFC'] || r['nfc_uid'] || `NFC-424-DNA-${Math.floor(100 + Math.random()*900)}`
    }));

    document.getElementById('bulk-json-preview').value = JSON.stringify({ vehicles, drivers: [] }, null, 2);
  };
  reader.readAsArrayBuffer(file);
}

async function submitBulkImport() {
  const jsonStr = document.getElementById('bulk-json-preview').value;
  if (!jsonStr) {
    alert('يرجى اختيار ملف أو تحميل نموذج تجريبي');
    return;
  }

  try {
    const payload = JSON.parse(jsonStr);
    const res = await authFetch(`${API_BASE}/company/bulk-import`, {
      method: 'POST',
      body: JSON.stringify(payload)
    });

    if (res.success) {
      alert(res.message);
      closeModal('modal-bulk-import');
      loadCompanyVehicles();
      loadCompanyDrivers();
      loadCompanyDashboard();
    } else {
      alert(res.message);
    }
  } catch (err) {
    alert('خطأ في صيغة البيانات (Invalid JSON): ' + err.message);
  }
}

// ----------------------------------------------------
// 3. STATION ATTENDANT (POS) CONTROLLER
// ----------------------------------------------------
let posPinBuffer = '';
let posIdentifyMode = 'nfc';
let posActiveShift = null;

function initAttendantPos() {
  document.getElementById('pos-station-name').textContent = currentUser.station_name || 'محطة الوقود';
  document.getElementById('pos-attendant-name').textContent = `العامل: ${currentUser.full_name}`;
  authFetch(`${API_BASE}/worker/shift`).then((res) => {
    posActiveShift = res?.success ? res.data : null;
  }).catch(() => {});
  refreshPosLocation();
  resetPosScanner();
}

function refreshPosLocation() {
  const coords = document.getElementById('pos-gps-coords');
  const badge = document.getElementById('pos-geofence-badge');
  posGps = { lat: null, lng: null, capturedAt: null };
  coords.textContent = 'جارٍ تحديد الموقع...';
  badge.textContent = 'GPS مطلوب';
  badge.className = 'px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold';

  return new Promise((resolve) => {
    if (!navigator.geolocation) {
      coords.textContent = 'GPS غير مدعوم';
      resolve(null);
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (position) => {
        const capturedAt = Number(position.timestamp);
        const age = Date.now() - capturedAt;
        if (!Number.isFinite(capturedAt) || age < -5000 || age > 120000) {
          coords.textContent = 'الموقع قديم، حدّث GPS';
          resolve(null);
          return;
        }

        posGps = {
          lat: Number(position.coords.latitude.toFixed(6)),
          lng: Number(position.coords.longitude.toFixed(6)),
          capturedAt,
        };
        coords.textContent = `${posGps.lat}, ${posGps.lng} (GPS مباشر)`;
        badge.textContent = 'تم تحديد الموقع';
        badge.className = 'px-2 py-0.5 rounded bg-neutral-50 text-neutral-700 border border-neutral-200 text-[10px] font-bold';
        resolve(posGps);
      },
      () => {
        coords.textContent = 'تعذر الحصول على GPS';
        resolve(null);
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
  });
}

function getPendingPosConfirmation(fingerprint) {
  const savedFingerprint = sessionStorage.getItem('petrofleet_pos_confirmation_fingerprint');
  const savedKey = sessionStorage.getItem('petrofleet_pos_confirmation_key');
  if (savedFingerprint === fingerprint && savedKey) {
    return { fingerprint, key: savedKey };
  }

  const generated = window.crypto?.randomUUID
    ? window.crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
  const pending = { fingerprint, key: `pos-${generated}` };
  sessionStorage.setItem('petrofleet_pos_confirmation_fingerprint', fingerprint);
  sessionStorage.setItem('petrofleet_pos_confirmation_key', pending.key);
  return pending;
}

function switchPosMode(mode) {
  posIdentifyMode = mode;
  ['nfc', 'qr', 'manual'].forEach((m) => {
    const btn = document.getElementById(`pos-mode-${m}`);
    const panel = document.getElementById(`pos-panel-${m}`);
    if (!btn || !panel) return;
    if (m === mode) {
      btn.className = 'py-1.5 rounded-lg bg-[#0047AB] text-white transition';
      panel.classList.remove('hidden');
    } else {
      btn.className = 'py-1.5 rounded-lg text-neutral-700 transition';
      panel.classList.add('hidden');
    }
  });
}

function resetPosScanner() {
  verifiedPosData = null;
  posPinBuffer = '';
  document.getElementById('pos-input-pin').value = '';
  document.getElementById('pos-input-liters').value = '';
  document.getElementById('pos-total-calc').textContent = '0.00 ج.م';
  document.getElementById('pos-step-scan').classList.remove('hidden');
  document.getElementById('pos-step-fuel').classList.add('hidden');
  document.getElementById('pos-receipt-modal').classList.add('hidden');
}

async function executePosNfcScan() {
  const btn = document.getElementById('btn-scan-nfc');
  btn.disabled = true;
  btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span> جاري التحقق من السيرفر...';

  try {
    const gps = await refreshPosLocation();
    if (!gps) {
      btn.disabled = false;
      btn.innerHTML = '<i data-lucide="scan" class="w-4 h-4"></i> التحقق من السيارة';
      alert('يلزم السماح بالموقع وتحديث GPS قبل التحقق من السيارة');
      return;
    }

    const payload = {
      method: posIdentifyMode,
      device_code: posActiveShift?.device?.device_code || undefined,
      gps_lat: gps.lat,
      gps_lng: gps.lng,
      gps_captured_at: gps.capturedAt,
      station_id: currentUser.station_id
    };

    if (posIdentifyMode === 'nfc') {
      payload.tag_uid = (document.getElementById('pos-nfc-uid-input')?.value || document.getElementById('pos-demo-nfc-select').value).trim();
    } else if (posIdentifyMode === 'qr') {
      payload.qr_payload = (document.getElementById('pos-qr-payload-input')?.value || '').trim();
    } else {
      payload.plate_number = (document.getElementById('pos-manual-plate-input')?.value || '').trim();
    }

    const res = await authFetch(`${API_BASE}/fueling/verify-vehicle`, {
      method: 'POST',
      body: JSON.stringify(payload)
    });

    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="scan" class="w-4 h-4"></i> التحقق من السيارة';

    if (!res.success) {
      alert(`رفض التموين: ${res.message}`);
      return;
    }

    verifiedPosData = res.data;

    // Populate Verified Step 2
    document.getElementById('pos-res-plate').textContent = verifiedPosData.vehicle.plate_number;
    document.getElementById('pos-res-company').textContent = verifiedPosData.company.name;
    document.getElementById('pos-res-fuel-name').textContent = verifiedPosData.fuel_type.name;
    document.getElementById('pos-res-fuel-price').textContent = Number(verifiedPosData.fuel_type.price_per_liter).toFixed(2);
    document.getElementById('pos-res-max-liters').textContent = Number(verifiedPosData.max_allowed_liters).toFixed(1);

    // Populate Eligible Drivers dropdown
    const driverSelect = document.getElementById('pos-select-driver');
    driverSelect.innerHTML = '';
    verifiedPosData.eligible_drivers.forEach(d => {
      const opt = document.createElement('option');
      opt.value = d.id;
      opt.textContent = `${d.name} (${d.phone || 'معتمد'})`;
      driverSelect.appendChild(opt);
    });

    // Populate GPS indicator
    const geo = verifiedPosData.geofence;
    const badge = document.getElementById('pos-geofence-badge');
    const coords = document.getElementById('pos-gps-coords');
    coords.textContent = `${gps.lat}, ${gps.lng} (المسافة: ${Math.round(geo.distance_meters)}م)`;

    if (geo.is_within_geofence) {
      badge.textContent = 'داخل النطاق ✓';
      badge.className = 'px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold';
    } else {
      badge.textContent = 'خارج النطاق ⚠️';
      badge.className = 'px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold';
    }

    // Switch view to fueling input step
    document.getElementById('pos-step-scan').classList.add('hidden');
    document.getElementById('pos-step-fuel').classList.remove('hidden');

    if (window.lucide) window.lucide.createIcons();
  } catch (err) {
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="scan" class="w-4 h-4"></i> مسح الشريحة والتحقق من السيرفر';
    alert('حدث خطأ في الاتصال بالسيرفر: ' + err.message);
  }
}

function calculatePosTotal() {
  if (!verifiedPosData) return;
  const liters = parseFloat(document.getElementById('pos-input-liters').value) || 0;
  const unitPrice = verifiedPosData.fuel_type.price_per_liter;
  const total = liters * unitPrice;
  document.getElementById('pos-total-calc').textContent = `${total.toFixed(2)} ج.م`;
}

function setPosLiters(val) {
  if (!verifiedPosData) return;
  const max = verifiedPosData.max_allowed_liters;
  let target = val === 'max' ? max : Number(val);
  if (target > max) target = max;
  document.getElementById('pos-input-liters').value = target;
  calculatePosTotal();
}

// PIN Virtual Keypad
function posAppendPin(digit) {
  if (posPinBuffer.length < 6) {
    posPinBuffer += digit;
    updatePinDisplay();
  }
}

function posBackspacePin() {
  posPinBuffer = posPinBuffer.slice(0, -1);
  updatePinDisplay();
}

function posClearPin() {
  posPinBuffer = '';
  updatePinDisplay();
}

function updatePinDisplay() {
  document.getElementById('pos-input-pin').value = posPinBuffer;
}

function posPreviewOdometerPhoto(event) {
  const file = event.target?.files?.[0];
  const preview = document.getElementById('pos-odometer-preview');
  const clearBtn = document.getElementById('pos-odometer-clear');
  const label = document.getElementById('pos-odometer-label');
  if (!file) {
    posClearOdometerPhoto();
    return;
  }
  const reader = new FileReader();
  reader.onload = () => {
    if (preview) {
      preview.src = reader.result;
      preview.classList.remove('hidden');
    }
    clearBtn?.classList.remove('hidden');
    if (label) label.textContent = file.name || 'تم اختيار الصورة';
  };
  reader.readAsDataURL(file);
}

function posClearOdometerPhoto() {
  const input = document.getElementById('pos-odometer-photo');
  const preview = document.getElementById('pos-odometer-preview');
  const clearBtn = document.getElementById('pos-odometer-clear');
  const label = document.getElementById('pos-odometer-label');
  if (input) input.value = '';
  if (preview) {
    preview.src = '';
    preview.classList.add('hidden');
  }
  clearBtn?.classList.add('hidden');
  if (label) label.textContent = 'التقاط أو إرفاق صورة العداد';
}

function closePosOdometerModal() {
  const modal = document.getElementById('pos-odometer-modal');
  if (modal) {
    modal.classList.add('hidden');
    modal.style.display = 'none';
  }
}

// Confirmation & Commitment
async function executePosFuelingConfirm() {
  if (!verifiedPosData) return;

  const liters = parseFloat(document.getElementById('pos-input-liters').value);
  const driverPin = posPinBuffer;

  if (!liters || liters < 0.5) {
    alert('يرجى إدخال كمية صحيحة (0.5 لتر على الأقل)');
    return;
  }

  if (liters > verifiedPosData.max_allowed_liters) {
    alert(`تجاوزت الحد الأقصى المتاح للتموين (${verifiedPosData.max_allowed_liters} لتر)`);
    return;
  }

  if (!driverPin || driverPin.length < 4) {
    alert('يرجى من السائق إدخال كود الـ PIN المكون من 4 إلى 6 أرقام');
    return;
  }

  const modal = document.getElementById('pos-odometer-modal');
  if (modal) {
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
  }
}

async function submitPosFinalWithOdometer() {
  if (!verifiedPosData) return;

  const liters = parseFloat(document.getElementById('pos-input-liters').value);
  const driverId = document.getElementById('pos-select-driver').value;
  const driverPin = posPinBuffer;
  const odometerFile = document.getElementById('pos-odometer-photo')?.files?.[0] || null;

  if (!odometerFile) {
    alert('يرجى التقاط أو إرفاق صورة للعداد قبل إتمام التموين');
    return;
  }

  const btn = document.getElementById('btn-pos-final-confirm');
  btn.disabled = true;
  btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span> جاري الاعتماد...';

  try {
    const gps = await refreshPosLocation();
    if (!gps) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-check-double text-amber-300" aria-hidden="true"></i> تأكيد نهائي';
      alert('يلزم تحديث GPS داخل المحطة قبل تأكيد التموين');
      return;
    }

    const confirmation = {
      vehicle_id: verifiedPosData.vehicle.id,
      fuel_type_id: verifiedPosData.fuel_type.id,
      liters,
      driver_id: driverId,
      verification_method: verifiedPosData.verification_method || posIdentifyMode,
    };
    const fingerprint = JSON.stringify({
      user_id: currentUser?.id,
      station_id: currentUser?.station_id,
      ...confirmation,
    });
    pendingPosConfirmation = getPendingPosConfirmation(fingerprint);

    const formData = new FormData();
    formData.append('idempotency_key', pendingPosConfirmation.key);
    formData.append('vehicle_id', String(confirmation.vehicle_id));
    formData.append('fuel_type_id', String(confirmation.fuel_type_id));
    formData.append('liters', String(confirmation.liters));
    formData.append('driver_id', String(confirmation.driver_id));
    formData.append('verification_method', String(confirmation.verification_method));
    formData.append('driver_pin', String(driverPin));
    formData.append('gps_lat', String(gps.lat));
    formData.append('gps_lng', String(gps.lng));
    formData.append('gps_captured_at', String(gps.capturedAt));
    formData.append('device_id', posActiveShift?.device?.device_code || 'SUNMI-V2-POS-01');
    formData.append('odometer_image', odometerFile);

    const res = await authFetch(`${API_BASE}/fueling/confirm`, {
      method: 'POST',
      body: formData
    });

    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-check-double text-amber-300" aria-hidden="true"></i> تأكيد نهائي';

    if (!res.success) {
      closePosOdometerModal();
      alert(`فشلت العملية: ${res.message}`);
      posClearPin();
      return;
    }

    pendingPosConfirmation = null;
    sessionStorage.removeItem('petrofleet_pos_confirmation_fingerprint');
    sessionStorage.removeItem('petrofleet_pos_confirmation_key');
    closePosOdometerModal();
    posClearOdometerPhoto();

    // Success! Show Thermal Receipt
    const tx = res.transaction;
    document.getElementById('receipt-station-name').textContent = tx.station_name;
    document.getElementById('receipt-code').textContent = tx.transaction_code;
    document.getElementById('receipt-company').textContent = tx.company_name;
    document.getElementById('receipt-plate').textContent = tx.plate_number;
    document.getElementById('receipt-driver').textContent = tx.driver_name;
    document.getElementById('receipt-fuel').textContent = tx.fuel_name;
    document.getElementById('receipt-unit-price').textContent = `${Number(tx.unit_price).toFixed(2)} ج.م`;
    document.getElementById('receipt-liters').textContent = `${Number(tx.liters).toFixed(1)} L`;
    document.getElementById('receipt-total').textContent = `${Number(tx.total_amount).toFixed(2)} ج.م`;
    document.getElementById('receipt-time').textContent = new Date(tx.created_at).toLocaleString('ar-EG');

    document.getElementById('pos-receipt-modal').classList.remove('hidden');

    if (window.lucide) window.lucide.createIcons();
  } catch (err) {
    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="check-check" class="w-5 h-5"></i> تأكيد التموين وخصم الرصيد لحظياً';
    alert('حدث خطأ في النظام: ' + err.message);
  }
}

function closePosReceipt() {
  document.getElementById('pos-receipt-modal').classList.add('hidden');
  resetPosScanner();
}

function printPosReceipt() {
  const receipt = document.getElementById('pos-receipt-modal');
  if (!receipt || receipt.classList.contains('hidden')) return;

  document.body.classList.add('printing-pos-receipt');
  window.addEventListener('afterprint', () => {
    document.body.classList.remove('printing-pos-receipt');
  }, { once: true });
  window.print();
}

// ----------------------------------------------------
// MODAL HELPERS
// ----------------------------------------------------
function createActionButton(label, tone, action) {
  const button = document.createElement('button');
  button.type = 'button';
  const icon = label === 'حذف'
    ? 'fa-trash-can'
    : label === 'عرض'
      ? 'fa-eye'
      : label === 'تعطيل'
        ? 'fa-ban'
        : label === 'تفعيل'
          ? 'fa-circle-check'
          : label.startsWith('تعديل')
            ? 'fa-pen-to-square'
            : null;

  if (icon) {
    button.setAttribute('aria-label', label);
    button.title = label;
    button.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
    button.className = label === 'حذف'
      ? 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 transition hover:bg-red-600 hover:text-white'
      : label === 'عرض'
        ? 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-700 transition hover:border-[#0047AB] hover:text-[#0047AB]'
        : label === 'تعطيل'
          ? 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition hover:bg-amber-600 hover:text-white'
          : label === 'تفعيل'
            ? 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 transition hover:bg-emerald-600 hover:text-white'
            : 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-[#0047AB] transition hover:bg-[#0047AB] hover:text-white';
  } else {
    button.textContent = label;
    button.className = tone === 'primary'
      ? 'px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-[#0047AB] text-[#0047AB] hover:text-white border border-blue-200 text-[11px] font-bold transition'
      : 'px-2.5 py-1 rounded-lg bg-neutral-100 hover:bg-neutral-900 text-neutral-800 hover:text-white border border-neutral-200 text-[11px] font-bold transition';
  }

  button.addEventListener('click', event => {
    event.stopPropagation();
    action();
  });
  return button;
}

function addRowActions(row, actions) {
  let cell = row.lastElementChild;
  if (!cell || cell.tagName !== 'TD') {
    cell = document.createElement('td');
    row.appendChild(cell);
  }
  cell.className = 'p-2 text-center';
  const actionList = document.createElement('div');
  actionList.className = 'inline-flex flex-wrap items-center justify-center gap-1.5';
  actions.forEach(({ label, tone, action }) => {
    actionList.appendChild(createActionButton(label, tone, action));
  });
  cell.replaceChildren(actionList);
}

function addCardActions(card, actions) {
  const footer = document.createElement('div');
  footer.className = 'flex flex-wrap gap-2 border-t border-neutral-200 pt-3';
  actions.forEach(({ label, tone, action }) => {
    footer.appendChild(createActionButton(label, tone, action));
  });
  card.appendChild(footer);
}

function showRecordDetails(title, fields) {
  document.getElementById('record-details-title').textContent = title;
  const container = document.getElementById('record-details-fields');
  container.replaceChildren();

  fields.forEach(([label, value]) => {
    const item = document.createElement('div');
    item.className = 'rounded-xl border border-neutral-200 bg-neutral-50 p-3';
    const term = document.createElement('dt');
    term.className = 'text-[11px] font-bold text-neutral-500';
    term.textContent = label;
    const description = document.createElement('dd');
    description.className = 'mt-1 break-words text-sm font-bold text-neutral-900';
    description.textContent = value === null || value === undefined || value === '' ? '-' : String(value);
    item.append(term, description);
    container.appendChild(item);
  });

  openModal('modal-record-details');
}

function getEditFields(kind, record) {
  const statusOptions = [
    { value: 'active', label: 'نشط' },
    { value: 'suspended', label: 'موقوف' }
  ];
  const stationStatusOptions = [
    { value: 'active', label: 'نشط' },
    { value: 'inactive', label: 'غير نشط' },
    { value: 'suspended', label: 'موقوف' }
  ];
  const numericField = (name, label, value, min = '0', step = '1') => ({
    name, label, value, type: 'number', min, step
  });
  const statusField = (value, options = statusOptions) => ({
    name: 'status', label: 'الحالة', value, type: 'select', options
  });

  if (kind === 'company') {
    return [
      {
        name: 'billing_type',
        label: 'نظام المحاسبة',
        value: record.billing_type,
        type: 'select',
        options: [
          { value: 'prepaid', label: 'مسبق الدفع' },
          { value: 'postpaid', label: 'آجل' }
        ]
      },
      numericField('credit_limit', 'الحد الائتماني (ج.م)', record.credit_limit, '0', '0.01'),
      statusField(record.status)
    ];
  }
  if (kind === 'station') {
    return [
      { name: 'name', label: 'اسم المحطة', value: record.name, required: true },
      { name: 'city', label: 'المدينة', value: record.city || '' },
      { name: 'address', label: 'العنوان', value: record.address || '' },
      numericField('latitude', 'خط العرض', record.latitude, '-90', '0.000001'),
      numericField('longitude', 'خط الطول', record.longitude, '-180', '0.000001'),
      numericField('geofence_radius_meters', 'نطاق الموقع (متر)', record.geofence_radius_meters, '1'),
      statusField(record.status, stationStatusOptions)
    ];
  }
  if (kind === 'fuel') {
    return [numericField('price_per_liter', 'السعر لكل لتر (ج.م)', record.price_per_liter, '0.5', '0.01')];
  }
  if (kind === 'companyVehicle' || kind === 'adminVehicle') {
    const fuelOptions = kind === 'adminVehicle' ? adminFuelOptions : companyFuelOptions;
    const fields = [
      { name: 'model', label: 'موديل المركبة', value: record.model, required: true },
      {
        name: 'fuel_type_id',
        label: 'نوع الوقود',
        value: record.fuel_type_id,
        type: 'select',
        required: true,
        options: fuelOptions.map(fuel => ({ value: fuel.id, label: fuel.name }))
      },
      numericField('max_liters_per_tx', 'حد العملية (لتر)', record.max_liters_per_tx, '0.5', '0.5'),
      numericField('daily_limit_liters', 'الحد اليومي (لتر)', record.daily_limit_liters),
      numericField('monthly_limit_liters', 'الحد الشهري (لتر)', record.monthly_limit_liters),
      statusField(record.status)
    ];
    if (kind === 'adminVehicle') {
      fields.unshift({ name: 'plate_number', label: 'رقم اللوحة', value: record.plate_number, required: true });
    }
    return fields;
  }
  if (kind === 'companyDriver' || kind === 'adminDriver') {
    return [
      { name: 'name', label: 'اسم السائق', value: record.name, required: true },
      { name: 'phone', label: 'رقم الهاتف', value: record.phone || '' },
      { name: 'national_id', label: 'الرقم القومي', value: record.national_id || '' },
      statusField(record.status || 'active')
    ];
  }
  if (kind === 'driverPin') {
    return [{
      name: 'pin',
      label: 'PIN جديد (4 إلى 6 أرقام)',
      type: 'password',
      required: true,
      minLength: 4,
      maxLength: 6,
      pattern: '[0-9]{4,6}',
      autocomplete: 'new-password'
    }];
  }
  return [];
}

async function openRecordEditModal(kind, record) {
  if (kind === 'companyVehicle' && companyFuelOptions.length === 0) {
    await loadCompanyFuelTypes();
    if (companyFuelOptions.length === 0) {
      alert('تعذر تحميل أنواع الوقود، أعد المحاولة بعد تحديث الصفحة');
      return;
    }
  }
  if (kind === 'adminVehicle' && adminFuelOptions.length === 0) {
    const response = await authFetch(`${API_BASE}/super-admin/fuel-types`);
    if (!response.success) {
      alert(response.message || 'تعذر تحميل أنواع الوقود للتعديل');
      return;
    }
    adminFuelOptions = response.data.fuels;
  }
  let driverVehiclesList = null;
  if (kind === 'companyDriver') {
    const response = await authFetch(`${API_BASE}/company/vehicles`);
    driverVehiclesList = response?.success && Array.isArray(response.data) ? response.data : [];
  } else if (kind === 'adminDriver') {
    if (Array.isArray(record._companyVehicles)) {
      driverVehiclesList = record._companyVehicles;
    } else {
      const response = await authFetch(`${API_BASE}/super-admin/vehicles`);
      const all = response?.success && Array.isArray(response.data) ? response.data : [];
      driverVehiclesList = all.filter(v => String(v.company_id) === String(record.company_id));
    }
  }

  const titles = {
    company: 'تعديل إعدادات الشركة',
    station: 'تعديل بيانات المحطة',
    fuel: `تعديل سعر ${record.name}`,
    companyVehicle: `تعديل المركبة ${record.plate_number}`,
    adminVehicle: `تعديل المركبة ${record.plate_number}`,
    companyDriver: `تعديل بيانات السائق ${record.name}`,
    adminDriver: `تعديل بيانات السائق ${record.name}`,
    driverPin: `تغيير PIN للسائق ${record.name}`
  };
  const fields = getEditFields(kind, record);
  if (fields.length === 0) return;

  activeEditRecord = { kind, id: record.id, record };
  document.getElementById('record-edit-title').textContent = titles[kind];
  const container = document.getElementById('record-edit-fields');
  container.replaceChildren();

  fields.forEach(field => {
    const wrapper = document.createElement('div');
    wrapper.className = field.name === 'address' ? 'sm:col-span-2' : '';
    const label = document.createElement('label');
    label.className = 'mb-1.5 block text-xs font-bold text-neutral-700';
    label.textContent = field.label;

    let input;
    if (field.type === 'select') {
      input = document.createElement('select');
      field.options.forEach(option => {
        const element = document.createElement('option');
        element.value = String(option.value);
        element.textContent = option.label;
        input.appendChild(element);
      });
    } else {
      input = document.createElement('input');
      input.type = field.type || 'text';
      if (field.min !== undefined) input.min = field.min;
      if (field.step !== undefined) input.step = field.step;
      if (field.minLength !== undefined) input.minLength = field.minLength;
      if (field.maxLength !== undefined) input.maxLength = field.maxLength;
      if (field.pattern) input.pattern = field.pattern;
      if (field.autocomplete) input.autocomplete = field.autocomplete;
    }
    input.name = field.name;
    input.required = Boolean(field.required);
    input.value = field.value === null || field.value === undefined ? '' : String(field.value);
    input.className = 'w-full rounded-xl border border-neutral-300 bg-neutral-50 px-3 py-2.5 text-sm text-neutral-900';
    label.htmlFor = `record-edit-${field.name}`;
    input.id = label.htmlFor;
    wrapper.append(label, input);
    container.appendChild(wrapper);
  });

  if (driverVehiclesList !== null) {
    const selectedIds = new Set((record.whitelisted_vehicle_ids || []).map(id => String(id)));
    const wrapper = document.createElement('div');
    wrapper.className = 'sm:col-span-2';
    const heading = document.createElement('label');
    heading.className = 'mb-1.5 block text-xs font-bold text-neutral-700';
    heading.textContent = 'المركبات المصرح بها للسائق (يمكن اختيار أكثر من سيارة)';
    const box = document.createElement('div');
    box.className = 'grid max-h-44 grid-cols-1 gap-1.5 overflow-y-auto rounded-xl border border-neutral-200 bg-neutral-50 p-2 sm:grid-cols-2';
    if (!driverVehiclesList.length) {
      const empty = document.createElement('span');
      empty.className = 'text-xs text-neutral-400';
      empty.textContent = 'لا توجد مركبات مسجلة لهذه الشركة حالياً';
      box.appendChild(empty);
    } else {
      driverVehiclesList.forEach(v => {
        const lbl = document.createElement('label');
        lbl.className = 'flex cursor-pointer items-center gap-2 rounded-lg border border-neutral-200 bg-white px-2.5 py-2 text-xs hover:border-[#0047AB]';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'whitelisted_vehicle_ids[]';
        cb.value = String(v.id);
        cb.checked = selectedIds.has(String(v.id));
        cb.className = 'accent-[#0047AB]';
        const text = document.createElement('span');
        text.textContent = v.model ? `${v.plate_number} — ${v.model}` : v.plate_number;
        lbl.append(cb, text);
        box.appendChild(lbl);
      });
    }
    wrapper.append(heading, box);
    container.appendChild(wrapper);
  }

  const error = document.getElementById('record-edit-error');
  error.textContent = '';
  error.classList.add('hidden');
  document.getElementById('record-edit-form').onsubmit = submitRecordEdit;
  openModal('modal-record-edit');
  container.querySelector('input, select')?.focus();
}

async function submitRecordEdit(event) {
  event.preventDefault();
  if (!activeEditRecord) return;

  const edit = activeEditRecord;
  const formData = new FormData(event.currentTarget);
  const payload = Object.fromEntries(formData.entries());
  delete payload['whitelisted_vehicle_ids[]'];
  if (edit.kind === 'companyDriver' || edit.kind === 'adminDriver') {
    payload.whitelisted_vehicle_ids = Array.from(
      event.currentTarget.querySelectorAll('input[name="whitelisted_vehicle_ids[]"]:checked')
    ).map(inp => Number(inp.value)).filter(n => !Number.isNaN(n));
  }
  for (const key of ['credit_limit', 'latitude', 'longitude', 'geofence_radius_meters',
    'price_per_liter', 'fuel_type_id', 'max_liters_per_tx', 'daily_limit_liters', 'monthly_limit_liters']) {
    if (payload[key] !== undefined && payload[key] !== '') payload[key] = Number(payload[key]);
  }

  const routes = {
    company: { url: `/super-admin/companies/${edit.id}`, method: 'PATCH' },
    station: { url: `/super-admin/stations/${edit.id}`, method: 'PATCH' },
    fuel: { url: `/super-admin/fuel-types/${edit.id}`, method: 'PUT' },
    companyVehicle: { url: `/company/vehicles/${edit.id}`, method: 'PATCH' },
    adminVehicle: { url: `/super-admin/vehicles/${edit.id}`, method: 'PATCH' },
    companyDriver: { url: `/company/drivers/${edit.id}`, method: 'PATCH' },
    adminDriver: { url: `/super-admin/drivers/${edit.id}`, method: 'PATCH' },
    driverPin: { url: `/company/drivers/${edit.id}/reset-pin`, method: 'PATCH' }
  };
  const error = document.getElementById('record-edit-error');
  const submitButton = event.currentTarget.querySelector('button[type="submit"]');
  submitButton.disabled = true;
  submitButton.textContent = 'جارٍ الحفظ...';
  error.classList.add('hidden');

  try {
    const route = routes[edit.kind];
    const response = await authFetch(`${API_BASE}${route.url}`, {
      method: route.method,
      body: JSON.stringify(payload)
    });
    if (!response.success) {
      throw new Error(response.message || 'تعذر حفظ التعديلات');
    }

    closeModal('modal-record-edit');
    alert(response.message || 'تم حفظ التعديلات');
    if (edit.kind === 'company') {
      await Promise.all([loadSuperAdminCompanies(), loadSuperAdminDashboard()]);
      if (currentViewedCompanyId === Number(edit.id)) await openCompanyView(edit.id);
    } else if (edit.kind === 'station') {
      await Promise.all([loadSuperAdminStations(), loadSuperAdminDashboard()]);
    } else if (edit.kind === 'fuel') {
      await loadSuperAdminFuel();
    } else if (edit.kind === 'companyVehicle' || edit.kind === 'companyDriver') {
      await Promise.all([loadCompanyDashboard(), edit.kind === 'companyVehicle' ? loadCompanyVehicles() : loadCompanyDrivers()]);
    } else if (edit.kind === 'adminVehicle' || edit.kind === 'adminDriver') {
      if (currentViewedCompanyId) await openCompanyView(currentViewedCompanyId);
    } else if (edit.kind === 'driverPin') {
      await loadCompanyDrivers();
    }
  } catch (requestError) {
    error.textContent = requestError.message || 'تعذر حفظ التعديلات';
    error.classList.remove('hidden');
  } finally {
    submitButton.disabled = false;
    submitButton.textContent = 'حفظ التعديلات';
  }
}

function openModal(id) {
  const m = document.getElementById(id);
  if (m) {
    m.classList.remove('hidden');
    m.classList.add('flex');
    if (window.lucide) window.lucide.createIcons();
  }
}

function closeModal(id) {
  const m = document.getElementById(id);
  if (m) {
    m.classList.add('hidden');
    m.classList.remove('flex');
  }
}
