<?php
function hr_travel_service_page(string $path): bool {
    if($path==='/services') {
        $services=[
            ['/noibai-airport-pickup','Airport pickup','From Nội Bài to your hotel or address. Share your flight and arrival terminal.'],
            ['/airport-drop-off','Airport drop-off','From your hotel or address to Nội Bài. Choose a pickup time in Vietnam local time.'],
            ['/city-tour','Private Hanoi City Tour','Keep a vehicle for your own itinerary. Pricing starts with a four-hour block.'],
            ['/intercity-transfers','Private intercity transfer','Request a ride between Hanoi and another destination, priced using the driving distance.'],
        ];
        v3_head('Private transfer services','Compare HanoiRide airport pickup, airport drop-off, private City Tour and intercity transfer services.');
        ?><section class="v3-content v3-legal"><h1>Private transfer services</h1><p>Choose the service that fits your plans and review your quote before sending a request.</p>
        <?php foreach($services as [$href,$title,$copy]): ?><section class="help-group"><h2><a href="<?=e($href)?>"><?=e($title)?></a></h2><p><?=e($copy)?></p></section><?php endforeach; ?>
        <p><a class="button" href="/booking">Get a quote</a></p></section><?php v3_footer();return true;
    }
    $pages=[
        '/city-tour'=>[
            'Private Hanoi city tour','city',
            'Keep a private vehicle for your own itinerary within the Hanoi service area.',
            'Your quote starts with a four-hour block. Time beyond four hours is rounded up to the next hour. Add your pickup, final stop and intended duration to see the estimate.',
        ],
        '/intercity-transfers'=>[
            'Private intercity transfers','intercity',
            'Plan a private ride between Hanoi and another destination in Vietnam.',
            'The distance rate is applied to the full driving distance. The first rate applies below 50 km and the second applies from 50 km. If we cannot verify your route, you can still request a quote.',
        ],
    ];
    if(!isset($pages[$path])) return false;
    [$title,$service,$intro,$pricing]=$pages[$path];
    v3_head($title);
    ?><section class="v3-content"><h1><?=e($title)?></h1>
    <p><?=e($intro)?></p>
    <p><a class="button" href="/booking?service=<?=e($service)?>">Get a quote</a></p>
    <section class="v3-legal"><h2>How your fare is calculated</h2><p><?=e($pricing)?></p>
    <h2>Before you travel</h2><p>Tell us how many people and bags you are bringing. For multiple stops or special requests, include the details so our team can confirm the vehicle and itinerary.</p>
    <p><a href="/fleet">Compare vehicle categories</a> · <a href="/contact">Ask about your itinerary</a></p></section>
    </section><?php
    v3_footer();
    return true;
}
