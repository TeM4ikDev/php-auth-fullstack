import { Edit, useForm } from "@refinedev/antd";
import { Form, Input, Select } from "antd";
import { StoreStatusOptions } from "../../types/catalog";
import { FormCard } from "../../components/form-card";

export const StoreEdit = () => {
  const { formProps, saveButtonProps } = useForm({ meta: { dataProviderName: "catalog" } });

  return (
    <Edit saveButtonProps={saveButtonProps}>
      <FormCard title="Store details">
        <Form {...formProps} layout="vertical">
          <Form.Item label="Name" name="name" rules={[{ required: true }]}>
            <Input />
          </Form.Item>
          <Form.Item label="Status" name="status" rules={[{ required: true }]}>
            <Select options={StoreStatusOptions} />
          </Form.Item>
        </Form>
      </FormCard>
    </Edit>
  );
};
