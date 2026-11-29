import { cn } from "@/utils/cn";
import { ChevronDown } from 'lucide-react';
import { useState } from "react";

type Option = {
  value: string | number;
  label: string;
};

type Props = {
  placeholder: string;
  name: string;
  options: Option[];
  value?: string | number;
  onChange: (value: string | number) => void;
  className?: string;
  error?: string;
  isRequired?: boolean;
};

export const Select = ({
  placeholder,
  name,
  options,
  value,
  onChange,
  className = '',
  error,
  isRequired = false,
}: Props) => {
  const [focused, setFocused] = useState(false);
  return (
    <div className="flex w-full flex-col relative">
      <div className="relative group">
        <select
          name={name}
          value={value ?? ''}
          onChange={e => {
            onChange(e.target.value);
            e.target.blur();
          }}
          required={isRequired}
          className={cn("w-full px-4 py-2.5 text-text-primary rounded-lg bg-surface-raised border border-surface-border appearance-none focus:outline-none focus:ring-2 focus:ring-primary/40", className)}
          onFocus={() => setFocused(true)}
          onBlur={() => setFocused(false)}
        >
          <option value="" className="bg-surface-raised text-text-secondary">{placeholder}</option>
          {options.map((option) => (
            <option key={option.value} value={option.value} className="bg-surface-raised text-text-primary">
              {option.label}
            </option>
          ))}
        </select>
        <div className="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none">
          <ChevronDown className={cn("w-5 h-5 text-text-secondary transition-transform duration-200", focused && "rotate-180")} />
        </div>
      </div>
      {error && (
        <p className="text-error text-xs mt-1.5 px-1 flex items-center gap-1">
          <span className="w-1 h-1 rounded-full bg-error"></span>
          {error}
        </p>
      )}
    </div>
  );
};
