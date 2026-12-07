export function dateLabel(day) {
  return new Intl.DateTimeFormat("en", {
    month: "short",
    day: "numeric",
    year: "numeric",
  }).format(new Date(day + "T12:00:00"));
}
export function timeLabel(time) {
  const [hours, minutes] = time.split(":");
  return (
    (Number(hours) % 12 || 12) +
    ":" +
    minutes +
    (Number(hours) >= 12 ? " PM" : " AM")
  );
}
