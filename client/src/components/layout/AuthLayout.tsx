import { PageContainer } from "@/components/layout/PageContainer";
import { ShelfItem } from "@/components/ui/ShelfItem";
import type { ReactNode } from "react";

interface Props {
    title: string;
    lead: ReactNode;
    children?: ReactNode;
    /** второстепенное действие на ценнике под формой */
    ticket?: ReactNode;
}

/** Общий вид входа, регистрации и подтверждения почты: заголовок слева, форма на полке справа */
export const AuthLayout = ({ title, lead, children, ticket }: Props) => (
    <PageContainer className="py-8 md:py-16">
        <div className="mx-auto grid max-w-4xl items-center gap-8 md:grid-cols-2 md:gap-16">
            <div className="flex min-w-0 flex-col gap-4">
                <h1 className="text-4xl leading-none font-black tracking-tight text-balance md:text-6xl">{title}</h1>
                <p className="max-w-sm text-base leading-7 font-normal wrap-break-word text-text-secondary">{lead}</p>
            </div>

            <ShelfItem
                ticket={ticket && <div className="rounded-b-xl bg-paper px-4 py-3 text-center text-sm text-ink">{ticket}</div>}
            >
                <div className="flex flex-col gap-4 pb-5">{children}</div>
            </ShelfItem>
        </div>
    </PageContainer>
);
