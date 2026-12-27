<?php

namespace hexa_package_upload_portal\Upload\Settings\Http\Controllers;

use hexa_core\Models\ActivityLog;
use hexa_package_upload_portal\Upload\Settings\Services\PortalSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/** The portal's settings page and its save. */
class SettingsController extends Controller
{
    /** Takes the one class that knows the portal's settings. */
    public function __construct(private readonly PortalSettings $settings) {}

    /** Shows the settings page with the values in force. */
    public function index(): View
    {
        return view('upload-portal::settings.index', ['values' => $this->settings->values()]);
    }

    /** Saves the page's fields, all or none, and records the change in the activity log. */
    public function save(Request $request): JsonResponse
    {
        // CRITICAL - see BUGLOG.md UPLOAD-PORTAL-BUG-001.
        // Summary: saves only the portal's own settings.
        // Issue: the save wrote any setting name it was sent, so an administrator's request could
        // overwrite every Hexa Core setting, unchecked and unrecorded (found 2026-12-26).
        // Solution: the names come from PortalSettings, never from the request; a request with any
        // other name is refused whole, so a mistake or an attack is seen instead of half saved.
        // Test: PortalSettingsTest::test_a_name_that_is_not_the_portals_own_is_refused.
        $rules = $this->settings->rules();
        $unknown = array_diff(array_keys($request->except('_token')), array_keys($rules));
        if ($unknown !== []) {
            return response()->json(['success' => false, 'message' => 'Only the settings on this page can be saved.'], 422);
        }

        $validated = $request->validate($rules);
        $before = $this->settings->values();
        $after = $this->settings->save($validated);
        ActivityLog::log('upload-portal', 'settings_saved', 'Upload Portal settings were saved.', ['before' => $before, 'after' => $after]);

        return response()->json(['success' => true, 'message' => 'Settings saved.', 'values' => $after]);
    }
}
