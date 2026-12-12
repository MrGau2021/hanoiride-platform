<?php
function hr_help_v4(string $path): bool {
    if($path!=='/faq') return false;
    $groups=[
        'Booking and confirmation'=>[
            ['Is my ride confirmed when I submit the form?','Submitting the form creates a transfer request. Our team will confirm availability, price and meeting arrangements with you.'],
            ['Can I book from my hotel’s profile?','Yes. Select the direction on the hotel profile, then check that the address and pickup point match your booking.'],
            ['Can I request a return ride?','Yes. Select round trip and enter your return time and pickup location. Our team will review the two legs together.'],
            ['Can I add stops?','Add your stops in the booking form. Share the order and any timing requirements so our team can confirm the itinerary.'],
            ['What time zone should I use?','Enter pickup and return times in Vietnam local time, UTC+7. Check the date carefully for travel after midnight.'],
            ['Can I change a request?','Contact HanoiRide with your booking reference and the requested changes. Wait for confirmation before relying on the revised arrangements.'],
        ],
        'Airport arrivals and departures'=>[
            ['Which terminal should I enter?','Use the terminal for the flight that arrives in or departs from Hanoi. Check your airline itinerary.'],
            ['Where will I meet the driver?','Follow the meeting instructions confirmed for your trip. If you need help, tell us your terminal, nearest sign and booking reference.'],
            ['What if my flight is delayed?','Share the new flight details as soon as you can. The team will review the change and confirm the pickup plan.'],
            ['Can I request a name sign?','A name sign can be requested for airport arrivals. Check any charges and the meeting point when reviewing your quote.'],
            ['What should I enter as my flight number?','Use the number of the flight arriving at Nội Bài or departing from it, as shown on your airline itinerary.'],
            ['How early should I leave for the airport?','Check the airline’s recommended arrival time and allow for road traffic. Ask our team about pickup timing for your address.'],
        ],
        'Vehicles, luggage and access'=>[
            ['How do I choose a vehicle?','Enter the number of travellers and bags. The booking results show eligible categories, subject to operator confirmation.'],
            ['Do carry-on bags count?','Include both suitcases and carry-on bags. The capacity description on each vehicle result shows how that category handles luggage.'],
            ['Can I bring a large item?','Tell us the item type and dimensions before booking. We can check whether the requested vehicle can accommodate it.'],
            ['Can I request a child seat?','Include the child’s age and weight and ask us to confirm availability and the arrangement before travel.'],
            ['Can I request accessibility assistance?','Describe boarding needs and any mobility aids, including their folded size if applicable. Ask us to confirm vehicle access and the pickup point.'],
            ['Will I receive the model in the photo?','Campaign images illustrate the service. Your assigned vehicle and driver details are provided once confirmed.'],
        ],
        'Fares and payment'=>[
            ['How is City Tour priced?','The first four hours are priced as a block. Time beyond four hours is rounded up to the next full hour.'],
            ['How is intercity travel priced?','The route uses one rate for its entire driving distance. The second rate applies at 50 km and above.'],
            ['Why do I see a custom quote?','Some routes or options need manual review. Submit your itinerary so the team can confirm the price.'],
            ['Can I see the fare in USD?','Choose US$ in the booking form when available. We use the configured exchange rate for display and quote the settlement amount in VND.'],
            ['Does searching for a ride charge me?','Searching for a ride or submitting a transfer request does not collect payment. Review the agreed payment instructions after confirmation.'],
            ['When do extra charges apply?','Check your quote for any included extras and surcharges. The team will confirm fees for your selected route, time and services.'],
        ],
        'Help before and after your trip'=>[
            ['How can I contact HanoiRide?','Use WhatsApp or the contact form. Include your booking reference if you already have one.'],
            ['What if I cannot find my driver?','Stay at a clear public landmark and contact the team with your booking reference, terminal and nearest sign.'],
            ['How can I check my journey details?','Use the private trip link from your confirmed arrangements or contact the team with your booking reference.'],
            ['Where can I check the airport layout?','Open the arrival guide for a link to the official Nội Bài terminal map.'],
            ['How do I leave a review?','Ask for your private review link after the trip is complete. We publish eligible reviews after consent and moderation.'],
            ['Can my review be removed?','Contact HanoiRide and describe the review. Our team can locate it and review your request.'],
        ],
    ];
    $published=sql('SELECT question,answer FROM x24_faqs WHERE published=1 AND deleted_at IS NULL ORDER BY sort_order,id LIMIT 40')->fetchAll();
    if($published) $groups['More questions']=array_map(static fn($row)=>[$row['question'],$row['answer']],$published);
    v3_head('Frequently asked questions','Find answers about airport pickup, private transfers, luggage, City Tour rates and payment.');
    ?><section class="v3-content v3-legal"><h1>Frequently asked questions</h1>
    <nav aria-label="Question topics" class="help-topics"><?php foreach(array_keys($groups) as $i=>$group): ?><a href="#topic-<?=$i?>"><?=e($group)?></a><?php endforeach; ?></nav>
    <?php $i=0;foreach($groups as $heading=>$questions): ?><section id="topic-<?=$i++?>" class="help-group"><h2><?=e($heading)?></h2>
    <?php foreach($questions as [$question,$answer]): ?><details><summary><?=e($question)?></summary><p><?=nl2br(e($answer))?></p></details><?php endforeach; ?></section><?php endforeach; ?>
    <p><a href="/travel-guide">Read the travel guide</a> · <a href="/contact">Contact HanoiRide</a></p></section><?php v3_footer();
    return true;
}
