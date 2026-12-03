export const StoreStatuses = {
  Active: "active",
  Inactive: "inactive",
} as const;

export type StoreStatus = (typeof StoreStatuses)[keyof typeof StoreStatuses];

export const StoreStatusOptions: { label: string; value: StoreStatus }[] = [
  { label: "Active", value: StoreStatuses.Active },
  { label: "Inactive", value: StoreStatuses.Inactive },
];

export interface IStore {
  id: number;
  name: string;
  slug: string;
  currency: string;
  status: StoreStatus;
}

export interface ICategory {
  id: number;
  storeId: number;
  parentId: number | null;
  name: string;
  slug: string;
  position: number;
  children: ICategory[];
}

export const AttributeTypes = {
  String: "string",
  Number: "number",
  Bool: "bool",
  Enum: "enum",
} as const;

export type AttributeType = (typeof AttributeTypes)[keyof typeof AttributeTypes];

export const AttributeTypeOptions: { label: string; value: AttributeType }[] = [
  { label: "Text", value: AttributeTypes.String },
  { label: "Number", value: AttributeTypes.Number },
  { label: "Boolean", value: AttributeTypes.Bool },
  { label: "Enum (options list)", value: AttributeTypes.Enum },
];

export interface IAttributeOption {
  id: number;
  value: string;
}

export interface IAttribute {
  id: number;
  storeId: number;
  code: string;
  name: string;
  type: AttributeType;
  options: IAttributeOption[];
}

export const ProductStatuses = {
  Draft: "draft",
  Active: "active",
  Inactive: "inactive",
} as const;

export type ProductStatus = (typeof ProductStatuses)[keyof typeof ProductStatuses];

export const ProductStatusOptions: { label: string; value: ProductStatus }[] = [
  { label: "Draft", value: ProductStatuses.Draft },
  { label: "Active", value: ProductStatuses.Active },
  { label: "Inactive", value: ProductStatuses.Inactive },
];

export interface IProduct {
  id: number;
  storeId: number;
  categoryId: number;
  sku: string;
  slug: string;
  name: string;
  description: string | null;
  priceMinor: number;
  currency: string;
  status: ProductStatus;
  attributes: Record<string, string | number | boolean>;
  images: string[];
}

export interface IAttributeFacet {
  code: string;
  name: string;
  values: { value: string; count: number }[];
}

export interface IPricePoint {
  id: number | null;
  priceMinor: number;
  recordedAt: string;
}

export interface IPriceHistory {
  currency: string;
  from: string;
  to: string;
  points: IPricePoint[];
}

export interface IStock {
  productId: number;
  storeId: number;
  quantity: number;
  reserved: number;
  available: number;
}

export interface IProductImage {
  id: number;
  productId: number;
  url: string;
  position: number;
}

export interface ICategoryAttribute {
  attributeId: number;
  code: string;
  name: string;
  type: AttributeType;
  options: IAttributeOption[];
  isRequired: boolean;
  position: number;
}
