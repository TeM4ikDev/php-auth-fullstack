import { AssistantAvatar } from "@/components/assistant/AssistantAvatar";
import { motion } from "framer-motion";

const BOXES = [0, 1, 2];
const CYCLE_S = 1.6;

export const TypingIndicator = () => (
    <motion.li role="status" initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} className="flex items-center gap-3">
        <AssistantAvatar />
        <span className="flex items-center gap-3 rounded-2xl rounded-tl-md border border-surface-border bg-surface-raised px-4 py-3 text-text-primary">
            <span aria-hidden className="flex flex-col items-center gap-0.5">
                <span className="flex h-3 items-end gap-1">
                    {BOXES.map((box) => (
                        <motion.span
                            key={box}
                            className="h-2.5 w-2.5 rounded-[3px] bg-primary"
                            animate={{ y: [-10, 0, 0, 0], opacity: [0, 1, 1, 0] }}
                            transition={{ duration: CYCLE_S, times: [0, 0.25, 0.8, 1], repeat: Infinity, delay: box * 0.2, ease: "easeOut" }}
                        />
                    ))}
                </span>
                <span className="h-0.5 w-11 rounded-full bg-surface-border-strong" />
            </span>
            <span className="text-sm font-normal text-text-secondary">Checking the shelves</span>
        </span>
    </motion.li>
);
