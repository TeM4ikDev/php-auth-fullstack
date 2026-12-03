import { CategoryIcon } from "@/components/catalog/CategoryIcon";
import { Carousel, type CarouselItem } from "@/components/ui/Carousel";
import { Skeleton } from "@/components/ui/Skeleton";
import { usePromoSlides, type IPromoSlide } from "@/hooks/usePromoSlides";
import type { ICategoryNode } from "@/types/catalog";
import { categoryLink } from "@/utils/catalogLinks";
import { cn } from "@/utils/cn";
import { Link } from "react-router-dom";

const INTERVAL_MS = 6000;
const ASPECT = "aspect-[4/3] sm:aspect-[2/1] md:aspect-[3/1]";

const THEMES = [
    "from-blue-600 via-blue-700 to-indigo-900",
    "from-fuchsia-600 via-purple-700 to-indigo-900",
    "from-emerald-600 via-teal-700 to-slate-900",
    "from-orange-500 via-rose-600 to-purple-900",
];

const HEADLINES: Record<string, string> = {
    electronics: "Gadgets that earn their shelf space",
    men: "Wardrobe refresh for him",
    women: "New looks for her",
    "beauty-care": "A shelf of small rituals",
    "home-living": "Make the room yours",
    food: "Stock up the kitchen",
    sports: "Gear for your next game",
    vehicles: "Wheels worth a look",
};

const Slide = ({ slide, theme }: { slide: IPromoSlide; theme: string }) => {
    const { category, images } = slide;

    return (
        <Link to={categoryLink(category)} draggable={false} className={cn("group flex h-full w-full items-center gap-4 bg-linear-to-br p-5 md:p-10", theme)}>
            <div className="relative z-10 flex min-w-0 flex-1 flex-col items-start gap-3 text-white">
                <span className="flex items-center gap-2 text-sm text-white/80">
                    <CategoryIcon slug={category.slug} className="h-4 w-4" />
                    {category.name}
                </span>
                <span className="max-w-[14ch] text-2xl leading-tight font-black text-balance md:text-4xl">
                    {HEADLINES[category.slug] ?? `Explore ${category.name}`}
                </span>
                <span className="rounded-full bg-white px-4 py-2 text-sm text-ink transition-transform group-hover:scale-105">Shop {category.name}</span>
            </div>
            <div aria-hidden className="flex h-full w-[45%] shrink-0 items-center justify-end">
                {images.map((src, index) => (
                    <img
                        key={src}
                        src={src}
                        alt=""
                        draggable={false}
                        className={cn(
                            "h-4/5 min-w-0 flex-1 object-contain drop-shadow-2xl transition-transform duration-500 group-hover:-translate-y-2",
                            index === 1 && "scale-110",
                            index === 2 && "hidden md:block"
                        )}
                    />
                ))}
            </div>
        </Link>
    );
};

export const PromoBanner = ({ storeId, categories }: { storeId: number | null; categories: ICategoryNode[] }) => {
    const slides = usePromoSlides(storeId, categories);

    if (slides.length === 0) return <Skeleton className={cn("w-full rounded-3xl", ASPECT)} />;

    const items: CarouselItem[] = slides.map((slide, index) => ({
        id: String(slide.category.id),
        content: <Slide slide={slide} theme={THEMES[index % THEMES.length]} />,
    }));

    return <Carousel items={items} intervalMs={INTERVAL_MS} arrows dots aspectClassName={ASPECT} />;
};
