<?php
namespace Drupal\tv_marketplace;
interface AdapterInterface {
  public function id(): string;
  public function label(): string;
  public function fields(): array;
  public function test(array $settings): array;
  public function template($variation,array $settings): array;
  public function validate(array $payload,array $settings): array;
  public function submit($variation,array $payload,array $settings,bool $publish,string $remoteId=''): array;
  public function fetchOffer(string $remoteId,array $settings): array;
  public function fetchOrders(array $settings,array $arguments): array;
  public function normalizeOrder(array $order): array;
}
