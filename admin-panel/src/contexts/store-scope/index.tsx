import { type PropsWithChildren, createContext, useEffect, useMemo, useState } from "react";
import { request } from "../../providers/http";
import type { IStore } from "../../types/catalog";

const SELECTED_STORE_KEY = "catalogSelectedStoreId";

type StoreScopeContextType = {
  storeId: number | null;
  setStoreId: (storeId: number) => void;
  stores: IStore[];
  isLoading: boolean;
  reload: () => void;
};

export const StoreScopeContext = createContext<StoreScopeContextType>({} as StoreScopeContextType);

/** Все ресурсы Catalog (кроме stores) требуют явный storeId — он держится тут, а не в URL каждой страницы. */
export const StoreScopeProvider: React.FC<PropsWithChildren> = ({ children }) => {
  const [stores, setStores] = useState<IStore[]>([]);
  const [storeId, setStoreIdState] = useState<number | null>(() => {
    const saved = localStorage.getItem(SELECTED_STORE_KEY);

    return saved ? Number(saved) : null;
  });
  const [isLoading, setIsLoading] = useState(true);
  const [reloadToken, setReloadToken] = useState(0);

  useEffect(() => {
    let cancelled = false;

    setIsLoading(true);

    request<{ data: IStore[] }>("catalog/admin/stores")
      .then(({ data }) => {
        if (cancelled) return;

        setStores(data);

        if (data.length > 0 && !data.some((store) => store.id === storeId)) {
          setStoreIdState(data[0].id);
        }
      })
      .catch(() => {
        if (!cancelled) setStores([]);
      })
      .finally(() => {
        if (!cancelled) setIsLoading(false);
      });

    return () => {
      cancelled = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [reloadToken]);

  const setStoreId = (id: number) => {
    setStoreIdState(id);
    localStorage.setItem(SELECTED_STORE_KEY, String(id));
  };

  const value = useMemo(
    () => ({ storeId, setStoreId, stores, isLoading, reload: () => setReloadToken((token) => token + 1) }),
    [storeId, stores, isLoading],
  );

  return <StoreScopeContext.Provider value={value}>{children}</StoreScopeContext.Provider>;
};
