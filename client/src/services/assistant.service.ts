import type { IAssistantQuestion, IAssistantReply } from "@/types/assistant";
import { apiConfig } from "@/types/pagesConfig";

class AssistantService {
    private instance = apiConfig.assistant.baseInstance;

    async ask(question: IAssistantQuestion): Promise<IAssistantReply> {
        const { data } = await this.instance.post<{ data: IAssistantReply }>(apiConfig.assistant.chat, question);
        return data.data;
    }

    async check(conversationId: string): Promise<void> {
        await this.instance.get(`${apiConfig.assistant.conversations}/${conversationId}`);
    }

    async end(conversationId: string): Promise<void> {
        await this.instance.delete(`${apiConfig.assistant.conversations}/${conversationId}`);
    }
}

export const assistantService = new AssistantService();
