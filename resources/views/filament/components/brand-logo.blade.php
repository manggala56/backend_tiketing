@props([
    'subtitle' => 'Portal',
])

<div class="klz-brand">
    <span class="klz-brand-icon" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 1.15rem; height: 1.15rem;">
            <path d="M4 6a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v9a3 3 0 0 1-3 3v1.5a1 1 0 1 1-2 0V18H9v1.5a1 1 0 1 1-2 0V18a3 3 0 0 1-3-3V6Zm2 0v5h12V6a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1Zm2 8.25a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5Zm8 0a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5Z" />
        </svg>
    </span>
    <span class="klz-brand-text">
        <span>KILATZ</span>
        <span class="klz-brand-badge">{{ $subtitle }}</span>
    </span>
</div>
