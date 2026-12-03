package broker

import (
	"context"
	"errors"
	"fmt"
	"time"

	amqp "github.com/rabbitmq/amqp091-go"
)

const (
	AppExchange      = "app_events"
	connectPause     = 3 * time.Second
	confirmTimeout   = 5 * time.Second
	contentTypeJSON  = "application/json"
	persistentStored = amqp.Persistent
)

var ErrNotConfirmed = errors.New("the broker did not accept the message")

type Message struct {
	Exchange   string
	RoutingKey string
	Body       []byte
	Headers    amqp.Table
}

func Connect(ctx context.Context, url string) (*amqp.Connection, error) {
	for {
		connection, err := amqp.Dial(url)
		if err == nil {
			return connection, nil
		}

		select {
		case <-ctx.Done():
			return nil, fmt.Errorf("rabbitmq did not become ready: %w", err)
		case <-time.After(connectPause):
		}
	}
}

func OpenConfirmingChannel(connection *amqp.Connection) (*amqp.Channel, error) {
	channel, err := connection.Channel()
	if err != nil {
		return nil, err
	}

	if err := channel.Confirm(false); err != nil {
		return nil, err
	}

	return channel, nil
}

func Publish(ctx context.Context, channel *amqp.Channel, message Message) error {
	ctx, cancel := context.WithTimeout(ctx, confirmTimeout)
	defer cancel()

	confirmation, err := channel.PublishWithDeferredConfirmWithContext(ctx, message.Exchange, message.RoutingKey, false, false, amqp.Publishing{
		ContentType:  contentTypeJSON,
		DeliveryMode: persistentStored,
		Headers:      message.Headers,
		Body:         message.Body,
	})
	if err != nil {
		return err
	}

	accepted, err := confirmation.WaitContext(ctx)
	if err != nil {
		return err
	}

	if !accepted {
		return ErrNotConfirmed
	}

	return nil
}
