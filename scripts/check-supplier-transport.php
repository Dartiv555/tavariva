<?php
use Drupal\tv_supplier_import\Transport;
use Drupal\tv_supplier_import\Normalizer;
use Drupal\tv_supplier_import\Entity\Source;
use Drupal\tv_supplier_import\Jobs;
use Drupal\key\Entity\Key;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Promise\Create;
function transportAssert(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$original = \Drupal::httpClient();
$root = dirname(__DIR__);
$file = $root . '/.local/supplier-transport-test.data';
$keyId = 'test_supply_transport';
$secret = 'test-only-' . bin2hex(random_bytes(16));
$directory='private://supplier-keys'; \Drupal::service('file_system')->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);
$keyPath=\Drupal::service('file_system')->realpath($directory).'/'.$keyId.'.key'; file_put_contents($keyPath,$secret);
$key=Key::create(['id'=>$keyId,'label'=>'TEST SUPPLY transport','key_type'=>'authentication','key_provider'=>'file','key_provider_settings'=>['file_location'=>$directory.'/'.$keyId.'.key'],'key_input'=>'none']); $key->save();
$s=Source::defaults();$s['key_id']=$keyId;$s['url']='https://example.com/feed.csv';
$count=0;
try {
  \Drupal::getContainer()->set('http_client',new Client(['handler'=>static function($request,$options)use(&$count,$secret){
    ++$count;
    transportAssert($request->getHeaderLine('Authorization')==='Bearer '.$secret,'Bearer header missing.');
    transportAssert($options['allow_redirects']===FALSE && $options['verify']===TRUE && !empty($options['curl'][CURLOPT_RESOLVE]),'TLS, redirect or DNS pinning protection missing.');
    file_put_contents($options['sink'],"sku;price\nA;19.99\n");
    return Create::promiseFor(new Response(200));
  }]));
  Transport::download($s['url'],$file,$s);
  transportAssert(is_file($file)&&$count===1,'File was not streamed into its private destination.');
  $s['auth']='query';$s['auth_name']='api_key';
  \Drupal::getContainer()->set('http_client',new Client(['handler'=>static function($request,$options)use($secret){
    parse_str($request->getUri()->getQuery(),$query);
    transportAssert(($query['api_key']??'')===$secret,'Query API key missing.');
    file_put_contents($options['sink'],'temporary');
    return Create::promiseFor(new Response(302,['Location'=>'https://example.org/other']));
  }]));
  $rejected=FALSE;
  try {Transport::download($s['url'],$file,$s);}catch(\Drupal\tv_supplier_import\ImportException $e){$rejected=str_contains($e->getMessage(),'302')&&!str_contains($e->getMessage(),$secret);}
  transportAssert($rejected&&!is_file($file.'.part'),'Redirect must be rejected and secrets omitted from errors.');
  foreach (['http://example.com/feed','https://127.0.0.1/feed','https://localhost/feed','https://example.com/feed?api_key=bad'] as $url) {
    $rejected=FALSE;try{Transport::validateUrl($url);}catch(\Drupal\tv_supplier_import\ImportException){$rejected=TRUE;}
    transportAssert($rejected,'Unsafe URL accepted.');
  }
  // Exercise a paged API using a deterministic HTTP transport, not Hydrostrefa.
  $s=Source::defaults();$s['url']='https://example.com/products';$s['auth']='none';$s['format']='json';$s['json_pointer']='/products';$s['pagination']=TRUE;$s['page_size']=1;
  $sourceId='test_supply_page_'.bin2hex(random_bytes(3));
  $source=Source::create(['id'=>$sourceId,'label'=>'TEST SUPPLY paged API','settings'=>$s]);$source->save();
  $pages=[];
  \Drupal::getContainer()->set('http_client',new Client(['handler'=>static function($request,$options)use(&$pages){
    parse_str($request->getUri()->getQuery(),$query);$page=(int)$query['page'];$pages[]=$page;
    $items=$page<=2?[['sku'=>'API-'.$page,'title'=>'TEST SUPPLY API '.$page,'price'=>'15.00','stock'=>3]]:[];
    file_put_contents($options['sink'],json_encode(['products'=>$items]));
    return Create::promiseFor(new Response(200));
  }]));
  $id=Jobs::create($source,'import');
  for($i=0;$i<100&&in_array(Jobs::get($id)['status'],Jobs::ACTIVE,TRUE);$i++)\Drupal\tv_supplier_import\Engine::step($id);
  $job=Jobs::get($id);transportAssert($job['status']==='completed'&&(int)$job['created_count']===2&&$pages===[1,2,3],'Paged API import did not stop at an empty page.');
  transportAssert(!str_contains($job['settings'],$secret),'Secret leaked into the job snapshot.');
  $repeated=Source::create(['id'=>'test_supply_repeat_'.bin2hex(random_bytes(3)),'label'=>'TEST SUPPLY repeated page','settings'=>$s]);$repeated->save();
  \Drupal::getContainer()->set('http_client',new Client(['handler'=>static function($request,$options){file_put_contents($options['sink'],json_encode(['products'=>[['sku'=>'REPEAT','title'=>'TEST SUPPLY repeat','price'=>'10.00','stock'=>2]]]));return Create::promiseFor(new Response(200));}]));
  $repeatId=Jobs::create($repeated,'import');for($i=0;$i<30&&in_array(Jobs::get($repeatId)['status'],Jobs::ACTIVE,TRUE);$i++){try{\Drupal\tv_supplier_import\Engine::step($repeatId);}catch(\Drupal\Core\Queue\DelayedRequeueException){Jobs::update($repeatId,['retry_after'=>0]);}}
  transportAssert(Jobs::get($repeatId)['status']==='failed','Repeated API page was not stopped.');
  echo "PASS Bearer credentials, streamed download, TLS/DNS pinning, redirect rejection, secret-safe errors, unsafe URL rejection and paged JSON API.\n";
} finally {
  \Drupal::getContainer()->set('http_client',$original);
  if(Key::load($keyId))Key::load($keyId)->delete();
  foreach([$file,$file.'.part',$keyPath]as$path)if(is_file($path))unlink($path);
}
// Measure parser memory without creating 100,000 fixture product entities.
$csv=$root.'/.local/supplier-scale.csv';$xml=$root.'/.local/supplier-scale.xml';$spool=$root.'/.local/supplier-scale.ndjson';
$rows=100000;$memory=memory_get_usage(TRUE);$start=microtime(TRUE);
try {
  $f=fopen($csv,'wb');fwrite($f,"sku;price;stock\n");for($i=0;$i<$rows;$i++)fwrite($f,'SKU-'.$i.";12.99;5\n");fclose($f);
  $settings=Source::defaults();transportAssert(Normalizer::spool($csv,$spool,$settings)===$rows,'Large CSV row count mismatch.');
  $f=fopen($xml,'wb');fwrite($f,'<products>');for($i=0;$i<$rows;$i++)fwrite($f,'<product><sku>SKU-'.$i.'</sku><price>12.99</price></product>');fwrite($f,'</products>');fclose($f);
  $settings['format']='xml';transportAssert(Normalizer::spool($xml,$spool,$settings)===$rows,'Large XML row count mismatch.');
  $extra=memory_get_peak_usage(TRUE)-$memory;transportAssert($extra<64*1048576,'Streaming parser exceeded 64 MB additional memory.');
  echo 'PASS streaming ', $rows, ' CSV and ', $rows, ' XML records; additional peak memory ',round($extra/1048576,1),' MB; elapsed ',round(microtime(TRUE)-$start,1)," s.\n";
} finally {foreach([$csv,$xml,$spool,$spool.'.part']as$path)if(is_file($path))unlink($path);}

