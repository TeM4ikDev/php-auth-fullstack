import { check } from "k6";
import http from "k6/http";

const BASE_URL = __ENV.BASE_URL || "https://search-nginx";
const STORE_ID = Number(__ENV.STORE_ID || 1);
const VUS = Number(__ENV.VUS || 20);
const HOLD = __ENV.HOLD || "1m";

const QUERIES = ["phone", "laptop", "shirt", "watch", "bag", "iphone", "red", "SKU", "zzzz"];
const SORTS = ["", "price_asc", "price_desc", "newest", "name"];

export const options = {
    insecureSkipTLSVerify: true,
    summaryTrendStats: ["avg", "med", "p(95)", "p(99)", "max"],
    scenarios: {
        search: {
            executor: "ramping-vus",
            startVUs: 1,
            stages: [
                { duration: "20s", target: VUS },
                { duration: HOLD, target: VUS },
                { duration: "10s", target: 0 },
            ],
        },
    },
    thresholds: {
        http_req_failed: ["rate<0.01"],
        http_req_duration: ["p(95)<500", "p(99)<1000"],
    },
};

const pick = (items) => items[Math.floor(Math.random() * items.length)];

const encode = (params) => params.map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`).join("&");

export function setup() {
    const response = http.get(`${BASE_URL}/api/search?storeId=${STORE_ID}`);
    const facets = response.json("facets");

    return {
        categories: facets.categories.map((category) => category.id),
        attributes: facets.attributes.flatMap((facet) => facet.values.slice(0, 5).map((entry) => [facet.code, entry.value])),
    };
}

const scenarios = [
    () => [["q", pick(QUERIES)]],
    (data) => [["categoryIds[]", pick(data.categories)], ["sort", pick(SORTS)]],
    (data) => {
        const [code, value] = pick(data.attributes);

        return [[`attr[${code}][]`, value]];
    },
    (data) => [["q", pick(QUERIES)], ["categoryIds[]", pick(data.categories)], ["inStock", "1"]],
    () => [["minPrice", "1000"], ["maxPrice", "50000"], ["page", String(1 + Math.floor(Math.random() * 5))]],
];

export default function (data) {
    const params = [["storeId", String(STORE_ID)], ...pick(scenarios)(data).filter(([, value]) => value !== "")];
    const response = http.get(`${BASE_URL}/api/search?${encode(params)}`, { tags: { name: "search" } });

    check(response, { "status is 200": (result) => result.status === 200 });
}
