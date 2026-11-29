import { Edit, useForm } from "@refinedev/antd";
import type { BaseRecord } from "@refinedev/core";
import { Button, Form, Input, InputNumber, Select, Space, Switch, Typography, message } from "antd";
import { useContext, useEffect, useState } from "react";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { ProductImages } from "../../components/product-images";
import { getCategoryAttributes, getProductStock, setProductStock } from "../../providers/catalog";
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
    getProductStock(storeId, record.id).then(({ data }) => {
      setStock(data);
      setStockInput(data.quantity);
    });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [record?.id, storeId]);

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
      <Form {...formProps} layout="vertical" onFinish={handleFinish}>
        <Form.Item label="Category">
          <Input value={category?.name ?? record?.categoryId} disabled />
        </Form.Item>
        <Form.Item label="SKU">
          <Input value={record?.sku} disabled />
        </Form.Item>
        <Form.Item label="Name" name="name" rules={[{ required: true }]}>
          <Input />
        </Form.Item>
        <Form.Item label="Description" name="description">
          <Input.TextArea rows={3} />
        </Form.Item>
        <Form.Item label={`Price (${record?.currency ?? ""})`} name="price" rules={[{ required: true }]}>
          <InputNumber min={0} step={0.01} style={{ width: "100%" }} />
        </Form.Item>
        <Form.Item label="Status" name="status" rules={[{ required: true }]}>
          <Select options={ProductStatusOptions} />
        </Form.Item>

        {categoryAttributes.map((attribute) => (
          <Form.Item
            key={attribute.attributeId}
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
              <Input />
            )}
          </Form.Item>
        ))}
      </Form>

      <Space direction="vertical" style={{ marginTop: 32, width: "100%" }}>
        <Text strong>Stock</Text>
        {stock && (
          <Space>
            <InputNumber
              min={0}
              value={stockInput}
              onChange={(value) => setStockInput(value ?? 0)}
              onPressEnter={() => saveStock(stockInput)}
              disabled={savingStock}
            />
            <Button loading={savingStock} onClick={() => saveStock(stockInput)}>
              Save
            </Button>
            <Text type="secondary">
              Reserved: {stock.reserved} · Available: {stock.available}
            </Text>
          </Space>
        )}
      </Space>

      {storeId != null && id != null && <ProductImages storeId={storeId} productId={id} />}
    </Edit>
  );
};
