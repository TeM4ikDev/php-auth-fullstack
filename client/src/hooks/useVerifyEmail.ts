import { AuthService } from "@/services/auth.service";
import { getErrorMessage } from "@/utils/handleError";
import { useEffect, useRef, useState } from "react";

export type VerifyState =
    | { status: "loading" }
    | { status: "success" }
    | { status: "error"; error: string };

/** Подтверждает почту по токену из письма. Токен одноразовый, поэтому запрос уходит ровно один раз */
export const useVerifyEmail = (token: string | null): VerifyState => {
    const [state, setState] = useState<VerifyState>(() =>
        token ? { status: "loading" } : { status: "error", error: "The link has no token. Open it from the email again." }
    );
    const called = useRef(false);

    useEffect(() => {
        if (!token || called.current) return;
        called.current = true;

        AuthService.verifyEmail(token)
            .then(() => setState({ status: "success" }))
            .catch((error) => setState({ status: "error", error: getErrorMessage(error, "Failed to confirm the email") }));
    }, [token]);

    return state;
};
