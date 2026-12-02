import { createContext, useContext } from "react";
import cartStore from "./cart.store";
import userStore from "./user.store";

export const store = {
    userStore,
    cartStore,
};

export const StoreContext = createContext(store);

export const useStore = () => useContext(StoreContext);
