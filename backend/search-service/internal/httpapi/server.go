package httpapi

import (
	"context"
	"encoding/json"
	"errors"
	"log/slog"
	"net/http"

	"nordshelf/search-service/internal/search"
)

type Searcher interface {
	Search(ctx context.Context, request search.Request) (search.Result, error)
}

type api struct {
	searcher Searcher
	logger   *slog.Logger
}

func NewRouter(searcher Searcher, logger *slog.Logger) http.Handler {
	handlers := &api{searcher: searcher, logger: logger}
	router := http.NewServeMux()
	router.HandleFunc("GET /api/search/health", handlers.health)
	router.HandleFunc("GET /api/search", handlers.search)
	router.HandleFunc("/", handlers.notFound)

	return router
}

func (a *api) health(writer http.ResponseWriter, _ *http.Request) {
	a.respond(writer, http.StatusOK, map[string]string{"status": "ok"})
}

func (a *api) search(writer http.ResponseWriter, request *http.Request) {
	parsed, problems := parseRequest(request.URL.Query())
	if len(problems) > 0 {
		a.respond(writer, http.StatusUnprocessableEntity, map[string]any{"error": "The request is invalid.", "errors": problems})

		return
	}

	result, err := a.searcher.Search(request.Context(), parsed)

	if errors.Is(err, search.ErrStoreNotFound) {
		a.respond(writer, http.StatusNotFound, map[string]string{"error": "Store not found."})

		return
	}

	if err != nil {
		a.logger.Error("search failed", "error", err)
		a.respond(writer, http.StatusInternalServerError, map[string]string{"error": "Internal server error."})

		return
	}

	a.respond(writer, http.StatusOK, result)
}

func (a *api) notFound(writer http.ResponseWriter, _ *http.Request) {
	a.respond(writer, http.StatusNotFound, map[string]string{"error": "Not found."})
}

func (a *api) respond(writer http.ResponseWriter, status int, body any) {
	writer.Header().Set("Content-Type", "application/json")
	writer.WriteHeader(status)

	if err := json.NewEncoder(writer).Encode(body); err != nil {
		a.logger.Warn("could not write the response", "error", err)
	}
}
