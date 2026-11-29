import { motion } from "framer-motion";

const STEPS = [
    { title: "Create an account", text: "A name, an email and a password. The phone number is optional." },
    { title: "Confirm your email", text: "Open the link we send you. The account becomes active after that." },
    { title: "Sign in", text: "Your profile lets you change your details and password, or delete the account." },
    { title: "Browse the shelves", text: "Filter by categories, price and availability, then open any product." },
];

/** Это настоящая последовательность, поэтому шаги пронумерованы и рейка тянется от первого к последнему */
export const HowItWorks = () => (
    <section className="flex flex-col gap-6">
        <h2 className="text-2xl md:text-3xl">From sign-up to the shelf</h2>

        <div className="relative">
            <motion.div
                aria-hidden
                className="absolute top-5 right-0 left-0 hidden h-2 origin-left border-t border-white/25 bg-surface-border-strong md:block"
                initial={{ scaleX: 0 }}
                whileInView={{ scaleX: 1 }}
                viewport={{ once: true, amount: 1 }}
                transition={{ duration: 1.2, ease: "easeInOut" }}
            />

            <ol className="relative grid gap-6 md:grid-cols-4">
                {STEPS.map(({ title, text }, index) => (
                    <li key={title} className="flex gap-4 md:flex-col">
                        <motion.span
                            className="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-paper text-xl font-black text-ink"
                            initial={{ scale: 0.6, opacity: 0 }}
                            whileInView={{ scale: 1, opacity: 1 }}
                            viewport={{ once: true }}
                            transition={{ type: "spring", stiffness: 300, damping: 16, delay: index * 0.25 }}
                        >
                            {index + 1}
                        </motion.span>
                        <div className="flex flex-col gap-1.5">
                            <h3 className="text-lg">{title}</h3>
                            <p className="text-sm leading-6 font-normal text-text-secondary">{text}</p>
                        </div>
                    </li>
                ))}
            </ol>
        </div>
    </section>
);
