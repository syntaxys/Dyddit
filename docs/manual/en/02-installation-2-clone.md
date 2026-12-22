# Installation via Git & Console

The application can be installed directly by cloning it from GitHub:

1. **Clone the repository:**
   ```bash
   git clone https://github.com/syntaxys/Dyddit /PATH/TO/Dyddit
   cd /PATH/TO/Dyddit
   ```

2. **Create `.env.local` in the project root:**
   Create the file `.env.local` containing your production settings (`APP_ENV=prod`, `APP_SECRET`, `APP_URL`, `WEBAUTHN_RP_ID`, `WEBAUTHN_ALLOWED_ORIGIN`—see [Configuring the App via `.env.local`](02-installation.md#configuring-the-app-via-envlocal)).

3. **Install dependencies:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
   *(If Composer was downloaded locally into the project directory, run `php bin/composer install --no-dev --optimize-autoloader` instead.)*

4. **Set permissions for the web server:**
   ```bash
   chown -R www-data:www-data /PATH/TO/Dyddit
   ```

5. **Warm up the cache:**
   ```bash
   sudo -u www-data php bin/console cache:clear
   ```

6. **Initial setup in the browser:** Open your URL and register the initial Super-Admin at `/setup`.
