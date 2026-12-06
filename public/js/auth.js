document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('auth-container');
    const errorBox = document.getElementById('error-box');
    if (!container || !errorBox) {
        return;
    }

    const config = {
        creationOptionsUrl: container.dataset.creationOptionsUrl || '',
        creationResultUrl: container.dataset.creationResultUrl || '',
        requestOptionsUrl: container.dataset.requestOptionsUrl || '',
        requestResultUrl: container.dataset.requestResultUrl || '',
        dashboardUrl: container.dataset.dashboardUrl || '',
        userEmail: container.dataset.userEmail || '',
        userDisplayName: container.dataset.userDisplayName || '',
        messages: {
            optionsFailed: container.dataset.msgOptionsFailed || 'Error preparing passkey.',
            registerFailed: container.dataset.msgRegisterFailed || 'Failed to save passkey.',
            registerAborted: container.dataset.msgRegisterAborted || 'Passkey creation aborted.',
            loginOptionsFailed: container.dataset.msgLoginOptionsFailed || 'Could not load login options.',
            loginFailed: container.dataset.msgLoginFailed || 'Login failed.',
            loginAborted: container.dataset.msgLoginAborted || 'Login aborted.'
        }
    };

    function showError(msg) {
        errorBox.textContent = msg;
        errorBox.classList.add('is-visible');
    }

    function clearError() {
        errorBox.classList.remove('is-visible');
    }

    async function registerPasskey(username, displayName) {
        const optRes = await fetch(config.creationOptionsUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, displayName })
        });
        if (!optRes.ok) {
            throw new Error(config.messages.optionsFailed);
        }
        const optionsJSON = await optRes.json();

        const publicKey = PublicKeyCredential.parseCreationOptionsFromJSON(optionsJSON);
        const credential = await navigator.credentials.create({ publicKey });

        const regRes = await fetch(config.creationResultUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(credential.toJSON())
        });
        if (!regRes.ok) {
            throw new Error(config.messages.registerFailed);
        }

        window.location.href = config.dashboardUrl;
    }

    const setupForm = document.getElementById('setup-form');
    if (setupForm) {
        setupForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearError();

            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();

            try {
                await registerPasskey(email, name);
            } catch (err) {
                showError(err && err.message ? err.message : config.messages.registerAborted);
            }
        });
    }

    const recoveryForm = document.getElementById('recovery-form');
    if (recoveryForm) {
        recoveryForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearError();

            const email = document.getElementById('recovery_email').value.trim();

            try {
                await registerPasskey(email, config.userDisplayName);
            } catch (err) {
                showError(err && err.message ? err.message : config.messages.registerAborted);
            }
        });
    }

    const inviteForm = document.getElementById('invite-form');
    const inviteNameInput = document.getElementById('invite_name');
    const invitePasswordNameInput = document.getElementById('invite_password_name');

    if (inviteNameInput && invitePasswordNameInput) {
        inviteNameInput.addEventListener('input', () => {
            invitePasswordNameInput.value = inviteNameInput.value;
        });
    }

    if (inviteForm) {
        inviteForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearError();

            const name = inviteNameInput ? inviteNameInput.value.trim() : '';

            try {
                await registerPasskey(config.userEmail, name || config.userDisplayName);
            } catch (err) {
                showError(err && err.message ? err.message : config.messages.registerAborted);
            }
        });
    }

    const loginBtn = document.getElementById('login-btn');
    if (loginBtn) {
        loginBtn.addEventListener('click', async () => {
            clearError();

            try {
                const optRes = await fetch(config.requestOptionsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({})
                });
                if (!optRes.ok) {
                    throw new Error(config.messages.loginOptionsFailed);
                }
                const optionsJSON = await optRes.json();

                const publicKey = PublicKeyCredential.parseRequestOptionsFromJSON(optionsJSON);
                const assertion = await navigator.credentials.get({ publicKey });

                const loginRes = await fetch(config.requestResultUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(assertion.toJSON())
                });
                if (!loginRes.ok) {
                    throw new Error(config.messages.loginFailed);
                }

                window.location.href = config.dashboardUrl;
            } catch (err) {
                showError(err && err.message ? err.message : config.messages.loginAborted);
            }
        });
    }
});
