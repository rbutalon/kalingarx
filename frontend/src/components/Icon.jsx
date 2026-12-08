const paths = {
    bell: "M5 10a7 7 0 0 1 14 0c0 3 1 5 2 7H3c1-2 2-4 2-7ZM9.5 20a3 3 0 0 0 5 0",
    plan: "M6 2h8l4 4v16H6z M14 2v5h4 M9 11h6 M9 15h6 M9 18h4",
    overview: "M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z",
    medication:
        "M4.5 19.5a6 6 0 0 1 0-8.5l6.5-6.5a6 6 0 0 1 8.5 8.5L13 19.5a6 6 0 0 1-8.5 0ZM8 8l8 8",
    history: "M3 11a9 9 0 1 1 2 7 M3 4v7h7 M12 7v5l3 2",
    team: "M15.5 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2 M13 7a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0ZM16 4a3.5 3.5 0 0 1 0 7 M21 20v-2a4 4 0 0 0-3-4",
    account:
        "M15.5 8a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0ZM4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2",
    calendar: "M4 5h16v16H4z M8 3v5 M16 3v5 M4 11h16",
    clock: "M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM12 6v6l4 2",
    menu: "M3 6h18 M3 12h18 M3 18h18",
    close: "M5 5l14 14 M19 5 5 19",
    arrow: "M4 12h15 M13 6l6 6-6 6",
    chevron: "M6 9l6 6 6-6",
    settings:
        "M4 7h5m4 0h7 M4 17h9m4 0h3 M13 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0 M17 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0",
    logout: "M9 4H4v16h5 M9 12h12 M16 7l5 5-5 5",
};
export default function Icon({ name, size = 20 }) {
    return (
        <svg
            aria-hidden="true"
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.65"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d={paths[name]} />
        </svg>
    );
}
