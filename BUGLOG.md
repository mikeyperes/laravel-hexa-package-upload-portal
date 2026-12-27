# Bug log

## UPLOAD-PORTAL-BUG-002 - The "max files" field had no effect - 2026-12-26
- Symptom: a number saved as Max Files Per Upload changed nothing; an upload still took up to 20 files. The page also always showed the built-in values, not the saved ones.
- Impact: an administrator could not lower or raise the limit. No upload was lost.
- Root cause: the page saved the number as `upload_portal_max_files`, while the upload reads `upload_portal_max_files_per_upload`. The page filled its fields from the config file.
- Fix: 2.0.10. `PortalSettings` names every field once, for the page, the check and the save, and reads the values the upload uses.
- Guard: `PortalSettingsTest::test_the_saved_file_limit_is_applied_to_an_upload`.

## UPLOAD-PORTAL-BUG-001 - The settings save accepted any setting name - 2026-12-26
- Symptom: `POST /upload-portal/settings` wrote whatever name and value it was sent into Hexa Core's settings, without a record.
- Impact: security. Anyone with administrator access could overwrite any setting of the application through it. No use of it was found.
- Root cause: the name was taken from the request and checked only for its length.
- Fix: 2.0.10. Only the five fields of the page are accepted, each checked by its kind. A request with any other name is refused whole, and every save is written to the activity log with the values before and after.
- Guard: `PortalSettingsTest::test_a_name_that_is_not_the_portals_own_is_refused` and `test_a_bad_value_is_refused`.
