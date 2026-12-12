<?php
function hr_editorial_photo(string $id): void {
    $photos=[
        'noibai'=>[
            '/assets/images/editorial-noibai.webp','Nội Bài International Airport, photographed in May 2026',853,
            'Jeromi Mikhael','https://commons.wikimedia.org/wiki/File:N%E1%BB%99i_B%C3%A0i_International_Airport_May_2026.jpg',
            'CC BY-SA 4.0','https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        'hoankiem'=>[
            '/assets/images/editorial-hoankiem.webp','Turtle Tower on Hoàn Kiếm Lake, Hanoi',854,
            'cloud.shepherd','https://commons.wikimedia.org/wiki/File:ThapRua.jpg',
            'CC BY 2.0','https://creativecommons.org/licenses/by/2.0/',
        ],
        'vanmieu'=>[
            '/assets/images/editorial-vanmieu.webp','Entrance to the Temple of Literature, Hanoi',853,
            'Richard Mortel','https://commons.wikimedia.org/wiki/File:Entrance_to_the_Temple_of_Literature,_Hanoi_(3)_(38463282462).jpg',
            'CC BY 2.0','https://creativecommons.org/licenses/by/2.0/',
        ],
    ];
    if(!isset($photos[$id])) return;
    [$src,$alt,$height,$author,$source,$license,$terms]=$photos[$id];
    ?><figure class="directory-photo editorial-photo"><img src="<?=e($src)?>" alt="<?=e($alt)?>" width="1280" height="<?=$height?>" loading="lazy" decoding="async">
    <figcaption><?=e($alt)?>. Photo by <?=e($author)?> · <a href="<?=e($source)?>" rel="noopener noreferrer">Original</a> · <a href="<?=e($terms)?>" rel="license noopener noreferrer"><?=e($license)?></a> · Resized and converted to WebP.</figcaption></figure><?php
}
