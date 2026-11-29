export interface MonthValue {
    year: number;
    month: number;
}

export const formatMonth = (month: number, language: string): string =>
    new Intl.DateTimeFormat(language, { month: "long" }).format(new Date(2024, month, 1));
