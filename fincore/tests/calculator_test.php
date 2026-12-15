<?php
// Run: php tests/calculator_test.php
require __DIR__ . '/../app/bootstrap.php';
use App\Services\LoanCalculator as C;
use App\Core\Money;
use App\Core\Nic;

$fails = 0; $n = 0;
function check($name, $cond) { global $fails, $n; $n++; if (!$cond) { $fails++; echo "FAIL: $name\n"; } }
function sums($c) { $p=$i=$f=0; foreach ($c['schedule'] as $r) { $p+=$r['principal']; $i+=$r['interest']; $f+=$r['fee']; } return [$p,$i,$f]; }

// Money
check('toCents', Money::toCents('1,234.565') === 123457);
check('toCents neg', Money::toCents('-10.005') === -1001);
check('fromCents', Money::fromCents(123405) === '1234.05');
check('percentOf', Money::percentOf(100000, '2.5') === 2500);
check('divRound', Money::divRound(5, 2) === 3 && Money::divRound(4, 3) === 1);

// Flat: 100,000 @ 24% p.a. for 12 months => interest 24,000
$c = C::calculate(['principal'=>'100000','rate'=>'24','rate_period'=>'annual','term'=>12,'frequency'=>'monthly','method'=>'flat','start_date'=>'2026-01-31']);
check('flat interest', $c['total_interest'] === 2400000);
[$p,$i] = sums($c);
check('flat principal reconciles', $p === 10000000);
check('flat interest reconciles', $i === 2400000);
check('flat month-end clamp feb', $c['schedule'][0]['due_date'] === '2026-02-28');
check('flat month-end mar', $c['schedule'][1]['due_date'] === '2026-03-31');
check('flat instalment', $c['instalment'] === 1033333);
check('flat payable', $c['total_payable'] === 12400000);

// Leap year
$c = C::calculate(['principal'=>'5000','rate'=>'12','term'=>3,'frequency'=>'monthly','method'=>'flat','start_date'=>'2028-01-31']);
check('leap feb 29', $c['schedule'][0]['due_date'] === '2028-02-29');

// Reducing: 100,000 @ 12% p.a., 12 months => EMI 8,884.88, total interest 6,618.55 (standard)
$c = C::calculate(['principal'=>'100000','rate'=>'12','term'=>12,'frequency'=>'monthly','method'=>'reducing','start_date'=>'2026-01-15']);
check('reducing emi', $c['instalment'] === 888488);
[$p,$i] = sums($c);
check('reducing principal reconciles', $p === 10000000);
check('reducing final balance 0', end($c['schedule'])['balance'] === 0);
check('reducing interest ~6618', abs($i - 661855) <= 5);
check('reducing eff rate ~12', abs((float)$c['effective_annual_rate'] - 12.0) < 0.05);

// Monthly rate input: 2% per month == 24% p.a.
$c2 = C::calculate(['principal'=>'100000','rate'=>'2','rate_period'=>'monthly','term'=>12,'frequency'=>'monthly','method'=>'flat','start_date'=>'2026-01-01']);
check('monthly rate', $c2['total_interest'] === 2400000);

// Weekly / daily / fortnightly
$c = C::calculate(['principal'=>'52000','rate'=>'26','term'=>52,'frequency'=>'weekly','method'=>'flat','start_date'=>'2026-01-01']);
check('weekly interest', $c['total_interest'] === 1352000);
check('weekly date', $c['schedule'][0]['due_date'] === '2026-01-08');
$c = C::calculate(['principal'=>'10000','rate'=>'36.5','term'=>100,'frequency'=>'daily','method'=>'flat','start_date'=>'2026-01-01']);
check('daily interest', $c['total_interest'] === 100000);
check('daily last date', end($c['schedule'])['due_date'] === '2026-04-11');
$c = C::calculate(['principal'=>'10000','rate'=>'26','term'=>13,'frequency'=>'fortnightly','method'=>'reducing','start_date'=>'2026-01-01']);
[$p] = sums($c);
check('fortnightly reconciles', $p === 1000000);

// Bullet
$c = C::calculate(['principal'=>'50000','rate'=>'24','term'=>3,'frequency'=>'monthly','method'=>'bullet','start_date'=>'2026-01-10']);
check('bullet single', count($c['schedule']) === 1 && $c['schedule'][0]['due_date'] === '2026-04-10');
check('bullet interest', $c['total_interest'] === 300000);

// Fees
$c = C::calculate(['principal'=>'100000','rate'=>'24','term'=>10,'frequency'=>'monthly','method'=>'flat','start_date'=>'2026-01-01','processing_fee_type'=>'percent','processing_fee'=>'2','documentation_fee'=>'500','fee_collection'=>'upfront']);
check('upfront fees', $c['upfront_fees'] === 250000 && $c['net_disbursed'] === 9750000);
$c = C::calculate(['principal'=>'100000','rate'=>'24','term'=>3,'frequency'=>'monthly','method'=>'flat','start_date'=>'2026-01-01','processing_fee'=>'1000','processing_fee_type'=>'fixed','fee_collection'=>'financed']);
[, , $f] = sums($c);
check('financed fees reconcile', $f === 100000 && $c['net_disbursed'] === 10000000);
check('financed payable', $c['total_payable'] === 10000000 + $c['total_interest'] + 100000);

// Odd amounts reconcile
foreach (['flat','reducing'] as $m) foreach (['daily','weekly','fortnightly','monthly'] as $fq) {
  $c = C::calculate(['principal'=>'123456.78','rate'=>'27.35','term'=>7,'frequency'=>$fq,'method'=>$m,'start_date'=>'2026-02-28']);
  [$p] = sums($c);
  check("reconcile $m $fq", $p === 12345678 && end($c['schedule'])['balance'] === 0);
}

// Fixed due day
$c = C::calculate(['principal'=>'1000','rate'=>'10','term'=>3,'frequency'=>'monthly','method'=>'flat','start_date'=>'2026-01-25','first_due_rule'=>'fixed_day','due_day'=>5]);
check('fixed day', $c['schedule'][0]['due_date'] === '2026-03-05' && $c['schedule'][1]['due_date'] === '2026-04-05');

// Level flat rentals, total-payable balance, rental rounding (1.9.1)
$base = ['principal'=>'20000','rate'=>'102.6316','term'=>19,'frequency'=>'weekly','method'=>'flat','start_date'=>'2026-12-15','processing_fee_type'=>'fixed','processing_fee'=>'1300','fee_collection'=>'upfront'];
$c = C::calculate($base);
$tots = array_column($c['schedule'], 'total');
check('flat level rental', count(array_unique(array_slice($tots, 0, 18))) === 1 && $tots[0] === 144737 && $c['total_payable'] === 2750000 && array_sum($tots) === 2750000);
check('principal basis default', $c['balance_basis'] === 'principal' && $c['schedule'][0]['balance'] === 2000000 - $c['schedule'][0]['principal']);
$c = C::calculate(['balance_basis'=>'total'] + $base);
check('total basis balance', $c['schedule'][0]['balance'] === 2750000 - 144737 && end($c['schedule'])['balance'] === 0 && $c['net_disbursed'] === 1870000);
$c = C::calculate(['balance_basis'=>'total','rental_rounding'=>100] + $base);
$tots = array_column($c['schedule'], 'total');
[$p] = sums($c);
check('rounded rental', $tots[0] === 144800 && end($tots) === 143600 && array_sum($tots) === 2750000 && $p === 2000000);
$c = C::calculate(['rental_rounding'=>1000,'principal'=>'100000','rate'=>'30','term'=>12,'frequency'=>'monthly','method'=>'reducing','start_date'=>'2026-01-01']);
[$p] = sums($c);
check('rounded reducing', $c['schedule'][0]['total'] === 975000 && $p === 10000000 && end($c['schedule'])['balance'] === 0 && end($c['schedule'])['total'] <= 975000);
$sch = array_map(fn($r) => ['principal_due'=>Money::fromCents($r['principal']),'interest_due'=>Money::fromCents($r['interest']),'fee_due'=>Money::fromCents($r['fee']),'balance_after'=>Money::fromCents($r['balance'])], C::calculate(['balance_basis'=>'total'] + $base)['schedule']);
check('detect total basis', \App\Services\LoanService::scheduleBasis($sch) === 'total');
$sch = array_map(fn($r) => ['principal_due'=>Money::fromCents($r['principal']),'interest_due'=>Money::fromCents($r['interest']),'fee_due'=>Money::fromCents($r['fee']),'balance_after'=>Money::fromCents($r['balance'])], C::calculate($base)['schedule']);
check('detect principal basis', \App\Services\LoanService::scheduleBasis($sch) === 'principal');

// NIC
check('nic old', Nic::parse('853400937V')['dob'] === '1985-12-05' && Nic::parse('853400937V')['gender'] === 'male');
check('nic new female', Nic::parse('199862001234')['gender'] === 'female');
check('nic invalid', Nic::parse('12345') === null && Nic::parse('859900937V') === null);

echo ($fails === 0 ? "OK" : "FAILED") . " - $n checks, $fails failures\n";
exit($fails ? 1 : 0);
