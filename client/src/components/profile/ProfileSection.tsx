import type { ReactNode } from "react";

interface Props {
    title: string;
    description: string;
    children: ReactNode;
}

/** Строка настроек: слева что это, справа — само действие */
export const ProfileSection = ({ title, description, children }: Props) => (
    <section className="grid gap-4 border-t border-surface-border py-8 md:grid-cols-[1fr_1.4fr] md:gap-12">
        <div className="flex flex-col gap-1.5">
            <h2 className="text-lg">{title}</h2>
            <p className="max-w-xs text-sm leading-6 font-normal text-text-secondary">{description}</p>
        </div>
        <div className="min-w-0">{children}</div>
    </section>
);
