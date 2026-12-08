import { useRef, useState } from "react";
import Icon from "../components/Icon.jsx";
import { selectPatient } from "./navigation.js";
import "./patient-switcher.css";

const batchSize = 20;

function PatientIdentity({ patient }) {
    return (
        <span className="patient-identity">
            <strong>{patient.name}</strong>
            <span>{patient.email}</span>
        </span>
    );
}

export default function PatientSwitcher({ patients, current }) {
    const dialog = useRef(null);
    const search = useRef(null);
    const results = useRef(null);
    const [query, setQuery] = useState("");
    const [limit, setLimit] = useState(batchSize);
    const term = query.trim().toLowerCase();
    const matches = term
        ? patients.filter(
              ({ name, email }) =>
                  name.toLowerCase().includes(term) || email.toLowerCase().includes(term),
          )
        : patients;

    function filter(value) {
        setQuery(value);
        setLimit(batchSize);
        results.current.scrollTop = 0;
    }

    function choose(patient) {
        dialog.current.close();
        if (patient.id !== current.id) selectPatient(patient.id);
    }

    if (patients.length === 1) {
        return (
            <div className="patient-current">
                <Icon name="account" />
                <PatientIdentity patient={current} />
            </div>
        );
    }

    return (
        <>
            <button
                className="patient-current"
                aria-haspopup="dialog"
                onClick={() => {
                    dialog.current.showModal();
                    search.current.focus();
                }}
            >
                <Icon name="account" />
                <PatientIdentity patient={current} />
                <span className="patient-switch-label">Switch patient</span>
            </button>
            <dialog
                className="patient-switcher"
                ref={dialog}
                aria-labelledby="switch-title"
                closedby="any"
                onClose={() => filter("")}
            >
                <div className="patient-switch-header">
                    <h2 id="switch-title">Switch patient</h2>
                    <button
                        aria-label="Close patient search"
                        onClick={() => dialog.current.close()}
                    >
                        <Icon name="close" />
                    </button>
                </div>
                <input
                    ref={search}
                    type="search"
                    placeholder="Search by name or email"
                    aria-label="Search patients by name or email"
                    autoComplete="off"
                    spellCheck={false}
                    value={query}
                    onChange={(event) => filter(event.target.value)}
                />
                <p role="status">
                    {matches.length
                        ? matches.length + (matches.length === 1 ? " patient" : " patients")
                        : "No patients found. Try another name or email."}
                </p>
                <div
                    ref={results}
                    className="patient-results"
                >
                    {matches.slice(0, limit).map((patient) => (
                        <button
                            key={patient.id}
                            aria-current={patient.id === current.id ? "true" : undefined}
                            onClick={() => choose(patient)}
                        >
                            <PatientIdentity patient={patient} />
                            {patient.id === current.id && <strong>Current</strong>}
                        </button>
                    ))}
                    {matches.length > limit && (
                        <button
                            className="patient-more"
                            onClick={() => setLimit(limit + batchSize)}
                        >
                            Show {Math.min(batchSize, matches.length - limit)} more
                        </button>
                    )}
                </div>
            </dialog>
        </>
    );
}
