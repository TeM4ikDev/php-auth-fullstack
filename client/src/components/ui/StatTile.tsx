import { Block } from "@/components/ui/Block";
import { Skeleton } from "@/components/ui/Skeleton";
import type { ReactNode } from "react";

interface Props {
    label: string;
    value: ReactNode;
    unit?: string;
    footer?: ReactNode;
    isLoading?: boolean;
}

export const StatTile = ({ label, value, unit, footer, isLoading = false }: Props) => (
    <Block variant="lighter" className="!gap-1.5">
        <p className="text-xs font-normal leading-4 text-text-secondary">{label}</p>
        {isLoading ? (
            <Skeleton className="h-6 w-2/3 rounded-lg" />
        ) : (
            <p className="flex min-w-0 items-baseline gap-1">
                <span className="truncate text-xl leading-6 tabular-nums text-text-primary">{value}</span>
                {unit && <span className="shrink-0 text-xs font-normal text-text-secondary">{unit}</span>}
            </p>
        )}
        {footer}
    </Block>
);
