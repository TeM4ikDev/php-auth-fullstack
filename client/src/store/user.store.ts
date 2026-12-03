import { authService } from "@/services/auth.service";
import { profileService } from "@/services/profile.service";
import { userService } from "@/services/user.service";
import type {
    IChangePasswordPayload,
    ILoginPayload,
    IRegisterPayload,
    IUpdateProfilePayload,
    IUser,
} from "@/types/auth";
import {
    getRefreshTokenFromLocalStorage,
    getTokenFromLocalStorage,
    removeTokenFromLocalStorage,
    setRefreshTokenToLocalStorage,
    setTokenToLocalStorage,
} from "@/utils/localstorage";
import { makeAutoObservable, runInAction } from "mobx";
import assistantStore from "./assistant.store";

class UserStore {
    user: IUser | null = null;
    isAuth: boolean = false;
    isLoading: boolean = true;
    updateTrigger: boolean = false;

    constructor() {
        makeAutoObservable(this);
        this.checkAuth();
    }

    checkAuth = async () => {
        if (!getTokenFromLocalStorage()) {
            this.logout();
            return;
        }

        this.isLoading = true;

        try {
            const user = await userService.getMe();
            runInAction(() => this.login(user));
        } catch (error) {
            console.error("Failed to fetch profile:", error);
            runInAction(() => this.logout());
        }
    };

    signIn = async (payload: ILoginPayload) => {
        const { accessToken, refreshToken, user } = await authService.login(payload);
        setTokenToLocalStorage(accessToken);
        setRefreshTokenToLocalStorage(refreshToken);
        runInAction(() => this.login(user));
    };

    signUp = async (payload: IRegisterPayload) => {
        await authService.register(payload);
    };

    updateProfile = async (payload: IUpdateProfilePayload) => {
        const user = await profileService.update(payload);
        runInAction(() => {
            this.user = user;
        });
    };

    changePassword = async (payload: IChangePasswordPayload) => {
        await profileService.changePassword(payload);
    };

    deleteAccount = async () => {
        await profileService.remove();
        runInAction(() => this.logout());
    };

    signOut = async () => {
        try {
            await authService.logout(getRefreshTokenFromLocalStorage());
        } catch (error) {
            console.error("Failed to revoke the session on the server:", error);
        } finally {
            this.logout();
        }
    };

    login(userData: IUser) {
        this.user = userData;
        this.isAuth = true;
        this.isLoading = false;
    }

    logout() {
        removeTokenFromLocalStorage();
        assistantStore.clear();
        this.isAuth = false;
        this.user = null;
        this.isLoading = false;
    }

    setLoading(loading: boolean) {
        this.isLoading = loading;
    }

    updateData() {
        this.updateTrigger = !this.updateTrigger;
    }

    get userRole() {
        return this.user?.role;
    }
}

export default new UserStore();
