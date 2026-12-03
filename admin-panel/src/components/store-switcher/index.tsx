import { ShopOutlined } from "@ant-design/icons";
import { Select } from "antd";
import { useContext } from "react";
import { StoreScopeContext } from "../../contexts/store-scope/context";

export const StoreSwitcher = () => {
  const { storeId, setStoreId, stores, isLoading } = useContext(StoreScopeContext);

  return (
    <Select
      aria-label="Store"
      value={storeId ?? undefined}
      loading={isLoading}
      placeholder="Select a store"
      prefix={<ShopOutlined />}
      style={{ width: 240 }}
      options={stores.map((store) => ({ label: store.name, value: store.id }))}
      onChange={setStoreId}
    />
  );
};
