import { Tabs } from "@/components/ui/Tabs";

interface RangeTabsProps<T extends string> {
    ranges: readonly T[];
    value: T;
    onChange: (value: T) => void;
    label?: (value: T) => string;
    className?: string;
}

export const ChartRangeTabs = <T extends string>({ ranges, value, onChange, label, className }: RangeTabsProps<T>) => (
    <Tabs
        className={className}
        variant={ranges.length > 6 ? "scroll" : "equal"}
        tabs={ranges.map((range) => ({ value: range, label: label ? label(range) : range }))}
        activeTab={value}
        onChange={(next) => onChange(next as T)}
    />
);
