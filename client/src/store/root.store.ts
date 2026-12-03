import { createContext, useContext } from "react";
import assistantStore from "./assistant.store";
import cartStore from "./cart.store";
import userStore from "./user.store";

export const store = {
    userStore,
    cartStore,
    assistantStore,
};

export const StoreContext = createContext(store);

export const useStore = () => useContext(StoreContext);
