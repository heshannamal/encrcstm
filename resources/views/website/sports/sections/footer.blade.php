<!-- CTA FOOTER -->
<footer class="foot" id="contact">
 <div class="wrap">
  <div class="cta">
   <div>
    <h2>{{ $page['name'] }} <em>teamwear.</em></h2>
    <div style="margin-top:26px;display:flex;gap:13px;flex-wrap:wrap"><span class="btn ec-coming-soon" aria-label="Design Your Kit coming soon" style="cursor:not-allowed;opacity:.75"><span>Design Your Kit</span><span class="ar">Coming Soon</span></span></div>
   </div>
   <div class="con">
    <a href="tel:{{ $page['contact']['phone_link'] }}">{{ $page['contact']['phone_display'] }}</a>
    <a href="mailto:{{ $page['contact']['email'] }}">{{ $page['contact']['email'] }}</a>
    <a href="{{ $page['contact']['instagram'] }}" target="_blank" rel="noopener">{{ $page['contact']['instagram_label'] }}</a>
    <a href="{{ config('site.team_url') }}">{{ $page['contact']['address'] }}</a>
   </div>
  </div>
  <div class="foot-bottom">
   <img class="logo" src="{{ asset(config('site.logo')) }}" alt="Encore Custom">
   <span class="cp">© {{ date('Y') }} Encore Custom · {{ $page['name'] }}</span>
  </div>
 </div>
</footer>
