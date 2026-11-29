import { Block } from "@/components/ui/Block";
import type { ReactNode } from "react";

interface Props {
    icon: ReactNode;
    title: string;
    description?: string;
    control?: ReactNode;
    onClick?: () => void;
}

export const SettingRow = ({ icon, title, description, control, onClick }: Props) => (
    <Block variant="lighter" className="!flex-row items-center !gap-3 !p-3" onClick={onClick} showChevron={!!onClick}>
        <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-surface-overlay text-text-secondary">{icon}</span>
        <span className="flex min-w-0 flex-1 flex-col gap-0.5">
            <span className="truncate text-sm text-text-primary">{title}</span>
            {description && <span className="text-xs font-normal leading-4 text-text-secondary">{description}</span>}
        </span>
        {control}
    </Block>
);
