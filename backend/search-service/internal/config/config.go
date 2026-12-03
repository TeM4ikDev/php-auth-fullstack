package config

import (
	"fmt"
	"net/url"
	"os"
)

type Config struct {
	HTTPAddr      string
	OpenSearchURL string
	RabbitMQURL   string
}

func Load() (Config, error) {
	openSearch, err := required("OPENSEARCH_URL")
	if err != nil {
		return Config{}, err
	}

	user, err := required("RABBITMQ_USER")
	if err != nil {
		return Config{}, err
	}

	password, err := required("RABBITMQ_PASSWORD")
	if err != nil {
		return Config{}, err
	}

	broker := url.URL{
		Scheme: "amqp",
		User:   url.UserPassword(user, password),
		Host:   fmt.Sprintf("%s:%s", optional("RABBITMQ_HOST", "rabbitmq"), optional("RABBITMQ_PORT", "5672")),
		Path:   "/",
	}

	return Config{
		HTTPAddr:      optional("SEARCH_HTTP_ADDR", ":8080"),
		OpenSearchURL: openSearch,
		RabbitMQURL:   broker.String(),
	}, nil
}

func required(name string) (string, error) {
	value := os.Getenv(name)
	if value == "" {
		return "", fmt.Errorf("required environment variable %s is empty", name)
	}

	return value, nil
}

func optional(name string, fallback string) string {
	if value := os.Getenv(name); value != "" {
		return value
	}

	return fallback
}
