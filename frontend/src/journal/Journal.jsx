import { useState } from "react";
import Account from "../components/Account.jsx";
import { useResource } from "./useResource.js";
import Doses from "./Doses.jsx";
import WeeklySummary from "./WeeklySummary.jsx";
import Medications from "./Medications.jsx";
import Team from "./Team.jsx";
import Overview from "./Overview.jsx";
import Workspace from "./Workspace.jsx";
import Notifications from "./Notifications.jsx";
import { CareRequests, ConnectPanel } from "./CareConnections.jsx";
import { selectPatient, useJournalLocation } from "./navigation.js";
import "./journal.css";
import "./workspace.css";
import "./activity.css";

function LoadState({ resource }) {
    return resource.error ? (
        <div role="alert">
            <p>{resource.error}</p>
            <button
                className="quiet"
                onClick={resource.refresh}
            >
                Try again
            </button>
        </div>
    ) : (
        <p role="status">Opening journal…</p>
    );
}

function PatientJournal({ subject, caregiver, tab, hasCaregiver }) {
    const patientId = subject.id;
    const [page, setPage] = useState(1);
    const [through, setThrough] = useState(tab === "Dose history" ? "today" : "");
    const base = "/patients/" + patientId + "/journal";
    const resource = useResource(
        base + "?page=" + page + (through ? "&through=" + through : ""),
    );
    const { data, refresh } = resource;

    if (!data) return <LoadState resource={resource} />;

    if (tab === "Medications")
        return (
            <Medications
                records={data.medications}
                patientId={patientId}
                caregiver={caregiver}
                refresh={refresh}
                today={data.date}
            />
        );

    if (tab === "Dose history")
        return (
            <>
                <WeeklySummary
                    data={data}
                    patient={!caregiver}
                    refresh={refresh}
                    onChange={setThrough}
                />
                <section className="content-sheet">
                    <h2>All history</h2>
                    <p className="explain">
                        Recorded doses and earlier doses still awaiting a status. Times in{" "}
                        {data.timezone}.
                    </p>
                    <Doses
                        rows={data.history.data}
                        showDate
                        empty="No past doses to show."
                        refresh={refresh}
                        patient={!caregiver}
                        timezone={data.timezone}
                    />
                    {(page > 1 || data.history.next_page_url) && (
                        <div className="buttons">
                            <button
                                className="quiet"
                                disabled={page === 1}
                                onClick={() => setPage(page - 1)}
                            >
                                Previous
                            </button>
                            <span>Page {page}</span>
                            <button
                                className="quiet"
                                disabled={!data.history.next_page_url}
                                onClick={() => setPage(page + 1)}
                            >
                                Next
                            </button>
                        </div>
                    )}
                </section>
            </>
        );

    return (
        <Overview
            data={data}
            subject={subject}
            patient={!caregiver}
            hasCaregiver={hasCaregiver}
            refresh={refresh}
        />
    );
}

export default function Journal({ user, onProfileSaved }) {
    const { section, patientId: selected } = useJournalLocation();
    const [decision, setDecision] = useState("");
    const [inboxPage, setInboxPage] = useState(1);
    const inbox = useResource("/notifications?page=" + inboxPage);
    const team = useResource("/care-team");
    const requests = useResource("/care-team/requests");

    function refreshTeam() {
        requests.refresh();
        team.refresh();
        inbox.refresh();
    }
    const caregiver = user.role === "caregiver";
    const members = team.data || [];
    const subject = caregiver
        ? members.find((person) => String(person.id) === selected) || members[0]
        : user;
    const journalTab = ["Dashboard", "Medications", "Dose history"].includes(section.title);
    const selector = caregiver && journalTab && members.length > 0 && (
        <label className="subject-picker">
            Patient journal
            <select
                value={subject.id}
                onChange={(e) => selectPatient(e.target.value)}
            >
                {members.map((person) => (
                    <option
                        key={person.id}
                        value={person.id}
                    >
                        {person.name} · {person.email}
                    </option>
                ))}
            </select>
        </label>
    );
    const pending = requests.data?.requests || [];
    const incoming = pending.filter((row) => row.incoming);
    const connectPanel = requests.data ? (
        <ConnectPanel
            patient={!caregiver}
            verified={requests.data.verified}
            email={user.email}
            refresh={refreshTeam}
        />
    ) : (
        <LoadState resource={requests} />
    );

    return (
        <Workspace
            section={section}
            user={user}
            selector={selector}
            inbox={inbox}
            pending={incoming.length}
            refreshRequests={requests.refresh}
        >
            {["Dashboard", "Notifications", "Care team"].includes(section.title) && (
                <p
                    className="decision-notice"
                    role="status"
                >
                    {decision}
                </p>
            )}
            {["Dashboard", "Notifications", "Care team"].includes(section.title) && (
                <CareRequests
                    entries={section.title === "Care team" ? pending : incoming}
                    patient={!caregiver}
                    onDecision={(message) => {
                        setDecision(message);
                        refreshTeam();
                    }}
                />
            )}
            {section.title === "Dashboard" && caregiver && subject && (
                <a
                    className="text-action"
                    href="/journal/care-team"
                >
                    Connect with another patient →
                </a>
            )}
            {["Edit profile", "Settings"].includes(section.title) ? (
                <Account
                    key={section.path}
                    settings={section.title === "Settings"}
                    user={user}
                    onProfileSaved={onProfileSaved}
                />
            ) : section.title === "Notifications" ? (
                <Notifications
                    inbox={inbox}
                    page={inboxPage}
                    changePage={setInboxPage}
                    caregiver={caregiver}
                />
            ) : !team.data ? (
                <LoadState resource={team} />
            ) : section.title === "Care team" ? (
                <>
                    {connectPanel}
                    <Team
                        patient={!caregiver}
                        members={members}
                        refresh={() => {
                            setDecision("Connection removed.");
                            refreshTeam();
                        }}
                    />
                </>
            ) : subject ? (
                <PatientJournal
                    key={subject.id + "-" + section.path}
                    subject={subject}
                    caregiver={caregiver}
                    hasCaregiver={members.length > 0}
                    tab={section.title}
                />
            ) : (
                connectPanel
            )}
        </Workspace>
    );
}
