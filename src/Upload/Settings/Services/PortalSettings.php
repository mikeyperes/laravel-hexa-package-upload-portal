<?php

namespace hexa_package_upload_portal\Upload\Settings\Services;

use hexa_core\Models\Setting;
use hexa_package_upload_portal\Upload\Storage\Services\StorageService;

/** The settings the portal's page shows and may save: their names, their rules and their current values. */
final class PortalSettings
{
    /** How the portal's settings are named in Hexa Core; StorageService reads the same names. */
    public const PREFIX = 'upload_portal_';

    /** Reads the current values through the class the uploads themselves use, so page and upload never differ. */
    public function __construct(private readonly StorageService $storage) {}

    /**
     * The values in force now, one per field of the page.
     *
     * @return array<string, string|int>
     */
    public function values(): array
    {
        // Summary: the fields of the settings page, each under the name the upload reads.
        // Issue: the page saved its "max files" number as upload_portal_max_files while the upload
        // read upload_portal_max_files_per_upload, so the field had no effect (found 2026-12-26).
        // Solution: this one list names every field for the page, the check and the save, so a
        // field cannot be saved under a second name.
        // Test: PortalSettingsTest::test_the_saved_file_limit_is_applied_to_an_upload.
        return [
            'upload_dir' => $this->storage->getUploadDir(),
            'temp_dir' => $this->storage->getTempDir(),
            'allowed_types' => implode(', ', $this->storage->getAllowedTypes()),
            'max_file_size' => $this->storage->getMaxFileSize(),
            'max_files_per_upload' => $this->storage->getMaxFilesPerUpload(),
        ];
    }

    /**
     * What each field accepts, by its kind.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // A folder stays inside the upload disk: no leading slash, no dots, no empty part.
        $folder = ['required', 'string', 'max:200', 'regex:/\A[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*\z/D'];

        return [
            'upload_dir' => $folder,
            'temp_dir' => $folder,
            'allowed_types' => ['required', 'string', 'max:200', $this->knownTypes(...)],
            'max_file_size' => ['required', 'integer', 'min:1', 'max:'.$this->storage->getMaxAggregateSize()],
            'max_files_per_upload' => ['required', 'integer', 'min:1', 'max:'.$this->storage->getMaxActiveFiles()],
        ];
    }

    /**
     * Saves checked values under the portal's own names and returns what is in force afterwards.
     *
     * @param  array<string, mixed>  $values  already checked against rules()
     * @return array<string, string|int>
     */
    public function save(array $values): array
    {
        foreach (array_intersect_key($values, $this->rules()) as $name => $value) {
            Setting::setValue(self::PREFIX.$name, (string) $value, 'upload_portal');
        }
        Setting::flushRuntimeCache();

        return $this->values();
    }

    /** Refuses a file ending the portal has no content type for, because such a file could never be uploaded. */
    private function knownTypes(string $attribute, mixed $value, callable $fail): void
    {
        $known = array_keys((array) config('upload-portal.allowed_mime_types', []));
        $asked = array_filter(array_map(static fn (string $type): string => strtolower(ltrim(trim($type), '.')), explode(',', (string) $value)));
        $unknown = array_diff($asked, $known);
        if ($asked === [] || $unknown !== []) {
            $fail('Allowed file types must be chosen from: '.implode(', ', $known).'.');
        }
    }
}
