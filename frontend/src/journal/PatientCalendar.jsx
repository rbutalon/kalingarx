import { useState } from "react";
import { useResource } from "./useResource.js";
import { dateLabel, timeLabel } from "./format.js";
import "./calendar.css";

const weekdays = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
const monthTitle = new Intl.DateTimeFormat("en", {
    month: "long",
    year: "numeric",
    timeZone: "UTC",
});

function shiftMonth(month, offset) {
    const date = new Date(month + "-01T00:00:00Z");
    date.setUTCMonth(date.getUTCMonth() + offset);

    return date.toISOString().slice(0, 7);
}

export default function PatientCalendar({ today, todaysDoses }) {
    const [selected, setSelected] = useState(today);
    const month = selected.slice(0, 7);
    const first = new Date(month + "-01T00:00:00Z");
    const next = new Date(first);
    next.setUTCMonth(next.getUTCMonth() + 1, 0);
    const resource = useResource("/calendar?month=" + month);
    const entries = Object.groupBy(resource.data || [], (entry) => entry.due_date);
    entries[today] = todaysDoses;
    const days = Array.from(
        { length: next.getUTCDate() },
        (_, i) => month + "-" + String(i + 1).padStart(2, "0"),
    );
    const doses = entries[selected] || [];

    return (
        <section
            className="dose-calendar agenda-panel"
            aria-label="Medication calendar"
        >
            <div className="section-heading">
                <h2>Medication calendar</h2>
                <button
                    className="quiet"
                    onClick={() => setSelected(today)}
                >
                    Today
                </button>
            </div>
            <div className="calendar-layout">
                <div>
                    <div className="calendar-toolbar">
                        <button
                            className="quiet"
                            aria-label="Previous month"
                            onClick={() => setSelected(shiftMonth(month, -1) + "-01")}
                        >
                            ‹
                        </button>
                        <strong aria-live="polite">{monthTitle.format(first)}</strong>
                        <button
                            className="quiet"
                            aria-label="Next month"
                            onClick={() => setSelected(shiftMonth(month, 1) + "-01")}
                        >
                            ›
                        </button>
                    </div>
                    <div className="calendar-grid">
                        {weekdays.map((day) => (
                            <span
                                key={day}
                                className="weekday"
                            >
                                {day}
                            </span>
                        ))}
                        {days.map((date, index) => {
                            const count = entries[date]?.length || 0;

                            return (
                                <button
                                    type="button"
                                    key={date}
                                    style={
                                        index === 0
                                            ? { gridColumnStart: first.getUTCDay() + 1 }
                                            : undefined
                                    }
                                    aria-label={
                                        dateLabel(date) +
                                        (count
                                            ? ", " + count + (count === 1 ? " dose" : " doses")
                                            : "")
                                    }
                                    aria-pressed={date === selected}
                                    aria-current={date === today ? "date" : undefined}
                                    onClick={() => setSelected(date)}
                                >
                                    {index + 1}
                                    {count > 0 && <i aria-hidden="true" />}
                                </button>
                            );
                        })}
                    </div>
                </div>
                <div className="calendar-agenda">
                    <h3>{dateLabel(selected)}</h3>
                    {resource.error ? (
                        <div role="alert">
                            {resource.error}{" "}
                            <button
                                className="quiet"
                                onClick={resource.refresh}
                            >
                                Try again
                            </button>
                        </div>
                    ) : !resource.data ? (
                        <p role="status">Loading doses…</p>
                    ) : doses.length === 0 ? (
                        <p>No doses scheduled.</p>
                    ) : (
                        <ul className="ledger">
                            {doses.map((dose, i) => (
                                <li key={i}>
                                    <div>
                                        <strong>
                                            {timeLabel(dose.due_time)} · {dose.medication_name}
                                        </strong>
                                        <small>{dose.dosage}</small>
                                    </div>
                                    <span className={"calendar-status " + dose.status}>
                                        {dose.status}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </section>
    );
}
