import { useSyncExternalStore } from "react";

export const sections = [
  { path: "/dashboard", title: "Dashboard", icon: "overview" },
  { path: "/journal/medications", title: "Medications", icon: "medication" },
  { path: "/journal/history", title: "Dose history", icon: "history" },
  { path: "/journal/care-team", title: "Care team", icon: "team" },
  { path: "/journal/account", title: "Edit profile", icon: "account" },
  { path: "/journal/settings", title: "Settings", icon: "settings" },
  { path: "/journal/notifications", title: "Notifications", icon: "bell" },
];
function subscribe(notify) {
  window.addEventListener("popstate", notify);
  return () => window.removeEventListener("popstate", notify);
}
export function useJournalLocation() {
  const address = useSyncExternalStore(subscribe, () => window.location.href);
  const url = new URL(address);
  return {
    section:
      sections.find(
        (section) => section.path === url.pathname.replace(/\/$/, ""),
      ) || sections[0],
    patientId: url.searchParams.get("patient"),
  };
}
export function selectPatient(id) {
  const url = new URL(window.location.href);
  url.searchParams.set("patient", id);
  window.history.pushState(null, "", url);
  window.dispatchEvent(new PopStateEvent("popstate"));
}
export function followJournalLink(event) {
  const link = event.target.closest("a[href]");
  if (
    !link ||
    event.defaultPrevented ||
    event.button !== 0 ||
    event.ctrlKey ||
    event.metaKey ||
    event.shiftKey ||
    event.altKey
  )
    return;
  if (
    link.origin !== window.location.origin ||
    !sections.some((section) => section.path === link.pathname)
  )
    return;
  event.preventDefault();
  const url = new URL(link.href);
  const patientId = new URL(window.location.href).searchParams.get("patient");
  if (patientId && !url.searchParams.has("patient"))
    url.searchParams.set("patient", patientId);
  if (url.href !== window.location.href) {
    window.history.pushState(null, "", url);
    window.dispatchEvent(new PopStateEvent("popstate"));
  }
  window.scrollTo({ top: 0, behavior: "instant" });
  requestAnimationFrame(() =>
    document.getElementById("main-content")?.focus({ preventScroll: true }),
  );
}
