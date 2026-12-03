import { AssistantMark } from "@/components/assistant/AssistantMark";
import { motion } from "framer-motion";

const DOTS = [0, 1, 2];

export const TypingIndicator = () => (
    <motion.li
        role="status"
        initial={{ opacity: 0, y: 8 }}
        animate={{ opacity: 1, y: 0 }}
        className="flex items-center gap-3"
    >
        <AssistantMark />
        <span className="flex items-center gap-3 rounded-2xl rounded-tl-md border border-surface-border bg-surface-raised px-4 py-3">
            <span aria-hidden className="flex items-center gap-1">
                {DOTS.map((dot) => (
                    <motion.span
                        key={dot}
                        className="h-2 w-2 rounded-full bg-primary"
                        animate={{ y: [0, -5, 0], opacity: [0.4, 1, 0.4] }}
                        transition={{ duration: 0.9, repeat: Infinity, delay: dot * 0.15 }}
                    />
                ))}
            </span>
            <span className="text-sm font-normal text-text-secondary">Looking through the shelves</span>
        </span>
    </motion.li>
);
