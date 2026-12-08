import { useState } from "react";
import JournalForm from "./JournalForm.jsx";
import { dateLabel, timeLabel } from "./format.js";

const days = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"];

function MedicationFields({ record = {} }) {
    return (
        <>
            <label>
                Medication name
                <input
                    name="name"
                    required
                    maxLength={255}
                    defaultValue={record.name}
                />
            </label>
            <label>
                Dosage
                <input
                    name="dosage"
                    required
                    maxLength={100}
                    defaultValue={record.dosage}
                />
            </label>
            <label>
                Frequency
                <input
                    name="frequency"
                    required
                    maxLength={100}
                    defaultValue={record.frequency}
                />
            </label>
            <label>
                Notes (optional)
                <textarea
                    name="notes"
                    maxLength={2000}
                    defaultValue={record.notes || ""}
                />
            </label>
        </>
    );
}
function ScheduleForm({ record, url, today, onSaved }) {
    const [start, setStart] = useState(record?.start_date || today);

    function prepare(fields) {
        return {
            ...Object.fromEntries(fields),
            end_date: fields.get("end_date") || null,
            days_of_week: fields.getAll("days_of_week"),
        };
    }

    return (
        <JournalForm
            method={record ? "patch" : "post"}
            url={url}
            prepare={prepare}
            onSaved={onSaved}
            label="Save schedule"
        >
            <label>
                Time
                <input
                    type="time"
                    name="scheduled_time"
                    required
                    defaultValue={record?.scheduled_time.slice(0, 5)}
                />
            </label>
            <label>
                Start date
                <input
                    type="date"
                    name="start_date"
                    required
                    min={record ? undefined : today}
                    max="9999-12-31"
                    value={start}
                    onChange={(event) => setStart(event.target.value)}
                />
            </label>
            <label>
                End date (optional)
                <input
                    type="date"
                    name="end_date"
                    min={start}
                    max="9999-12-31"
                    defaultValue={record?.end_date || ""}
                />
            </label>
            <fieldset className="week">
                <legend>Repeat on days (leave blank for daily)</legend>
                {days.map((day) => (
                    <label key={day}>
                        <input
                            type="checkbox"
                            name="days_of_week"
                            value={day}
                            defaultChecked={record?.days_of_week?.includes(day)}
                        />
                        {day}
                    </label>
                ))}
            </fieldset>
        </JournalForm>
    );
}

function MedicationRecord({ record, base, caregiver, refresh, today }) {
    const [edit, setEdit] = useState(null);
    const url = base + "/" + record.id;

    function saved() {
        setEdit(null);
        refresh();
    }

    return (
        <article className="med-record">
            <h3>{record.name}</h3>
            <p>
                {record.dosage} · {record.frequency}
            </p>
            {record.notes && <p className="notes">{record.notes}</p>}
            <h4>Schedules</h4>
            {!record.schedules.length && <p className="explain">No schedule added.</p>}
            <ul className="ledger">
                {record.schedules.map((schedule) => (
                    <li key={schedule.id}>
                        <div>
                            <strong>{timeLabel(schedule.scheduled_time)}</strong> ·{" "}
                            {schedule.days_of_week?.length
                                ? schedule.days_of_week.join(", ")
                                : "Daily"}
                            <small>
                                {dateLabel(schedule.start_date)}{" "}
                                {schedule.end_date
                                    ? "– " + dateLabel(schedule.end_date)
                                    : "onward"}
                            </small>
                        </div>
                        {caregiver && (
                            <div className="buttons">
                                <button
                                    className="quiet"
                                    onClick={() => setEdit(schedule.id)}
                                >
                                    Edit schedule
                                </button>
                                <JournalForm
                                    method="delete"
                                    secondary
                                    url={url + "/schedules/" + schedule.id}
                                    label="Remove schedule"
                                    confirm="Remove this schedule and its upcoming pending doses?"
                                    onSaved={saved}
                                />
                            </div>
                        )}
                    </li>
                ))}
            </ul>
            {caregiver && (
                <>
                    <div className="buttons">
                        <button
                            className="primary"
                            onClick={() => setEdit("schedule")}
                        >
                            Add schedule
                        </button>
                        <button
                            className="quiet"
                            onClick={() => setEdit("medication")}
                        >
                            Edit medication
                        </button>
                        <JournalForm
                            method="delete"
                            secondary
                            url={url}
                            label="Delete medication"
                            confirm={
                                "Remove " +
                                record.name +
                                " and its upcoming schedules? Recorded doses stay in history."
                            }
                            onSaved={saved}
                        />
                    </div>
                    {edit !== null && (
                        <div
                            className="editor"
                            key={edit}
                        >
                            <h4>
                                {edit === "medication"
                                    ? "Edit medication"
                                    : edit === "schedule"
                                      ? "New schedule"
                                      : "Edit schedule"}
                            </h4>
                            {edit === "medication" ? (
                                <JournalForm
                                    method="patch"
                                    url={url}
                                    onSaved={saved}
                                    label="Save medication"
                                >
                                    <MedicationFields record={record} />
                                </JournalForm>
                            ) : (
                                <ScheduleForm
                                    today={today}
                                    record={record.schedules.find((s) => s.id === edit)}
                                    url={
                                        url +
                                        "/schedules" +
                                        (typeof edit === "number" ? "/" + edit : "")
                                    }
                                    onSaved={saved}
                                />
                            )}
                            <button
                                className="quiet"
                                onClick={() => setEdit(null)}
                            >
                                Cancel
                            </button>
                        </div>
                    )}
                </>
            )}
        </article>
    );
}

export default function Medications({ records, patientId, caregiver, refresh, today }) {
    const [adding, setAdding] = useState(false);
    const base = "/patients/" + patientId + "/medications";

    return (
        <section className="content-sheet">
            <div className="section-heading">
                <h2>Medication records</h2>
                {caregiver && !adding && (
                    <button
                        className="primary"
                        onClick={() => setAdding(true)}
                    >
                        Add medication
                    </button>
                )}
            </div>
            {adding && (
                <div className="editor">
                    <h3>New medication</h3>
                    <JournalForm
                        url={base}
                        label="Save medication"
                        onSaved={() => {
                            setAdding(false);
                            refresh();
                        }}
                    >
                        <MedicationFields />
                    </JournalForm>
                    <button
                        className="quiet"
                        onClick={() => setAdding(false)}
                    >
                        Cancel
                    </button>
                </div>
            )}
            {!records.length && <p className="empty">No medications recorded yet.</p>}
            {records.map((record) => (
                <MedicationRecord
                    key={record.id}
                    record={record}
                    base={base}
                    caregiver={caregiver}
                    refresh={refresh}
                    today={today}
                />
            ))}
        </section>
    );
}
