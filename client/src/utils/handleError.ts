import type { IApiError } from "@/types/errors";
import { isAxiosError } from "axios";

export function getErrorMessage(e: unknown, fallback = "Something went wrong"): string {
    if (isAxiosError<IApiError>(e)) {
        const data = e.response?.data;
        const fieldMessages = Object.values(data?.errors ?? {}).flat();
        if (fieldMessages.length > 0) return fieldMessages.join(" ");
        if (data?.error) return data.error;
        if (data?.message) return data.message;
        if (!e.response) return "Server is unavailable";
        return `Request failed with status ${e.response.status}`;
    }

    if (e instanceof Error && e.message) return e.message;

    return fallback;
}
