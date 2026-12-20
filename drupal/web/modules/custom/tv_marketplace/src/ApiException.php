<?php
namespace Drupal\tv_marketplace;
class ApiException extends \RuntimeException {
  public function __construct(string $message,public readonly int $httpStatus=0,public readonly int $retryAfter=0,public readonly bool $uncertain=FALSE){parent::__construct($message);}
}
