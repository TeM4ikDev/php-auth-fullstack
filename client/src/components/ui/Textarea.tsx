import { cn } from "@/utils/cn";

type Props = {
  placeholder?: string;
  value: string;
  onChange: (value: string) => void;
  maxLength?: number;
  rows?: number;
  fill?: boolean;
  disabled?: boolean;
  className?: string;
};

export const Textarea = ({ placeholder, value, onChange, maxLength, rows = 5, fill = false, disabled = false, className }: Props) => (
  <div className={cn("relative w-full", fill && "flex min-h-0 flex-1")}>
    <textarea
      value={value}
      rows={rows}
      maxLength={maxLength}
      disabled={disabled}
      placeholder={placeholder}
      onChange={(event) => onChange(event.target.value)}
      className={cn(
        "w-full resize-none rounded-xl border border-surface-border-strong bg-surface-raised px-5 py-3 text-sm text-text-primary placeholder:text-text-tertiary transition-colors",
        "focus:border-primary focus:outline-none",
        disabled && "cursor-not-allowed opacity-60",
        className
      )}
    />
    {maxLength && (
      <span className="pointer-events-none absolute bottom-2.5 right-4 text-[0.625rem] tabular-nums text-text-secondary">
        {value.length}/{maxLength}
      </span>
    )}
  </div>
);
