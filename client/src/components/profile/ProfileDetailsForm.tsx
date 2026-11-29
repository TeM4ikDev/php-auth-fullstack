import { Button } from "@/components/ui/Button";
import { Field } from "@/components/ui/Field";
import { Input } from "@/components/ui/Input";
import { useStore } from "@/store/root.store";
import type { IUser } from "@/types/auth";
import { getErrorMessage } from "@/utils/handleError";
import { useState, type FormEvent } from "react";
import { toast } from "react-toastify";

/** Черновик берётся из user один раз; при смене пользователя родитель пересоздаёт форму через key */
export const ProfileDetailsForm = ({ user }: { user: IUser }) => {
    const { userStore } = useStore();
    const [name, setName] = useState(user.name);
    const [phone, setPhone] = useState(user.phone ?? "");
    const [email, setEmail] = useState(user.email);
    const [saving, setSaving] = useState(false);

    const changed = name.trim() !== user.name || phone.trim() !== (user.phone ?? "") || email.trim() !== user.email;
    const canSave = !!name.trim() && !!email.trim() && changed;

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        if (!canSave) return;

        setSaving(true);

        try {
            await userStore.updateProfile({ name: name.trim(), phone: phone.trim() || null, email: email.trim() });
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
                <Input type="email" name="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} isRequired />
            </Field>
            <Field label="Phone">
                <Input type="tel" name="phone" autoComplete="tel" value={phone} onChange={(e) => setPhone(e.target.value)} />
            </Field>

            <Button text="Save changes" formSubmit widthMin loading={saving} disabled={!canSave} />
        </form>
    );
};
