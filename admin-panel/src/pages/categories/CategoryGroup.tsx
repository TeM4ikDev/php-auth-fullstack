import { DeleteOutlined, EditOutlined, PlusOutlined } from "@ant-design/icons";
import { Button, Card, Popconfirm, Tooltip, Typography } from "antd";
import { CategoryIcon } from "../../components/category-icon";
import type { ICategory } from "../../types/catalog";
import { sortByPosition } from "../../utils";

const { Text } = Typography;

const INDENT_PX = 28;

export interface CategoryActions {
  onAdd: (parentId: number) => void;
  onEdit: (id: number) => void;
  onRemove: (id: number) => void;
}

const RowActions = ({ node, onAdd, onEdit, onRemove }: CategoryActions & { node: ICategory }) => (
  <span className="category-actions">
    <Tooltip title="Add subcategory">
      <Button type="text" icon={<PlusOutlined />} aria-label={`Add a subcategory to ${node.name}`} onClick={() => onAdd(node.id)} />
    </Tooltip>
    <Tooltip title="Edit">
      <Button type="text" icon={<EditOutlined />} aria-label={`Edit ${node.name}`} onClick={() => onEdit(node.id)} />
    </Tooltip>
    <Popconfirm title="Delete this category?" okText="Delete" okButtonProps={{ danger: true }} onConfirm={() => onRemove(node.id)}>
      <Button type="text" danger icon={<DeleteOutlined />} aria-label={`Delete ${node.name}`} />
    </Popconfirm>
  </span>
);

const CategoryRow = ({ node, depth, ...actions }: CategoryActions & { node: ICategory; depth: number }) => (
  <>
    <li className="category-row" style={{ paddingLeft: 16 + depth * INDENT_PX }}>
      <span className="category-icon">
        <CategoryIcon slug={node.slug} />
      </span>
      <span className="category-name">
        <Text strong ellipsis>
          {node.name}
        </Text>
        <Text type="secondary" ellipsis className="category-slug">
          {node.slug}
        </Text>
      </span>
      <RowActions node={node} {...actions} />
    </li>
    {sortByPosition(node.children ?? []).map((child) => (
      <CategoryRow key={child.id} node={child} depth={depth + 1} {...actions} />
    ))}
  </>
);

export const CategoryGroup = ({ node, ...actions }: CategoryActions & { node: ICategory }) => {
  const children = sortByPosition(node.children ?? []);

  return (
    <Card className="category-card" styles={{ body: { padding: 0 } }}>
      <div className="category-head">
        <span className="category-icon category-icon-root">
          <CategoryIcon slug={node.slug} size={22} />
        </span>
        <span className="category-name">
          <Text strong ellipsis style={{ fontSize: 16 }}>
            {node.name}
          </Text>
          <Text type="secondary" ellipsis className="category-slug">
            {node.slug}, {children.length} {children.length === 1 ? "subcategory" : "subcategories"}
          </Text>
        </span>
        <RowActions node={node} {...actions} />
      </div>
      {children.length > 0 && (
        <ul className="category-list">
          {children.map((child) => (
            <CategoryRow key={child.id} node={child} depth={0} {...actions} />
          ))}
        </ul>
      )}
    </Card>
  );
};
