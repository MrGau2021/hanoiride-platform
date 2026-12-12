<?php
function hr_route_destinations(): array {
    return ['hanoi'=>'Hanoi','halong-bay'=>'Ha Long Bay','ninh-binh'=>'Ninh Binh','sapa'=>'Sapa'];
}

function hr_route_booking_draft(array $draft): array {
    $route=(string)($_GET['route']??'');
    if(in_array($route,['pickup','dropoff'],true)) return ['journey'=>$route];
    $destination=hr_route_destinations()[$route]??null;
    if(!$destination) return $draft;
    return [
        'journey'=>$route==='hanoi'?'pickup':'intercity',
        'dropoff'=>['text'=>$destination,'place_id'=>''],
    ];
}

function hr_route_directory(string $path): bool {
    if($path==='/routes') {
        v3_head('Transfer routes','Plan an airport transfer to Hanoi or request a private intercity ride.');
        ?><section class="v3-content v3-legal"><h1>Transfer routes</h1>
        <h2>Nội Bài ↔ Hanoi</h2><p>Use the exact hotel or street address to calculate your quote.</p>
        <p><a class="button" href="/booking?route=pickup">From the airport</a> <a class="button" href="/booking?route=dropoff">To the airport</a></p>
        <h2>Intercity enquiries</h2><p>Choose a destination as a starting point. Add your exact address and any stops before submitting. Our team confirms route availability.</p>
        <ul><?php foreach(hr_route_destinations() as $id=>$destination):if($id==='hanoi')continue; ?>
        <li><a href="/destinations/<?=e($id)?>"><?=e($destination)?> travel notes</a> · <a href="/booking?route=<?=e($id)?>">Plan this transfer</a></li>
        <?php endforeach; ?></ul></section><?php v3_footer(); return true;
    }
    if($path==='/chauffeurs') {
        v3_head('Your HanoiRide driver','See how HanoiRide shares confirmed driver and vehicle details for your transfer.');
        ?><section class="v3-content v3-legal"><h1>Your HanoiRide driver</h1>
        <p>When your transfer is confirmed and a driver has been assigned, check your private trip details for the driver’s name and vehicle plate.</p>
        <?php hr_campaign_driver_photo(); ?>
        <h2>Before you meet</h2><p>Use the meeting point confirmed for your booking. For airport pickup, add your flight and terminal so the team can plan your arrival.</p>
        <h2>At pickup</h2><p>Compare the plate with the one in your transfer details. If something differs, contact HanoiRide with your booking reference before boarding.</p>
        <h2>Language and accessibility</h2><p>Request an English-speaking driver in your booking if needed. Tell us about mobility assistance or special luggage so the team can confirm what is possible.</p>
        <p><a href="/manage-booking">Manage booking</a> · <a href="/contact">Ask about your driver</a></p></section><?php v3_footer(); return true;
    }
    return false;
}
