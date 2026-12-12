<?php
namespace HanoiRide\Maps;
interface MapsProviderInterface {public function route(array $journey): array;public function place(string $id): array;public function geocode(array $point): array;}
final class MapsFailure extends \RuntimeException {public function __construct(public readonly string $category,public readonly string $stage='',public readonly array $diagnostic=[]){parent::__construct($category);}}
