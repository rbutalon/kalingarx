import { useEffect, useState } from "react";
import api from "../api/axios.js";
import JournalForm from "./JournalForm.jsx";
import { requestError } from "./useResource.js";
import "./connections.css";

function CaregiverSearch({ saved }) {
    const [query, setQuery] = useState("");
    const [result, setResult] = useState(null);
    const [choice, setChoice] = useState(null);
    const prefix = query.trim().toLowerCase();
    useEffect(() => {
        if (prefix.length < 3 || prefix.length > 254 || choice) return;
        const controller = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const { data } = await api.get("/care-team/search", {
                    params: { q: prefix },
                    signal: controller.signal,
                });

                if (!controller.signal.aborted) setResult({ prefix, people: data });
            } catch (error) {
                if (!controller.signal.aborted)
                    setResult({ prefix, error: requestError(error) });
            }
        }, 300);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [prefix, choice]);

    if (choice)
        return (
            <div className="connection-choice">
                <h3>Invite {choice.name} to your care team?</h3>
                <p>{choice.email_hint}</p>
                <p>
                    After accepting, this caregiver can manage your medications and see your
                    dose history.
                </p>
                <div className="buttons">
                    <JournalForm
                        url="/care-team"
                        label="Send invitation"
                        prepare={() => ({ caregiver_id: choice.id })}
                        onSaved={() => {
                            setChoice(null);
                            setQuery("");
                            setResult(null);
                            saved("Invitation sent.");
                        }}
                    />
                    <button
                        className="quiet"
                        onClick={() => setChoice(null)}
                    >
                        Choose someone else
                    </button>
                </div>
            </div>
        );
    const current = result?.prefix === prefix ? result : null;

    return (
        <div>
            <label className="care-search">
                Caregiver’s email
                <input
                    type="search"
                    value={query}
                    autoComplete="off"
                    spellCheck="false"
                    maxLength={254}
                    aria-describedby="search-hint"
                    onChange={(e) => setQuery(e.target.value)}
                />
            </label>
            <p
                className="explain"
                id="search-hint"
            >
                Type the first three or more characters of their email to find a verified
                caregiver.
            </p>
            {prefix.length >= 3 && (
                <>
                    <p role="status">
                        {current?.error ||
                            (current
                                ? current.people.length
                                    ? "Choose a caregiver below."
                                    : "No matching verified caregivers."
                                : "Finding caregivers…")}
                    </p>
                    <ul className="care-results">
                        {current?.people?.map((person) => (
                            <li key={person.id}>
                                <button onClick={() => setChoice(person)}>
                                    <strong>{person.name}</strong>
                                    <span>{person.email_hint}</span>
                                </button>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </div>
    );
}

export function ConnectPanel({ patient, verified, email, refresh }) {
    const [notice, setNotice] = useState("");

    function saved(message) {
        setNotice(message);
        refresh();
    }

    return (
        <section className="content-sheet care-connect">
            <h2>{patient ? "Find a caregiver" : "Connect with a patient"}</h2>
            {patient ? (
                <CaregiverSearch saved={saved} />
            ) : verified ? (
                <>
                    <p>
                        Send a request to the email your patient uses for KalingaRx. They can
                        approve it from their dashboard.
                    </p>
                    <JournalForm
                        url="/care-team"
                        label="Send request"
                        onSaved={({ unmatched }) =>
                            saved(
                                unmatched
                                    ? "No patient account matches that email. No email was sent."
                                    : "Request sent. You can check its status in Care team.",
                            )
                        }
                    >
                        <label>
                            Patient’s email
                            <input
                                type="email"
                                name="email"
                                autoComplete="off"
                                required
                                maxLength={255}
                            />
                        </label>
                    </JournalForm>
                </>
            ) : (
                <>
                    <p>
                        Open the verification email sent to <strong>{email}</strong> to start
                        connecting with patients.
                    </p>
                    <JournalForm
                        url="/caregiver/verification"
                        label="Resend verification email"
                        cooldown={60}
                        onSaved={() =>
                            saved(
                                "Verification email requested. Check your inbox and spam folder.",
                            )
                        }
                    />
                </>
            )}
            <p role="status">{notice}</p>
        </section>
    );
}

export function CareRequests({ entries, patient, onDecision }) {
    if (!entries.length) return null;

    return (
        <section
            className="content-sheet request-sheet"
            aria-label="Care team requests"
        >
            <h2>Care team requests</h2>
            {entries.map((entry) => (
                <article key={entry.id}>
                    <h3>
                        {entry.incoming
                            ? entry.name +
                              (patient
                                  ? " wants to join your care team"
                                  : " invited you to their care team")
                            : entry.unmatched
                              ? entry.name
                              : "Waiting for " + entry.name}
                    </h3>
                    {entry.unmatched && (
                        <p className="field-error">
                            No patient account matches this email. Check the spelling. If it’s
                            wrong, cancel this request and try again.
                        </p>
                    )}
                    {entry.incoming && (
                        <p>
                            {patient
                                ? "If you allow access, this caregiver can manage your medications and see your dose history."
                                : "If you accept, you can manage this patient’s medications and see their dose history."}
                        </p>
                    )}
                    <div className="buttons">
                        {entry.incoming && (
                            <JournalForm
                                method="patch"
                                url={"/care-team/requests/" + entry.id}
                                label={patient ? "Allow " + entry.name : "Accept invitation"}
                                onSaved={() =>
                                    onDecision("You are now connected with " + entry.name + ".")
                                }
                            />
                        )}
                        <JournalForm
                            secondary
                            method="delete"
                            url={"/care-team/requests/" + entry.id}
                            label={entry.incoming ? "Decline" : "Cancel request"}
                            onSaved={() =>
                                onDecision(
                                    entry.incoming ? "Request declined." : "Request canceled.",
                                )
                            }
                        />
                    </div>
                </article>
            ))}
        </section>
    );
}
