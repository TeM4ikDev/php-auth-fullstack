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

export const AttributeIcon = ({ code, size = 18 }: { code: string; size?: number }) => {
  const Icon = ICONS[code] ?? Tag;

  return <Icon aria-hidden size={size} />;
};
