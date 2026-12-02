import Icon from '../components/Icon.jsx'
import Doses from './Doses.jsx'
import { dateLabel } from './format.js'
import { useState } from 'react'

export default function Overview({ data, patient, refresh }) {
  const [showAll, setShowAll] = useState(false)
  const counts = Object.fromEntries(['pending','taken','missed'].map(status => [status, data.today.filter(dose => dose.status === status).length]))
  return <div className="overview">
    <section className="summary-panel" aria-label="Today’s dose summary">
      <div className="summary-copy"><div className="summary-date"><Icon name="calendar" size={17} />
        <time dateTime={data.date}>{dateLabel(data.date)}</time><span>· {data.timezone}</span></div>
        <h2>{data.today.length} {data.today.length === 1 ? 'dose' : 'doses'} scheduled today</h2>
        <div className="tally">{Object.entries(counts).map(([status, count]) => <span key={status}><i className={status} aria-hidden="true" /><b>{count}</b> {status}</span>)}</div>
      </div>
      <div className="summary-art" aria-hidden="true"><div className="blister">{Array.from({length:8},(_,index) => <span key={index} />)}</div></div>
    </section>
    <div className="agenda-grid">
      <section className="agenda-panel"><div className="panel-heading"><Icon name="clock" /><h2>Today’s schedule</h2></div>
        <Doses rows={data.today} patient={patient} refresh={refresh} timezone={data.timezone} empty="No doses scheduled for today." />
        <a className="text-action" href="/journal/history">View dose history <Icon name="arrow" size={16} /></a>
      </section>
      <section className="agenda-panel next-panel"><div className="panel-heading"><Icon name="calendar" /><h2>Upcoming doses</h2></div>
        <div id="upcoming-list"><Doses rows={showAll ? data.upcoming : data.upcoming.slice(0,3)} empty="No upcoming doses scheduled." showDate timezone={data.timezone} patient={false} /></div>
        {data.upcoming.length > 3 && <button type="button" className="expand-doses" aria-controls="upcoming-list" aria-expanded={showAll} onClick={() => setShowAll(!showAll)}>
          {showAll ? 'Show fewer doses' : 'Show ' + (data.upcoming.length - 3) + ' more doses'}
        </button>}
        {data.upcoming.length === 0 && <a className="text-action" href="/journal/medications">View medication records <Icon name="arrow" size={16} /></a>}
      </section>
    </div>
  </div>
}
