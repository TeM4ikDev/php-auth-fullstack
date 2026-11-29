import { Block } from "@/components/ui/Block";
import { Chip } from "@/components/ui/Chip";
import { cn } from "@/utils/cn";
import { ChevronDown, Plus } from "lucide-react";
import type { ReactNode } from "react";

export interface SelectionChip {
    value: string;
    label: string;
    image?: string | ReactNode;
}

interface Props {
    title: string;
    onOpen: () => void;
    action?: ReactNode;
    emptyText?: string;
    variant?: "fill" | "chips";
    image?: string | ReactNode;
    chips?: SelectionChip[];
    onRemoveChip?: (value: string) => void;
    restCount?: number;
    onRemoveRest?: () => void;
    disabled?: boolean;
    className?: string;
}

export const SelectionCard = ({
    title,
    onOpen,
    action,
    emptyText,
    variant = "fill",
    image,
    chips = [],
    onRemoveChip,
    restCount = 0,
    onRemoveRest,
    disabled = false,
    className,
}: Props) => {
    const stopAction = action && (
        <span className="shrink-0" onClick={(event) => event.stopPropagation()}>
            {action}
        </span>
    );

    if (variant === "fill") {
        return (
            <Block onClick={onOpen} disabled={disabled} className={cn("shrink-0 !flex-row items-center !gap-2.5 !p-4 text-left", className)}>
                <span className="flex min-w-0 flex-1 items-center justify-center gap-2.5">
                    {image && (
                        <span className="flex h-5 w-5 shrink-0 items-center justify-center overflow-hidden rounded">
                            {typeof image === "string" ? <img src={image} alt="" className="h-full w-full object-cover" /> : image}
                        </span>
                    )}
                    <span className="min-w-0 flex-1 truncate text-base leading-5 text-text-primary">{title}</span>
                </span>
                {stopAction}
                <ChevronDown className="h-6 w-6 shrink-0 text-text-primary" />
            </Block>
        );
    }

    const header = (
        <div className="flex w-full items-center justify-between gap-2">
            <p className="min-w-0 flex-1 text-base leading-5 text-text-primary">{title}</p>
            {stopAction}
            <button
                type="button"
                onClick={onOpen}
                disabled={disabled}
                aria-label={`Add: ${title}`}
                className="flex shrink-0 items-center justify-center rounded-2xl"
            >
                <Plus className="h-6 w-6 text-text-primary" />
            </button>
        </div>
    );

    return (
        <Block className={cn("shrink-0 !p-4", className)} title={header} disabled={disabled} onClick={disabled ? undefined : onOpen}>
            {chips.length === 0 && restCount === 0 && emptyText && (
                <div className="flex w-full flex-wrap content-start items-start gap-2">
                    <Chip text={emptyText} onClick={onOpen} />
                </div>
            )}
            {(chips.length > 0 || restCount > 0) && (
                <div className="flex w-full flex-wrap content-start items-start gap-2">
                    {chips.map((chip) => (
                        <Chip
                            key={chip.value}
                            text={chip.label}
                            image={chip.image}
                            onClick={onOpen}
                            onRemove={onRemoveChip && (() => onRemoveChip(chip.value))}
                        />
                    ))}
                    {restCount > 0 && <Chip text={`+${restCount}`} onClick={onOpen} onRemove={onRemoveRest} />}
                </div>
            )}
        </Block>
    );
};
