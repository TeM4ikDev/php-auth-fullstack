import { Create, useForm } from "@refinedev/antd";
import type { BaseRecord } from "@refinedev/core";
import { Col, Form, Input, InputNumber, Row, Select, Space, Switch } from "antd";
import { FormCard } from "../../components/form-card";
import { useContext, useEffect, useState } from "react";
import { StoreScopeContext } from "../../contexts/store-scope/context";
import { getCategoryAttributes } from "../../providers/catalog";
import { request } from "../../providers/http";
import { AttributeTypes, type ICategory, type ICategoryAttribute } from "../../types/catalog";

const flatten = (nodes: ICategory[]): ICategory[] => nodes.flatMap((node) => [node, ...flatten(node.children ?? [])]);

export const ProductCreate = () => {
  const { storeId, stores } = useContext(StoreScopeContext);
  const store = stores.find((candidate) => candidate.id === storeId);

  const { formProps, saveButtonProps, onFinish } = useForm({ meta: { storeId, dataProviderName: "catalog" } });

  const [categories, setCategories] = useState<ICategory[]>([]);
  const [categoryAttributes, setCategoryAttributes] = useState<ICategoryAttribute[]>([]);

  useEffect(() => {
    if (storeId == null) return;

    request<{ data: ICategory[] }>("catalog/admin/categories", { query: { storeId } }).then((res) =>
      setCategories(flatten(res.data)),
    );
  }, [storeId]);

  const onCategoryChange = async (categoryId: number) => {
    if (storeId == null) return;

    const { data } = await getCategoryAttributes(storeId, categoryId);
    setCategoryAttributes(data);
    formProps.form?.setFieldsValue({ attributeValues: {} });
  };

  const handleFinish = (values: Record<string, unknown>) => {
    const { price, ...rest } = values;

    return onFinish({
      ...rest,
      priceMinor: Math.round(Number(price ?? 0) * 100),
      currency: store?.currency,
    } as BaseRecord);
  };

  return (
    <Create saveButtonProps={saveButtonProps}>
      <Form {...formProps} layout="vertical" onFinish={handleFinish}>
        <Space direction="vertical" size="large" style={{ width: "100%" }}>
          <FormCard title="General">
            <Row gutter={16}>
              <Col span={24}>
        <Form.Item label="Category" name="categoryId" rules={[{ required: true }]}>
          <Select options={categories.map((category) => ({ label: category.name, value: category.id }))} onChange={onCategoryChange} />
        </Form.Item>
              </Col>
              <Col xs={24} md={12}>
        <Form.Item label="SKU" name="sku" rules={[{ required: true }]}>
          <Input />
        </Form.Item>
              </Col>
              <Col xs={24} md={12}>
        <Form.Item
          label="Slug"
          name="slug"
          rules={[{ required: true, pattern: /^[a-z0-9-]+$/, message: "Lowercase letters, digits and dashes only" }]}
        >
          <Input />
        </Form.Item>
              </Col>
              <Col span={24}>
        <Form.Item label="Name" name="name" rules={[{ required: true }]}>
          <Input />
        </Form.Item>
        <Form.Item label="Description" name="description">
          <Input.TextArea rows={3} />
        </Form.Item>
              </Col>
              <Col xs={24} md={12}>
        <Form.Item label={`Price (${store?.currency ?? ""})`} name="price" rules={[{ required: true }]}>
          <InputNumber min={0} step={0.01} style={{ width: "100%" }} />
        </Form.Item>
              </Col>
            </Row>
          </FormCard>

          {categoryAttributes.length > 0 && (
            <FormCard title="Attributes">
              <Row gutter={16}>
        {categoryAttributes.map((attribute) => (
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
              <Input />
            )}
          </Form.Item>
          </Col>
        ))}
              </Row>
            </FormCard>
          )}
        </Space>
      </Form>
    </Create>
  );
};
