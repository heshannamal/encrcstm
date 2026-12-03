<div class="switch" id="switch"><div class="row">
 <span class="lab">◆ Find your sport</span>
 @foreach(array_diff_key($page['sports'], array_flip(config('site.hidden_sports', []))) as $slug => $item)
  <a class="{{ $slug === $page['slug'] ? 'active' : '' }}" href="{{ route('sports.show', ['sport' => $slug]) }}">{{ $item['name'] }}</a>
 @endforeach
</div></div>
