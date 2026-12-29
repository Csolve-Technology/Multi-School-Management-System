<?php

namespace Larabuild\Pagebuilder\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\SmGeneralSettings;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Larabuild\Pagebuilder\Models\Page;
use Larabuild\Optionbuilder\Facades\Settings;
use Larabuild\Pagebuilder\Facades\PageSettings;

class PageBuilderController extends Controller
{
    public $theme_pb_path;
    public $theme;

    /** Sections that belong to dedicated builders, not the general page palette. */
    private const EXCLUDED_FROM_GENERAL = [
        'header-content',
        'footer-content',
        'footer-widget',
        'footer-copyright',
        'footer-contact',
        'login-content',
    ];

    public function __construct($theme = 'edulia', $theme_pb_path = 'views/themes/edulia/pagebuilder')
    {
        $this->theme = activeTheme() ?: 'edulia';
        $this->theme_pb_path = 'views/themes/' . $this->theme . '/pagebuilder';
    }

    public function build($pageId, Request $request)
    {
        $page = PageSettings::getPage($pageId);

        if (config('app.app_sync') && $pageId < 18) {
            Toastr::error('Restricted in demo mode');
            return back();
        }

        if (!$page) {
            abort(404);
        }

        // Lightweight palette stubs only — never render all ~50 live DB views here.
        // The iframe will render only sections already placed on this page.
        $catalog = $this->loadBuilderCatalog(null, self::EXCLUDED_FROM_GENERAL, true);
        $components = $catalog['components'];
        $componentTabs = $catalog['componentTabs'];

        return $this->builderPageResponse($page, $components, $componentTabs);
    }

    public function iframe($pageId, Request $request)
    {
        $page = PageSettings::getPage($pageId);
        $edit = true;
        if (!$page) {
            abort(404);
        }

        // Critical: do NOT scan/render the full component library in the iframe.
        // Palette templates live in the parent window; iframe only paints page grids.
        $components = [];
        $componentTabs = [];
        $grid_templates = $this->gridTemplates();

        setCurrentPageId($page->id);

        return view('pagebuilder::pagebuilder-iframe', compact(
            'grid_templates',
            'components',
            'page',
            'componentTabs',
            'edit'
        ));
    }

    public function renderPage($pageSlug)
    {
        $setting = SmGeneralSettings::where('school_id', app('school')->id)->first();

        if ($setting && (int) $setting->website_btn === 0) {
            if (auth()->check()) {
                return redirect('dashboard');
            }
            return redirect('login');
        }

        if (request()->get('preview') && !auth()->check()) {
            return redirect()->back();
        }

        $pageTable = config('pagebuilder.db_prefix', '') . 'pages';
        if (!\Illuminate\Support\Facades\Schema::hasTable($pageTable)) {
            return auth()->check() ? redirect('dashboard') : redirect('login');
        }

        $headerPageData = Page::where('school_id', app('school')->id)->where('name', 'header_menu')
            ->select('id', 'name', 'title', 'description', 'slug', 'settings', 'status', 'school_id')
            ->first();
        $page = Page::where('school_id', app('school')->id)->select('id', 'name', 'title', 'description', 'slug', 'settings', 'status')
            ->whereSlug($pageSlug)
            ->when(empty(request()->get('preview')), function ($q) {
                $q->where('status', 'published');
            })->first();
        $footerPage = Page::where('school_id', app('school')->id)->where('name', 'footer_menu')
            ->select('id', 'name', 'title', 'description', 'slug', 'settings', 'status', 'school_id')
            ->first();

        if (!$headerPageData || !$page || !$footerPage) {
            return auth()->check() ? redirect('dashboard') : redirect('login');
        }

        $headerMenu = view('pagebuilder::components.header-footer-page-components', ['page' => $headerPageData]);
        $pageSections = view('pagebuilder::components.page-components', compact('page'));
        $footerMenu = view('pagebuilder::components.header-footer-page-components', ['page' => $footerPage]);

        setCurrentPageId($page->id);

        return view('pagebuilder::page', compact('page', 'pageSections', 'headerMenu', 'footerMenu'));
    }

    public function getSettings(Request $request)
    {
        $pageId = $request->input('page_id');
        $directory = $request->input('directory');
        $sectionId = $request->input('id');
        $gridId = $request->input('grid_id');
        $settings = [];
        if (file_exists(resource_path($this->theme_pb_path . '/' . $directory . '/settings.php'))) {
            $settings = include resource_path($this->theme_pb_path . '/' . $directory . '/settings.php');
        }
        if (!empty($settings['fields'])) {
            $settingsHtml = $this->getPageSectionSettings($pageId, $sectionId, $settings['fields']);
        }

        $styles = $this->getSectionStyles($pageId, $gridId);

        $json = [
            'type' => 'success',
            'section_data' => PageSettings::getPageSettings($pageId) ?? [],
            'settings' => $settingsHtml ?? '',
            'styles' => $styles,
        ];

        return response(json_encode($json), 200);
    }

    public function setSectionSettings(Request $request)
    {
        return $this->setPageSettings($request);
    }

    public function setPageSettings(Request $request)
    {
        $settings = $sectionId = null;
        $grid_id = null;
        if (!empty($request->get('settings'))) {
            $settings = $request->get('settings');
        }
        if (!empty($request->get('current_section_data'))) {
            parse_str($request->get('current_section_data'), $form_data);
            parse_str($request->get('current_advanced_settings'), $advanced_form_data);
            $sectionId = $form_data['section_id'] ?? null;
            unset($form_data['_method'], $form_data['_token'], $form_data['section_id']);
            $previousSectionSettings = [];
            if (!empty($sectionId) && !empty($settings['section_data'][$sectionId]['settings']) && is_array($settings['section_data'][$sectionId]['settings'])) {
                $previousSectionSettings = $settings['section_data'][$sectionId]['settings'];
            }
            $settings['section_data'][$sectionId]['settings'] = [];
            $singleMediaKeys = [
                'header_menu_image',
                'footer_menu_image',
                'login_logo',
                'home_about_area_image',
                'about_area_img_1',
                'sms_benefits_image',
                'background_image',
            ];
            foreach ($form_data as $key => $value) {
                if (is_string($key) && str_ends_with($key, '_pb_present')) {
                    continue;
                }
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
                        $single = in_array($key, $singleMediaKeys, true)
                            || str_ends_with($key, '_image')
                            || str_ends_with($key, '_logo')
                            || $key === 'image';
                        $value = pbNormalizeStoredMediaValue($value, $single);
                    }
                }
                $isArray = is_array($value) ? 1 : 0;
                $settings['section_data'][$sectionId]['settings'][$key]['value'] = $value;
                $settings['section_data'][$sectionId]['settings'][$key]['is_array'] = $isArray;
            }

            foreach ($previousSectionSettings as $key => $previousField) {
                if (isset($settings['section_data'][$sectionId]['settings'][$key])) {
                    continue;
                }
                if (!empty($form_data[$key . '_pb_present'])) {
                    continue;
                }
                if ($this->storedSettingLooksLikeMedia($previousField)) {
                    $settings['section_data'][$sectionId]['settings'][$key] = $previousField;
                }
            }

            $grid_id = $advanced_form_data['grid_id'] ?? null;
            unset($advanced_form_data['grid_id']);
            $settings['section_data'][$grid_id]['styles'] = [];
            foreach ($advanced_form_data as $key => $value) {
                if ($value != 'rgba(0,0,0,0)') {
                    $settings['section_data'][$grid_id]['styles'][$key] = $value;
                }
            }

            if (empty($settings['section_data'][$grid_id]['styles']['content_width'])
                || (!empty($settings['section_data'][$grid_id]['styles']['content_width'])
                    && $settings['section_data'][$grid_id]['styles']['content_width'] == 'full_width')) {
                unset($settings['section_data'][$grid_id]['styles']['boxed_slider_input']);
            }
        }

        PageSettings::setPageSettings($request->input('page_id'), $settings);
        $sectionHtml = '';
        if (!empty($sectionId)) {
            setCurrentPageId($request->input('page_id'));
            $sectionHtml = $this->getSectionHtml($sectionId, $request->input('directory'));
        }
        return response()->json([
            'success' => [
                'type' => 'success',
                'title' => __('Congratulations'),
                'message' => __('Page settings updated successfully'),
            ],
            'html' => $sectionHtml,
            'css' => !empty($grid_id) ? getComponentStyles($grid_id) : '',
            'custom_attributes' => !empty($grid_id) ? getCustomAttributes($grid_id) : '',
            'bgOverlay' => !empty($grid_id) ? getBgOverlay($grid_id) : '',
            'classes' => !empty($grid_id) ? getClasses($grid_id) : '',
            'sectionData' => $settings['section_data'] ?? [],
        ]);
    }

    public function getSectionHtml($sectionId, $directory = null)
    {
        $html = '';
        if ($sectionId && $directory) {
            $edit = true;
            setSectionId($sectionId);
            try {
                $html = view()->exists('themes.' . $this->theme . '.pagebuilder.' . $directory . '.view')
                    ? view('themes.' . $this->theme . '.pagebuilder.' . $directory . '.view', compact('edit'))->render()
                    : __('pagebuilder::pagebuilder.no_view', ['block' => $directory]);
            } catch (\Throwable $e) {
                report($e);
                $html = '<div class="pb-section-error" style="padding:16px;border:1px dashed #f59e0b;border-radius:8px;color:#92400e;background:#fffbeb;">'
                    . e(__('Section preview unavailable'))
                    . '</div>';
            }
        }
        return $html;
    }

    /**
     * Lazy HTML for a palette section (used after drop / copy).
     */
    public function getPageSectionHtml(Request $request)
    {
        $sectionId = $request->input('section_id') ?: $request->input('unique_id');
        $directory = $request->input('directory') ?: $request->input('section');
        $pageId = $request->input('page_id');

        if ($pageId) {
            setCurrentPageId($pageId);
        }
        if ($sectionId) {
            setSectionId($sectionId);
        }
        if ($directory) {
            setCurrentDirectory($directory);
        }

        return response()->json([
            'html' => $this->getSectionHtml($sectionId, $directory),
        ]);
    }

    public function getPageSectionSettings($pageId, $sectionId, $fields)
    {
        $html = $db_value = '';

        if (is_array($fields) && !empty($fields)) {
            $tab_key = !empty($params['tab_key']) ? $params['tab_key'] : '';
            $html = '<ul class="op-themeform__wrap">';
            foreach ($fields as $field) {
                $field['tab_key'] = $tab_key;
                if (empty($params['repeater_id'])) {
                    $id = !empty($field['id']) ? $field['id'] : '';
                    $db_value = PageSettings::getPageSectionSettings($pageId, $sectionId, $id);
                    $field['db_value'] = $db_value;
                    if (!empty($db_value)) {
                        $field['value'] = $db_value;
                    }
                } else {
                    $field['repeater_id'] = !empty($params['repeater_id']) ? $params['repeater_id'] : '';
                    $field['index'] = !empty($params['repeater_id']) ? $params['index'] : '';
                }
                $html .= Settings::getField($field);
            }
            $html .= '</ul>';
        }
        return $html;
    }

    public function getPageSectionSettingsArray($pageId, $sectionId, $fields, $directory)
    {
        $settings = [];
        if (is_array($fields) && !empty($fields)) {
            foreach ($fields as $field) {
                $id = !empty($field['id']) ? $field['id'] : '';
                $db_value = PageSettings::getPageSectionSettings($pageId, $sectionId, $id);

                if (empty($db_value)) {
                    $db_value = getDefaultValues($directory, $id);
                }

                $settings[$id] = $db_value;
            }
        }
        return $settings;
    }

    public function getSectionStyles($pageId, $sectionId)
    {
        $page = PageSettings::getPage($pageId);
        $styles = $page->settings['section_data'][$sectionId]['styles'] ?? [];
        return view('pagebuilder::components.styles', ['styles' => $styles])->render();
    }

    public function storeComponentData(Request $request, $id)
    {
        PageSettings::setPageSettings($id, $request->settings);
        return response()->json(['success' => true]);
    }

    public function header(Request $request)
    {
        $page = PageSettings::getHeaderFooterPage('header_menu');
        if (!$page) {
            abort(404);
        }

        $catalog = $this->loadBuilderCatalog(['header-content'], [], false);
        return $this->builderPageResponse($page, $catalog['components'], $catalog['componentTabs']);
    }

    public function login(Request $request)
    {
        $page = PageSettings::getHeaderFooterPage('login_page');

        if (!$page) {
            $schoolId = (int) (auth()->user()->school_id ?? 1);
            $page = Page::firstOrCreate(
                ['name' => 'login_page', 'school_id' => $schoolId],
                [
                    'title' => 'Login Page',
                    'description' => 'Login page content managed from Frontend CMS',
                    'slug' => 'frontend-login',
                    'settings' => [
                        'grids' => [[
                            'grid' => '12x1',
                            'position' => '0',
                            'grid_id' => 'login_grid_01',
                            'data' => [[[
                                'id' => 'login_sec_01',
                                'section_id' => 'login-content',
                                'position' => '0',
                            ]]],
                        ]],
                        'section_data' => [
                            'login_sec_01' => [
                                'settings' => [],
                                'styles' => [],
                            ],
                        ],
                    ],
                    'home_page' => 0,
                    'status' => 'published',
                    'created_by' => auth()->id(),
                    'published_by' => auth()->id(),
                ]
            );
            Cache::forget('pagebuilder__pageData_' . $page->id);
        }

        $catalog = $this->loadBuilderCatalog(['login-content'], [], false);
        return $this->builderPageResponse($page, $catalog['components'], $catalog['componentTabs']);
    }

    public function footer(Request $request)
    {
        $page = PageSettings::getHeaderFooterPage('footer_menu');
        if (!$page) {
            abort(404);
        }

        $catalog = $this->loadBuilderCatalog(
            ['footer-content', 'footer-copyright', 'footer-widget', 'footer-contact'],
            [],
            false
        );
        return $this->builderPageResponse($page, $catalog['components'], $catalog['componentTabs']);
    }

    public function frontendReset($slug)
    {
        $filesInFolder = File::files(resource_path('/views/themes/edulia/demo/'));

        foreach ($filesInFolder as $path) {
            $file = pathinfo($path);

            if (file_exists($file['dirname'] . '/' . $file['basename'])) {
                $file_content = file_get_contents($file['dirname'] . '/' . $file['basename']);
                $file_data = json_decode($file_content, true);

                if (($file_data['slug'] ?? null) == $slug) {
                    $check = DB::table(config('pagebuilder.db_prefix', 'infixedu__') . 'pages')
                        ->where('school_id', Auth::user()->school_id)
                        ->where('slug', $slug)
                        ->first();

                    if ($check) {
                        DB::table(config('pagebuilder.db_prefix', 'infixedu__') . 'pages')
                            ->where('school_id', Auth::user()->school_id)
                            ->where('slug', $slug)
                            ->delete();
                    }

                    DB::table(config('pagebuilder.db_prefix', 'infixedu__') . 'pages')->insert([
                        'name' => $file_data['name'],
                        'title' => $file_data['title'],
                        'description' => $file_data['description'],
                        'slug' => $file_data['slug'],
                        'settings' => json_encode($file_data['settings']),
                        'home_page' => $file_data['home_page'],
                        'status' => 'published',
                        'is_default' => 1,
                        'school_id' => Auth::user()->school_id,
                    ]);
                }
            }
        }
        return redirect()->back();
    }

    /**
     * Shared builder shell response.
     */
    private function builderPageResponse(Page $page, array $components, array $componentTabs)
    {
        $grid_templates = $this->gridTemplates();
        setCurrentPageId($page->id);

        return view('pagebuilder::pagebuilder', compact('grid_templates', 'components', 'page', 'componentTabs'));
    }

    private function gridTemplates(): array
    {
        $grid_templates = [];
        foreach (getGrids() as $grid) {
            $columns = getColumnInfo($grid);
            $grid_templates[$grid] = view('pagebuilder::components.add-grid-placeholder', compact('columns', 'grid'))->render();
        }
        return $grid_templates;
    }

    /**
     * Load pagebuilder section metadata (+ optional lightweight templates).
     *
     * @param  string[]|null  $only
     * @param  string[]  $exclude
     */
    private function loadBuilderCatalog(?array $only = null, array $exclude = [], bool $lightweightTemplates = true): array
    {
        $components = [];
        $componentTabs = [];
        $path = resource_path($this->theme_pb_path);

        if (!file_exists($path)) {
            return compact('components', 'componentTabs');
        }

        $directories = array_values(array_diff(scandir($path) ?: [], ['..', '.']));

        foreach ($directories as $directory) {
            if ($only !== null && !in_array($directory, $only, true)) {
                continue;
            }
            if ($only === null && in_array($directory, $exclude, true)) {
                continue;
            }

            $settingsFile = $path . '/' . $directory . '/settings.php';
            if (!file_exists($settingsFile)) {
                continue;
            }

            $currentSettings = $this->loadComponentSettings($directory, $settingsFile);
            if (empty($currentSettings['id']) || $directory !== $currentSettings['id']) {
                continue;
            }

            setCurrentDirectory($currentSettings['id']);
            $components[$currentSettings['id']] = [
                'directory' => $directory,
                'settings' => $currentSettings,
                'template' => $this->componentPaletteTemplate($directory, $currentSettings, $lightweightTemplates),
            ];
            $componentTabs[$currentSettings['tab'] ?? 'General'][$currentSettings['id']] = $currentSettings['id'];
        }

        return compact('components', 'componentTabs');
    }

    private function storedSettingLooksLikeMedia($field): bool
    {
        $value = is_array($field) ? ($field['value'] ?? null) : $field;
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : null;
        }
        if (!is_array($value) || $value === []) {
            return false;
        }
        if (!empty($value['path'])) {
            return true;
        }
        foreach ($value as $item) {
            if (is_string($item)) {
                $item = json_decode($item, true);
            }
            if (is_array($item) && !empty($item['path'])) {
                return true;
            }
        }

        return false;
    }

    private function loadComponentSettings(string $directory, string $settingsFile): array
    {
        // Cache metadata so opening the builder does not re-include 50 PHP files every time.
        // Include school id because some settings.php files branch on tenant/modules.
        $schoolId = (int) (auth()->user()->school_id ?? (app()->bound('school') ? app('school')->id : 0));
        $cacheKey = 'pb_component_settings_' . $this->theme . '_' . $schoolId . '_' . $directory;
        try {
            return Cache::remember($cacheKey, 600, function () use ($settingsFile) {
                $settings = include $settingsFile;
                return is_array($settings) ? $settings : [];
            });
        } catch (\Throwable $e) {
            $settings = include $settingsFile;
            return is_array($settings) ? $settings : [];
        }
    }

    private function componentPaletteTemplate(string $directory, array $settings, bool $lightweight): string
    {
        if ($lightweight) {
            $name = e($settings['name'] ?? $directory);
            return '<div class="pb-section-skeleton" style="padding:20px 16px;border:1px dashed #cbd5e1;border-radius:12px;background:#f8fafc;color:#64748b;text-align:center;font-weight:600;">'
                . $name
                . '<div style="margin-top:6px;font-size:12px;font-weight:500;color:#94a3b8;">Configure after drop</div>'
                . '</div>';
        }

        try {
            if (view()->exists('themes.' . $this->theme . '.pagebuilder.' . $directory . '.view')) {
                return view('themes.' . $this->theme . '.pagebuilder.' . $directory . '.view')->render();
            }
            return view('pagebuilder::components.no-view')->render();
        } catch (\Throwable $e) {
            report($e);
            return '<div class="pb-section-skeleton" style="padding:16px;border:1px dashed #f59e0b;border-radius:8px;color:#92400e;background:#fffbeb;">'
                . e($settings['name'] ?? $directory)
                . '</div>';
        }
    }
}
