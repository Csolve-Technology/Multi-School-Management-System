<?php

namespace Larabuild\Optionbuilder\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Larabuild\Optionbuilder\Facades\Settings;

class OptionBuilderController extends Controller {


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index() {

        $sections = [];

        $dir_files = glob(app_path() . '/Optionbuilder/*');
        if (!empty($dir_files)) {
            foreach ($dir_files as $file) {

                $setting = include  $file;
                if (
                    !empty($setting['section'])
                    && !empty($setting['section']['id'])
                    && empty($setting['section']['tabs'])
                    && !array_key_exists($setting['section']['id'], $sections)
                ) {
                    $sections[$setting['section']['id']] = $setting['section'];
                    $sections[$setting['section']['id']]['fields'] = $setting['fields'] ?? array();
                } elseif (
                    !empty($setting['section'])
                    && !empty($setting['section']['id'])
                    && !empty($setting['section']['tabs'])
                    && !array_key_exists($setting['section']['id'], $sections)
                ) {
                    $sections[$setting['section']['id']] = $setting['section'];
                    if (!empty($setting['fields'])) {
                        foreach ($setting['fields'] as $field) {
                            $sections[$setting['section']['id']]['fields'][$field['tab_id'] ?? __('option_builder.tab')][] = $field;
                        }
                    }
                }
            }
        }

        return view('optionbuilder::index', compact('sections'));
    }

    /**
     * Update key values for particular Group
     *
     * @return \Illuminate\Http\Response
     */
    public function updateSettings(Request $request) {

        $data = $request->all();
        parse_str($data['data'], $form_data);
        parse_str($data['env_data'], $env_data);
        if (!empty($form_data) && !empty($data['section_key'])) {
            unset($form_data['_method']);
            unset($form_data['_token']);
            Settings::resetSection($data['section_key']);
            if (!empty($env_data))
                setEnvironmentValue($env_data);
            foreach ($form_data as $field => $value) {
                if (isset($value) && !is_null($value)) {
                    if (is_array($value) && function_exists('pbNormalizeStoredMediaValue')) {
                        $looksLikeMedia = false;
                        foreach ($value as $item) {
                            $decoded = is_string($item) ? json_decode($item, true) : $item;
                            if (is_array($decoded) && !empty($decoded['path'])) {
                                $looksLikeMedia = true;
                                break;
                            }
                        }
                        if ($looksLikeMedia) {
                            $value = pbNormalizeStoredMediaValue($value, true);
                        }
                    }
                    Settings::set($data['section_key'], $field, $value);
                }
            }
            return response()->json(['success' => [
                'title'         => __('optionbuilder::option_builder.success_title'),
                'type'          => 'success',
                'message'       => __('optionbuilder::option_builder.setting_updated'),
            ]]);
        }
    }

    /**
     * reset section settings
     *
     * @return \Illuminate\Http\Response
     */
    public function resetSettings(Request $request) {

        $data = $request->all();
        if (!empty($data) && !empty($data['section_key'])) {

            if (!empty($data['reset_all'])) {
                Settings::resetSection();
            } else {
                Settings::resetSection($data['section_key']);
            }

            return response()->json(['success' => [
                'type'          => 'success',
                'title'         => __('optionbuilder::option_builder.success_title'),
                'message'       => __('optionbuilder::option_builder.reset_settings'),
            ]]);
        }
    }

    /**
     * Update file upload
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function uploadFiles(Request $request) {

        $data = $request->all();
        $extensions = !empty($data['extensions']) ? $data['extensions'] : '.*';
        // 10 MB default (KB). Field UI may be lower; this is the server ceiling.
        $maxKb = 10 * 1024;

        $rules = [
            'files'   => 'required',
            'files.*' => 'file|max:' . $maxKb,
        ];

        if ($extensions != '*') {
            $rules['files.*'] .= '|mimes:' . $extensions;
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'title'         => __('optionbuilder::option_builder.error_title'),
                'type'          => 'error',
                'message'       => $validator->errors()->all(),
            ]);
        }

        $arr = [];
        if (!empty($data['files'])) {
            foreach ($data['files'] as $file) {
                if (is_file($file)) {
                    $ext        = $file->guessExtension();
                    $type       = 'file';
                    $orgName    = $file->getClientOriginalName();
                    $size       = filesize($file);
                    // Keep uploads URL-safe (spaces/special chars break page-builder previews).
                    $safeBase   = preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($orgName, PATHINFO_FILENAME));
                    $safeExt    = strtolower($file->getClientOriginalExtension() ?: ($ext ?: 'bin'));
                    $fileName   = rand(1, 9999) . date('m-d-Y_hia') . ($safeBase ?: 'file') . '.' . $safeExt;
                    $filepath   = $file->storeAs('optionbuilder/uploads', $fileName, 'public');
                    $filepath   = str_replace('\\', '/', (string) $filepath);

                    if (function_exists('pbSyncPublicStorageFile')) {
                        pbSyncPublicStorageFile($filepath);
                    }

                    if (substr($file->getMimeType(), 0, 5) == 'image') {
                        $type = 'image';
                    }

                    $media = [
                        'type' => $type,
                        'name' => $orgName,
                        'path' => $filepath,
                        'mime' => $ext,
                        'size' => $size,
                    ];

                    // Canonical URL via helper (works local + live /public/storage paths)
                    $thumbnail = function_exists('pbMediaUrl')
                        ? pbMediaUrl($media)
                        : asset('public/storage/' . $filepath);

                    if ($type !== 'image' || empty($thumbnail)) {
                        $thumbnail = asset('public/vendor/optionbuilder/images/file-preview.png');
                    } else {
                        // Bust browser/CDN cache when replacing logos on live.
                        $thumbnail .= (str_contains($thumbnail, '?') ? '&' : '?') . 'v=' . time();
                    }

                    $media['thumbnail'] = $thumbnail;
                    $arr[] = $media;
                }
            }
        }

        // Optional: remove previous media when Frontend CMS replaces a single logo.
        $replacePaths = $request->input('replace_paths');
        if (is_string($replacePaths)) {
            $decoded = json_decode($replacePaths, true);
            $replacePaths = is_array($decoded) ? $decoded : [];
        }
        if (is_array($replacePaths) && function_exists('pbDeletePublicStorageFile')) {
            $kept = array_column($arr, 'path');
            foreach ($replacePaths as $oldPath) {
                $oldPath = ltrim(str_replace('\\', '/', (string) $oldPath), '/');
                if ($oldPath === '' || in_array($oldPath, $kept, true)) {
                    continue;
                }
                if (str_starts_with($oldPath, 'optionbuilder/uploads/')) {
                    pbDeletePublicStorageFile($oldPath);
                }
            }
        }

        return response()->json([
            'type'          => 'success',
            'files'         => $arr,
        ]);
    }
}
