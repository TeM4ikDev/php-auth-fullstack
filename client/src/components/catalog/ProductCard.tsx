import { Block } from "@/components/ui/Block";
import type { IProductSummary } from "@/types/catalog";
import { formatPrice } from "@/utils/price";

interface Props {
    product: IProductSummary;
    onClick?: () => void;
}

export const ProductCard = ({ product, onClick }: Props) => {
    const { name, sku, priceMinor, currency, images } = product;
    const image = images[0];

    return (
        <Block onClick={onClick}>
            <div className="flex aspect-square w-full items-center justify-center overflow-hidden rounded-3xl bg-white/[0.04]">
                {image ? (
                    <img src={image} alt={name} className="h-full w-full object-cover" />
                ) : (
                    <span className="text-xs text-text-tertiary">No image</span>
                )}
            </div>

            <div className="flex flex-col gap-2.5">
                <div className="flex flex-col">
                    <p className="text-xs text-text-secondary">{sku}</p>
                    <p className="truncate text-sm text-text-primary">{name}</p>
                </div>

                <span className="text-sm text-text-primary">{formatPrice(priceMinor, currency)}</span>
            </div>
        </Block>
    );
};
