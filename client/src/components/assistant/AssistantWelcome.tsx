import { motion } from "framer-motion";
import { LineChart, ShoppingBag, Smartphone, Sofa, type LucideIcon } from "lucide-react";

interface Suggestion {
    text: string;
    hint: string;
    icon: LucideIcon;
}

const SUGGESTIONS: Suggestion[] = [
    { text: "A sofa for the living room", hint: "Furniture", icon: Sofa },
    { text: "A pink handbag", hint: "Search by colour", icon: ShoppingBag },
    { text: "A phone under $300", hint: "Search by budget", icon: Smartphone },
    { text: "Draw the iPhone 5s price chart for this year", hint: "Price history", icon: LineChart },
];

const STAGGER_S = 0.07;
const FIRST_DELAY_S = 0.15;

export const AssistantWelcome = ({ onPick, disabled }: { onPick: (text: string) => void; disabled: boolean }) => (
    <div className="flex flex-1 flex-col items-center justify-center gap-8 py-6 text-center">
        <div className="flex flex-col items-center gap-3">
            <h1 className="max-w-[18ch] text-3xl leading-tight font-black text-balance md:text-5xl">What are you looking for?</h1>
            <p className="max-w-md text-sm font-normal leading-6 text-text-secondary md:text-base">
                Describe it in your own words, in any language. I will pick products from the store and show how their prices moved.
            </p>
        </div>

        <ul className="grid w-full gap-3 sm:grid-cols-2">
            {SUGGESTIONS.map(({ text, hint, icon: Icon }, index) => (
                <motion.li
                    key={text}
                    initial={{ opacity: 0, y: 14 }}
                    animate={{ opacity: 1, y: 0 }}
                    transition={{ delay: FIRST_DELAY_S + index * STAGGER_S, duration: 0.35, ease: "easeOut" }}
                >
                    <motion.button
                        type="button"
                        disabled={disabled}
                        onClick={() => onPick(text)}
                        whileHover={{ y: -3 }}
                        whileTap={{ scale: 0.98 }}
                        className="group flex h-full w-full items-center gap-4 rounded-2xl border border-surface-border bg-surface-raised/70 p-4 text-left backdrop-blur-sm transition-colors hover:border-primary disabled:cursor-wait disabled:opacity-60"
                    >
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-primary transition-colors group-hover:bg-primary group-hover:text-primary-contrast">
                            <Icon aria-hidden className="h-5 w-5" />
                        </span>
                        <span className="flex min-w-0 flex-col gap-0.5">
                            <span className="text-sm leading-5">{text}</span>
                            <span className="text-xs font-normal text-text-secondary">{hint}</span>
                        </span>
                    </motion.button>
                </motion.li>
            ))}
        </ul>
    </div>
);
