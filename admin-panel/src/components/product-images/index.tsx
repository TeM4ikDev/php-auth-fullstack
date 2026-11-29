import { DeleteOutlined, UploadOutlined } from "@ant-design/icons";
import { Alert, App as AntdApp, Button, Image, Popconfirm, Space, Spin, Tag, Typography, Upload } from "antd";
import type { UploadProps } from "antd";
import { useCallback, useEffect, useRef, useState } from "react";
import { deleteProductImage, getProductImages, uploadProductImage } from "../../providers/catalog";
import type { IProductImage } from "../../types/catalog";

const { Text } = Typography;

const IMAGE_SIZE = 120;

interface Props {
  storeId: number;
  productId: number | string;
}

export const ProductImages = ({ storeId, productId }: Props) => {
  const { message } = AntdApp.useApp();
  const [images, setImages] = useState<IProductImage[] | null>(null);
  const [loadError, setLoadError] = useState<string | null>(null);
  const requestId = useRef(0);

  const load = useCallback(async () => {
    const current = ++requestId.current;

    try {
      const { data } = await getProductImages(storeId, productId);

      if (current === requestId.current) {
        setImages(data);
        setLoadError(null);
      }
    } catch (error) {
      if (current === requestId.current) {
        setLoadError(error instanceof Error ? error.message : "Failed to load images");
      }
    }
  }, [storeId, productId]);

  useEffect(() => {
    setImages(null);
    setLoadError(null);
    load();
  }, [load]);

  const remove = async (image: IProductImage) => {
    try {
      await deleteProductImage(storeId, productId, image.id);
      message.success("Image deleted");
    } catch (error) {
      message.error(error instanceof Error ? error.message : "Failed to delete the image");
    }

    await load();
  };

  const upload: NonNullable<UploadProps["customRequest"]> = async (options) => {
    try {
      const { data } = await uploadProductImage(storeId, productId, options.file as File);
      options.onSuccess?.(data);
      message.success("Image uploaded");
    } catch (error) {
      options.onError?.(error instanceof Error ? error : new Error("Upload failed"));
      message.error(error instanceof Error ? error.message : "Failed to upload image");
    }

    await load();
  };

  return (
    <Space direction="vertical" size="middle" style={{ marginTop: 32, width: "100%" }}>
      <Text strong>Images</Text>

      {loadError && <Alert type="error" showIcon message={loadError} action={<Button size="small" onClick={load}>Retry</Button>} />}
      {!images && !loadError && <Spin />}
      {images?.length === 0 && <Text type="secondary">No images yet.</Text>}

      {images && images.length > 0 && (
        <Image.PreviewGroup>
          <Space wrap size="middle" align="start">
            {images.map((image, index) => (
              <Space key={image.id} direction="vertical" size={4} align="center">
                <Image src={image.url} width={IMAGE_SIZE} height={IMAGE_SIZE} style={{ objectFit: "contain" }} />
                {index === 0 && <Tag color="blue">Cover</Tag>}
                <Popconfirm
                  title="Delete this image?"
                  description="It will be removed from the product for good."
                  okText="Delete"
                  okButtonProps={{ danger: true }}
                  onConfirm={() => remove(image)}
                >
                  <Button danger size="small" icon={<DeleteOutlined />} aria-label={`Delete image ${index + 1}`}>
                    Delete
                  </Button>
                </Popconfirm>
              </Space>
            ))}
          </Space>
        </Image.PreviewGroup>
      )}

      <Upload customRequest={upload} showUploadList={false} accept="image/jpeg,image/png,image/webp">
        <Button icon={<UploadOutlined />}>Upload image</Button>
      </Upload>
      <Text type="secondary">The first image is the cover in the shop. Changes to images are saved immediately.</Text>
    </Space>
  );
};
