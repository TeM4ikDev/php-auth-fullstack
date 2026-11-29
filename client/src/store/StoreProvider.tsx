import { store, StoreContext } from "@/store/root.store";
import type { ReactNode } from "react";

export const StoreProvider = ({ children }: { children: ReactNode }) => (
    <StoreContext.Provider value={store}>{children}</StoreContext.Provider>
);
