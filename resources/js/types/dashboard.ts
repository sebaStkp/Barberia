export interface DashboardAppointment {
    id: number;
    date: string;
    start_time: string;
    end_time: string;
    status: string;
    total: number;
    client: {
        name: string;
        phone: string | null;
        whatsapp_phone: string | null;
    };
    barber?: string | null;
    services: { name: string; price: number }[];
}

export interface PeriodIncome {
    current: number;
    previous: number;
    change_percent: number | null;
}

export interface DashboardMetrics {
    income_periods: {
        today: PeriodIncome;
        week: PeriodIncome;
        month: PeriodIncome;
    };
    estimated_income_periods: {
        today: number;
        week: number;
        month: number;
        previous_today: number;
        previous_week: number;
        previous_month: number;
    };
    appointments_today: DashboardAppointment[];
    upcoming_appointment: DashboardAppointment | null;
    appointment_counts_month: {
        completed: number;
        confirmed: number;
        cancelled: number;
        no_show: number;
        resolved: number;
    };
    cancellation_rate_month: number | null;
    no_show_rate_month: number | null;
    average_ticket_month: number | null;
    top_services_month: {
        id: number | null;
        name: string;
        appointments_count: number;
        revenue: number;
    }[];
    income_last_six_months: { month: string; income: number }[];
    demand_month: {
        hours: { hour: string; count: number }[];
        days: { day: string; count: number }[];
    };
    customers_month: { new: number; returning: number };
    barber_ranking?: {
        id: number;
        name: string;
        income: number;
        completed_appointments: number;
        average_ticket: number | null;
    }[];
    alerts?: {
        without_schedule: { id: number; name: string }[];
        without_services: { id: number; name: string }[];
    };
}
