<?php
namespace Drupal\tv_profitability;
use Drupal\commerce_price\Calculator as D;

/** Fixed-point decimal arithmetic; caller supplies the applicable fee schedule. */
final class ProfitCalculator {
  public const MONEY=['purchase_price','sale_price','shipping_charged','shipping_cost','packaging','commission_fixed','payment_fixed','advertising','other_costs','return_reserve'];
  public static function number(mixed $value): string {
    $value=str_replace(',','.',trim((string)$value));
    if(!preg_match('/^\d{1,10}(?:\.\d{1,6})?$/D',$value))throw new \InvalidArgumentException('Podaj nieujemną liczbę, maksymalnie 6 miejsc po przecinku.');
    return D::trim($value);
  }
  public static function calculate(array $input,bool $breakEven=TRUE): array {
    $n=[];foreach(array_merge(self::MONEY,['commission_rate','payment_rate','quantity'])as$key)$n[$key]=self::number($input[$key]??'');
    if(!preg_match('/^[1-9]\d{0,5}$/D',$n['quantity']))throw new \InvalidArgumentException('Liczba jednostek musi być całkowita i większa od zera.');
    if(D::compare($n['commission_rate'],'100')>=0||D::compare($n['payment_rate'],'100')>=0||D::compare(D::add($n['commission_rate'],$n['payment_rate']),'100')>=0)throw new \InvalidArgumentException('Suma prowizji procentowych musi być mniejsza niż 100%.');
    $goods=D::round(D::multiply($n['sale_price'],$n['quantity']),2);
    $revenue=D::add($goods,$n['shipping_charged']);
    $commissionBase=D::add($goods,!empty($input['commission_shipping'])?$n['shipping_charged']:'0');
    $commission=D::add(D::round(D::divide(D::multiply($commissionBase,$n['commission_rate']),'100'),2),$n['commission_fixed']);
    $payment=D::add(D::round(D::divide(D::multiply($revenue,$n['payment_rate']),'100'),2),$n['payment_fixed']);
    $costs=[
      'purchase'=>D::round(D::multiply($n['purchase_price'],$n['quantity']),2),
      'marketplace'=>$commission,'payment'=>$payment,'shipping'=>$n['shipping_cost'],'packaging'=>$n['packaging'],'advertising'=>$n['advertising'],'other'=>$n['other_costs'],'returns'=>D::round(D::multiply($n['return_reserve'],$n['quantity']),2),
    ];
    $total='0';foreach($costs as$value)$total=D::add($total,$value);
    $profit=D::round(D::subtract($revenue,$total),2);
    $result=['revenue'=>D::round($revenue,2),'costs'=>$costs,'total_cost'=>D::round($total,2),'profit'=>$profit,'profit_per_unit'=>D::round(D::divide($profit,$n['quantity']),2),'margin'=>D::compare($revenue,'0')>0?D::round(D::multiply(D::divide($profit,$revenue),'100'),2):'0','break_even'=>NULL,'normalized'=>$n+['commission_shipping'=>!empty($input['commission_shipping'])]];
    if($breakEven){
      $fixed='0';foreach(['purchase','shipping','packaging','advertising','other','returns']as$key)$fixed=D::add($fixed,$costs[$key]);
      $fixed=D::add($fixed,D::add($n['commission_fixed'],$n['payment_fixed']));
      $c=D::divide($n['commission_rate'],'100');$p=D::divide($n['payment_rate'],'100');
      $shippingCoefficient=D::subtract(D::subtract('1',$p),!empty($input['commission_shipping'])?$c:'0');
      $numerator=D::subtract($fixed,D::multiply($n['shipping_charged'],$shippingCoefficient));
      $denominator=D::multiply($n['quantity'],D::subtract(D::subtract('1',$c),$p));
      $price=D::compare($numerator,'0')>0?D::divide(D::ceil(D::multiply(D::divide($numerator,$denominator,12),'100',12)),'100',2):'0';
      // Platform fee rounding can shift the mathematical threshold by a cent.
      for($i=0;$i<5;$i++){
        $check=self::calculate(array_replace($input,['sale_price'=>$price]),FALSE);
        if(D::compare($check['profit'],'0')>=0)break;
        $price=D::add($price,'0.01');
      }
      $result['break_even']=$price;
    }
    return $result;
  }
}
