import { AuthLayout } from "@/components/layout/AuthLayout";
import { Button } from "@/components/ui/Button";
import { Field } from "@/components/ui/Field";
import { Input } from "@/components/ui/Input";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { getErrorMessage } from "@/utils/handleError";
import { getPasswordError, MIN_PASSWORD_LENGTH } from "@/utils/password";
import { observer } from "mobx-react-lite";
import { useState, type FormEvent } from "react";
import { Link, Navigate } from "react-router-dom";
import { toast } from "react-toastify";

export const RegisterPage = observer(() => {
    const { userStore } = useStore();

    const [name, setName] = useState("");
    const [phone, setPhone] = useState("");
    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [loading, setLoading] = useState(false);
    const [registered, setRegistered] = useState(false);

    const passwordError = getPasswordError(password);
    const canSubmit = !!name.trim() && !!email.trim() && !!password && !passwordError;

    if (userStore.isAuth) {
        return <Navigate to={RoutesConfig.PROFILE.path} replace />;
    }

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        if (!canSubmit) return;

        setLoading(true);

        try {
            await userStore.signUp({
                name: name.trim(),
                phone: phone.trim() || undefined,
                email: email.trim(),
                password,
            });
            setRegistered(true);
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to create the account"));
        } finally {
            setLoading(false);
        }
    };

    if (registered) {
        return (
            <AuthLayout
                title="Check your email"
                lead={
                    <>
                        We sent a confirmation link to <b>{email.trim()}</b>. Open it to activate your account, then sign in.
                    </>
                }
            >
                <Button text="Go to sign in" routeKey="LOGIN" />
            </AuthLayout>
        );
    }

    return (
        <AuthLayout
            title="Create account"
            lead="We will email you a link to confirm the address before you can sign in."
            ticket={
                <>
                    Already registered?{" "}
                    <Link to={RoutesConfig.LOGIN.path} className="underline">
                        Sign in
                    </Link>
                </>
            }
        >
            <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                <Field label="Name">
                    <Input name="name" autoComplete="name" autoFocus value={name} onChange={(e) => setName(e.target.value)} isRequired />
                </Field>
                <Field label="Email">
                    <Input type="email" name="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} isRequired />
                </Field>
                <Field label="Phone (optional)">
                    <Input type="tel" name="phone" autoComplete="tel" value={phone} onChange={(e) => setPhone(e.target.value)} />
                </Field>
                <Field label="Password">
                    <Input
                        type="password"
                        name="password"
                        autoComplete="new-password"
                        placeholder={`At least ${MIN_PASSWORD_LENGTH} characters`}
                        value={password}
                        onChange={(e) => setPassword(e.target.value)}
                        error={passwordError}
                        isRequired
                    />
                </Field>

                <Button text="Create account" formSubmit loading={loading} disabled={!canSubmit} />
            </form>
        </AuthLayout>
    );
});
