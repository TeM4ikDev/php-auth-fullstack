import { createContext } from "react";
import type { IStore } from "../../types/catalog";

type StoreScopeContextType = {
  storeId: number | null;
  setStoreId: (storeId: number) => void;
  stores: IStore[];
  isLoading: boolean;
  reload: () => void;
};

export const StoreScopeContext = createContext<StoreScopeContextType>({} as StoreScopeContextType);
