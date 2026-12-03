import type { IPricePoint } from "@/types/catalog";

export interface IPriceTrend {
    days: number;
    startPriceMinor: number;
    currentPriceMinor: number;
    minPriceMinor: number;
    maxPriceMinor: number;
    changePercent: number | null;
    changes: number;
    lastChangedAt: string | null;
    until: string;
    points: IPricePoint[];
}

export interface IAssistantProduct {
    id: number;
    name: string;
    slug: string;
    url: string;
    priceMinor: number;
    currency: string;
    image: string | null;
    inStock: boolean;
    priceTrend: IPriceTrend | null;
}

export interface IAssistantReply {
    conversationId: string;
    storeId: number;
    answer: string;
    products: IAssistantProduct[];
    degraded: boolean;
    suggestions?: string[];
}

export interface IAssistantQuestion {
    message: string;
    storeId: number;
    conversationId?: string;
}

export interface IAssistantChat {
    ownerId: number;
    conversationId: string | null;
    messages: IAssistantMessage[];
}

export interface IAssistantMessage {
    id: number;
    role: "user" | "assistant";
    text: string;
    products: IAssistantProduct[];
    degraded: boolean;
    followUps?: string[];
}
