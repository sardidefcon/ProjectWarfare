@extends('ingame.layouts.main')

@section('content')
    <div id="toolPage">
        <h1>{{ $title }}</h1>
        <div id="toolContent" class="overlayDiv {{ $class }}"></div>
    </div>
    <script type="text/javascript">
        $(function () {
            $('#toolContent').load("{{ $url }}");
        });
    </script>
@endsection
