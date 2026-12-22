const currencyFormatter = new Intl.NumberFormat('es-BO', {
    style: 'currency',
    currency: 'BOB',
    minimumFractionDigits: 2,
});

export function formatBs(value: number | string | null | undefined): string {
    return currencyFormatter.format(Number(value ?? 0));
}

export function formatDate(value: string): string {
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Intl.DateTimeFormat('es-BO', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    }).format(new Date(year, month - 1, day));
}

export function formatMonth(value: string): string {
    const [year, month] = value.split('-').map(Number);

    return new Intl.DateTimeFormat('es-BO', { month: 'short' }).format(
        new Date(year, month - 1, 1),
    );
}

export function formatTime(value: string): string {
    return value.slice(0, 5);
}

export function statusLabel(status: string): string {
    return (
        {
            confirmada: 'Confirmada',
            completada: 'Atendida',
            cancelada: 'Cancelada',
            no_asistio: 'No asistió',
        }[status] ?? status
    );
}

export function statusSeverity(
    status: string,
): 'success' | 'info' | 'warn' | 'secondary' {
    if (status === 'completada') return 'success';
    if (status === 'cancelada' || status === 'no_asistio') return 'warn';
    if (status === 'confirmada') return 'info';

    return 'secondary';
}
