import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash?: {
        success?: string | null;
        error?: string | null;
    };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export type UserRole = 'superadmin' | 'admin' | 'karyawan' | 'user';

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    avatar?: string | null;
    phone?: string | null;
    address?: string | null;
    child_name?: string | null;
    child_birth_date?: string | null;
    child_gender?: 'Laki' | 'Perempuan' | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;
