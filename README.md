# TRUST ALLIANCE ERP

English-only Laravel ERP for the TRUST ALLIANCE member investment fund.

## Initial Admin Setup

No default administrator account or password is shipped. Before running
`php artisan migrate --seed`, set `ERP_ADMIN_EMAIL` and a unique
`ERP_ADMIN_PASSWORD` of at least 16 characters in `.env`. The seeder creates
the account only if that email does not already exist and never resets an
existing administrator's password. Do not commit bootstrap credentials.

## Local Setup

Requirements: PHP 8.2+ for this environment, MySQL 8 or MariaDB, Composer.

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### XAMPP

Place the project folder under `htdocs` and open
`http://localhost/<folder-name>/`. The root Apache rewrite forwards requests
to Laravel's `public` directory; Apache must have `mod_rewrite` enabled and
allow `.htaccess` overrides for the project folder.

SQLite is supported for local development. For production, configure MySQL
in `.env`, use HTTPS, private document storage, encrypted backups, and a
separate test environment.

## Deploy on a Hostinger VPS with Dockploy

1. Install Dockploy on your Hostinger VPS and connect it to this repository.
   Deploy using the `docker-compose.yml` Compose file.
2. Point your domain's DNS A record to the VPS IP address, then allow inbound
   traffic on ports 80 and 443 in the Hostinger firewall.
3. Add these environment variables to the Dockploy application:
   - `APP_KEY`: generate with `php artisan key:generate --show`.
   - `APP_URL`: the public HTTPS URL assigned to the app.
   - `MYSQL_PASSWORD`: a strong password for the application database user.
   - `MYSQL_ROOT_PASSWORD`: a different strong MySQL root password.
4. Deploy the stack. In Dockploy's domain settings, route the public domain to
   the `app` service on port `80`.

The Compose stack builds the production image, waits for MySQL, runs pending
migrations, and starts FrankenPHP. MySQL data and locally stored member
documents use persistent Docker volumes. Back up these volumes regularly.
For production member documents, configure private S3-compatible storage
instead of relying solely on local volume storage.

If deploying with Nixpacks instead of the Compose file, configure the app with
a persistent MySQL database (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`). Nixpacks does not provision
a database or persistent database storage. The production app defaults to
MySQL and runs migrations before starting; without a working database
connection, startup will fail instead of silently using an ephemeral SQLite
file. Set `APP_URL` to the public `https://` URL so generated links use the
correct host and scheme.

The database is migrated but not seeded automatically. To initialize ERP
accounts, set `ERP_ADMIN_EMAIL` and a unique `ERP_ADMIN_PASSWORD` in Dockploy,
redeploy, then run `php artisan db:seed` once from the app container console.
Remove the password from Dockploy after seeding and redeploy.

## Implemented MVP

- Custom login and logout
- Member application register
- Member applications collect share quantity and NID, profile, and signature uploads stored on the private disk
- Share purchase request
- Central approval center for pending share purchases and membership applications
- Super Admin pending-share edit and rejection controls with audit records
- Maker-checker approval restriction
- Role-restricted share approval access
- Super Admin global authorization access across Laravel policies and abilities
- Super Admin-managed role-to-panel permission matrix, enforced on routes and sidebar
- Super Admin member login provisioning for approved members, with one-time password setup links
- Member portal with personal login IDs, reports, activity, status, and profile; member records are scoped to the signed-in account
- Balanced share-purchase journal posting
- Executive dashboard
- Audit log records

No monthly deadline or late fee is implemented.
Member login accounts can be created from Users & Roles after membership approval.
Members set their own passwords through expiring reset links; configure SMTP in `.env`
for real email delivery (the default local `log` mailer writes messages to application logs).
Super Admin has unrestricted application and panel access. Explicit business controls
do not block Super Admin approval decisions: Super Admin may approve or reject any pending
approval, including their own, and directly admit pending members. All such decisions are
audited. Posted financial entries and approved NAV remain immutable and require reversal
or a new version for correction.
