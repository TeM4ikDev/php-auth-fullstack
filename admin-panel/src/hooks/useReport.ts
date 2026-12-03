import { useEffect, useState } from "react";
import type { IReportRange } from "../types/analytics";

interface Loaded<T> {
  key: string;
  report: T | null;
  error: string | null;
}

export const useReport = <T>(load: (range: IReportRange) => Promise<T>, range: IReportRange) => {
  const [loaded, setLoaded] = useState<Loaded<T> | null>(null);
  const { from, to, interval } = range;
  const key = `${from}:${to}:${interval}`;

  useEffect(() => {
    let cancelled = false;

    load({ from, to, interval })
      .then((report) => {
        if (!cancelled) setLoaded({ key, report, error: null });
      })
      .catch((error: unknown) => {
        if (!cancelled) setLoaded({ key, report: null, error: error instanceof Error ? error.message : "Failed to load the report" });
      });

    return () => {
      cancelled = true;
    };
  }, [load, from, to, interval, key]);

  return {
    report: loaded?.report ?? null,
    error: loaded?.key === key ? loaded.error : null,
    isLoading: loaded?.key !== key,
  };
};
