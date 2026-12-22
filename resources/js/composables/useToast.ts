import { toast } from 'vue-sonner';

export function useToast() {
    return {
        success: (message: string, duration?: number) => toast.success(message, { duration }),
        error: (message: string, duration?: number) => toast.error(message, { duration }),
        warning: (message: string, duration?: number) => toast.warning(message, { duration }),
    };
}
