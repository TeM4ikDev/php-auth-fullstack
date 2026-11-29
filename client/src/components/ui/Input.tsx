import { cn } from "@/utils/cn";
import { X } from "lucide-react";
import { useState, type ReactNode } from "react";

type Props = {
  placeholder?: string;
  name?: string;
  type?: string;
  error?: string;
  value?: string | number;
  onChange?: (e: React.ChangeEvent<HTMLInputElement>) => void;
  onBlur?: (e: React.FocusEvent<HTMLInputElement>) => void;
  onClear?: () => void;
  className?: string;
  min?: number;
  max?: number;
  step?: number;
  isRequired?: boolean;
  disabled?: boolean;
  showClearButton?: boolean;
  icon?: ReactNode;
  inputMode?: "text" | "decimal" | "numeric";
  autoComplete?: string;
  autoFocus?: boolean;
};

export const Input = ({
  placeholder,
  name,
  type = "text",
  step,
  error,
  value,
  min,
  max,
  onChange,
  onBlur,
  onClear,
  className = "",
  isRequired = false,
  disabled = false,
  showClearButton = false,
  icon,
  inputMode,
  autoComplete,
  autoFocus,
}: Props) => {
  const [revealed, setRevealed] = useState(false);
  const isPassword = type === "password";
  const getStep = () => (type === "number" ? step ?? "any" : step);

  return (
    <div className="flex w-full justify-center h-full flex-col ">
      <div className="relative">
        {icon && <span className="absolute z-50 left-4 top-1/2 -translate-y-1/2 text-text-secondary">{icon}</span>}
        <input
          type={isPassword && revealed ? "text" : type}
          autoComplete={autoComplete}
          autoFocus={autoFocus}
          name={name}
          value={value ?? ""}
          onChange={onChange}
          onBlur={onBlur}
          disabled={disabled}
          placeholder={placeholder}
          required={isRequired}
          min={min}
          max={max}
          step={getStep()}
          inputMode={inputMode ?? (type === "number" ? "decimal" : undefined)}
          className={cn(
            "w-full rounded-xl border border-surface-border-strong bg-surface-raised px-4 py-3 text-sm min-h-full text-text-primary placeholder:text-text-tertiary transition-colors",
            "focus:border-primary focus:outline-none",
            icon ? "pl-11" : "",
            isPassword && "pr-16",
            showClearButton && value ? "pr-10" : "",
            error ? "border-error/60 focus:border-error" : "",
            disabled ? "cursor-not-allowed opacity-60" : "",
            className
          )}
        />
        {isPassword && (
          <button
            type="button"
            onClick={() => setRevealed((current) => !current)}
            aria-pressed={revealed}
            className="absolute right-4 top-1/2 -translate-y-1/2 rounded-md text-xs text-text-secondary hover:text-text-primary"
          >
            {revealed ? "Hide" : "Show"}
          </button>
        )}
        {showClearButton && value && onClear && (
          <button
            type="button"
            onClick={onClear}
            className="absolute right-3 top-1/2 -translate-y-1/2 flex h-8 w-8 items-center justify-center rounded-full text-text-secondary hover:text-text-primary"
            title="Clear"
          >
            <X className="h-5 w-5" />
          </button>
        )}
      </div>
      {error && <p className="mt-1 px-1 text-xs text-error-soft">{error}</p>}
    </div>
  );
};
