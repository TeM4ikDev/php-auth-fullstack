import type { ICategoryNode } from "@/types/catalog";

export const flattenCategories = (nodes: ICategoryNode[]): ICategoryNode[] =>
    nodes.flatMap((node) => [node, ...flattenCategories(node.children)]);

export const findCategoryPath = (nodes: ICategoryNode[], id: number): ICategoryNode[] => {
    for (const node of nodes) {
        if (node.id === id) return [node];

        const tail = findCategoryPath(node.children, id);
        if (tail.length > 0) return [node, ...tail];
    }

    return [];
};
