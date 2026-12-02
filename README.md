# Hesabu Pharmacy - Stock, Expiry & Sales System

Multi-tenant pharmacy management application built with CodeIgniter 4, MySQL,
Bootstrap and Shield. It includes tenant and branch isolation, FEFO sales,
batch-level stock auditing, expiry/low-stock reports, PWA support and JSON API
endpoints for future native Android use.

## Main modules

- Super-admin tenant management
- Public 7-day demo requests with an admin approval queue and emailed owner credentials
- Pharmacy owners, managers and cashiers
- Branches, staff, suppliers and products
- Batch stock receiving, branch transfers, adjustments and write-offs
- FEFO point of sale, receipts and sale voiding
- 58 mm browser-print receipts with configurable shop name, PIN, branch/location and payment details (not an eTIMS fiscal receipt)
- Dashboard, daily reports and Excel/PDF exports
- Daily expiry and low-stock email command
- Responsive phone layouts with table-to-card views, PWA install support and an offline shell

## Running locally

```powershell
composer install
copy env .env
# Configure app.baseURL and database credentials in .env
php spark migrate --all
php spark serve
```

The `--all` option runs Shield's authentication-table migration before the
pharmacy schema, which has a foreign key to Shield's `users` table.

Demo requests are available at `/demo`. Super-admins can review and approve
requests at `/admin/demo-requests`; the seven-day trial begins when it is
approved. Configure `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `MAIL_PROTOCOL`,
`MAIL_HOST`, `MAIL_USER`, `MAIL_PASS`, `MAIL_PORT`, `MAIL_SMTP_CRYPTO`, and
`MAIL_ADMIN_EMAILS` in `.env` for SMTP delivery. The admin email list accepts
comma-separated addresses. When this setting is empty, registered super-admin
email addresses are used instead. If owner credentials cannot be emailed, the
admin queue provides a password reset-and-resend action.
Set `MAIL_PASS` to the password for the configured SMTP mailbox in the local
`.env` file; do not commit that password.

Create a superuser from an interactive terminal:

```powershell
php spark db:seed SuperUserSeeder
```

The seeder prompts for a username, email, and password. If that email already
belongs to an account, it asks before updating the account and granting
superuser access.

Run the daily alerts manually or through cPanel cron:

```powershell
php spark expiry:check
```

Run tests:

```powershell
vendor\bin\phpunit.bat
```

## Receipt printer integration

Every completed sale queues a receipt for its active branch in `print_jobs`.
The sale and queue entry are committed together, so a failed queue write does
not leave a sale without a print job.

Create a printer-only bearer token by posting the staff account credentials to
`POST /api/v1/auth/print-token` as form data (`email` and `password`). The
returned token has only the `print-jobs` scope; it cannot call the normal
sales, stock, or product API endpoints. Keep the token secret and revoke it
with `DELETE /api/v1/auth/print-token`.

The printer agent can poll `GET /api/v1/print-jobs` using
`Authorization: Bearer <token>`. It receives up to 50 pending jobs, oldest
first, with the receipt data in `payload`. After printing, acknowledge with
`POST /api/v1/print-jobs/{id}/complete`; report a permanent print failure with
`POST /api/v1/print-jobs/{id}/fail`. Jobs are restricted to the pharmacy and
branch associated with the token. Only pending jobs can be acknowledged.

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
