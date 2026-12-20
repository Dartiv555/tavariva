<?php
namespace Drupal\tv_marketplace;
/** Fixed provider origins, bounded responses and credential-safe diagnostics. */
final class Http {
  private const HOSTS=['api.allegro.pl','api.allegro.pl.allegrosandbox.pl','allegro.pl','allegro.pl.allegrosandbox.pl','erli.pl','sandbox.erli.dev','api.amazon.com','sellingpartnerapi-eu.amazon.com','sellingpartnerapi-na.amazon.com','sellingpartnerapi-fe.amazon.com','sandbox.sellingpartnerapi-eu.amazon.com','sandbox.sellingpartnerapi-na.amazon.com','sandbox.sellingpartnerapi-fe.amazon.com'];
  public static function request(string $method,string $url,array $options=[],bool $write=FALSE): array {
    $p=parse_url($url);
    if(!$p||($p['scheme']??'')!=='https'||!in_array($p['host']??'',self::HOSTS,TRUE)||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||(isset($p['port'])&&$p['port']!==443))throw new ApiException('Niedozwolony adres API marketplace.');
    $options+=['connect_timeout'=>10,'timeout'=>45,'http_errors'=>FALSE,'allow_redirects'=>FALSE,'verify'=>TRUE,'stream'=>TRUE];
    $options['headers']=($options['headers']??[])+['Accept'=>'application/json','User-Agent'=>'Tavariva-Marketplace/1.0'];
    try{$response=\Drupal::httpClient()->request($method,$url,$options);}catch(\Throwable){throw new ApiException($write?'Nie potwierdzono wyniku wysłania. Sprawdź ofertę po stronie marketplace przed ponowieniem.':'Błąd połączenia z API marketplace.',0,0,$write);}
    $body=$response->getBody();$text='';
    try {while(!$body->eof()){$text.=$body->read(65536);if(strlen($text)>16777216)throw new ApiException('Odpowiedź API przekracza 16 MB. Zmniejsz stronę wyników.',0,0,$write);}}catch(ApiException $e){throw $e;}catch(\Throwable){throw new ApiException('Nie udało się odczytać całej odpowiedzi API.',0,0,$write);}
    $status=$response->getStatusCode();$json=[];
    if($text!==''){try{$json=json_decode($text,TRUE,64,JSON_THROW_ON_ERROR);}catch(\Throwable){if($status<400)throw new ApiException('API zwróciło nieprawidłowy JSON.',0,0,$write);}}
    if($status>=400){
      $codes=[];foreach(($json['errors']??$json['issues']??[])as$error)if(is_array($error)&&isset($error['code']))$codes[]=preg_replace('/[^a-zA-Z0-9_.-]/','',(string)$error['code']);
      $message='API zwróciło HTTP '.$status.($codes?'. Kody: '.implode(', ',array_slice($codes,0,10)):'. Sprawdź uprawnienia konta i kompletność danych.');
      $retry=(int)$response->getHeaderLine('Retry-After');if($status===429)$retry=max(30,min(3600,$retry?:60));
      throw new ApiException($message,$status,$retry,$write&&$status>=500);
    }
    if($status>=300)throw new ApiException('API zwróciło przekierowanie. Automatyczne przekierowania z kluczami są zablokowane.',$status);
    return ['status'=>$status,'data'=>is_array($json)?$json:[],'location'=>$response->getHeaderLine('Location'),'rate_limit'=>$response->getHeaderLine('x-amzn-RateLimit-Limit')];
  }
  public static function accessToken(string $channel,array $settings): string {
    if($channel==='erli')return self::headerSecret(Secrets::get($settings['api_key']));
    $lock=\Drupal::lock();$name='tv_market_oauth:'.$channel;
    if(!$lock->acquire($name,60))throw new ApiException('Token konta jest właśnie odświeżany.',0,30);
    try{
      $token=Secrets::token($channel);
      if(($token['environment']??'')!==$settings['environment']||($token['client_id']??'')!==$settings['client_id'])$token=[];
      if(($token['expires_at']??0)>time()+90&&!empty($token['access_token']))return self::headerSecret($token['access_token']);
      $refresh=$token['refresh_token']??($settings['refresh_token_key']?Secrets::get($settings['refresh_token_key']):'');
      if(!$refresh)throw new ApiException('Połącz konto i uzupełnij token odświeżania.');
      $secret=Secrets::get($settings['client_secret_key']);
      $url=$channel==='allegro'?($settings['environment']==='sandbox'?'https://allegro.pl.allegrosandbox.pl/auth/oauth/token':'https://allegro.pl/auth/oauth/token'):'https://api.amazon.com/auth/o2/token';
      $options=['form_params'=>['grant_type'=>'refresh_token','refresh_token'=>$refresh]];
      if($channel==='allegro')$options['auth']=[$settings['client_id'],$secret];else$options['form_params']+=['client_id'=>$settings['client_id'],'client_secret'=>$secret];
      $response=self::request('POST',$url,$options);$new=$response['data'];
      if(empty($new['access_token']))throw new ApiException('API autoryzacji nie zwróciło tokenu dostępu.');
      $new['refresh_token']=$new['refresh_token']??$refresh;$new['expires_at']=time()+(int)($new['expires_in']??3600);$new['environment']=$settings['environment'];$new['client_id']=$settings['client_id'];if(isset($token['account_id']))$new['account_id']=$token['account_id'];Secrets::saveToken($channel,$new);
      return self::headerSecret($new['access_token']);
    }finally{$lock->release($name);}
  }
  private static function headerSecret(string $value): string {if(preg_match('/[\r\n\x00]/',$value)||strlen($value)>32768)throw new ApiException('Nieprawidłowy format tokenu.');return $value;}
}
