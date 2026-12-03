package search

import (
	"maps"
	"slices"
	"strings"
	"unicode"
)

func sortedKeys(values map[string][]string) []string {
	return slices.Sorted(maps.Keys(values))
}

func compareNatural(left string, right string) int {
	a := []rune(strings.ToLower(left))
	b := []rune(strings.ToLower(right))
	i, j := 0, 0

	for i < len(a) && j < len(b) {
		if unicode.IsDigit(a[i]) && unicode.IsDigit(b[j]) {
			first, nextI := number(a, i)
			second, nextJ := number(b, j)

			if len(first) != len(second) {
				return len(first) - len(second)
			}

			if first != second {
				return strings.Compare(first, second)
			}

			i, j = nextI, nextJ

			continue
		}

		if a[i] != b[j] {
			return int(a[i]) - int(b[j])
		}

		i++
		j++
	}

	return (len(a) - i) - (len(b) - j)
}

func number(text []rune, start int) (string, int) {
	end := start

	for end < len(text) && unicode.IsDigit(text[end]) {
		end++
	}

	return strings.TrimLeft(string(text[start:end]), "0"), end
}
