import type { IOrderReport, IProductReport, IReportRange, ISearchReport, IUserReport } from "../types/analytics";
import { request } from "./http";

const read = async <T>(report: string, range: IReportRange): Promise<T> => {
  const { data } = await request<{ data: T }>(`analytics/${report}`, {
    query: { from: range.from, to: range.to, interval: range.interval },
  });

  return data;
};

export const getUserReport = (range: IReportRange) => read<IUserReport>("users", range);

export const getOrderReport = (range: IReportRange) => read<IOrderReport>("orders", range);

export const getSearchReport = (range: IReportRange) => read<ISearchReport>("search", range);

export const getProductReport = (range: IReportRange) => read<IProductReport>("products", range);
