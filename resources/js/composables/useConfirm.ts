import Swal from 'sweetalert2';

export function useConfirm() {
    return {
        async confirm(message: string, title = '¿Confirmar acción?'): Promise<boolean> {
            const result = await Swal.fire({
                title,
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Confirmar',
                cancelButtonText: 'Cancelar',
                background: 'var(--color-secondary-base)',
                color: '#f8fafc',
                confirmButtonColor: 'var(--color-accent-danger)',
                cancelButtonColor: 'var(--color-secondary-surface)',
            });
            return result.isConfirmed;
        },
    };
}
