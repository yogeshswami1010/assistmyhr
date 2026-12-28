<?php

use App\Saas\Plan;
use App\Saas\Tenant;
use App\Saas\Subscription;
use Illuminate\Support\Facades\DB;

$db = DB::connection('saas_landlord');
$db->beginTransaction();
try {
    $oldAnnual = Plan::create(['slug'=>'old-annual','name'=>'Old Annual','duration_days'=>365]);
    Subscription::create(['tenant_id'=>$main->id,'plan_id'=>$plan->id,'starts_at'=>now(),'expires_at'=>null,'status'=>'active','seat_count'=>9]);
    $beta->fresh()->subscription->update(['plan_id'=>$oldAnnual->id,'status'=>'expired','expires_at'=>now()->subDay()]);
    $snapshot = fn () => $db->table('saas_subscriptions')->orderBy('id')
        ->get(['tenant_id','status','starts_at','expires_at','seat_count'])->toJson();
    $before = $snapshot();
    (require $root.'/database/migrations/2026_12_28_000001_install_account_packages.php')->up();
    check($before === $snapshot(), 'Migration preserves all dates, null expiry, seats and statuses');
    check(Tenant::where('workspace_category','staffing-agencies')->where('package_tier','professional')->count() === 3, 'All existing tenants assigned Staffing Professional');
    check($beta->fresh()->subscription->plan->slug === 'account-staffing-agencies-professional-annual', 'Yearly billing retained');
    check($alpha->fresh()->subscription->plan->slug === 'account-staffing-agencies-professional-monthly', 'Trial assigned without activation');
    $offers = Plan::clientOffers()->get();
    check($offers->count() === 4 && $offers->every(fn ($p)=>$p->package()['workspace_category']==='staffing-agencies'), 'Staffing accounts see only their own four rates');
    $rates = Plan::where('public', true)->orderBy('id')->pluck('price')->map(fn ($price) => (int) $price)->all();
    check($rates === [250,2700,350,3900,150,1500,250,2700], 'All eight published CAD prices');
    $pricingController = new App\Http\Controllers\Saas\SignupController;
    $page = fn () => view('saas.pricing-catalog', $pricingController->pricing()->getData())->render();
    check(str_contains($page(), 'CAD 3,900.00'), 'Public page shows annual account rate');
    $corporateRate = Plan::where('slug', 'account-corporate-hr-standard-monthly')->firstOrFail();
    $changes = $corporateRate->only(['name','duration_days','currency','max_users','max_jobs','max_candidates','enabled','public']);
    $changes['price'] = 159.50;
    $changes['max_jobs'] = 12;
    $edit = Illuminate\Http\Request::create('/superadmin/plans/'.$corporateRate->id, 'PUT', $changes);
    $edit->setLaravelSession($session);
    (new App\Http\Controllers\Saas\PlatformController)->savePlan($edit, $corporateRate);
    check(Plan::where('slug', 'account-corporate-hr-standard-annual')->value('max_jobs') == 12, 'Super Admin edits limits across both cycles');
    check(str_contains($page(), 'CAD 159.50'), 'Price edits appear on public page');
    $offer = $offers->firstWhere('price', 350);
    $payment = new App\Saas\SubscriptionPayment(['plan_id'=>$offer->id, 'seat_count'=>5, 'amount_cents'=>35000]);
    $invoice = (new ReflectionMethod(App\Saas\HelcimBilling::class, 'invoice'))->invoke(new App\Saas\HelcimBilling, $payment);
    check($invoice['lineItems'][0]['quantity'] === 1 && $invoice['lineItems'][0]['price'] == 350, 'One account billed for five seats');
    foreach (['platform-plans', 'pricing-catalog', 'subscription-content', 'plan-form', 'platform-tenant'] as $template) {
        token_get_all($app['blade.compiler']->compileString(file_get_contents($root.'/resources/views/saas/'.$template.'.blade.php')), TOKEN_PARSE);
    }
    (require $root.'/database/migrations/2026_12_02_000001_create_saas_subscription_payments.php')->up();
    (require $root.'/database/migrations/2026_12_02_000002_add_subscription_auto_renewal.php')->up();
    $gateway = new class extends App\Saas\HelcimBilling {
        public function initialize(App\Saas\SubscriptionPayment $payment): string
        {
            check($payment->amount_cents === 35000 && $payment->seat_count === 5, 'Checkout charges CAD 350 per account');
            return 'test-token';
        }
    };
    $alpha->fresh()->update(['workspace_category'=>'corporate-hr']);
    $plan->fresh()->update(['public'=>true]);
    $context->activate($alpha->fresh());
    $visible = (new App\Http\Controllers\Saas\AccountController)->subscription()->getData()['plans'];
    check($visible->modelKeys() === $offers->sortBy('price')->values()->modelKeys(), 'Corporate workspaces see only the four staffing offers');
    try {
        DB::beginTransaction();
        foreach (range(1, 5) as $i) {
            DB::table('users')->insert(['name'=>'Member', 'email'=>"member$i@example.test", 'password'=>'unused']);
        }
        check(DB::table('users')->count() > $offer->max_users, 'Existing workspace exceeds package size');
        $checkout = Illuminate\Http\Request::create('/account/subscription/checkout', 'POST', ['plan_id'=>$offer->id, 'seat_count'=>5]);
        $checkout->setLaravelSession($session);
        $checkout->setUserResolver(fn () => App\User::findOrFail(1));
        $billing = new App\Http\Controllers\Saas\BillingController;
        $billing->checkout($checkout, $gateway);
        $checkout->merge(['reason'=>'Renew existing team']);
        check((new App\Http\Controllers\Saas\AccountController)->requestPlan($checkout)->isRedirect(), 'Over-limit workspace can request renewal');
        $checkout->merge(['plan_id'=>$corporateRate->id]);
        try {
            $billing->checkout($checkout, $gateway);
            throw new RuntimeException('Cross-category checkout accepted');
        } catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            check(true, 'Corporate checkout blocked even for a corporate workspace');
        }
    } finally {
        DB::rollBack();
        $context->reset();
    }
    $corporate = Plan::where('slug','account-corporate-hr-standard-monthly')->firstOrFail();
    check($corporate->checkoutSeats(999) === 3, 'Account seats controlled by plan');
    $alpha->fresh()->subscription->update(['plan_id'=>$corporate->id]);
    check($alpha->fresh()->package_tier === 'standard' && $alpha->fresh()->workspace_category === 'corporate-hr', 'Plan assignment updates workspace');
    check(str_contains(view('saas.plan-form',['plan'=>$corporate])->render(),'Included users'), 'Super admin can edit seats');
} finally {
    $db->rollBack();
}
