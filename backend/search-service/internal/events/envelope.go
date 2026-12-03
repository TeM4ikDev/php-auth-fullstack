package events

import (
	"crypto/rand"
	"encoding/json"
	"fmt"
	"time"
)

const CurrentVersion = 1

const (
	ProductCreated  = "product.created"
	ProductUpdated  = "product.updated"
	ProductDeleted  = "product.deleted"
	CategoryCreated = "category.created"
	CategoryUpdated = "category.updated"
	CategoryDeleted = "category.deleted"
	StockChanged    = "stock.changed"
	StoreUpdated    = "store.updated"
	SearchPerformed = "search.performed"
)

var occurredAtLayouts = []string{
	"2006-01-02 15:04:05-07",
	"2006-01-02 15:04:05-07:00",
	"2006-01-02 15:04:05",
	time.RFC3339Nano,
}

type Envelope struct {
	EventID    string          `json:"eventId"`
	Type       string          `json:"type"`
	OccurredAt string          `json:"occurredAt"`
	Version    int             `json:"version"`
	Payload    json.RawMessage `json:"payload"`
}

func NewEnvelope(eventType string, payload any, now time.Time) (Envelope, error) {
	encoded, err := json.Marshal(payload)
	if err != nil {
		return Envelope{}, fmt.Errorf("encode payload: %w", err)
	}

	id, err := newID()
	if err != nil {
		return Envelope{}, err
	}

	return Envelope{
		EventID:    id,
		Type:       eventType,
		OccurredAt: now.UTC().Format(time.RFC3339Nano),
		Version:    CurrentVersion,
		Payload:    encoded,
	}, nil
}

func (e Envelope) Sequence() (int64, error) {
	for _, layout := range occurredAtLayouts {
		if moment, err := time.Parse(layout, e.OccurredAt); err == nil {
			return moment.UnixMicro(), nil
		}
	}

	return 0, fmt.Errorf("unreadable occurredAt %q", e.OccurredAt)
}

func newID() (string, error) {
	var raw [16]byte

	if _, err := rand.Read(raw[:]); err != nil {
		return "", fmt.Errorf("generate event id: %w", err)
	}

	raw[6] = raw[6]&0x0f | 0x40
	raw[8] = raw[8]&0x3f | 0x80

	return fmt.Sprintf("%x-%x-%x-%x-%x", raw[0:4], raw[4:6], raw[6:8], raw[8:10], raw[10:]), nil
}
