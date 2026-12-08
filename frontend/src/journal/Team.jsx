import JournalForm from "./JournalForm.jsx";

export default function Team({ patient, members, refresh }) {
    return (
        <section className="content-sheet">
            <h2>{patient ? "Your caregivers" : "Your patients"}</h2>
            <p className="explain">
                Connected caregivers can manage medications and review dose history.
            </p>
            {members.length === 0 && (
                <p className="empty">No {patient ? "caregivers" : "patients"} linked yet.</p>
            )}
            <ul className="ledger">
                {members.map((member) => (
                    <li key={member.id}>
                        <div>
                            <strong>{member.name}</strong>
                            <small>{member.email}</small>
                        </div>
                        <JournalForm
                            method="delete"
                            url={"/care-team/" + member.id}
                            onSaved={refresh}
                            label="Remove access"
                            secondary
                            confirm={"End the connection with " + member.name + "?"}
                        />
                    </li>
                ))}
            </ul>
        </section>
    );
}
