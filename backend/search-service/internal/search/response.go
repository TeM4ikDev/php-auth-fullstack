package search

import (
	"encoding/json"
	"fmt"
	"slices"
	"strconv"

	"nordshelf/search-service/internal/index"
)

type Product struct {
	ID          int64           `json:"id"`
	StoreID     int64           `json:"storeId"`
	CategoryID  int64           `json:"categoryId"`
	SKU         string          `json:"sku"`
	Slug        string          `json:"slug"`
	Name        string          `json:"name"`
	Description *string         `json:"description"`
	PriceMinor  int64           `json:"priceMinor"`
	Currency    string          `json:"currency"`
	Status      string          `json:"status"`
	Attributes  json.RawMessage `json:"attributes"`
	Images      []string        `json:"images"`
}

type FacetValue struct {
	Value string `json:"value"`
	Count int64  `json:"count"`
}

type AttributeFacet struct {
	Code   string       `json:"code"`
	Name   string       `json:"name"`
	Values []FacetValue `json:"values"`
}

type PriceRange struct {
	Min int64 `json:"min"`
	Max int64 `json:"max"`
}

type Facets struct {
	Categories []CategoryCount  `json:"categories"`
	Attributes []AttributeFacet `json:"attributes"`
	Price      *PriceRange      `json:"price"`
	InStock    int64            `json:"inStock"`
}

type Result struct {
	Data   []Product `json:"data"`
	Total  int64     `json:"total"`
	Facets Facets    `json:"facets"`
}

type EngineResponse struct {
	Hits struct {
		Total struct {
			Value int64 `json:"value"`
		} `json:"total"`
		Hits []struct {
			Source index.Product `json:"_source"`
		} `json:"hits"`
	} `json:"hits"`
	Aggregations map[string]json.RawMessage `json:"aggregations"`
}

type bucket struct {
	Key   string `json:"key"`
	Count int64  `json:"doc_count"`
}

type codeBucket struct {
	Key    string `json:"key"`
	Values struct {
		Buckets []bucket `json:"buckets"`
	} `json:"values"`
	Label struct {
		Buckets []bucket `json:"buckets"`
	} `json:"label"`
}

func toResult(request Request, response EngineResponse, categories []index.Category) (Result, error) {
	var categoryBuckets struct {
		Values struct {
			Buckets []struct {
				Key   int64 `json:"key"`
				Count int64 `json:"doc_count"`
			} `json:"buckets"`
		} `json:"values"`
	}

	var price struct {
		Values struct {
			Min *float64 `json:"min"`
			Max *float64 `json:"max"`
		} `json:"values"`
	}

	var stock struct {
		Values struct {
			Count int64 `json:"doc_count"`
		} `json:"values"`
	}

	for name, target := range map[string]any{"categories": &categoryBuckets, "price": &price, "stock": &stock} {
		if err := decodeAggregation(response, name, target); err != nil {
			return Result{}, err
		}
	}

	attributes, err := attributeFacets(request, response)
	if err != nil {
		return Result{}, err
	}

	direct := map[int64]int64{}

	for _, item := range categoryBuckets.Values.Buckets {
		direct[item.Key] = item.Count
	}

	result := Result{
		Data:  make([]Product, 0, len(response.Hits.Hits)),
		Total: response.Hits.Total.Value,
		Facets: Facets{
			Categories: categoryCounts(direct, categories),
			Attributes: attributes,
			InStock:    stock.Values.Count,
		},
	}

	if price.Values.Min != nil && price.Values.Max != nil {
		result.Facets.Price = &PriceRange{Min: int64(*price.Values.Min), Max: int64(*price.Values.Max)}
	}

	for _, hit := range response.Hits.Hits {
		result.Data = append(result.Data, toProduct(hit.Source))
	}

	return result, nil
}

func toProduct(source index.Product) Product {
	return Product{
		ID:          source.ID,
		StoreID:     source.StoreID,
		CategoryID:  source.CategoryID,
		SKU:         source.SKU,
		Slug:        source.Slug,
		Name:        source.Name,
		Description: source.Description,
		PriceMinor:  source.PriceMinor,
		Currency:    source.Currency,
		Status:      source.Status,
		Attributes:  source.Attributes,
		Images:      append([]string{}, source.Images...),
	}
}

func attributeFacets(request Request, response EngineResponse) ([]AttributeFacet, error) {
	general, err := codeBuckets(response, "attributes")
	if err != nil {
		return nil, err
	}

	byCode := map[string]codeBucket{}

	for _, item := range general {
		byCode[item.Key] = item
	}

	for position, code := range request.selectedCodes() {
		own, err := codeBuckets(response, selectedAggregate+strconv.Itoa(position))
		if err != nil {
			return nil, err
		}

		byCode[code] = codeBucket{Key: code, Label: byCode[code].Label}

		if len(own) > 0 {
			byCode[code] = own[0]
		}
	}

	facets := []AttributeFacet{}

	for code, item := range byCode {
		selected := request.Attributes[code]

		if len(item.Values.Buckets) > maxFacetValues && len(selected) == 0 {
			continue
		}

		facets = append(facets, toFacet(code, item, selected))
	}

	slices.SortFunc(facets, func(a, b AttributeFacet) int { return compareNatural(a.Name, b.Name) })

	return facets, nil
}

func toFacet(code string, item codeBucket, selected []string) AttributeFacet {
	facet := AttributeFacet{Code: code, Name: code, Values: []FacetValue{}}

	if len(item.Label.Buckets) > 0 {
		facet.Name = item.Label.Buckets[0].Key
	}

	present := map[string]bool{}

	for _, value := range item.Values.Buckets {
		present[value.Key] = true
		facet.Values = append(facet.Values, FacetValue{Value: value.Key, Count: value.Count})
	}

	for _, value := range selected {
		if !present[value] {
			facet.Values = append(facet.Values, FacetValue{Value: value})
		}
	}

	slices.SortFunc(facet.Values, func(a, b FacetValue) int { return compareNatural(a.Value, b.Value) })

	return facet
}

func codeBuckets(response EngineResponse, name string) ([]codeBucket, error) {
	var aggregation struct {
		Values struct {
			Codes struct {
				Buckets []codeBucket `json:"buckets"`
			} `json:"codes"`
		} `json:"values"`
	}

	if err := decodeAggregation(response, name, &aggregation); err != nil {
		return nil, err
	}

	return aggregation.Values.Codes.Buckets, nil
}

func decodeAggregation(response EngineResponse, name string, target any) error {
	raw, found := response.Aggregations[name]
	if !found {
		return fmt.Errorf("the engine response has no %q aggregation", name)
	}

	return json.Unmarshal(raw, target)
}
