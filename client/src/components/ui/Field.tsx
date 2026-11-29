import type { ReactNode } from "react";

/** Подпись над полем. Это <label>, поэтому клик по ней ставит курсор в поле, а скринридер её читает */
export const Field = ({ label, children }: { label: string; children: ReactNode }) => (
    <label className="flex w-full flex-col gap-2">
        <span className="text-sm text-text-secondary">{label}</span>
        {children}
    </label>
);
