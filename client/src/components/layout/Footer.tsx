import { Logo } from "@/components/layout/Logo";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { observer } from "mobx-react-lite";
import { Link } from "react-router-dom";

interface FooterLink {
    label: string;
    to: string;
}

const LEGAL_LINKS: FooterLink[] = [
    { label: "Terms of Use", to: "/terms" },
    { label: "Privacy Policy", to: "/privacy" },
    { label: "Cookie Policy", to: "/cookies" },
    { label: "Refund Policy", to: "/refunds" },
];

const SUPPORT_LINKS: FooterLink[] = [
    { label: "Delivery", to: "/delivery" },
    { label: "Returns", to: "/returns" },
    { label: "Payment methods", to: "/payment" },
    { label: "Contact us", to: "/contact" },
];

const SHOP_LINKS: FooterLink[] = [
    { label: RoutesConfig.CATALOG.label, to: RoutesConfig.CATALOG.path },
    { label: "Cart", to: RoutesConfig.CART.path },
    { label: RoutesConfig.FAVORITES.label, to: RoutesConfig.FAVORITES.path },
    { label: RoutesConfig.ORDERS.label, to: RoutesConfig.ORDERS.path },
];

const GUEST_LINKS: FooterLink[] = [
    { label: RoutesConfig.LOGIN.label, to: RoutesConfig.LOGIN.path },
    { label: RoutesConfig.REGISTER.label, to: RoutesConfig.REGISTER.path },
];

const MEMBER_LINKS: FooterLink[] = [
    { label: RoutesConfig.PROFILE.label, to: RoutesConfig.PROFILE.path },
    { label: RoutesConfig.ORDERS.label, to: RoutesConfig.ORDERS.path },
];

const FooterColumn = ({ title, links }: { title: string; links: FooterLink[] }) => (
    <nav aria-label={title} className="flex min-w-0 flex-col gap-3">
        <h2 className="text-sm text-text-primary">{title}</h2>
        <ul className="flex flex-col gap-2.5">
            {links.map(({ label, to }) => (
                <li key={label}>
                    <Link to={to} className="text-sm font-normal text-text-secondary transition-colors hover:text-text-primary">
                        {label}
                    </Link>
                </li>
            ))}
        </ul>
    </nav>
);

export const Footer = observer(() => {
    const { userStore: { isAuth } } = useStore();

    return (
        <footer className="w-full border-t border-surface-border bg-surface/60 backdrop-blur-sm">
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-10 px-4 py-10 md:px-6 md:py-14">
                <div className="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.4fr_repeat(4,1fr)]">
                    <div className="flex max-w-xs flex-col items-start gap-4 sm:col-span-2 lg:col-span-1">
                        <Logo />
                        <p className="text-sm font-normal leading-6 text-text-secondary">
                            Phones, laptops, clothes and more in one catalog, with clear prices and fast checkout.
                        </p>
                    </div>

                    <FooterColumn title="Shop" links={SHOP_LINKS} />
                    <FooterColumn title="Account" links={isAuth ? MEMBER_LINKS : GUEST_LINKS} />
                    <FooterColumn title="Support" links={SUPPORT_LINKS} />
                    <FooterColumn title="Legal" links={LEGAL_LINKS} />
                </div>

                <div className="flex flex-col gap-3 border-t border-surface-border pt-6 text-xs font-normal text-text-secondary sm:flex-row sm:items-center sm:justify-between">
                    <p>© {new Date().getFullYear()} Nordshelf. All rights reserved.</p>
                    <p>Secure payments by Stripe</p>
                </div>
            </div>
        </footer>
    );
});
