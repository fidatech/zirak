{{-- Plain-text copy of every email. Mail services trust messages that carry both a text and an HTML part. --}}
{{ __('app.brand') }}

{!! $heading !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
@isset($code)
{!! $code !!}

@endisset
@isset($button)
{!! $button[0] !!}: {!! $button[1] !!}

@endisset
{!! $footer !!}

{{ __('app.brand') }} — zirak.af
