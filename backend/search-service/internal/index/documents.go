package index

import "encoding/json"

type FacetValue struct {
	Code  string `json:"code"`
	Name  string `json:"name"`
	Value string `json:"value"`
}

type Product struct {
	ID          int64           `json:"id"`
	StoreID     int64           `json:"storeId"`
	CategoryID  int64           `json:"categoryId"`
	SKU         string          `json:"sku"`
	Slug        string          `json:"slug"`
	Name        string          `json:"name"`
	Description *string         `json:"description"`
	PriceMinor  int64           `json:"priceMinor"`
	Currency    string          `json:"currency"`
	Status      string          `json:"status"`
	Attributes  json.RawMessage `json:"attributes"`
	FacetValues []FacetValue    `json:"facetValues"`
	Images      []string        `json:"images"`
}

type Category struct {
	ID       int64  `json:"id"`
	StoreID  int64  `json:"storeId"`
	ParentID *int64 `json:"parentId"`
	Name     string `json:"name"`
	Deleted  bool   `json:"deleted"`
}

type Store struct {
	ID     int64  `json:"id"`
	Status string `json:"status"`
}
