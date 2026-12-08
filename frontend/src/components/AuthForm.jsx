import { useRef, useState } from "react";
import api from "../api/axios.js";
import { requestError } from "../journal/useResource.js";
import { clearFormErrors, showFieldErrors, validateForm } from "../validation.js";

function Field({ name, label, type = "text", autoComplete, errors, ...props }) {
    const error = errors[name]?.[0];

    return (
        <div className="field">
            <label htmlFor={name}>{label}</label>
            <input
                id={name}
                name={name}
                type={type}
                autoComplete={autoComplete}
                required
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? name + "-error" : undefined}
                {...props}
            />
            {error && (
                <p
                    id={name + "-error"}
                    className="field-error"
                >
                    {error}
                </p>
            )}
        </div>
    );
}

export default function AuthForm({ registering }) {
    const submitting = useRef(false);
    const [pending, setPending] = useState(false);
    const [errors, setErrors] = useState({});
    const [message, setMessage] = useState("");

    async function submit(event) {
        event.preventDefault();

        if (submitting.current) return;
        const form = event.currentTarget;

        if (!validateForm(form)) return;
        const values = Object.fromEntries(new FormData(form));
        submitting.current = true;
        setPending(true);
        setErrors({});
        setMessage("");

        try {
            // refresh csrf before submitting a form that may have been left open.
            await api.get("/session");
            await api.post(registering ? "/register" : "/login", values);
            const destination = window.location.pathname.startsWith("/journal/")
                ? window.location.pathname
                : "/dashboard";
            window.location.replace(destination);
        } catch (error) {
            const response = error.response;

            if (response?.status === 409) {
                window.location.replace("/dashboard");

                return;
            }

            if (response?.status === 422) {
                const fields = response.data.errors || {};
                setErrors(fields);
                setMessage("Please check the highlighted fields.");
                showFieldErrors(form, fields);
            } else {
                setMessage(requestError(error));
            }
            submitting.current = false;
            setPending(false);
        }
    }

    return (
        <>
            <p className="intro">
                {registering
                    ? "Enter your details to get started."
                    : "Welcome back to your KalingaRx account."}
            </p>
            <form
                noValidate
                onSubmit={submit}
                onInput={(event) => {
                    clearFormErrors(event.currentTarget);
                    setErrors({});
                    setMessage("");
                }}
            >
                <fieldset disabled={pending}>
                    {registering && (
                        <Field
                            name="name"
                            label="Full name"
                            autoComplete="name"
                            errors={errors}
                            maxLength={255}
                        />
                    )}
                    {registering && (
                        <div className="field">
                            <label htmlFor="role">Account type</label>
                            <select
                                id="role"
                                name="role"
                                required
                                defaultValue={
                                    new URLSearchParams(window.location.search).get("role") ===
                                    "caregiver"
                                        ? "caregiver"
                                        : "patient"
                                }
                            >
                                <option value="patient">Patient</option>
                                <option value="caregiver">Family caregiver</option>
                            </select>
                        </div>
                    )}
                    <Field
                        name="email"
                        label="Email address"
                        type="email"
                        autoComplete="username"
                        spellCheck={false}
                        maxLength={255}
                        errors={errors}
                    />
                    <Field
                        name="password"
                        label="Password"
                        type="password"
                        autoComplete={registering ? "new-password" : "current-password"}
                        minLength={registering ? 8 : undefined}
                        maxLength={registering ? 72 : 4096}
                        errors={errors}
                    />
                    {registering ? (
                        <Field
                            name="password_confirmation"
                            label="Confirm password"
                            type="password"
                            autoComplete="new-password"
                            minLength={8}
                            maxLength={72}
                            errors={errors}
                        />
                    ) : (
                        <label className="remember">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                            />{" "}
                            Keep me signed in
                        </label>
                    )}
                    {message && (
                        <p
                            className="field-error"
                            role="alert"
                        >
                            {message}
                        </p>
                    )}
                    <button
                        className="action"
                        type="submit"
                    >
                        {pending ? "Please wait…" : registering ? "Create account" : "Sign in"}
                        <span aria-hidden="true">→</span>
                    </button>
                </fieldset>
            </form>
            {!registering && (
                <a
                    className="recovery-link"
                    href="/forgot-password"
                >
                    Forgot password?
                </a>
            )}
            <p className="switch">
                {registering ? (
                    <>
                        Already have an account? <a href="/login">Sign in</a>
                    </>
                ) : (
                    <>
                        New to KalingaRx? <a href="/register">Create an account</a>
                    </>
                )}
            </p>
        </>
    );
}
