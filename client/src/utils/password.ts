export const MIN_PASSWORD_LENGTH = 8;

/** Пустое поле ошибкой не считается: пока человек не начал печатать, ругаться не на что */
export const getPasswordError = (password: string): string | undefined =>
    password && password.length < MIN_PASSWORD_LENGTH ? `At least ${MIN_PASSWORD_LENGTH} characters` : undefined;
