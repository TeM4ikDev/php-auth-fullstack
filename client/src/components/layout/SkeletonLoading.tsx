import { LogoLoader } from "@/components/layout/LogoLoader";
import { cn } from "@/utils/cn";
import type { ReactNode } from "react";

interface Props {
    label: string;
    className?: string;
    children: ReactNode;
}

export const SkeletonLoading = ({ label, className, children }: Props) => (
    <div aria-busy="true" className={cn("relative w-full", className)}>
        {children}
        <div className="pointer-events-none absolute inset-0 flex justify-center pt-10">
            <div className="sticky top-[calc(50dvh-3rem)] h-fit rounded-2xl border border-surface-border bg-surface/80 px-6 py-4 shadow-2xl backdrop-blur-md">
                <LogoLoader size="sm" label={label} />
            </div>
        </div>
    </div>
);
