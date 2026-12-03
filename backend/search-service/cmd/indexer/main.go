package main

import (
	"context"
	"log/slog"
	"os"
	"os/signal"
	"syscall"
	"time"

	"nordshelf/search-service/internal/broker"
	"nordshelf/search-service/internal/config"
	"nordshelf/search-service/internal/index"
	"nordshelf/search-service/internal/indexer"
	"nordshelf/search-service/internal/opensearch"
)

const startupTimeout = 3 * time.Minute

func main() {
	logger := slog.New(slog.NewJSONHandler(os.Stdout, nil))

	if err := run(logger); err != nil {
		logger.Error("indexer stopped", "error", err)
		os.Exit(1)
	}
}

func run(logger *slog.Logger) error {
	settings, err := config.Load()
	if err != nil {
		return err
	}

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	client := opensearch.NewClient(settings.OpenSearchURL)
	repository := index.NewRepository(client, "")

	startup, cancel := context.WithTimeout(ctx, startupTimeout)
	defer cancel()

	if err := client.WaitUntilReady(startup); err != nil {
		return err
	}

	if err := repository.Ensure(startup); err != nil {
		return err
	}

	connection, err := broker.Connect(startup, settings.RabbitMQURL)
	if err != nil {
		return err
	}

	defer func() {
		if err := connection.Close(); err != nil {
			logger.Warn("closing the broker connection failed", "error", err)
		}
	}()

	return indexer.NewConsumer(connection, indexer.NewHandler(repository), logger).Run(ctx)
}
