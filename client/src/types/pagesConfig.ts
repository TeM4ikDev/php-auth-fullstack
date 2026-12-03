import { createAxiosInstance } from "@/api/axios.api";
import { HomeIcon, MessageSquareText, Receipt, Store, UserIcon } from "lucide-react";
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
    ORDERS: { path: '/orders', label: 'Orders', showInHeader: true, needsAuth: true, icon: Receipt },
    ORDER: { path: '/orders/:id', label: 'Order' },
    ORDER_PAY: { path: '/orders/:id/pay', label: 'Payment' },
    CART: { path: '/cart', label: 'Cart' },
    FAVORITES: { path: '/favorites', label: 'Favorites' },
    ASSISTANT: { path: '/assistant', label: 'Assistant', showInHeader: true, needsAuth: true, icon: MessageSquareText },
    NOT_FOUND: { path: '/404', label: 'Page not found', disabled: true },
} satisfies Routes;

export const isRouteActive = (path: string, pathname: string): boolean =>
    path === "/" ? pathname === "/" : pathname.startsWith(path);

export type RouteKey = keyof typeof routes;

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
        priceHistory: 'price-history',
    };

    search = {
        baseInstance: createAxiosInstance(''),
        root: 'search',
    };

    orders = {
        baseInstance: createAxiosInstance(''),
        root: 'orders',
    };

    assistant = {
        baseInstance: createAxiosInstance(''),
        chat: 'recommendations/chat',
        conversations: 'recommendations/conversations',
    };
}

export const apiConfig = new ApiConfig();
