package search

import (
	"slices"

	"nordshelf/search-service/internal/index"
)

type CategoryCount struct {
	ID       int64  `json:"id"`
	ParentID *int64 `json:"parentId"`
	Name     string `json:"name"`
	Count    int64  `json:"count"`
}

func categoryScope(selected []int64, categories []index.Category) []int64 {
	if len(selected) == 0 {
		return nil
	}

	children := map[int64][]int64{}

	for _, category := range categories {
		if category.ParentID != nil {
			children[*category.ParentID] = append(children[*category.ParentID], category.ID)
		}
	}

	seen := map[int64]bool{}
	queue := slices.Clone(selected)

	for len(queue) > 0 {
		current := queue[0]
		queue = queue[1:]

		if seen[current] {
			continue
		}

		seen[current] = true
		queue = append(queue, children[current]...)
	}

	scope := make([]int64, 0, len(seen))

	for id := range seen {
		scope = append(scope, id)
	}

	slices.Sort(scope)

	return scope
}

func categoryCounts(direct map[int64]int64, categories []index.Category) []CategoryCount {
	byID := map[int64]index.Category{}

	for _, category := range categories {
		byID[category.ID] = category
	}

	totals := map[int64]int64{}

	for id, count := range direct {
		visited := map[int64]bool{}

		for current, found := byID[id]; found && !visited[current.ID]; {
			visited[current.ID] = true
			totals[current.ID] += count

			if current.ParentID == nil {
				break
			}

			current, found = byID[*current.ParentID]
		}
	}

	counts := make([]CategoryCount, 0, len(totals))

	for id, total := range totals {
		category := byID[id]
		counts = append(counts, CategoryCount{ID: id, ParentID: category.ParentID, Name: category.Name, Count: total})
	}

	slices.SortFunc(counts, func(a, b CategoryCount) int {
		if order := compareNatural(a.Name, b.Name); order != 0 {
			return order
		}

		return int(a.ID - b.ID)
	})

	return counts
}
