@props([
    'name',
    'label' => null,
    'type' => 'text',
    'required' => false,
    'placeholder' => '',
    'hint' => null,
    'rows' => 3,
    'col' => 'col-lg-6',
    'accept' => 'image/png,image/jpeg,image/webp',
    'maxlength' => null,
    'inputmode' => null,
    'value' => null,
    'icon' => null,
    'bare' => false,
])

{{-- One field of the NGO registration form (resources/views/pages/ngo-register.blade.php).
     The name may use dot notation for nested fields (for example social_links.facebook).
     File fields render as a click-to-upload drop area; "bare" skips the label. --}}
@php
    $dotName = $name;
    $htmlName = preg_replace('/\.([^.]+)/', '[$1]', $name);
    $id = 'f_'.str_replace('.', '_', $name);
    $hasError = $errors->has($dotName);
@endphp

<div class="{{ $col }}">
    @if (! $bare && $label)
        <label for="{{ $id }}" class="ngo-label">{{ $label }} @if ($required)<span class="text-danger">*</span>@endif</label>
    @endif

    @if ($type === 'file')
        <label for="{{ $id }}" class="ngo-drop {{ $hasError ? 'is-invalid' : '' }}">
            <input type="file" name="{{ $htmlName }}" id="{{ $id }}" accept="{{ $accept }}" class="ngo-file-input">
            <img src="" alt="" class="ngo-drop-preview" hidden>
            <span class="ngo-drop-icon"><i class="fa-solid fa-cloud-arrow-up"></i></span>
            <span class="ngo-drop-title">Click to upload</span>
            <span class="ngo-drop-sub">{{ $hint ?: 'JPG, PNG or WebP' }}</span>
            <span class="ngo-drop-file"></span>
        </label>
    @else
        <div class="ngo-input @if ($icon) has-icon @endif">
            @if ($icon)<i class="{{ $icon }} ngo-input-icon"></i>@endif
            @if ($type === 'textarea')
                <textarea name="{{ $htmlName }}" id="{{ $id }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
                          @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                          @if ($required) required @endif
                          class="{{ $hasError ? 'is-invalid' : '' }}">{{ old($dotName, $value) }}</textarea>
                @if ($maxlength)
                    <span class="ngo-counter" data-for="{{ $id }}" data-max="{{ $maxlength }}"></span>
                @endif
            @else
                <input type="{{ $type }}" name="{{ $htmlName }}" id="{{ $id }}" placeholder="{{ $placeholder }}"
                       value="{{ old($dotName, $value) }}"
                       @if ($maxlength) maxlength="{{ $maxlength }}" @endif
                       @if ($inputmode) inputmode="{{ $inputmode }}" @endif
                       @if ($required) required @endif
                       class="{{ $hasError ? 'is-invalid' : '' }}">
            @endif
        </div>
        @if ($hint)
            <div class="ngo-hint">{{ $hint }}</div>
        @endif
    @endif

    @error($dotName)
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>
