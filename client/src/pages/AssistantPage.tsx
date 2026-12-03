import { AssistantComposer } from "@/components/assistant/AssistantComposer";
import { AssistantMessage } from "@/components/assistant/AssistantMessage";
import { AssistantWelcome } from "@/components/assistant/AssistantWelcome";
import { FollowUps } from "@/components/assistant/FollowUps";
import { TypingIndicator } from "@/components/assistant/TypingIndicator";
import { PageContainer } from "@/components/layout/PageContainer";
import { Button } from "@/components/ui/Button";
import { useAssistant } from "@/hooks/useAssistant";
import { MotionConfig } from "framer-motion";
import { RotateCcw } from "lucide-react";
import { observer } from "mobx-react-lite";
import { useEffect, useRef } from "react";

const MAX_LENGTH = 500;

export const AssistantPage = observer(() => {
    const { assistant, storeId } = useAssistant();
    const { messages, isSending, draft } = assistant;
    const isReady = storeId !== null;
    const last = messages.at(-1);
    const lastFollowUps = last?.role === "assistant" ? (last.followUps ?? []) : [];
    const bottomRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (messages.length > 0) bottomRef.current?.scrollIntoView({ behavior: "smooth", block: "end" });
    }, [messages.length, isSending]);

    const ask = (text: string) => {
        const question = text.trim().slice(0, MAX_LENGTH);

        if (!question || isSending || storeId === null) return;

        void assistant.send(question, storeId);
    };

    return (
        <MotionConfig reducedMotion="user">
            <PageContainer itemsStart className="mx-auto max-w-3xl !pb-0">
                {messages.length === 0 ? (
                    <AssistantWelcome onPick={ask} disabled={!isReady || isSending} />
                ) : (
                    <>
                        <div className="flex items-center justify-between gap-3 border-b border-surface-border pb-3">
                            <h1 className="text-xl font-black md:text-2xl">Shopping assistant</h1>
                            <Button text="New chat" color="ghost" widthMin icon={<RotateCcw className="h-4 w-4" />} onClick={assistant.reset} />
                        </div>
                        <ol aria-live="polite" className="flex flex-col gap-5 pt-2">
                            {messages.map((message) => (
                                <AssistantMessage key={message.id} message={message} />
                            ))}
                            {isSending ? (
                                <TypingIndicator />
                            ) : (
                                lastFollowUps.length > 0 && <FollowUps key={messages.length} items={lastFollowUps} disabled={!isReady} onPick={ask} />
                            )}
                        </ol>
                    </>
                )}

                <div ref={bottomRef} />

                <AssistantComposer
                    value={draft}
                    maxLength={MAX_LENGTH}
                    isSending={isSending}
                    isReady={isReady}
                    onChange={assistant.setDraft}
                    onSubmit={() => ask(draft)}
                />
            </PageContainer>
        </MotionConfig>
    );
});
