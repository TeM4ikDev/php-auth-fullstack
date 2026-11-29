import { cn } from "@/utils/cn";

interface Props {
    src?: string;
    alt: string;
    sku: string;
    className?: string;
}

/** Без фотографии показываем артикул крупно, как маркировку на коробке */
export const ProductImage = ({ src, alt, sku, className }: Props) => (
    <div
        className={cn("flex w-full items-center justify-center overflow-hidden", src ? "bg-white p-3" : "bg-surface-raised", className)}
    >
        {src ? (
            <img src={src} alt={alt} loading="lazy" className="h-full w-full object-contain" />
        ) : (
            <span aria-hidden className="px-2 text-center text-2xl leading-none font-black text-surface-border-strong md:text-3xl">
                {sku.replace("-", " ")}
            </span>
        )}
    </div>
);
