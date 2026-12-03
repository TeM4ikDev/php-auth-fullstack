import { Button } from "@/components/ui/Button";
import { copyText } from "@/utils/clipboard";
import { Check, Copy, Truck } from "lucide-react";
import { useEffect, useState } from "react";
import { toast } from "react-toastify";

const COPIED_MS = 2000;

export const TrackingNumber = ({ value }: { value: string }) => {
    const [isCopied, setIsCopied] = useState(false);

    useEffect(() => {
        if (!isCopied) return;

        const timer = setTimeout(() => setIsCopied(false), COPIED_MS);

        return () => clearTimeout(timer);
    }, [isCopied]);

    const copy = async () => {
        if (await copyText(value)) {
            setIsCopied(true);
        } else {
            toast.error("Copying failed, select the number by hand");
        }
    };

    return (
        <div className="flex items-center gap-3 rounded-2xl border border-surface-border bg-surface-raised p-3">
            <Truck aria-hidden className="h-5 w-5 shrink-0 text-primary" />
            <div className="flex min-w-0 flex-1 flex-col">
                <span className="text-xs font-normal text-text-secondary">Tracking number</span>
                <span className="truncate text-base tabular-nums select-all">{value}</span>
            </div>
            <Button
                color="secondary"
                ariaLabel={isCopied ? "Copied" : "Copy the tracking number"}
                icon={isCopied ? <Check className="h-4 w-4 text-success" /> : <Copy className="h-4 w-4" />}
                onClick={copy}
            />
        </div>
    );
};
