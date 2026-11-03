@props(['status'])

{{-- Bootstrap markup: Breeze's Tailwind classes are not loaded here. --}}
@if ($status)
    <div {{ $attributes->merge(['class' => 'alert alert-success d-flex align-items-center gap-2 small fw-semibold py-2', 'role' => 'status']) }}>
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ $status }}
    </div>
@endif
