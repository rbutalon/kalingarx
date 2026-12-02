import { useSyncExternalStore } from 'react'

export const sections = [
  { path: '/dashboard', title: 'Dashboard', icon: 'overview' },
  { path: '/journal/medications', title: 'Medications', icon: 'medication' },
  { path: '/journal/history', title: 'Dose history', icon: 'history' },
  { path: '/journal/care-team', title: 'Care team', icon: 'team' },
  { path: '/journal/account', title: 'Edit profile', icon: 'account' },
  { path: '/journal/settings', title: 'Settings', icon: 'settings' },
]
function subscribe(notify) {
  window.addEventListener('popstate', notify)
  return () => window.removeEventListener('popstate', notify)
}
export function useJournalSection() {
  const path = useSyncExternalStore(subscribe, () => window.location.pathname)
  return sections.find(section => section.path === path.replace(/\/$/, '')) || sections[0]
}
export function followJournalLink(event) {
  const link = event.target.closest('a[href]')
  if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return
  if (link.origin !== window.location.origin || !sections.some(section => section.path === link.pathname)) return
  event.preventDefault()
  if (link.href !== window.location.href) {
    window.history.pushState(null, '', link.href)
    window.dispatchEvent(new PopStateEvent('popstate'))
  }
  window.scrollTo({ top: 0, behavior: 'instant' })
  requestAnimationFrame(() => document.getElementById('main-content')?.focus({preventScroll:true}))
}
