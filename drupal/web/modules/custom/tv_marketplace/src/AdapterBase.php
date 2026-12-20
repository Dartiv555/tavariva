<?php
namespace Drupal\tv_marketplace;
use Drupal\Core\Session\AnonymousUserSession;
abstract class AdapterBase implements AdapterInterface {
  protected function externalKey($variant): string {return mb_strlen($variant->getSku())<=100?$variant->getSku():'tv-'.$variant->id().'-'.substr(hash('sha256',$variant->getSku()),0,16);}
  protected function images($variant): array {
    $media=[];$anonymous=new AnonymousUserSession();
    if($variant->hasField('field_variant_image')&&$variant->get('field_variant_image')->access('view',$anonymous))$media=$variant->get('field_variant_image')->referencedEntities();
    if(!$media&&($product=$variant->getProduct())&&$product->get('field_product_images')->access('view',$anonymous))$media=array_slice($product->get('field_product_images')->referencedEntities(),0,10);
    $result=[];foreach($media as$image){if(!$image->access('view',$anonymous))continue;$source=$image->getSource()->getConfiguration()['source_field']??NULL;$field=$source?$image->get($source):NULL;if(!$field||!$field->access('view',$anonymous))continue;$file=$field->entity;if(!$file||!str_starts_with($file->getFileUri(),'public://'))continue;$result[]=\Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());}return array_values(array_unique($result));
  }
  protected function description($variant): string {
    $product=$variant->getProduct();$body=$product&&$product->hasField('body')?(string)$product->get('body')->value:'';
    return \Drupal\Component\Utility\Xss::filter($body,['p','ul','ol','li','b','strong','i','h1','h2']);
  }
  protected function basicIssues(array $images,string $name,mixed $price): array {
    $issues=[];if(trim($name)==='')$issues[]='Uzupełnij nazwę oferty.';if(!is_numeric($price)||(float)$price<=0)$issues[]='Cena musi być większa od zera.';if(!$images)$issues[]='Dodaj przynajmniej jedno zdjęcie.';
    foreach($images as$url){$parts=parse_url((string)$url);if(($parts['scheme']??'')!=='https'||in_array($parts['host']??'',['localhost','127.0.0.1','::1'],TRUE)){$issues[]='Zdjęcia muszą mieć publiczne adresy HTTPS dostępne dla marketplace.';break;}}
    return $issues;
  }
}
