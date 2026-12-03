import { catalogService } from "@/services/catalog.service";
import type { ICategoryNode } from "@/types/catalog";
import { useEffect, useState } from "react";

const SLIDE_LIMIT = 4;
const IMAGES_PER_SLIDE = 3;

export interface IPromoSlide {
    category: ICategoryNode;
    images: string[];
}

const NONE: IPromoSlide[] = [];

export const usePromoSlides = (storeId: number | null, categories: ICategoryNode[]): IPromoSlide[] => {
    const [slides, setSlides] = useState<IPromoSlide[]>(NONE);

    useEffect(() => {
        if (storeId === null || categories.length === 0) return;

        let cancelled = false;
        const picked = categories.slice(0, SLIDE_LIMIT);

        Promise.all(
            picked.map(async (category) => {
                const ids = category.children.length > 0 ? category.children.map((child) => child.id) : [category.id];
                const { data } = await catalogService.getProducts(storeId, { categoryIds: ids, perPage: IMAGES_PER_SLIDE });

                return { category, images: data.flatMap((product) => product.images.slice(0, 1)) };
            })
        )
            .then((result) => {
                if (!cancelled) setSlides(result);
            })
            .catch(() => {
                if (!cancelled) setSlides(NONE);
            });

        return () => {
            cancelled = true;
        };
    }, [storeId, categories]);

    return slides;
};
