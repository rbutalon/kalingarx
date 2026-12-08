import { useState } from "react";
import Doses from "./Doses.jsx";
import { dateLabel } from "./format.js";
import "./weekly.css";

const statuses = ["taken", "missed", "pending"];
const weekday = new Intl.DateTimeFormat("en", {
    weekday: "short",
    timeZone: "UTC",
});

function shift(date, days) {
    const result = new Date(date + "T00:00:00Z");
    result.setUTCDate(result.getUTCDate() + days);

    return result.toISOString().slice(0, 10);
}

export default function WeeklySummary({ data, patient, refresh, onChange }) {
    const [selected, setSelected] = useState("");
    const { week, date: today } = data;
    const end = week[6].date;
    const totals = week.flatMap((day) => day.doses);
    const day = week.find((day) => day.date === selected);
    const next = shift(end, 7);

    return (
        <section
            className="content-sheet weekly"
            aria-label="Weekly summary"
        >
            <div className="section-heading">
                <h2>Weekly summary</h2>
                <div className="buttons">
                    <button
                        className="quiet"
                        aria-label="Previous week"
                        disabled={end < "1900-01-14"}
                        onClick={() => onChange(shift(end, -7))}
                    >
                        ‹
                    </button>
                    <button
                        className="quiet"
                        disabled={end === today}
                        onClick={() => onChange("today")}
                    >
                        Last 7 days
                    </button>
                    <button
                        className="quiet"
                        aria-label="Next week"
                        disabled={end === today}
                        onClick={() => onChange(next >= today ? "today" : next)}
                    >
                        ›
                    </button>
                </div>
            </div>
            <p className="explain">
                {dateLabel(week[0].date)} – {dateLabel(end)} · {data.timezone}
            </p>
            <div className="week-totals">
                {statuses.map((status) => (
                    <span
                        className={"status " + status}
                        key={status}
                    >
                        <strong>
                            {totals.filter((dose) => dose.status === status).length}
                        </strong>{" "}
                        {status}
                    </span>
                ))}
            </div>
            <div className="week-days">
                {week.map(({ date, doses }) => {
                    const recorded = doses.filter((dose) => dose.status !== "pending").length;
                    const label = doses.length
                        ? recorded + " of " + doses.length + " recorded"
                        : "No doses";

                    return (
                        <button
                            key={date}
                            aria-pressed={date === selected}
                            aria-label={dateLabel(date) + ", " + label}
                            onClick={() => setSelected(date === selected ? "" : date)}
                        >
                            {weekday.format(new Date(date))}
                            <strong>{Number(date.slice(-2))}</strong>
                            <span>{doses.length ? recorded + "/" + doses.length : "–"}</span>
                        </button>
                    );
                })}
            </div>
            <p className="explain">
                {totals.length
                    ? "Each day shows recorded doses out of scheduled doses. Select a day to see details."
                    : "No doses were scheduled for these seven days."}
            </p>
            {day && (
                <div className="day-review">
                    <h3>{dateLabel(day.date)}</h3>
                    <Doses
                        rows={day.doses}
                        patient={patient}
                        refresh={refresh}
                        timezone={data.timezone}
                        empty="No doses scheduled."
                    />
                </div>
            )}
        </section>
    );
}
