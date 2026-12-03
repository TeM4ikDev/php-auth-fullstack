package index

import (
	"context"

	"nordshelf/search-service/internal/opensearch"
)

const maxCategories = 10000

type Repository struct {
	client *opensearch.Client
	prefix string
}

func NewRepository(client *opensearch.Client, prefix string) *Repository {
	return &Repository{client: client, prefix: prefix}
}

func (r *Repository) Ensure(ctx context.Context) error {
	definitions := map[string]string{
		Products:   productsDefinition,
		Categories: categoriesDefinition,
		Stores:     storesDefinition,
	}

	for name, definition := range definitions {
		if err := r.client.EnsureIndex(ctx, r.prefix+name, definition); err != nil {
			return err
		}
	}

	return nil
}

func (r *Repository) SaveProduct(ctx context.Context, product Product, version int64) error {
	return r.client.ScriptedUpsert(ctx, r.prefix+Products, product.ID, opensearch.Script{
		Source: upsertProductScript,
		Params: map[string]any{"fields": product, "version": version},
	})
}

func (r *Repository) DeleteProduct(ctx context.Context, id int64, version int64) error {
	return r.client.ScriptedUpsert(ctx, r.prefix+Products, id, opensearch.Script{
		Source: deleteProductScript,
		Params: map[string]any{"id": id, "version": version},
	})
}

func (r *Repository) UpdateStock(ctx context.Context, productID int64, available int64, version int64) error {
	return r.client.ScriptedUpsert(ctx, r.prefix+Products, productID, opensearch.Script{
		Source: updateStockScript,
		Params: map[string]any{"id": productID, "available": available, "version": version},
	})
}

func (r *Repository) SaveCategory(ctx context.Context, category Category, version int64) error {
	return r.versionedUpsert(ctx, Categories, category.ID, category, version)
}

func (r *Repository) DeleteCategory(ctx context.Context, id int64, storeID int64, version int64) error {
	return r.versionedUpsert(ctx, Categories, id, map[string]any{"id": id, "storeId": storeID, "deleted": true}, version)
}

func (r *Repository) SaveStore(ctx context.Context, store Store, version int64) error {
	return r.versionedUpsert(ctx, Stores, store.ID, store, version)
}

func (r *Repository) FindStore(ctx context.Context, id int64) (Store, bool, error) {
	var store Store

	found, err := r.client.Get(ctx, r.prefix+Stores, id, &store)

	return store, found, err
}

func (r *Repository) ListCategories(ctx context.Context, storeID int64) ([]Category, error) {
	query := map[string]any{
		"size": maxCategories,
		"query": map[string]any{"bool": map[string]any{
			"filter":   []any{map[string]any{"term": map[string]any{"storeId": storeID}}},
			"must_not": []any{map[string]any{"term": map[string]any{"deleted": true}}},
		}},
	}

	var response struct {
		Hits struct {
			Hits []struct {
				Source Category `json:"_source"`
			} `json:"hits"`
		} `json:"hits"`
	}

	if err := r.client.Search(ctx, r.prefix+Categories, query, &response); err != nil {
		return nil, err
	}

	categories := make([]Category, 0, len(response.Hits.Hits))

	for _, hit := range response.Hits.Hits {
		categories = append(categories, hit.Source)
	}

	return categories, nil
}

func (r *Repository) SearchProducts(ctx context.Context, query any, target any) error {
	return r.client.Search(ctx, r.prefix+Products, query, target)
}

func (r *Repository) Refresh(ctx context.Context) error {
	for _, name := range []string{Products, Categories, Stores} {
		if err := r.client.Refresh(ctx, r.prefix+name); err != nil {
			return err
		}
	}

	return nil
}

func (r *Repository) Drop(ctx context.Context) error {
	for _, name := range []string{Products, Categories, Stores} {
		if err := r.client.DeleteIndex(ctx, r.prefix+name); err != nil {
			return err
		}
	}

	return nil
}

func (r *Repository) versionedUpsert(ctx context.Context, name string, id int64, fields any, version int64) error {
	return r.client.ScriptedUpsert(ctx, r.prefix+name, id, opensearch.Script{
		Source: versionedUpsertScript,
		Params: map[string]any{"fields": fields, "version": version},
	})
}
