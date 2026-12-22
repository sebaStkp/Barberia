export type ReportPeriod =
    | 'today'
    | 'this_week'
    | 'this_month'
    | 'last_month'
    | 'last_3_months'
    | 'custom';

export interface ReportFilters {
    period: ReportPeriod;
    start_date: string;
    end_date: string;
    barbero_id: number | null;
    servicio_id: number | null;
}

export interface ReportTrendPoint {
    date: string;
    appointments: number;
    actual_income: number;
    projected_income: number;
}

export interface ReportData {
    filters: ReportFilters;
    period_label: string;
    previous_range: {
        start_date: string;
        end_date: string;
    };
    summary: {
        revenue: {
            actual: number;
            projected: number;
            previous_actual: number;
            previous_projected: number;
            change_percent: number | null;
            projected_change_percent: number | null;
        };
        average_ticket: {
            value: number | null;
            previous_value: number | null;
            change_percent: number | null;
        };
        attendance: {
            rate: number | null;
            previous_rate: number | null;
            change_percent: number | null;
            cancellation_rate: number | null;
            no_show_rate: number | null;
            completed_count: number;
            confirmed_count: number;
            cancelled_count: number;
            no_show_count: number;
        };
        retention: {
            rate: number | null;
            previous_rate: number | null;
            change_percent: number | null;
            returning_clients: number;
            new_clients: number;
            total_clients: number;
        };
    };
    trend: {
        grouping: 'daily' | 'weekly';
        points: ReportTrendPoint[];
    };
    services: {
        id: number | null;
        name: string;
        visits: number;
        revenue: number;
        revenue_percent: number;
    }[];
    barbers: {
        id: number;
        name: string;
        completed: number;
        revenue: number;
        average_ticket: number | null;
        cancellation_rate: number | null;
    }[];
    demand: {
        days: string[];
        rows: {
            hour: string;
            counts: number[];
        }[];
        total: number;
        max_count: number;
    };
    top_clients: {
        id: number;
        name: string;
        phone: string;
        visits: number;
        total_spent: number;
        last_visit: string;
    }[];
}

export interface ReportFilterOption {
    id: number;
    name: string;
}
