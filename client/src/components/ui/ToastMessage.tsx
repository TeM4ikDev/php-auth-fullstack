import { cn } from "@/utils/cn";
import { CircleCheck, Info, TriangleAlert } from "lucide-react";
import type { ReactNode } from "react";

export type ToastTone = "success" | "error" | "info";

const TONES: Record<ToastTone, { Icon: typeof CircleCheck; color: string }> = {
    success: { Icon: CircleCheck, color: "text-success-soft" },
    error: { Icon: TriangleAlert, color: "text-error" },
    info: { Icon: Info, color: "text-primary" },
};

export const ToastMessage = ({ tone, text }: { tone: ToastTone; text: ReactNode }) => {
    const { Icon, color } = TONES[tone];

    return (
        <div className="flex w-full items-center gap-2.5">
            <Icon className={cn("h-5 w-5 shrink-0", color)} strokeWidth={2} />
            <span className="min-w-0 flex-1 text-sm leading-[1.125rem]">{text}</span>
        </div>
    );
};
