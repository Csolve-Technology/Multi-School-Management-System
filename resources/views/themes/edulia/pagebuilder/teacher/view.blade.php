@php
    $column = (int) (pagesetting('teacher_area_column') ?: 4);
    if (!in_array($column, [1, 2, 3, 4, 6, 12], true)) {
        $column = 4;
    }
    $items = pagesetting('teacher_items');
    if (!is_array($items)) {
        $items = [];
    }
    $fallbackPhoto = asset('public/uploads/expert_teacher/teacher-1.jpg');
@endphp

<section class="section_padding teacher aio-teachers">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="section_title">
                    <span class="section_title_meta">{{ pagesetting('teacher_sub_heading') }}</span>
                    <h2>{{ pagesetting('teacher_heading') }}</h2>
                </div>
            </div>
        </div>

        <div class="row">
            @forelse ($items as $item)
                @php
                    $name = trim((string) ($item['teacher_name'] ?? ''));
                    $designation = trim((string) ($item['teacher_designation'] ?? ''));
                    $link = trim((string) ($item['teacher_link'] ?? ''));
                    $photo = pbImageSrc($item['teacher_image'] ?? null) ?: $fallbackPhoto;
                    $isExternal = $link !== '' && preg_match('#^https?://#i', $link);
                @endphp
                <div class="col-lg-{{ $column }} col-md-6">
                    @if ($link !== '')
                        <a href="{{ $link }}"
                           class="teacher_wrapper"
                           @if ($isExternal) target="_blank" rel="noopener noreferrer" @endif>
                    @else
                        <div class="teacher_wrapper">
                    @endif
                        <div class="teacher_wrapper_img">
                            <img src="{{ $photo }}" alt="{{ $name !== '' ? $name : __('edulia.expert_teacher') }}">
                        </div>
                        @if ($name !== '')
                            <h4>{{ $name }}</h4>
                        @endif
                        @if ($designation !== '')
                            <p>{{ $designation }}</p>
                        @endif
                    @if ($link !== '')
                        </a>
                    @else
                        </div>
                    @endif
                </div>
            @empty
                @if (auth()->check() && (int) optional(auth()->user())->role_id === 1)
                    <div class="col-12">
                        <p class="text-center text-muted mb-0">
                            Add teachers from the page builder: open this section settings and use
                            <strong>Items</strong> to upload photos and enter names.
                        </p>
                    </div>
                @endif
            @endforelse
        </div>
    </div>
</section>
