import { useEffect, useState } from 'react'
import api from './api/axios.js'
import AuthForm from './components/AuthForm.jsx'
import Account from './components/Account.jsx'
import './App.css'

export default function App() {
  const [session, setSession] = useState({ state: 'loading' })
  const registering = window.location.pathname.replace(/\/$/, '') === '/register'

  useEffect(() => {
    const controller = new AbortController()
    api.get('/session', { signal: controller.signal })
      .then(({ data }) => setSession({ state: 'ready', user: data.user }))
      .catch(() => {
        if (!controller.signal.aborted) setSession({ state: 'error' })
      })
    const restore = (event) => {
      if (event.persisted) window.location.reload()
    }
    window.addEventListener('pageshow', restore)
    return () => {
      controller.abort()
      window.removeEventListener('pageshow', restore)
    }
  }, [])

  let heading = 'Sign in'
  if (registering) heading = 'Create an account'
  if (session.user) heading = 'Your account'
  useEffect(() => {
    document.title = heading + ' · KalingaRx'
  }, [heading])

  return (
    <>
      <a className="skip-link" href="#account">Skip to account</a>
      <header className="masthead">
        <a className="brand" href="/" aria-label="KalingaRx home">
          <span className="brand-mark" aria-hidden="true">✚</span>
          <span>Kalinga<i>Rx</i></span>
        </a>
      </header>
      <main className="spread">
        <aside className="cover" aria-label="About KalingaRx">
          <div className="cover-copy">
            <p className="cover-title">Medication<br /><em>journal.</em></p>
            <p className="cover-description">For patients and the family members who care for them.</p>
          </div>
          <div className="blister" aria-hidden="true">
            {Array.from({ length: 8 }, (_, index) => <span key={index} />)}
          </div>
        </aside>
        <section className="account-panel" id="account" tabIndex="-1" aria-labelledby="page-title">
          <h1 id="page-title">{heading}</h1>
          {session.state === 'loading' && <p role="status">Checking your session…</p>}
          {session.state === 'error' && (
            <>
              <p role="alert">We couldn’t connect to KalingaRx. Please try again.</p>
              <button className="action" onClick={() => window.location.reload()}>Try again</button>
            </>
          )}
          {session.state === 'ready' && (session.user
            ? <Account user={session.user} />
            : <AuthForm registering={registering} />)}
        </section>
      </main>
    </>
  )
}
