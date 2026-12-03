import type { AccessControlProvider } from "@refinedev/core";
import { authProvider } from "./auth";
import { UserRoles } from "../types";

const RESOURCE_ROLES: Record<string, string[]> = {
  users: [UserRoles.Admin],
  orders: [UserRoles.Admin, UserRoles.Analyst],
  notifications: [UserRoles.Admin, UserRoles.Analyst],
  analytics: [UserRoles.Admin, UserRoles.Analyst],
  stores: [UserRoles.Admin],
  categories: [UserRoles.Admin],
  attributes: [UserRoles.Admin],
  products: [UserRoles.Admin],
};

export const accessControlProvider: AccessControlProvider = {
  can: async ({ resource }) => {
    const allowedRoles = resource ? RESOURCE_ROLES[resource] : undefined;

    if (!allowedRoles) {
      return { can: true };
    }

    const role = await authProvider.getPermissions?.();

    return { can: typeof role === "string" && allowedRoles.includes(role) };
  },
};
