<?php

namespace App\View\Components;

use App\SmHeaderMenuManager;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class HeaderContentMenu extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the view / contents that represent the component.
     */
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

        return view('components.'.activeTheme().'.header-content-menu', compact('menus'));
    }
}
