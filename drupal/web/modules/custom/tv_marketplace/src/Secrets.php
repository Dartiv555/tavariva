<?php
namespace Drupal\tv_marketplace;
use Drupal\key\Entity\Key;
use Drupal\Core\File\FileSystemInterface;
final class Secrets {
  public static function get(string $id): string {
    $value=$id?Key::load($id)?->getKeyValue():NULL;
    if(!is_string($value)||$value==='')throw new ApiException('Uzupełnij wymagany klucz lub token konta.');
    return $value;
  }
  public static function put(string $id,string $value,string $label): string {
    if(!preg_match('/^[a-z0-9_]{1,120}$/D',$id))throw new \InvalidArgumentException('Nieprawidłowy identyfikator klucza.');
    $directory='private://marketplace-keys';if(!\Drupal::service('file_system')->prepareDirectory($directory,FileSystemInterface::CREATE_DIRECTORY|FileSystemInterface::MODIFY_PERMISSIONS))throw new ApiException('Prywatny magazyn kluczy jest niedostępny.');
    $path=\Drupal::service('file_system')->realpath($directory).'/'.$id.'.key';
    if(file_put_contents($path.'.new',$value,LOCK_EX)===FALSE||!rename($path.'.new',$path))throw new ApiException('Nie można zapisać klucza.');@chmod($path,0600);
    $key=Key::load($id)??Key::create(['id'=>$id]);$key->set('label',$label)->set('key_type','authentication')->set('key_provider','file')->set('key_provider_settings',['file_location'=>$directory.'/'.$id.'.key','base64_encoded'=>FALSE,'strip_line_breaks'=>FALSE])->set('key_input','none')->save();return $id;
  }
  public static function token(string $channel): array {
    try{return json_decode(self::get('tv_market_token_'.$channel),TRUE,32,JSON_THROW_ON_ERROR)?:[];}catch(\Throwable){return [];}
  }
  public static function saveToken(string $channel,array $token): void {self::put('tv_market_token_'.$channel,json_encode($token,JSON_THROW_ON_ERROR),'Token marketplace: '.$channel);}
}
