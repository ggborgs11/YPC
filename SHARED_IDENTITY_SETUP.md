# YPC Shared Identity – implementation foundation

This branch adds the central identity database foundation. It is deliberately separate from the Carpass and MIS Ticketing databases.

## Files
- `database/identity_schema.sql`: creates the YPC identity tables only.
- `config.example.php`: sample configuration; copy to `config.php`, fill in a dedicated YPC database account, and never commit the real file.
- `includes/identity.php`: PDO, hardened session, CSRF, audit and HTTPS helpers.

## Safe installation order
1. Back up all three existing application databases.
2. Create a NEW database named for YPC identity (example: `ypc_identity`) and a restricted database user.
3. Import only `database/identity_schema.sql` into that new database.
4. Copy `config.example.php` to `config.php`; configure HTTPS URL and credentials.
5. Do not alter or import into the existing Carpass or MIS databases.

## Account migration rules
- Existing application password hashes cannot be reversed to recover employee passwords.
- Create YPC accounts only after matching and verifying the employee's existing Carpass and MIS accounts.
- Link accounts using `ypc_account_links`; do not assume IDs match across databases.
- Issue single-use, expiring password setup links so each employee chooses their own YPC password.
- Never bulk-copy app-specific roles into a global role. Carpass and MIS roles remain app-specific.

## Current status
This is the central schema and security-helper foundation, not a complete SSO deployment. The portal login, one-time setup workflow, and both application SSO adapters must be implemented and tested before enabling employee access. No production database is changed by these files.
