import { motion } from "framer-motion";
import { Inbox } from "lucide-react";
import type { ElementType, ReactNode } from "react";

interface Props {
    title: ReactNode;
    description?: ReactNode;
    icon?: ElementType;
    className?: string;
    action?: ReactNode;
}

export const EmptyState = ({ title, description, icon: Icon = Inbox, className, action }: Props) => (
    <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        transition={{ duration: 0.4, ease: "easeOut" }}
        className={`flex w-full flex-col items-center justify-center gap-2 py-6 text-center ${className ?? ""}`}
    >
        <Icon className="h-12 w-12 text-text-tertiary" />
        <p className="text-sm font-bold text-text-primary">{title}</p>
        {description && <p className="text-xs text-text-secondary">{description}</p>}
        {action && <div className="mt-3">{action}</div>}
    </motion.div>
);
