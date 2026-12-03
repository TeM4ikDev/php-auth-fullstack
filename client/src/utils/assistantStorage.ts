import type { IAssistantChat } from "@/types/assistant";

const CHAT_KEY = "assistantChat";

export function readAssistantChat(): IAssistantChat | null {
    try {
        const stored = sessionStorage.getItem(CHAT_KEY);
        return stored ? (JSON.parse(stored) as IAssistantChat) : null;
    } catch (error) {
        console.warn("The saved chat could not be read", error);
        return null;
    }
}

export function writeAssistantChat(chat: IAssistantChat | null): void {
    try {
        if (chat) {
            sessionStorage.setItem(CHAT_KEY, JSON.stringify(chat));
        } else {
            sessionStorage.removeItem(CHAT_KEY);
        }
    } catch (error) {
        console.warn("Session storage is unavailable", error);
    }
}
