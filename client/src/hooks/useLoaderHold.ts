import { useEffect, useState } from "react";

export const LOADER_MIN_MS = 1100;

export const useLoaderHold = (isLoading: boolean, minMs: number = LOADER_MIN_MS): boolean => {
    const [startedLoading] = useState(isLoading);
    const [isMinReached, setIsMinReached] = useState(false);

    useEffect(() => {
        if (!startedLoading) return;

        const timer = setTimeout(() => setIsMinReached(true), minMs);

        return () => clearTimeout(timer);
    }, [startedLoading, minMs]);

    return isLoading || (startedLoading && !isMinReached);
};
