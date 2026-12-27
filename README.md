# laravel-hexa-package-upload-portal

Gives a host application an upload window and an upload service that keeps files per record and per owner, within limits the host sets. It does not resize images, publish files to a website or delete temporary files on a schedule; the host asks for the clean-up.

## Identity

- Kind: Laravel package
- Package slug: `upload-portal`
- Composer name: `hexawebsystems/laravel-hexa-package-upload-portal`
- PHP namespace: `hexa_package_upload_portal`
- Version: `2.0.10`
- Installed on: Publish

## Required packages and tools

- PHP `^8.2`: the language, declared in `composer.json`.
- Laravel: routes, views, migrations, models, file storage and the lock that keeps two uploads apart. Not declared in `composer.json`.
- Alpine.js: the upload window and the settings page, loaded by the host's layout.
- Hexa Core: settings storage, the page layout, sign-in and role checks, sidebar link, package card, script registration, documentation entry and activity log. Not declared in `composer.json`.
- `hexawebsystems/laravel-hexa-package-user-roles` `*`: the extra admin check on the settings and test pages. Declared in `composer.json` without a minimum version.

## Features

- **Upload window.** Add it to a page with `@include('upload-portal::components.upload-portal', ['context' => 'article', 'contextId' => $id, 'multi' => true])`. It uploads by drag or by choosing files, lists the files and deletes them. Main files: `resources/views/components/upload-portal.blade.php` and `resources/js/upload-portal.js`.
- **Contexts.** Every file belongs to a context (a kind of record, such as an article), a record number and an owner. The routes serve only contexts the host has registered, and ask the host's rule before each upload, list, delete or clean-up. Main file: `src/Upload/Core/Authorization/UploadContextRegistry.php`.
- **Limits.** Each upload is checked for size, for a file type that matches the file's real content, and for the number and total size of files already kept for that context, record and owner. One upload per owner and record runs at a time.
- **All or nothing.** When one file of a batch fails, no file and no row of that batch is kept.
- **Upload service.** `UploadService` in `src/Upload/Core/Services/UploadService.php` gives other code `upload()`, `uploadBatch()`, `getFiles()`, `findFile()`, `delete()`, `cleanupBatch()`, `cleanup()` and `getTempPath()`. It checks the limits but not the host's access rule: called directly, it also accepts a context nobody registered and then uses the package's own limits. Without an owner, `getFiles()`, `findFile()`, `delete()` and the clean-up reach every owner's files.

## How it is used

Every route needs a signed-in user whose role allows that route name (`web`, `auth`, `locked`, `system_lock`, `two_factor`, `role`). The last three also need admin access (`EnsureAdminAccess`).

| Route | Name | What it does |
| --- | --- | --- |
| `POST /upload-portal/upload` | `upload-portal.upload` | Uploads `files` for a `context` and `context_id`; temporary unless `temp` is false |
| `GET /upload-portal/files` | `upload-portal.files` | Lists the user's own files for a `context` and `context_id` |
| `DELETE /upload-portal/delete/{id}` | `upload-portal.delete` | Deletes one of the user's own files |
| `POST /upload-portal/cleanup` | `upload-portal.cleanup` | Deletes the user's temporary files of a `context` and `context_id`, 100 at a time or `limit` up to 500, from `cursor` |
| `GET /upload-portal/settings` | `upload-portal.settings` | Settings page |
| `POST /upload-portal/settings` | `upload-portal.settings.save` | Saves the page's five fields together; refuses any other name |
| `GET /raw-upload-portal` | `upload-portal.raw` | Test page |

The package has no commands.

## Settings

A value saved in Hexa Core's settings as `upload_portal_<name>` wins over the same name in `config/upload-portal.php`. The settings page at `/upload-portal/settings` saves the first five, checks each one and writes the change to the activity log:

- `upload_portal_upload_dir`: folder for kept files, inside the upload storage. Default `uploads`.
- `upload_portal_temp_dir`: folder for temporary files. Default `uploads/temp`.
- `upload_portal_allowed_types`: allowed file endings, chosen from those in `allowed_mime_types`. Default `jpg`, `jpeg`, `png`, `gif`, `webp`.
- `upload_portal_max_file_size`: largest file in KB, up to `max_aggregate_size`. Default `10240`.
- `upload_portal_max_files_per_upload`: files in one upload, up to `max_active_files`. Default `20`.
- `max_active_files`: files kept per context, record and owner. Default `100`.
- `max_aggregate_size`: their total size in KB. Default `102400`.
- `disk`: where files are stored. Default `public`, environment value `UPLOAD_PORTAL_DISK`.
- `allowed_mime_types`: the real content types accepted for each file ending.

Only in the config file:

- `lock_seconds` and `lock_wait_seconds`: how long an upload holds its turn, default `300`, and how long the next one waits, default `10`.
- `enabled`: default `true`. When `false`, the package loads no routes, views or migrations.
- `version`: the package version.

The upload window shows the saved number of files, and the size and types from the config file. A registered context uses the size, kept-file and type limits its policy sets, not the settings above.

## Stored data

- `uploaded_files`: one row per file, with its name, original name, path, disk, size, content type, context, record number, owner and status (`temp`, `permanent` or `deleted`). A deleted file keeps its row.
- The files themselves, on the configured disk.

The migrations are in `database/migrations/`.

## Extension points

- `UploadContextRegistry::register($context, $policy)`: the host adds a context with an `UploadContextPolicy`, or an array with `authorize`, `max_active_files`, `max_file_bytes`, `max_total_bytes` and `allowed_types`. A context name is matched exactly.
- Browser events from the upload window: `upload-portal:uploaded`, `upload-portal:deleted` and `upload-portal:error`.

## What it calls

- Hexa Core: `Setting`, `ActivityLog`, `PackageRegistryService`, `PackageAssetRegistry`, `DocumentationService` and `hexaLog()`.
- User Roles: `EnsureAdminAccess`.
- No outside service.

## Code layout

- `src/Upload/Core/`: the routes' controller, the contexts and their policy, and `UploadService`.
- `src/Upload/Storage/`: the file storage and its settings.
- `src/Upload/Media/`: the file model.
- `src/Upload/Settings/`: the settings page and the list of settings it may save.
- `src/Providers/`: the service provider.
- `config/`, `routes/`, `database/migrations/`, `resources/`: defaults, routes, table, pages and script.
- `tests/`: the tests.
- `BUGLOG.md`: the bug log. Its entries are named `UPLOAD-PORTAL-BUG-<number>`.

## Tests

Covered: unknown and refused contexts, the limits across several uploads, a failed batch leaving nothing behind, failed deletes, clean-up in batches, content types, the settings page's save, the routes' access rules, the registry and the upload script.

Run from the application root: `php scripts/test-packages.php --package=laravel-hexa-package-upload-portal`
