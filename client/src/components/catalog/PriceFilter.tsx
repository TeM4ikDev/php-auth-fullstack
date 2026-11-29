import { RangeInputs } from "@/components/ui/RangeInputs";
import { RangeSlider, type Range } from "@/components/ui/RangeSlider";
import type { ICatalogFilters, IPriceBounds } from "@/types/catalog";
import { formatPrice } from "@/utils/price";
import { CircleDollarSign } from "lucide-react";

const MAX_CURVE = 8;

interface Props {
    minPrice: string;
    maxPrice: string;
    bounds: IPriceBounds | null;
    currency: string;
    error?: string;
    onChange: (changes: Partial<Pick<ICatalogFilters, "minPrice" | "maxPrice">>) => void;
}

const clamp = (value: number, from: number, to: number): number => Math.min(Math.max(value, from), to);

export const PriceFilter = ({ minPrice, maxPrice, bounds, currency, error, onChange }: Props) => {
    const hasSlider = !!bounds && bounds.upper > bounds.lower;
    const from = hasSlider ? clamp(minPrice ? Number(minPrice) : bounds.lower, bounds.lower, bounds.upper) : 0;
    const to = hasSlider ? clamp(maxPrice ? Number(maxPrice) : bounds.upper, from, bounds.upper) : 0;

    const applyRange = (range: Range) => {
        if (!bounds) return;

        onChange({
            minPrice: range.min <= bounds.lower ? "" : String(range.min),
            maxPrice: range.max >= bounds.upper ? "" : String(range.max),
        });
    };

    return (
        <fieldset className="flex w-full min-w-0 flex-col gap-3 px-1.5">
            <legend className="mb-2 flex items-center gap-2 text-sm text-text-primary">
                <CircleDollarSign aria-hidden className="h-4 w-4 text-text-secondary" />
                Price, {currency}
            </legend>

            <RangeInputs
                clearable={false}
                min={minPrice}
                max={maxPrice}
                minPlaceholder={bounds ? `${bounds.lower}` : "From"}
                maxPlaceholder={bounds ? `${bounds.upper}` : "To"}
                errors={{ max: error }}
                onChange={(bound, value) => onChange(bound === "min" ? { minPrice: value } : { maxPrice: value })}
            />

            {hasSlider && (
                <RangeSlider
                    hideLabels
                    value={{ min: from, max: to }}
                    lowerBound={bounds.lower}
                    upperBound={bounds.upper}
                    curve={Math.min(MAX_CURVE, Math.log(bounds.upper / Math.max(bounds.lower, 1)))}
                    formatLabel={(value) => formatPrice(value * 100, currency)}
                    onChange={applyRange}
                />
            )}
        </fieldset>
    );
};
