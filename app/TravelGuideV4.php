<?php
function hr_travel_guide_controller(string $path): bool {
    if($path!=='/travel-guide'&&!str_starts_with($path,'/travel-guide/')) return false;
    $airport=['Official Nội Bài airport map','https://noibaiairport.vn/en/map'];
    $guides=[
        'noibai-terminals'=>['Find your terminal at Nội Bài','Check the arrival terminal on the airline itinerary for your final flight segment. If you connect through another Vietnamese city, the last flight into Hanoi may be domestic.','Use the airport map to find the arrivals level and share your terminal with HanoiRide. Confirm the meeting point from your booking instructions before you leave the terminal.',$airport],
        'meeting-your-driver'=>['Meet your driver after landing','After immigration and baggage collection, go to the meeting point in your confirmed transfer instructions. Airport doors and pickup arrangements can differ by terminal.','If you cannot find the driver, stay in a clearly marked public area and send your booking reference and nearest sign or exit. Compare the confirmed plate with the vehicle before boarding.',$airport],
        'flight-changes'=>['When your flight changes','Send the new flight number, arrival time and terminal together with your booking reference. Use the flight number for the flight landing in Hanoi.','Check that the transfer team has acknowledged the change before relying on the new pickup time. HanoiRide reviews changes with you.'],
        'airport-departure'=>['Plan your ride to the airport','Check your terminal and recommended airport arrival time with your airline. Share the flight number and specify which hotel entrance the driver should use.','Allow time for road traffic, check-in and security. Keep your travel documents and luggage ready at the agreed pickup time.',$airport],
        'hotel-pickups'=>['Use the right hotel entrance','Confirm your hotel’s full address and branch. Hotels with similar names may be in different districts.','When only one entrance allows vehicle access, add it to your booking notes. If a car cannot stop at the door, ask the hotel for the closest suitable pickup point.'],
        'luggage-and-vehicles'=>['Match your vehicle to your luggage','Count all travellers and bags when requesting a quote. An occupied seat reduces the space available for luggage.','Mention oversized suitcases, pushchairs, sports equipment or mobility aids separately so the team can confirm that everything fits.'],
        'child-seat-requests'=>['Travelling with young children','Include children in your passenger count. If you need a child seat, give the child’s age, weight and any specific requirements.','Ask the operator to confirm the seat and vehicle arrangement before travelling.'],
        'city-tour-planning'=>['Plan a private Hanoi city tour','Put your stops in priority order and include the pickup location, duration and final drop-off. Consider how long you want to spend at each stop.','HanoiRide prices the first four hours as a block. Time above four hours is rounded up to the next hour. Confirm unusual stops and requirements with the team.'],
        'intercity-pricing'=>['Understand intercity distance rates','Give precise pickup and destination addresses so the route can be calculated from the correct entrances.','The applicable rate is multiplied by the full driving distance. Journeys of 50 km or more use the second rate for the entire route.'],
        'currency-and-payment'=>['Understand your VND and USD quote','You can view estimates in VND or, when available, USD. USD display values use the exchange rate shown by HanoiRide.','Review the agreed VND amount and payment instructions before transferring any money. Keep your booking reference for payment questions.'],
        'late-night-rides'=>['Booking a late-night pickup','Use Vietnam local time and check the date carefully for flights landing after midnight. A late-night arrival may fall on the day after departure.','Review the quote for time-based charges and confirm the pickup time with the team if your schedule is uncertain.'],
        'accessibility-requests'=>['Tell us about accessibility needs','Describe boarding assistance, steps, a folding or non-folding mobility aid, and luggage requirements when requesting a transfer.','Ask the team to confirm vehicle access and a suitable meeting point before travelling.'],
    ];
    $slug=substr($path,strlen('/travel-guide/'));
    if($path==='/travel-guide') {
        $posts=sql('SELECT slug,title,description FROM x24_posts WHERE published=1 AND deleted_at IS NULL ORDER BY id DESC LIMIT 24')->fetchAll();
        v3_head('Hanoi travel guide');
        ?><section class="v3-content"><h1>Hanoi travel guide</h1><p>Practical advice for arriving at Nội Bài and planning your onward journey.</p>
        <ul><?php foreach($guides as $id=>[$title]): ?><li><a href="/travel-guide/<?=e($id)?>"><?=e($title)?></a></li><?php endforeach; ?>
        <?php foreach($posts as $post): if(isset($guides[$post['slug']]))continue; ?><li><a href="/travel-guide/<?=e(rawurlencode($post['slug']))?>"><?=e($post['title'])?></a><?php if($post['description']): ?> <small><?=e($post['description'])?></small><?php endif; ?></li><?php endforeach; ?></ul>
        <p><a class="button" href="/booking">Plan a transfer</a></p></section><?php v3_footer();return true;
    }
    $article=$guides[$slug]??null;
    if(!$article) {
        $post=sql('SELECT title,body FROM x24_posts WHERE slug=? AND published=1 AND deleted_at IS NULL',[$slug])->fetch();
        if($post) $article=[$post['title'],$post['body'],''];
    }
    if(!$article) http_response_code(404);
    v3_head($article[0]??'Guide not found');
    ?><article class="v3-content v3-legal"><p><a href="/travel-guide">All travel guides</a></p><h1><?=e($article[0]??'Guide not found')?></h1>
    <?php if($slug==='noibai-terminals') hr_editorial_photo('noibai');if($slug==='city-tour-planning') hr_editorial_photo('vanmieu'); ?>
    <?php if($article): ?><p><?=nl2br(e($article[1]))?></p><?php if($article[2]!==''): ?><p><?=e($article[2])?></p><?php endif; ?>
    <?php if(isset($article[3])): ?><p><a href="<?=e($article[3][1])?>" rel="noopener noreferrer"><?=e($article[3][0])?></a></p><?php endif; ?>
    <p><a href="/hotels">Find your hotel</a> · <a href="/contact">Ask a question</a></p><?php endif; ?></article><?php
    v3_footer();return true;
}
