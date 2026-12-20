<?php
namespace Drupal\tv_allegro\Controller;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\tv_marketplace\Registry;
use Drupal\tv_marketplace\Secrets;
use Drupal\tv_marketplace\Http;
use Symfony\Component\HttpFoundation\RedirectResponse;
final class OAuthController extends ControllerBase {
  public function start(){
    $s=Registry::settings('allegro');if(!$s['client_id']||!$s['client_secret_key'])throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Uzupełnij Client ID i Client Secret w ustawieniach Allegro.');
    $state=bin2hex(random_bytes(32));$callback=Url::fromRoute('tv_allegro.oauth_callback',[],['absolute'=>TRUE])->toString();
    \Drupal::service('tempstore.private')->get('tv_allegro_oauth')->set('state',['value'=>$state,'created'=>time(),'callback'=>$callback,'environment'=>$s['environment'],'client_id'=>$s['client_id']]);
    $host=$s['environment']==='sandbox'?'https://allegro.pl.allegrosandbox.pl':'https://allegro.pl';
    return new TrustedRedirectResponse($host.'/auth/oauth/authorize?'.http_build_query(['response_type'=>'code','client_id'=>$s['client_id'],'redirect_uri'=>$callback,'state'=>$state,'scope'=>'allegro:api:profile:read allegro:api:sale:offers:read allegro:api:sale:offers:write allegro:api:orders:read']));
  }
  public function callback(){
    $store=\Drupal::service('tempstore.private')->get('tv_allegro_oauth');$saved=$store->get('state');$store->delete('state');$state=\Drupal::request()->query->get('state','');$s=Registry::settings('allegro');
    if(!$saved||!is_string($state)||!hash_equals($saved['value'],$state)||time()-$saved['created']>900||$saved['environment']!==$s['environment']||$saved['client_id']!==$s['client_id'])throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException('Nieprawidłowy lub wygasły stan autoryzacji.');
    try{
      $code=\Drupal::request()->query->get('code','');if(!is_string($code)||!$code)throw new \RuntimeException('Brak kodu autoryzacji.');
      $host=$s['environment']==='sandbox'?'https://allegro.pl.allegrosandbox.pl':'https://allegro.pl';$response=Http::request('POST',$host.'/auth/oauth/token',['auth'=>[$s['client_id'],Secrets::get($s['client_secret_key'])],'form_params'=>['grant_type'=>'authorization_code','code'=>$code,'redirect_uri'=>$saved['callback']]]);$token=$response['data'];
      if(empty($token['access_token'])||empty($token['refresh_token']))throw new \RuntimeException('Brak tokenów.');$token['expires_at']=time()+(int)($token['expires_in']??3600);$token['environment']=$s['environment'];$token['client_id']=$s['client_id'];
      $api=$s['environment']==='sandbox'?'https://api.allegro.pl.allegrosandbox.pl':'https://api.allegro.pl';$me=Http::request('GET',$api.'/me',['headers'=>['Authorization'=>'Bearer '.$token['access_token'],'Accept'=>'application/vnd.allegro.public.v1+json']]);if(empty($me['data']['id']))throw new \RuntimeException('Nie można potwierdzić konta.');$token['account_id']=(string)$me['data']['id'];Secrets::saveToken('allegro',$token);$this->messenger()->addStatus('Połączono konto Allegro. Możesz uruchomić test połączenia i przygotować pierwszą ofertę.');
    }catch(\Throwable){$this->messenger()->addError('Nie udało się dokończyć autoryzacji Allegro. Sprawdź dane aplikacji i zarejestrowany adres callback.');}
    return new RedirectResponse(Url::fromRoute('tv_marketplace.settings',['channel'=>'allegro'])->toString());
  }
}
