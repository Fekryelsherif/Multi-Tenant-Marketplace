<?php
namespace Database\Seeders;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class DemoSeeder extends Seeder {
 private function id(string $table,array $key,array $values): int {
  $now=now(); DB::table($table)->updateOrInsert($key,array_merge($values,['updated_at'=>$now]));
  $row=DB::table($table)->where($key)->first();
  if (empty($row->created_at)) DB::table($table)->where('id',$row->id)->update(['created_at'=>$now]);
  return (int)$row->id;
 }
 public function run(): void {
  TenantContext::set(null,true);
  try {
   $plan=$this->id('subscription_plans',['name'=>'Demo Growth'],['price'=>499,'duration_in_days'=>30,'description'=>'Demo plan','is_active'=>1]);
   $plan2=$this->id('subscription_plans',['name'=>'Demo Starter'],['price'=>199,'duration_in_days'=>30,'description'=>'Demo starter plan','is_active'=>1]);
   $tenants=[];
   foreach ([['demo-alpha','Demo Alpha Marketplace'],['demo-beta','Demo Beta Marketplace']] as [$slug,$name]) {
    $tenants[$slug]=$this->id('tenants',['slug'=>$slug],['name'=>$name,'domain'=>$slug.'.demo.test','settings'=>json_encode(['demo'=>true,'currency'=>'EGP']),'is_active'=>1]);
   }
   $password=env('DEMO_USER_PASSWORD');
   $users=[];
   $defs=[
    ['DEMO_TENANT_ADMIN_EMAIL','tenant_admin','demo-alpha','Demo','Tenant Admin'],
    ['DEMO_PROVIDER_EMAIL','service_provider','demo-alpha','Demo','Provider'],
    ['DEMO_CUSTOMER_EMAIL','customer','demo-alpha','Demo','Customer'],
    ['DEMO_BETA_ADMIN_EMAIL','tenant_admin','demo-beta','Beta','Tenant Admin'],
    ['DEMO_BETA_PROVIDER_EMAIL','service_provider','demo-beta','Beta','Provider'],
    ['DEMO_BETA_CUSTOMER_EMAIL','customer','demo-beta','Beta','Customer'],
   ];
   if ($password) {
    foreach($defs as [$env,$type,$slug,$fname,$lname]) {
     $email=env($env); if(!$email) continue;
     $users[$env]=$this->id('users',['email'=>$email],['fname'=>$fname,'lname'=>$lname,'password'=>Hash::make($password),'type'=>$type,'tenant_id'=>$tenants[$slug],'phone'=>'01000000000']);
    }
   }
   foreach($tenants as $slug=>$tid){
    $this->id('tenant_subscriptions',['tenant_id'=>$tid,'plan_id'=>$slug==='demo-alpha'?$plan:$plan2],['status'=>'active','payment_method'=>'offline','payment_status'=>'paid','auto_renew'=>0,'start_date'=>now()->subDays(5),'end_date'=>now()->addDays(25),'payment_data'=>json_encode(['demo'=>true,'currency'=>'EGP'])]);
    $this->id('commission_rates',['tenant_id'=>$tid],['rate'=>10,'is_active'=>1]);
    $this->id('vats',['tenant_id'=>$tid],['rate'=>14,'is_active'=>1]);
   }
   if (count($users)<6) return;
   $alpha=$tenants['demo-alpha']; $beta=$tenants['demo-beta'];
   $cat=$this->id('categories',['tenant_id'=>$alpha,'name'=>'Demo Consulting'],['description'=>'Demo category']);
   $cat2=$this->id('categories',['tenant_id'=>$beta,'name'=>'Beta Services'],['description'=>'Demo category']);
   $svc=$this->id('services',['tenant_id'=>$alpha,'name'=>'Demo Strategy Session'],['provider_id'=>$users['DEMO_PROVIDER_EMAIL'],'category_id'=>$cat,'description'=>'Interactive demo service','base_price'=>1000,'is_active'=>1]);
   $svc2=$this->id('services',['tenant_id'=>$alpha,'name'=>'Demo Implementation'],['provider_id'=>$users['DEMO_PROVIDER_EMAIL'],'category_id'=>$cat,'description'=>'Interactive demo service','base_price'=>2500,'is_active'=>1]);
   $svcB=$this->id('services',['tenant_id'=>$beta,'name'=>'Beta Audit'],['provider_id'=>$users['DEMO_BETA_PROVIDER_EMAIL'],'category_id'=>$cat2,'description'=>'Second tenant demo service','base_price'=>800,'is_active'=>1]);
   $coupon=$this->id('coupons',['code'=>'DEMO10'],['tenant_id'=>$alpha,'service_id'=>$svc,'type'=>'percentage','value'=>10,'usage_limit'=>100,'used'=>1,'starts_at'=>now()->subDay(),'expires_at'=>now()->addMonth(),'is_active'=>1]);
   $order=$this->id('orders',['tenant_id'=>$alpha,'customer_id'=>$users['DEMO_CUSTOMER_EMAIL'],'service_id'=>$svc,'notes'=>'DEMO-ORDER-1'],['provider_id'=>$users['DEMO_PROVIDER_EMAIL'],'base_price'=>1000,'commission'=>100,'vat'=>140,'discount'=>100,'total_amount'=>1140,'status'=>'paid','settlement_status'=>'pending','paid_at'=>now(),'payment_method'=>'offline','payment_status'=>'paid']);
   $order2=$this->id('orders',['tenant_id'=>$alpha,'customer_id'=>$users['DEMO_CUSTOMER_EMAIL'],'service_id'=>$svc2,'notes'=>'DEMO-ORDER-2'],['provider_id'=>$users['DEMO_PROVIDER_EMAIL'],'base_price'=>2500,'commission'=>250,'vat'=>350,'discount'=>0,'total_amount'=>3100,'status'=>'pending','settlement_status'=>'pending','payment_method'=>'stripe','payment_status'=>'unpaid']);
   $orderB=$this->id('orders',['tenant_id'=>$beta,'customer_id'=>$users['DEMO_BETA_CUSTOMER_EMAIL'],'service_id'=>$svcB,'notes'=>'DEMO-BETA-ORDER'],['provider_id'=>$users['DEMO_BETA_PROVIDER_EMAIL'],'base_price'=>800,'commission'=>80,'vat'=>112,'discount'=>0,'total_amount'=>992,'status'=>'paid','settlement_status'=>'settled','paid_at'=>now(),'settled_at'=>now(),'payment_method'=>'offline','payment_status'=>'paid']);
   $this->id('order_items',['order_id'=>$order,'service_id'=>$svc],['quantity'=>1,'price'=>1000,'total'=>1000]);
   $this->id('order_items',['order_id'=>$order2,'service_id'=>$svc2],['quantity'=>1,'price'=>2500,'total'=>2500]);
   $this->id('coupon_usages',['coupon_id'=>$coupon,'order_id'=>$order],['user_id'=>$users['DEMO_CUSTOMER_EMAIL']]);
   $this->id('payments',['payment_intent_id'=>'demo_offline_order_1'],['tenant_id'=>$alpha,'order_id'=>$order,'payment_method'=>'offline','status'=>'succeeded','amount'=>1140,'payment_data'=>json_encode(['demo'=>true,'currency'=>'EGP']),'paid_at'=>now()]);
   $this->id('payments',['payment_intent_id'=>'demo_pending_order_2'],['tenant_id'=>$alpha,'order_id'=>$order2,'payment_method'=>'stripe','status'=>'pending','amount'=>3100,'payment_data'=>json_encode(['demo'=>true,'currency'=>'EGP'])]);
   $this->id('offline_payments',['tenant_id'=>$alpha,'order_id'=>$order,'phone'=>'01000000000'],['status'=>'approved','notes'=>'Demo offline payment','whatsapp'=>'01000000000']);
   $this->id('invoices',['number'=>'DEMO-INV-ORDER-1'],['tenant_id'=>$alpha,'order_id'=>$order,'type'=>'order','amount'=>1140,'currency'=>'EGP','metadata'=>json_encode(['demo'=>true]),'status'=>'active','created_by'=>$users['DEMO_TENANT_ADMIN_EMAIL'],'issued_at'=>now()]);
   $this->id('invoices',['number'=>'DEMO-INV-BETA-1'],['tenant_id'=>$beta,'order_id'=>$orderB,'type'=>'order','amount'=>992,'currency'=>'EGP','metadata'=>json_encode(['demo'=>true]),'status'=>'active','created_by'=>$users['DEMO_BETA_ADMIN_EMAIL'],'issued_at'=>now()]);
   $this->id('wallet_transactions',['tenant_id'=>$alpha,'order_id'=>$order,'type'=>'provider'],['provider_id'=>$users['DEMO_PROVIDER_EMAIL'],'amount'=>900,'status'=>'pending']);
   $this->id('wallet_transactions',['tenant_id'=>$alpha,'order_id'=>$order,'type'=>'tenant'],['provider_id'=>null,'amount'=>100,'status'=>'pending']);
   $this->id('commission_transactions',['tenant_id'=>$alpha,'order_id'=>$order],['commission'=>100,'vat'=>140]);
   $this->id('support_tickets',['tenant_id'=>$alpha,'user_id'=>$users['DEMO_CUSTOMER_EMAIL'],'subject'=>'Demo support ticket'],['user_fname'=>'Demo','user_lname'=>'Customer','user_email'=>env('DEMO_CUSTOMER_EMAIL'),'user_phone'=>'01000000000','user_role'=>'customer','problem'=>'Demo ticket for reviewer','status'=>'open','tenant_snapshot'=>json_encode(['id'=>$alpha,'name'=>'Demo Alpha Marketplace'])]);
  } finally { TenantContext::clear(); }
 }
}
