import { useDismiss } from "@/hooks/useDismiss";
import { useSearchSuggestions } from "@/hooks/useSearchSuggestions";
import { RoutesConfig } from "@/types/pagesConfig";
import { searchLink } from "@/utils/catalogLinks";
import { cn } from "@/utils/cn";
import { formatPrice } from "@/utils/price";
import { AnimatePresence, motion } from "framer-motion";
import { Search, X } from "lucide-react";
import { useCallback, useRef, useState, type FormEvent } from "react";
import { Link, useLocation, useNavigate, useSearchParams } from "react-router-dom";

export const HeaderSearch = ({ storeId, className }: { storeId: number | null; className?: string }) => {
    const [searchParams] = useSearchParams();
    const { key } = useLocation();
    const urlQuery = searchParams.get("search") ?? "";
    const [draft, setDraft] = useState({ key, text: urlQuery });
    const [openedAt, setOpenedAt] = useState<string | null>(null);
    const rootRef = useRef<HTMLDivElement>(null);
    const navigate = useNavigate();
    const text = draft.key === key ? draft.text : urlQuery;
    const { products, isEmpty } = useSearchSuggestions(storeId, text);
    const isOpen = openedAt === key && (products.length > 0 || isEmpty);
    const close = useCallback(() => setOpenedAt(null), []);

    useDismiss(isOpen, rootRef, close);

    const type = (next: string) => {
        setDraft({ key, text: next });
        setOpenedAt(key);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        close();
        navigate(text.trim() ? searchLink(text.trim()) : RoutesConfig.CATALOG.path);
    };

    return (
        <div ref={rootRef} className={cn("relative min-w-0", className)}>
            <form
                role="search"
                onSubmit={submit}
                className="flex h-11 items-center gap-1 rounded-xl border-2 border-primary bg-surface-raised pr-1 pl-3 transition-shadow focus-within:shadow-[0_0_0_4px_rgb(59_130_246/0.2)]"
            >
                <input
                    type="search"
                    aria-label="Search products"
                    placeholder="Search Nordshelf"
                    autoComplete="off"
                    value={text}
                    onChange={(event) => type(event.target.value)}
                    onFocus={() => setOpenedAt(key)}
                    className="h-full min-w-0 flex-1 bg-transparent text-sm text-text-primary outline-none placeholder:text-text-secondary [&::-webkit-search-cancel-button]:hidden"
                />
                {text && (
                    <button
                        type="button"
                        aria-label="Clear the search"
                        onClick={() => type("")}
                        className="flex h-8 w-8 items-center justify-center text-text-secondary hover:text-text-primary"
                    >
                        <X aria-hidden className="h-4 w-4" />
                    </button>
                )}
                <button
                    type="submit"
                    aria-label="Search"
                    className="flex h-8 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-contrast transition-colors hover:bg-primary-hover"
                >
                    <Search aria-hidden className="h-4 w-4" />
                </button>
            </form>

            <AnimatePresence>
                {isOpen && (
                    <motion.div
                        initial={{ opacity: 0, y: -6 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: -6 }}
                        transition={{ duration: 0.14 }}
                        className="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-2xl border border-surface-border-strong bg-surface-raised p-1.5 shadow-2xl"
                    >
                        {isEmpty ? (
                            <p className="px-3 py-3 text-sm font-normal text-text-secondary">Nothing found. Try a shorter word.</p>
                        ) : (
                            <ul>
                                {products.map((product) => (
                                    <li key={product.id}>
                                        <Link
                                            to={RoutesConfig.PRODUCT.path.replace(":slug", product.slug)}
                                            onClick={close}
                                            className="flex items-center gap-3 rounded-xl p-2 transition-colors hover:bg-surface-overlay"
                                        >
                                            <span className="bg-spotlight flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg">
                                                {product.images[0] && <img src={product.images[0]} alt="" className="h-full w-full object-contain p-1" />}
                                            </span>
                                            <span className="min-w-0 flex-1 truncate text-sm">{product.name}</span>
                                            <span className="shrink-0 text-sm tabular-nums">{formatPrice(product.priceMinor, product.currency)}</span>
                                        </Link>
                                    </li>
                                ))}
                                <li>
                                    <Link to={searchLink(text.trim())} onClick={close} className="block rounded-xl p-3 text-center text-sm text-primary hover:bg-surface-overlay">
                                        Show all results
                                    </Link>
                                </li>
                            </ul>
                        )}
                    </motion.div>
                )}
            </AnimatePresence>
        </div>
    );
};
