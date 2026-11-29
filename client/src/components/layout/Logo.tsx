import { RoutesConfig } from "@/types/pagesConfig";
import { Link } from "react-router-dom";

/** Знак повторяет public/favicon.svg — меняются вместе */
export const Logo = () => (
    <Link to={RoutesConfig.HOME.path} className="flex shrink-0 items-center gap-2.5 text-lg text-text-primary">
        <svg viewBox="0 0 32 32" className="h-8 w-8" aria-hidden>
            <rect width="32" height="32" rx="9" className="fill-primary" />
            <path d="M10 23V9l12 14V9" fill="none" stroke="#fff" strokeWidth="3.2" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
        Nordshelf
    </Link>
);
