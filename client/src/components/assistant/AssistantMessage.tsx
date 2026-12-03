import { AssistantAvatar } from "@/components/assistant/AssistantAvatar";
import { AssistantProductCard } from "@/components/assistant/AssistantProductCard";
import type { IAssistantMessage } from "@/types/assistant";
import { motion } from "framer-motion";
import { observer } from "mobx-react-lite";

const enter = {
    initial: { opacity: 0, y: 12, scale: 0.98 },
    animate: { opacity: 1, y: 0, scale: 1 },
    transition: { type: "spring", stiffness: 380, damping: 30 },
} as const;

export const AssistantMessage = observer(({ message }: { message: IAssistantMessage }) => {
    if (message.role === "user") {
        return (
            <motion.li {...enter} className="flex origin-bottom-right justify-end">
                <p className="max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-br-md bg-primary px-4 py-2.5 text-sm leading-6 text-primary-contrast">
                    {message.text}
                </p>
            </motion.li>
        );
    }

    return (
        <motion.li {...enter} className="flex origin-top-left items-start gap-3">
            <AssistantAvatar />
            <div className="flex min-w-0 flex-1 flex-col items-start gap-3">
                <p className="max-w-full whitespace-pre-wrap rounded-2xl rounded-tl-md border border-surface-border bg-surface-raised px-4 py-3 text-sm font-normal leading-6 text-text-primary">
                    {message.text}
                </p>
                {message.degraded && <span className="text-xs text-warning">The AI is unavailable, showing plain search results.</span>}
                {message.products.length > 0 && (
                    <ul className="grid w-full grid-cols-2 gap-3 md:grid-cols-3">
                        {message.products.map((product, index) => (
                            <AssistantProductCard key={product.id} product={product} index={index} />
                        ))}
                    </ul>
                )}
            </div>
        </motion.li>
    );
});
