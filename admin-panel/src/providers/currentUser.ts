import { HttpError, request } from "./http";
import type { IUser } from "../types";

const CACHE_MS = 60_000;

let cached: { user: Promise<IUser>; at: number } | null = null;
let lastKnown: IUser | null = null;

export const isSessionError = (error: unknown): boolean =>
  error instanceof HttpError && (error.statusCode === 401 || error.statusCode === 403);

export const forgetCurrentUser = () => {
  cached = null;
  lastKnown = null;
};

export const rememberCurrentUser = (user: IUser) => {
  lastKnown = user;
  cached = { user: Promise.resolve(user), at: Date.now() };
};

const fetchCurrentUser = async (): Promise<IUser> => {
  try {
    lastKnown = await request<IUser>("users/me");

    return lastKnown;
  } catch (error) {
    if (isSessionError(error) || !lastKnown) {
      cached = null;
      throw error;
    }

    return lastKnown;
  }
};

export const getCurrentUser = (): Promise<IUser> => {
  if (!cached || Date.now() - cached.at > CACHE_MS) {
    cached = { user: fetchCurrentUser(), at: Date.now() };
  }

  return cached.user;
};
