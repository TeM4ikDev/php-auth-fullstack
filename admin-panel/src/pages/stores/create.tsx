import { Create, useForm } from "@refinedev/antd";
import { Form, Input } from "antd";
import { FormCard } from "../../components/form-card";

export const StoreCreate = () => {
  const { formProps, saveButtonProps } = useForm({ meta: { dataProviderName: "catalog" } });

  return (
    <Create saveButtonProps={saveButtonProps}>
      <FormCard title="Store details">
        <Form {...formProps} layout="vertical">
          <Form.Item label="Name" name="name" rules={[{ required: true }]}>
            <Input />
          </Form.Item>
          <Form.Item
            label="Slug"
            name="slug"
            rules={[{ required: true, pattern: /^[a-z0-9-]+$/, message: "Lowercase letters, digits and dashes only" }]}
          >
            <Input />
          </Form.Item>
          <Form.Item
            label="Currency"
            name="currency"
            rules={[{ required: true, pattern: /^[A-Z]{3}$/, message: "3 uppercase letters, e.g. USD" }]}
          >
            <Input placeholder="USD" />
          </Form.Item>
        </Form>
      </FormCard>
    </Create>
  );
};
