import { CatalogNumbers } from "@/components/home/CatalogNumbers";
import { CategoryShelf } from "@/components/home/CategoryShelf";
import { CountUp } from "@/components/home/CountUp";
import { HeroShelf } from "@/components/home/HeroShelf";
import { HowItWorks } from "@/components/home/HowItWorks";
import { PriceStrip } from "@/components/home/PriceStrip";
import { PromoBanner } from "@/components/home/PromoBanner";
import { Questions } from "@/components/home/Questions";
import { RecentlyViewed } from "@/components/catalog/RecentlyViewed";
import { BackgroundCanvas } from "@/components/layout/BackgroundCanvas";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { useHomeCatalog } from "@/hooks/useHomeCatalog";
import { useStore } from "@/store/root.store";
import { MotionConfig } from "framer-motion";
import { observer } from "mobx-react-lite";

const HERO_SIZE = 3;
const SHOW_PROMO_BANNER: boolean = false;

export const MainPage = observer(() => {
    const { userStore: { isAuth } } = useStore();
    const { storeId, categories, products, total, inStockTotal, isLoading } = useHomeCatalog();
    const stripProducts = products.length > HERO_SIZE ? products.slice(HERO_SIZE) : products;

    return (
        <MotionConfig reducedMotion="user">
            <PageContainer itemsStart className="gap-16 md:gap-24">
                {SHOW_PROMO_BANNER && (isLoading || categories.length > 0) && <PromoBanner storeId={storeId} categories={categories} />}

                <section className="relative isolate grid items-center gap-10 py-6 md:min-h-[min(38rem,calc(100dvh-9rem))] md:grid-cols-[minmax(0,0.85fr)_minmax(0,1.3fr)] md:gap-8 lg:gap-10">
                    <div
                        aria-hidden
                        className="pointer-events-none absolute -inset-x-4 -inset-y-8 -z-10 md:-inset-x-10 [mask-image:radial-gradient(ellipse_at_center,black_40%,transparent_78%)]"
                    >
                        <BackgroundCanvas />
                    </div>

                    <div className="flex flex-col items-start gap-6">
                        <h1 className="max-w-[12ch] text-4xl leading-[1.02] font-black tracking-tight text-balance sm:text-5xl lg:text-6xl">
                            See what's on the shelf
                        </h1>
                        <p className="max-w-md text-base font-normal text-text-secondary md:text-lg">
                            Phones, laptops, clothes and more, each with its price and article number.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button text="Open the catalog" routeKey="CATALOG" widthMin />
                            {!isAuth && <Button text="Create account" color="secondary" routeKey="REGISTER" widthMin />}
                        </div>

                        <dl className="mt-2 flex w-full flex-wrap gap-x-8 gap-y-3 border-t border-surface-border pt-6">
                            {[
                                { label: "products", value: total, minDigits: 5 },
                                { label: "in stock", value: inStockTotal, minDigits: 5 },
                                { label: "categories", value: categories.length, minDigits: 2 },
                            ].map(({ label, value, minDigits }) => (
                                <div key={label} className="flex flex-col-reverse">
                                    <dt className="pt-1.5 text-xs text-text-secondary">{label}</dt>
                                    <dd className="flex h-8 items-end text-2xl leading-none font-black md:h-9 md:text-3xl">
                                        <CountUp value={value} minDigits={minDigits} />
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>

                    <div className="mx-auto w-full max-w-md md:max-w-none">
                        <HeroShelf products={products.slice(0, HERO_SIZE)} isLoading={isLoading} />
                    </div>
                </section>

                <RecentlyViewed />

                {stripProducts.length > 0 && <PriceStrip products={stripProducts} />}

                {storeId !== null && categories.length > 0 && <CategoryShelf storeId={storeId} categories={categories} />}

                {total > 0 && <CatalogNumbers total={total} inStock={inStockTotal} categories={categories.length} />}

                <HowItWorks />
                <Questions />

                <section className="flex flex-col items-start gap-4 rounded-2xl bg-paper px-6 py-10 text-ink md:flex-row md:items-center md:justify-between md:px-10">
                    <h2 className="max-w-md text-2xl font-black text-balance md:text-3xl">Have a look at everything we have</h2>
                    <Button text="Open the catalog" routeKey="CATALOG" widthMin />
                </section>
            </PageContainer>
        </MotionConfig>
    );
});
