package search

import (
	"context"
	"errors"
	"time"

	"nordshelf/search-service/internal/index"
)

var ErrStoreNotFound = errors.New("store not found")

type Engine interface {
	FindStore(ctx context.Context, id int64) (index.Store, bool, error)
	ListCategories(ctx context.Context, storeID int64) ([]index.Category, error)
	SearchProducts(ctx context.Context, query any, target any) error
}

type Recorder interface {
	Record(performed Performed)
}

type Filters struct {
	CategoryIDs []int64             `json:"categoryIds,omitempty"`
	MinPrice    *int64              `json:"minPrice,omitempty"`
	MaxPrice    *int64              `json:"maxPrice,omitempty"`
	InStock     *bool               `json:"inStock,omitempty"`
	Attributes  map[string][]string `json:"attributes,omitempty"`
}

type Performed struct {
	Query     string    `json:"query"`
	StoreID   int64     `json:"storeId"`
	Filters   Filters   `json:"filters"`
	Total     int64     `json:"total"`
	Timestamp time.Time `json:"timestamp"`
}

type Service struct {
	engine   Engine
	recorder Recorder
}

func NewService(engine Engine, recorder Recorder) *Service {
	return &Service{engine: engine, recorder: recorder}
}

func (s *Service) Search(ctx context.Context, request Request) (Result, error) {
	store, found, err := s.engine.FindStore(ctx, request.StoreID)
	if err != nil {
		return Result{}, err
	}

	if !found || store.Status != activeStatus {
		return Result{}, ErrStoreNotFound
	}

	categories, err := s.engine.ListCategories(ctx, request.StoreID)
	if err != nil {
		return Result{}, err
	}

	var response EngineResponse

	if err := s.engine.SearchProducts(ctx, BuildQuery(request, categoryScope(request.CategoryIDs, categories)), &response); err != nil {
		return Result{}, err
	}

	result, err := toResult(request, response, categories)
	if err != nil {
		return Result{}, err
	}

	if request.HasCriteria() {
		s.recorder.Record(performed(request, result.Total))
	}

	return result, nil
}

func performed(request Request, total int64) Performed {
	return Performed{
		Query:   request.Query,
		StoreID: request.StoreID,
		Filters: Filters{
			CategoryIDs: request.CategoryIDs,
			MinPrice:    request.MinPrice,
			MaxPrice:    request.MaxPrice,
			InStock:     request.InStock,
			Attributes:  request.Attributes,
		},
		Total:     total,
		Timestamp: time.Now().UTC(),
	}
}
