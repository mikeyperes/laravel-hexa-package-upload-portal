# laravel-hexa-package-upload-portal

Provide a reusable image upload widget and an upload API with host-registered authorization contexts and per-context quotas.

## Identity

- Kind · Laravel package
- Package slug · `upload-portal`
- Composer · `hexawebsystems/laravel-hexa-package-upload-portal`
- PHP namespace · `hexa_package_upload_portal`
- Version · `2.0.9`
- Requires PHP · `^8.2`
- Installed on · Publish

## Features

- Add the widget from `resources/views/components/upload-portal.blade.php`. Use the upload API to add, list, delete, or clean up files.
- `src/Upload/Core/Services/UploadService.php` enforces authorization and quotas and manages storage and file records. `src/Upload/Storage/Services/StorageService.php` validates file types and manages the configured disk.

## How it is used

These routes use the application’s authenticated web and role middleware. The settings and raw test pages also require admin access.

| Route | Name |
| --- | --- |
| `POST /upload-portal/upload` | `upload-portal.upload` |
| `GET /upload-portal/files` | `upload-portal.files` |
| `DELETE /upload-portal/delete/{id}` | `upload-portal.delete` |
| `POST /upload-portal/cleanup` | `upload-portal.cleanup` |
| `GET /upload-portal/settings` | `upload-portal.settings` |
| `POST /upload-portal/settings` | `upload-portal.settings.save` |
| `GET /raw-upload-portal` | `upload-portal.raw` |

## Settings

- `upload_portal_upload_dir` and `upload_portal_temp_dir` default to `uploads` and `uploads/temp`. The admin screen can save these settings.
- `upload_portal_allowed_types` defaults to `jpg`, `jpeg`, `png`, `gif`, and `webp`. The admin screen also saves `upload_portal_max_file_size`, whose default is `10240` KiB.
- `upload-portal.disk` defaults to `UPLOAD_PORTAL_DISK` or `public`. The package configuration sets `max_files_per_upload` to `20`, `max_active_files` to `100`, and `max_aggregate_size` to `102400` KiB by default. It also defines the extension-to-MIME mapping and the quota lock timeouts.

## Stored data

- `uploaded_files` records uploads, context and owner associations, storage metadata, and upload status. `2026_04_05_000001_create_uploaded_files_table.php` creates it and `2026_08_30_000002_add_upload_quota_lookup_index.php` adds the quota lookup index.

## Extension points

- Register host actions and quotas with `UploadContextRegistry::register()` and `UploadContextPolicy`.

## What it calls

Laravel filesystem, Hexa Core settings and asset registry, and the User Roles package for admin-only pages.

## Code layout

- `src/` contains the provider and package implementation.
- `routes/` registers the package’s web routes.
- `config/` holds package defaults.
- `resources/` contains the package views and any browser assets.
- `database/migrations/` defines the package tables and indexes.

## Tests

Coverage lives in `tests/Feature/FrontendArchitectureTest.php`, `tests/Feature/UploadPortalHardeningTest.php`.

From the Publish application root, run `vendor/bin/phpunit packages/hexawebsystems/laravel-hexa-package-upload-portal/tests`.
