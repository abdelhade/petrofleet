import '../css/admin-dashboard.css';
import Offcanvas from 'bootstrap/js/dist/offcanvas';
import { downloadExcelCsv } from './admin-exports.js';

const API_BASE = '/api/v1/super-admin';
const COLORS = ['#0047ab', '#d97706', '#047857', '#7c3aed', '#0891b2', '#b91c1c', '#4b5563', '#db2777'];

const numberFormat = new Intl.NumberFormat('ar-EG', { maximumFractionDigits: 1 });
const currencyFormat = new Intl.NumberFormat('ar-EG', {
    style: 'currency',
    currency: 'EGP',
    maximumFractionDigits: 2,
});
let latestDashboardData = null;

function formatNumber(value) {
    return numberFormat.format(Number(value) || 0);
}

function formatMoney(value) {
    return currencyFormat.format(Number(value) || 0);
}

function getRows(payload) {
    if (Array.isArray(payload)) return payload;
    if (Array.isArray(payload?.data)) return payload.data;
    if (Array.isArray(payload?.data?.data)) return payload.data.data;
    return [];
}

function getTotal(payload, rows) {
    const total = payload?.meta?.total ?? payload?.data?.meta?.total ?? payload?.total;
    return Number.isFinite(Number(total)) ? Number(total) : rows.length;
}

async function fetchResource(path, label, token) {
    const response = await fetch(`${API_BASE}/${path}`, {
        headers: {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        },
    });

    if (!response.ok) {
        let payload = {};
        try {
            payload = await response.json();
        } catch {
            payload = {};
        }
        if (response.status === 401) {
            throw new Error('انتهت جلسة الدخول. سجّل الدخول ثم أعد فتح لوحة الإدارة.');
        }
        if (response.status === 403) {
            throw new Error('ليس لديك صلاحية عرض هذه البيانات.');
        }
        const apiMessage = String(payload.message || '');
        if (apiMessage && !/SQLSTATE|Integrity constraint|Duplicate entry|UNIQUE constraint/i.test(apiMessage)) {
            throw new Error(apiMessage);
        }
        throw new Error(`تعذر تحميل ${label}. حاول مرة أخرى.`);
    }

    try {
        return await response.json();
    } catch {
        throw new Error(`استجابة ${label} غير صالحة.`);
    }
}

function setKpi(key, value) {
    const element = document.querySelector(`[data-kpi="${key}"]`);
    if (element) element.textContent = value;
}

function setEmpty(container, message = 'لا توجد بيانات متاحة') {
    container.replaceChildren();
    const empty = document.createElement('p');
    empty.className = 'chart-empty';
    empty.textContent = message;
    container.append(empty);
}

function renderBars(container, entries, valueFormatter = formatNumber) {
    container.replaceChildren();
    const usable = entries
        .map((entry) => ({ ...entry, value: Number(entry.value) || 0 }))
        .filter((entry) => entry.value >= 0);

    if (!usable.length) {
        setEmpty(container);
        return;
    }

    const max = Math.max(...usable.map((entry) => entry.value), 0);
    usable.forEach((entry, index) => {
        const row = document.createElement('div');
        row.className = 'bar-row';

        const label = document.createElement('span');
        label.className = 'bar-label';
        label.title = entry.label;
        label.textContent = entry.label;

        const track = document.createElement('span');
        track.className = 'bar-track';
        track.setAttribute('aria-hidden', 'true');

        const fill = document.createElement('span');
        fill.className = 'bar-fill';
        fill.style.width = `${max > 0 ? Math.max(0, (entry.value / max) * 100) : 0}%`;
        fill.style.backgroundColor = COLORS[index % COLORS.length];
        track.append(fill);

        const value = document.createElement('span');
        value.className = 'bar-value';
        value.textContent = valueFormatter(entry.value);

        row.append(label, track, value);
        container.append(row);
    });
}

function renderStackedBars(container, entries, firstLabel = 'نشط', secondLabel = 'غير نشط') {
    container.replaceChildren();
    if (!entries.length) {
        setEmpty(container);
        return;
    }

    entries.forEach((entry) => {
        const first = Number(entry.first ?? entry.active) || 0;
        const second = Number(entry.second ?? entry.inactive) || 0;
        const total = first + second;

        const row = document.createElement('div');
        row.className = 'bar-row';

        const label = document.createElement('span');
        label.className = 'bar-label';
        label.title = entry.label;
        label.textContent = entry.label;

        const track = document.createElement('span');
        track.className = 'bar-track';
        track.setAttribute('aria-label', `${entry.label}: ${firstLabel} ${formatNumber(first)}، ${secondLabel} ${formatNumber(second)}`);

        const firstSegment = document.createElement('span');
        firstSegment.className = 'bar-segment';
        firstSegment.style.width = `${total ? (first / total) * 100 : 0}%`;
        firstSegment.style.backgroundColor = COLORS[0];

        const secondSegment = document.createElement('span');
        secondSegment.className = 'bar-segment';
        secondSegment.style.width = `${total ? (second / total) * 100 : 0}%`;
        secondSegment.style.backgroundColor = COLORS[1];
        track.append(firstSegment, secondSegment);

        const value = document.createElement('span');
        value.className = 'bar-value';
        value.textContent = formatNumber(total);

        row.append(label, track, value);
        container.append(row);
    });

    const legend = document.createElement('ul');
    legend.className = 'chart-legend chart-legend--inline';
    [
        { label: firstLabel, color: COLORS[0] },
        { label: secondLabel, color: COLORS[1] },
    ].forEach((item) => {
        const row = document.createElement('li');
        const swatch = document.createElement('span');
        swatch.className = 'legend-swatch';
        swatch.style.backgroundColor = item.color;
        const label = document.createElement('span');
        label.textContent = item.label;
        row.append(swatch, label);
        legend.append(row);
    });
    container.append(legend);
}

function renderDonut(container, legendContainer, entries) {
    const total = entries.reduce((sum, entry) => sum + entry.value, 0);
    let offset = 0;
    const stops = entries.map((entry) => {
        const start = offset;
        offset += total ? (entry.value / total) * 100 : 0;
        return `${entry.color} ${start}% ${offset}%`;
    });

    container.replaceChildren();
    container.style.background = total
        ? `conic-gradient(${stops.join(', ')})`
        : '#e5e7eb';
    const hole = document.createElement('div');
    hole.className = 'donut-hole';
    const amount = document.createElement('strong');
    amount.textContent = formatNumber(total);
    const caption = document.createElement('span');
    caption.textContent = 'شركة';
    hole.append(amount, caption);
    container.append(hole);

    legendContainer.replaceChildren();
    entries.forEach((entry) => {
        const row = document.createElement('li');
        const swatch = document.createElement('span');
        swatch.className = 'legend-swatch';
        swatch.style.backgroundColor = entry.color;
        const label = document.createElement('span');
        label.textContent = entry.label;
        const value = document.createElement('strong');
        value.textContent = formatNumber(entry.value);
        row.append(swatch, label, value);
        legendContainer.append(row);
    });
}

function namedEntity(row, fallback) {
    return row?.name || row?.label || fallback;
}

function entityStatusCounts(rows) {
    return {
        active: rows.filter((row) => row.status === 'active').length,
        inactive: rows.filter((row) => row.status !== 'active').length,
    };
}

function renderDashboard(data) {
    const { dashboard, reports, companies, archivedCompanies, stations, vehicles, drivers, workers, users, fuels, auditLogs } = data;
    const companyRows = getRows(companies);
    const archivedRows = getRows(archivedCompanies);
    const stationRows = getRows(stations);
    const vehicleRows = getRows(vehicles);
    const driverRows = getRows(drivers);
    const workerRows = getRows(workers);
    const userRows = getRows(users);
    const fuelRows = Array.isArray(fuels?.data?.fuels) ? fuels.data.fuels : [];
    const auditRows = getRows(auditLogs);
    const dashboardData = dashboard?.data || {};
    const today = dashboardData.today || {};
    const reportData = reports?.data || {};
    const summary = reportData.summary || {};

    setKpi('total-sales', formatMoney(summary.sales ?? 0));
    setKpi('total-liters', formatNumber(summary.liters ?? 0));
    setKpi('total-transactions', formatNumber(summary.transactions ?? 0));
    setKpi('total-companies', formatNumber(getTotal(companies, companyRows) + getTotal(archivedCompanies, archivedRows)));
    setKpi('today-transactions', formatNumber(today.tx_count_today ?? 0));
    setKpi('today-liters', formatNumber(today.liters_today ?? 0));
    setKpi('today-sales', formatMoney(today.revenue_today ?? 0));
    setKpi('today-flagged', formatNumber(today.flagged_today ?? 0));

    const resourceEntries = [
        { label: 'الشركات', value: getTotal(companies, companyRows) + getTotal(archivedCompanies, archivedRows) },
        { label: 'المحطات', value: getTotal(stations, stationRows) },
        { label: 'المركبات', value: getTotal(vehicles, vehicleRows) },
        { label: 'السائقون', value: getTotal(drivers, driverRows) },
        { label: 'العاملون', value: getTotal(workers, workerRows) },
        { label: 'المستخدمون', value: getTotal(users, userRows) },
    ];
    renderBars(document.querySelector('#resource-counts-chart'), resourceEntries);

    const statuses = [
        { label: 'نشطة', value: companyRows.filter((company) => company.status === 'active').length, color: COLORS[0] },
        { label: 'موقوفة', value: companyRows.filter((company) => company.status !== 'active').length, color: COLORS[1] },
        { label: 'مؤرشفة', value: getTotal(archivedCompanies, archivedRows), color: COLORS[2] },
    ];
    renderDonut(document.querySelector('#company-status-chart'), document.querySelector('#company-status-legend'), statuses);

    const operational = [
        { label: 'المحطات', ...entityStatusCounts(stationRows) },
        { label: 'المركبات', ...entityStatusCounts(vehicleRows) },
        { label: 'السائقون', ...entityStatusCounts(driverRows) },
        { label: 'العاملون', ...entityStatusCounts(workerRows) },
    ];
    renderStackedBars(document.querySelector('#operational-status-chart'), operational);

    const companyNames = new Map(
        [...companyRows, ...archivedRows].map((company) => [String(company.id), company.name])
    );
    const stationSales = Array.isArray(reportData.by_station) ? reportData.by_station : [];
    renderBars(
        document.querySelector('#station-sales-chart'),
        stationSales.map((item) => ({
            label: namedEntity(item.station, item.station_id ? `محطة #${item.station_id}` : 'محطة غير محددة'),
            value: item.sales ?? 0,
        })).sort((a, b) => Number(b.value) - Number(a.value)).slice(0, 8),
        formatMoney
    );

    const companySales = Array.isArray(reportData.by_company) ? reportData.by_company : [];
    renderBars(
        document.querySelector('#company-sales-chart'),
        companySales.map((item) => {
            const companyId = item.company_id ?? item.company?.id;
            return {
                label: namedEntity(item.company, companyNames.get(String(companyId)) || (companyId ? `شركة #${companyId}` : 'شركة غير محددة')),
                value: item.sales ?? 0,
            };
        }).sort((a, b) => Number(b.value) - Number(a.value)).slice(0, 8),
        formatMoney
    );

    renderBars(
        document.querySelector('#fuel-prices-chart'),
        fuelRows.map((fuel) => ({
            label: namedEntity(fuel, 'وقود'),
            value: fuel.price_per_liter ?? fuel.price ?? 0,
        })).sort((a, b) => Number(b.value) - Number(a.value)).slice(0, 8),
        formatMoney
    );

    const staffRoles = [
        {
            label: 'عمال المحطات',
            ...entityStatusCounts(workerRows.filter((worker) => worker.role === 'attendant' || worker.type === 'attendant')),
        },
        {
            label: 'باقي العاملين',
            ...entityStatusCounts(workerRows.filter((worker) => worker.role !== 'attendant' && worker.type !== 'attendant')),
        },
    ].map((entry) => ({ label: entry.label, first: entry.active, second: entry.inactive }));
    renderStackedBars(document.querySelector('#staff-status-chart'), staffRoles);

    const auditGroups = new Map();
    auditRows.forEach((entry) => {
        const label = entry.entity_type || entry.action || 'أخرى';
        auditGroups.set(label, (auditGroups.get(label) || 0) + 1);
    });
    const auditEntries = [...auditGroups.entries()]
        .sort((a, b) => b[1] - a[1])
        .slice(0, 7)
        .map(([label, value]) => ({ label, value }));
    renderBars(document.querySelector('#audit-summary-chart'), auditEntries);
}

function buildDashboardExportRows(data) {
    const { dashboard, reports, companies, archivedCompanies, stations, vehicles, drivers, workers, users, fuels, auditLogs } = data;
    const companyRows = getRows(companies);
    const archivedRows = getRows(archivedCompanies);
    const stationRows = getRows(stations);
    const vehicleRows = getRows(vehicles);
    const driverRows = getRows(drivers);
    const workerRows = getRows(workers);
    const userRows = getRows(users);
    const fuelRows = Array.isArray(fuels?.data?.fuels) ? fuels.data.fuels : [];
    const auditRows = getRows(auditLogs);
    const summary = reports?.data?.summary || {};
    const today = dashboard?.data?.today || {};
    const totalCompanies = getTotal(companies, companyRows) + getTotal(archivedCompanies, archivedRows);
    const output = [
        ['ملخص لوحة الإدارة'],
        ['المؤشر', 'القيمة'],
        ['إجمالي المبيعات (ج.م)', Number(summary.sales) || 0],
        ['إجمالي اللترات', Number(summary.liters) || 0],
        ['إجمالي المعاملات المكتملة', Number(summary.transactions) || 0],
        ['إجمالي الشركات بما فيها المؤرشفة', totalCompanies],
        ['معاملات اليوم', Number(today.tx_count_today) || 0],
        ['لترات اليوم', Number(today.liters_today) || 0],
        ['مبيعات اليوم (ج.م)', Number(today.revenue_today) || 0],
        ['معاملات اليوم المعلّمة', Number(today.flagged_today) || 0],
    ];

    function appendSection(title, headers, rows) {
        output.push([], [title], headers, ...rows);
    }

    appendSection('حجم موارد النظام', ['نوع المورد', 'العدد'], [
        ['الشركات', totalCompanies],
        ['المحطات', getTotal(stations, stationRows)],
        ['المركبات', getTotal(vehicles, vehicleRows)],
        ['السائقون', getTotal(drivers, driverRows)],
        ['العاملون', getTotal(workers, workerRows)],
        ['المستخدمون', getTotal(users, userRows)],
    ]);

    appendSection('حالة الشركات', ['الحالة', 'العدد'], [
        ['نشطة', companyRows.filter((company) => company.status === 'active').length],
        ['موقوفة', companyRows.filter((company) => company.status !== 'active').length],
        ['مؤرشفة', getTotal(archivedCompanies, archivedRows)],
    ]);

    appendSection('الحالة التشغيلية', ['النوع', 'نشط', 'غير نشط', 'الإجمالي'], [
        ['المحطات', ...Object.values(entityStatusCounts(stationRows)), stationRows.length],
        ['المركبات', ...Object.values(entityStatusCounts(vehicleRows)), vehicleRows.length],
        ['السائقون', ...Object.values(entityStatusCounts(driverRows)), driverRows.length],
        ['العاملون', ...Object.values(entityStatusCounts(workerRows)), workerRows.length],
    ]);

    const companyNames = new Map(
        [...companyRows, ...archivedRows].map((company) => [String(company.id), company.name])
    );
    const stationSales = Array.isArray(reports?.data?.by_station) ? reports.data.by_station : [];
    appendSection('المبيعات حسب المحطة', ['المحطة', 'المبيعات (ج.م)', 'اللترات', 'المعاملات'], stationSales.map((item) => [
        namedEntity(item.station, item.station_id ? `محطة #${item.station_id}` : 'محطة غير محددة'),
        Number(item.sales) || 0,
        Number(item.liters) || 0,
        Number(item.tx_count) || 0,
    ]));

    const companySales = Array.isArray(reports?.data?.by_company) ? reports.data.by_company : [];
    appendSection('المبيعات حسب الشركة', ['الشركة', 'المبيعات (ج.م)', 'اللترات', 'المعاملات'], companySales.map((item) => {
        const companyId = item.company_id ?? item.company?.id;
        return [
            namedEntity(item.company, companyNames.get(String(companyId)) || (companyId ? `شركة #${companyId}` : 'شركة غير محددة')),
            Number(item.sales) || 0,
            Number(item.liters) || 0,
            Number(item.tx_count) || 0,
        ];
    }));

    appendSection('أسعار الوقود', ['نوع الوقود', 'سعر اللتر (ج.م)'], fuelRows.map((fuel) => [
        namedEntity(fuel, 'وقود'),
        Number(fuel.price_per_liter ?? fuel.price) || 0,
    ]));

    appendSection('العاملون حسب الدور والحالة', ['الدور', 'نشط', 'غير نشط', 'الإجمالي'], [
        ['عمال المحطات', ...Object.values(entityStatusCounts(workerRows.filter((worker) => worker.role === 'attendant' || worker.type === 'attendant')))],
        ['باقي العاملين', ...Object.values(entityStatusCounts(workerRows.filter((worker) => worker.role !== 'attendant' && worker.type !== 'attendant')))],
    ].map((row) => [...row, Number(row[1]) + Number(row[2])]));

    const auditGroups = new Map();
    auditRows.forEach((entry) => {
        const label = entry.entity_type || entry.action || 'أخرى';
        auditGroups.set(label, (auditGroups.get(label) || 0) + 1);
    });
    appendSection('سجل التدقيق - آخر 50 سجلًا', ['النوع', 'عدد السجلات'], [...auditGroups.entries()].map(([label, count]) => [label, count]));

    return output;
}

function showError(message) {
    const error = document.querySelector('#dashboard-error');
    error.textContent = message;
    error.hidden = false;
}

async function loadDashboard() {
    const button = document.querySelector('#dashboard-refresh');
    const error = document.querySelector('#dashboard-error');
    const token = window.localStorage.getItem('petrofleet_token');

    error.hidden = true;
    if (!token) {
        showError('لم يتم العثور على جلسة دخول. سجّل الدخول ثم أعد فتح لوحة الإدارة.');
        return;
    }

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    try {
        const resources = [
            ['dashboard', 'ملخص التشغيل'],
            ['reports', 'التقارير'],
            ['companies', 'الشركات'],
            ['companies/archived', 'الشركات المؤرشفة'],
            ['stations', 'المحطات'],
            ['vehicles', 'المركبات'],
            ['drivers', 'السائقون'],
            ['workers', 'العاملون'],
            ['users', 'المستخدمون'],
            ['fuel-types', 'أنواع الوقود'],
            ['audit-logs?per_page=50', 'سجل التدقيق'],
        ];
        const responses = await Promise.all(resources.map(([path, label]) => fetchResource(path, label, token)));
        const [dashboard, reports, companies, archivedCompanies, stations, vehicles, drivers, workers, users, fuels, auditLogs] = responses;
        latestDashboardData = { dashboard, reports, companies, archivedCompanies, stations, vehicles, drivers, workers, users, fuels, auditLogs };
        renderDashboard(latestDashboardData);
        document.querySelector('#dashboard-export-excel').disabled = false;

        const updated = document.querySelector('#dashboard-last-updated');
        updated.textContent = `آخر تحديث: ${new Intl.DateTimeFormat('ar-EG', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date())}`;
    } catch (error) {
        console.error('Admin dashboard data loading failed:', error);
        showError(error instanceof Error ? error.message : 'حدث خطأ أثناء تحميل بيانات لوحة الإدارة.');
    } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
    }
}

document.querySelector('#dashboard-refresh')?.addEventListener('click', loadDashboard);
document.querySelector('#dashboard-export-excel')?.addEventListener('click', () => {
    if (!latestDashboardData) return;

    try {
        const date = new Date().toISOString().slice(0, 10);
        downloadExcelCsv(buildDashboardExportRows(latestDashboardData), `لوحة-مؤشرات-الإدارة-${date}`);
    } catch (error) {
        console.error('Admin dashboard Excel export failed:', error);
        showError(error instanceof Error ? error.message : 'تعذر تصدير بيانات لوحة الإدارة.');
    }
});
document.querySelector('#dashboard-export-pdf')?.addEventListener('click', () => window.print());

const sidebar = document.querySelector('#admin-sidebar');
document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => {
    if (sidebar) Offcanvas.getOrCreateInstance(sidebar).hide();
});

document.querySelector('#admin-logout-form')?.addEventListener('submit', (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const token = window.localStorage.getItem('petrofleet_token');

    const finishLogout = () => {
        window.localStorage.removeItem('petrofleet_token');
        window.localStorage.removeItem('petrofleet_user');
        window.localStorage.removeItem('petrofleet_persona');
        form.submit();
    };

    if (!token) {
        finishLogout();
        return;
    }

    fetch('/api/v1/auth/logout', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        },
    }).then((response) => {
        if (!response.ok) console.error(`Token revocation failed (HTTP ${response.status}).`);
    }).catch((error) => {
        console.error('Token revocation failed:', error);
    }).finally(finishLogout);
});

loadDashboard();
