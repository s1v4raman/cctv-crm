{{--
    Step indicator for a long form shown one step at a time (resources/js/form-steps.js).
    Use inside x-data="formSteps", with one [data-step] block per label.
    Done steps can be clicked to go back; a later step opens once the steps before it are valid.
--}}
@props(['steps'])

@php($labels = array_values($steps))

<ol class="form-stepper" aria-label="{{ __('Form steps') }}">
    @foreach ($labels as $i => $label)
        <li :class="{ 'is-current': step === {{ $i + 1 }}, 'is-done': step > {{ $i + 1 }} }">
            <button type="button" @click="goTo({{ $i + 1 }})" :aria-current="step === {{ $i + 1 }} ? 'step' : null">
                <span class="form-stepper-dot" aria-hidden="true">
                    <svg class="form-stepper-check" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 8.5l3 3 6-6.5"/>
                    </svg>
                    <span class="form-stepper-num">{{ $i + 1 }}</span>
                </span>
                <span class="form-stepper-label">{{ __($label) }}</span>
            </button>
        </li>
    @endforeach
</ol>
<p class="sr-only" aria-live="polite" x-text="'Step ' + step + ' of {{ count($labels) }}: ' + {{ \Illuminate\Support\Js::from(array_map('__', $labels)) }}[step - 1]"></p>
