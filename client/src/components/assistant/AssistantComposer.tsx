import { Button } from "@/components/ui/Button";
import { Input } from "@/components/ui/Input";
import { ArrowUp } from "lucide-react";
import type { FormEvent } from "react";

interface Props {
    value: string;
    maxLength: number;
    isSending: boolean;
    isReady: boolean;
    onChange: (value: string) => void;
    onSubmit: () => void;
}

export const AssistantComposer = ({ value, maxLength, isSending, isReady, onChange, onSubmit }: Props) => {
    const submit = (event: FormEvent) => {
        event.preventDefault();
        onSubmit();
    };

    return (
        <div className="sticky bottom-20 z-20 mt-auto bg-linear-to-t from-surface from-55% to-transparent pt-6 pb-1 md:bottom-0 md:pb-4">
            <form
                onSubmit={submit}
                className="relative rounded-full shadow-2xl transition-shadow duration-300 focus-within:shadow-[0_0_0_4px_rgb(59_130_246/0.18),0_20px_50px_rgb(0_0_0/0.45)]"
            >
                <Input
                    placeholder="A warm jacket under $80, a gift for a runner…"
                    value={value}
                    onChange={(event) => onChange(event.target.value.slice(0, maxLength))}
                    autoComplete="off"
                    className="!rounded-full !py-4 !pr-16 !pl-6"
                />
                <span className="absolute top-1/2 right-2 -translate-y-1/2">
                    <Button
                        formSubmit
                        ariaLabel="Send"
                        icon={<ArrowUp className="h-5 w-5" />}
                        loading={isSending}
                        disabled={!value.trim() || !isReady}
                        className="!h-11 !w-11 !rounded-full !p-0"
                    />
                </span>
            </form>
        </div>
    );
};
