package indexer

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"log/slog"
	"strconv"

	amqp "github.com/rabbitmq/amqp091-go"

	"nordshelf/search-service/internal/broker"
	"nordshelf/search-service/internal/events"
)

const (
	headerEvent   = "x-event"
	headerAttempt = "x-attempt"
	headerEventID = "x-event-id"
	prefetch      = 50
)

type Consumer struct {
	connection *amqp.Connection
	handler    *Handler
	logger     *slog.Logger
}

func NewConsumer(connection *amqp.Connection, handler *Handler, logger *slog.Logger) *Consumer {
	return &Consumer{connection: connection, handler: handler, logger: logger}
}

func (c *Consumer) Run(ctx context.Context) error {
	channel, err := c.connection.Channel()
	if err != nil {
		return err
	}

	publisher, err := broker.OpenConfirmingChannel(c.connection)
	if err != nil {
		return err
	}

	if err := declareTopology(channel); err != nil {
		return err
	}

	if err := channel.Qos(prefetch, 0, false); err != nil {
		return err
	}

	deliveries, err := channel.Consume(queueName, "", false, false, false, false, nil)
	if err != nil {
		return err
	}

	c.logger.Info("indexer started, waiting for events")

	for {
		select {
		case <-ctx.Done():
			return nil
		case delivery, open := <-deliveries:
			if !open {
				return errors.New("the broker closed the delivery channel")
			}

			if err := c.process(ctx, publisher, delivery); err != nil {
				return err
			}
		}
	}
}

func (c *Consumer) process(ctx context.Context, publisher *amqp.Channel, delivery amqp.Delivery) error {
	var envelope events.Envelope

	if err := json.Unmarshal(delivery.Body, &envelope); err != nil {
		c.logger.Error("dropping a malformed message", "error", err)

		return delivery.Ack(false)
	}

	eventType := envelope.Type

	if header, ok := delivery.Headers[headerEvent].(string); ok && header != "" {
		eventType = header
	}

	attempt := attemptOf(delivery.Headers)

	if envelope.Version != events.CurrentVersion {
		c.logger.Error("unsupported version, sending to the DLQ", "event", eventType, "eventId", envelope.EventID, "version", envelope.Version)

		return c.forward(ctx, publisher, delivery, deadExchange, "", eventType, envelope.EventID, attempt)
	}

	err := c.handler.Handle(ctx, eventType, envelope)

	if err == nil {
		return delivery.Ack(false)
	}

	if errors.Is(err, ErrUnknownEvent) {
		c.logger.Warn("ignoring an unknown event", "event", eventType, "eventId", envelope.EventID)

		return delivery.Ack(false)
	}

	c.logger.Error("handling failed", "event", eventType, "eventId", envelope.EventID, "attempt", attempt, "error", err)

	if attempt > len(retryDelays) {
		return c.forward(ctx, publisher, delivery, deadExchange, "", eventType, envelope.EventID, attempt)
	}

	return c.forward(ctx, publisher, delivery, retryExchange, strconv.Itoa(attempt), eventType, envelope.EventID, attempt+1)
}

func (c *Consumer) forward(ctx context.Context, publisher *amqp.Channel, delivery amqp.Delivery, exchange string, routingKey string, eventType string, eventID string, attempt int) error {
	err := broker.Publish(ctx, publisher, broker.Message{
		Exchange:   exchange,
		RoutingKey: routingKey,
		Body:       delivery.Body,
		Headers:    amqp.Table{headerEvent: eventType, headerEventID: eventID, headerAttempt: int32(attempt)},
	})
	if err != nil {
		return fmt.Errorf("forward to %s: %w", exchange, errors.Join(err, delivery.Nack(false, true)))
	}

	return delivery.Ack(false)
}

func attemptOf(headers amqp.Table) int {
	switch value := headers[headerAttempt].(type) {
	case int32:
		return int(value)
	case int64:
		return int(value)
	case int:
		return value
	case int16:
		return int(value)
	case int8:
		return int(value)
	case byte:
		return int(value)
	default:
		return 1
	}
}
