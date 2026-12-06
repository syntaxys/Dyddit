# Dyddit! SE – Context: Authentication & Security (`CONTEXT_AUTH`)

## Entities & Traits
- `User` (`dyddit_user`): Uses `UserProfileTrait`, `UserEmailTrait`, `UserAuthenticationTrait`.
- `UserEmailTrait`: `email` (unique), `emailVerifiedAt`, `backupEmail`, `backupEmailVerifiedAt`, `pendingEmail`, `pendingBackupEmail`, `emailVerificationToken`, `emailVerificationExpiresAt`.
- `UserAuthenticationTrait`: `password` (nullable), `passwordResetToken`, `passwordResetExpiresAt`, `recoveryToken`, `recoveryExpiresAt`, `invitationToken`, `invitationExpiresAt`.
- `WebauthnCredential` (`dyddit_webauthn_credential`): Passkeys (`userHandle` = `User::$uuid`, `label`, `createdAt`, `lastUsedAt`, `aaguid`, `transports`).

## Services & Repositories
- `WebauthnUserRepository` / `WebauthnCredentialRepository`: WebAuthn adapters; links newly registered passkeys to the `User` during setup, recovery, and invitation onboarding, and stores the active session's credential ID (`dyddit.current_passkey_id`).
- `PasskeyMetadataResolver`: Identifies passkey providers via `AAGUID` (Apple, Google, 1Password, Bitwarden, Windows Hello, YubiKey, etc.) and transport types.
- `UserChecker`: Blocks disabled users (`isActive === false`) on passkey login, password login, and active sessions.

## Routes & Features
- **Post-Login Routing (`DashboardController` – `/`):**
  - Redirects `ROLE_SUPER_ADMIN` (`0`) to `/settings/general` and redirects `ROLE_ADMIN` (`1`) / `ROLE_USER` (`2`) to `/time-tracking`.
- **Auth (`SecurityController` + `public/js/auth.js`):**
  - `/setup`: Initial Super-Admin passkey registration (only available while `hasAnyUser() === false`).
  - `/login` & `/logout`: Passkey-first login + optional email/password login.
  - `/invite/{token}` & `/invite/{token}/switch-account`: Invitation acceptance via passkey or password (includes account-switch prompt when another user is already signed in; invalid/expired links redirect cleanly to `/login` with a flash message).
  - `/reset-password` & `/reset-password/{token}`: Email password reset flow (1-hour validity).
  - `/recovery/{token}` & CLI `php8.3 bin/console dyddit:admin:recovery`: 15-minute emergency recovery link for Super-Admins (`0`) and Admins (`1`).
- **User Settings (`ProfileSettingsController`, `SecuritySettingsController`):**
  - `/settings/general` & `/verify-email/{token}`: Profile details, preferred locale, primary & backup email verification (24-hour token).
  - `/settings/security`: Multi-passkey management (list with current-session badge & provider metadata, rename, add new passkey, delete with lockout protection), optional password management.
- **Session Expiry Handling (`public/js/modal.js`):**
  - Performs a lightweight `HEAD` request when opening a `<dialog>` modal and reloads immediately to `/login` if the session has expired.
