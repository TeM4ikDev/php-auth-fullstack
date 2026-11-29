import { cn } from "@/utils/cn";
import { AnimatePresence, motion } from "framer-motion";
import { Plus } from "lucide-react";
import { useId, useState } from "react";

const QUESTIONS = [
    { question: "Can I buy something here?", answer: "No. This is an educational project: there is no cart, no orders and no payments." },
    { question: "Do I need an account to browse?", answer: "No. The catalog is open to everyone. An account only gives you a profile." },
    { question: "Why can't I sign in right after registering?", answer: "The email has to be confirmed first. Open the link from the message we sent you." },
    { question: "Where do the products come from?", answer: "An administrator adds them in the admin panel, together with categories, stock and images." },
];

const Question = ({ question, answer }: (typeof QUESTIONS)[number]) => {
    const [isOpen, setIsOpen] = useState(false);
    const answerId = useId();

    return (
        <div className="border-t border-surface-border">
            <button
                type="button"
                onClick={() => setIsOpen((current) => !current)}
                aria-expanded={isOpen}
                aria-controls={answerId}
                className="flex w-full items-center justify-between gap-4 py-4 text-left text-base"
            >
                {question}
                <Plus aria-hidden className={cn("h-5 w-5 shrink-0 text-primary transition-transform", isOpen && "rotate-45")} />
            </button>

            <div id={answerId}>
                <AnimatePresence initial={false}>
                    {isOpen && (
                        <motion.div
                            className="overflow-hidden"
                            initial={{ height: 0, opacity: 0 }}
                            animate={{ height: "auto", opacity: 1 }}
                            exit={{ height: 0, opacity: 0 }}
                            transition={{ duration: 0.25, ease: "easeOut" }}
                        >
                            <p className="max-w-xl pb-4 text-sm leading-6 font-normal text-text-secondary">{answer}</p>
                        </motion.div>
                    )}
                </AnimatePresence>
            </div>
        </div>
    );
};

export const Questions = () => (
    <section className="flex flex-col gap-3">
        <h2 className="text-2xl md:text-3xl">Questions</h2>
        <div>
            {QUESTIONS.map((item) => (
                <Question key={item.question} {...item} />
            ))}
        </div>
    </section>
);
