import { useState } from "react";
import api from "../api/axios.js";
import { requestError } from "./useResource.js";

export default function JournalForm({
  children,
  method = "post",
  url,
  prepare,
  onSaved,
  label,
  confirm,
  secondary = false,
}) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  async function submit(event) {
    event.preventDefault();
    if (busy || (confirm && !window.confirm(confirm))) return;
    const form = event.currentTarget;
    const fields = new FormData(form);
    setBusy(true);
    setError("");
    try {
      const { data } = await api.request({
        method,
        url,
        data: prepare ? prepare(fields) : Object.fromEntries(fields),
      });
      form.reset();
      onSaved(data);
    } catch (failure) {
      setError(requestError(failure));
    } finally {
      setBusy(false);
    }
  }
  return (
    <form onSubmit={submit}>
      <fieldset disabled={busy}>
        {children}
        {error && (
          <p className="field-error" role="alert">
            {error}
          </p>
        )}
        <button type="submit" className={secondary ? "quiet" : "primary"}>
          {busy ? "Saving…" : label}
        </button>
      </fieldset>
    </form>
  );
}
