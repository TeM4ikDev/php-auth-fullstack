import { assistantService } from "@/services/assistant.service";
import type { IAssistantMessage } from "@/types/assistant";
import { pickFollowUps } from "@/utils/assistantFollowUps";
import { readAssistantChat, writeAssistantChat } from "@/utils/assistantStorage";
import { getErrorMessage } from "@/utils/handleError";
import { isAxiosError } from "axios";
import { makeAutoObservable, runInAction } from "mobx";
import { toast } from "react-toastify";

const NOT_FOUND = 404;

const isGone = (error: unknown) => isAxiosError(error) && error.response?.status === NOT_FOUND;

class AssistantStore {
    ownerId: number | null = null;
    conversationId: string | null = null;
    messages: IAssistantMessage[] = [];
    draft = "";
    isSending = false;
    private session = 0;

    constructor() {
        const saved = readAssistantChat();

        if (saved) {
            this.ownerId = saved.ownerId;
            this.conversationId = saved.conversationId;
            this.messages = saved.messages;
        }

        makeAutoObservable(this);
    }

    open = async (userId: number) => {
        if (this.ownerId !== userId) {
            this.clear();
            this.ownerId = userId;
            return;
        }

        const conversationId = this.conversationId;

        if (!conversationId || this.isSending) return;

        try {
            await assistantService.check(conversationId);
        } catch (error) {
            if (isGone(error) && this.conversationId === conversationId) {
                runInAction(() => this.restart([]));
            }
        }
    };

    setDraft = (draft: string) => {
        this.draft = draft;
    };

    send = async (text: string, storeId: number) => {
        if (this.isSending) return;

        const session = this.session;
        const question = this.message({ role: "user", text, products: [], degraded: false });
        this.isSending = true;
        this.draft = "";
        this.messages.push(question);
        this.save();

        try {
            const reply = await this.request(text, storeId, question);

            runInAction(() => {
                if (session !== this.session) return;

                this.conversationId = reply.conversationId;
                this.messages.push(this.message({
                        role: "assistant",
                        text: reply.answer,
                        products: reply.products,
                        degraded: reply.degraded,
                        followUps: pickFollowUps(reply.suggestions, reply.products),
                    }));
                this.save();
            });
        } catch (error) {
            toast.error(getErrorMessage(error, "The assistant did not answer"));
            runInAction(() => {
                if (session !== this.session) return;

                this.messages = this.messages.filter((message) => message.id !== question.id);
                this.draft = text;
                this.save();
            });
        } finally {
            runInAction(() => {
                if (session === this.session) this.isSending = false;
            });
        }
    };

    reset = () => {
        const ended = this.conversationId;
        this.restart([]);

        if (ended) {
            assistantService.end(ended).catch((error: unknown) => {
                if (!isGone(error)) toast.error(getErrorMessage(error, "Failed to end the chat"));
            });
        }
    };

    clear = () => {
        this.session += 1;
        this.ownerId = null;
        this.conversationId = null;
        this.messages = [];
        this.draft = "";
        this.isSending = false;
        writeAssistantChat(null);
    };

    private request = async (text: string, storeId: number, question: IAssistantMessage) => {
        const conversationId = this.conversationId;

        try {
            return await assistantService.ask({ message: text, storeId, conversationId: conversationId ?? undefined });
        } catch (error) {
            if (!conversationId || !isGone(error)) throw error;

            runInAction(() => {
                this.conversationId = null;
                this.messages = [question];
            });

            return assistantService.ask({ message: text, storeId });
        }
    };

    private restart(messages: IAssistantMessage[]) {
        this.session += 1;
        this.conversationId = null;
        this.messages = messages;
        this.isSending = false;
        this.save();
    }

    private message(content: Omit<IAssistantMessage, "id">): IAssistantMessage {
        return { ...content, id: (this.messages.at(-1)?.id ?? 0) + 1 };
    }

    private save() {
        if (this.ownerId === null) return;

        writeAssistantChat({ ownerId: this.ownerId, conversationId: this.conversationId, messages: this.messages });
    }
}

export default new AssistantStore();
