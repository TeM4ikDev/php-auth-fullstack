package analytics

import (
	"context"
	"encoding/json"
	"log/slog"
	"time"

	amqp "github.com/rabbitmq/amqp091-go"

	"nordshelf/search-service/internal/broker"
	"nordshelf/search-service/internal/events"
	"nordshelf/search-service/internal/search"
)

const (
	bufferSize     = 1000
	connectTimeout = 30 * time.Second
)

type Publisher struct {
	url        string
	logger     *slog.Logger
	pending    chan search.Performed
	connection *amqp.Connection
	channel    *amqp.Channel
}

func NewPublisher(url string, logger *slog.Logger) *Publisher {
	return &Publisher{url: url, logger: logger, pending: make(chan search.Performed, bufferSize)}
}

func (p *Publisher) Record(performed search.Performed) {
	select {
	case p.pending <- performed:
	default:
		p.logger.Warn("dropping search.performed, the publish buffer is full")
	}
}

func (p *Publisher) Run(ctx context.Context) {
	for {
		select {
		case <-ctx.Done():
			p.close()

			return
		case performed := <-p.pending:
			if err := p.publish(ctx, performed); err != nil {
				p.logger.Error("could not publish search.performed", "error", err)
				p.close()
			}
		}
	}
}

func (p *Publisher) publish(ctx context.Context, performed search.Performed) error {
	if err := p.open(ctx); err != nil {
		return err
	}

	envelope, err := events.NewEnvelope(events.SearchPerformed, performed, time.Now())
	if err != nil {
		return err
	}

	body, err := json.Marshal(envelope)
	if err != nil {
		return err
	}

	return broker.Publish(ctx, p.channel, broker.Message{
		Exchange:   broker.AppExchange,
		RoutingKey: envelope.Type,
		Body:       body,
		Headers:    amqp.Table{"x-event": envelope.Type, "x-event-id": envelope.EventID, "x-attempt": int32(1)},
	})
}

func (p *Publisher) open(ctx context.Context) error {
	if p.connection != nil && !p.connection.IsClosed() && p.channel != nil && !p.channel.IsClosed() {
		return nil
	}

	p.close()

	connectCtx, cancel := context.WithTimeout(ctx, connectTimeout)
	defer cancel()

	connection, err := broker.Connect(connectCtx, p.url)
	if err != nil {
		return err
	}

	channel, err := broker.OpenConfirmingChannel(connection)
	if err != nil {
		return err
	}

	if err := channel.ExchangeDeclare(broker.AppExchange, amqp.ExchangeTopic, true, false, false, false, nil); err != nil {
		return err
	}

	p.connection, p.channel = connection, channel

	return nil
}

func (p *Publisher) close() {
	if p.connection != nil && !p.connection.IsClosed() {
		if err := p.connection.Close(); err != nil {
			p.logger.Warn("closing the broker connection failed", "error", err)
		}
	}

	p.connection, p.channel = nil, nil
}
