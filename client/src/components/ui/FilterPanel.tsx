import { Block } from "@/components/ui/Block";
import { Button } from "@/components/ui/Button";
import { Chip, ChipGroup } from "@/components/ui/Chip";
import { Input } from "@/components/ui/Input";
import { cn } from "@/utils/cn";
import { Activity, ArrowUpDown, ChevronDown, Filter, RotateCcw, Search, SlidersHorizontal } from "lucide-react";
import { useState, type ReactNode } from "react";

interface PanelButtonProps {
    children: ReactNode;
    onClick: () => void;
    label: string;
    active?: boolean;
    badge?: number;
    disabled?: boolean;
    loading?: boolean;
}

export const PanelButton = ({ children, onClick, label, active = false, badge = 0, disabled = false, loading = false }: PanelButtonProps) => (
    <span className="relative flex shrink-0">
        <Button color={active ? "primary" : "secondary"} icon={children} onClick={onClick} disabled={disabled} loading={loading} ariaLabel={label} />
        {badge > 0 && (
            <span className="pointer-events-none absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[0.625rem] font-bold text-primary-contrast ring-2 ring-surface">
                {badge}
            </span>
        )}
    </span>
);

export interface FilterPanelChip {
    key: string;
    label: string;
    image?: ReactNode;
    active: boolean;
    disabled?: boolean;
    onClick: () => void;
    onClear?: () => void;
}

export const FilterChip = ({ label, image, active, disabled = false, onClick, onClear }: Omit<FilterPanelChip, "key">) => (
    <Chip text={label} image={image} active={active} disabled={disabled} chevron={!onClear} onClick={onClick} onRemove={onClear} />
);

interface Props {
    search?: {
        value: string;
        onChange: (value: string) => void;
        placeholder: string;
        inputMode?: "text" | "numeric";
    };
    live?: { active: boolean; onToggle: () => void };
    refresh?: { onClick: () => void; loading?: boolean };
    onSettings?: () => void;
    filters?: { onOpen: () => void; count: number };
    sort?: { onOpen: () => void; active: boolean };
    chips?: FilterPanelChip[];
    extraChips?: ReactNode;
    collapsible?: boolean;
    sticky?: boolean;
    below?: ReactNode;
    className?: string;
    /** раскрытое содержимое фильтра внутри панели, под чипами */
    children?: ReactNode;
    /** с ширины md (768px) чипы идут колонкой — панель можно ставить сбоку от контента */
    verticalOnWide?: boolean;
}

export const FilterPanel = ({ sticky = false, below, ...props }: Props) => {
    if (!sticky && !below) return <FilterPanelBody {...props} />;

    return (
        <div className={cn("flex w-full shrink-0 flex-col gap-2", sticky && "sticky top-0 z-40 -my-2 bg-surface py-2")}>
            <FilterPanelBody {...props} />
            {below}
        </div>
    );
};

const FilterPanelBody = ({
    search,
    live,
    refresh,
    onSettings,
    filters,
    sort,
    chips = [],
    extraChips,
    collapsible = false,
    className,
    verticalOnWide = false,
    children,
}: Omit<Props, "sticky" | "below">) => {
    const [collapsed, setCollapsed] = useState(false);

    const hasChips = chips.length > 0 || !!extraChips;
    const canCollapse = collapsible && hasChips;
    const showChips = hasChips && !(canCollapse && collapsed);
    const hasTopRow = !!search || !!live || !!refresh || !!onSettings || canCollapse || !hasChips;

    const filterButtons = (
        <>
            {filters && (
                <PanelButton active={filters.count > 0} onClick={filters.onOpen} label="Filters" badge={filters.count}>
                    <Filter className="h-4 w-4" />
                </PanelButton>
            )}
            {sort && (
                <PanelButton active={sort.active} onClick={sort.onOpen} label="Sort">
                    <ArrowUpDown className="h-4 w-4" />
                </PanelButton>
            )}
        </>
    );

    const searchInput = search && (
        <Input
            value={search.value}
            inputMode={search.inputMode}
            onChange={(event) => search.onChange(event.target.value)}
            placeholder={search.placeholder}
            icon={<Search className="h-4 w-4" />}
            showClearButton
            onClear={() => search.onChange("")}
            className="py-2.5"
        />
    );

    if (searchInput && !hasChips && !filters && !sort && !live && !refresh && !onSettings) {
        return <div className={cn("w-full shrink-0", className)}>{searchInput}</div>;
    }

    return (
        <Block className={cn("shrink-0 !gap-2.5", className)}>
            {hasTopRow && (
                <div className="flex w-full items-center gap-2">
                    {searchInput ? <div className="min-w-0 flex-1">{searchInput}</div> : <span className="flex-1" />}
                    {!hasChips && filterButtons}
                    {live && (
                        <PanelButton active={live.active} onClick={live.onToggle} label="Live updates">
                            <Activity className="h-4 w-4" />
                        </PanelButton>
                    )}
                    {refresh && (
                        <PanelButton onClick={refresh.onClick} loading={refresh.loading} label="Refresh">
                            <RotateCcw className="h-4 w-4" />
                        </PanelButton>
                    )}
                    {onSettings && (
                        <PanelButton onClick={onSettings} label="Display settings">
                            <SlidersHorizontal className="h-4 w-4" />
                        </PanelButton>
                    )}
                    {canCollapse && (
                        <PanelButton onClick={() => setCollapsed((value) => !value)} label="Collapse filters">
                            <ChevronDown className={cn("h-4 w-4 transition-transform", !collapsed && "rotate-180")} />
                        </PanelButton>
                    )}
                </div>
            )}

            {showChips && (
                <div className={cn("flex w-full items-center gap-2", verticalOnWide && "md:flex-col md:items-stretch")}>
                    {filterButtons}
                    <div className="min-w-0 flex-1">
                        <ChipGroup className={cn("w-full overflow-x-auto scrollbar-hide", verticalOnWide && "md:flex-col md:items-stretch md:*:justify-between")}>
                            {chips.map(({ key, ...chip }) => (
                                <FilterChip key={key} {...chip} />
                            ))}
                            {extraChips}
                        </ChipGroup>
                    </div>
                </div>
            )}

            {showChips && children}
        </Block>
    );
};
