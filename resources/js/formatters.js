export function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

export function formatDate(value, options = {}) {
    if (!value) {
        return '—';
    }

    const date = typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? new Date(`${value}T12:00:00`)
        : new Date(value);

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...options,
    }).format(date);
}

export function formatStatus(value) {
    const labels = {
        active: 'Aktif',
        available: 'Tersedia',
        cancelled: 'Dibatalkan',
        draft: 'Draf',
        ended: 'Berakhir',
        ending_soon: 'Segera berakhir',
        high: 'Tinggi',
        in_progress: 'Diproses',
        maintenance: 'Perawatan',
        low: 'Rendah',
        occupied: 'Terisi',
        normal: 'Normal',
        open: 'Baru',
        overdue: 'Terlambat',
        paid: 'Lunas',
        partial: 'Sebagian',
        pending: 'Menunggu diterima',
        resolved: 'Selesai',
        urgent: 'Urgent',
        unpaid: 'Belum dibayar',
    };

    return labels[value] ?? String(value ?? '').replaceAll('_', ' ');
}

export function localDateInput(value = new Date()) {
    const date = new Date(value);
    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());

    return date.toISOString().slice(0, 10);
}

export function localMonthInput(value = new Date()) {
    const date = new Date(value);
    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());

    return date.toISOString().slice(0, 7);
}

export function utcTimestamp() {
    return new Date().toISOString();
}

export function whatsappLink(phone, message) {
    const digits = String(phone ?? '').replace(/\D/g, '');
    const internationalNumber = digits.startsWith('0')
        ? `62${digits.slice(1)}`
        : digits.startsWith('8')
            ? `62${digits}`
            : digits;

    return internationalNumber ? `https://wa.me/${internationalNumber}?text=${encodeURIComponent(message)}` : null;
}
