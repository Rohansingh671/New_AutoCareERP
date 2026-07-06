{{--
    Universal date input component.
    Renders a BS calendar picker when the company date system is 'bs',
    or a native <input type="date"> when it is 'ad'.

    Props:
      name     (required) – form field name
      value    (optional) – current AD date value (Y-m-d string or Carbon)
      label    (optional) – label text (renders a <label> above the input)
      required (optional) – marks the field required
      class    (optional) – extra CSS classes on the wrapper
--}}
@props([
    'name',
    'value'    => '',
    'label'    => '',
    'required' => false,
    'class'    => '',
])

@php
    // Normalise value to Y-m-d string
    if ($value instanceof \Carbon\Carbon) {
        $value = $value->toDateString();
    } elseif ($value instanceof \DateTime) {
        $value = \Carbon\Carbon::instance($value)->toDateString();
    }
    $value = (string) $value;

    // Resolve date system from the view-shared variable (set by AppServiceProvider)
    $ds = $dateSystem ?? 'ad';
@endphp

@if($ds === 'bs')
    <x-bs-date-picker
        :name="$name"
        :value="$value"
        :label="$label"
        :required="$required"
        :class="$class"
        {{ $attributes }}
    />
@else
    <div class="{{ $class }}">
        @if($label)
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {{ $label }}
                @if($required) <span class="text-red-500">*</span> @endif
            </label>
        @endif
        <input
            type="date"
            name="{{ $name }}"
            value="{{ $value }}"
            {{ $required ? 'required' : '' }}
            {{ $attributes->merge(['class' => 'w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent']) }}
        />
    </div>
@endif
