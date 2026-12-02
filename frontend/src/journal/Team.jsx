import JournalForm from './JournalForm.jsx'

export default function Team({ patient, members, refresh }) {
  return <section className="content-sheet"><h2>{patient ? 'Your caregivers' : 'Your patients'}</h2>
    <p className="explain">{patient ? 'Give a family caregiver access to manage your medications and see your dose history.' : 'A patient can give you access by adding your registered email in their Care team.'}</p>
    {members.length === 0 && <p className="empty">No {patient ? 'caregivers' : 'patients'} linked yet.</p>}
    <ul className="ledger">{members.map(member => <li key={member.id}>
      <div><strong>{member.name}</strong><small>{member.email}</small></div>
      {patient && <JournalForm method="delete" url={'/care-team/' + member.id} onSaved={refresh} label="Remove access" secondary confirm={'Remove journal access for ' + member.name + '?'} />}
    </li>)}</ul>
    {patient && <JournalForm url="/care-team" onSaved={refresh} label="Grant access">
      <label>Caregiver’s registered email<input name="email" type="email" required autoComplete="off" maxLength={255} /></label>
    </JournalForm>}
  </section>
}
