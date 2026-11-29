import { Button } from "@/components/ui/Button";
import { cn } from "@/utils/cn";
import { CircleCheck, Info, TrendingUp, TriangleAlert } from "lucide-react";
import type { ReactNode } from "react";
import { toast, type ToastOptions } from "react-toastify";

export type ToastTone = "success" | "error" | "info";

const TONES: Record<ToastTone, { Icon: typeof CircleCheck; color: string }> = {
    success: { Icon: CircleCheck, color: "text-success-soft" },
    error: { Icon: TriangleAlert, color: "text-error" },
    info: { Icon: Info, color: "text-primary" },
};

const ACTION_TOAST_MS = 8000;

const ToastMessage = ({ tone, text }: { tone: ToastTone; text: ReactNode }) => {
    const { Icon, color } = TONES[tone];

    return (
        <div className="flex w-full items-center gap-2.5">
            <Icon className={cn("h-5 w-5 shrink-0", color)} strokeWidth={2} />
            <span className="min-w-0 flex-1 text-sm leading-[1.125rem]">{text}</span>
        </div>
    );
};

export const showToast = (text: ReactNode, tone: ToastTone = "success", options?: ToastOptions) =>
    toast(<ToastMessage tone={tone} text={text} />, options);

interface ActionToast {
    id: string;
    title: string;
    description?: ReactNode;
    image?: string;
    actionLabel: string;
    onAction: () => void;
}

export const showActionToast = ({ id, title, description, image, actionLabel, onAction }: ActionToast) =>
    toast(
        ({ closeToast }) => (
            <div className="flex w-full items-center gap-3">
                <span className="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-primary-contrast/15">
                    {image ? (
                        <img src={image} alt="" className="h-full w-full object-contain p-1" />
                    ) : (
                        <TrendingUp className="h-6 w-6" strokeWidth={2.5} />
                    )}
                </span>
                <span className="flex min-w-0 flex-1 flex-col">
                    <span className="truncate text-sm font-bold leading-5">{title}</span>
                    {description && <span className="line-clamp-2 text-xs font-bold leading-4 opacity-75">{description}</span>}
                </span>
                <Button
                    widthMin
                    color="none"
                    text={actionLabel}
                    className="!rounded-2xl bg-primary-contrast !px-3 !py-2 !text-xs text-primary"
                    onClick={() => {
                        closeToast();
                        onAction();
                    }}
                />
            </div>
        ),
        {
            toastId: id,
            autoClose: ACTION_TOAST_MS,
            position: "top-center",
            hideProgressBar: false,
            progressClassName: "!bg-none !bg-primary-contrast/50 !h-1",
            className: (context) =>
                `${context?.defaultClassName ?? ""} action-toast mb-0 flex min-h-16 w-full select-none items-center overflow-hidden rounded-2xl !bg-primary !p-3 text-primary-contrast shadow-lg shadow-primary/30`,
        }
    );
