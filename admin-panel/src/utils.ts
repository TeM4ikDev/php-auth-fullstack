export const formatDate = (iso: string | null | undefined): string => (iso ? new Date(iso).toLocaleDateString() : "—");

export const formatDateTime = (iso: string | null | undefined): string => (iso ? new Date(iso).toLocaleString() : "—");

export const clickableRow = (onOpen: () => void) => ({
  onClick: onOpen,
  onKeyDown: (event: { key: string; target: unknown; currentTarget: unknown }) => {
    if (event.key === "Enter" && event.target === event.currentTarget) onOpen();
  },
  tabIndex: 0,
  style: { cursor: "pointer" },
});

export const sortByPosition = <T extends { position: number }>(nodes: T[]): T[] => nodes.slice().sort((a, b) => a.position - b.position);
