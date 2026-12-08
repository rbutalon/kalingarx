import { useState } from "react";
import JournalForm from "../journal/JournalForm.jsx";

export default function Account({ user, settings, onProfileSaved }) {
    const [notice, setNotice] = useState("");

    return (
        <section
            className="content-sheet account-panel"
            onChange={() => setNotice("")}
        >
            {settings ? (
                <>
                    <h2>Change password</h2>
                    <JournalForm
                        method="put"
                        url="/password"
                        label="Update password"
                        onSaved={() => setNotice("Password updated.")}
                    >
                        <p className="explain">
                            Use at least 8 characters for your new password.
                        </p>
                        <label>
                            Current password
                            <input
                                type="password"
                                name="current_password"
                                autoComplete="current-password"
                                maxLength={4096}
                                required
                            />
                        </label>
                        <label>
                            New password
                            <input
                                type="password"
                                name="password"
                                autoComplete="new-password"
                                minLength={8}
                                maxLength={72}
                                required
                            />
                        </label>
                        <label>
                            Confirm new password
                            <input
                                type="password"
                                name="password_confirmation"
                                autoComplete="new-password"
                                minLength={8}
                                maxLength={72}
                                required
                            />
                        </label>
                    </JournalForm>
                </>
            ) : (
                <JournalForm
                    method="patch"
                    url="/profile"
                    label="Save changes"
                    prepare={(fields) => ({
                        name: fields.get("name").trim(),
                        email: fields.get("email").trim().toLowerCase(),
                    })}
                    onSaved={(updated) => {
                        onProfileSaved(updated);
                        setNotice("Profile updated.");
                    }}
                >
                    <label>
                        Full name
                        <input
                            name="name"
                            autoComplete="name"
                            defaultValue={user.name}
                            maxLength={255}
                            required
                        />
                    </label>
                    <label>
                        Email address
                        <input
                            name="email"
                            type="email"
                            autoComplete="email"
                            defaultValue={user.email}
                            maxLength={255}
                            required
                        />
                    </label>
                </JournalForm>
            )}
            <p
                className="save-notice"
                role="status"
            >
                {notice}
            </p>
        </section>
    );
}
