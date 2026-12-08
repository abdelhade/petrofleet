function safeFileName(value) {
    const name = String(value || 'petrofleet-export')
        .replace(/[<>:"/\\|?*\u0000-\u001f]/g, '-')
        .trim();

    return name || 'petrofleet-export';
}

function csvCell(value) {
    let text = value === null || value === undefined ? '' : String(value);
    if (/^[\t\r=+\-@]/.test(text)) text = `'${text}`;
    return `"${text.replace(/"/g, '""')}"`;
}

export function downloadExcelCsv(rows, fileName) {
    if (!Array.isArray(rows) || rows.some((row) => !Array.isArray(row))) {
        throw new TypeError('بيانات التصدير غير صالحة.');
    }

    const csv = rows.map((row) => row.map(csvCell).join(',')).join('\r\n');
    const blob = new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = `${safeFileName(fileName)}.csv`;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 0);
}
