import { PanelButton } from "@/components/ui/FilterPanel";
import { useNow } from "@/hooks/useNow";
import { RefreshCw } from "lucide-react";
import type { ReactNode } from "react";

const TICK_MS = 5000;
const JUST_NOW_S = 5;

const UpdatedAt = ({ at }: { at: string | number }) => {
    const seconds = Math.max(0, Math.round((useNow(TICK_MS) - new Date(at).getTime()) / 1000));

    return (
        <span className="text-xs font-bold text-text-secondary">
            {seconds < JUST_NOW_S
                ? "Updated just now"
                : seconds < 60
                  ? `Updated ${seconds} s ago`
                  : `Updated ${Math.round(seconds / 60)} min ago`}
        </span>
    );
};

interface Props {
    title: string;
    subtitle?: string;
    updatedAt?: string | number | null;
    onRefresh?: () => void;
    refreshing?: boolean;
    actions?: ReactNode;
}

export const PageTitle = ({ title, subtitle, updatedAt, onRefresh, refreshing = false, actions }: Props) => {

    return (
        <div className="flex w-full items-start gap-3">
            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                <h2 className="m-0 text-2xl font-bold text-text-primary">{title}</h2>
                {updatedAt != null && <UpdatedAt at={updatedAt} />}
                {subtitle && <p className="pt-1 text-sm font-bold leading-[1.125rem] text-text-secondary">{subtitle}</p>}
            </div>
            {(actions || onRefresh) && (
                <div className="flex shrink-0 items-center gap-2">
                    {actions}
                    {onRefresh && (
                        <PanelButton onClick={onRefresh} loading={refreshing} label="Refresh">
                            <RefreshCw className="h-4 w-4" />
                        </PanelButton>
                    )}
                </div>
            )}
        </div>
    );
};
