<?php
function hr_fleet_campaign(): void {
    ?><figure class="directory-photo fleet-campaign">
    <img src="/assets/images/hanoiride-fleet-campaign.webp" srcset="/assets/images/hanoiride-fleet-campaign-768.webp 768w, /assets/images/hanoiride-fleet-campaign.webp 1440w" sizes="(max-width: 820px) 92vw, 1100px" width="1440" height="960" loading="lazy" decoding="async"
         alt="HanoiRide campaign illustration showing a sedan, multipurpose vehicles, SUVs and a passenger van">
    <figcaption>AI-generated HanoiRide campaign illustration. Vehicle categories and availability are shown separately below.</figcaption>
    </figure><?php
}

function hr_fleet_page(string $path): bool {
    if($path!=='/fleet') return false;
    $fleet=v3_public_fleet();
    v3_head('HanoiRide fleet and vehicle categories','Compare vehicle categories and luggage capacity for a private HanoiRide transfer.');
    ?><section class="v3-content"><h1>HanoiRide fleet</h1>
    <p>Choose a vehicle category for your group and luggage. We will confirm the assigned vehicle with your transfer.</p>
    <?php hr_fleet_campaign(); ?>
    <h2>Vehicle categories</h2>
    <?php if(!$fleet): ?><p><a href="/contact">Ask our team</a> which vehicle can accommodate your group.</p><?php endif; ?>
    <dl class="fleet-capacity-list"><?php foreach($fleet as $vehicle): ?>
        <div><dt><?=e($vehicle['name'])?></dt><dd><?=e(v3_capacity_label($vehicle))?></dd></div>
    <?php endforeach; ?></dl>
    <p><a href="/booking" class="button">See vehicles for my trip</a> <a href="/chauffeurs">How to check your driver details</a></p>
    </section><?php v3_footer(); return true;
}
