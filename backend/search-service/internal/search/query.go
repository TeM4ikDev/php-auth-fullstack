package search

import (
	"regexp"
	"slices"
	"strconv"
	"strings"
)

const (
	activeStatus       = "active"
	nameBoost          = 3
	fuzziness          = "AUTO"
	exactPrefixLength  = 1
	maxCategoryBuckets = 10000
	maxAttributeCodes  = 100
	maxFacetValues     = 100
	filterCategory     = "category"
	filterPrice        = "price"
	filterStock        = "stock"
	attributePrefix    = "attr:"
	selectedAggregate  = "attr_"
)

var digitsOnly = regexp.MustCompile(`^\d{1,18}$`)

type clause = map[string]any

type namedFilter struct {
	key    string
	clause clause
}

func BuildQuery(request Request, categoryScope []int64) map[string]any {
	filters := facetFilters(request, categoryScope)
	query := map[string]any{
		"from":             (request.Page - 1) * request.PerPage,
		"size":             request.PerPage,
		"track_total_hits": true,
		"query":            baseQuery(request),
		"sort":             sorting(request),
		"aggs":             aggregations(request, filters),
	}

	if len(filters) > 0 {
		query["post_filter"] = allExcept(filters, "")
	}

	return query
}

func baseQuery(request Request) clause {
	boolQuery := clause{
		"filter": []any{
			term("storeId", request.StoreID),
			term("status", activeStatus),
		},
		"must_not": []any{term("deleted", true)},
	}

	if request.Query != "" {
		boolQuery["must"] = []any{textQuery(request.Query)}
	}

	return clause{"bool": boolQuery}
}

func textQuery(text string) clause {
	should := []any{
		clause{"match_bool_prefix": clause{"name": clause{"query": text, "operator": "and", "boost": nameBoost}}},
		clause{"match": clause{"description": clause{"query": text, "operator": "and"}}},
		typoTolerant("name", text),
		substring("name.sortable", text),
		substring("sku", text),
	}

	if digitsOnly.MatchString(text) {
		if id, err := strconv.ParseInt(text, 10, 64); err == nil {
			should = append(should, term("id", id))
		}
	}

	return clause{"bool": clause{"should": should, "minimum_should_match": 1}}
}

func typoTolerant(field string, text string) clause {
	return clause{"match": clause{field: clause{
		"query":         text,
		"operator":      "and",
		"fuzziness":     fuzziness,
		"prefix_length": exactPrefixLength,
	}}}
}

func substring(field string, text string) clause {
	return clause{"wildcard": clause{field: clause{"value": "*" + escapeWildcard(text) + "*", "case_insensitive": true}}}
}

func escapeWildcard(text string) string {
	return strings.NewReplacer(`\`, `\\`, `*`, `\*`, `?`, `\?`).Replace(text)
}

func facetFilters(request Request, categoryScope []int64) []namedFilter {
	var filters []namedFilter

	if len(categoryScope) > 0 {
		filters = append(filters, namedFilter{filterCategory, clause{"terms": clause{"categoryId": categoryScope}}})
	}

	if request.MinPrice != nil || request.MaxPrice != nil {
		bounds := clause{}

		if request.MinPrice != nil {
			bounds["gte"] = *request.MinPrice
		}

		if request.MaxPrice != nil {
			bounds["lte"] = *request.MaxPrice
		}

		filters = append(filters, namedFilter{filterPrice, clause{"range": clause{"priceMinor": bounds}}})
	}

	if request.InStock != nil {
		filters = append(filters, namedFilter{filterStock, term("inStock", *request.InStock)})
	}

	for _, code := range request.selectedCodes() {
		filters = append(filters, namedFilter{attributePrefix + code, attributeFilter(code, request.Attributes[code])})
	}

	return filters
}

func attributeFilter(code string, values []string) clause {
	return clause{"nested": clause{
		"path": "facetValues",
		"query": clause{"bool": clause{"filter": []any{
			term("facetValues.code", code),
			clause{"terms": clause{"facetValues.value": values}},
		}}},
	}}
}

func allExcept(filters []namedFilter, key string) clause {
	clauses := []any{}

	for _, filter := range filters {
		if filter.key != key {
			clauses = append(clauses, filter.clause)
		}
	}

	if len(clauses) == 0 {
		return clause{"match_all": clause{}}
	}

	return clause{"bool": clause{"filter": clauses}}
}

func aggregations(request Request, filters []namedFilter) clause {
	result := clause{
		"categories": filtered(allExcept(filters, filterCategory), clause{"terms": clause{"field": "categoryId", "size": maxCategoryBuckets}}),
		"price":      filtered(allExcept(filters, filterPrice), clause{"stats": clause{"field": "priceMinor"}}),
		"stock":      filtered(allExcept(filters, filterStock), clause{"filter": term("inStock", true)}),
		"attributes": filtered(allExcept(filters, ""), attributeAggregation(nil)),
	}

	for position, code := range request.selectedCodes() {
		result[selectedAggregate+strconv.Itoa(position)] = filtered(allExcept(filters, attributePrefix+code), attributeAggregation([]string{code}))
	}

	return result
}

func filtered(filter clause, values clause) clause {
	return clause{"filter": filter, "aggs": clause{"values": values}}
}

func attributeAggregation(codes []string) clause {
	terms := clause{"field": "facetValues.code", "size": maxAttributeCodes}

	if codes != nil {
		terms["include"] = slices.Clone(codes)
	}

	return clause{
		"nested": clause{"path": "facetValues"},
		"aggs": clause{"codes": clause{
			"terms": terms,
			"aggs": clause{
				"values": clause{"terms": clause{"field": "facetValues.value", "size": maxFacetValues + 1}},
				"label":  clause{"terms": clause{"field": "facetValues.name", "size": 1}},
			},
		}},
	}
}

func sorting(request Request) []any {
	byID := clause{"id": "asc"}

	switch request.effectiveSort() {
	case SortRelevance:
		return []any{"_score", byID}
	case SortNewest:
		return []any{clause{"id": "desc"}}
	case SortPriceAsc:
		return []any{clause{"priceMinor": "asc"}, byID}
	case SortPriceDesc:
		return []any{clause{"priceMinor": "desc"}, byID}
	case SortName:
		return []any{clause{"name.sortable": "asc"}, byID}
	default:
		return []any{byID}
	}
}

func (r Request) effectiveSort() Sort {
	if r.Sort != "" {
		return r.Sort
	}

	if r.Query != "" {
		return SortRelevance
	}

	return SortOldest
}

func term(field string, value any) clause {
	return clause{"term": clause{field: value}}
}
