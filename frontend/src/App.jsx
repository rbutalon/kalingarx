import { useEffect, useState } from "react";
import api from "./api/axios.js";
import AuthForm from "./components/AuthForm.jsx";
import PasswordRecovery from "./components/PasswordRecovery.jsx";
import Home from "./components/Home.jsx";
import { PublicNav } from "./components/SiteNav.jsx";
import Journal from "./journal/Journal.jsx";
import "./App.css";
import "./site.css";

export default function App() {
    const [session, setSession] = useState({ state: "loading" });
    const path = window.location.pathname.replace(/\/$/, "");
    const registering = path === "/register";
    const home = path === "";
    const recovery = path === "/forgot-password" || path === "/reset-password";
    const title = home
        ? "Medication journal"
        : registering
          ? "Create an account"
          : recovery
            ? "Reset password"
            : "Sign in";
    useEffect(() => {
        const controller = new AbortController();
        api.get("/session", { signal: controller.signal })
            .then(({ data }) => setSession({ state: "ready", user: data.user }))
            .catch(() => {
                if (!controller.signal.aborted) setSession({ state: "error" });
            });
        const restore = (event) => {
            if (event.persisted) window.location.reload();
        };
        window.addEventListener("pageshow", restore);

        return () => {
            controller.abort();
            window.removeEventListener("pageshow", restore);
        };
    }, []);
    useEffect(() => {
        if (home || !session.user) document.title = title + " · KalingaRx";
        else if (registering || path === "/login" || path === "/journal")
            window.location.replace("/dashboard");
    }, [home, path, registering, title, session.user]);

    if (session.user && !home)
        return (
            <Journal
                user={session.user}
                onProfileSaved={(user) => setSession({ state: "ready", user })}
            />
        );

    return (
        <>
            <a
                className="skip-link"
                href="#main-content"
            >
                Skip to main content
            </a>
            <PublicNav user={session.user} />
            {home ? (
                <Home user={session.user} />
            ) : session.state === "loading" ? (
                <main
                    className="loading-shell"
                    id="main-content"
                    role="status"
                >
                    Opening KalingaRx…
                </main>
            ) : (
                <main
                    className="spread"
                    id="main-content"
                    tabIndex="-1"
                >
                    <aside
                        className="cover"
                        aria-label="About KalingaRx"
                    >
                        <div className="cover-copy">
                            <p className="cover-title">
                                Medication
                                <br />
                                <em>journal.</em>
                            </p>
                            <p className="cover-description">
                                For patients and the family members who care for them.
                            </p>
                        </div>
                        <div
                            className="blister"
                            aria-hidden="true"
                        >
                            {Array.from({ length: 8 }, (_, i) => (
                                <span key={i} />
                            ))}
                        </div>
                    </aside>
                    <section
                        className="account-panel"
                        aria-labelledby="page-title"
                    >
                        <h1 id="page-title">{title}</h1>
                        {session.state === "error" ? (
                            <>
                                <p role="alert">We couldn’t connect to KalingaRx.</p>
                                <button
                                    className="action"
                                    onClick={() => window.location.reload()}
                                >
                                    Try again
                                </button>
                            </>
                        ) : recovery ? (
                            <PasswordRecovery resetting={path === "/reset-password"} />
                        ) : (
                            <AuthForm registering={registering} />
                        )}
                    </section>
                </main>
            )}
            <footer className="public-footer">
                <span>KalingaRx</span>
                <a href={session.user ? "/dashboard" : "/login"}>
                    {session.user ? "Open your dashboard" : "Sign in to your journal"}{" "}
                    <span aria-hidden="true">→</span>
                </a>
            </footer>
        </>
    );
}
