export type OrderStatus = 'pending' | 'in_progress' | 'completed' | 'cancelled';

export type OrderHistoryItem = {
    id: number;
    order_number: string;
    created_at: string | null;
    status: OrderStatus;
    status_label: string;
    total_minor: number | null;
    total_formatted: string | null;
    balance_minor: number | null;
    balance_formatted: string | null;
    report_url: string | null;
};
