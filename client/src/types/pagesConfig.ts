import { createAxiosInstance } from "@/api/axios.api";
import { HomeIcon, Store, UserIcon } from "lucide-react";
import type { ElementType } from "react";

export type Route = {
    path: string;
    label: string;
    icon?: ElementType;
    showInHeader?: boolean;
    disabled?: boolean;
    admin?: boolean;
    needsAuth?: boolean;
};

export interface Routes {
    [key: string]: Route;
}

const routes = {
    HOME: { path: '/', label: 'Home', showInHeader: true, icon: HomeIcon },
    LOGIN: { path: '/login', label: 'Sign in' },
    REGISTER: { path: '/register', label: 'Sign up' },
    VERIFY_EMAIL: { path: '/verify-email', label: 'Verify email' },
    PROFILE: { path: '/profile', label: 'Profile', showInHeader: true, needsAuth: true, icon: UserIcon },
    CATALOG: { path: '/catalog', label: 'Catalog', showInHeader: true, icon: Store },
    PRODUCT: { path: '/catalog/:slug', label: 'Product' },
    NOT_FOUND: { path: '/404', label: 'Page not found', disabled: true },
} satisfies Routes;

/** "/" активен только на главной, остальные разделы — и на своих вложенных страницах */
export const isRouteActive = (path: string, pathname: string): boolean =>
    path === "/" ? pathname === "/" : pathname.startsWith(path);

export type RouteKey = keyof typeof routes;

// Record<RouteKey, Route> instead of typeof routes: otherwise every route narrows
// to its own literal shape and Object.values() loses the optional fields.
export const RoutesConfig: Record<RouteKey, Route> = routes;

class ApiConfig {
    auth = {
        baseInstance: createAxiosInstance('auth/'),
        login: "login",
        register: "register",
        verifyEmail: "verify-email",
        refresh: "refresh",
        logout: "logout",
        profile: "profile",
    };

    users = {
        baseInstance: createAxiosInstance('users/'),
        me: 'me',
    };

    profile = {
        baseInstance: createAxiosInstance(''),
        root: 'profile',
        password: 'profile/password',
    };

    catalog = {
        baseInstance: createAxiosInstance('catalog/'),
        stores: 'stores',
        categories: 'categories',
        products: 'products',
        filters: 'filters',
    };
}

export const apiConfig = new ApiConfig();
