import { useState } from 'react'
import api from '../api/axios.js'

export default function Account({ user }) {
  const [pending, setPending] = useState(false)
  const [error, setError] = useState('')

  async function signOut() {
    setPending(true)
    setError('')
    try {
      await api.get('/session')
      await api.post('/logout')
    } catch (requestError) {
      if (requestError.response?.status !== 401) {
        setError('We couldn’t sign you out. Please try again.')
        setPending(false)
        return
      }
    }
    window.location.replace('/')
  }

  return (
    <>
      <p className="intro">You’re signed in to KalingaRx.</p>
      <dl className="account-details">
        <dt>Full name</dt><dd>{user.name}</dd>
        <dt>Email address</dt><dd>{user.email}</dd>
      </dl>
      {error && <p className="field-error" role="alert">{error}</p>}
      <button className="action" onClick={signOut} disabled={pending}>
        {pending ? 'Signing out…' : 'Sign out'}
      </button>
    </>
  )
}
