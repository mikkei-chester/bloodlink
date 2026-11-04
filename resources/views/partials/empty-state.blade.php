{{--
    What a panel shows when it has nothing yet: what will appear here and, when there is one, the first step.

    @include('partials.empty-state', [
        'icon' => 'calendar-x',                       // icon name, see App\Support\Icons
        'title' => 'No drives scheduled',
        'text' => 'Drives you post appear here.',      // optional
        'action' => ['url' => route('organization.drives.create'), 'label' => 'Post a drive'], // optional
    ])
--}}
<div class="ob-empty">
    <i class="{{ \App\Support\Icons::classes($icon) }}" aria-hidden="true"></i>
    <div class="t">{{ $title }}</div>
    @isset($text)
        <div>{{ $text }}</div>
    @endisset
    @isset($action)
        <a href="{{ $action['url'] }}" class="ob-btn ob-btn-sm mt-2">{{ $action['label'] }}</a>
    @endisset
</div>
