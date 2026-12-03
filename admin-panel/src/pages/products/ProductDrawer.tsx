import { DeleteButton, EditButton } from "@refinedev/antd";
import { Descriptions, Drawer, Image, Space, Tag, Typography } from "antd";
import { useEffect, useState } from "react";
import { useIsMobile } from "../../hooks/useIsMobile";
import { getProductStock } from "../../providers/catalog";
import type { IProduct, IStock } from "../../types/catalog";

const { Text, Paragraph } = Typography;

const IMAGE_SIZE = 96;

interface Props {
  product: IProduct | null;
  storeId: number;
  categoryName: string | number;
  statusColor: string;
  onClose: () => void;
}

const ProductStock = ({ storeId, productId }: { storeId: number; productId: number }) => {
  const [stock, setStock] = useState<IStock | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    let cancelled = false;

    getProductStock(storeId, productId)
      .then(({ data }) => {
        if (!cancelled) setStock(data);
      })
      .catch(() => {
        if (!cancelled) setFailed(true);
      });

    return () => {
      cancelled = true;
    };
  }, [storeId, productId]);

  if (failed) return <Text type="danger">Failed to load the stock</Text>;
  if (!stock) return <Text type="secondary">Loading…</Text>;

  return (
    <Text>
      {stock.quantity} in total, {stock.reserved} reserved, {stock.available} available
    </Text>
  );
};

export const ProductDrawer = ({ product, storeId, categoryName, statusColor, onClose }: Props) => {
  const isMobile = useIsMobile();
  const meta = { storeId, dataProviderName: "catalog" };
  const attributes = Object.entries(product?.attributes ?? {});

  return (
    <Drawer open={!!product} onClose={onClose} width={isMobile ? "100%" : 560} title={product?.name ?? "Product"} destroyOnClose>
      {product && (
        <Space direction="vertical" size="large" style={{ width: "100%" }}>
          <Tag color={statusColor}>{product.status}</Tag>

          {product.images.length > 0 ? (
            <Image.PreviewGroup>
              <Space wrap>
                {product.images.map((src, index) => (
                  <Image
                    key={src}
                    src={src}
                    alt={`${product.name} ${index + 1}`}
                    width={IMAGE_SIZE}
                    height={IMAGE_SIZE}
                    style={{ objectFit: "contain", borderRadius: 10, background: "var(--admin-tile)", padding: 6 }}
                  />
                ))}
              </Space>
            </Image.PreviewGroup>
          ) : (
            <Text type="secondary">No images yet.</Text>
          )}

          <Descriptions column={1} size="small" bordered layout={isMobile ? "vertical" : "horizontal"}>
            <Descriptions.Item label="ID">
              <Text copyable>{String(product.id)}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="SKU">
              <Text copyable>{product.sku}</Text>
            </Descriptions.Item>
            <Descriptions.Item label="Category">{categoryName}</Descriptions.Item>
            <Descriptions.Item label="Price">
              {(product.priceMinor / 100).toFixed(2)} {product.currency}
            </Descriptions.Item>
            <Descriptions.Item label="Stock">
              <ProductStock key={product.id} storeId={storeId} productId={product.id} />
            </Descriptions.Item>
          </Descriptions>

          {product.description && (
            <div>
              <Text strong>Description</Text>
              <Paragraph type="secondary" ellipsis={{ rows: 4, expandable: true }} style={{ marginTop: 4, marginBottom: 0 }}>
                {product.description}
              </Paragraph>
            </div>
          )}

          {attributes.length > 0 && (
            <Descriptions title="Attributes" column={1} size="small" bordered layout={isMobile ? "vertical" : "horizontal"}>
              {attributes.map(([code, value]) => (
                <Descriptions.Item key={code} label={code}>
                  {String(value)}
                </Descriptions.Item>
              ))}
            </Descriptions>
          )}

          <Space wrap>
            <EditButton type="primary" resource="products" recordItemId={product.id} meta={meta}>
              Edit product
            </EditButton>
            <DeleteButton resource="products" recordItemId={product.id} meta={meta} onSuccess={onClose} />
          </Space>
        </Space>
      )}
    </Drawer>
  );
};
