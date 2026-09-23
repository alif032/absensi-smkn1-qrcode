import { usePage } from '@inertiajs/vue3';

interface AuthUser {
    id: number;
    name: string;
    email: string;
    roles: string[];
    permissions: string[];
}

interface PageProps {
    auth: {
        user: AuthUser | null;
    };
    [key: string]: unknown;
}

export function usePermission() {
    const page = usePage<PageProps>();

    const hasRole = (role: string | string[]): boolean => {
        const roles = page.props.auth.user?.roles || [];
        if (Array.isArray(role)) {
            return role.some((r) => roles.includes(r));
        }
        return roles.includes(role);
    };

    const hasPermission = (permission: string | string[]): boolean => {
        const permissions = page.props.auth.user?.permissions || [];
        if (Array.isArray(permission)) {
            return permission.some((p) => permissions.includes(p));
        }
        return permissions.includes(permission);
    };

    return { hasRole, hasPermission };
}