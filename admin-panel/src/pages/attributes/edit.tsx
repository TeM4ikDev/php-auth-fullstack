import { Edit, useForm } from "@refinedev/antd";
import { Form, Input } from "antd";
import { useContext } from "react";
import { StoreScopeContext } from "../../contexts/store-scope";

// code и type неизменяемы после создания — бэкенд (UpdateAttributeRequest) принимает только name.
export const AttributeEdit = () => {
  const { storeId } = useContext(StoreScopeContext);
  const { formProps, saveButtonProps, query } = useForm({ meta: { storeId, dataProviderName: "catalog" } });
  const record = query?.data?.data;

  return (
    <Edit saveButtonProps={saveButtonProps}>
      <Form {...formProps} layout="vertical">
        <Form.Item label="Code">
          <Input value={record?.code} disabled />
        </Form.Item>
        <Form.Item label="Type">
          <Input value={record?.type} disabled />
        </Form.Item>
        <Form.Item label="Name" name="name" rules={[{ required: true }]}>
          <Input />
        </Form.Item>
      </Form>
    </Edit>
  );
};
