import { useEffect, useRef, useState } from "react";
import api from "../api/axios.js";
import { requestError } from "./useResource.js";
import { clearFormErrors, showFieldErrors, validateForm } from "../validation.js";

export default function JournalForm({
    children,
    method = "post",
    url,
    prepare,
    onSaved,
    label,
    confirm,
    secondary = false,
    cooldown = 0,
}) {
    const submitting = useRef(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");
    const [wait, setWait] = useState(0);
    useEffect(() => {
        if (!wait) return;
        const timer = setTimeout(() => setWait(wait - 1), 1000);

        return () => clearTimeout(timer);
    }, [wait]);

    async function submit(event) {
        event.preventDefault();

        if (submitting.current || wait) return;
        const form = event.currentTarget;

        if (!validateForm(form) || (confirm && !window.confirm(confirm))) return;
        const fields = new FormData(form);
        submitting.current = true;
        setBusy(true);
        setError("");

        try {
            const { data } = await api.request({
                method,
                url,
                data: prepare ? prepare(fields) : Object.fromEntries(fields),
            });
            form.reset();
            setWait(cooldown);
            onSaved(data);
        } catch (failure) {
            setError(requestError(failure));
            showFieldErrors(form, failure.response?.data?.errors);

            if (failure.response?.status === 429) {
                const seconds = Number(failure.response.headers["retry-after"]);
                setWait(Number.isFinite(seconds) ? Math.min(300, Math.max(1, seconds)) : 60);
            }
        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }

    return (
        <form
            noValidate
            onSubmit={submit}
            onInput={(event) => {
                clearFormErrors(event.currentTarget);
                setError("");
            }}
        >
            <fieldset disabled={busy || wait > 0}>
                {children}
                {error && (
                    <p
                        className="field-error"
                        role="alert"
                    >
                        {error}
                    </p>
                )}
                <button
                    type="submit"
                    className={secondary ? "quiet" : "primary"}
                >
                    {busy ? "Saving…" : wait ? `Try again in ${wait}s` : label}
                </button>
            </fieldset>
        </form>
    );
}
