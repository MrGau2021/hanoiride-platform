<?php
// Public merchandising reads the existing tariff. It never seeds or saves settings.
function hr_home_rates(array $pricing, array $fleet): array {
    $rows=[];
    foreach($fleet as $vehicle){
        $directions=[];
        foreach(['pickup','dropoff'] as $direction){
            $rules=array_values(array_filter($pricing['rules']??[],fn($r)=>
                !empty($r['enabled'])&&!empty($r['verified'])&&($r['type']??'')==='airport_band'
                &&($r['vehicle']??'')===$vehicle['id']&&($r['direction']??'')===$direction
                &&empty($r['start'])&&empty($r['end'])
                &&in_array('ChIJU8SvORUCNTERtCYCUqP64OY',$r['airport_place_ids']??[],true)));
            // Multiple competing rules need a route search, not an invented public price.
            if(count($rules)!==1)continue;
            $r=$rules[0];
            if(!is_numeric($r['base']??null)||!is_numeric($r['included_meters']??null)||$r['included_meters']<=0)continue;
            $directions[$direction]=['base'=>max((int)$r['base'],(int)($r['minimum']??0)),
                'meters'=>(int)$r['included_meters'],'per_km'=>(int)($r['per_km']??0)];
        }
        if($directions)$rows[]=['vehicle'=>$vehicle,'directions'=>$directions];
    }
    return $rows;
}
function hr_home_icon(string $type): void {
    $paths=[
        'route'=>'<circle cx="6" cy="6" r="3"/><circle cx="26" cy="26" r="3"/><path d="M6 9v12a5 5 0 0 0 5 5h12M26 23V11a5 5 0 0 0-5-5H9"/>',
        'case'=>'<rect x="7" y="8" width="18" height="21" rx="3"/><path d="M12 8V4h8v4M12 13v11m8-11v11M11 29v2m10-2v2"/>',
        'chat'=>'<path d="M28 15a12 12 0 0 1-18 10L4 28l2-7A12 12 0 1 1 28 15Z"/><path d="M10 15h12m-12 5h7"/>',
        'sign'=>'<rect x="3" y="4" width="26" height="19" rx="2"/><path d="M8 10h16M11 16h10M16 23v7"/>',
        'water'=>'<path d="M13 2h6v6l4 6v14a2 2 0 0 1-2 2H11a2 2 0 0 1-2-2V14l4-6ZM10 18h12M13 5h6"/>',
    ];
    echo '<svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$type]??$paths['route']).'</svg>';
}
function hr_home_upgrade(): void {
    $pricing=v3_pricing();$fleet=v3_public_fleet();$rows=hr_home_rates($pricing,$fleet);
    $rate=(float)($pricing['vnd_per_usd']??0);
?>
<nav class="home-chapters" aria-label="Explore your transfer"><span>DISCOVER HANOIRIDE</span><a href="#home-services">Our services <b aria-hidden="true">↓</b></a><a href="#transfer-fares">Explore fares <b aria-hidden="true">↓</b></a><a href="#your-vehicle">Find your vehicle <b aria-hidden="true">↓</b></a><a href="#airport-arrival">Plan your arrival <b aria-hidden="true">↓</b></a></nav>
<section class="home-promise" aria-label="Before you travel">
 <div><?php hr_home_icon('route');?><p><strong>One vehicle. Your journey.</strong><span>Private transfers for your own group.</span></p></div>
 <div><?php hr_home_icon('case');?><p><strong>Room for the whole trip.</strong><span>Match passengers and total luggage.</span></p></div>
 <div><?php hr_home_icon('chat');?><p><strong>A conversation before arrival.</strong><span>Discuss the details on WhatsApp.</span></p></div>
</section>
<section class="home-services-editorial" id="home-services" aria-labelledby="home-services-title">
 <div class="home-services-heading"><span class="eyebrow">THE JOURNEY IS YOURS</span><h2 id="home-services-title">Wherever your plans<br><em>take you next.</em></h2><p>From your first moments in Hanoi to the journey beyond, arrange a private vehicle that fits your plans.</p></div>
 <div class="home-service-links">
  <a href="/airport-transfers"><span>01</span><div><h3>Airport transfers</h3><p>Between Noi Bai and your destination, with your pickup details confirmed in advance.</p></div><b aria-hidden="true">↗</b></a>
  <a href="/city-tour"><span>02</span><div><h3>City tour</h3><p>Plan time in Hanoi with a private vehicle arranged around your itinerary.</p></div><b aria-hidden="true">↗</b></a>
  <a href="/intercity-transfers"><span>03</span><div><h3>Beyond Hanoi</h3><p>Explore intercity journeys and request a quote for your chosen route.</p></div><b aria-hidden="true">↗</b></a>
 </div>
</section>
<section class="home-fares" id="transfer-fares" aria-labelledby="home-fare-title">
 <div class="home-section-intro"><div><span class="eyebrow">01 / A CLEARER WAY TO PLAN</span><h2 id="home-fare-title">Your arrival.<br><em>A clear starting point.</em></h2></div><p>Compare base fares for private transfers between Noi Bai Airport and Hanoi. Search your exact route for distance charges and your chosen extras.</p></div>
 <?php if($rows):?><div class="home-fare-board" role="table" aria-label="Indicative private transfer base fares"><div class="home-fare-head" role="row"><span role="columnheader">Vehicle category</span><span role="columnheader">Airport → Hanoi</span><span role="columnheader">Hanoi → Airport</span></div><?php foreach($rows as $row):?><div class="home-fare-row" role="row"><div role="rowheader"><h3><?=e($row['vehicle']['name'])?></h3><small><?=e(v3_capacity_label($row['vehicle']))?></small></div><?php foreach(['pickup','dropoff'] as $direction):?><div class="home-fare-cell" role="cell"><span class="home-mobile-label"><?=$direction==='pickup'?'Airport → Hanoi':'Hanoi → Airport'?></span><?php if(isset($row['directions'][$direction])):$r=$row['directions'][$direction];?><strong><?=e(v3_money(\HanoiRide\Pricing\PricingEngine::display((int)$r['base'],'USD',(int)$rate)))?></strong><?php if($rate>0):?><small><?=number_format($r['base'])?> VND</small><?php endif;?><small>Base allowance <?=e(rtrim(rtrim(number_format($r['meters']/1000,3,'.',''),'0'),'.'))?> km · then <?=number_format($r['per_km'])?> VND/km</small><?php else:?><strong>Route quote</strong><?php endif;?></div><?php endforeach;?></div><?php endforeach;?></div><p class="home-fare-note">Per vehicle, one way. Base fares are indicative; route eligibility, pickup time and selected extras affect your quote. USD is a display conversion; settlement is in VND. Vehicle availability and final arrangements are confirmed by our team.</p><?php else:?><div class="home-fare-empty"><p>Tell us your route to see the applicable fare or request a tailored quote.</p></div><?php endif;?>
 <a class="home-action" href="/booking">Find your transfer <span aria-hidden="true">↗</span></a>
 <?php $methods=hr_payment_methods();if($methods):?><div class="home-payment-note"><strong>Payment, arranged with you.</strong><?php if(isset($methods['arrival'])||isset($methods['cash'])):?><span>Pay on arrival</span><?php endif;?><?php if(isset($methods['paypal_prepaid'])):?><span>PayPal invoice</span><?php endif;?><?php if(isset($methods['bank_prepaid'])):?><span>Bank transfer</span><?php endif;?><small>Choose your preference when booking. Advance payment is arranged after availability and the final amount are confirmed.</small></div><?php endif;?>
</section>
<section class="home-fleet" id="your-vehicle" aria-labelledby="home-fleet-title"><div class="home-fleet-intro"><span class="eyebrow">02 / SPACE TO SETTLE IN</span><h2 id="home-fleet-title">Pack your plans.<br><em>We’ll find the fit.</em></h2><p>A solo arrival, a family holiday or a little more room. Enter everyone travelling and every bag to compare suitable categories.</p><p class="home-caption">Each suitcase or carry-on counts as one item. Actual model and availability require confirmation.</p><a class="text-link" href="/booking">Match my passengers & bags ↗</a></div><div class="home-fleet-list"><?php foreach(array_slice($fleet,0,6) as $i=>$v):?><a class="home-fleet-item" href="/booking"><?php if(!empty($v['image'])&&asset_path($v['image'])):?><img class="home-fleet-photo" src="<?=e($v['image'])?>" alt="<?=e($v['name'])?> — vehicle category illustration" width="480" height="300" loading="lazy"><?php endif;?><div><h3><?=e($v['name'])?></h3><p><?=e(v3_capacity_label($v))?></p></div><span class="home-fleet-go" aria-hidden="true">↗</span></a><?php endforeach;?></div></section>
<section class="home-arrival" id="airport-arrival" aria-labelledby="home-arrival-title"><figure class="home-arrival-photo"><img src="/assets/images/hanoiride-city-050.webp" alt="Illustrative Hanoi hotel entrance framed by trees" width="900" height="1125" loading="lazy"><figcaption>Destination illustration · AI-generated, not a partner hotel</figcaption><div class="home-destination-tag"><span>VIETNAM / HANOI</span><strong>A new city.<br>A considered arrival.</strong></div></figure><div class="home-arrival-copy"><span class="eyebrow">03 / FROM TOUCHDOWN TO CHECK-IN</span><h2 id="home-arrival-title">Land with<br><em>a plan.</em></h2><p>Keep the first part of your trip simple. Here’s what to arrange before you arrive at Noi Bai.</p><ol class="home-arrival-steps"><li><span>01</span><div><h3>Share your flight & hotel.</h3><p>Add your flight number, terminal and entrance details. Pickup times are Vietnam local time, UTC+7.</p></div></li><li><span>02</span><div><h3>Agree your meeting point.</h3><p>Our team confirms the exact pickup instructions for your journey. An arrival-hall name sign is an optional extra.</p></div></li><li><span>03</span><div><h3>Keep your details close.</h3><p>Review your confirmed driver and vehicle details before travelling. Contact us if your flight or plans change.</p></div></li></ol><?php hr_whatsapp_cta('text-link','Talk through my arrival');?></div></section>
<section class="home-extras" aria-labelledby="home-extras-title"><div class="home-section-intro"><div><span class="eyebrow">SMALL DETAILS, THOUGHTFULLY ARRANGED</span><h2 id="home-extras-title">Make it<br><em>your arrival.</em></h2></div><p>Add preferences when you search. Applicable charges appear in your quote; our team confirms each request.</p></div><div class="home-extra-list"><article><?php hr_home_icon('chat');?><h3>English-speaking driver</h3><p>Request a driver who can communicate in English.</p><span><?=e(v3_english_driver_hint())?> · on request</span></article><article><?php hr_home_icon('sign');?><h3>A name at arrivals</h3><p>Choose an arrival-hall name sign for airport pickups.</p><span>Optional · surcharge shown in your quote</span></article><article><?php hr_home_icon('water');?><h3>Water for the journey</h3><p>Add drinking water for the people travelling with you.</p><span>Optional · charged per traveller</span></article></div></section>
<section class="home-help" aria-labelledby="home-help-title">
 <div class="home-help-intro"><span class="eyebrow">TRAVEL WITH CONFIDENCE</span><h2 id="home-help-title">A little clarity<br><em>before you land.</em></h2><p>Quick answers for your journey, with our team close at hand when you need more detail.</p><?php hr_whatsapp_cta('home-whatsapp','Chat with us on WhatsApp');?></div>
 <div class="home-help-questions">
  <details><summary>How do I find my driver at the airport?</summary><p>Our team confirms your meeting point before your journey. You can also request an arrival-hall name sign when booking.</p></details>
  <details><summary>How do I choose the right vehicle?</summary><p>Enter your passenger and luggage counts when searching. Each suitcase and carry-on counts as one item, and available categories are shown for your group.</p></details>
  <details><summary>When is my booking confirmed?</summary><p>After you send your request, our team reviews availability and confirms the final price and journey details.</p></details>
  <details><summary>Can I add my flight number?</summary><p>Yes. Add your flight number and terminal in the passenger details step. Choose your pickup time in Vietnam local time.</p></details>
  <a class="home-help-more" href="/faq">Explore all FAQs ↗</a>
 </div>
</section>
<section class="home-concierge"><div><span class="eyebrow">YOUR JOURNEY, WITH A HUMAN TOUCH</span><h2>Your next journey<br><em>starts here.</em></h2><p>Have a question about luggage, a late landing or your hotel entrance? Share your plans with our team.</p></div><div class="home-concierge-actions"><?php hr_whatsapp_cta('button','Plan with us on WhatsApp');?><a href="/booking">Book your private transfer ↗</a><small>Booking requests are reviewed before confirmation.<br>Payment arrangements are agreed with you.</small></div></section>
<?php }

