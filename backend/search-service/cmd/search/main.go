package main

import (
	"context"
	"errors"
	"log/slog"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"nordshelf/search-service/internal/analytics"
	"nordshelf/search-service/internal/config"
	"nordshelf/search-service/internal/httpapi"
	"nordshelf/search-service/internal/index"
	"nordshelf/search-service/internal/opensearch"
	"nordshelf/search-service/internal/search"
)

const (
	startupTimeout  = 3 * time.Minute
	shutdownTimeout = 10 * time.Second
	readTimeout     = 5 * time.Second
	writeTimeout    = 15 * time.Second
)

func main() {
	logger := slog.New(slog.NewJSONHandler(os.Stdout, nil))

	if err := run(logger); err != nil {
		logger.Error("search api stopped", "error", err)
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

	publisher := analytics.NewPublisher(settings.RabbitMQURL, logger)
	go publisher.Run(ctx)

	server := &http.Server{
		Addr:         settings.HTTPAddr,
		Handler:      httpapi.NewRouter(search.NewService(repository, publisher), logger),
		ReadTimeout:  readTimeout,
		WriteTimeout: writeTimeout,
	}

	failed := make(chan error, 1)

	go func() { failed <- server.ListenAndServe() }()

	logger.Info("search api listening", "address", settings.HTTPAddr)

	select {
	case err := <-failed:
		return err
	case <-ctx.Done():
		shutdown, done := context.WithTimeout(context.Background(), shutdownTimeout)
		defer done()

		if err := server.Shutdown(shutdown); err != nil && !errors.Is(err, http.ErrServerClosed) {
			return err
		}

		return nil
	}
}
