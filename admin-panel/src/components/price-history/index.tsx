import { CheckOutlined, CloseOutlined, DeleteOutlined, EditOutlined } from "@ant-design/icons";
import { App as AntdApp, Alert, Button, InputNumber, Popconfirm, Segmented, Space, Spin, Table, Tag, Tooltip, Typography } from "antd";
import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { deleteProductPricePoint, editProductPricePoint, getProductPriceHistory, setProductPrice } from "../../providers/catalog";
import type { IPriceHistory, IPricePoint } from "../../types/catalog";
import { PriceChart, type ChartPoint } from "./price-chart";

const { Text, Title } = Typography;

const PERIODS = [
  { label: "1M", value: 30 },
  { label: "3M", value: 90 },
  { label: "1Y", value: 365 },
];

const DEFAULT_DAYS = 90;
const DAY_MS = 86_400_000;

interface Props {
  storeId: number;
  productId: number | string;
  currency: string;
  currentPriceMinor: number;
  onPriceChanged: (priceMinor: number) => void;
}

interface ChangeRow extends IPricePoint {
  deltaPercent: number | null;
}

const priceAt = (history: IPriceHistory, ms: number): number => {
  let price = history.points[0].priceMinor;

  for (const point of history.points) {
    if (Date.parse(point.recordedAt) > ms) break;
    price = point.priceMinor;
  }

  return price;
};

const sampleDaily = (history: IPriceHistory): ChartPoint[] => {
  const from = Date.parse(history.from);
  const to = Date.parse(history.to);
  const samples: ChartPoint[] = [];

  for (let t = from; t < to; t += DAY_MS) {
    samples.push({ t, v: priceAt(history, t) / 100 });
  }

  samples.push({ t: to, v: priceAt(history, to) / 100 });

  return samples;
};

const toRows = (points: IPricePoint[]): ChangeRow[] =>
  points
    .map((point, index) => ({
      ...point,
      deltaPercent: index === 0 || points[index - 1].priceMinor === 0 ? null : ((point.priceMinor - points[index - 1].priceMinor) / points[index - 1].priceMinor) * 100,
    }))
    .reverse();

const formatDate = (ms: number) => new Date(ms).toLocaleDateString("en-US", { year: "numeric", month: "short", day: "numeric" });

const formatShortDate = (ms: number) => new Date(ms).toLocaleDateString("en-US", { month: "short", day: "numeric" });

export const PriceHistory = ({ storeId, productId, currency, currentPriceMinor, onPriceChanged }: Props) => {
  const { message } = AntdApp.useApp();
  const [days, setDays] = useState(DEFAULT_DAYS);
  const [history, setHistory] = useState<IPriceHistory | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [hoverMs, setHoverMs] = useState<number | null>(null);
  const [priceInput, setPriceInput] = useState(currentPriceMinor / 100);
  const [saving, setSaving] = useState(false);
  const [editing, setEditing] = useState<{ id: number; value: number } | null>(null);
  const [savingPoint, setSavingPoint] = useState(false);
  const requestId = useRef(0);

  const load = useCallback(async () => {
    const current = ++requestId.current;

    try {
      const { data } = await getProductPriceHistory(storeId, productId, days);

      if (current === requestId.current) {
        setHistory(data);
        setLoadError(null);
      }
    } catch (error) {
      if (current === requestId.current) {
        setLoadError(error instanceof Error ? error.message : "Failed to load the price history");
      }
    }
  }, [storeId, productId, days]);

  useEffect(() => {
    load();
  }, [load]);

  useEffect(() => {
    setPriceInput(currentPriceMinor / 100);
  }, [currentPriceMinor]);

  const formatMoney = useCallback(
    (value: number) => `${value.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${history?.currency ?? currency}`,
    [history?.currency, currency],
  );
  const points = useMemo(() => (history ? sampleDaily(history) : []), [history]);
  const rows = useMemo(() => (history ? toRows(history.points) : []), [history]);

  const shownMinor = history ? priceAt(history, hoverMs ?? Date.parse(history.to)) : currentPriceMinor;
  const first = history?.points[0].priceMinor ?? 0;
  const last = history?.points[history.points.length - 1].priceMinor ?? 0;
  const change = first === 0 ? 0 : ((last - first) / first) * 100;
  const newMinor = Math.round((priceInput ?? 0) * 100);

  const save = async () => {
    setSaving(true);

    try {
      await setProductPrice(storeId, productId, newMinor);
      message.success("Price updated");
      onPriceChanged(newMinor);
      await load();
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to update the price");
    } finally {
      setSaving(false);
    }
  };

  const savePoint = async () => {
    if (!editing) return;

    const priceMinor = Math.round(editing.value * 100);
    const isLatest = rows[0]?.id === editing.id;

    setSavingPoint(true);

    try {
      await editProductPricePoint(storeId, productId, editing.id, priceMinor);
      message.success(isLatest ? "Price updated" : "Price record corrected");

      if (isLatest) {
        onPriceChanged(priceMinor);
      }

      setEditing(null);
      await load();
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to update the price record");
    } finally {
      setSavingPoint(false);
    }
  };

  const removePoint = async (row: ChangeRow) => {
    if (row.id === null) return;

    const isLatest = rows[0]?.id === row.id;
    const previous = rows[1];

    try {
      await deleteProductPricePoint(storeId, productId, row.id);
      message.success(isLatest ? "Price record deleted, the current price went back to the previous one" : "Price record deleted");

      if (isLatest && previous) {
        onPriceChanged(previous.priceMinor);
      }

      await load();
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to delete the price record");
    }
  };

  return (
    <Space direction="vertical" size="middle" style={{ width: "100%" }}>
      <Space style={{ width: "100%", justifyContent: "space-between" }} wrap>
        <Title level={5} style={{ margin: 0 }}>
          Price history
        </Title>
        <Segmented
          options={PERIODS}
          value={days}
          onChange={(value) => {
            setHoverMs(null);
            setDays(Number(value));
          }}
        />
      </Space>

      {loadError && <Alert type="error" showIcon message={loadError} action={<Button size="small" onClick={load}>Retry</Button>} />}
      {!history && !loadError && <Spin />}

      {history && (
        <>
          <Space align="baseline" size="large" wrap>
            <Title level={3} style={{ margin: 0 }}>
              {formatMoney(shownMinor / 100)}
            </Title>
            <Text type="secondary">{hoverMs !== null ? formatDate(hoverMs) : "Now"}</Text>
            <Tag color={change < 0 ? "green" : change > 0 ? "red" : "default"}>
              {history.points.length === 1 ? "No change" : `${change > 0 ? "+" : "−"}${Math.abs(change).toFixed(1)}%`} over {days} days
            </Tag>
          </Space>

          <PriceChart points={points} formatValue={formatMoney} formatTick={formatShortDate} formatTime={formatDate} onHover={setHoverMs} />

          <Space wrap>
            <InputNumber
              min={0}
              step={0.01}
              value={priceInput}
              onChange={(value) => setPriceInput(value ?? 0)}
              onPressEnter={save}
              disabled={saving}
              addonAfter={history.currency}
              aria-label="New price"
            />
            <Button type="primary" loading={saving} disabled={newMinor === currentPriceMinor} onClick={save}>
              Set price
            </Button>
            <Text type="secondary">
              Customers see the new price at once. In the table, editing the newest row changes the current price; an older row only corrects the history.
            </Text>
          </Space>

          <Table<ChangeRow>
            size="small"
            rowKey="recordedAt"
            dataSource={rows}
            pagination={rows.length > 8 ? { pageSize: 8, size: "small" } : false}
          >
            <Table.Column<ChangeRow> title="Date" dataIndex="recordedAt" render={(value: string) => formatDate(Date.parse(value))} />
            <Table.Column<ChangeRow>
              title="Price"
              dataIndex="priceMinor"
              render={(value: number, row: ChangeRow) =>
                editing !== null && editing.id === row.id ? (
                  <Space size="small">
                    <InputNumber
                      autoFocus
                      min={0}
                      step={0.01}
                      size="small"
                      value={editing.value}
                      onChange={(next) => setEditing({ id: editing.id, value: next ?? 0 })}
                      onPressEnter={savePoint}
                      disabled={savingPoint}
                      addonAfter={history.currency}
                      aria-label="Price of this record"
                    />
                    <Button size="small" type="primary" icon={<CheckOutlined />} loading={savingPoint} onClick={savePoint} aria-label="Save" />
                    <Button size="small" icon={<CloseOutlined />} disabled={savingPoint} onClick={() => setEditing(null)} aria-label="Cancel" />
                  </Space>
                ) : (
                  <Space size="small">
                    {formatMoney(value / 100)}
                    {row.id !== null && (
                      <>
                        <Tooltip title={row.id === rows[0]?.id ? "Change the current price" : "Correct this record"}>
                          <Button size="small" type="text" icon={<EditOutlined />} onClick={() => setEditing({ id: row.id as number, value: value / 100 })} aria-label="Edit price" />
                        </Tooltip>
                        <Popconfirm
                          title="Delete this price record?"
                          description={row.id === rows[0]?.id ? "It is the newest one: the current price will go back to the previous record." : "Only the history changes."}
                          okText="Delete"
                          okButtonProps={{ danger: true }}
                          onConfirm={() => removePoint(row)}
                        >
                          <Button size="small" type="text" danger icon={<DeleteOutlined />} aria-label="Delete price record" />
                        </Popconfirm>
                      </>
                    )}
                  </Space>
                )
              }
            />
            <Table.Column<ChangeRow>
              title="Change"
              dataIndex="deltaPercent"
              render={(value: number | null) =>
                value === null ? <Text type="secondary">Start of period</Text> : <Text type={value < 0 ? "success" : "danger"}>{`${value > 0 ? "+" : "−"}${Math.abs(value).toFixed(1)}%`}</Text>
              }
            />
          </Table>
        </>
      )}
    </Space>
  );
};
