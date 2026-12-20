<?php

namespace App\Http\Controllers;

use EducationBridge\Inbox;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class CityBridgeController extends Controller
{
    private const NOTE_LIMIT = 500;
    private const LAST_PAGE = 10000;

    public function index(Request $request)
    {
        $school = $this->operatorSchool($request);
        $page = $this->pageNumber($request);

        try {
            $result = $this->inbox()->page($school, $page);
        } catch (Throwable $exception) {
            report($exception);
            abort(503, 'The education inbox is temporarily unavailable.');
        }

        return response()->view('education-inbox', [
            'school' => $school,
            'items' => $result['items'],
            'page' => $page,
            'more' => $result['more'] && $page < self::LAST_PAGE,
            'noteLimit' => self::NOTE_LIMIT,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function respond(Request $request, string $id)
    {
        $school = $this->operatorSchool($request);
        abort_unless($request->routeIs($school === null ? 'education-inbox.office' : 'education-inbox.school'), 403);
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);

        $page = $this->pageNumber($request);
        $return = redirect()->route('education-inbox', ['page' => $page])->with('inbox_item', (int) $id);
        $status = $request->post('status');
        $note = $request->post('note') ?? '';
        $note = is_string($note) ? trim($note) : null;
        if (!in_array($status, ['Acknowledged', 'In progress', 'Completed'], true)
            || $note === null || mb_strlen($note) > self::NOTE_LIMIT
            || ($status !== 'Acknowledged' && $note === '')) {
            return $return->with('inbox_error', 'Choose a status and include a short note for progress or completion.');
        }

        try {
            $this->inbox()->respond((int) $id, $school, (int) $request->user()->id, $status, $note);
        } catch (InvalidArgumentException $exception) {
            return $return->with('inbox_error', 'Update rejected. Check the current status and note before trying again.');
        } catch (Throwable $exception) {
            report($exception);
            return $return->with('inbox_error', 'The inbox is unavailable. Check the item before retrying.');
        }

        return $return->with('inbox_success', 'Status updated to ' . $status . '.');
    }

    private function operatorSchool(Request $request): ?string
    {
        abort_unless(config('education_bridge.enabled') === true, 404);
        $user = $request->user();
        abort_unless($user && $user->active_status && $user->access_status && !activeBreakGlass($user), 403);

        // Tenant middleware can rebind school_id in memory. Authorize against the stored account.
        $home = (int) $user->getRawOriginal('school_id');
        $tenant = app('school');
        abort_unless($home > 0 && $home === (int) $user->school_id
            && $home === (int) $tenant->id && $tenant->active_status, 403);

        if ($home === cityPlatformSchoolId()) {
            abort_unless(in_array((string) $user->id, config('education_bridge.operators', []), true)
                && isCityOfficer($user), 403);

            return null;
        }

        abort_unless(in_array($home . ':' . $user->id, config('education_bridge.schools', []), true)
            && $user->staff()->where('school_id', $home)->where('active_status', 1)->exists(), 403);

        return (string) $home;
    }

    private function pageNumber(Request $request): int
    {
        return filter_var($request->query('page', 1), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::LAST_PAGE],
        ]) ?: 1;
    }

    private function inbox(): Inbox
    {
        $path = config('education_bridge.directory');
        $absolute = is_string($path) && (DIRECTORY_SEPARATOR === '\\'
            ? preg_match('~^[A-Za-z]:[\\\\/]~', $path)
            : str_starts_with($path, '/'));
        $directory = $absolute ? realpath($path) : false;
        if (!$directory || !is_dir($directory) || dirname($directory) === $directory) {
            throw new \RuntimeException('A private absolute inbox directory is required.');
        }

        foreach ([base_path(), public_path(), request()->server('DOCUMENT_ROOT')] as $root) {
            if ($root && ($root = realpath($root))
                && stripos($directory . DIRECTORY_SEPARATOR, rtrim($root, '/\\') . DIRECTORY_SEPARATOR) === 0) {
                throw new \RuntimeException('The inbox must be outside the application and web roots.');
            }
        }

        require_once base_path(config('education_bridge.connector'));

        return new Inbox($directory);
    }
}
