import { Button } from "@/components/ui/Button";
import { Field } from "@/components/ui/Field";
import { Input } from "@/components/ui/Input";
import { useStore } from "@/store/root.store";
import { getErrorMessage } from "@/utils/handleError";
import { getPasswordError, MIN_PASSWORD_LENGTH } from "@/utils/password";
import { useState, type FormEvent } from "react";
import { toast } from "react-toastify";

export const PasswordForm = () => {
    const { userStore } = useStore();
    const [currentPassword, setCurrentPassword] = useState("");
    const [newPassword, setNewPassword] = useState("");
    const [saving, setSaving] = useState(false);

    const passwordError = getPasswordError(newPassword);
    const canSave = !!currentPassword && !!newPassword && !passwordError;

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        if (!canSave) return;

        setSaving(true);

        try {
            await userStore.changePassword({ currentPassword, newPassword });
            setCurrentPassword("");
            setNewPassword("");
            toast.success("Password changed");
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to change password"));
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={handleSubmit} className="flex flex-col items-start gap-4">
            <Field label="Current password">
                <Input type="password" name="currentPassword" autoComplete="current-password" value={currentPassword} onChange={(e) => setCurrentPassword(e.target.value)} isRequired />
            </Field>
            <Field label="New password">
                <Input
                    type="password"
                    name="newPassword"
                    autoComplete="new-password"
                    placeholder={`At least ${MIN_PASSWORD_LENGTH} characters`}
                    value={newPassword}
                    onChange={(e) => setNewPassword(e.target.value)}
                    error={passwordError}
                    isRequired
                />
            </Field>

            <Button text="Change password" formSubmit widthMin loading={saving} disabled={!canSave} />
        </form>
    );
};
