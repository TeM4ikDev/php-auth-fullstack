import { useNow } from "@/hooks/useNow";
import { Clock } from "lucide-react";

const pad = (value: number): string => String(value).padStart(2, "0");

export const PaymentCountdown = ({ expiresAt }: { expiresAt: string }) => {
    const now = useNow(1000);
    const seconds = Math.max(0, Math.round((new Date(expiresAt).getTime() - now) / 1000));

    return (
        <p className="flex items-center gap-2 text-sm text-text-secondary">
            <Clock aria-hidden className="h-4 w-4" />
            {seconds === 0 ? (
                "The payment time is up"
            ) : (
                <>
                    Pay within <span className="text-text-primary tabular-nums">{pad(Math.floor(seconds / 60))}:{pad(seconds % 60)}</span>
                </>
            )}
        </p>
    );
};
