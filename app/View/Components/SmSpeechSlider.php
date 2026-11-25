<?php

namespace App\View\Components;

use Closure;
use App\Models\SpeechSlider;
use Illuminate\View\Component;
use Illuminate\Contracts\View\View;

class SmSpeechSlider extends Component
{
    public $count;

    /**
     * Create a new component instance.
     */
    public function __construct($count = 3)
    {
        $this->count = $count;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $featuredCount = max(1, (int) ($this->count ?: 3));

        // Load featured leaders plus remaining management team from CMS Speech Slider.
        $speechSliders = SpeechSlider::where('school_id', app('school')->id)
            ->orderBy('id')
            ->take(max($featuredCount + 12, 15))
            ->get();

        return view('components.'.activeTheme().'.sm-speech-slider', [
            'speechSliders' => $speechSliders,
            'featuredCount' => $featuredCount,
        ]);
    }
}
