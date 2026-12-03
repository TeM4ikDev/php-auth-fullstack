package opensearch

import (
	"bytes"
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"strings"
	"time"
)

const (
	requestTimeout    = 10 * time.Second
	readyPollInterval = 2 * time.Second
	retryOnConflict   = 5
)

type Client struct {
	baseURL string
	http    *http.Client
}

type Script struct {
	Source string
	Params map[string]any
}

func NewClient(baseURL string) *Client {
	return &Client{baseURL: strings.TrimRight(baseURL, "/"), http: &http.Client{Timeout: requestTimeout}}
}

func (c *Client) WaitUntilReady(ctx context.Context) error {
	for {
		if _, status, err := c.do(ctx, http.MethodGet, "/_cluster/health", nil); err == nil && status == http.StatusOK {
			return nil
		}

		select {
		case <-ctx.Done():
			return fmt.Errorf("opensearch did not become ready: %w", ctx.Err())
		case <-time.After(readyPollInterval):
		}
	}
}

func (c *Client) EnsureIndex(ctx context.Context, name string, definition string) error {
	body, status, err := c.do(ctx, http.MethodPut, "/"+name, json.RawMessage(definition))
	if err != nil {
		return err
	}

	if status == http.StatusOK || bytes.Contains(body, []byte("resource_already_exists_exception")) {
		return nil
	}

	return failure("create index "+name, status, body)
}

func (c *Client) DeleteIndex(ctx context.Context, name string) error {
	body, status, err := c.do(ctx, http.MethodDelete, "/"+name, nil)
	if err != nil {
		return err
	}

	if status == http.StatusOK || status == http.StatusNotFound {
		return nil
	}

	return failure("delete index "+name, status, body)
}

func (c *Client) Refresh(ctx context.Context, name string) error {
	body, status, err := c.do(ctx, http.MethodPost, "/"+name+"/_refresh", nil)
	if err != nil {
		return err
	}

	if status != http.StatusOK {
		return failure("refresh "+name, status, body)
	}

	return nil
}

func (c *Client) ScriptedUpsert(ctx context.Context, index string, id int64, script Script) error {
	request := map[string]any{
		"scripted_upsert": true,
		"script":          map[string]any{"lang": "painless", "source": script.Source, "params": script.Params},
		"upsert":          map[string]any{},
	}

	path := fmt.Sprintf("/%s/_update/%d?retry_on_conflict=%d", index, id, retryOnConflict)

	body, status, err := c.do(ctx, http.MethodPost, path, request)
	if err != nil {
		return err
	}

	if status != http.StatusOK && status != http.StatusCreated {
		return failure(fmt.Sprintf("update %s/%d", index, id), status, body)
	}

	return nil
}

func (c *Client) Get(ctx context.Context, index string, id int64, target any) (bool, error) {
	body, status, err := c.do(ctx, http.MethodGet, fmt.Sprintf("/%s/_doc/%d", index, id), nil)
	if err != nil {
		return false, err
	}

	if status == http.StatusNotFound {
		return false, nil
	}

	if status != http.StatusOK {
		return false, failure(fmt.Sprintf("get %s/%d", index, id), status, body)
	}

	var document struct {
		Source json.RawMessage `json:"_source"`
	}

	if err := json.Unmarshal(body, &document); err != nil {
		return false, fmt.Errorf("decode document: %w", err)
	}

	return true, json.Unmarshal(document.Source, target)
}

func (c *Client) Search(ctx context.Context, index string, query any, target any) error {
	body, status, err := c.do(ctx, http.MethodPost, "/"+index+"/_search", query)
	if err != nil {
		return err
	}

	if status != http.StatusOK {
		return failure("search "+index, status, body)
	}

	return json.Unmarshal(body, target)
}

func (c *Client) do(ctx context.Context, method string, path string, payload any) ([]byte, int, error) {
	var reader io.Reader

	if payload != nil {
		encoded, err := json.Marshal(payload)
		if err != nil {
			return nil, 0, fmt.Errorf("encode request: %w", err)
		}

		reader = bytes.NewReader(encoded)
	}

	request, err := http.NewRequestWithContext(ctx, method, c.baseURL+path, reader)
	if err != nil {
		return nil, 0, err
	}

	request.Header.Set("Content-Type", "application/json")

	response, err := c.http.Do(request)
	if err != nil {
		return nil, 0, fmt.Errorf("opensearch request: %w", err)
	}

	defer response.Body.Close()

	body, err := io.ReadAll(response.Body)

	return body, response.StatusCode, err
}

func failure(action string, status int, body []byte) error {
	return fmt.Errorf("opensearch: %s failed with status %d: %s", action, status, body)
}
