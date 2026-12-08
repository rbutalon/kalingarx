import Icon from "../components/Icon.jsx";
import Doses from "./Doses.jsx";
import PatientCalendar from "./PatientCalendar.jsx";
import { dateLabel, timeLabel } from "./format.js";
import { useState } from "react";

function summaryCopy(doses, patient, name) {
    const pending = doses.filter((dose) => dose.status === "pending");

    if (!patient) {
        let detail = "No doses are scheduled for today.";

        if (pending.length)
            detail =
                pending.length +
                (pending.length === 1 ? " dose is" : " doses are") +
                " awaiting a record today.";
        else if (doses.length) detail = "Every scheduled dose has a record today.";

        return { heading: name + "’s journal", detail };
    }

    if (pending.length) {
        const dose = pending[0];

        return {
            heading: "Next to record",
            detail: [
                dose.medication_name,
                dose.dosage,
                "Scheduled " + timeLabel(dose.due_time),
            ].join(" · "),
        };
    }

    return {
        heading: doses.length ? "Today’s doses are recorded" : "No doses scheduled today",
        detail: "Review your medication plan or explore upcoming dates below.",
    };
}

export default function Overview({ data, subject, patient, hasCaregiver, refresh }) {
    const [showAll, setShowAll] = useState(false);
    const counts = Object.fromEntries(
        ["pending", "taken", "missed"].map((status) => [
            status,
            data.today.filter((dose) => dose.status === status).length,
        ]),
    );
    const { heading, detail } = summaryCopy(data.today, patient, subject.name);
    const connect = patient && !hasCaregiver;
    const recordAction = patient ? "My medications" : "Manage medications";

    return (
        <div className="overview">
            <section
                className="summary-panel"
                aria-label="Today’s dose summary"
            >
                <div className="summary-copy">
                    <div className="summary-date">
                        <Icon
                            name="calendar"
                            size={17}
                        />
                        <time dateTime={data.date}>{dateLabel(data.date)}</time>
                        <span>· {data.timezone}</span>
                    </div>
                    <h2>{heading}</h2>
                    <p className="summary-detail">{detail}</p>
                    <div className="tally">
                        {Object.entries(counts).map(([status, count]) => (
                            <span key={status}>
                                <i
                                    className={status}
                                    aria-hidden="true"
                                />
                                <b>{count}</b> {status}
                            </span>
                        ))}
                    </div>
                </div>
                <div
                    className="summary-art"
                    aria-hidden="true"
                >
                    <div className="blister">
                        {Array.from({ length: 8 }, (_, index) => (
                            <span key={index} />
                        ))}
                    </div>
                </div>
            </section>
            <nav
                className="journal-shortcuts"
                aria-label="Dashboard actions"
            >
                <a href={connect ? "/journal/care-team" : "/journal/medications"}>
                    <Icon name={connect ? "team" : "medication"} />
                    {connect ? "Connect a caregiver" : recordAction}
                    <Icon
                        name="arrow"
                        size={16}
                    />
                </a>
                <a href={"/plans/" + subject.id}>
                    <Icon name="plan" />
                    Printable plan
                    <Icon
                        name="arrow"
                        size={16}
                    />
                </a>
            </nav>
            <div className="agenda-grid">
                <section className="agenda-panel">
                    <div className="panel-heading">
                        <Icon name="clock" />
                        <h2>Today’s schedule</h2>
                    </div>
                    <Doses
                        rows={data.today}
                        patient={patient}
                        refresh={refresh}
                        timezone={data.timezone}
                        empty="No doses scheduled for today."
                    />
                    <a
                        className="text-action"
                        href="/journal/history"
                    >
                        View dose history{" "}
                        <Icon
                            name="arrow"
                            size={16}
                        />
                    </a>
                </section>
                <section className="agenda-panel next-panel">
                    <div className="panel-heading">
                        <Icon name="calendar" />
                        <h2>Upcoming doses</h2>
                    </div>
                    <div id="upcoming-list">
                        <Doses
                            rows={showAll ? data.upcoming : data.upcoming.slice(0, 3)}
                            empty="No upcoming doses scheduled."
                            showDate
                            timezone={data.timezone}
                            patient={false}
                        />
                    </div>
                    {data.upcoming.length > 3 && (
                        <button
                            type="button"
                            className="expand-doses"
                            aria-controls="upcoming-list"
                            aria-expanded={showAll}
                            onClick={() => setShowAll(!showAll)}
                        >
                            {showAll
                                ? "Show fewer doses"
                                : "Show " + (data.upcoming.length - 3) + " more doses"}
                        </button>
                    )}
                    {data.upcoming.length === 0 && (
                        <a
                            className="text-action"
                            href="/journal/medications"
                        >
                            View medication records{" "}
                            <Icon
                                name="arrow"
                                size={16}
                            />
                        </a>
                    )}
                </section>
            </div>
            {patient && (
                <PatientCalendar
                    today={data.date}
                    todaysDoses={data.today}
                />
            )}
        </div>
    );
}
