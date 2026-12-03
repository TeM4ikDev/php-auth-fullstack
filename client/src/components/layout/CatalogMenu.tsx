import { CategoryIcon } from "@/components/catalog/CategoryIcon";
import type { ICategoryNode } from "@/types/catalog";
import { categoryLink } from "@/utils/catalogLinks";
import { cn } from "@/utils/cn";
import { motion } from "framer-motion";
import { ChevronRight } from "lucide-react";
import { useState } from "react";
import { Link } from "react-router-dom";

interface Props {
    categories: ICategoryNode[];
    onSelect: () => void;
}

export const CatalogMenu = ({ categories, onSelect }: Props) => {
    const [activeId, setActiveId] = useState<number | null>(null);
    const active = categories.find((category) => category.id === activeId) ?? categories[0];

    return (
        <motion.div
            id="catalog-menu"
            initial={{ opacity: 0, y: -10 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -10 }}
            transition={{ duration: 0.16 }}
            className="absolute inset-x-0 top-full z-50 border-b border-surface-border bg-surface shadow-2xl"
        >
            <div className="mx-auto flex max-h-[70dvh] w-full max-w-6xl flex-col overflow-hidden px-4 py-4 md:flex-row md:gap-6 md:px-6">
                {!active ? (
                    <p className="py-6 text-sm font-normal text-text-secondary">Categories are not available right now.</p>
                ) : (
                    <>
                        <ul className="flex shrink-0 gap-1 overflow-x-auto pb-3 scrollbar-hide md:w-64 md:flex-col md:overflow-y-auto md:pb-0">
                            {categories.map((category) => (
                                <li key={category.id} className="shrink-0">
                                    <button
                                        type="button"
                                        aria-pressed={category.id === active.id}
                                        onClick={() => setActiveId(category.id)}
                                        onMouseEnter={() => setActiveId(category.id)}
                                        className={cn(
                                            "flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm whitespace-nowrap transition-colors",
                                            category.id === active.id ? "bg-primary text-primary-contrast" : "hover:bg-surface-overlay"
                                        )}
                                    >
                                        <CategoryIcon slug={category.slug} className="h-5 w-5" />
                                        {category.name}
                                        <ChevronRight aria-hidden className="ml-auto hidden h-4 w-4 md:block" />
                                    </button>
                                </li>
                            ))}
                        </ul>

                        <div key={active.id} className="flex min-h-0 min-w-0 flex-1 flex-col gap-4 overflow-y-auto">
                            <div className="flex flex-wrap items-baseline justify-between gap-3">
                                <h2 className="text-xl font-black md:text-2xl">{active.name}</h2>
                                <Link to={categoryLink(active)} onClick={onSelect} className="text-sm text-primary hover:underline">
                                    See everything
                                </Link>
                            </div>
                            <ul className="grid grid-cols-2 gap-3 lg:grid-cols-3">
                                {active.children.map((child, index) => (
                                    <motion.li key={child.id} initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: index * 0.03 }}>
                                        <Link
                                            to={categoryLink(child)}
                                            onClick={onSelect}
                                            className="group flex h-full items-center gap-3 rounded-2xl border border-surface-border bg-surface-raised p-3 transition-colors hover:border-primary"
                                        >
                                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-primary transition-colors group-hover:bg-primary group-hover:text-primary-contrast">
                                                <CategoryIcon slug={child.slug} className="h-5 w-5" />
                                            </span>
                                            <span className="min-w-0 text-sm leading-5">{child.name}</span>
                                        </Link>
                                    </motion.li>
                                ))}
                            </ul>
                        </div>
                    </>
                )}
            </div>
        </motion.div>
    );
};
