<?php

namespace App\View\Components;

use Closure;
use App\SmHeaderMenuManager;
use Illuminate\View\Component;
use Illuminate\Contracts\View\View;

class HeaderContentMobileMenu extends Component
{
    public function __construct()
    {
        //
    }

    public function render(): View|Closure|string
    {
        $schoolId = app('school')->id;
        $menus = SmHeaderMenuManager::where('school_id', $schoolId)
            ->where('theme', 'edulia')
            ->whereNull('parent_id')
            ->orderBy('position')
            ->with([
                'childs' => function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId)->orderBy('position')
                        ->with([
                            'childs' => function ($q2) use ($schoolId) {
                                $q2->where('school_id', $schoolId)->orderBy('position');
                            },
                        ]);
                },
            ])
            ->get();

        return view('components.'.activeTheme().'.header-content-mobile-menu', compact('menus'));
    }
}
