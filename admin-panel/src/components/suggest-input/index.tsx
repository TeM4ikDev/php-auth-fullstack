import { DownOutlined } from "@ant-design/icons";
import { AutoComplete, type AutoCompleteProps } from "antd";
import { useState } from "react";

type Props = Omit<AutoCompleteProps, "options" | "filterOption" | "onSearch" | "onDropdownVisibleChange"> & {
  values: string[];
};

export const SuggestInput = ({ values, ...props }: Props) => {
  const [typed, setTyped] = useState("");
  const query = typed.trim().toLowerCase();
  const matches = query ? values.filter((value) => value.toLowerCase().includes(query)) : values;

  return (
    <AutoComplete
      {...props}
      allowClear
      suffixIcon={values.length > 0 ? <DownOutlined /> : null}
      options={matches.map((value) => ({ value }))}
      filterOption={false}
      onSearch={setTyped}
      onDropdownVisibleChange={(open) => {
        if (!open) setTyped("");
      }}
      placeholder="Choose or type a value"
    />
  );
};
