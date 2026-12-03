package indexer

import (
	"context"
	"encoding/json"
	"errors"
	"testing"

	"nordshelf/search-service/internal/events"
	"nordshelf/search-service/internal/index"
)

type recordingWriter struct {
	saved     []index.Product
	versions  []int64
	deleted   []int64
	available []int64
}

func (w *recordingWriter) SaveProduct(_ context.Context, product index.Product, version int64) error {
	w.saved = append(w.saved, product)
	w.versions = append(w.versions, version)

	return nil
}

func (w *recordingWriter) DeleteProduct(_ context.Context, id int64, _ int64) error {
	w.deleted = append(w.deleted, id)

	return nil
}

func (w *recordingWriter) UpdateStock(_ context.Context, _ int64, available int64, _ int64) error {
	w.available = append(w.available, available)

	return nil
}

func (w *recordingWriter) SaveCategory(context.Context, index.Category, int64) error { return nil }

func (w *recordingWriter) DeleteCategory(context.Context, int64, int64, int64) error { return nil }

func (w *recordingWriter) SaveStore(context.Context, index.Store, int64) error { return nil }

func envelope(occurredAt string, payload string) events.Envelope {
	return events.Envelope{EventID: "e", OccurredAt: occurredAt, Version: events.CurrentVersion, Payload: json.RawMessage(payload)}
}

func TestProductEventsBecomeDocuments(t *testing.T) {
	writer := &recordingWriter{}
	handler := NewHandler(writer)
	payload := `{"id":3,"storeId":1,"categoryId":2,"name":"Phone","priceMinor":100,"status":"active","attributes":[],"filterableAttributes":[{"code":"brand","name":"Brand","value":"Acme"}],"images":["/media/a.jpg"]}`

	for _, occurredAt := range []string{"2026-12-03 10:00:00.000001+00", "2026-12-03 10:00:00.000002+00"} {
		if err := handler.Handle(context.Background(), events.ProductUpdated, envelope(occurredAt, payload)); err != nil {
			t.Fatal(err)
		}
	}

	if string(writer.saved[0].Attributes) != "{}" || writer.saved[0].FacetValues[0].Value != "Acme" {
		t.Errorf("unexpected document: %+v", writer.saved[0])
	}

	if writer.versions[1]-writer.versions[0] != 1 {
		t.Errorf("events one microsecond apart must stay ordered: %v", writer.versions)
	}
}

func TestStockAndDeletionEventsReachTheWriter(t *testing.T) {
	writer := &recordingWriter{}
	handler := NewHandler(writer)

	if err := handler.Handle(context.Background(), events.StockChanged, envelope("2026-12-03 10:00:00+00", `{"productId":3,"available":4}`)); err != nil {
		t.Fatal(err)
	}

	if err := handler.Handle(context.Background(), events.ProductDeleted, envelope("2026-12-03 10:00:00+00", `{"id":3,"storeId":1}`)); err != nil {
		t.Fatal(err)
	}

	if writer.available[0] != 4 || writer.deleted[0] != 3 {
		t.Errorf("unexpected writes: %+v", writer)
	}
}

func TestAnUnknownEventIsReported(t *testing.T) {
	err := NewHandler(&recordingWriter{}).Handle(context.Background(), "user.registered", envelope("2026-12-03 10:00:00+00", `{}`))

	if !errors.Is(err, ErrUnknownEvent) {
		t.Errorf("expected an unknown event error, got %v", err)
	}
}
