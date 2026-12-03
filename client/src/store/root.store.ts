import { createContext, useContext } from "react";
import assistantStore from "./assistant.store";
import cartStore from "./cart.store";
import favoritesStore from "./favorites.store";
import userStore from "./user.store";
import viewedStore from "./viewed.store";

export const store = {
    userStore,
    cartStore,
    favoritesStore,
    viewedStore,
    assistantStore,
};

export const StoreContext = createContext(store);

export const useStore = () => useContext(StoreContext);
