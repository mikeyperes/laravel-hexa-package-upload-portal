# What this package owns

Files uploaded to the application: which record and owner they belong to, their limits, and their storage and removal.

- `Schema::create('uploaded_files'`: its table of uploaded files.
- `class UploadContextRegistry`: the list of records that may hold uploads, each with its access rule and limits.

## How to call it

- Call `hexa_package_upload_portal\Upload\Core\Authorization\UploadContextRegistry`: registers a kind of record that may hold uploads.
- Call `hexa_package_upload_portal\Upload\Core\Policies\UploadContextPolicy`: the access rule and limits of that kind of record.
- Call `hexa_package_upload_portal\Upload\Core\Services\UploadService`: stores, lists, deletes and cleans up files.
