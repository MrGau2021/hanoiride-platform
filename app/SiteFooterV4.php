<?php
function hr_site_footer(): void {
    $groups=[
        'Transfers'=>['/services'=>'All services','/airport-transfers'=>'Airport transfers','/city-tour'=>'City Tour','/intercity-transfers'=>'Intercity transfers','/fleet'=>'Fleet','/routes'=>'Transfer routes','/chauffeurs'=>'Your driver'],
        'Plan your trip'=>['/hotels'=>'Hotels','/destinations'=>'Destinations','/travel-guide'=>'Travel guide','/faq'=>'FAQs','/gallery'=>'Photo gallery'],
        'Support'=>['/manage-booking'=>'Manage booking','/contact'=>'Contact','/reviews'=>'Guest reviews','/partners'=>'Partnerships','/privacy-policy'=>'Privacy','/terms-and-conditions'=>'Terms','/cancellation-policy'=>'Cancellation'],
    ];
    ?><footer class="hr-footer"><div class="hr-footer-grid">
    <div><?php hr_logo(); ?><p>Private transfers in Hanoi and beyond.</p><?php hr_office_details(); ?><p><?php hr_whatsapp_cta('','Contact us on WhatsApp'); ?></p></div>
    <?php foreach($groups as $heading=>$links): ?><nav aria-label="<?=e($heading)?>"><h2><?=e($heading)?></h2><ul>
    <?php foreach($links as $url=>$label): ?><li><a href="<?=e($url)?>"><?=e($label)?></a></li><?php endforeach; ?>
    </ul></nav><?php endforeach; ?></div>
    <div class="hr-footer-note"><span>© <?=date('Y')?> HanoiRide · Vietnam time UTC+7</span><span>Availability and arrangements are confirmed by our team.</span></div>
    </footer><?php
}
