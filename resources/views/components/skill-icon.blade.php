@props(['skill'])
<span class="skill-icon" aria-hidden="true">
    @if($url = $skill->iconUrl())
        <img src="{{ $url }}" width="32" height="32" alt="">
    @else
        {{ mb_substr($skill->name, 0, 1) }}
    @endif
</span>
