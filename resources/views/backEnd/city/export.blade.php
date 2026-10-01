@extends('backEnd.master')
@section('title')
    Export CSV
@endsection
@section('mainContent')
    @php
        $grouped = [];
        foreach ($catalog as $key => $meta) {
            $grouped[$meta['group']][$key] = $meta['label'];
        }
    @endphp
    <style>
        .ceo-export { --ink:#142033; --muted:#5d6b7c; --line:#e3e8ee; --navy:#12304f; --paper:#fff; color:var(--ink); }
        .ceo-export h1 { margin:0 0 6px; font-size:26px; font-weight:650; letter-spacing:-.02em; }
        .ceo-export .ceo-lead { margin:0 0 18px; color:var(--muted); max-width:640px; }
        .ceo-export .ceo-card { background:var(--paper); border:1px solid var(--line); border-radius:12px; padding:18px 18px 8px; }
        .ceo-export .ceo-tools { display:flex; gap:8px; align-items:center; margin-bottom:16px; flex-wrap:wrap; }
        .ceo-export .ceo-tools button.linkish {
            background:transparent; border:0; color:var(--navy); font-weight:650; padding:0; cursor:pointer; text-transform:none;
        }
        .ceo-export .ceo-groups { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; }
        .ceo-export fieldset { border:1px solid var(--line); border-radius:10px; margin:0 0 14px; padding:12px 14px 8px; min-width:0; }
        .ceo-export legend { font-size:12px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--muted); padding:0 6px; }
        .ceo-export label.field { display:flex; gap:8px; align-items:flex-start; margin:0 0 8px; font-size:14px; font-weight:500; cursor:pointer; }
        .ceo-export label.field input { margin-top:3px; }
        .ceo-export .ceo-warn { margin:0 0 12px; color:#9a3412; font-weight:600; }
        .ceo-export .primary-btn.fix-gr-bg {
            background:var(--navy) !important; background-image:none !important; border:0 !important;
            text-transform:none !important; border-radius:8px !important; height:40px !important; line-height:40px !important;
        }
        @media (max-width: 900px) { .ceo-export .ceo-groups { grid-template-columns:1fr; } }
    </style>
    <div class="ceo-export">
        <h1>Export CSV</h1>
        <p class="ceo-lead">Choose the columns to include. Unchecked fields are left out of the file. Filters from the dashboard stay with this export when you open it from the dashboard button.</p>
        @if($needsChoice)
            <p class="ceo-warn">Choose at least one field.</p>
        @endif
        <form method="GET" action="{{ route('city.export') }}">
            <input type="hidden" name="download" value="1">
            @foreach($filters as $name => $value)
                @if($value !== '' && $value !== null)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <div class="ceo-card">
                <div class="ceo-tools">
                    <button type="button" class="linkish" id="ceo-export-all">Select all</button>
                    <span aria-hidden="true">·</span>
                    <button type="button" class="linkish" id="ceo-export-none">Clear all</button>
                </div>
                <div class="ceo-groups">
                    @foreach($grouped as $group => $fields)
                        <fieldset>
                            <legend>{{ $group }}</legend>
                            @foreach($fields as $key => $label)
                                <label class="field">
                                    <input type="checkbox" name="columns[]" value="{{ $key }}" {{ in_array($key, $checked, true) ? 'checked' : '' }}>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="primary-btn fix-gr-bg">Download CSV</button>
        </form>
    </div>
    <script>
        (function () {
            var boxes = document.querySelectorAll('.ceo-export input[name="columns[]"]');
            document.getElementById('ceo-export-all').addEventListener('click', function () {
                boxes.forEach(function (box) { box.checked = true; });
            });
            document.getElementById('ceo-export-none').addEventListener('click', function () {
                boxes.forEach(function (box) { box.checked = false; });
            });
        })();
    </script>
@endsection
