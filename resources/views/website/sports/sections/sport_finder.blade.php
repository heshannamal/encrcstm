<div class="switch" id="switch"><div class="row">
 <span class="lab">◆ Find your sport</span>
 @foreach($page['sports'] as $slug => $item)
  <a class="{{ $slug === $page['slug'] ? 'active' : '' }}" href="{{ $slug === 'volleyball' ? route('sports.show', ['sport' => $slug]) : route('shop.catalog', ['selectedSport' => $item['id']]) }}">{{ $item['name'] }}</a>
 @endforeach
</div></div>
