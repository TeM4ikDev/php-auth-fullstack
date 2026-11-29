import { CatalogNumbers } from "@/components/home/CatalogNumbers";
import { CategoryShelf } from "@/components/home/CategoryShelf";
import { HeroShelf } from "@/components/home/HeroShelf";
import { HowItWorks } from "@/components/home/HowItWorks";
import { PriceStrip } from "@/components/home/PriceStrip";
import { Questions } from "@/components/home/Questions";
import { UnderTheHood } from "@/components/home/UnderTheHood";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { useHomeCatalog } from "@/hooks/useHomeCatalog";
import { useStore } from "@/store/root.store";
import { MotionConfig } from "framer-motion";
import { observer } from "mobx-react-lite";

const HERO_SIZE = 4;

export const MainPage = observer(() => {
    const { userStore: { isAuth } } = useStore();
    const { storeId, categories, products, total, inStockTotal, isLoading } = useHomeCatalog();
    // в ленте то, чего нет на первой полке; если товаров мало — показываем все
    const stripProducts = products.length > HERO_SIZE ? products.slice(HERO_SIZE) : products;

    return (
        <MotionConfig reducedMotion="user">
            <PageContainer itemsStart className="gap-16 md:gap-24">
                <section className="flex flex-col gap-8 md:gap-10">
                    <div className="flex flex-col gap-6 pt-4 md:flex-row md:items-end md:justify-between md:pt-10">
                        <h1 className="max-w-[11ch] text-5xl leading-[0.95] font-black tracking-tight text-balance md:text-7xl">
                            See what's on the shelf
                        </h1>
                        <div className="flex max-w-sm flex-col items-start gap-4">
                            <p className="text-base font-normal text-text-secondary">
                                Phones, laptops, clothes and more, each with its price and article number.
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Button text="Open the catalog" routeKey="CATALOG" widthMin />
                                {!isAuth && <Button text="Create account" color="secondary" routeKey="REGISTER" widthMin />}
                            </div>
                        </div>
                    </div>

                    <HeroShelf products={products.slice(0, HERO_SIZE)} isLoading={isLoading} />
                </section>

                {stripProducts.length > 0 && <PriceStrip products={stripProducts} />}

                {storeId !== null && categories.length > 0 && <CategoryShelf storeId={storeId} categories={categories} />}

                {total > 0 && <CatalogNumbers total={total} inStock={inStockTotal} categories={categories.length} />}

                <HowItWorks />
                <UnderTheHood />
                <Questions />

                <section className="flex flex-col items-start gap-4 rounded-2xl bg-paper px-6 py-10 text-ink md:flex-row md:items-center md:justify-between md:px-10">
                    <h2 className="max-w-md text-2xl font-black text-balance md:text-3xl">Have a look at everything we have</h2>
                    <Button text="Open the catalog" routeKey="CATALOG" widthMin />
                </section>
            </PageContainer>
        </MotionConfig>
    );
});
