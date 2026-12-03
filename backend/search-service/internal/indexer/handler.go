package indexer

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"

	"nordshelf/search-service/internal/events"
	"nordshelf/search-service/internal/index"
)

var ErrUnknownEvent = errors.New("unknown event")

type Writer interface {
	SaveProduct(ctx context.Context, product index.Product, version int64) error
	DeleteProduct(ctx context.Context, id int64, version int64) error
	UpdateStock(ctx context.Context, productID int64, available int64, version int64) error
	SaveCategory(ctx context.Context, category index.Category, version int64) error
	DeleteCategory(ctx context.Context, id int64, storeID int64, version int64) error
	SaveStore(ctx context.Context, store index.Store, version int64) error
}

type Handler struct {
	writer Writer
}

type productPayload struct {
	ID                   int64              `json:"id"`
	StoreID              int64              `json:"storeId"`
	CategoryID           int64              `json:"categoryId"`
	SKU                  string             `json:"sku"`
	Slug                 string             `json:"slug"`
	Name                 string             `json:"name"`
	Description          *string            `json:"description"`
	PriceMinor           int64              `json:"priceMinor"`
	Currency             string             `json:"currency"`
	Status               string             `json:"status"`
	Attributes           json.RawMessage    `json:"attributes"`
	FilterableAttributes []index.FacetValue `json:"filterableAttributes"`
	Images               []string           `json:"images"`
}

type stockPayload struct {
	ProductID int64 `json:"productId"`
	Available int64 `json:"available"`
}

type identityPayload struct {
	ID      int64 `json:"id"`
	StoreID int64 `json:"storeId"`
}

func NewHandler(writer Writer) *Handler {
	return &Handler{writer: writer}
}

func Types() []string {
	return []string{
		events.ProductCreated,
		events.ProductUpdated,
		events.ProductDeleted,
		events.CategoryCreated,
		events.CategoryUpdated,
		events.CategoryDeleted,
		events.StockChanged,
		events.StoreUpdated,
	}
}

func (h *Handler) Handle(ctx context.Context, eventType string, envelope events.Envelope) error {
	version, err := envelope.Sequence()
	if err != nil {
		return err
	}

	switch eventType {
	case events.ProductCreated, events.ProductUpdated:
		return h.saveProduct(ctx, envelope.Payload, version)
	case events.ProductDeleted:
		return apply(envelope.Payload, func(payload identityPayload) error {
			return h.writer.DeleteProduct(ctx, payload.ID, version)
		})
	case events.StockChanged:
		return apply(envelope.Payload, func(payload stockPayload) error {
			return h.writer.UpdateStock(ctx, payload.ProductID, payload.Available, version)
		})
	case events.CategoryCreated, events.CategoryUpdated:
		return apply(envelope.Payload, func(payload index.Category) error {
			return h.writer.SaveCategory(ctx, payload, version)
		})
	case events.CategoryDeleted:
		return apply(envelope.Payload, func(payload identityPayload) error {
			return h.writer.DeleteCategory(ctx, payload.ID, payload.StoreID, version)
		})
	case events.StoreUpdated:
		return apply(envelope.Payload, func(payload index.Store) error {
			return h.writer.SaveStore(ctx, payload, version)
		})
	default:
		return ErrUnknownEvent
	}
}

func (h *Handler) saveProduct(ctx context.Context, raw json.RawMessage, version int64) error {
	return apply(raw, func(payload productPayload) error {
		return h.writer.SaveProduct(ctx, index.Product{
			ID:          payload.ID,
			StoreID:     payload.StoreID,
			CategoryID:  payload.CategoryID,
			SKU:         payload.SKU,
			Slug:        payload.Slug,
			Name:        payload.Name,
			Description: payload.Description,
			PriceMinor:  payload.PriceMinor,
			Currency:    payload.Currency,
			Status:      payload.Status,
			Attributes:  objectOrEmpty(payload.Attributes),
			FacetValues: append([]index.FacetValue{}, payload.FilterableAttributes...),
			Images:      append([]string{}, payload.Images...),
		}, version)
	})
}

func apply[T any](raw json.RawMessage, action func(T) error) error {
	var payload T

	if err := json.Unmarshal(raw, &payload); err != nil {
		return fmt.Errorf("decode payload: %w", err)
	}

	return action(payload)
}

func objectOrEmpty(raw json.RawMessage) json.RawMessage {
	if len(raw) > 0 && raw[0] == '{' {
		return raw
	}

	return json.RawMessage("{}")
}
