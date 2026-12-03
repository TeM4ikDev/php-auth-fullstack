package indexer_test

import (
	"context"
	"encoding/json"
	"fmt"
	"os"
	"testing"
	"time"

	"nordshelf/search-service/internal/events"
	"nordshelf/search-service/internal/index"
	"nordshelf/search-service/internal/indexer"
	"nordshelf/search-service/internal/opensearch"
	"nordshelf/search-service/internal/search"
)

type silentRecorder struct{}

func (silentRecorder) Record(search.Performed) {}

func TestEventsBecomeSearchResults(t *testing.T) {
	url := os.Getenv("TEST_OPENSEARCH_URL")
	if url == "" {
		t.Skip("TEST_OPENSEARCH_URL is not set")
	}

	ctx, cancel := context.WithTimeout(context.Background(), time.Minute)
	defer cancel()

	repository := index.NewRepository(opensearch.NewClient(url), fmt.Sprintf("test_%d_", time.Now().UnixNano()))

	if err := repository.Ensure(ctx); err != nil {
		t.Fatal(err)
	}

	defer func() {
		if err := repository.Drop(context.Background()); err != nil {
			t.Error(err)
		}
	}()

	handler := indexer.NewHandler(repository)
	product := func(price int) string {
		return fmt.Sprintf(`{"id":3,"storeId":1,"categoryId":20,"sku":"SKU-3","name":"Smartphone","priceMinor":%d,"currency":"USD","status":"active","attributes":{"brand":"Acme"},"filterableAttributes":[{"code":"brand","name":"Brand","value":"Acme"}],"images":[]}`, price)
	}
	send := func(eventType string, second int, payload string) {
		t.Helper()

		occurredAt := fmt.Sprintf("2026-12-03 10:00:%02d+00", second)

		if err := handler.Handle(ctx, eventType, events.Envelope{OccurredAt: occurredAt, Version: 1, Payload: json.RawMessage(payload)}); err != nil {
			t.Fatal(err)
		}
	}

	send(events.StoreUpdated, 1, `{"id":1,"status":"active"}`)
	send(events.CategoryCreated, 1, `{"id":10,"storeId":1,"parentId":null,"name":"Devices"}`)
	send(events.CategoryCreated, 1, `{"id":20,"storeId":1,"parentId":10,"name":"Phones"}`)
	send(events.StockChanged, 5, `{"productId":3,"available":2}`)
	send(events.ProductCreated, 3, product(500))
	send(events.ProductUpdated, 2, product(999))

	find := func() search.Result {
		t.Helper()

		if err := repository.Refresh(ctx); err != nil {
			t.Fatal(err)
		}

		result, err := search.NewService(repository, silentRecorder{}).Search(ctx, search.Request{StoreID: 1, Query: "phone", CategoryIDs: []int64{10}, Page: 1, PerPage: 10})
		if err != nil {
			t.Fatal(err)
		}

		return result
	}

	result := find()

	if result.Total != 1 || result.Data[0].PriceMinor != 500 || result.Facets.InStock != 1 {
		t.Fatalf("unexpected result: %+v", result)
	}

	if len(result.Facets.Attributes) != 1 || result.Facets.Attributes[0].Values[0].Count != 1 || len(result.Facets.Categories) != 2 {
		t.Errorf("unexpected facets: %+v", result.Facets)
	}

	send(events.ProductDeleted, 6, `{"id":3,"storeId":1}`)
	send(events.ProductUpdated, 7, product(500))

	if total := find().Total; total != 0 {
		t.Errorf("a deleted product must stay deleted, found %d", total)
	}
}
