@blaze
@props(['index' => 0, 'title' => 'Card', 'tone' => 'neutral', 'globalStamp' => 'none'])

<article data-tone="{{ $tone }}" data-stamp="{{ $globalStamp }}">
    <h2>{{ $index }}. {{ $title }}</h2>
    <div>{{ $slot }}</div>
</article>
