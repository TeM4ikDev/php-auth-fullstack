import { PageContainer } from "@/components/layout/PageContainer";
import { PasswordForm } from "@/components/profile/PasswordForm";
import { ProfileDetailsForm } from "@/components/profile/ProfileDetailsForm";
import { ProfileSection } from "@/components/profile/ProfileSection";
import { Badge } from "@/components/ui/Badge";
import { Button } from "@/components/ui/Button";
import { Modal } from "@/components/ui/Modal";
import { useStore } from "@/store/root.store";
import { RoleLabels, UserRoles } from "@/types";
import { RoutesConfig } from "@/types/pagesConfig";
import { getErrorMessage } from "@/utils/handleError";
import { observer } from "mobx-react-lite";
import { useState } from "react";
import { Navigate, useNavigate } from "react-router-dom";
import { toast } from "react-toastify";

export const ProfilePage = observer(() => {
    const { userStore } = useStore();
    const { user } = userStore;
    const navigate = useNavigate();

    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);

    if (!user) {
        return <Navigate to={RoutesConfig.LOGIN.path} replace />;
    }

    const handleDelete = async () => {
        setDeleting(true);

        try {
            await userStore.deleteAccount();
            setDeleteOpen(false);
            navigate(RoutesConfig.REGISTER.path, { replace: true });
            toast.success("Account deleted");
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to delete account"));
        } finally {
            setDeleting(false);
        }
    };

    const handleLogout = async () => {
        await userStore.signOut();
        navigate(RoutesConfig.LOGIN.path, { replace: true });
    };

    return (
        <PageContainer itemsStart className="gap-0">
            <div className="mx-auto max-w-3xl">
                <header className="flex flex-col items-start gap-3 py-4 md:py-8">
                    <h1 className="max-w-full text-4xl leading-none font-black tracking-tight wrap-break-word md:text-6xl">{user.name}</h1>
                    <div className="flex flex-wrap items-center gap-3 text-sm font-normal text-text-secondary">
                        <span className="break-all">{user.email}</span>
                        <Badge text={RoleLabels[user.role] ?? user.role} tone={user.role === UserRoles.Admin ? "brand" : "neutral"} />
                    </div>
                </header>

                <ProfileSection title="Your details" description="Your name, the email you sign in with and a phone number.">
                    <ProfileDetailsForm key={user.id} user={user} />
                </ProfileSection>

                <ProfileSection title="Password" description="Enter the current password to set a new one.">
                    <PasswordForm />
                </ProfileSection>

                <ProfileSection title="This device" description="Sign out here when you are using a shared computer.">
                    <Button text="Log out" color="secondary" widthMin onClick={handleLogout} />
                </ProfileSection>

                <ProfileSection title="Delete account" description="Your profile is deactivated and this email can no longer be used to sign in.">
                    <Button text="Delete account" color="danger" widthMin onClick={() => setDeleteOpen(true)} />
                </ProfileSection>
            </div>

            <Modal
                isOpen={deleteOpen}
                setIsOpen={setDeleteOpen}
                title="Delete account?"
                description="Your profile will be deactivated and you will not be able to sign in with this email again."
            >
                <Button text="Delete account" color="danger" loading={deleting} onClick={handleDelete} />
                <Button text="Keep account" color="ghost" onClick={() => setDeleteOpen(false)} />
            </Modal>
        </PageContainer>
    );
});
