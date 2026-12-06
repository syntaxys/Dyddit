# Backend & Administration

## Sign-In
Dyddit! uses **Passkeys (WebAuthn)** for secure, passwordless authentication:

* **Login:** Click *"Sign in with Passkey"* on the login screen and confirm the prompt using fingerprint, facial recognition, device PIN, or a hardware security key.
* **Security:** Your private key never leaves your device, reliably protecting your account against phishing and password leaks.

### Managing Your Own Passkeys & Password

Under **Security & Passkeys** (`/settings/security`), you can manage all sign-in methods for your own account:

### Managing Passkeys
* **Overview & Device Detection:** All registered passkeys are listed with creation date, last used timestamp, detected provider (e.g., *Apple Passkeys*, *Google Password Manager*, *1Password*, *Windows Hello*, *YubiKey*), and transport type. The passkey used for your current session is marked with **"Currently in use"**.
* **Rename:** Give each passkey a clear device name (e.g., *"Work MacBook"* or *"Personal iPhone"*) so you can easily identify your keys at any time.
* **Add Another Passkey:** Click **"Add new passkey"** to register additional devices or security keys. *Recommendation: Register at least two passkeys (e.g., laptop and smartphone) so you are never locked out if a device is lost.*
* **Remove Passkey:** Passkeys that are no longer needed can be deleted individually. To prevent accidental lockout, deleting your last remaining passkey is only allowed if a password is configured.

### Optional Password
* In addition to your passkeys, you can set a password (minimum 10 characters) to sign in with your primary email address on devices without passkey support.
* Once at least one passkey is registered, you can remove your password again at any time.

---

## Backup & Email Backup
System administrators can create a full backup of the database at any time under **Administration → Backup** (`/admin/backup`):

* **Consistent Snapshot:** Using SQLite `VACUUM INTO`, a clean, consistent snapshot of the database is created while the application is running without blocking active write operations.
* **Instant Download (ZIP):** Creates a consistent SQLite database snapshot and downloads it directly as a ZIP archive in your browser.
* **Manual Email Backup:** Sends the current database backup as a ZIP attachment to the configured recipient email address on demand.
* **Automated Email Backup (No Cronjob Required):** Enable scheduled interval delivery (daily, weekly, or monthly). Dyddit! automatically sends the backup in the background after serving a page request once the configured interval has elapsed—no external server cronjob is needed.

## Email Configuration
Under **Administration → Email** (`/admin/email`), Super-Admins can configure outgoing system email delivery:

### Email Settings
* **SMTP Relay Account:** Configure host, port, encryption (`TLS` / `SSL` / unencrypted), username, password, sender name, and sender email address. The SMTP password is stored encrypted (`AES-256-GCM`) in the database.
* **Email Signature Footer:** Optionally maintain a plain-text and HTML signature footer (e.g., company address or legal notices) that is automatically appended to all outgoing system emails (invitations, password resets, email verifications, and email backups).
* **Test Delivery:** Use the **Send test email** button to immediately verify the connection to your profile email address.

## Emergency Recovery
If an administrator loses their passkey or switches devices, access can be restored via the server console (SSH):

1. Connect to your server via SSH and navigate to the Dyddit! directory.
2. Run the following command:
   ```bash
   sudo -u www-data php8.3 bin/console dyddit:admin:recovery
   ```
3. The command generates a **one-time recovery link valid for 15 minutes**.
4. Open this link in your browser, update your email address if needed, and register a new passkey. Your existing passkeys remain intact unless you choose to remove them in your security settings.

---

# User Management, Roles & Security

Dyddit! relies on modern **Passkeys** for fast, phishing-resistant sign-in, while also supporting a classic **password** as an optional fallback.

---

## Role Model & Customizable Labels in Dyddit!

Dyddit! distinguishes three clearly separated permission levels. All displayed role names as well as the three business hierarchy levels (defaults: *Customer → Project → Task*) can be freely customized under **Administration → Labels & Names** (`/admin/labels`) and maintained separately per language (e.g., **German** and **English**):

1. **System Administrator (Role ID 0 – Default: *Super-Admin*):**
   * Lands directly on their personal profile settings (`/settings/general`) after signing in.
   * Exclusively responsible for technical system administration (user accounts, role & hierarchy labels, email/SMTP configuration, database backups) and monitoring system and invitation events in the right activity aside.
   * Intentionally has **no** access to business content (customers, projects, tasks, time entries).
2. **Content Administrator (Role ID 1 – Default: *Admin*):**
   * Lands directly on the **Time Tracking Overview** (`/time-tracking`) after signing in.
   * Responsible for business organization (customers, projects, tasks, budgets, hourly rates, billing status, as well as PDF reports and spreadsheet exports).
   * Can invite new team members (Role ID 2) and enable or disable their accounts.
   * *Note:* At least one active user with Role ID 1 must exist in order to manage business content.
3. **Team Member (Role ID 2 – Default: *Member*):**
   * Also lands directly on the **Time Tracking Overview** (`/time-tracking`) after signing in.
   * Logs, edits, and rebooks their own time entries within assigned tasks, marks their own entries as *paid*, and exports personal timesheets—without visibility into hourly rates or budgets.

---

## Inviting & Managing Users

Under **User Management** (`/admin/users`), the following features are available depending on your role:

### Inviting New Users
1. Enter the **Display Name**, **Email Address**, and desired **Role**.
2. Click **"Invite User"**.
   * If outgoing email (SMTP) is configured, the invited person automatically receives an email with an **activation link valid for 7 days**.
   * In addition (or if SMTP is not configured yet), you can copy the invitation link directly to your clipboard via **"Copy invitation link"** and share it manually.
3. Using the invitation link, the invited user sets up either a **Passkey** or a **Password**, which activates their account and automatically verifies their email address.

### Managing Accounts
* **Enable / Disable:** Disabled accounts can no longer sign in; active sessions are terminated immediately while preserving all historical data.
* **Change Role & Delete (System Administrator, ID 0 only):** System administrators can change user roles, configure global role and hierarchy labels, and permanently delete test or unused accounts including their passkeys.
