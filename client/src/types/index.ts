export const UserRoles = {
    Customer: 'CUSTOMER',
    Analyst: 'ANALYST',
    Admin: 'ADMIN',
} as const;

export type UserRoles = (typeof UserRoles)[keyof typeof UserRoles];

export const RoleLabels: Record<UserRoles, string> = {
    [UserRoles.Customer]: 'Customer',
    [UserRoles.Analyst]: 'Analyst',
    [UserRoles.Admin]: 'Administrator',
};

export async function onRequest<T>(request: Promise<T>): Promise<T | null> {
    try {
        return await request;
    } catch (err) {
        console.error(err);
        return null;
    }
}
