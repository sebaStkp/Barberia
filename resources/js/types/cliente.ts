export interface Cliente {
    id: number;
    nombre: string;
    telefono: string;
    citas_count: number;
    observaciones: string | null;
}

export interface ClientePaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginatedClientes {
    data: Cliente[];
    links: ClientePaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface ClienteFilters {
    buscar: string;
    per_page: number;
    scope: 'all' | 'mine';
}
