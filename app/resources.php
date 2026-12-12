<?php
/** Declarative server-validated CMS resources. Values are rendered as text, never arbitrary HTML. */
return [
 'routes'=>['label'=>'Tuyến đường','permission'=>'cms.manage','fields'=>['slug'=>'slug','origin'=>'text','destination'=>'text','origin_id'=>'locations?','destination_id'=>'locations?','description'=>'textarea','image_path'=>'image','airport'=>'bool','seo_title'=>'text?','seo_description'=>'textarea?','published'=>'bool']],
 'locations'=>['label'=>'Điểm đón / trả','permission'=>'cms.manage','fields'=>['name'=>'text','description'=>'textarea?','published'=>'bool']],
 'prices'=>['label'=>'Bảng giá','permission'=>'cms.manage','fields'=>['route_id'=>'routes','reverse'=>'bool','service'=>'choice:shared|private','passengers'=>'number','vehicle'=>'choice:4|5|7','min_price'=>'number','max_price'=>'number','verification_status'=>'choice:needs_verification|draft|confirmed','approved'=>'bool']],
 'pricing_surcharges'=>['label'=>'Phụ phí / ngày lễ','permission'=>'cms.manage','fields'=>['name'=>'text','route_id'=>'routes?','starts_on'=>'date','ends_on'=>'date','amount'=>'number','approved'=>'bool']],
 'service_types'=>['label'=>'Dịch vụ','permission'=>'cms.manage','fields'=>['slug'=>'slug','name'=>'text','description'=>'textarea','image_path'=>'image','published'=>'bool']],
 'vehicle_types'=>['label'=>'Loại phương tiện','permission'=>'cms.manage','fields'=>['name'=>'text','seats'=>'number','description'=>'textarea?','published'=>'bool']],
 'vehicles'=>['label'=>'Phương tiện','permission'=>'cms.manage','fields'=>['name'=>'text','type_id'=>'vehicle_types?','image_path'=>'image','passenger_capacity'=>'number','luggage_description'=>'textarea','amenities'=>'textarea?','verified'=>'bool','published'=>'bool']],
 'banners'=>['label'=>'Banner','permission'=>'cms.manage','fields'=>['name'=>'text','title'=>'text','description'=>'textarea?','image_path'=>'image','link_url'=>'url','cta_text'=>'text','placement'=>'choice:home|pricing|routes','sort_order'=>'number','published'=>'bool']],
 'pages'=>['label'=>'Trang nội dung','permission'=>'cms.manage','fields'=>['slug'=>'slug','title'=>'text','description'=>'textarea','sections'=>'sections','image_path'=>'image?','seo_title'=>'text?','seo_description'=>'textarea?','published'=>'bool']],
 'posts'=>['label'=>'Bài viết','permission'=>'cms.manage','fields'=>['category_id'=>'post_categories?','slug'=>'slug','title'=>'text','description'=>'textarea','body'=>'richtext','image_path'=>'image?','seo_title'=>'text?','seo_description'=>'textarea?','published'=>'bool']],
 'post_categories'=>['label'=>'Danh mục bài viết','permission'=>'cms.manage','fields'=>['name'=>'text','slug'=>'slug','description'=>'textarea?','published'=>'bool']],
 'faqs'=>['label'=>'FAQ','permission'=>'cms.manage','fields'=>['question'=>'text','answer'=>'textarea','sort_order'=>'number','published'=>'bool']],
 'reviews'=>['label'=>'Đánh giá khách hàng','permission'=>'cms.manage','fields'=>['name'=>'text','body'=>'textarea','verified'=>'bool','consent_confirmed'=>'bool','published'=>'bool']],
 'menus'=>['label'=>'Menu website','permission'=>'cms.manage','fields'=>['label'=>'text','url'=>'url','location'=>'choice:header|footer','sort_order'=>'number','published'=>'bool']],
 'redirects'=>['label'=>'Chuyển hướng URL','permission'=>'seo.manage','fields'=>['source'=>'path','destination'=>'path','status'=>'choice:301|302|307|308','published'=>'bool']],
];
