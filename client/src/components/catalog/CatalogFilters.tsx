import { Button } from "@/components/ui/Button";
import { Chip } from "@/components/ui/Chip";
import { FilterPanel } from "@/components/ui/FilterPanel";
import { PickerModal } from "@/components/ui/PickerModal";
import { RangeInputs } from "@/components/ui/RangeInputs";
import type { ICatalogFilters, ICategoryNode } from "@/types/catalog";
import { useState, type FormEvent } from "react";

interface Props {
    categories: ICategoryNode[];
    value: ICatalogFilters;
    onChange: (changes: Partial<ICatalogFilters>) => void;
}

const categoryLabel = (selected: ICategoryNode[]): string => {
    if (selected.length === 0) return "Category";
    if (selected.length === 1) return selected[0].name;
    return `Categories: ${selected.length}`;
};

const priceLabel = (min: string, max: string): string => {
    if (min && max) return `Price: ${min} – ${max}`;
    if (min) return `Price from ${min}`;
    if (max) return `Price up to ${max}`;
    return "Price";
};

export const CatalogFilters = ({ categories, value, onChange }: Props) => {
    const { categoryIds, minPrice, maxPrice, inStock } = value;
    const [isCategoryOpen, setIsCategoryOpen] = useState(false);
    const [isPriceOpen, setIsPriceOpen] = useState(false);
    // цена применяется по кнопке, а не на каждый символ
    const [price, setPrice] = useState({ min: minPrice, max: maxPrice });

    const selected = categories.filter((item) => categoryIds.includes(item.id));
    const rangeError = price.min && price.max && Number(price.min) > Number(price.max) ? "Less than the minimum" : undefined;

    const togglePrice = () => {
        setPrice({ min: minPrice, max: maxPrice });
        setIsPriceOpen((isOpen) => !isOpen);
    };

    const applyPrice = (event: FormEvent) => {
        event.preventDefault();
        if (!rangeError) {
            onChange({ minPrice: price.min, maxPrice: price.max });
        }
    };

    const clearPrice = () => {
        setPrice({ min: "", max: "" });
        onChange({ minPrice: "", maxPrice: "" });
    };

    return (
        <>
            <FilterPanel
                verticalOnWide
                chips={[
                    {
                        key: "category",
                        label: categoryLabel(selected),
                        active: selected.length > 0,
                        disabled: categories.length === 0,
                        onClick: () => setIsCategoryOpen(true),
                        onClear: selected.length > 0 ? () => onChange({ categoryIds: [] }) : undefined,
                    },
                    {
                        key: "price",
                        label: priceLabel(minPrice, maxPrice),
                        active: isPriceOpen || !!(minPrice || maxPrice),
                        onClick: togglePrice,
                        onClear: minPrice || maxPrice ? clearPrice : undefined,
                    },
                ]}
                extraChips={<Chip text="In stock" active={inStock} onClick={() => onChange({ inStock: !inStock })} />}
            >
                {isPriceOpen && (
                    <form onSubmit={applyPrice} className="flex w-full flex-col gap-2">
                        <RangeInputs
                            className="md:flex-col"
                            min={price.min}
                            max={price.max}
                            errors={{ max: rangeError }}
                            onChange={(bound, next) => setPrice((current) => ({ ...current, [bound]: next }))}
                        />
                        <Button text="Apply" formSubmit disabled={!!rangeError} />
                    </form>
                )}
            </FilterPanel>

            <PickerModal
                title="Category"
                isOpen={isCategoryOpen}
                setIsOpen={setIsCategoryOpen}
                options={categories.map((item) => ({ value: String(item.id), label: item.name }))}
                value={categoryIds.map(String)}
                onChange={(values) => onChange({ categoryIds: values.map(Number) })}
            />
        </>
    );
};
