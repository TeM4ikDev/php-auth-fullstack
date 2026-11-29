import type { ReactNode } from "react";

interface Props {
    children: ReactNode;
    ticket?: ReactNode;
}

export const ShelfItem = ({ children, ticket }: Props) => (
    <div className="flex h-full w-full min-w-0 flex-col">
        <div className="px-2 md:px-3">{children}</div>
        <div aria-hidden className="h-2.5 shrink-0 border-t border-white/25 bg-surface-border-strong" />
        {ticket && <div className="flex flex-1 flex-col px-3 pb-6 md:px-4">{ticket}</div>}
    </div>
);
