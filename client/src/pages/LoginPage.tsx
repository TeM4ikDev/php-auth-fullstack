import { AuthLayout } from "@/components/layout/AuthLayout";
import { Button } from "@/components/ui/Button";
import { Field } from "@/components/ui/Field";
import { Input } from "@/components/ui/Input";
import { useStore } from "@/store/root.store";
import { RoutesConfig } from "@/types/pagesConfig";
import { getErrorMessage } from "@/utils/handleError";
import { observer } from "mobx-react-lite";
import { useState, type FormEvent } from "react";
import { Link, Navigate, useLocation } from "react-router-dom";
import { toast } from "react-toastify";

export const LoginPage = observer(() => {
    const { userStore } = useStore();
    const location = useLocation();
    // ProtectedRoute передаёт сюда страницу, с которой гостя отправили входить
    const returnTo = (location.state as { from?: string } | null)?.from ?? RoutesConfig.PROFILE.path;

    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [loading, setLoading] = useState(false);

    // срабатывает и после входа, и если уже вошедший открыл /login
    if (userStore.isAuth) {
        return <Navigate to={returnTo} replace />;
    }

    const handleSubmit = async (e: FormEvent) => {
        e.preventDefault();
        setLoading(true);

        try {
            await userStore.signIn({ email: email.trim(), password });
            toast.success("Signed in");
        } catch (error) {
            toast.error(getErrorMessage(error, "Failed to sign in"));
        } finally {
            setLoading(false);
        }
    };

    return (
        <AuthLayout
            title="Sign in"
            lead="Use the email you registered with to open your account."
            ticket={
                <>
                    No account yet?{" "}
                    <Link to={RoutesConfig.REGISTER.path} className="underline">
                        Create one
                    </Link>
                </>
            }
        >
            <form onSubmit={handleSubmit} className="flex flex-col gap-4">
                <Field label="Email">
                    <Input type="email" name="email" autoComplete="email" autoFocus value={email} onChange={(e) => setEmail(e.target.value)} isRequired />
                </Field>
                <Field label="Password">
                    <Input type="password" name="password" autoComplete="current-password" value={password} onChange={(e) => setPassword(e.target.value)} isRequired />
                </Field>

                <Button text="Sign in" formSubmit loading={loading} disabled={!email.trim() || !password} />
            </form>
        </AuthLayout>
    );
});
