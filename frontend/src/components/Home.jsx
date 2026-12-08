import { useEffect } from "react";
import Icon from "./Icon.jsx";

export default function Home({ user }) {
    useEffect(() => {
        if (window.location.hash)
            document.getElementById(window.location.hash.slice(1))?.scrollIntoView();
    }, []);

    return (
        <main
            id="main-content"
            tabIndex="-1"
            className="home"
        >
            <section className="home-hero">
                <div className="hero-copy">
                    <h1>
                        Your medication
                        <br />
                        <em>journal.</em>
                    </h1>
                    <p>
                        Keep your medication schedule, dose history, and family caregivers
                        together in one place.
                    </p>
                    <div className="hero-actions">
                        <a
                            className="button-link"
                            href={user ? "/dashboard" : "/register"}
                        >
                            {user ? "Open your dashboard" : "Create your journal"}{" "}
                            <Icon name="arrow" />
                        </a>
                        <a
                            className="inline-link"
                            href="#how-it-works"
                        >
                            How it works
                        </a>
                    </div>
                </div>
                <div className="hero-picture">
                    <img
                        src="/images/family-journal.webp"
                        alt="A mother and daughter reviewing a journal together at home"
                        width="960"
                        height="640"
                        fetchPriority="high"
                    />
                </div>
            </section>
            <section
                id="how-it-works"
                className="home-section"
            >
                <h2>How it works</h2>
                <div className="feature-list">
                    <article>
                        <Icon name="medication" />
                        <h3>Organize medications</h3>
                        <p>
                            Keep the name, dosage, and frequency for each medication in your
                            journal.
                        </p>
                    </article>
                    <article>
                        <Icon name="calendar" />
                        <h3>Follow your schedule</h3>
                        <p>
                            See what’s due today and what’s coming up, with dates and times in
                            order.
                        </p>
                    </article>
                    <article>
                        <Icon name="history" />
                        <h3>Record each dose</h3>
                        <p>
                            Mark a dose as taken or missed and look back through your history.
                        </p>
                    </article>
                </div>
            </section>
            <section
                id="caregivers"
                className="care-band"
            >
                <div>
                    <h2>For family caregivers</h2>
                    <p>
                        Once a patient grants access, you can manage their medication schedule
                        and follow their dose history.
                    </p>
                </div>
                <a
                    className="button-link"
                    href={user ? "/journal/care-team" : "/register?role=caregiver"}
                >
                    {user ? "View care team" : "Create a caregiver account"}{" "}
                    <Icon name="arrow" />
                </a>
            </section>
        </main>
    );
}
