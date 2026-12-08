import { useEffect, useRef } from "react";
import Icon from "./Icon.jsx";

export function Brand() {
    return (
        <a
            className="brand"
            href="/"
            aria-label="KalingaRx home"
        >
            <span
                className="brand-mark"
                aria-hidden="true"
            >
                ✚
            </span>
            <span>
                Kalinga<i>Rx</i>
            </span>
        </a>
    );
}

export function MobileMenu({ children }) {
    const drawer = useRef(null);
    useEffect(() => {
        const desktop = window.matchMedia("(min-width: 801px)");
        const close = () => {
            if (desktop.matches && drawer.current.open) drawer.current.close();
        };
        desktop.addEventListener("change", close);

        return () => desktop.removeEventListener("change", close);
    }, []);

    return (
        <div className="mobile-menu">
            <button
                className="menu-trigger"
                aria-label="Open navigation"
                aria-haspopup="dialog"
                onClick={() => drawer.current.showModal()}
            >
                <Icon name="menu" />
            </button>
            <dialog
                ref={drawer}
                className="nav-drawer"
                aria-label="Site navigation"
                onClick={(e) => {
                    if (e.target === drawer.current || e.target.closest("a"))
                        drawer.current.close();
                }}
            >
                <div className="drawer-sheet">
                    <div className="drawer-head">
                        <Brand />
                        <button
                            className="menu-trigger"
                            aria-label="Close navigation"
                            onClick={() => drawer.current.close()}
                        >
                            <Icon name="close" />
                        </button>
                    </div>
                    {children}
                </div>
            </dialog>
        </div>
    );
}

function PublicLinks({ showSignIn = false }) {
    return (
        <nav aria-label="Website">
            <a href="/#how-it-works">How it works</a>
            <a href="/#caregivers">For caregivers</a>
            {showSignIn && <a href="/login">Sign in</a>}
        </nav>
    );
}
export function PublicNav({ user }) {
    return (
        <header className="public-bar">
            <div className="public-bar-inner">
                <Brand />
                <div className="desktop-public-links">
                    <PublicLinks />
                </div>
                <nav
                    className="public-actions"
                    aria-label="Account"
                >
                    {user ? (
                        <a
                            className="button-link"
                            href="/dashboard"
                        >
                            Dashboard
                        </a>
                    ) : (
                        <>
                            <a
                                className="header-sign-in"
                                href="/login"
                            >
                                Sign in
                            </a>
                            <a
                                className="button-link"
                                href="/register"
                            >
                                Create account
                            </a>
                        </>
                    )}
                </nav>
                <MobileMenu>
                    <PublicLinks showSignIn={!user} />
                </MobileMenu>
            </div>
        </header>
    );
}
