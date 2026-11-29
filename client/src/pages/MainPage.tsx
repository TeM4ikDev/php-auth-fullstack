import { ProductList } from "@/components/catalog/ProductList";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { useHomeCatalog } from "@/hooks/useHomeCatalog";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { observer } from "mobx-react-lite";
import { Link } from "react-router-dom";

const FIRST_SHELF = 4;

const ABOUT = [
    {
        title: "Narrow it down",
        text: "Pick several categories at once, set a price range and hide what is out of stock.",
    },
    {
        title: "Stock from the source",
        text: "Products, categories and quantities come straight from the admin panel.",
    },
    {
        title: "Keep an account",
        text: "Confirm your email once, then change your details or password whenever you like.",
    },
];

export const MainPage = observer(() => {
    const { userStore: { isAuth } } = useStore();
    const { categories, products, isLoading } = useHomeCatalog();
    const secondShelf = products.slice(FIRST_SHELF);

    return (
        <PageContainer itemsStart className="gap-14 md:gap-20">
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

                <ProductList items={products.slice(0, FIRST_SHELF)} isLoading={isLoading} emptyText="The shelves are empty. Add products in the admin panel." />
            </section>

            {categories.length > 0 && (
                <section className="flex flex-col gap-2">
                    <h2 className="text-2xl md:text-3xl">Categories</h2>
                    <ul>
                        {categories.map((category) => (
                            <li key={category.id} className="border-b border-surface-border">
                                <Link
                                    to={`${RoutesConfig.CATALOG.path}?category=${category.id}`}
                                    className="block py-4 text-xl wrap-break-word transition-colors hover:text-primary md:text-2xl"
                                >
                                    {category.name}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {secondShelf.length > 0 && (
                <section className="flex flex-col gap-6">
                    <div className="flex items-baseline justify-between gap-3">
                        <h2 className="text-2xl md:text-3xl">Also in the catalog</h2>
                        <Link to={RoutesConfig.CATALOG.path} className="shrink-0 text-sm text-primary hover:underline">
                            See all products
                        </Link>
                    </div>
                    <ProductList items={secondShelf} isLoading={false} />
                </section>
            )}

            <section className="grid gap-8 md:grid-cols-3">
                {ABOUT.map(({ title, text }) => (
                    <div key={title} className="flex max-w-xs flex-col gap-2">
                        <h3 className="text-lg">{title}</h3>
                        <p className="text-sm leading-6 font-normal text-text-secondary">{text}</p>
                    </div>
                ))}
            </section>
        </PageContainer>
    );
});
