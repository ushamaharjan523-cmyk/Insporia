@foreach ($pins as $pin)
    @include('pins._card', ['pin' => $pin, 'collections' => $collections])
@endforeach
