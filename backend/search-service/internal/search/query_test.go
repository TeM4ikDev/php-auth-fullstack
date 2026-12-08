package search

import (
	"encoding/json"
	"strings"
	"testing"
)

func encode(t *testing.T, value any) string {
	t.Helper()

	body, err := json.Marshal(value)
	if err != nil {
		t.Fatal(err)
	}

	return string(body)
}

func TestEveryFacetIsCountedWithoutItsOwnFilter(t *testing.T) {
	minPrice := int64(100)
	request := Request{StoreID: 1, MinPrice: &minPrice, Attributes: map[string][]string{"brand": {"Apple"}}, Page: 1, PerPage: 20}

	query := BuildQuery(request, []int64{5, 6})
	aggregations := query["aggs"].(clause)
	filterOf := func(name string) string { return encode(t, aggregations[name].(clause)["filter"]) }

	cases := map[string]struct{ absent, present string }{
		"categories": {"categoryId", "priceMinor"},
		"price":      {"priceMinor", "categoryId"},
		"attr_0":     {"facetValues", "categoryId"},
	}

	for name, expected := range cases {
		filter := filterOf(name)

		if strings.Contains(filter, expected.absent) {
			t.Errorf("%s must ignore its own filter: %s", name, filter)
		}

		if !strings.Contains(filter, expected.present) {
			t.Errorf("%s must keep the other filters: %s", name, filter)
		}
	}

	postFilter := encode(t, query["post_filter"])

	for _, field := range []string{"categoryId", "priceMinor", "facetValues"} {
		if !strings.Contains(postFilter, field) {
			t.Errorf("results must be narrowed by %s: %s", field, postFilter)
		}
	}
}

func TestOnlyActiveProductsOfTheStoreAreSearched(t *testing.T) {
	base := encode(t, BuildQuery(Request{StoreID: 7, Page: 1, PerPage: 20}, nil)["query"])

	for _, part := range []string{`"storeId":7`, `"status":"active"`, `"deleted":true`} {
		if !strings.Contains(base, part) {
			t.Errorf("base query misses %s: %s", part, base)
		}
	}
}

func TestTyposAreForgivenInNamesOnly(t *testing.T) {
	text := encode(t, textQuery("iphnoe"))
	expected := encode(t, typoTolerant("name", "iphnoe"))

	if !strings.Contains(text, expected) {
		t.Errorf("the name must be matched with typos: %s", text)
	}

	if count := strings.Count(text, `"fuzziness"`); count != 1 {
		t.Errorf("only the name may be fuzzy, found %d fuzzy clauses: %s", count, text)
	}
}

func TestWildcardsInTheQueryAreLiteral(t *testing.T) {
	if got := escapeWildcard(`50*?\`); got != `50\*\?\\` {
		t.Errorf("unexpected escape: %s", got)
	}
}

func TestSortDefaultsToRelevanceOnlyForTextQueries(t *testing.T) {
	if (Request{Query: "phone"}).effectiveSort() != SortRelevance || (Request{}).effectiveSort() != SortOldest {
		t.Error("unexpected default sort")
	}
}
