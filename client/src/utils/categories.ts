import type { ICategoryNode } from "@/types/catalog";

/** Дерево в плоский список, дети идут сразу за родителем */
export const flattenCategories = (nodes: ICategoryNode[]): ICategoryNode[] =>
    nodes.flatMap((node) => [node, ...flattenCategories(node.children)]);

/** Цепочка от корня до категории; пустая, если такой категории в дереве нет */
export const findCategoryPath = (nodes: ICategoryNode[], id: number): ICategoryNode[] => {
    for (const node of nodes) {
        if (node.id === id) return [node];

        const tail = findCategoryPath(node.children, id);
        if (tail.length > 0) return [node, ...tail];
    }

    return [];
};
