import { Button } from "@/components/ui/Button";
import { Field } from "@/components/ui/Field";
import { Input } from "@/components/ui/Input";
import { useStore } from "@/store/root.store";
import type { IUser } from "@/types/auth";
import { getErrorMessage } from "@/utils/handleError";
import { useState, type FormEvent } from "react";
import { toast } from "react-toastify";

export const ProfileDetailsForm = ({ user }: { user: IUser }) => {
    const { userStore } = useStore();
    const [name, setName] = useState(user.name);
    const [phone, setPhone] = useState(user.phone ?? "");
    const [saving, setSaving] = useState(false);

    const changed = name.trim() !== user.name || phone.trim() !== (user.phone ?? "");
    const canSave = !!name.trim() && changed;

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        if (!canSave) return;

        setSaving(true);

        try {
            await userStore.updateProfile({ name: name.trim(), phone: phone.trim() || null, email: user.email });
            toast.success("Changes saved");
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to save changes"));
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={handleSubmit} className="flex flex-col items-start gap-4">
            <Field label="Name">
                <Input name="name" autoComplete="name" value={name} onChange={(e) => setName(e.target.value)} isRequired />
            </Field>
            <Field label="Email">
                <Input type="email" name="email" autoComplete="email" value={user.email} disabled />
                <span className="text-xs font-normal text-text-secondary">The email you sign in with cannot be changed here.</span>
            </Field>
            <Field label="Phone">
                <Input type="tel" name="phone" autoComplete="tel" value={phone} onChange={(e) => setPhone(e.target.value)} />
            </Field>

            <Button text="Save changes" formSubmit widthMin loading={saving} disabled={!canSave} />
        </form>
    );
};
