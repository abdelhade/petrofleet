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

// ----------------------------------------------------
// INITIALIZATION & REAL-TIME SOCKET
// ----------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) window.lucide.createIcons();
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
  const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'Authorization': `Bearer ${currentToken}`,
    ...(options.headers || {})
  };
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
    throw new Error(`استجابة غير متوقعة من الخادم (${res.status})`);
  }

  let data;
  try {
    data = await res.json();
  } catch {
    throw new Error(`تعذر قراءة استجابة الخادم (${res.status})`);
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
          <button onclick="event.stopPropagation(); toggleCompanyStatus(${c.id}, '${c.status}')" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${c.status === 'active' ? 'bg-neutral-900 text-white' : 'bg-amber-100 text-amber-800 border border-amber-300'}">
            ${c.status === 'active' ? 'نشط' : 'موقوف'}
          </button>
        </td>
        <td class="p-3.5 text-center">
          <div class="inline-flex items-center gap-1.5">
            <button onclick="event.stopPropagation(); openCompanyView(${c.id})" class="bg-neutral-900 hover:bg-neutral-800 text-white px-2.5 py-1 rounded-lg text-xs font-bold transition">
              عرض
            </button>
            <button onclick="event.stopPropagation(); openDepositModal(${c.id}, '${c.name}')" class="bg-[#0047AB] hover:bg-[#003380] text-white px-2.5 py-1 rounded-lg text-xs font-bold transition shadow-sm">
              تغذية رصيد
            </button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load SA Companies Error:', err);
  }
}

async function openCompanyView(companyId) {
  try {
    const res = await authFetch(`${API_BASE}/super-admin/companies/${companyId}`);
    if (!res.success) {
      alert(res.message || 'تعذر تحميل بيانات الشركة');
      return;
    }

    currentViewedCompanyId = companyId;
    const { company, stats, vehicles, drivers, transactions, ledger } = res.data;

    document.getElementById('sa-companies-list-view').classList.add('hidden');
    document.getElementById('sa-company-detail-view').classList.remove('hidden');

    document.getElementById('cd-name').textContent = company.name;
    document.getElementById('cd-billing-badge').textContent = company.billing_type === 'prepaid' ? 'مسبق الدفع' : 'آجل';
    document.getElementById('cd-status-badge').textContent = company.status === 'active' ? 'نشط' : 'موقوف';
    document.getElementById('cd-status-badge').className = company.status === 'active'
      ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-neutral-900 text-white'
      : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300';
    document.getElementById('cd-meta').textContent = `مدير الأسطول: ${company.admin_name || '-'} (${company.admin_username || '-'})`;

    document.getElementById('cd-btn-toggle').onclick = () => toggleCompanyStatus(company.id, company.status);
    document.getElementById('cd-btn-toggle').textContent = company.status === 'active' ? 'إيقاف الشركة' : 'تفعيل الشركة';
    document.getElementById('cd-btn-deposit').onclick = () => openDepositModal(company.id, company.name);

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
      </tr>
    `).join('') : '<tr><td colspan="7" class="p-4 text-center text-neutral-400">لا توجد سيارات مسجلة</td></tr>';

    // Drivers table
    const dBody = document.getElementById('cd-drivers-body');
    dBody.innerHTML = drivers.length ? drivers.map(d => `
      <tr class="hover:bg-neutral-50">
        <td class="p-3 font-bold text-neutral-900">${d.name}</td>
        <td class="p-3 font-mono">${d.phone || '-'}</td>
        <td class="p-3">${d.is_locked ? '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">مقفل</span>' : '<span class="px-2 py-0.5 rounded bg-neutral-900 text-white font-bold text-[10px]">نشط</span>'}</td>
        <td class="p-3 font-mono font-bold">${d.total_trips || 0}</td>
      </tr>
    `).join('') : '<tr><td colspan="4" class="p-4 text-center text-neutral-400">لا يوجد سائقون مسجلون</td></tr>';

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
      </tr>
    `).join('') : '<tr><td colspan="7" class="p-4 text-center text-neutral-400">لا توجد عمليات مسجلة</td></tr>';

    // Ledger table
    const lBody = document.getElementById('cd-ledger-body');
    lBody.innerHTML = ledger.length ? ledger.map(l => `
      <tr class="hover:bg-neutral-50">
        <td class="p-3 text-neutral-500">${new Date(l.created_at).toLocaleString('ar-EG')}</td>
        <td class="p-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${l.entry_type === 'credit' ? 'bg-blue-50 text-[#0047AB]' : 'bg-amber-50 text-amber-800'}">${l.entry_type === 'credit' ? 'إيداع' : 'خصم'}</span></td>
        <td class="p-3 font-mono font-bold ${l.entry_type === 'credit' ? 'text-[#0047AB]' : 'text-amber-700'}">${l.entry_type === 'credit' ? '+' : '-'}${Number(l.amount).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(l.balance_after).toLocaleString('en-US', { minimumFractionDigits: 2 })} ج.م</td>
        <td class="p-3">${l.description}</td>
      </tr>
    `).join('') : '<tr><td colspan="5" class="p-4 text-center text-neutral-400">لا توجد قيود مالية</td></tr>';

    switchCompanyDetailTab('vehicles');
    if (window.lucide) window.lucide.createIcons();
  } catch (err) {
    console.error('Open Company View Error:', err);
  }
}

function closeCompanyView() {
  currentViewedCompanyId = null;
  const listEl = document.getElementById('sa-companies-list-view');
  const detailEl = document.getElementById('sa-company-detail-view');
  if (listEl) listEl.classList.remove('hidden');
  if (detailEl) detailEl.classList.add('hidden');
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

async function toggleCompanyStatus(id, currentStatus) {
  const newStatus = currentStatus === 'active' ? 'suspended' : 'active';
  if (!confirm(`هل أنت متأكد من تغيير حالة الشركة إلى (${newStatus === 'active' ? 'نشط' : 'موقوف'})؟`)) return;

  const res = await authFetch(`${API_BASE}/super-admin/companies/${id}`, {
    method: 'PATCH',
    body: JSON.stringify({ status: newStatus })
  });

  if (res.success) {
    loadSuperAdminCompanies();
    loadSuperAdminDashboard();
    if (currentViewedCompanyId === Number(id)) {
      openCompanyView(id);
    }
  } else {
    alert(res.message);
  }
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
        <button onclick="promptUpdateFuelPrice(${f.id}, '${f.name}', ${f.price_per_liter})" class="w-full bg-neutral-100 hover:bg-neutral-900 hover:text-white text-neutral-900 py-1.5 rounded-xl text-xs font-bold border border-neutral-200 transition">
          تعديل السعر الرسمي
        </button>
      `;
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
      `;
      hTable.appendChild(tr);
    });
  } catch (err) {
    console.error('Load Fuel Error:', err);
  }
}

async function promptUpdateFuelPrice(fuelId, fuelName, currentPrice) {
  const newPriceStr = prompt(`أدخل السعر الرسمي الجديد للتر لـ (${fuelName}):`, currentPrice);
  if (!newPriceStr) return;

  const newPrice = parseFloat(newPriceStr);
  if (isNaN(newPrice) || newPrice <= 0) {
    alert('يرجى إدخال سعر صحيح');
    return;
  }

  const res = await authFetch(`${API_BASE}/super-admin/fuel-types/${fuelId}`, {
    method: 'PUT',
    body: JSON.stringify({ price_per_liter: newPrice })
  });

  if (res.success) {
    alert(res.message);
    loadSuperAdminFuel();
  } else {
    alert(res.message);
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
      `;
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
    b.className = 'company-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-transparent text-neutral-500 hover:text-neutral-900 whitespace-nowrap';
  });
  document.querySelectorAll('.company-tab-content').forEach(c => c.classList.add('hidden'));

  document.getElementById(`company-tab-${tabKey}`).className = 'company-tab-btn px-4 py-2.5 text-sm font-bold border-b-2 border-[#0047AB] text-[#0047AB] whitespace-nowrap';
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

    document.getElementById('ca-month-liters').textContent = `${Number(monthUsage.total_liters_month).toLocaleString('en-US', { minimumFractionDigits: 1 })} L`;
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

    res.data.forEach(v => {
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
                 <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#0047AB]"></i>
                 <span>${v.tag_uid}</span>
               </div>
               <span class="text-[9px] text-neutral-500">NTAG 424 DNA مشفر</span>`
            : `<button onclick="openPairNfcModal(${v.id}, '${v.plate_number}')" class="text-xs text-[#0047AB] font-bold hover:underline">
                 + ربط كارت NFC
               </button>`
          }
        </td>
        <td class="p-3.5 font-mono text-neutral-700">${Number(v.max_liters_per_tx)} لتر</td>
        <td class="p-3.5 font-mono text-neutral-700">${Number(v.daily_limit_liters)} لتر</td>
        <td class="p-3.5 font-mono text-neutral-700">${Number(v.monthly_limit_liters)} لتر</td>
        <td class="p-3.5 font-mono font-bold text-amber-700">${Number(v.consumed_month_liters).toFixed(1)} لتر</td>
        <td class="p-3.5 text-center">
          <button onclick="openPairNfcModal(${v.id}, '${v.plate_number}')" class="bg-neutral-900 hover:bg-[#0047AB] text-white px-2.5 py-1 rounded-lg text-xs font-bold transition">
            تحديث الـ NFC
          </button>
        </td>
      `;
      tbody.appendChild(tr);
    });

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
            ? `<span class="text-[#0047AB] text-xs font-bold">محصور على (${d.whitelisted_vehicle_ids.length}) سيارات محددة</span>` 
            : `<span class="text-neutral-600 text-xs">متاح لكافة سيارات الشركة</span>`}
        </td>
        <td class="p-3.5 font-mono font-bold text-neutral-900">${d.total_trips || 0}</td>
        <td class="p-3.5 text-center">
          <button onclick="promptResetDriverPin(${d.id}, '${d.name}')" class="bg-neutral-100 hover:bg-neutral-900 hover:text-white text-neutral-900 px-2.5 py-1 rounded-lg text-xs font-bold border border-neutral-200 transition">
            إعادة تعيين PIN
          </button>
        </td>
      `;
      tbody.appendChild(tr);
    });
  } catch (err) {
    console.error('Load CA Drivers Error:', err);
  }
}

async function submitAddDriver(e) {
  e.preventDefault();
  const payload = {
    name: document.getElementById('driver-name').value,
    phone: document.getElementById('driver-phone').value,
    pin: document.getElementById('driver-pin').value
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

async function promptResetDriverPin(driverId, driverName) {
  const newPin = prompt(`أدخل كود الـ PIN السري الجديد (4 إلى 6 أرقام) للسائق (${driverName}):`);
  if (!newPin) return;

  if (!/^\d{4,6}$/.test(newPin)) {
    alert('كود PIN يجب أن يتكون من 4 إلى 6 أرقام فقط');
    return;
  }

  const res = await authFetch(`${API_BASE}/company/drivers/${driverId}/reset-pin`, {
    method: 'PATCH',
    body: JSON.stringify({ pin: newPin })
  });

  if (res.success) {
    alert(res.message);
    loadCompanyDrivers();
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
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(tx.liters).toFixed(1)} L</td>
        <td class="p-3 font-mono text-neutral-500">${Number(tx.unit_price).toFixed(2)} ج.م</td>
        <td class="p-3 font-mono font-bold text-neutral-900">${Number(tx.total_amount).toFixed(2)} ج.م</td>
      `;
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
      `;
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

// Confirmation & Commitment
async function executePosFuelingConfirm() {
  if (!verifiedPosData) return;

  const liters = parseFloat(document.getElementById('pos-input-liters').value);
  const driverId = document.getElementById('pos-select-driver').value;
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

  const btn = document.getElementById('btn-confirm-fueling');
  btn.disabled = true;
  btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span> جاري اعتماد العملية وقفل الرصيد...';

  try {
    const gps = await refreshPosLocation();
    if (!gps) {
      btn.disabled = false;
      btn.innerHTML = '<i data-lucide="check-check" class="w-5 h-5"></i> تأكيد التموين وخصم الرصيد لحظياً';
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

    const res = await authFetch(`${API_BASE}/fueling/confirm`, {
      method: 'POST',
      body: JSON.stringify({
        idempotency_key: pendingPosConfirmation.key,
        ...confirmation,
        driver_pin: driverPin,
        gps_lat: gps.lat,
        gps_lng: gps.lng,
        gps_captured_at: gps.capturedAt,
        device_id: posActiveShift?.device?.device_code || 'SUNMI-V2-POS-01',
      })
    });

    btn.disabled = false;
    btn.innerHTML = '<i data-lucide="check-check" class="w-5 h-5"></i> تأكيد التموين وخصم الرصيد لحظياً';

    if (!res.success) {
      alert(`فشلت العملية: ${res.message}`);
      posClearPin();
      return;
    }

    pendingPosConfirmation = null;
    sessionStorage.removeItem('petrofleet_pos_confirmation_fingerprint');
    sessionStorage.removeItem('petrofleet_pos_confirmation_key');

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

// ----------------------------------------------------
// MODAL HELPERS
// ----------------------------------------------------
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
