import type { ICategoryNode } from "@/types/catalog";
import { RoutesConfig } from "@/types/pagesConfig";
import { ChevronRight } from "lucide-react";
import { Link } from "react-router-dom";

/** Путь до товара: весь каталог, затем каждая категория от верхней к нижней */
export const CategoryBreadcrumbs = ({ path }: { path: ICategoryNode[] }) => (
    <nav aria-label="Category">
        <ol className="flex flex-wrap items-center gap-1.5 text-sm">
            <li>
                <Link to={RoutesConfig.CATALOG.path} className="text-text-secondary hover:text-text-primary">
                    Catalog
                </Link>
            </li>
            {path.map((category) => (
                <li key={category.id} className="flex items-center gap-1.5">
                    <ChevronRight aria-hidden className="h-4 w-4 text-text-tertiary" />
                    <Link to={`${RoutesConfig.CATALOG.path}?category=${category.id}`} className="text-primary hover:underline">
                        {category.name}
                    </Link>
                </li>
            ))}
        </ol>
    </nav>
);
