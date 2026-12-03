import { Edit, useForm } from "@refinedev/antd";
import type { BaseRecord } from "@refinedev/core";
import { AutoComplete, Button, Card, Col, Form, Input, InputNumber, Row, Select, Space, Statistic, Switch, Typography, message } from "antd";
import { useContext, useEffect, useState } from "react";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { PriceHistory } from "../../components/price-history";
import { ProductImages } from "../../components/product-images";
import { getAttributeSuggestions, getCategoryAttributes, getProductStock, setProductStock } from "../../providers/catalog";
import { request } from "../../providers/http";
import {
  AttributeTypes,
  ProductStatusOptions,
  type ICategory,
  type ICategoryAttribute,
  type IProduct,
  type IStock,
} from "../../types/catalog";

const { Text } = Typography;

export const ProductEdit = () => {
  const { storeId } = useContext(StoreScopeContext);
  const { formProps, saveButtonProps, onFinish, query, id } = useForm<IProduct>({
    meta: { storeId, dataProviderName: "catalog" },
  });
  const record = query?.data?.data;

  const [category, setCategory] = useState<ICategory | null>(null);
  const [categoryAttributes, setCategoryAttributes] = useState<ICategoryAttribute[]>([]);
  const [suggestions, setSuggestions] = useState<Record<string, string[]>>({});
  const [stock, setStock] = useState<IStock | null>(null);
  const [stockInput, setStockInput] = useState(0);
  const [savingStock, setSavingStock] = useState(false);

  useEffect(() => {
    if (!record || storeId == null) return;

    formProps.form?.setFieldsValue({
      price: record.priceMinor / 100,
      attributeValues: record.attributes,
    });

    request<{ data: ICategory[] }>("catalog/admin/categories", { query: { storeId } }).then((res) => {
      const flat = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flat(node.children ?? [])]);
      setCategory(flat(res.data).find((candidate) => candidate.id === record.categoryId) ?? null);
    });

    getCategoryAttributes(storeId, record.categoryId).then(({ data }) => setCategoryAttributes(data));
    getAttributeSuggestions(storeId, record.categoryId)
      .then(setSuggestions)
      .catch(() => setSuggestions({}));
    getProductStock(storeId, record.id).then(({ data }) => {
      setStock(data);
      setStockInput(data.quantity);
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [record?.id, storeId]);

  useEffect(() => {
    if (!record) return;

    formProps.form?.setFieldsValue({ attributeValues: record.attributes });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [record?.id, record?.attributes, categoryAttributes]);

  const attributeFields: ICategoryAttribute[] = [
    ...categoryAttributes,
    ...Object.entries(record?.attributes ?? {})
      .filter(([code]) => !categoryAttributes.some((attribute) => attribute.code === code))
      .map(([code, value], index) => ({
        attributeId: -(index + 1),
        code,
        name: code,
        type: typeof value === "number" ? AttributeTypes.Number : typeof value === "boolean" ? AttributeTypes.Bool : AttributeTypes.String,
        options: [],
        isRequired: false,
        position: categoryAttributes.length + index,
      })),
  ];

  const handleFinish = (values: Record<string, unknown>) => {
    const { price, ...rest } = values;

    return onFinish({
      ...rest,
      priceMinor: Math.round(Number(price ?? 0) * 100),
    } as BaseRecord);
  };

  const saveStock = async (quantity: number) => {
    if (storeId == null || id == null) return;

    setSavingStock(true);

    try {
      const { data } = await setProductStock(storeId, id, quantity);
      setStock(data);
      setStockInput(data.quantity);
      message.success("Stock updated");
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to update stock");
    } finally {
      setSavingStock(false);
    }
  };

  return (
    <Edit saveButtonProps={saveButtonProps}>
      <Row gutter={[24, 24]} align="top">
        <Col xs={24} xl={16}>
          <Space direction="vertical" size="large" style={{ width: "100%" }}>
            <Form {...formProps} layout="vertical" onFinish={handleFinish}>
              <Space direction="vertical" size="large" style={{ width: "100%" }}>
                <Card title="General">
                  <Row gutter={16}>
                    <Col xs={24} md={12}>
                      <Form.Item label="Category">
                        <Input value={category?.name ?? record?.categoryId} disabled />
                      </Form.Item>
                    </Col>
                    <Col xs={24} md={12}>
                      <Form.Item label="SKU">
                        <Input value={record?.sku} disabled />
                      </Form.Item>
                    </Col>
                    <Col span={24}>
                      <Form.Item label="Name" name="name" rules={[{ required: true }]}>
                        <Input />
                      </Form.Item>
                    </Col>
                    <Col span={24}>
                      <Form.Item label="Description" name="description">
                        <Input.TextArea rows={4} />
                      </Form.Item>
                    </Col>
                    <Col xs={24} md={12}>
                      <Form.Item label={`Price (${record?.currency ?? ""})`} name="price" rules={[{ required: true }]} style={{ marginBottom: 0 }}>
                        <InputNumber min={0} step={0.01} style={{ width: "100%" }} />
                      </Form.Item>
                    </Col>
                    <Col xs={24} md={12}>
                      <Form.Item label="Status" name="status" rules={[{ required: true }]} style={{ marginBottom: 0 }}>
                        <Select options={ProductStatusOptions} />
                      </Form.Item>
                    </Col>
                  </Row>
                </Card>

                <Card title="Attributes">
                  {attributeFields.length === 0 ? (
                    <Text type="secondary">This product has no attributes and its category has none assigned.</Text>
                  ) : (
                    <Row gutter={16}>
                      {attributeFields.map((attribute) => (
                        <Col key={attribute.attributeId} xs={24} md={12}>
                          <Form.Item
                            label={attribute.name}
                            name={["attributeValues", attribute.code]}
                            rules={attribute.isRequired ? [{ required: true }] : []}
                            valuePropName={attribute.type === AttributeTypes.Bool ? "checked" : "value"}
                          >
                            {attribute.type === AttributeTypes.Enum ? (
                              <Select options={attribute.options.map((option) => ({ label: option.value, value: option.value }))} />
                            ) : attribute.type === AttributeTypes.Number ? (
                              <InputNumber style={{ width: "100%" }} />
                            ) : attribute.type === AttributeTypes.Bool ? (
                              <Switch />
                            ) : (
                              <AutoComplete
                                allowClear
                                options={(suggestions[attribute.code] ?? []).map((value) => ({ value }))}
                                filterOption={(input, option) => String(option?.value ?? "").toLowerCase().includes(input.toLowerCase())}
                              />
                            )}
                          </Form.Item>
                        </Col>
                      ))}
                    </Row>
                  )}
                </Card>
              </Space>
            </Form>

            {storeId != null && id != null && record && (
              <Card>
                <PriceHistory
                  storeId={storeId}
                  productId={id}
                  currency={record.currency}
                  currentPriceMinor={record.priceMinor}
                  onPriceChanged={(priceMinor) => {
                    formProps.form?.setFieldsValue({ price: priceMinor / 100 });
                    query?.refetch();
                  }}
                />
              </Card>
            )}
          </Space>
        </Col>

        <Col xs={24} xl={8}>
          <Space direction="vertical" size="large" style={{ width: "100%" }}>
            <Card title="Stock">
              {stock ? (
                <Space direction="vertical" size="middle" style={{ width: "100%" }}>
                  <Space.Compact style={{ width: "100%" }}>
                    <InputNumber
                      min={0}
                      value={stockInput}
                      onChange={(value) => setStockInput(value ?? 0)}
                      onPressEnter={() => saveStock(stockInput)}
                      disabled={savingStock}
                      style={{ width: "100%" }}
                    />
                    <Button type="primary" loading={savingStock} onClick={() => saveStock(stockInput)}>
                      Save
                    </Button>
                  </Space.Compact>
                  <Space size="large">
                    <Statistic title="Reserved" value={stock.reserved} valueStyle={{ fontSize: 20 }} />
                    <Statistic title="Available" value={stock.available} valueStyle={{ fontSize: 20 }} />
                  </Space>
                </Space>
              ) : (
                <Text type="secondary">Loading stock…</Text>
              )}
            </Card>

            {storeId != null && id != null && (
              <Card title="Images">
                <ProductImages storeId={storeId} productId={id} />
              </Card>
            )}
          </Space>
        </Col>
      </Row>
    </Edit>
  );
};
