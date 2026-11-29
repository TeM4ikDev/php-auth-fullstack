import { createContext, useContext } from "react";
import userStore from "./user.store";

export const store = {
    userStore,
};

export const StoreContext = createContext(store);

export const useStore = () => useContext(StoreContext);
