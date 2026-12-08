import { useEffect } from "react";
import { Brand, MobileMenu } from "../components/SiteNav.jsx";
import Icon from "../components/Icon.jsx";
import AccountMenu from "./AccountMenu.jsx";
import { NotificationBell } from "./Notifications.jsx";
import { followJournalLink, sections } from "./navigation.js";

function SidebarLinks({ current, user }) {
    return (
        <>
            <nav
                className="rail-nav"
                aria-label="Journal"
            >
                {sections.slice(0, 4).map((section) => (
                    <a
                        key={section.path}
                        href={section.path}
                        aria-current={current.path === section.path ? "page" : undefined}
                    >
                        <Icon name={section.icon} />
                        {section.title}
                    </a>
                ))}
            </nav>
            <AccountMenu
                user={user}
                sidebar
            />
        </>
    );
}

export default function Workspace({
    user,
    section,
    selector,
    inbox,
    pending,
    refreshRequests,
    children,
}) {
    useEffect(() => {
        document.title = section.title + " · KalingaRx";
    }, [section]);

    return (
        <div
            className="workspace"
            onClick={followJournalLink}
        >
            <a
                className="skip-link"
                href="#main-content"
            >
                Skip to main content
            </a>
            <header className="workspace-bar">
                <div className="workspace-brand">
                    <MobileMenu>
                        <SidebarLinks
                            current={section}
                            user={user}
                        />
                    </MobileMenu>
                    <Brand />
                </div>
                <nav
                    className="top-nav"
                    aria-label="Workspace"
                >
                    <a
                        className="workspace-home"
                        href="/dashboard"
                    >
                        Medication journal
                    </a>
                    <div className="top-actions">
                        <NotificationBell
                            unread={inbox.data?.unread || 0}
                            pending={pending}
                            current={section.title === "Notifications"}
                            refresh={() => {
                                inbox.refresh();
                                refreshRequests();
                            }}
                        />
                        <AccountMenu user={user} />
                    </div>
                </nav>
            </header>
            <div className="workspace-layout">
                <aside className="sidebar">
                    <SidebarLinks
                        current={section}
                        user={user}
                    />
                </aside>
                <main
                    className="journal"
                    id="main-content"
                    tabIndex="-1"
                >
                    <div
                        className="journal-page"
                        key={section.path}
                    >
                        <div className="page-heading">
                            <h1 className="workspace-title">{section.title}</h1>
                            {selector}
                        </div>
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
