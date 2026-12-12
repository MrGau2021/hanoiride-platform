<?php
namespace HanoiRide\Maps;
final class ServiceAreaValidator {
 public static function contains(array $point,array $boxes): bool {foreach($boxes as $b)if($point['lat']>=$b['south']&&$point['lat']<=$b['north']&&$point['lng']>=$b['west']&&$point['lng']<=$b['east'])return true;return false;}
 public static function allows(array $j,array $config,?array $route): bool {
  if(empty($config['areas_verified'])||!$route||$route['meters']>(int)$config['max_meters'])return false;
  foreach([$j['pickup'],$j['dropoff'],...$j['stops']] as $p){if(!isset($p['lat'],$p['lng'])||!self::contains($p,$config['areas']??[]))return false;if(self::contains($p,$config['restricted']??[]))return false;}
  return true;
 }
}
