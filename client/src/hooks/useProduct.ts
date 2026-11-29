import { catalogService } from "@/services/catalog.service";
import type { ICategoryNode, IProductSummary } from "@/types/catalog";
import { findCategoryPath } from "@/utils/categories";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import { toast } from "react-toastify";

interface Loaded {
    slug: string;
    product: IProductSummary;
    categoryPath: ICategoryNode[];
}

const loadProduct = async (slug: string): Promise<Loaded> => {
    const [store] = await catalogService.getStores();

    if (!store) throw new Error("No store is available");

    const [product, categories] = await Promise.all([
        catalogService.getProduct(store.id, slug),
        catalogService.getCategories(store.id),
    ]);

    return { slug, product, categoryPath: findCategoryPath(categories, product.categoryId) };
};

export const useProduct = (slug: string | undefined) => {
    const navigate = useNavigate();
    const [loaded, setLoaded] = useState<Loaded | null>(null);

    useEffect(() => {
        if (!slug) return;

        let cancelled = false;

        loadProduct(slug)
            .then((result) => {
                if (!cancelled) setLoaded(result);
            })
            .catch((error) => {
                if (cancelled) return;
                toast.error(getErrorMessage(error, "Product not found"));
                navigate("/catalog", { replace: true });
            });

        return () => {
            cancelled = true;
        };
    }, [slug, navigate]);

    const current = loaded && loaded.slug === slug ? loaded : null;

    return {
        product: current?.product ?? null,
        categoryPath: current?.categoryPath ?? [],
        isLoading: !current,
    };
};
