import { AuthLayout } from "@/components/layout/AuthLayout";
import { Loader } from "@/components/layout/Loader";
import { Button } from "@/components/ui/Button";
import { useVerifyEmail } from "@/hooks/useVerifyEmail";
import { useSearchParams } from "react-router-dom";

export const VerifyEmailPage = () => {
    const [searchParams] = useSearchParams();
    const state = useVerifyEmail(searchParams.get("token"));

    if (state.status === "loading") {
        return (
            <AuthLayout title="Confirming your email" lead="This takes a few seconds.">
                <Loader />
            </AuthLayout>
        );
    }

    return (
        <AuthLayout
            title={state.status === "success" ? "Email confirmed" : "Email not confirmed"}
            lead={state.status === "success" ? "Your account is active. You can sign in now." : state.error}
        >
            <Button text="Go to sign in" routeKey="LOGIN" />
        </AuthLayout>
    );
};
