@props(['title' => null])
{{-- Public pages are the website for everyone: the same header and footer whether or not you are logged in. --}}
<x-layouts.app :title="$title" landing>
    <x-site-nav />
    {{ $slot }}
    <x-site-footer />
</x-layouts.app>
