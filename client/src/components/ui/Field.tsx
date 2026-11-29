import type { ReactNode } from "react";

export const Field = ({ label, children }: { label: string; children: ReactNode }) => (
    <label className="flex w-full flex-col gap-2">
        <span className="text-sm text-text-secondary">{label}</span>
        {children}
    </label>
);
