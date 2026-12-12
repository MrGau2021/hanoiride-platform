<?php
function hr_indexing_enabled(): bool {
    static $enabled;
    if(isset($enabled)) return $enabled;
    $release=json_decode((string)file_get_contents(ROOT.'/config/release.json'),true);
    $origin=(string)(config()['site_url']??'');
    return $enabled=($release['environment']??'')==='production'
        && !empty(brand()['launchApproved'])
        && filter_var($origin,FILTER_VALIDATE_URL)!==false
        && parse_url($origin,PHP_URL_SCHEME)==='https';
}

function hr_indexable_path(string $path): bool {
    if(in_array($path,[
        '/','/services','/routes','/chauffeurs','/airport-transfers','/noibai-airport-pickup',
        '/airport-drop-off','/city-tour','/intercity-transfers','/fleet','/gallery','/destinations',
        '/hotels','/partners','/travel-guide','/faq','/reviews','/contact','/about-us',
        '/how-it-works','/private-car-service','/privacy-policy','/terms-and-conditions','/cancellation-policy',
    ],true)) return true;
    return (bool)preg_match('~^/(hotels|travel-guide|destinations)/[a-z0-9][a-z0-9-]{0,149}$~D',$path);
}

function hr_page_robots(string $path): string {
    $path=rtrim($path,'/')?:'/';
    return hr_indexing_enabled() && http_response_code()<400 && hr_indexable_path($path)
        ? 'index, follow' : 'noindex, nofollow';
}

function hr_crawler_controller(string $path): bool {
    if(!in_array($path,['/robots.txt','/sitemap.xml'],true)) return false;
    $enabled=hr_indexing_enabled();
    $origin=rtrim((string)config()['site_url'],'/');
    if(!$enabled) header('X-Robots-Tag: noindex, nofollow');
    if($path==='/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo $enabled
            ? "User-agent: *\nDisallow: /admin\nDisallow: /api/\nDisallow: /booking/\nDisallow: /review/\nDisallow: /chuyen-di/\nDisallow: /welcome-sign/\nSitemap: ".$origin."/sitemap.xml\n"
            : "User-agent: *\nDisallow: /\n";
        return true;
    }
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    if($enabled) {
        $paths=['/','/services','/routes','/chauffeurs','/airport-transfers','/noibai-airport-pickup','/airport-drop-off',
            '/city-tour','/intercity-transfers','/fleet','/gallery','/destinations','/hotels','/partners','/travel-guide',
            '/faq','/reviews','/contact','/about-us','/how-it-works','/private-car-service','/privacy-policy',
            '/terms-and-conditions','/cancellation-policy'];
        foreach(hr_directory_rows('hotels') as $id=>$hotel) {
            if($hotel['status']==='published'&&preg_match('/^[a-z0-9-]{2,40}$/D',$id)) $paths[]='/hotels/'.$id;
        }
        foreach(hr_route_destinations() as $slug=>$label) $paths[]='/destinations/'.$slug;
        foreach(sql('SELECT slug FROM x24_posts WHERE published=1 AND deleted_at IS NULL')->fetchAll(PDO::FETCH_COLUMN) as $slug) {
            if(preg_match('/^[a-z0-9][a-z0-9-]{0,149}$/D',$slug)) $paths[]='/travel-guide/'.$slug;
        }
        foreach(array_unique($paths) as $item) {
            echo '<url><loc>'.htmlspecialchars($origin.$item,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc></url>';
        }
    }
    echo '</urlset>';
    return true;
}

/** Public editorial metadata. Staging indexing policy remains in the page controller. */
function hr_public_metadata(string $path, string $title, ?string $description=null): void {
    if(http_response_code()>=400) return;
    $path=rtrim($path,'/')?:'/';
    $pages=[
        '/'=>'Arrange a private ride from Nội Bài or plan a City Tour and intercity transfer with HanoiRide.',
        '/services'=>'Compare airport pickup, airport drop-off, Hanoi City Tour and intercity transfers.',
        '/routes'=>'Browse airport transfer directions and plan a private intercity journey from Hanoi.',
        '/chauffeurs'=>'Learn how to check your assigned driver, vehicle plate and confirmed pickup point.',
        '/airport-transfers'=>'Plan a private pickup or drop-off at Nội Bài International Airport.',
        '/noibai-airport-pickup'=>'Plan your ride from Nội Bài with your flight, arrival terminal and destination.',
        '/airport-drop-off'=>'Plan your departure from Hanoi and confirm your pickup address and terminal.',
        '/city-tour'=>'Plan a private Hanoi itinerary and see how the four-hour City Tour fare is calculated.',
        '/intercity-transfers'=>'Review private intercity transfer pricing by full driving distance.',
        '/fleet'=>'Compare private transfer vehicle categories and luggage capacity.',
        '/gallery'=>'View HanoiRide campaign imagery and licensed editorial photographs of Hanoi.',
        '/destinations'=>'Read travel notes for Hanoi, Hạ Long, Ninh Bình and Sapa.',
        '/hotels'=>'Find your Hanoi hotel and start a private airport pickup or drop-off request.',
        '/partners'=>'Discover HanoiRide partnership enquiries for travel and hospitality businesses.',
        '/partners/apply'=>'Send HanoiRide a transport partnership enquiry for your organisation.',
        '/travel-guide'=>'Read practical advice about Nội Bài arrivals, transfers and travel planning.',
        '/faq'=>'Get answers about airport pickup, luggage, City Tour pricing and payments.',
        '/reviews'=>'Read moderated reviews linked to completed HanoiRide trips.',
        '/contact'=>'Contact HanoiRide about your itinerary, luggage or an existing transfer request.',
        '/about-us'=>'Learn how HanoiRide arranges private transfers in Hanoi.',
        '/how-it-works'=>'See how to request, review and confirm a private HanoiRide transfer.',
        '/private-car-service'=>'Review the details to provide when arranging a private ride with HanoiRide.',
        '/privacy-policy'=>'Read how HanoiRide handles enquiry, booking and map information.',
        '/terms-and-conditions'=>'Read what happens when you request a HanoiRide transfer.',
        '/cancellation-policy'=>'Find out how to contact HanoiRide about changes or cancellation.',
    ];
    $dynamic=preg_match('~^/(hotels|travel-guide|destinations)/[a-z0-9][a-z0-9-]{0,149}$~D',$path);
    if(!isset($pages[$path])&&!$dynamic) return;
    $origin=rtrim((string)(config()['site_url']??''),'/');
    if(!filter_var($origin,FILTER_VALIDATE_URL)||!in_array(parse_url($origin,PHP_URL_SCHEME),['https','http'],true)) return;
    $url=$origin.$path;
    $summary=$description??$pages[$path]??('Plan your journey with HanoiRide. Read our guide to '.$title.'.');
    ?><link rel="canonical" href="<?=e($url)?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="HanoiRide">
    <meta property="og:title" content="<?=e($title.' | HanoiRide')?>">
    <meta property="og:description" content="<?=e($summary)?>">
    <meta property="og:url" content="<?=e($url)?>">
    <meta property="og:image" content="<?=e($origin.'/assets/images/editorial-noibai.webp')?>">
    <meta property="og:image:alt" content="Nội Bài International Airport">
    <?php
}
