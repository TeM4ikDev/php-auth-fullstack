export interface IApiError {
    error?: string;
    message?: string;
    errors?: Record<string, string[] | string>;
}
