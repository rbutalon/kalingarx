import { useRef, useState } from "react";
import Icon from "../components/Icon.jsx";
import api from "../api/axios.js";
import { requestError } from "./useResource.js";

const events = {
    reminder: { icon: "clock", label: "View schedule", path: "/dashboard" },
    plan: {
        icon: "medication",
        label: "View medications",
        path: "/journal/medications",
    },
    dose: {
        icon: "history",
        label: "View dose history",
        path: "/journal/history",
    },
    access: { icon: "team", label: "Open journal", path: "/dashboard" },
};

export function NotificationBell({ unread, pending, current, refresh }) {
    const count = unread + pending;
    const label = [
        "Notifications",
        unread && unread + " unread",
        pending && pending + " pending care team requests",
    ]
        .filter(Boolean)
        .join(", ");

    return (
        <a
            className="notification-bell"
            href="/journal/notifications"
            aria-label={label}
            aria-current={current ? "page" : undefined}
            onClick={refresh}
            title={label}
        >
            <Icon
                name="bell"
                size={22}
            />
            {count > 0 && <span aria-hidden="true">{count > 99 ? "99+" : count}</span>}
        </a>
    );
}

export default function Notifications({ inbox, page, changePage, caregiver }) {
    const submitting = useRef(false);
    const [pending, setPending] = useState(false);
    const [error, setError] = useState("");
    const [feedback, setFeedback] = useState("");

    async function read(id) {
        if (submitting.current) return;
        submitting.current = true;
        setPending(true);
        setError("");

        try {
            await api.patch(id ? "/notifications/" + id + "/read" : "/notifications/read-all");
            inbox.refresh();
        } catch (failure) {
            setError(requestError(failure));
        } finally {
            submitting.current = false;
            setPending(false);
        }
    }

    async function savePreference(input) {
        if (submitting.current) return;
        const email = input.type === "checkbox";
        const values = email
            ? { email_enabled: input.checked }
            : { reminder_window: Number(input.value) };

        if (!email && !inbox.data.window_options.includes(values.reminder_window)) {
            input.value = inbox.data.reminder_window;
            setError("Choose one of the available reminder times.");

            return;
        }
        submitting.current = true;
        setPending(true);
        setError("");
        setFeedback("");

        try {
            await api.put("/notifications/preferences", values);
            setFeedback(email ? "Email preference saved." : "Reminder timing saved.");
            inbox.refresh();
        } catch (failure) {
            if (email) input.checked = inbox.data.email_enabled;
            else input.value = inbox.data.reminder_window;
            setError(requestError(failure));
        } finally {
            submitting.current = false;
            setPending(false);
        }
    }

    if (inbox.error)
        return (
            <div role="alert">
                {inbox.error}{" "}
                <button
                    className="quiet"
                    onClick={inbox.refresh}
                >
                    Try again
                </button>
            </div>
        );

    if (!inbox.data) return <p role="status">Loading notifications…</p>;
    const { entries, unread } = inbox.data;

    return (
        <section
            className="content-sheet inbox"
            aria-label="Journal inbox"
        >
            <div className="inbox-heading">
                <div>
                    <h2>Journal inbox</h2>
                    <p aria-live="polite">{unread ? unread + " unread" : "All caught up"}</p>
                </div>
                {unread > 0 && (
                    <button
                        type="button"
                        className="quiet"
                        disabled={pending}
                        onClick={() => read()}
                    >
                        Mark all as read
                    </button>
                )}
            </div>
            <details className="delivery-settings">
                <summary>Notification settings</summary>
                <label className="email-option">
                    <input
                        type="checkbox"
                        key={String(inbox.data.email_enabled)}
                        disabled={pending}
                        defaultChecked={inbox.data.email_enabled}
                        onChange={(e) => savePreference(e.currentTarget)}
                    />
                    Also send updates by email
                </label>
                {!caregiver && (
                    <label className="window-setting">
                        How late can a dose reminder arrive?
                        <select
                            key={inbox.data.reminder_window}
                            disabled={pending}
                            defaultValue={inbox.data.reminder_window}
                            onChange={(e) => savePreference(e.currentTarget)}
                        >
                            {inbox.data.window_options.map((minutes) => (
                                <option
                                    value={minutes}
                                    key={minutes}
                                >
                                    Up to {minutes} minutes after the scheduled time
                                </option>
                            ))}
                        </select>
                        <span className="explain">
                            If the reminder service starts late, it can still create one
                            reminder for a pending dose during this time.
                        </span>
                    </label>
                )}
                <p role="status">{feedback}</p>
            </details>
            {error && (
                <p
                    className="field-error"
                    role="alert"
                >
                    {error}
                </p>
            )}
            {!entries.data.length && (
                <p className="empty">
                    {caregiver
                        ? "Care team invitations and dose updates from linked patients will appear here."
                        : "Your scheduled dose reminders and caregiver updates will appear here."}
                </p>
            )}
            <ul className="inbox-list">
                {entries.data.map((entry) => {
                    const event = events[entry.kind];

                    return (
                        <li
                            key={entry.id}
                            className={entry.read_at ? "" : "unread"}
                        >
                            <span className="event-icon">
                                <Icon name={event.icon} />
                            </span>
                            <div className="event-copy">
                                <div className="event-title">
                                    <h3>{entry.title}</h3>
                                    {!entry.read_at && <small>Unread</small>}
                                </div>
                                <p>{entry.message}</p>
                                <time dateTime={entry.created_at}>
                                    {new Intl.DateTimeFormat(undefined, {
                                        dateStyle: "medium",
                                        timeStyle: "short",
                                    }).format(new Date(entry.created_at))}
                                </time>
                                <div className="event-actions">
                                    <a
                                        href={
                                            event.path +
                                            (caregiver ? "?patient=" + entry.patient_id : "")
                                        }
                                    >
                                        {event.label}{" "}
                                        <Icon
                                            name="arrow"
                                            size={15}
                                        />
                                    </a>
                                    {!entry.read_at && (
                                        <button
                                            type="button"
                                            disabled={pending}
                                            onClick={() => read(entry.id)}
                                        >
                                            Mark as read
                                        </button>
                                    )}
                                </div>
                            </div>
                        </li>
                    );
                })}
            </ul>
            {(page > 1 || entries.next_page_url) && (
                <div className="buttons">
                    <button
                        className="quiet"
                        disabled={page === 1}
                        onClick={() => changePage(page - 1)}
                    >
                        Previous
                    </button>
                    <span>Page {page}</span>
                    <button
                        className="quiet"
                        disabled={!entries.next_page_url}
                        onClick={() => changePage(page + 1)}
                    >
                        Next
                    </button>
                </div>
            )}
        </section>
    );
}
