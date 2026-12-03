import { ShelfTag } from "@/components/assistant/ShelfTag";
import { LogoMark } from "@/components/layout/LogoMark";

const SUGGESTIONS = [
    { text: "A sofa for the living room", hint: "Furniture" },
    { text: "A pink handbag", hint: "By colour" },
    { text: "A phone under $300", hint: "By budget" },
    { text: "Draw the iPhone 5s price chart for this year", hint: "Price history" },
];

export const AssistantWelcome = ({ onPick, disabled }: { onPick: (text: string) => void; disabled: boolean }) => (
    <div className="flex flex-1 flex-col justify-center gap-12 py-8">
        <div className="flex flex-col items-start gap-5">
            <span className="flex items-center gap-3 text-sm text-text-secondary">
                <LogoMark className="h-9 w-9" />
                Nordshelf shop assistant
            </span>
            <h1 className="max-w-[16ch] text-4xl leading-[1.05] font-black tracking-tight text-balance md:text-6xl">Tell us what you are after</h1>
            <p className="max-w-lg text-base leading-7 font-normal text-text-secondary">
                We know every item on our shelves. Describe it your way, in any language, and we will bring a few from stock with
                how their prices moved.
            </p>
        </div>

        <div className="flex flex-col gap-3">
            <p className="text-sm text-text-secondary">Or take a note off the shelf</p>
            <div>
                <ul className="grid gap-x-5 gap-y-4 px-2 pb-1 sm:grid-cols-2">
                    {SUGGESTIONS.map((suggestion, index) => (
                        <ShelfTag key={suggestion.text} {...suggestion} index={index} disabled={disabled} onPick={onPick} />
                    ))}
                </ul>
                <div aria-hidden className="h-2.5 rounded-sm border-t border-white/25 bg-surface-border-strong" />
            </div>
        </div>
    </div>
);
