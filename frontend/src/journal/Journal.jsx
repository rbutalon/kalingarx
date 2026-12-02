import { useState } from 'react'
import Account from '../components/Account.jsx'
import { useResource } from './useResource.js'
import Doses from './Doses.jsx'
import Medications from './Medications.jsx'
import Team from './Team.jsx'
import Overview from './Overview.jsx'
import Workspace from './Workspace.jsx'
import { useJournalSection } from './navigation.js'
import './journal.css'
import './workspace.css'

function LoadState({ resource }) {
  return resource.error ? <div role="alert"><p>{resource.error}</p><button className="quiet" onClick={resource.refresh}>Try again</button></div> : <p role="status">Opening journal…</p>
}

function PatientJournal({ patientId, caregiver, tab }) {
  const [page, setPage] = useState(1)
  const resource = useResource('/patients/' + patientId + '/journal?page=' + page)
  const {data, refresh} = resource
  if (!data) return <LoadState resource={resource} />
  if (tab === 'Medications') return <Medications records={data.medications} patientId={patientId} caregiver={caregiver} refresh={refresh} today={data.date} />
  if (tab === 'Dose history') return <section className="content-sheet"><p className="explain">Recorded doses and earlier doses still awaiting a status. Times in {data.timezone}.</p>
    <Doses rows={data.history.data} showDate empty="No past doses to show." refresh={refresh} patient={!caregiver} timezone={data.timezone} />
    {(page > 1 || data.history.next_page_url) && <div className="buttons"><button className="quiet" disabled={page === 1} onClick={() => setPage(page - 1)}>Previous</button>
      <span>Page {page}</span><button className="quiet" disabled={!data.history.next_page_url} onClick={() => setPage(page + 1)}>Next</button></div>}</section>
  return <Overview data={data} patient={!caregiver} refresh={refresh} />
}

export default function Journal({ user, onProfileSaved }) {
  const section = useJournalSection()
  const [selected, setSelected] = useState('')
  const team = useResource('/care-team')
  const caregiver = user.role === 'caregiver'
  const members = team.data || []
  const subject = caregiver ? members.find(person => String(person.id) === selected) || members[0] : user
  const selector = caregiver && members.length > 0 && <label className="subject-picker">Patient
    <select value={subject.id} onChange={e => setSelected(e.target.value)}>{members.map(person => <option key={person.id} value={person.id}>{person.name} · {person.email}</option>)}</select>
  </label>
  return <Workspace section={section} user={user} selector={selector}>
    {['Edit profile', 'Settings'].includes(section.title) ? <Account key={section.path} settings={section.title === 'Settings'} user={user} onProfileSaved={onProfileSaved} />
    : !team.data ? <LoadState resource={team} />
    : section.title === 'Care team' ? <Team patient={!caregiver} members={members} refresh={team.refresh} />
    : subject ? <PatientJournal key={subject.id + '-' + section.path} patientId={subject.id} caregiver={caregiver} tab={section.title} />
    : <section className="content-sheet"><h2>Connect with a patient</h2><p className="empty">Ask your patient to open Care team and grant access to <strong>{user.email}</strong>.</p>
      <button className="quiet" onClick={team.refresh}>Check for access</button></section>}
  </Workspace>
}
