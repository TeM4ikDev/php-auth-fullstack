import { cn } from "@/utils/cn";
import { ArrowUp } from "lucide-react";

interface Props {
    visible: boolean;
    onClick: () => void;
}

export const ScrollTopButton = ({ visible, onClick }: Props) => {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-hidden={!visible}
            tabIndex={visible ? 0 : -1}
            className={cn(
                "fixed right-4 bottom-20 z-40 flex h-11 w-11 items-center justify-center rounded-full border border-surface-border-strong bg-surface-raised text-text-primary shadow-lg transition hover:bg-surface-border md:right-6 md:bottom-6",
                visible ? "opacity-100" : "pointer-events-none opacity-0"
            )}
            aria-label="Scroll to top"
        >
            <ArrowUp className="h-5 w-5" />
        </button>
    );
};
