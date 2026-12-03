package index

const (
	Products   = "products"
	Categories = "categories"
	Stores     = "stores"
)

const productsDefinition = `{
  "settings": {
    "number_of_shards": 1,
    "number_of_replicas": 0,
    "analysis": {"normalizer": {"lowercase_keyword": {"type": "custom", "filter": ["lowercase"]}}}
  },
  "mappings": {
    "dynamic": false,
    "properties": {
      "id": {"type": "long"},
      "storeId": {"type": "long"},
      "categoryId": {"type": "long"},
      "sku": {"type": "keyword"},
      "slug": {"type": "keyword"},
      "name": {"type": "text", "fields": {"sortable": {"type": "keyword", "normalizer": "lowercase_keyword"}}},
      "description": {"type": "text"},
      "priceMinor": {"type": "long"},
      "currency": {"type": "keyword"},
      "status": {"type": "keyword"},
      "attributes": {"type": "object", "enabled": false},
      "facetValues": {
        "type": "nested",
        "properties": {
          "code": {"type": "keyword"},
          "name": {"type": "keyword"},
          "value": {"type": "keyword"}
        }
      },
      "images": {"type": "keyword", "index": false},
      "inStock": {"type": "boolean"},
      "available": {"type": "long"},
      "deleted": {"type": "boolean"},
      "productVersion": {"type": "long"},
      "stockVersion": {"type": "long"}
    }
  }
}`

const categoriesDefinition = `{
  "settings": {"number_of_shards": 1, "number_of_replicas": 0},
  "mappings": {
    "dynamic": false,
    "properties": {
      "id": {"type": "long"},
      "storeId": {"type": "long"},
      "parentId": {"type": "long"},
      "name": {"type": "keyword"},
      "deleted": {"type": "boolean"},
      "version": {"type": "long"}
    }
  }
}`

const storesDefinition = `{
  "settings": {"number_of_shards": 1, "number_of_replicas": 0},
  "mappings": {
    "dynamic": false,
    "properties": {
      "id": {"type": "long"},
      "status": {"type": "keyword"},
      "version": {"type": "long"}
    }
  }
}`
