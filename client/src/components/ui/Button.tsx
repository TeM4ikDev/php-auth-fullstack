import { RoutesConfig, type RouteKey } from "@/types/pagesConfig";
import { cn } from "@/utils/cn";
import React, { type ReactNode } from "react";
import { NavLink } from "react-router-dom";

type ButtonColor = "primary" | "secondary" | "success" | "danger" | "ghost" | "none";

interface Props {
    text?: string | ReactNode;
    onClick?: () => void;
    routeKey?: RouteKey;
    color?: ButtonColor;
    widthMin?: boolean;
    openNewPage?: boolean;
    href?: string;
    formSubmit?: boolean;
    disabled?: boolean;
    className?: string;
    icon?: ReactNode;
    loading?: boolean;
    ariaLabel?: string;
}

const BUTTON_COLORS: Record<ButtonColor, string> = {
    primary: "bg-primary text-primary-contrast border border-primary/50 active:bg-primary-hover md:hover:bg-primary-hover",
    secondary: "bg-surface-overlay text-text-primary border border-surface-border-strong active:bg-surface-border md:hover:bg-surface-border",
    success: "bg-success text-primary-contrast border border-success/50 active:bg-success-soft md:hover:bg-success-soft",
    danger: "bg-error text-primary-contrast border border-error/50 active:bg-error-soft md:hover:bg-error-soft",
    ghost: "bg-transparent text-text-secondary border border-surface-border active:bg-surface-overlay md:hover:bg-surface-overlay",
    none: "",
};

export const Button = React.memo(({ text, onClick, routeKey, icon, widthMin = false, href, className, openNewPage = false, disabled = false, formSubmit = false, color = "primary", loading = false, ariaLabel }: Props) => {
    const disabledColor = color === "none"
        ? "text-text-tertiary"
        : "bg-surface-overlay border border-surface-border text-text-tertiary";

    const isIconOnly = !text;
    const buttonWidth = isIconOnly ? "aspect-square w-auto shrink-0" : !widthMin ? "w-full" : "w-min";

    let path = '';
    if (routeKey) path = RoutesConfig[routeKey]?.path ?? '/';
    if (!path && href) path = href;

    const renderButton = () => (
        <button
            type={formSubmit ? 'submit' : 'button'}
            onClick={onClick}
            aria-label={ariaLabel}
            className={cn(
                buttonWidth,
                (disabled || loading) ? cn(disabledColor, "cursor-not-allowed") : BUTTON_COLORS[color],
                "relative flex !font-bold text-sm flex-row justify-center items-center text-nowrap transition-all duration-200 gap-3 rounded-xl",
                isIconOnly ? "p-2.5 glass-border" : "py-2.5 px-4",
                className
            )}
            disabled={disabled || loading}
        >
            <span className={cn("flex flex-row items-center justify-center gap-3", loading && "invisible")}>
                {Array.isArray(icon)
                    ? icon.map((el, idx) => el && React.cloneElement(el as React.ReactElement, { key: (el as React.ReactElement).key ?? idx }))
                    : icon}
                {text}
            </span>

            {loading && (
                <span className="absolute inset-0 flex items-center justify-center">
                    <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />
                </span>
            )}
        </button>
    );

    const asLink = !formSubmit && !!path;

    return asLink ? (
        <NavLink to={path} target={openNewPage ? "_blank" : ''} className={cn("flex z-10", isIconOnly ? "w-auto shrink-0" : buttonWidth)}>
            {renderButton()}
        </NavLink>
    ) : (
        renderButton()
    );
});
