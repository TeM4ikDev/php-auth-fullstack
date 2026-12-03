import { AttributeIcon } from "@/components/catalog/AttributeIcon";
import { CategoryIcon } from "@/components/catalog/CategoryIcon";
import { PriceFilter } from "@/components/catalog/PriceFilter";
import { Chip } from "@/components/ui/Chip";
import { FilterPanel, type FilterPanelChip } from "@/components/ui/FilterPanel";
import { FilterRow } from "@/components/ui/FilterRow";
import { PickerModal } from "@/components/ui/PickerModal";
import { Skeleton } from "@/components/ui/Skeleton";
import { Switch } from "@/components/ui/Switch";
import type { ICatalogFacet, ICatalogFilters, ICategoryNode, IPriceBounds } from "@/types/catalog";
import { flattenCategories } from "@/utils/categories";
import { cn } from "@/utils/cn";
import { formatPrice } from "@/utils/price";
import { LayoutGrid, PackageCheck } from "lucide-react";
import { useState, type ReactNode } from "react";

const VISIBLE_FEATURES = 3;
const MAX_CHIPS_PER_GROUP = 3;
const FEATURE_SKELETON_ROWS = 4;

const FilterRowSkeleton = ({ className }: { className?: string }) => <Skeleton className={cn("mx-1.5 h-10 rounded-lg", className)} />;

const PriceSkeleton = () => (
    <div role="status" aria-busy="true" className="flex w-full flex-col gap-3 px-1.5">
        <Skeleton className="h-4 w-24" />
        <div className="grid grid-cols-2 gap-2">
            <Skeleton className="h-11 rounded-xl" />
            <Skeleton className="h-11 rounded-xl" />
        </div>
        <Skeleton className="mx-1 h-6 rounded-full" />
        <span className="sr-only">Loading the price range</span>
    </div>
);

interface Props {
    categories: ICategoryNode[];
    facets: ICatalogFacet[];
    priceBounds: IPriceBounds | null;
    currency: string;
    value: ICatalogFilters;
    onChange: (changes: Partial<ICatalogFilters>) => void;
    onReset: () => void;
    loading: { categories: boolean; price: boolean; facets: boolean };
}

interface ChipGroupOptions {
    key: string;
    values: { id: string; label: string; image?: ReactNode }[];
    summary: string;
    onOpen: () => void;
    onRemove: (id: string) => void;
    onClear: () => void;
}

const appliedChips = ({ key, values, summary, onOpen, onRemove, onClear }: ChipGroupOptions): FilterPanelChip[] => {
    if (values.length > MAX_CHIPS_PER_GROUP) {
        return [{ key, label: summary, active: true, onClick: onOpen, onClear }];
    }

    return values.map(({ id, label, image }) => ({
        key: `${key}-${id}`,
        label,
        image,
        active: true,
        onClick: onOpen,
        onClear: () => onRemove(id),
    }));
};

const summarize = (selected: string[]): string => {
    if (selected.length === 0) return "Any";
    if (selected.length === 1) return selected[0];
    return `${selected.length} selected`;
};

const priceChipLabel = (min: string, max: string, currency: string): string => {
    const money = (value: string) => formatPrice(Number(value) * 100, currency);

    if (min && max) return `Price ${money(min)} – ${money(max)}`;
    if (min) return `Price from ${money(min)}`;
    return `Price up to ${money(max)}`;
};

export const CatalogFilters = ({ categories, facets, priceBounds, currency, value, onChange, onReset, loading }: Props) => {
    const { categoryIds, minPrice, maxPrice, inStock, search, attributes } = value;
    const [isCategoryOpen, setIsCategoryOpen] = useState(false);
    const [showAllFeatures, setShowAllFeatures] = useState(false);
    const [facetPicker, setFacetPicker] = useState({ code: "", isOpen: false });

    const allCategories = flattenCategories(categories);
    const selectedCategories = allCategories.filter((item) => categoryIds.includes(item.id));
    const categoryOptions = allCategories.map((item) => ({
        value: String(item.id),
        label: item.name,
        icon: <CategoryIcon slug={item.slug} />,
        note: allCategories.find((parent) => parent.id === item.parentId)?.name,
    }));
    const openFacet = facets.find((facet) => facet.code === facetPicker.code);
    const rangeError = minPrice && maxPrice && Number(minPrice) > Number(maxPrice) ? "Less than the minimum" : undefined;
    const hasActive = categoryIds.length > 0 || Object.keys(attributes).length > 0 || !!(minPrice || maxPrice || search) || inStock;

    const selectValues = (code: string, values: string[]) => {
        const next = { ...attributes, [code]: values };
        if (values.length === 0) delete next[code];
        onChange({ attributes: next });
    };

    const applied: FilterPanelChip[] = [
        ...appliedChips({
            key: "category",
            values: selectedCategories.map((item) => ({ id: String(item.id), label: item.name, image: <CategoryIcon slug={item.slug} /> })),
            summary: `Categories: ${selectedCategories.length}`,
            onOpen: () => setIsCategoryOpen(true),
            onRemove: (id) => onChange({ categoryIds: categoryIds.filter((item) => item !== Number(id)) }),
            onClear: () => onChange({ categoryIds: [] }),
        }),
        ...(minPrice || maxPrice
            ? [
                  {
                      key: "price",
                      label: priceChipLabel(minPrice, maxPrice, currency),
                      active: true,
                      onClick: () => onChange({ minPrice: "", maxPrice: "" }),
                      onClear: () => onChange({ minPrice: "", maxPrice: "" }),
                  },
              ]
            : []),
        ...(inStock
            ? [{ key: "stock", label: "In stock", active: true, onClick: () => onChange({ inStock: false }), onClear: () => onChange({ inStock: false }) }]
            : []),
        ...facets.flatMap(({ code, name }) => {
            const values = attributes[code] ?? [];

            return appliedChips({
                key: code,
                values: values.map((item) => ({ id: item, label: `${name}: ${item}`, image: <AttributeIcon code={code} /> })),
                summary: `${name}: ${values.length} selected`,
                onOpen: () => setFacetPicker({ code, isOpen: true }),
                onRemove: (id) => selectValues(code, values.filter((item) => item !== id)),
                onClear: () => selectValues(code, []),
            });
        }),
    ];

    return (
        <>
            <FilterPanel
                verticalOnWide
                className="!bg-surface-raised/50"
                search={{ value: search, onChange: (next) => onChange({ search: next }), placeholder: "Name or article" }}
                chips={applied}
                extraChips={hasActive && <Chip text="Reset all" onClick={onReset} />}
            >
                <div className="flex w-full flex-col divide-y divide-surface-border">
                    <div className="pb-2">
                        {loading.categories ? (
                            <FilterRowSkeleton className="h-12" />
                        ) : (
                            <FilterRow
                                className="min-h-12"
                                label="Category"
                                icon={selectedCategories.length === 1 ? <CategoryIcon slug={selectedCategories[0].slug} /> : <LayoutGrid className="h-4 w-4" />}
                                value={summarize(selectedCategories.map((item) => item.name))}
                                active={selectedCategories.length > 0}
                                onClick={() => setIsCategoryOpen(true)}
                            />
                        )}
                    </div>

                    <div className="py-4">
                        {loading.price ? (
                            <PriceSkeleton />
                        ) : (
                            <PriceFilter
                                minPrice={minPrice}
                                maxPrice={maxPrice}
                                bounds={priceBounds}
                                currency={currency}
                                error={rangeError}
                                onChange={onChange}
                            />
                        )}
                    </div>

                    <label className="flex cursor-pointer items-center justify-between gap-2 px-1.5 py-3.5 text-sm text-text-primary">
                        <span className="flex items-center gap-2">
                            <PackageCheck aria-hidden className="h-4 w-4 text-text-secondary" />
                            In stock only
                        </span>
                        <Switch value={inStock} onToggle={() => onChange({ inStock: !inStock })} />
                    </label>

                    {loading.facets && (
                        <div role="status" aria-busy="true" className="flex flex-col gap-2 pt-3">
                            <Skeleton className="mx-1.5 h-3 w-28" />
                            {Array.from({ length: FEATURE_SKELETON_ROWS }, (_, index) => (
                                <FilterRowSkeleton key={index} />
                            ))}
                            <span className="sr-only">Loading product features</span>
                        </div>
                    )}

                    {!loading.facets && facets.length > 0 && (
                        <div className="flex flex-col pt-3">
                            <p className="px-1.5 pb-1 text-xs text-text-secondary">Product features</p>

                            {facets.map(({ code, name }, index) => {
                                const values = attributes[code] ?? [];
                                const isHidden = !showAllFeatures && values.length === 0;

                                return (
                                    <FilterRow
                                        key={code}
                                        label={name}
                                        icon={<AttributeIcon code={code} />}
                                        value={summarize(values)}
                                        active={values.length > 0}
                                        onClick={() => setFacetPicker({ code, isOpen: true })}
                                        className={cn(isHidden && (index < VISIBLE_FEATURES ? "hidden md:flex" : "hidden"))}
                                    />
                                );
                            })}

                            <button
                                type="button"
                                onClick={() => setShowAllFeatures((current) => !current)}
                                aria-expanded={showAllFeatures}
                                className={cn(
                                    "w-fit rounded-md px-1.5 py-2 text-sm text-primary hover:underline",
                                    facets.length <= VISIBLE_FEATURES && "md:hidden"
                                )}
                            >
                                {showAllFeatures ? "Show fewer" : "Show all features"}
                            </button>
                        </div>
                    )}
                </div>
            </FilterPanel>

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
