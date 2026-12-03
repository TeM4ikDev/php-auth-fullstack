import { cn } from "@/utils/cn";
import { motion } from "framer-motion";
import { Sparkles } from "lucide-react";

const RINGS = [0, 1, 2];
const RING_PERIOD_S = 3.6;

export const AssistantMark = ({ size = "small" }: { size?: "small" | "large" }) => {
    if (size === "small") {
        return (
            <span aria-hidden className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-contrast">
                <Sparkles className="h-4 w-4" />
            </span>
        );
    }

    return (
        <span aria-hidden className="relative flex h-24 w-24 items-center justify-center">
            {RINGS.map((ring) => (
                <motion.span
                    key={ring}
                    className={cn("absolute inset-0 rounded-full border border-primary/60")}
                    initial={{ scale: 0.6, opacity: 0 }}
                    animate={{ scale: [0.6, 1.5], opacity: [0.7, 0] }}
                    transition={{ duration: RING_PERIOD_S, repeat: Infinity, delay: (ring * RING_PERIOD_S) / RINGS.length, ease: "easeOut" }}
                />
            ))}
            <motion.span
                className="relative flex h-16 w-16 items-center justify-center rounded-full bg-primary text-primary-contrast shadow-[0_0_40px_rgb(59_130_246/0.45)]"
                initial={{ scale: 0.4, rotate: -45 }}
                animate={{ scale: 1, rotate: 0 }}
                transition={{ type: "spring", stiffness: 220, damping: 16 }}
            >
                <Sparkles className="h-7 w-7" />
            </motion.span>
        </span>
    );
};
