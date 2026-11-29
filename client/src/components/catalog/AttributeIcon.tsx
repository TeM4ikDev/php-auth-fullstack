import { cn } from "@/utils/cn";
import {
    BadgeCheck,
    Box,
    FlaskConical,
    Gauge,
    HardDrive,
    Layers,
    Package,
    Ruler,
    Scaling,
    ShieldCheck,
    Sparkles,
    Star,
    Tag,
    Truck,
    Undo2,
    Weight,
    type LucideIcon,
} from "lucide-react";

const ICONS: Record<string, LucideIcon> = {
    brand: BadgeCheck,
    rating: Star,
    weight: Weight,
    dimensions: Scaling,
    warranty: ShieldCheck,
    shipping: Truck,
    returns: Undo2,
    storage: HardDrive,
    size: Ruler,
    volume: FlaskConical,
    pack: Layers,
    edition: Sparkles,
    package: Package,
    trim: Gauge,
    color: Box,
};

export const AttributeIcon = ({ code, className }: { code: string; className?: string }) => {
    const Icon = ICONS[code] ?? Tag;

    return <Icon aria-hidden className={cn("h-4 w-4 shrink-0", className)} />;
};
