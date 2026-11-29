import { Select, Space, Typography } from "antd";
import { useContext } from "react";
import { StoreScopeContext } from "../../contexts/store-scope/context";

const { Text } = Typography;

export const StoreSwitcher = () => {
  const { storeId, setStoreId, stores, isLoading } = useContext(StoreScopeContext);

  return (
    <Space style={{ marginBottom: 16 }}>
      <Text strong>Store</Text>
      <Select
        value={storeId ?? undefined}
        loading={isLoading}
        placeholder="Select a store"
        style={{ width: 240 }}
        options={stores.map((store) => ({ label: store.name, value: store.id }))}
        onChange={setStoreId}
      />
    </Space>
  );
};
