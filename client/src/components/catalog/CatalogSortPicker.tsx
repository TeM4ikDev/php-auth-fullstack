import { Chip } from "@/components/ui/Chip";
import { PickerModal } from "@/components/ui/PickerModal";
import type { CatalogSort } from "@/types/catalog";
import { ArrowUpDown } from "lucide-react";
import { useState } from "react";

const SORT_LABELS: Record<CatalogSort, string> = {
    oldest: "Default order",
    newest: "Newest first",
    price_asc: "Cheapest first",
    price_desc: "Most expensive first",
    name: "By name",
};

interface Props {
    value: CatalogSort;
    onChange: (value: CatalogSort) => void;
}

export const CatalogSortPicker = ({ value, onChange }: Props) => {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <>
            <Chip text={`Sort: ${SORT_LABELS[value]}`} image={<ArrowUpDown className="h-4 w-4" />} chevron onClick={() => setIsOpen(true)} />

            <PickerModal
                title="Sort"
                single
                allowAny={false}
                isOpen={isOpen}
                setIsOpen={setIsOpen}
                options={Object.entries(SORT_LABELS).map(([mode, label]) => ({ value: mode, label }))}
                value={[value]}
                onChange={([mode]) => onChange(mode as CatalogSort)}
            />
        </>
    );
};
