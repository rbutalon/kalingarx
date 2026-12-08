import { useRef, useState } from "react";
import api from "../api/axios.js";
import { requestError } from "./useResource.js";

import { dateLabel, timeLabel } from "./format.js";

function DoseRow({ dose, patient, refresh, showDate, timezone }) {
    const submitting = useRef(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState("");

    async function record(status) {
        if (submitting.current || !patient || dose.status !== "pending") return;
        submitting.current = true;
        setBusy(true);
        setError("");

        try {
            await api.patch("/doses/" + dose.id, { status });
            refresh();
        } catch (failure) {
            setError(requestError(failure));
        } finally {
            submitting.current = false;
            setBusy(false);
        }
    }

    return (
        <li className="dose-row">
            <div className="when">
                {showDate && <small>{dateLabel(dose.due_date)}</small>}
                {timeLabel(dose.due_time)}
            </div>
            <div className="dose-name">
                <strong>{dose.medication_name}</strong>
                <small>{dose.dosage}</small>
                {dose.logged_at && (
                    <small>
                        Recorded{" "}
                        {new Intl.DateTimeFormat("en", {
                            dateStyle: "medium",
                            timeStyle: "short",
                            timeZone: timezone,
                        }).format(new Date(dose.logged_at))}
                    </small>
                )}
            </div>
            <div className="dose-actions">
                <span className={"status " + dose.status}>{dose.status}</span>
                {patient && dose.status === "pending" && (
                    <div className="buttons">
                        <button
                            className="primary"
                            disabled={busy}
                            onClick={() => record("taken")}
                        >
                            Mark taken
                        </button>
                        <button
                            className="quiet"
                            disabled={busy}
                            onClick={() => record("missed")}
                        >
                            Mark missed
                        </button>
                    </div>
                )}
                {error && (
                    <small
                        role="alert"
                        className="field-error"
                    >
                        {error}
                    </small>
                )}
            </div>
        </li>
    );
}

export default function Doses({ rows, empty, ...props }) {
    if (!rows.length) return <p className="empty">{empty}</p>;

    return (
        <ul className="ledger">
            {rows.map((dose) => (
                <DoseRow
                    key={dose.id}
                    dose={dose}
                    {...props}
                />
            ))}
        </ul>
    );
}
