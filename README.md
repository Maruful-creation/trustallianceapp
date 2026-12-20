# TRUST ALLIANCE ERP

English-only Laravel ERP for the TRUST ALLIANCE member investment fund.

## Demo Login

- Email: `admin@trustalliance.local`
- Password: `ChangeMe123!`

Change this password immediately outside demo/local use.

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
