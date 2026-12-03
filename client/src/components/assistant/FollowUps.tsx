import { motion } from "framer-motion";
import { CornerDownRight } from "lucide-react";

interface Props {
    items: string[];
    disabled: boolean;
    onPick: (text: string) => void;
}

export const FollowUps = ({ items, disabled, onPick }: Props) => (
    <li aria-label="Suggested questions" className="flex flex-col gap-2 pl-11">
        {items.map((text, index) => (
            <motion.button
                key={text}
                type="button"
                disabled={disabled}
                onClick={() => onPick(text)}
                initial={{ opacity: 0, x: -8 }}
                animate={{ opacity: 1, x: 0 }}
                transition={{ delay: 0.35 + index * 0.08, duration: 0.25 }}
                className="group flex w-fit max-w-full items-center gap-2 rounded-2xl border border-surface-border-strong bg-surface/70 px-4 py-2.5 text-left text-sm backdrop-blur-sm transition-colors hover:border-primary hover:bg-primary/10 disabled:cursor-wait disabled:opacity-60"
            >
                <CornerDownRight aria-hidden className="h-4 w-4 shrink-0 text-text-secondary transition-colors group-hover:text-primary" />
                {text}
            </motion.button>
        ))}
    </li>
);
