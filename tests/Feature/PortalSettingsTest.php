<?php

namespace HexaPackageSmokeTests\LaravelHexaPackageUploadPortal;

use hexa_core\Models\ActivityLog;
use hexa_package_upload_portal\Upload\Settings\Http\Controllers\SettingsController;
use hexa_package_upload_portal\Upload\Settings\Services\PortalSettings;
use hexa_package_upload_portal\Upload\Storage\Services\StorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** The settings page saves the portal's own settings and nothing else (UPLOAD-PORTAL-BUG-001 and -002). */
final class PortalSettingsTest extends TestCase
{
    use RefreshDatabase;

    /** Five values the page could send. */
    private const VALUES = ['upload_dir' => 'files/kept', 'temp_dir' => 'files/temp', 'allowed_types' => 'jpg, PNG', 'max_file_size' => 2048, 'max_files_per_upload' => 2];

    /** Sends one save the way the page does. @param array<string, mixed> $values */
    private function save(array $values): JsonResponse
    {
        return app(SettingsController::class)->save(Request::create('/', 'POST', $values));
    }

    /** A Core setting, or the old name-and-value form, is refused and nothing at all is written. */
    public function test_a_name_that_is_not_the_portals_own_is_refused(): void
    {
        $before = DB::table('settings')->count();
        foreach ([['admin_email' => 'x@example.test'], ['setting_key' => 'admin_email', 'setting_value' => 'x@example.test']] as $foreign) {
            $this->assertSame(422, $this->save($foreign + self::VALUES)->getStatusCode());
            $this->assertSame(422, $this->save($foreign)->getStatusCode());
        }
        $this->assertSame($before, DB::table('settings')->count());
        $this->assertSame(0, ActivityLog::query()->where('category', 'upload-portal')->count());
    }

    /** The five fields are saved under the names the upload reads, and the change is recorded with both states. */
    public function test_the_pages_fields_are_saved_and_recorded(): void
    {
        $before = DB::table('settings')->count();
        $this->assertSame(200, $this->save(self::VALUES)->getStatusCode());

        $storage = app(StorageService::class);
        $this->assertSame('files/kept', $storage->getUploadDir());
        $this->assertSame('files/temp', $storage->getTempDir());
        $this->assertSame(['jpg', 'png'], $storage->getAllowedTypes());
        $this->assertSame(2048, $storage->getMaxFileSize());
        $this->assertSame(array_keys(self::VALUES), array_keys(app(PortalSettings::class)->values()));
        $this->assertSame(5, DB::table('settings')->where('key', 'like', 'upload_portal_%')->count());
        $this->assertSame($before + 5, DB::table('settings')->count());
        $entry = ActivityLog::query()->where('category', 'upload-portal')->where('action', 'settings_saved')->firstOrFail();
        $this->assertSame(20, $entry->context['before']['max_files_per_upload']);
        $this->assertSame(2, $entry->context['after']['max_files_per_upload']);
    }

    /** Each field is checked by its kind; one bad value saves none of them. */
    public function test_a_bad_value_is_refused(): void
    {
        $bad = [
            ['upload_dir' => '../public'], ['upload_dir' => '/etc'], ['temp_dir' => 'a//b'], ['temp_dir' => ''],
            ['allowed_types' => 'jpg, php'], ['allowed_types' => ' , '], ['max_file_size' => 0], ['max_file_size' => 'big'],
            ['max_file_size' => 102401], ['max_files_per_upload' => 0], ['max_files_per_upload' => 101],
        ];
        foreach ($bad as $change) {
            try {
                $this->save($change + self::VALUES);
                $this->fail('Accepted: '.json_encode($change));
            } catch (ValidationException $refused) {
                $this->assertArrayHasKey(array_key_first($change), $refused->errors());
            }
        }
        $this->assertSame(0, DB::table('settings')->where('key', 'like', 'upload_portal_%')->count());
    }

    /** After saving 2, an upload of 3 files is refused for its number and one of 2 is not. */
    public function test_the_saved_file_limit_is_applied_to_an_upload(): void
    {
        $this->save(self::VALUES);
        $this->withoutMiddleware();
        $send = fn (int $count) => $this->postJson(route('upload-portal.upload'), [
            'files' => array_map(static fn (int $i) => UploadedFile::fake()->create("f{$i}.jpg", 1, 'image/jpeg'), range(1, $count)),
            'context' => 'nobody-registered-this',
            'context_id' => 1,
        ]);

        $send(3)->assertStatus(422)->assertJsonValidationErrors('files');
        // Two files pass the number check and only then meet the unknown context.
        $send(2)->assertStatus(404);
    }
}
