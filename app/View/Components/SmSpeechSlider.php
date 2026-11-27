<?php

namespace App\View\Components;

use Closure;
use App\Models\SpeechSlider;
use Illuminate\View\Component;
use Illuminate\Contracts\View\View;

class SmSpeechSlider extends Component
{
    public $count;

    public function __construct($count = 3)
    {
        $this->count = $count;
    }

    public function render(): View|Closure|string
    {
        $schoolId = app()->bound('school') ? app('school')->id : 1;

        $featured = SpeechSlider::forSchool($schoolId)
            ->active()
            ->ordered()
            ->where('layout', SpeechSlider::LAYOUT_FEATURED)
            ->get();

        $management = SpeechSlider::forSchool($schoolId)
            ->active()
            ->ordered()
            ->where('layout', SpeechSlider::LAYOUT_MANAGEMENT)
            ->get();

        if ($featured->isEmpty() && $management->isEmpty()) {
            $all = SpeechSlider::forSchool($schoolId)->active()->ordered()->get();
            $featuredCount = max(1, (int) ($this->count ?: 4));
            $featured = $all->take($featuredCount);
            $management = $all->slice($featuredCount)->values();
        }

        return view('components.'.activeTheme().'.sm-speech-slider', [
            'featuredLeaders' => $featured,
            'managementLeaders' => $management,
        ]);
    }
}
