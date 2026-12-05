<style id="theme-vars">
    :root {
@foreach(\App\Support\Theme::variables(\App\Support\Theme::current()) as $name => $value)
        {{ $name }}: {{ $value }};
@endforeach
    }
</style>