<?php

namespace App\View\Components;

use Closure;
use App\Models\SpeechSlider;
use Illuminate\View\Component;
use Illuminate\Contracts\View\View;

class SmSpeechSlider extends Component
{
    public $count;
    public $style;

    public function __construct($count = 3, $style = 'home')
    {
        $this->count = $count;
        $this->style = $style ?: 'home';
    }

    public function render(): View|Closure|string
    {
        $schoolId = app()->bound('school') ? app('school')->id : 1;
        $hasLayoutColumns = \Illuminate\Support\Facades\Schema::hasColumn('speech_sliders', 'layout');

        // Older DBs (before layout migration): show existing speeches as-is.
        if (!$hasLayoutColumns) {
            $all = SpeechSlider::forSchool($schoolId)->orderBy('id')->get();
            $featuredCount = max(1, (int) ($this->count ?: 4));
            return view('components.'.activeTheme().'.sm-speech-slider', [
                'featuredLeaders' => $all->take($featuredCount),
                'managementLeaders' => $all->slice($featuredCount)->values(),
                'style' => $this->style,
            ]);
        }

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

        // After additive migrate, legacy rows default to featured — still show them.
        if ($featured->isEmpty() && $management->isEmpty()) {
            $all = SpeechSlider::forSchool($schoolId)->active()->ordered()->get();
            $featuredCount = max(1, (int) ($this->count ?: 4));
            $featured = $all->take($featuredCount);
            $management = $all->slice($featuredCount)->values();
        }

        // About page directory: city-level management only
        if ($this->style === 'directory') {
            $featured = collect();
            if ($management->isEmpty()) {
                $management = SpeechSlider::forSchool($schoolId)
                    ->active()
                    ->ordered()
                    ->get()
                    ->filter(function ($leader) {
                        $role = strtolower((string) $leader->designation);
                        $exclude = ['prime minister', 'regional', 'zone', 'zonal', 'president'];
                        foreach ($exclude as $needle) {
                            if (str_contains($role, $needle)) {
                                return false;
                            }
                        }
                        return true;
                    })
                    ->values();
            }
        }

        return view('components.'.activeTheme().'.sm-speech-slider', [
            'featuredLeaders' => $featured,
            'managementLeaders' => $management,
            'style' => $this->style,
        ]);
    }
}
