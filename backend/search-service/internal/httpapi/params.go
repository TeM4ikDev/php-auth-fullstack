package httpapi

import (
	"net/url"
	"regexp"
	"slices"
	"strconv"
	"strings"
	"unicode/utf8"

	"nordshelf/search-service/internal/search"
)

const (
	defaultPerPage     = 20
	maxPerPage         = 100
	maxResultWindow    = 10000
	maxQueryLength     = 100
	maxCategories      = 50
	maxAttributes      = 20
	maxAttributeValues = 50
	maxValueLength     = 255
)

var (
	categoryKey  = regexp.MustCompile(`^categoryIds(\[\d*\])?$|^categoryId$`)
	attributeKey = regexp.MustCompile(`^attr\[([^\]]+)\](\[\d*\])?$`)
)

type fieldErrors map[string][]string

func (e fieldErrors) add(field string, message string) {
	e[field] = append(e[field], message)
}

func parseRequest(values url.Values) (search.Request, fieldErrors) {
	problems := fieldErrors{}
	request := search.Request{
		Query:   strings.TrimSpace(values.Get("q")),
		Page:    1,
		PerPage: defaultPerPage,
	}

	storeID, ok := positive(values.Get("storeId"))
	if !ok {
		problems.add("storeId", "The storeId field is required and must be a positive integer.")
	}

	request.StoreID = storeID

	if utf8.RuneCountInString(request.Query) > maxQueryLength {
		problems.add("q", "The q field is too long.")
	}

	request.CategoryIDs = parseCategories(values, problems)
	request.Attributes = parseAttributes(values, problems)
	request.MinPrice = parseAmount(values, "minPrice", problems)
	request.MaxPrice = parseAmount(values, "maxPrice", problems)
	request.InStock = parseFlag(values, "inStock", problems)
	parseSort(values, &request, problems)
	parsePaging(values, &request, problems)

	return request, problems
}

func parseCategories(values url.Values, problems fieldErrors) []int64 {
	var ids []int64

	for key, entries := range values {
		if !categoryKey.MatchString(key) {
			continue
		}

		for _, entry := range entries {
			id, ok := positive(entry)
			if !ok {
				problems.add("categoryIds", "Category ids must be positive integers.")

				continue
			}

			ids = append(ids, id)
		}
	}

	slices.Sort(ids)
	ids = slices.Compact(ids)

	if len(ids) > maxCategories {
		problems.add("categoryIds", "Too many categories.")
	}

	return ids
}

func parseAttributes(values url.Values, problems fieldErrors) map[string][]string {
	attributes := map[string][]string{}

	for key, entries := range values {
		match := attributeKey.FindStringSubmatch(key)
		if match == nil {
			continue
		}

		for _, entry := range entries {
			if utf8.RuneCountInString(entry) > maxValueLength {
				problems.add("attr", "An attribute value is too long.")
			} else if entry != "" {
				attributes[match[1]] = append(attributes[match[1]], entry)
			}
		}
	}

	for code, selected := range attributes {
		slices.Sort(selected)
		attributes[code] = slices.Compact(selected)

		if len(attributes[code]) > maxAttributeValues {
			problems.add("attr", "Too many values for one attribute.")
		}
	}

	if len(attributes) > maxAttributes {
		problems.add("attr", "Too many attributes.")
	}

	if len(attributes) == 0 {
		return nil
	}

	return attributes
}

func parseAmount(values url.Values, field string, problems fieldErrors) *int64 {
	raw := values.Get(field)
	if raw == "" {
		return nil
	}

	amount, err := strconv.ParseInt(raw, 10, 64)
	if err != nil || amount < 0 {
		problems.add(field, "The "+field+" field must be a non-negative integer.")

		return nil
	}

	return &amount
}

func parseFlag(values url.Values, field string, problems fieldErrors) *bool {
	raw := values.Get(field)
	if raw == "" {
		return nil
	}

	flag, err := strconv.ParseBool(raw)
	if err != nil {
		problems.add(field, "The "+field+" field must be a boolean.")

		return nil
	}

	return &flag
}

func parseSort(values url.Values, request *search.Request, problems fieldErrors) {
	raw := values.Get("sort")
	if raw == "" {
		return
	}

	if !search.Sort(raw).Known() {
		problems.add("sort", "The selected sort is invalid.")

		return
	}

	request.Sort = search.Sort(raw)
}

func parsePaging(values url.Values, request *search.Request, problems fieldErrors) {
	if raw := values.Get("page"); raw != "" {
		page, ok := positive(raw)
		if !ok || page > maxResultWindow {
			problems.add("page", "The page field must be a positive integer.")
		} else {
			request.Page = int(page)
		}
	}

	if raw := values.Get("perPage"); raw != "" {
		perPage, ok := positive(raw)
		if !ok || perPage > maxPerPage {
			problems.add("perPage", "The perPage field must be between 1 and 100.")
		} else {
			request.PerPage = int(perPage)
		}
	}

	if request.Page*request.PerPage > maxResultWindow {
		problems.add("page", "Only the first 10000 results can be paged through.")
	}
}

func positive(raw string) (int64, bool) {
	value, err := strconv.ParseInt(raw, 10, 64)

	return value, err == nil && value > 0
}
