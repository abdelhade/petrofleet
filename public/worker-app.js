/**
 * PetroFleet Worker App Controller
 * Supports NFC (Web NFC + Reader/UID), QR Code (Camera + Image + Payload), and Manual Vehicle Entry.
 */

const API_BASE = '/api/v1';

const waState = {
  token: localStorage.getItem('petrofleet_token'),
  user: null,
  shift: null,
  mode: 'nfc',
  verified: null,
  pin: '',
  gps: { lat: null, lng: null, capturedAt: null, live: false },
  pendingConfirmation: null,
  qrScanner: null,
  qrRunning: false,
  nfcAbort: null,
  searchTimer: null,
  vehiclesLoadedOnce: false,
};

const METHOD_LABELS = {
  nfc: 'بطاقة NFC',
  qr: 'رمز QR',
  manual: 'إدخال يدوي',
};

function getPendingWorkerConfirmation(fingerprint) {
  const savedFingerprint = sessionStorage.getItem('petrofleet_worker_confirmation_fingerprint');
  const savedKey = sessionStorage.getItem('petrofleet_worker_confirmation_key');
  if (savedFingerprint === fingerprint && savedKey) {
    return { fingerprint, key: savedKey };
  }

  const generated = window.crypto?.randomUUID
    ? window.crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(36).slice(2, 12)}`;
  const pending = { fingerprint, key: `wa-${generated}` };
  sessionStorage.setItem('petrofleet_worker_confirmation_fingerprint', fingerprint);
  sessionStorage.setItem('petrofleet_worker_confirmation_key', pending.key);
  return pending;
}

document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) window.lucide.createIcons();
  if (!waState.token) {
    window.location.replace('/login');
    return;
  }
  initWorkerApp();
});

async function initWorkerApp() {
  try {
    const me = await waFetch(`${API_BASE}/auth/me`);
    if (!me.success || !me.user) {
      throw new Error('جلسة غير صالحة');
    }

    waState.user = me.user;
    document.getElementById('wa-worker-name').textContent = waState.user.full_name || waState.user.username;
    document.getElementById('wa-station-name').textContent = waState.user.station?.name || waState.user.station_name || 'محطة الوقود';

    refreshWorkerLocation();
    await Promise.all([loadShiftAndDevices(), loadSearchVehicles('')]);
  } catch (err) {
    console.error('Worker App init error:', err);
    localStorage.removeItem('petrofleet_token');
    localStorage.removeItem('petrofleet_user');
    window.location.replace('/login');
  }
}

async function waFetch(url, options = {}) {
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
  const headers = {
    Accept: 'application/json',
    Authorization: `Bearer ${waState.token}`,
    ...(options.headers || {}),
  };
  if (!isFormData && !headers['Content-Type']) {
    headers['Content-Type'] = 'application/json';
  }
  const res = await fetch(url, {
    ...options,
    headers,
  });

  if (res.status === 401) {
    const body = await res.json().catch(() => ({}));
    // Only force redirect if auth/me or token itself expired, not invalid driver PIN (401 INVALID_PIN)
    if (body.code !== 'INVALID_PIN') {
      localStorage.removeItem('petrofleet_token');
      localStorage.removeItem('petrofleet_user');
      window.location.replace('/login');
    }
    return body;
  }

  const body = await res.json().catch(() => ({ success: false, message: 'تعذر قراءة رد الخادم. حاول مرة أخرى.' }));
  if (body?.message && /SQLSTATE|Integrity constraint|Duplicate entry|UNIQUE constraint/i.test(String(body.message))) {
    body.message = 'تعذر إكمال العملية. راجع البيانات ثم أعد المحاولة.';
  }
  return body;
}

function showWorkerAlert(message, type = 'error') {
  const box = document.getElementById('wa-alert');
  const msg = document.getElementById('wa-alert-msg');
  const icon = document.getElementById('wa-alert-icon');

  box.className = 'rounded-2xl p-3.5 text-xs font-bold border flex items-start gap-2.5';
  if (type === 'success') {
    box.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
    icon.setAttribute('data-lucide', 'check-circle-2');
  } else if (type === 'warning') {
    box.classList.add('bg-amber-50', 'border-amber-200', 'text-amber-800');
    icon.setAttribute('data-lucide', 'alert-triangle');
  } else {
    box.classList.add('bg-red-50', 'border-red-200', 'text-red-700');
    icon.setAttribute('data-lucide', 'alert-circle');
  }

  msg.textContent = message;
  box.classList.remove('hidden');
  if (window.lucide) window.lucide.createIcons();
}

function hideWorkerAlert() {
  document.getElementById('wa-alert').classList.add('hidden');
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[ch]));
}

// ----------------------------------------------------
// SHIFT & DEVICE MANAGEMENT
// ----------------------------------------------------
async function loadShiftAndDevices() {
  const [shiftRes, devicesRes] = await Promise.all([
    waFetch(`${API_BASE}/worker/shift`),
    waFetch(`${API_BASE}/station/devices`),
  ]);

  const activeShift = shiftRes?.success ? shiftRes.data : null;
  waState.shift = activeShift;

  const startCard = document.getElementById('wa-shift-start-card');
  const activeCard = document.getElementById('wa-shift-active-card');
  const pill = document.getElementById('wa-shift-pill');

  const devices = (devicesRes?.data || []).filter((d) => d.status === 'active');
  const deviceSelect = document.getElementById('wa-device-select');
  deviceSelect.innerHTML = devices.length
    ? devices.map((d) => `<option value="${escapeHtml(d.device_code)}">${escapeHtml(d.name)} (${escapeHtml(d.device_code)})</option>`).join('')
    : '<option value="">لا توجد أجهزة POS نشطة بالمحطة</option>';

  if (activeShift) {
    startCard.classList.add('hidden');
    activeCard.classList.remove('hidden');

    const deviceCode = activeShift.device?.device_code || '-';
    document.getElementById('wa-active-device-code').textContent = deviceCode;
    document.getElementById('wa-shift-started-at').textContent = `بدأ: ${new Date(activeShift.started_at).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' })}`;

    pill.textContent = `شيفت نشط • ${deviceCode}`;
    pill.className = 'px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';

    await refreshShiftSummary();
  } else {
    activeCard.classList.add('hidden');
    startCard.classList.remove('hidden');

    pill.textContent = 'بدون شيفت';
    pill.className = 'px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200';
  }

  if (window.lucide) window.lucide.createIcons();
}

async function refreshShiftSummary() {
  if (!waState.shift) return;
  const res = await waFetch(`${API_BASE}/worker/shift/summary`);
  if (!res?.success || !res.data) return;

  document.getElementById('wa-shift-tx-count').textContent = res.data.transactions ?? 0;
  document.getElementById('wa-shift-liters').textContent = `${Number(res.data.liters ?? 0).toFixed(1)} L`;
  document.getElementById('wa-shift-sales').textContent = `${Number(res.data.sales ?? 0).toFixed(2)} ج.م`;
}

async function submitWorkerStartShift(e) {
  e.preventDefault();
  hideWorkerAlert();

  const deviceCode = document.getElementById('wa-device-select').value;
  const openingCash = parseFloat(document.getElementById('wa-opening-cash').value || '0') || 0;
  const openingMeter = document.getElementById('wa-opening-meter')?.value?.trim() || '';
  const openingPhoto = document.getElementById('wa-opening-meter-photo')?.files?.[0] || null;
  if (!deviceCode) {
    showWorkerAlert('يرجى اختيار جهاز POS معتمد لبدء الشيفت');
    return;
  }
  if (!openingMeter) {
    showWorkerAlert('يرجى إدخال قراءة العداد عند بداية الشيفت');
    return;
  }
  if (!openingPhoto) {
    showWorkerAlert('يرجى تصوير عداد بداية الشيفت');
    return;
  }

  const btn = document.getElementById('wa-start-shift-btn');
  btn.disabled = true;

  const fd = new FormData();
  fd.append('device_code', deviceCode);
  fd.append('opening_cash', String(openingCash));
  fd.append('opening_meter_reading', openingMeter);
  fd.append('opening_meter_image', openingPhoto);

  const res = await fetch(`${API_BASE}/worker/shift/start`, {
    method: 'POST',
    headers: { 'Accept': 'application/json', 'Authorization': `Bearer ${waState.token}` },
    body: fd,
  }).then(r => r.json()).catch(() => ({ success: false, message: 'تعذر الاتصال بالخادم' }));

  btn.disabled = false;
  if (!res.success) {
    showWorkerAlert(res.message || 'تعذر بدء الشيفت');
    return;
  }

  showWorkerAlert(
    res.message || 'تم بدء الشيفت بنجاح، يمكنك الآن استقبال السيارات',
    res.discrepancy_detected ? 'warning' : 'success'
  );
  await loadShiftAndDevices();
}

function updateWorkerCloseMeterDiff() {
  const openMeter = waState.shift?.opening_meter_reading;
  const closeVal = document.getElementById('wa-closing-meter')?.value;
  const box = document.getElementById('wa-close-diff-box');
  const valEl = document.getElementById('wa-close-diff-val');
  if (!box || !valEl || openMeter === null || openMeter === undefined || !closeVal) {
    if (box) { box.classList.add('hidden'); box.classList.remove('flex'); }
    return;
  }
  const diff = Number(closeVal) - Number(openMeter);
  box.classList.remove('hidden');
  box.classList.add('flex');
  valEl.textContent = `${diff.toFixed(2)} لتر`;
}

function openCloseShiftModal() {
  const openEl = document.getElementById('wa-close-opening-meter');
  if (openEl) {
    const om = waState.shift?.opening_meter_reading;
    openEl.textContent = om !== null && om !== undefined ? Number(om).toFixed(2) : 'غير مسجلة';
  }
  const diffBox = document.getElementById('wa-close-diff-box');
  if (diffBox) { diffBox.classList.add('hidden'); diffBox.classList.remove('flex'); }
  const modal = document.getElementById('wa-close-shift-modal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeModalById(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

async function submitWorkerEndShift(e) {
  e.preventDefault();
  const closingCash = parseFloat(document.getElementById('wa-closing-cash').value || '0') || 0;
  const closingMeter = document.getElementById('wa-closing-meter')?.value?.trim() || '';
  const closingPhoto = document.getElementById('wa-closing-meter-photo')?.files?.[0] || null;
  if (!closingMeter) {
    showWorkerAlert('يرجى إدخال قراءة العداد النهائية');
    return;
  }
  if (!closingPhoto) {
    showWorkerAlert('يرجى تصوير العداد النهائي');
    return;
  }

  const fd = new FormData();
  fd.append('closing_cash', String(closingCash));
  fd.append('closing_meter_reading', closingMeter);
  fd.append('closing_meter_image', closingPhoto);

  const res = await fetch(`${API_BASE}/worker/shift/end`, {
    method: 'POST',
    headers: { 'Accept': 'application/json', 'Authorization': `Bearer ${waState.token}` },
    body: fd,
  }).then(r => r.json()).catch(() => ({ success: false, message: 'تعذر الاتصال بالخادم' }));

  closeModalById('wa-close-shift-modal');
  if (!res.success) {
    showWorkerAlert(res.message || 'تعذر إغلاق الشيفت');
    return;
  }

  resetWorkerIdentify();
  showWorkerAlert('تم إغلاق الشيفت بنجاح', 'success');
  await loadShiftAndDevices();
}

// ----------------------------------------------------
// GPS / GEOFENCE
// ----------------------------------------------------
function refreshWorkerLocation() {
  return new Promise((resolve) => {
    const badge = document.getElementById('wa-geo-badge');
    waState.gps = { lat: null, lng: null, capturedAt: null, live: false };
    document.getElementById('wa-gps-text').textContent = 'الموقع غير متاح';
    badge.textContent = 'GPS مطلوب';
    badge.className = 'px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold';

    if (!navigator.geolocation) {
      resolve(null);
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (pos) => {
        const capturedAt = Number(pos.timestamp);
        const age = Date.now() - capturedAt;
        if (!Number.isFinite(capturedAt) || age < -5000 || age > 120000) {
          document.getElementById('wa-gps-text').textContent = 'الموقع قديم، حدّث GPS';
          resolve(null);
          return;
        }

        waState.gps = {
          lat: Number(pos.coords.latitude.toFixed(6)),
          lng: Number(pos.coords.longitude.toFixed(6)),
          capturedAt,
          live: true,
        };
        document.getElementById('wa-gps-text').textContent = `${waState.gps.lat}, ${waState.gps.lng} (GPS مباشر)`;
        badge.textContent = 'تم تحديد الموقع';
        badge.className = 'px-2 py-0.5 rounded-lg bg-neutral-50 text-neutral-700 border border-neutral-200 text-[10px] font-bold';
        resolve(waState.gps);
      },
      () => {
        document.getElementById('wa-gps-text').textContent = 'تعذر الحصول على GPS';
        resolve(null);
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
  });
}

function updateGeofenceBadge(geo) {
  if (!geo) return;
  const badge = document.getElementById('wa-geo-badge');
  const coords = document.getElementById('wa-gps-text');

  if (geo.distance_meters !== null && geo.distance_meters !== undefined) {
    coords.textContent = `${waState.gps.lat}, ${waState.gps.lng} (المسافة: ${Math.round(geo.distance_meters)}م)`;
  }

  if (geo.is_within_geofence) {
    badge.textContent = 'داخل النطاق ✓';
    badge.className = 'px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold';
  } else {
    badge.textContent = 'خارج النطاق ⚠️';
    badge.className = 'px-2 py-0.5 rounded-lg bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold';
    if (geo.warning) showWorkerAlert(geo.warning, 'error');
  }
}

// ----------------------------------------------------
// VEHICLE IDENTIFICATION (NFC | QR | MANUAL)
// ----------------------------------------------------
function switchIdentifyMode(mode) {
  waState.mode = mode;
  hideWorkerAlert();

  if (mode !== 'qr' && waState.qrRunning) {
    stopQrCamera();
  }

  ['nfc', 'qr', 'manual'].forEach((m) => {
    const btn = document.getElementById(`wa-mode-btn-${m}`);
    const panel = document.getElementById(`wa-panel-${m}`);
    if (m === mode) {
      btn.className = 'wa-mode-btn py-2 px-2 rounded-lg text-xs font-extrabold flex items-center justify-center gap-1.5 bg-[#0047AB] text-white transition';
      panel.classList.remove('hidden');
    } else {
      btn.className = 'wa-mode-btn py-2 px-2 rounded-lg text-xs font-extrabold flex items-center justify-center gap-1.5 text-neutral-700 hover:text-neutral-900 transition';
      panel.classList.add('hidden');
    }
  });

  if (mode === 'manual' && !waState.vehiclesLoadedOnce) {
    loadSearchVehicles('');
  }
}

async function loadSearchVehicles(query) {
  const res = await waFetch(`${API_BASE}/fueling/vehicles/search?q=${encodeURIComponent(query || '')}`);
  if (!res?.success) return;

  const list = res.data || [];
  waState.vehiclesLoadedOnce = true;

  // Populate quick NFC select & QR select when loading unfiltered list
  if (!query) {
    const nfcSelect = document.getElementById('wa-nfc-quick-select');
    const nfcVehicles = list.filter((v) => v.tag_uid);
    nfcSelect.innerHTML = '<option value="">-- اختر بطاقة --</option>' +
      nfcVehicles.map((v) => `<option value="${escapeHtml(v.tag_uid)}">${escapeHtml(v.plate_number)} — ${escapeHtml(v.fuel_type_name)} (${escapeHtml(v.tag_uid)})</option>`).join('');

    const qrSelect = document.getElementById('wa-qr-quick-select');
    qrSelect.innerHTML = '<option value="">-- اختر سيارة لتجربة QR --</option>' +
      list.map((v) => `<option value="${escapeHtml(v.qr_payload)}">${escapeHtml(v.plate_number)} — ${escapeHtml(v.company_name || '')}</option>`).join('');
  }

  // Render manual search list
  const resultsEl = document.getElementById('wa-manual-results');
  if (!list.length) {
    resultsEl.innerHTML = '<div class="text-center text-xs text-neutral-400 py-4 bg-neutral-50 rounded-xl border border-neutral-200">لا توجد مركبات مطابقة</div>';
    return;
  }

  resultsEl.innerHTML = list.map((v) => `
    <button type="button" onclick="verifyVehicleById(${Number(v.id)})"
      class="w-full text-right bg-neutral-50 hover:bg-blue-50 border border-neutral-200 hover:border-[#0047AB] rounded-xl p-3 flex items-center justify-between gap-2 transition">
      <div class="min-w-0">
        <div class="font-black text-xs text-neutral-900">${escapeHtml(v.plate_number)}</div>
        <div class="text-[11px] text-neutral-500 truncate">${escapeHtml(v.company_name || '')} • ${escapeHtml(v.model || '')}</div>
      </div>
      <span class="px-2 py-1 rounded-lg bg-white border border-neutral-200 text-[10px] font-bold text-[#0047AB] flex-shrink-0">
        ${escapeHtml(v.fuel_type_name || '')}
      </span>
    </button>
  `).join('');
}

function debouncedVehicleSearch(value) {
  clearTimeout(waState.searchTimer);
  waState.searchTimer = setTimeout(() => {
    loadSearchVehicles(value.trim());
  }, 220);
}

// --- NFC ---
function onQuickNfcSelect(val) {
  if (val) {
    document.getElementById('wa-nfc-input').value = val;
  }
}

async function startWebNfcScan() {
  const statusEl = document.getElementById('wa-webnfc-status');
  if (!('NDEFReader' in window)) {
    statusEl.textContent = 'المتصفح الحالي لا يدعم Web NFC المباشر — استخدم قارئ USB أو أدخل UID يدوياً';
    showWorkerAlert('متصفح الهاتف/الكمبيوتر الحالي لا يدعم Web NFC المباشر (يتوفر في Chrome على Android). يمكنك استخدام قارئ NFC الخارجي أو الإدخال أدناه.', 'warning');
    return;
  }

  try {
    if (waState.nfcAbort) waState.nfcAbort.abort();
    waState.nfcAbort = new AbortController();

    const ndef = new NDEFReader();
    await ndef.scan({ signal: waState.nfcAbort.signal });
    statusEl.textContent = 'قارئ NFC نشط — قرّب الكارت من ظهر الهاتف الآن...';
    showWorkerAlert('قارئ NFC جاهز، قرّب الشريحة من الهاتف', 'success');

    ndef.addEventListener('reading', ({ serialNumber, message }) => {
      let uid = serialNumber ? serialNumber.replace(/:/g, '').toUpperCase() : '';
      if (message?.records?.length) {
        for (const record of message.records) {
          if (record.recordType === 'text') {
            const text = new TextDecoder(record.encoding || 'utf-8').decode(record.data).trim();
            if (text) {
              uid = text;
              break;
            }
          }
        }
      }

      if (uid) {
        document.getElementById('wa-nfc-input').value = uid;
        verifyVehicleRequest({ method: 'nfc', tag_uid: uid });
      }
    });
  } catch (err) {
    statusEl.textContent = 'تعذر تشغيل قارئ NFC: ' + (err.message || 'تحقق من تفعيل NFC بالهاتف');
    showWorkerAlert('تعذر تشغيل Web NFC: ' + (err.message || 'يرجى تفعيل NFC من إعدادات الهاتف'));
  }
}

function submitNfcVerify(e) {
  e.preventDefault();
  const tagUid = document.getElementById('wa-nfc-input').value.trim();
  if (!tagUid) {
    showWorkerAlert('يرجى إدخال أو تمرير كود بطاقة NFC');
    return;
  }
  verifyVehicleRequest({ method: 'nfc', tag_uid: tagUid });
}

// --- QR ---
function onQuickQrSelect(val) {
  if (val) {
    document.getElementById('wa-qr-input').value = val;
  }
}

async function toggleQrCamera() {
  if (waState.qrRunning) {
    await stopQrCamera();
    return;
  }

  if (typeof Html5Qrcode === 'undefined') {
    showWorkerAlert('مكتبة الكاميرا غير متاحة حالياً، يمكنك لصق كود QR أو اختيار صورة', 'warning');
    return;
  }

  const readerEl = document.getElementById('wa-qr-reader');
  const placeholderEl = document.getElementById('wa-qr-placeholder');
  const labelEl = document.getElementById('wa-qr-camera-label');

  readerEl.classList.remove('hidden');
  placeholderEl.classList.add('hidden');

  try {
    waState.qrScanner = new Html5Qrcode('wa-qr-reader');
    await waState.qrScanner.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 220, height: 220 } },
      async (decodedText) => {
        document.getElementById('wa-qr-input').value = decodedText;
        await stopQrCamera();
        verifyVehicleRequest({ method: 'qr', qr_payload: decodedText });
      },
      () => {}
    );
    waState.qrRunning = true;
    labelEl.textContent = 'إيقاف الكاميرا';
  } catch (err) {
    readerEl.classList.add('hidden');
    placeholderEl.classList.remove('hidden');
    showWorkerAlert('تعذر فتح الكاميرا: ' + (err.message || 'تأكد من منح صلاحية الكاميرا'));
  }
}

async function stopQrCamera() {
  const readerEl = document.getElementById('wa-qr-reader');
  const placeholderEl = document.getElementById('wa-qr-placeholder');
  const labelEl = document.getElementById('wa-qr-camera-label');

  if (waState.qrScanner && waState.qrRunning) {
    try {
      await waState.qrScanner.stop();
      await waState.qrScanner.clear();
    } catch (_) {
      // ignore cleanup errors
    }
  }
  waState.qrRunning = false;
  labelEl.textContent = 'فتح الكاميرا';
  readerEl.classList.add('hidden');
  placeholderEl.classList.remove('hidden');
}

async function scanQrFromFile(e) {
  const file = e.target.files?.[0];
  e.target.value = '';
  if (!file) return;

  if (typeof Html5Qrcode !== 'undefined') {
    try {
      const scanner = new Html5Qrcode('wa-qr-reader');
      const decoded = await scanner.scanFile(file, false);
      document.getElementById('wa-qr-input').value = decoded;
      verifyVehicleRequest({ method: 'qr', qr_payload: decoded });
      return;
    } catch (err) {
      showWorkerAlert('لم يتم العثور على رمز QR واضح في الصورة');
      return;
    }
  }

  if ('BarcodeDetector' in window) {
    try {
      const detector = new BarcodeDetector({ formats: ['qr_code'] });
      const bitmap = await createImageBitmap(file);
      const codes = await detector.detect(bitmap);
      if (codes.length && codes[0].rawValue) {
        document.getElementById('wa-qr-input').value = codes[0].rawValue;
        verifyVehicleRequest({ method: 'qr', qr_payload: codes[0].rawValue });
        return;
      }
    } catch (_) {
      // fall through
    }
  }

  showWorkerAlert('تعذر قراءة الصورة، يرجى لصق كود QR يدوياً');
}

function submitQrVerify(e) {
  e.preventDefault();
  const qrPayload = document.getElementById('wa-qr-input').value.trim();
  if (!qrPayload) {
    showWorkerAlert('يرجى مسح رمز QR أو إدخال محتواه');
    return;
  }
  verifyVehicleRequest({ method: 'qr', qr_payload: qrPayload });
}

// --- MANUAL ---
function submitManualVerify(e) {
  e.preventDefault();
  const plateNumber = document.getElementById('wa-manual-plate').value.trim();
  if (!plateNumber) {
    showWorkerAlert('يرجى إدخال رقم لوحة السيارة');
    return;
  }
  verifyVehicleRequest({ method: 'manual', plate_number: plateNumber });
}

function verifyVehicleById(vehicleId) {
  verifyVehicleRequest({ method: 'manual', vehicle_id: vehicleId });
}

// --- UNIFIED VERIFY CALL ---
async function verifyVehicleRequest(payload) {
  hideWorkerAlert();

  let gps;
  try {
    gps = await refreshWorkerLocation();
  } catch {
    showWorkerAlert('تعذر تحديد الموقع؛ تحقق من صلاحية GPS وحاول مرة أخرى');
    return;
  }
  if (!gps) {
    showWorkerAlert('يلزم السماح بالموقع وتحديث GPS قبل التحقق من السيارة');
    return;
  }

  const deviceCode = waState.shift?.device?.device_code || undefined;
  const body = {
    ...payload,
    device_code: deviceCode,
    gps_lat: gps.lat,
    gps_lng: gps.lng,
    gps_captured_at: gps.capturedAt,
    station_id: waState.user?.station_id,
  };

  let res;
  try {
    res = await waFetch(`${API_BASE}/fueling/verify-vehicle`, {
      method: 'POST',
      body: JSON.stringify(body),
    });
  } catch {
    showWorkerAlert('تعذر الاتصال بالخادم للتحقق من السيارة');
    return;
  }

  if (!res.success) {
    showWorkerAlert(res.message || 'تعذر التحقق من السيارة');
    return;
  }

  waState.verified = res.data;
  renderFuelingStep(res.data);
}

function renderFuelingStep(data) {
  const v = data.vehicle;

  document.getElementById('wa-res-plate').textContent        = v.plate_number || '—';
  document.getElementById('wa-res-model').textContent        = v.model || 'سيارة أسطول';
  document.getElementById('wa-res-company').textContent      = data.company.name || '—';
  document.getElementById('wa-res-method-badge').textContent = METHOD_LABELS[data.verification_method] || data.verification_method;
  document.getElementById('wa-res-fuel-name').textContent    = data.fuel_type.name;
  document.getElementById('wa-res-fuel-price').textContent   = Number(data.fuel_type.price_per_liter).toFixed(2);
  document.getElementById('wa-res-max-liters').textContent   = Number(data.max_allowed_liters).toFixed(1);
  document.getElementById('wa-res-rem-daily').textContent    = Number(v.remaining_daily).toFixed(1);

  const driverSelect = document.getElementById('wa-select-driver');
  const drivers = data.eligible_drivers || [];
  driverSelect.innerHTML = drivers.length
    ? drivers.map((d) => `<option value="${Number(d.id)}">${escapeHtml(d.name)} (${escapeHtml(d.phone || 'معتمد')})</option>`).join('')
    : '<option value="">لا يوجد سائقون مصرح لهم لهذه المركبة</option>';

  updateGeofenceBadge(data.geofence);

  waState.pin = '';
  document.getElementById('wa-input-pin').value = '';
  document.getElementById('wa-input-liters').value = '';
  document.getElementById('wa-total-calc').textContent = '0.00 ج.م';

  document.getElementById('wa-step-identify').classList.add('hidden');
  document.getElementById('wa-step-fuel').classList.remove('hidden');
  if (window.lucide) window.lucide.createIcons();
}

function resetWorkerIdentify() {
  waState.verified = null;
  waState.pin = '';
  document.getElementById('wa-input-pin').value = '';
  document.getElementById('wa-input-liters').value = '';
  document.getElementById('wa-total-calc').textContent = '0.00 ج.م';
  document.getElementById('wa-step-fuel').classList.add('hidden');
  document.getElementById('wa-step-identify').classList.remove('hidden');
}

// ----------------------------------------------------
// STEP 2: LITERS, PIN & CONFIRM
// ----------------------------------------------------
function calculateWorkerTotal() {
  if (!waState.verified) return;
  const liters = parseFloat(document.getElementById('wa-input-liters').value) || 0;
  const price = Number(waState.verified.fuel_type.price_per_liter) || 0;
  document.getElementById('wa-total-calc').textContent = `${(liters * price).toFixed(2)} ج.م`;
}

function setWorkerLiters(val) {
  if (!waState.verified) return;
  const max = Number(waState.verified.max_allowed_liters) || 0;
  const target = val === 'max' ? max : Math.min(Number(val), max);
  document.getElementById('wa-input-liters').value = target;
  calculateWorkerTotal();
}

function waAppendPin(digit) {
  if (waState.pin.length < 6) {
    waState.pin += digit;
    document.getElementById('wa-input-pin').value = waState.pin;
  }
}

function waBackspacePin() {
  waState.pin = waState.pin.slice(0, -1);
  document.getElementById('wa-input-pin').value = waState.pin;
}

function waClearPin() {
  waState.pin = '';
  document.getElementById('wa-input-pin').value = '';
}

function waPreviewOdometerPhoto(event) {
  const file = event.target?.files?.[0];
  const preview = document.getElementById('wa-odometer-preview');
  const clearBtn = document.getElementById('wa-odometer-clear');
  const label = document.getElementById('wa-odometer-label');
  if (!file) {
    waClearOdometerPhoto();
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

function waClearOdometerPhoto() {
  const input = document.getElementById('wa-odometer-photo');
  const preview = document.getElementById('wa-odometer-preview');
  const clearBtn = document.getElementById('wa-odometer-clear');
  const label = document.getElementById('wa-odometer-label');
  if (input) input.value = '';
  if (preview) {
    preview.src = '';
    preview.classList.add('hidden');
  }
  clearBtn?.classList.add('hidden');
  if (label) label.textContent = 'اضغط لالتقاط أو اختيار صورة العداد';
}

function openWorkerOdometerModal(liters) {
  const summary = document.getElementById('wa-odometer-summary');
  const plate = waState.verified?.vehicle?.plate_number || '-';
  const price = Number(waState.verified?.fuel_type?.price_per_liter || 0);
  const total = (liters * price).toFixed(2);
  if (summary) {
    summary.textContent = `السيارة ${plate} • ${liters} لتر • الإجمالي ${total} ج.م`;
  }
  const alertEl = document.getElementById('wa-odometer-alert');
  if (alertEl) {
    alertEl.textContent = '';
    alertEl.classList.add('hidden');
  }
  const modal = document.getElementById('wa-odometer-modal');
  if (modal) {
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
  }
}

function closeWorkerOdometerModal() {
  const modal = document.getElementById('wa-odometer-modal');
  if (modal) {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    modal.style.display = 'none';
  }
}

function showWorkerOdometerAlert(msg) {
  const alertEl = document.getElementById('wa-odometer-alert');
  if (!alertEl) return;
  alertEl.textContent = msg;
  alertEl.classList.remove('hidden');
}

async function submitWorkerConfirm() {
  if (!waState.verified) return;
  hideWorkerAlert();

  const liters = parseFloat(document.getElementById('wa-input-liters').value);
  const driverId = document.getElementById('wa-select-driver').value;
  const driverPin = waState.pin;

  if (!liters || liters < 0.5) {
    showWorkerAlert('يرجى إدخال كمية لترات صحيحة (0.5 لتر على الأقل)');
    return;
  }
  if (liters > Number(waState.verified.max_allowed_liters)) {
    showWorkerAlert(`الكمية تتجاوز الحد الأقصى المتاح (${waState.verified.max_allowed_liters} لتر)`);
    return;
  }
  if (!driverId) {
    showWorkerAlert('لا يوجد سائق محدد لهذه العملية');
    return;
  }
  if (!driverPin || driverPin.length < 4) {
    showWorkerAlert('يرجى إدخال كود PIN السائق (4 إلى 6 أرقام)');
    return;
  }

  openWorkerOdometerModal(liters);
}

async function submitWorkerFinalWithOdometer() {
  if (!waState.verified) return;

  const liters = parseFloat(document.getElementById('wa-input-liters').value);
  const driverId = document.getElementById('wa-select-driver').value;
  const driverPin = waState.pin;
  const odometerFile = document.getElementById('wa-odometer-photo')?.files?.[0] || null;

  if (!odometerFile) {
    showWorkerOdometerAlert('يرجى التقاط أو اختيار صورة العداد قبل إتمام العملية');
    return;
  }

  const btn = document.getElementById('wa-btn-final-confirm');
  btn.disabled = true;
  let gps;
  try {
    gps = await refreshWorkerLocation();
  } catch {
    btn.disabled = false;
    showWorkerOdometerAlert('تعذر تحديد الموقع؛ تحقق من صلاحية GPS وحاول مرة أخرى');
    return;
  }
  if (!gps) {
    btn.disabled = false;
    showWorkerOdometerAlert('يلزم تحديث GPS داخل المحطة قبل تأكيد التموين');
    return;
  }

  const confirmation = {
    vehicle_id: waState.verified.vehicle.id,
    fuel_type_id: waState.verified.fuel_type.id,
    liters,
    driver_id: driverId,
    verification_method: waState.verified.verification_method || waState.mode,
  };
  const fingerprint = JSON.stringify({
    user_id: waState.user?.id,
    station_id: waState.user?.station_id,
    ...confirmation,
  });

  let res;
  try {
    waState.pendingConfirmation = getPendingWorkerConfirmation(fingerprint);
    const formData = new FormData();
    formData.append('idempotency_key', waState.pendingConfirmation.key);
    formData.append('vehicle_id', String(confirmation.vehicle_id));
    formData.append('fuel_type_id', String(confirmation.fuel_type_id));
    formData.append('liters', String(confirmation.liters));
    formData.append('driver_id', String(confirmation.driver_id));
    formData.append('verification_method', String(confirmation.verification_method));
    formData.append('driver_pin', String(driverPin));
    formData.append('gps_lat', String(gps.lat));
    formData.append('gps_lng', String(gps.lng));
    formData.append('gps_captured_at', String(gps.capturedAt));
    formData.append('device_id', waState.shift?.device?.device_code || 'WORKER-MOBILE-APP');
    formData.append('odometer_image', odometerFile);

    res = await waFetch(`${API_BASE}/fueling/confirm`, {
      method: 'POST',
      body: formData,
    });
  } catch {
    showWorkerOdometerAlert('تعذر الاتصال بالخادم؛ أعد المحاولة دون بدء عملية جديدة');
    return;
  } finally {
    btn.disabled = false;
  }

  if (!res.success) {
    closeWorkerOdometerModal();
    waClearPin();
    showWorkerAlert(res.message || 'فشل تأكيد عملية التموين');
    return;
  }

  waState.pendingConfirmation = null;
  sessionStorage.removeItem('petrofleet_worker_confirmation_fingerprint');
  sessionStorage.removeItem('petrofleet_worker_confirmation_key');
  closeWorkerOdometerModal();
  waClearOdometerPhoto();
  showReceiptModal(res.transaction);
  refreshShiftSummary();
}

function showReceiptModal(tx) {
  document.getElementById('wa-rcpt-station').textContent = tx.station_name || waState.user?.station?.name || 'محطة الوقود';
  document.getElementById('wa-rcpt-code').textContent = tx.transaction_code;
  document.getElementById('wa-rcpt-method').textContent = METHOD_LABELS[tx.verification_method] || tx.verification_method || 'NFC';
  document.getElementById('wa-rcpt-company').textContent = tx.company_name || '-';
  document.getElementById('wa-rcpt-plate').textContent = tx.plate_number || '-';
  document.getElementById('wa-rcpt-driver').textContent = tx.driver_name || '-';
  document.getElementById('wa-rcpt-fuel').textContent = tx.fuel_name || '-';
  document.getElementById('wa-rcpt-unit-price').textContent = `${Number(tx.unit_price || 0).toFixed(2)} ج.م`;
  document.getElementById('wa-rcpt-liters').textContent = `${Number(tx.liters || 0).toFixed(1)} L`;
  document.getElementById('wa-rcpt-total').textContent = `${Number(tx.total_amount || 0).toFixed(2)} ج.م`;
  document.getElementById('wa-rcpt-time').textContent = tx.created_at ? new Date(tx.created_at).toLocaleString('ar-EG') : '';

  const modal = document.getElementById('wa-receipt-modal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeWorkerReceipt() {
  closeModalById('wa-receipt-modal');
  resetWorkerIdentify();
}

function printWorkerReceipt() {
  const receipt = document.getElementById('wa-receipt-modal');
  if (!receipt || receipt.classList.contains('hidden')) return;

  document.body.classList.add('printing-pos-receipt');
  window.addEventListener('afterprint', () => {
    document.body.classList.remove('printing-pos-receipt');
  }, { once: true });
  window.print();
}

// ----------------------------------------------------
// HISTORY & NAVIGATION
// ----------------------------------------------------
function switchWorkerView(tab) {
  const posSection = document.getElementById('wa-tab-pos');
  const histSection = document.getElementById('wa-tab-history');
  const navPos = document.getElementById('wa-nav-pos');
  const navHist = document.getElementById('wa-nav-history');

  if (tab === 'history') {
    posSection.classList.add('hidden');
    histSection.classList.remove('hidden');
    navHist.className = 'py-3 flex flex-col items-center justify-center gap-1 text-xs font-extrabold text-[#0047AB] border-t-2 border-[#0047AB]';
    navPos.className = 'py-3 flex flex-col items-center justify-center gap-1 text-xs font-bold text-neutral-500 border-t-2 border-transparent';
    loadWorkerHistory();
  } else {
    histSection.classList.add('hidden');
    posSection.classList.remove('hidden');
    navPos.className = 'py-3 flex flex-col items-center justify-center gap-1 text-xs font-extrabold text-[#0047AB] border-t-2 border-[#0047AB]';
    navHist.className = 'py-3 flex flex-col items-center justify-center gap-1 text-xs font-bold text-neutral-500 border-t-2 border-transparent';
  }
}

async function loadWorkerHistory() {
  const listEl = document.getElementById('wa-history-list');
  const res = await waFetch(`${API_BASE}/worker/history?limit=30`);
  const items = res?.data?.data || [];

  if (!items.length) {
    listEl.innerHTML = '<div class="bg-white border border-neutral-200 rounded-2xl p-6 text-center text-xs text-neutral-400">لا توجد عمليات مسجلة بعد</div>';
    return;
  }

  listEl.innerHTML = items.map((tx) => {
    const methodLabel = METHOD_LABELS[tx.verification_method] || tx.verification_method || 'NFC';
    return `
      <button type="button" onclick="openReceiptById(${Number(tx.id)})"
        class="w-full text-right bg-white hover:bg-neutral-50 border border-neutral-200 rounded-2xl p-3.5 flex items-center justify-between gap-3 transition">
        <div class="min-w-0 space-y-0.5">
          <div class="flex items-center gap-2">
            <span class="font-black text-xs text-neutral-900">${escapeHtml(tx.vehicle?.plate_number || '-')}</span>
            <span class="px-1.5 py-0.5 rounded bg-blue-50 text-[#0047AB] text-[10px] font-bold">${escapeHtml(methodLabel)}</span>
          </div>
          <div class="text-[11px] text-neutral-500 font-mono">${escapeHtml(tx.transaction_code)} • ${escapeHtml(tx.fuel_type?.name || '')}</div>
          <div class="text-[10px] text-neutral-400">${new Date(tx.created_at).toLocaleString('ar-EG')}</div>
        </div>
        <div class="text-left flex-shrink-0">
          <div class="font-black text-sm text-[#0047AB]">${Number(tx.total_amount).toFixed(2)} ج.م</div>
          <div class="text-[11px] font-bold text-neutral-600">${Number(tx.liters).toFixed(1)} لتر</div>
        </div>
      </button>
    `;
  }).join('');
}

async function openReceiptById(txId) {
  const res = await waFetch(`${API_BASE}/worker/pos/receipt/${txId}`);
  if (!res?.success || !res.data) {
    showWorkerAlert('تعذر تحميل تفاصيل الإيصال');
    return;
  }

  const tx = res.data;
  showReceiptModal({
    station_name: tx.station?.name,
    transaction_code: tx.transaction_code,
    verification_method: tx.verification_method,
    company_name: tx.company?.name,
    plate_number: tx.vehicle?.plate_number,
    driver_name: tx.driver?.name,
    fuel_name: tx.fuel_type?.name,
    unit_price: tx.unit_price,
    liters: tx.liters,
    total_amount: tx.total_amount,
    created_at: tx.created_at,
  });
}

async function handleWorkerLogout(event) {
  event.preventDefault();
  const form = event.currentTarget;
  try {
    if (waState.token) {
      await fetch(`${API_BASE}/auth/logout`, {
        method: 'POST',
        headers: { Accept: 'application/json', Authorization: `Bearer ${waState.token}` },
      });
    }
  } catch (_) {
    // ignore
  }
  localStorage.removeItem('petrofleet_token');
  localStorage.removeItem('petrofleet_user');
  localStorage.removeItem('petrofleet_persona');
  form.submit();
}
