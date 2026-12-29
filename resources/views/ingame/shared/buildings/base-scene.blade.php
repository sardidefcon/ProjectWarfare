{{-- Artwork of the base: the background of its climate and one layer per constructed building. --}}
<div class="baseScene" aria-hidden="true">
    @foreach ($scene_images as $image)
        <img src="{{ asset($image) }}" width="654" height="300" alt="">
    @endforeach
</div>
