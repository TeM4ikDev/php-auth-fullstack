import { RoutesConfig } from "@/types/pagesConfig";
import { Link } from "react-router-dom";
import { LogoMark } from "@/components/layout/LogoMark";

export const Logo = () => (
    <Link to={RoutesConfig.HOME.path} className="flex shrink-0 items-center gap-2.5 text-lg text-text-primary">
        <LogoMark />
        Nordshelf
    </Link>
);
