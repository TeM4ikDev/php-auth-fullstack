import { Logo } from "@/components/layout/Logo";
import { useRoutes } from "@/hooks/useRoutes";
import { Link } from "react-router-dom";

export const Footer = () => {
    const { headerRoutes } = useRoutes();

    return (
        <footer className="w-full border-t border-surface-border">
            <div className="mx-auto flex w-full max-w-6xl flex-col items-center gap-4 px-4 py-8 text-center md:flex-row md:justify-between md:px-6 md:text-left">
                <div className="flex flex-col items-center gap-2 md:items-start">
                    <Logo />
                    <p className="text-xs font-normal text-text-secondary">
                        An educational project. No real orders or payments are processed.
                    </p>
                </div>

                <nav className="flex gap-5 text-sm text-text-secondary">
                    {headerRoutes.map(({ path, label }) => (
                        <Link key={path} to={path} className="hover:text-text-primary">
                            {label}
                        </Link>
                    ))}
                </nav>
            </div>
        </footer>
    );
};
