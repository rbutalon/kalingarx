import { useRef, useState } from "react";
import api from "../api/axios.js";
import { requestError } from "../journal/useResource.js";
import {
    clearFormErrors,
    showFieldErrors,
    validateForm,
    validResetLink,
} from "../validation.js";

export default function PasswordRecovery({ resetting }) {
    const submitting = useRef(false);
    const [busy, setBusy] = useState(false);
    const [done, setDone] = useState(false);
    const [error, setError] = useState("");
    const [rejected, setRejected] = useState(false);
    const params = new URLSearchParams(window.location.hash.slice(1));
    const invalid = resetting && (rejected || !validResetLink(params));

    async function submit(event) {
        event.preventDefault();

        if (submitting.current || invalid) return;
        const form = event.currentTarget;

        if (!validateForm(form)) return;
        const values = Object.fromEntries(new FormData(form));

        if (resetting) {
            values.token = params.get("token");
            values.email = params.get("email").trim().toLowerCase();
        }
        submitting.current = true;
        setBusy(true);
        setError("");

        try {
            await api.get("/session");
            await api.post(resetting ? "/reset-password" : "/forgot-password", values);

            if (resetting) window.history.replaceState(null, "", "/reset-password");
            setDone(true);
        } catch (failure) {
            setError(requestError(failure));
            showFieldErrors(form, failure.response?.data?.errors);

            if (resetting && failure.response?.data?.errors?.token) setRejected(true);
        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }

    if (done)
        return (
            <>
                <p
                    className="intro"
                    role="status"
                >
                    {resetting
                        ? "Password updated. Sign in with your new password."
                        : "If an account uses that email, you’ll receive a reset link. Check your inbox and spam folder."}
                </p>
                <a
                    className="button-link"
                    href="/login"
                >
                    Back to sign in
                </a>
            </>
        );

    return (
        <>
            {invalid ? (
                <p role="alert">
                    This link is invalid or expired. Request another password reset email.
                </p>
            ) : (
                <form
                    noValidate
                    onSubmit={submit}
                    onInput={(event) => {
                        clearFormErrors(event.currentTarget);
                        setError("");
                    }}
                >
                    <fieldset disabled={busy}>
                        {resetting ? (
                            <>
                                <p className="intro">
                                    Choose a new password for {params.get("email")}.
                                </p>
                                <div className="field">
                                    <label htmlFor="new-password">New password</label>
                                    <input
                                        id="new-password"
                                        name="password"
                                        required
                                        type="password"
                                        autoComplete="new-password"
                                        minLength={8}
                                        maxLength={72}
                                    />
                                </div>
                                <div className="field">
                                    <label htmlFor="confirm-password">
                                        Confirm new password
                                    </label>
                                    <input
                                        id="confirm-password"
                                        name="password_confirmation"
                                        required
                                        type="password"
                                        autoComplete="new-password"
                                        minLength={8}
                                        maxLength={72}
                                    />
                                </div>
                            </>
                        ) : (
                            <>
                                <p className="intro">
                                    Enter your account email to request a link. The link expires
                                    in one hour.
                                </p>
                                <div className="field">
                                    <label htmlFor="email">Email address</label>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        autoComplete="email"
                                        maxLength={255}
                                        required
                                    />
                                </div>
                            </>
                        )}
                        {error && (
                            <p
                                className="field-error"
                                role="alert"
                            >
                                {error}
                            </p>
                        )}
                        <button
                            className="action"
                            type="submit"
                        >
                            {busy
                                ? "Please wait…"
                                : resetting
                                  ? "Save new password"
                                  : "Send reset link"}
                        </button>
                    </fieldset>
                </form>
            )}
            {resetting && (
                <a
                    className="recovery-link"
                    href="/forgot-password"
                >
                    Request a new link
                </a>
            )}
            <p className="switch">
                <a href="/login">Back to sign in</a>
            </p>
        </>
    );
}
