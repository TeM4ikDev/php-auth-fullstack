import { Button } from "@/components/ui/Button";
import { Chip, ChipGroup } from "@/components/ui/Chip";
import { Input } from "@/components/ui/Input";
import { Modal } from "@/components/ui/Modal";
import { Tabs } from "@/components/ui/Tabs";
import { cn } from "@/utils/cn";
import { Check } from "lucide-react";
import { useEffect, useMemo, useState, type ReactNode } from "react";

export interface PickerOption {
    value: string;
    label: string;
    image?: string | ReactNode;
    icon?: ReactNode;
    note?: ReactNode;
    badge?: string;
    sortValue?: number | null;
}

export interface PickerGroup {
    id: string;
    label: string;
    values: readonly string[];
}

interface Props {
    title: string;
    isOpen: boolean;
    setIsOpen: (value: boolean) => void;
    options: PickerOption[];
    value: string[];
    onChange: (value: string[]) => void;
    single?: boolean;
    allowAny?: boolean;
    groups?: PickerGroup[];
    sortable?: boolean;
    loading?: boolean;
}

type SortMode = "name" | "valueDesc" | "valueAsc";

const SORT_MODES: SortMode[] = ["name", "valueDesc", "valueAsc"];
const SORT_LABELS: Record<SortMode, string> = { name: "By name", valueDesc: "Higher first", valueAsc: "Lower first" };
const RENDER_STEP = 20;
const TALL_FROM = 8;

const OptionImage = ({ image }: { image?: string | ReactNode }) => {
    if (!image) return null;

    return typeof image === "string" ? (
        <span className="flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl">
            <img src={image} alt="" loading="lazy" decoding="async" className="h-full w-full object-cover" />
        </span>
    ) : (
        <span className="flex h-12 w-12 items-center justify-center overflow-hidden rounded-xl">{image}</span>
    );
};

interface OptionProps {
    option: PickerOption;
    checked: boolean;
    onClick: () => void;
}

const optionClass = (checked: boolean) =>
    cn("min-w-0 rounded-2xl border border-transparent bg-surface-overlay glass-border transition-colors", checked && "border-primary");

const CheckMark = ({ checked, className }: { checked: boolean; className?: string }) => (
    <span
        aria-hidden
        className={cn(
            "flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors",
            checked ? "border-primary bg-primary" : "border-text-secondary bg-surface-scrim",
            className
        )}
    >
        {checked && <Check className="h-3 w-3 text-primary-contrast" strokeWidth={3} />}
    </span>
);

const OptionBadge = ({ text, className }: { text: string; className?: string }) => (
    <span className={cn("shrink-0 rounded-md bg-primary px-1.5 py-0.5 text-[0.625rem] font-bold leading-3 text-primary-contrast", className)}>{text}</span>
);

const OptionCard = ({ option, checked, onClick }: OptionProps) => (
    <button
        type="button"
        role="checkbox"
        aria-checked={checked}
        onClick={onClick}
        className={cn(optionClass(checked), "relative flex flex-col items-center gap-1.5 p-2 text-center")}
    >
        <CheckMark checked={checked} className="absolute right-1.5 top-1.5 z-10" />
        {option.badge && <OptionBadge text={option.badge} className="absolute left-1.5 top-1.5 z-10" />}
        <OptionImage image={option.image} />
        <span className="w-full truncate text-xs leading-4 text-text-primary">{option.label}</span>
        {option.note != null && <span className="-mt-1 text-xs font-bold leading-4 text-text-secondary">{option.note}</span>}
    </button>
);

const OptionRow = ({ option, checked, onClick }: OptionProps) => (
    <button
        type="button"
        role="checkbox"
        aria-checked={checked}
        onClick={onClick}
        className={cn(optionClass(checked), "flex min-h-12 items-center gap-2 px-3 py-2 text-left")}
    >
        {option.icon && <span className="flex shrink-0 text-text-secondary">{option.icon}</span>}
        <span className="truncate text-sm text-text-primary">{option.label}</span>
        {option.badge && <OptionBadge text={option.badge} />}
        <span className="ml-auto shrink-0 text-xs font-bold text-text-secondary">{option.note}</span>
        <CheckMark checked={checked} />
    </button>
);

export const PickerModal = ({
    title,
    isOpen,
    setIsOpen,
    options,
    value,
    onChange,
    single = false,
    allowAny = true,
    groups,
    sortable = false,
    loading = false,
}: Props) => {
    const [query, setQuery] = useState("");
    const [activeGroup, setActiveGroup] = useState<string | null>(null);
    const [sortMode, setSortMode] = useState<SortMode>("name");
    const [pinned, setPinned] = useState<string[]>(value);
    const [draft, setDraft] = useState<string[]>(value);
    const [wasOpen, setWasOpen] = useState(isOpen);
    const [sentinel, setSentinel] = useState<HTMLDivElement | null>(null);

    if (wasOpen !== isOpen) {
        setWasOpen(isOpen);

        if (isOpen) {
            setPinned(value);
            setDraft(value);
            setQuery("");
        }
    }

    const limitKey = `${isOpen}|${query}|${activeGroup}|${sortMode}`;
    const [limit, setLimit] = useState({ key: limitKey, size: RENDER_STEP });
    const renderLimit = limit.key === limitKey ? limit.size : RENDER_STEP;

    const group = groups?.find((item) => item.id === activeGroup);

    const sorted = useMemo(() => {
        if (!isOpen) return [];

        const needle = query.trim().toLowerCase();
        const groupValues = group ? new Set(group.values) : null;
        const matched = options.filter(
            (option) => (!needle || option.label.toLowerCase().includes(needle)) && (!groupValues || groupValues.has(option.value))
        );

        const compare = (a: PickerOption, b: PickerOption) => {
            if (!sortable) return 0;
            if (sortMode === "valueDesc") return (b.sortValue ?? -Infinity) - (a.sortValue ?? -Infinity);
            if (sortMode === "valueAsc") return (a.sortValue ?? Infinity) - (b.sortValue ?? Infinity);
            return a.label.localeCompare(b.label);
        };

        const pinnedSet = new Set(pinned);
        return [...matched].sort((a, b) => Number(pinnedSet.has(b.value)) - Number(pinnedSet.has(a.value)) || compare(a, b));
    }, [isOpen, options, query, group, pinned, sortable, sortMode]);

    const withImages = options.some((option) => option.image);
    const Option = withImages ? OptionCard : OptionRow;
    const visible = sorted.slice(0, renderLimit);
    const hasMore = sorted.length > renderLimit;

    useEffect(() => {
        if (!sentinel || !hasMore) return;

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) setLimit({ key: limitKey, size: renderLimit + RENDER_STEP });
            },
            { rootMargin: "400px" }
        );
        observer.observe(sentinel);
        return () => observer.disconnect();
    }, [sentinel, hasMore, renderLimit, limitKey]);

    const selected = new Set(single ? value : draft);
    const groupValues = group ? group.values.filter((item) => options.some((option) => option.value === item)) : [];
    const groupFullySelected = groupValues.length > 0 && groupValues.every((item) => selected.has(item));

    const commit = () => {
        const changed = draft.length !== value.length || draft.some((item) => !value.includes(item));
        if (changed) onChange(draft);
    };

    const select = (optionValue: string) => {
        if (single) {
            onChange(allowAny && value.includes(optionValue) ? [] : [optionValue]);
            setIsOpen(false);
            return;
        }
        setDraft((current) => (current.includes(optionValue) ? current.filter((item) => item !== optionValue) : [...current, optionValue]));
    };

    const toggleGroup = () =>
        setDraft((current) =>
            groupFullySelected ? current.filter((item) => !groupValues.includes(item)) : Array.from(new Set([...current, ...groupValues]))
        );

    const sortTabs = SORT_MODES.map((mode) => ({ value: mode, label: SORT_LABELS[mode] }));

    return (
        <Modal title={title} isOpen={isOpen} setIsOpen={setIsOpen} onClose={single ? undefined : commit} className={options.length > TALL_FROM ? "h-[90vh]" : undefined}>
            <div className="flex min-h-0 flex-1 flex-col gap-3">
                <div className="shrink-0">
                    <Input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search" />
                </div>

                <div className="flex shrink-0 flex-wrap items-center gap-2">
                    {single ? (
                        allowAny && (
                            <Chip
                                text="Any"
                                active={value.length === 0}
                                onClick={() => {
                                    onChange([]);
                                    setIsOpen(false);
                                }}
                            />
                        )
                    ) : (
                        <>
                            <Chip
                                text="Select all"
                                onClick={() => setDraft((current) => Array.from(new Set([...current, ...sorted.map((option) => option.value)])))}
                            />
                            <Chip text="Clear" onClick={() => setDraft([])} disabled={draft.length === 0} />
                            {groupValues.length > 0 && (
                                <Chip
                                    text={groupFullySelected ? "Clear group" : "Select group"}
                                    active={groupFullySelected}
                                    onClick={toggleGroup}
                                />
                            )}
                            <span className="ml-auto text-sm font-normal text-text-secondary">Selected: {draft.length}</span>
                        </>
                    )}
                </div>

                {groups && groups.length > 0 && (
                    <ChipGroup className="w-full shrink-0 overflow-x-auto">
                        {groups.map((item) => (
                            <Chip
                                key={item.id}
                                text={item.label}
                                active={activeGroup === item.id}
                                onClick={() => setActiveGroup(activeGroup === item.id ? null : item.id)}
                            />
                        ))}
                    </ChipGroup>
                )}

                {sortable && (
                    <Tabs variant="scroll" className="shrink-0" tabs={sortTabs} activeTab={sortMode} onChange={(next) => setSortMode(next as SortMode)} />
                )}

                <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                    {visible.length === 0 ? (
                        <p className="py-16 text-center text-sm font-normal text-text-secondary">{loading ? "Loading…" : "Nothing found"}</p>
                    ) : (
                        <div className={cn("grid gap-1", withImages && "grid-cols-4")}>
                            {visible.map((option) => (
                                <Option key={option.value} option={option} checked={selected.has(option.value)} onClick={() => select(option.value)} />
                            ))}
                        </div>
                    )}
                    {hasMore && <div ref={setSentinel} aria-hidden className="h-px w-full shrink-0" />}
                </div>

                {!single && (
                    <Button
                        text="Apply"
                        onClick={() => {
                            commit();
                            setIsOpen(false);
                        }}
                    />
                )}
            </div>
        </Modal>
    );
};
