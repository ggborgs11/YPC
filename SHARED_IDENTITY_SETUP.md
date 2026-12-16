# YPC Shared Identity – staged implementation

YPC Portal is the central sign-in point. Carpass and MIS Ticketing retain their own databases, application users, roles, records and workflows. The identity database is separate from both application databases.

## Implemented on this feature branch

- `database/identity_schema.sql`: central user, account-link, one-time password setup, one-time SSO code and audit tables.
- `auth.php`: YPC login, password setup and short-lived one-use SSO code issuance.
- `tools/import_verified_accounts.php`: CLI-only importer for manually verified account mappings. It writes only to the YPC identity database.
- `tools/create_setup_link.php`: CLI-only one-time password setup link generator.
- `ypc_sso.php`: one-time callback in each app. Each callback consumes a code and starts that app's existing local user session.
- Carpass and MIS config examples include YPC identity DB settings and a feature flag. MIS and Carpass use separate session cookie names.

## Important: not enabled by default

`YPC_SSO_ENABLED` in Carpass and `ypc_sso_enabled` in MIS are false in the example configurations. Keep them false until account mapping and staging tests are complete. Existing `config.php` files are private and are not overwritten by Git updates; merge the new settings into them manually.

## Safe rollout

1. Back up the Carpass and MIS databases and verify that the backups can be restored.
2. Create a NEW MySQL database for YPC identity. Import only `database/identity_schema.sql` into that database. Do not import it into either existing application database.
3. Create a restricted identity DB account for the portal. The two app accounts need only the identity-table access required by their callback: read `ypc_sso_codes`, `ypc_account_links` and `ypc_users`, update `ypc_sso_codes`, and insert `ypc_login_audit`. Do not grant the apps access to the other app's database.
4. Copy the YPC `config.example.php` to `config.php`. Set the real portal HTTPS URL, identity DB credentials and the real HTTPS Carpass/MIS base URLs in `apps`.
5. Merge the new settings from each app's config example into its existing private `config.php`. Preserve each app's current DB credentials. Set the `ypc_identity_db` credentials to the restricted identity DB account. Do not commit any real config file or secret.
6. Export the existing `users` records from Carpass and MIS for reconciliation. Prepare a CSV using `tools/verified_account_mapping_template.csv`. Use the existing application user IDs. Set `verified` to `YES` only after IT has checked that the Carpass and MIS rows belong to the same employee. If usernames do not match or are ambiguous, resolve them manually before import. Never guess based on a display name alone.
7. Run `php tools/import_verified_accounts.php /secure/path/verified_accounts.csv` from the YPC project directory. The importer creates central identities and links; it does not alter either application database or copy application password hashes.
8. When ready to invite an employee, run `php tools/create_setup_link.php <ypc_user_id>`. Send that private link only to the verified employee. It is single-use and expires after the configured time. The employee chooses their own YPC password. Do not use one shared password for all employees.
9. Test on staging with one test employee who has both app links. Verify login, access to each app, correct local role/department, disabled/inactive account behavior, expired/reused code rejection, and that direct app login/registration is disabled after enabling SSO.
10. Only after successful tests, set the SSO feature flags to true in the private app configs. Keep the original app databases and backups unchanged.

## Deployment configuration notes

- Portal `config.php`: `app_url` must be the portal's real HTTPS origin; `apps.carpass` and `apps.mis` must be the HTTPS base URLs where each app's `ypc_sso.php` is reachable.
- Carpass private config: set `YPC_SSO_ENABLED`, `YPC_PORTAL_URL` and `YPC_ID_DB_*` constants.
- MIS private config: set `ypc_sso_enabled`, `ypc_portal_url` and `ypc_identity_db`.
- If apps and portal are on different cPanel accounts/hosts, use the actual MySQL hostname and allow only the required server IPs. Do not expose MySQL to employee devices.
- Use separate app session cookies. The SSO code is random, hashed at rest, audience-bound, single-use and short-lived.
- Existing app password hashes are not converted or reused. Existing application roles are not copied into a global role.

## Remaining before production

This is a staged SSO foundation, not yet a production approval. It still needs syntax/runtime testing on the target PHP version, DB privilege verification, HTTPS/domain configuration, rate limiting and MFA policy, and a full staging test. SSO logout across all three apps and administrative account-management UI are not implemented yet. Do not enable the feature flags on the live site until those tests pass.