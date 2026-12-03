import { cn } from "@/utils/cn";
import { motion } from "framer-motion";

interface Props {
    text: string;
    hint: string;
    index: number;
    disabled: boolean;
    onPick: (text: string) => void;
}

const TILTS = ["-rotate-2", "rotate-1", "rotate-2", "-rotate-1"];

export const ShelfTag = ({ text, hint, index, disabled, onPick }: Props) => (
    <motion.li
        initial={{ opacity: 0, y: -40 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ type: "spring", stiffness: 300, damping: 20, delay: 0.2 + index * 0.1 }}
        className="flex items-end"
    >
        <button
            type="button"
            disabled={disabled}
            onClick={() => onPick(text)}
            className={cn(
                "relative w-full origin-bottom-left bg-paper py-3 pr-4 pl-9 text-left text-ink shadow-[0_8px_20px_rgb(0_0_0/0.35)] transition-transform duration-200 [clip-path:polygon(16px_0,100%_0,100%_100%,16px_100%,0_50%)] hover:-translate-y-1 hover:rotate-0 disabled:cursor-wait disabled:opacity-60",
                TILTS[index % TILTS.length]
            )}
        >
            <span aria-hidden className="absolute top-1/2 left-4 h-2.5 w-2.5 -translate-y-1/2 rounded-full bg-surface" />
            <span className="block text-xs font-normal text-ink/60">{hint}</span>
            <span className="block text-sm leading-5">{text}</span>
        </button>
    </motion.li>
);
