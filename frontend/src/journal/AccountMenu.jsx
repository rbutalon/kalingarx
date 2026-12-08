import { useEffect, useRef, useState } from "react";
import api from "../api/axios.js";
import Icon from "../components/Icon.jsx";

export default function AccountMenu({ user, sidebar = false }) {
    const disclosure = useRef(null);
    const [pending, setPending] = useState(false);
    const [error, setError] = useState("");

    useEffect(() => {
        function dismiss(event) {
            const menu = disclosure.current;

            if (menu.open && !menu.contains(event.target)) menu.open = false;
        }
        document.addEventListener("pointerdown", dismiss);
        document.addEventListener("focusin", dismiss);

        return () => {
            document.removeEventListener("pointerdown", dismiss);
            document.removeEventListener("focusin", dismiss);
        };
    }, []);

    async function signOut() {
        setPending(true);
        setError("");

        try {
            await api.get("/session");
            await api.post("/logout");
        } catch (failure) {
            if (failure.response?.status !== 401) {
                setError("We couldn’t sign you out. Please try again.");
                setPending(false);

                return;
            }
        }
        window.location.replace("/login");
    }

    function escape(event) {
        if (event.key !== "Escape" || !disclosure.current.open) return;
        event.preventDefault();
        event.stopPropagation();
        disclosure.current.open = false;
        disclosure.current.querySelector("summary").focus();
    }

    return (
        <details
            ref={disclosure}
            className={"account-menu " + (sidebar ? "rail-account" : "bar-account")}
            onKeyDown={escape}
        >
            <summary
                aria-label={sidebar ? undefined : "Account menu"}
                title={sidebar ? undefined : "Account menu"}
            >
                <span className="account-icon">
                    <Icon
                        name="account"
                        size={21}
                    />
                </span>
                {sidebar && (
                    <>
                        <span className="rail-identity">
                            <strong>{user.name}</strong>
                            <small>
                                {user.role === "caregiver" ? "Family caregiver" : "Patient"}
                            </small>
                        </span>
                        <Icon
                            name="chevron"
                            size={15}
                        />
                    </>
                )}
            </summary>
            <div className="account-options">
                <a
                    href="/journal/account"
                    onClick={() => {
                        disclosure.current.open = false;
                    }}
                >
                    <Icon
                        name="account"
                        size={17}
                    />
                    Edit profile
                </a>
                <a
                    href="/journal/settings"
                    onClick={() => {
                        disclosure.current.open = false;
                    }}
                >
                    <Icon
                        name="settings"
                        size={17}
                    />
                    Settings
                </a>
                <button
                    type="button"
                    onClick={signOut}
                    disabled={pending}
                >
                    <Icon
                        name="logout"
                        size={17}
                    />
                    {pending ? "Signing out…" : "Log out"}
                </button>
                {error && (
                    <p
                        className="field-error"
                        role="alert"
                    >
                        {error}
                    </p>
                )}
            </div>
        </details>
    );
}
