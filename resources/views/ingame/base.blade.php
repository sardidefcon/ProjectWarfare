@extends('ingame.layouts.frame')

@section('screen')
    <div id="sc-base" class="sc" data-page="{{ $page ?? 'base' }}" data-screen="{{ $screen }}"></div>
@endsection
