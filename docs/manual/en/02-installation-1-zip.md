# Installation Without Console (Release ZIP & FTP/SFTP)

This is the recommended method for running Dyddit! SE with a web hosting provider offering a package without SSH access.

1. **Download & extract the release:** Download the pre-packaged release archive (`dyddit-standard-edition.zip`, including the `vendor/` directory) from GitHub and extract it onto your web space (e.g., to `/var/www/dyddit`).
2. **Set the document root:** Point your domain or subdomain to the **`public/`** subdirectory—see examples in [Web Server Configuration with Apache](02-installation-apache.md) or [Web Server Configuration with Nginx](02-installation-nginx.md).
3. **Important: Create `.env.local`!** In the project root next to `.env`, create a file named `.env.local` containing your environment variables—see [Configuring the App via `.env.local`](02-installation.md#configuring-the-app-via-envlocal).
4. **Check write permissions:** Make sure the web server user (e.g., `www-data`) has write permissions for the **`var/`** directory.
5. **Initial setup in the browser:** Open the application in your browser. On the first request, Dyddit! **automatically** creates the SQLite database (`var/data.db`) and redirects you straight to the initial Super-Admin registration (`/setup`).
