export type ReportInterval = "day" | "week" | "month";

export interface IReportRange {
  from: string;
  to: string;
  interval: ReportInterval;
}

export interface IUserReport extends IReportRange {
  registrations: number;
  usersTotal: number;
  series: { period: string; registrations: number; usersTotal: number }[];
}

export interface IOrderFunnel {
  created: number;
  paid: number;
  completed: number;
  cancelled: number;
  paymentFailed: number;
}

export interface IOrderReport extends IReportRange {
  funnel: IOrderFunnel;
  conversion: {
    createdToPaid: number | null;
    paidToCompleted: number | null;
    createdToCompleted: number | null;
    createdToCancelled: number | null;
  };
  revenue: { currency: string; paidOrders: number; totalMinor: number; averageMinor: number }[];
  series: (IOrderFunnel & { period: string; revenue: { currency: string; totalMinor: number }[] })[];
}

export interface IQueryStat {
  query: string;
  searches: number;
  averageResults: number;
}

export interface ISearchReport extends IReportRange {
  searches: number;
  withoutResults: number;
  withoutResultsShare: number | null;
  series: { period: string; searches: number; withoutResults: number }[];
  topQueries: IQueryStat[];
  queriesWithoutResults: IQueryStat[];
}
