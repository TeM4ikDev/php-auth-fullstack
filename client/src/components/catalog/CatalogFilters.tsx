import { Button } from "@/components/ui/Button";
import { Chip } from "@/components/ui/Chip";
import { FilterPanel, type FilterPanelChip } from "@/components/ui/FilterPanel";
import { PickerModal } from "@/components/ui/PickerModal";
import { RangeInputs } from "@/components/ui/RangeInputs";
import type { CatalogSort, ICatalogFacet, ICatalogFilters, ICategoryNode } from "@/types/catalog";
import { flattenCategories } from "@/utils/categories";
import { useState, type FormEvent } from "react";

interface Props {
    categories: ICategoryNode[];
    facets: ICatalogFacet[];
    value: ICatalogFilters;
    onChange: (changes: Partial<ICatalogFilters>) => void;
    onReset?: () => void;
}

const SORT_LABELS: Record<CatalogSort, string> = {
    oldest: "Default order",
    newest: "Newest first",
    price_asc: "Cheapest first",
    price_desc: "Most expensive first",
    name: "By name",
};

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

const facetLabel = (name: string, selected: string[]): string => {
    if (selected.length === 0) return name;
    if (selected.length === 1) return `${name}: ${selected[0]}`;
    return `${name}: ${selected.length}`;
};

export const CatalogFilters = ({ categories, facets, value, onChange, onReset }: Props) => {
    const { categoryIds, minPrice, maxPrice, inStock, search, sort, attributes } = value;
    const [isCategoryOpen, setIsCategoryOpen] = useState(false);
    const [isSortOpen, setIsSortOpen] = useState(false);
    const [isPriceOpen, setIsPriceOpen] = useState(false);
    // код остаётся и после закрытия: окно отдаёт выбор уже в момент закрытия
    const [facetPicker, setFacetPicker] = useState({ code: "", isOpen: false });
    // цена применяется по кнопке, а не на каждый символ
    const [price, setPrice] = useState({ min: minPrice, max: maxPrice });

    const allCategories = flattenCategories(categories);
    const selected = allCategories.filter((item) => categoryIds.includes(item.id));
    // у подкатегории справа подписан родитель: названия вроде "Shoes" повторяются
    const categoryOptions = allCategories.map((item) => ({
        value: String(item.id),
        label: item.name,
        note: allCategories.find((parent) => parent.id === item.parentId)?.name,
    }));
    const openFacet = facets.find((facet) => facet.code === facetPicker.code);
    const rangeError = price.min && price.max && Number(price.min) > Number(price.max) ? "Less than the minimum" : undefined;
    const hasActive =
        categoryIds.length > 0 || Object.keys(attributes).length > 0 || !!(minPrice || maxPrice || search) || inStock || sort !== "oldest";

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

    const selectValues = (code: string, values: string[]) => {
        const next = { ...attributes, [code]: values };
        if (values.length === 0) delete next[code];
        onChange({ attributes: next });
    };

    const facetChips: FilterPanelChip[] = facets.map(({ code, name }) => {
        const values = attributes[code] ?? [];

        return {
            key: `attr-${code}`,
            label: facetLabel(name, values),
            active: values.length > 0,
            onClick: () => setFacetPicker({ code, isOpen: true }),
            onClear: values.length > 0 ? () => selectValues(code, []) : undefined,
        };
    });

    return (
        <>
            <FilterPanel
                verticalOnWide
                search={{ value: search, onChange: (next) => onChange({ search: next }), placeholder: "Name or article" }}
                chips={[
                    {
                        key: "sort",
                        label: SORT_LABELS[sort],
                        active: sort !== "oldest",
                        onClick: () => setIsSortOpen(true),
                    },
                    {
                        key: "category",
                        label: categoryLabel(selected),
                        active: selected.length > 0,
                        disabled: categories.length === 0,
                        onClick: () => setIsCategoryOpen(true),
                        onClear: selected.length > 0 ? () => onChange({ categoryIds: [] }) : undefined,
                    },
                    ...facetChips,
                    {
                        key: "price",
                        label: priceLabel(minPrice, maxPrice),
                        active: isPriceOpen || !!(minPrice || maxPrice),
                        onClick: togglePrice,
                        onClear: minPrice || maxPrice ? clearPrice : undefined,
                    },
                ]}
                extraChips={
                    <>
                        <Chip text="In stock" active={inStock} onClick={() => onChange({ inStock: !inStock })} />
                        {hasActive && onReset && <Chip text="Reset all" onClick={onReset} />}
                    </>
                }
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
                title="Sort"
                single
                allowAny={false}
                isOpen={isSortOpen}
                setIsOpen={setIsSortOpen}
                options={Object.entries(SORT_LABELS).map(([mode, label]) => ({ value: mode, label }))}
                value={[sort]}
                onChange={([mode]) => onChange({ sort: mode as CatalogSort })}
            />

            <PickerModal
                title="Category"
                isOpen={isCategoryOpen}
                setIsOpen={setIsCategoryOpen}
                options={categoryOptions}
                value={categoryIds.map(String)}
                onChange={(values) => onChange({ categoryIds: values.map(Number) })}
            />

            <PickerModal
                title={openFacet?.name ?? "Filter"}
                isOpen={facetPicker.isOpen}
                setIsOpen={(isOpen) => setFacetPicker((current) => ({ ...current, isOpen }))}
                options={openFacet?.values.map((item) => ({ value: item.value, label: item.value, note: item.count })) ?? []}
                value={attributes[facetPicker.code] ?? []}
                onChange={(values) => selectValues(facetPicker.code, values)}
            />
        </>
    );
};
