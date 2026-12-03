import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { AnimatePresence, MotionConfig, motion } from "framer-motion";
import { Sparkles } from "lucide-react";
import { observer } from "mobx-react-lite";
import { Link, useLocation } from "react-router-dom";

const PULSE_COUNT = 3;

export const AssistantButton = observer(() => {
    const { userStore: { isAuth } } = useStore();
    const { pathname } = useLocation();
    const isVisible = isAuth && pathname !== RoutesConfig.ASSISTANT.path;

    return (
        <MotionConfig reducedMotion="user">
            <AnimatePresence>
                {isVisible && (
                    <motion.div
                        initial={{ scale: 0, opacity: 0 }}
                        animate={{ scale: 1, opacity: 1 }}
                        exit={{ scale: 0, opacity: 0 }}
                        whileHover={{ scale: 1.08 }}
                        whileTap={{ scale: 0.94 }}
                        transition={{ type: "spring", stiffness: 380, damping: 22 }}
                        className="fixed right-4 bottom-20 z-40 md:right-6 md:bottom-6"
                    >
                        <motion.span
                            aria-hidden
                            className="pointer-events-none absolute inset-0 rounded-full border-2 border-primary"
                            initial={{ scale: 1, opacity: 0 }}
                            animate={{ scale: [1, 1.7], opacity: [0.7, 0] }}
                            transition={{ duration: 1.6, delay: 0.8, repeat: PULSE_COUNT - 1, ease: "easeOut" }}
                        />
                        <Link
                            to={RoutesConfig.ASSISTANT.path}
                            aria-label="Ask the shopping assistant"
                            className="group relative flex h-14 w-14 items-center justify-center rounded-full bg-primary text-primary-contrast shadow-[0_10px_30px_rgb(59_130_246/0.45)] transition-colors hover:bg-primary-hover"
                        >
                            <Sparkles aria-hidden className="h-6 w-6" />
                            <span
                                aria-hidden
                                className="pointer-events-none absolute right-full mr-3 hidden rounded-xl border border-surface-border-strong bg-surface-raised px-3 py-2 text-sm whitespace-nowrap text-text-primary opacity-0 shadow-xl transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 md:block"
                            >
                                Ask the assistant
                            </span>
                        </Link>
                    </motion.div>
                )}
            </AnimatePresence>
        </MotionConfig>
    );
});
