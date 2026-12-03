package search

type Sort string

const (
	SortRelevance Sort = "relevance"
	SortOldest    Sort = "oldest"
	SortNewest    Sort = "newest"
	SortPriceAsc  Sort = "price_asc"
	SortPriceDesc Sort = "price_desc"
	SortName      Sort = "name"
)

type Request struct {
	StoreID     int64
	Query       string
	CategoryIDs []int64
	MinPrice    *int64
	MaxPrice    *int64
	InStock     *bool
	Attributes  map[string][]string
	Sort        Sort
	Page        int
	PerPage     int
}

func (s Sort) Known() bool {
	switch s {
	case SortRelevance, SortOldest, SortNewest, SortPriceAsc, SortPriceDesc, SortName:
		return true
	default:
		return false
	}
}

func (r Request) HasCriteria() bool {
	return r.Query != "" || len(r.CategoryIDs) > 0 || r.MinPrice != nil || r.MaxPrice != nil || r.InStock != nil || len(r.Attributes) > 0
}

func (r Request) selectedCodes() []string {
	return sortedKeys(r.Attributes)
}
