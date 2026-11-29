import { Block } from "@/components/ui/Block";
import { Button } from "@/components/ui/Button";
import { Modal } from "@/components/ui/Modal";
import { cn } from "@/utils/cn";
import { formatMonth, type MonthValue } from "@/utils/month";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { useState } from "react";

interface Props {
    isOpen: boolean;
    setIsOpen: (value: boolean) => void;
    value?: MonthValue | null;
    onSelect: (value: MonthValue | null) => void;
    minYear?: number;
    maxYear?: number;
}

export const MonthPickerModal = ({ isOpen, setIsOpen, value = null, onSelect, minYear, maxYear }: Props) => {
    const [currentYear] = useState(() => new Date().getFullYear());
    const [browsedYear, setBrowsedYear] = useState<number | null>(null);
    const year = browsedYear ?? value?.year ?? currentYear;

    const changeOpen = (next: boolean) => {
        if (!next) setBrowsedYear(null);
        setIsOpen(next);
    };

    const select = (next: MonthValue | null) => {
        onSelect(next);
        changeOpen(false);
    };

    return (
        <Modal isOpen={isOpen} setIsOpen={changeOpen}>
            <Block className="!flex-row items-center justify-between !p-1">
                <Button
                    color="none"
                    widthMin
                    ariaLabel="Previous"
                    icon={<ChevronLeft className="h-5 w-5" />}
                    disabled={minYear !== undefined && year <= minYear}
                    onClick={() => setBrowsedYear(year - 1)}
                />
                <p className="text-base font-bold text-text-primary">{year}</p>
                <Button
                    color="none"
                    widthMin
                    ariaLabel="Next"
                    icon={<ChevronRight className="h-5 w-5" />}
                    disabled={maxYear !== undefined && year >= maxYear}
                    onClick={() => setBrowsedYear(year + 1)}
                />
            </Block>

            <div className="grid grid-cols-3 gap-2">
                {Array.from({ length: 12 }, (_, month) => {
                    const selected = value?.year === year && value.month === month;

                    return (
                        <Button
                            key={month}
                            color="none"
                            text={formatMonth(month, "en")}
                            className={cn("capitalize", selected ? "bg-primary text-primary-contrast" : "text-text-secondary")}
                            onClick={() => select(selected ? null : { year, month })}
                        />
                    );
                })}
            </div>

            {value && <Button color="secondary" text="Reset" onClick={() => select(null)} />}
        </Modal>
    );
};
