package indexer

import (
	"fmt"
	"strconv"
	"time"

	amqp "github.com/rabbitmq/amqp091-go"

	"nordshelf/search-service/internal/broker"
)

const (
	queueName       = "search_service_events"
	retryExchange   = "search_retry"
	requeueExchange = "search_requeue"
	deadExchange    = "search_dlx"
	deadQueue       = "search_service_events.dlq"
)

var retryDelays = []time.Duration{5 * time.Second, 25 * time.Second, 125 * time.Second}

func declareTopology(channel *amqp.Channel) error {
	steps := []func() error{
		func() error { return declareExchange(channel, broker.AppExchange, amqp.ExchangeTopic) },
		func() error { return declareQueue(channel, queueName, nil) },
		func() error { return declareExchange(channel, requeueExchange, amqp.ExchangeFanout) },
		func() error { return channel.QueueBind(queueName, "", requeueExchange, false, nil) },
		func() error { return declareExchange(channel, retryExchange, amqp.ExchangeDirect) },
		func() error { return declareRetryQueues(channel) },
		func() error { return declareExchange(channel, deadExchange, amqp.ExchangeFanout) },
		func() error { return declareQueue(channel, deadQueue, nil) },
		func() error { return channel.QueueBind(deadQueue, "", deadExchange, false, nil) },
		func() error { return bindEvents(channel) },
	}

	for _, step := range steps {
		if err := step(); err != nil {
			return fmt.Errorf("declare topology: %w", err)
		}
	}

	return nil
}

func declareExchange(channel *amqp.Channel, name string, kind string) error {
	return channel.ExchangeDeclare(name, kind, true, false, false, false, nil)
}

func declareQueue(channel *amqp.Channel, name string, arguments amqp.Table) error {
	_, err := channel.QueueDeclare(name, true, false, false, false, arguments)

	return err
}

func declareRetryQueues(channel *amqp.Channel) error {
	for position, delay := range retryDelays {
		attempt := strconv.Itoa(position + 1)
		name := retryExchange + "." + attempt

		if err := declareQueue(channel, name, amqp.Table{
			"x-message-ttl":          int32(delay.Milliseconds()),
			"x-dead-letter-exchange": requeueExchange,
		}); err != nil {
			return err
		}

		if err := channel.QueueBind(name, attempt, retryExchange, false, nil); err != nil {
			return err
		}
	}

	return nil
}

func bindEvents(channel *amqp.Channel) error {
	for _, eventType := range Types() {
		if err := channel.QueueBind(queueName, eventType, broker.AppExchange, false, nil); err != nil {
			return err
		}
	}

	return nil
}
