<?php

// Isolated SQLite integration suite; never connects to the live ATS database.
$root = dirname(__DIR__);
$loader = require ($argv[1] ?? $root.'/vendor/autoload.php');
$loader->setPsr4('App\\', $root.'/app');
require_once $root.'/app/Saas/helpers.php';

use App\Saas\AuditLog;
use App\Saas\Plan;
use App\Saas\PlatformAdmin;
use App\Saas\PlatformSetting;
use App\Saas\QuotaService;
use App\Saas\Subscription;
use App\Saas\SubscriptionService;
use App\Saas\Tenant;
use App\Saas\TenantContext;
use App\Saas\TenantProvisioner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

$temp = sys_get_temp_dir().'/ats-saas-'.bin2hex(random_bytes(6));
mkdir($temp, 0700, true); touch($temp.'/landlord.sqlite');
$app = new Illuminate\Foundation\Application($root);
$app->instance('env', 'testing');
$app->instance('config', new Illuminate\Config\Repository([
    'app' => ['url' => 'https://ats.example.test', 'timezone' => 'UTC', 'key' => 'base64:'.base64_encode(str_repeat('t',32)), 'cipher' => 'AES-256-CBC'],
    'database' => ['default' => 'sqlite', 'connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => $temp.'/landlord.sqlite', 'prefix' => '', 'foreign_key_constraints' => true]]],
    'saas' => ['enabled'=>true, 'database_prefix'=>'assistmyhr', 'storage_root'=>$temp.'/private'],
    'auth' => require $root.'/config/auth.php',
    'session' => ['driver'=>'array', 'cookie'=>'test_session', 'lottery'=>[0,100], 'lifetime'=>120, 'path'=>'/', 'domain'=>null, 'secure'=>false, 'http_only'=>true],
    'cache' => ['default'=>'file', 'prefix'=>'test', 'stores'=>['file'=>['driver'=>'file','path'=>$temp.'/cache']]],
    'hashing'=>['driver'=>'bcrypt','bcrypt'=>['rounds'=>4,'verify'=>true]],
    'view'=>['paths'=>[$root.'/resources/views'],'compiled'=>$temp],
    'filesystems'=>['default'=>'local','disks'=>['local'=>['driver'=>'local','root'=>$temp.'/original'], 'public'=>['driver'=>'local','root'=>$temp.'/public'], 'candidate_call_audio'=>['driver'=>'local','root'=>$temp.'/calls']]],
    'mail'=>['driver'=>'log','host'=>'','port'=>587,'encryption'=>null,'username'=>'','password'=>'','from'=>['address'=>'platform@example.test','name'=>'Platform'], 'ai_search_smtp'=>['username'=>'PLATFORM-MAIL','password'=>'PLATFORM-SECRET']],
    'services'=>['deepseek'=>['key'=>'PLATFORM-AI'], 'candidate_email_imap'=>['host'=>'platform.example.test']],
    'entrust'=>['models'=>['role'=>App\Role::class,'permission'=>App\Permission::class], 'tables'=>['roles'=>'roles','permissions'=>'permissions','role_user'=>'role_user','permission_role'=>'permission_role'], 'foreign_keys'=>['user'=>'user_id','role'=>'role_id','permission'=>'permission_id']],
]));
Illuminate\Support\Facades\Facade::setFacadeApplication($app);
foreach ([Illuminate\Events\EventServiceProvider::class, Illuminate\Database\DatabaseServiceProvider::class,
    Illuminate\Filesystem\FilesystemServiceProvider::class, Illuminate\Cache\CacheServiceProvider::class,
    Illuminate\Hashing\HashServiceProvider::class, Illuminate\Auth\AuthServiceProvider::class,
    Illuminate\Encryption\EncryptionServiceProvider::class, Illuminate\Cookie\CookieServiceProvider::class,
    Illuminate\Session\SessionServiceProvider::class, Illuminate\Routing\RoutingServiceProvider::class,
    Illuminate\View\ViewServiceProvider::class, Illuminate\Translation\TranslationServiceProvider::class,
    Illuminate\Pagination\PaginationServiceProvider::class,
    Illuminate\Notifications\NotificationServiceProvider::class,
    Illuminate\Mail\MailServiceProvider::class,
    Illuminate\Validation\ValidationServiceProvider::class, Cviebrock\EloquentSluggable\ServiceProvider::class,
    App\Providers\SaasServiceProvider::class] as $provider) { $app->register($provider); }
$app->boot();
if (!class_exists('File', false)) { class_alias(Illuminate\Support\Facades\File::class, 'File'); }
if (!class_exists('Storage', false)) { class_alias(Illuminate\Support\Facades\Storage::class, 'Storage'); }
$session = $app['session']->driver(); $session->start();
$app->instance('session.store', $session);
$initialRequest=Request::create('https://ats.example.test/');$initialRequest->setLaravelSession($session);$app->instance('request',$initialRequest);
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag);
Request::macro('validate', function ($rules) { return app('validator')->make($this->all(), $rules)->validate(); });
Carbon\Carbon::setTestNow('2026-10-06 12:00:00');

Schema::create('users', function(Blueprint $t){$t->increments('id');$t->string('name');$t->string('email')->unique();$t->string('password');$t->rememberToken();$t->timestamps();});
Schema::create('companies', function(Blueprint $t){$t->increments('id');$t->string('company_name');$t->string('company_email')->nullable();$t->string('status')->default('active');$t->string('show_in_frontend')->default('true');$t->timestamps();});
Schema::create('jobs', function(Blueprint $t){$t->increments('id');$t->unsignedInteger('company_id');$t->string('title');$t->string('slug')->nullable();$t->softDeletes();$t->timestamps();});
Schema::create('job_applications', function(Blueprint $t){$t->increments('id');$t->string('full_name');$t->string('phone')->nullable();$t->unsignedInteger('job_id')->nullable();$t->softDeletes();$t->timestamps();});
foreach(['roles','permissions'] as $table){Schema::create($table,function(Blueprint $t){$t->increments('id');$t->string('name');$t->string('display_name')->nullable();$t->timestamps();});}
Schema::create('role_user',function(Blueprint $t){$t->unsignedInteger('user_id');$t->unsignedInteger('role_id');});
Schema::create('permission_role',function(Blueprint $t){$t->unsignedInteger('permission_id');$t->unsignedInteger('role_id');});
Schema::create('migrations',function(Blueprint $t){$t->increments('id');$t->string('migration');$t->integer('batch');});
Schema::create('company_settings',function(Blueprint $t){$t->increments('id');$t->string('company_name');$t->string('company_email');$t->string('locale')->default('eng');$t->string('timezone')->default('UTC');});
foreach(['theme_settings','application_settings','google_captcha_settings','sms_settings','linked_in_settings','zoom_settings'] as $table){Schema::create($table,function(Blueprint $t){$t->increments('id');$t->string('secret')->nullable();});}
(require $root.'/database/migrations/2026_07_25_120000_create_applicant_sms_messages_table.php')->up();
Schema::create('smtp_settings',function(Blueprint $t){$t->increments('id');$t->string('mail_host')->default('smtp.example.test');$t->integer('mail_port')->default(587);$t->string('mail_encryption')->default('tls');$t->string('mail_username')->default('placeholder');$t->string('mail_password')->default('placeholder');$t->string('mail_from_email')->default('test@example.test');$t->string('mail_from_name')->default('test');});
Schema::create('ai_api_keys',function(Blueprint $t){$t->increments('id');$t->string('name');$t->string('provider')->nullable();$t->text('api_key');$t->boolean('is_active')->default(true);$t->integer('sort_order')->default(0);$t->timestamps();});
$modelMigration=require $root.'/database/migrations/2026_10_07_000001_add_model_to_ai_api_keys.php';$modelMigration->up();$modelMigration->up();
Schema::create('language_settings',function(Blueprint $t){$t->increments('id');$t->string('language_code');$t->string('language_name');$t->string('status');});
Schema::create('job_api_integrations',function(Blueprint $t){$t->increments('id');$t->string('token_hash');$t->timestamps();});
DB::table('users')->insert(['id'=>1,'name'=>'Old owner','email'=>'same@example.test','password'=>Hash::make('old-password')]);
DB::table('companies')->insert(['company_name'=>'Original employer']);
DB::table('jobs')->insert(['company_id'=>1,'title'=>'Original private job']);
DB::table('job_applications')->insert(['full_name'=>'Original private candidate']);
DB::table('permissions')->insert(['id'=>1,'name'=>'manage_settings']);
DB::table('company_settings')->insert(['company_name'=>'Original','company_email'=>'same@example.test']);
DB::table('smtp_settings')->insert(['mail_password'=>'ORIGINAL-MAIL-SECRET']);
DB::table('google_captcha_settings')->insert(['secret'=>'ORIGINAL-CAPTCHA-SECRET']);
$migration=require $root.'/database/migrations/2026_10_06_000003_create_saas_platform.php';$migration->up();
(require $root.'/database/migrations/2026_11_05_000001_add_duration_to_saas_plans.php')->up();
(require $root.'/database/migrations/2026_11_05_000002_add_seats_to_saas_subscriptions.php')->up();
(require $root.'/database/migrations/2026_11_05_000003_allow_trials_without_a_plan.php')->up();
(require $root.'/database/migrations/2026_11_16_153329_create_tenant_features_table.php')->up();
(require $root.'/database/migrations/2026_10_27_000001_create_website_enquiries.php')->up();
Schema::create('currencies',function(Blueprint $t){$t->increments('id');$t->string('currency_name');$t->string('currency_symbol');$t->string('currency_code');$t->boolean('default')->default(false);});
Schema::table('company_settings',function(Blueprint $t){$t->integer('currency_id')->nullable();});
DB::table('currencies')->insert(['currency_name'=>'US Dollar','currency_symbol'=>'$','currency_code'=>'USD']);
$cadMigration=require $root.'/database/migrations/2026_10_08_000001_set_canadian_dollar_default.php';$cadMigration->up();$cadMigration->up();
$serviceMigration=require $root.'/database/migrations/2026_10_06_000004_create_tenant_service_settings.php';$serviceMigration->up();
(require $root.'/database/migrations/2026_10_21_000001_create_candidate_reply_mailboxes.php')->up();
$checks=0;
function check($ok,$message){global $checks;if(!$ok){throw new RuntimeException($message);} $checks++;}
function rejected(callable $call,string $message){try{$call();}catch(Illuminate\Validation\ValidationException $e){check(true,$message);return;}throw new RuntimeException($message);}
check(DB::table('users')->value('email_verified_at')!==null,'Existing users preserved and verified');
check(App\Services\SmtpConfiguration::inboxHost('smtppro.zoho.in')==='imappro.zoho.in','Zoho India reply inbox detected from SMTP');
check(App\Services\SmtpConfiguration::inboxHost('smtp.gmail.com')==='imap.gmail.com','Gmail reply inbox detected from SMTP');
check(App\Services\SmtpConfiguration::inboxHost('smtp.custom.test')===null,'Custom inbox host is never guessed');
check(App\Services\SmtpConfiguration::encryption('none',465)==='ssl','Port 465 corrects None to implicit TLS');
check(App\Services\SmtpConfiguration::encryption('tls',587)==='tls','STARTTLS preserved on port 587');
$plain=App\Services\SmtpConfiguration::transport((object)['mail_port'=>2525,'mail_encryption'=>'none']);
check($plain['scheme']==='smtp'&&!$plain['auto_tls']&&!$plain['require_tls'],'Custom unencrypted SMTP is supported explicitly');
$secure=App\Services\SmtpConfiguration::transport((object)['mail_port'=>587,'mail_encryption'=>'tls']);
check($secure['auto_tls']&&$secure['require_tls'],'STARTTLS cannot silently downgrade to plaintext');
$plan=Plan::create(['name'=>'Starter','slug'=>'starter','max_users'=>2,'max_jobs'=>2,'max_candidates'=>2,'storage_mb'=>1]);
PlatformSetting::create(['key'=>'trial_plan_id','value'=>$plan->id]);PlatformSetting::create(['key'=>'trial_days','value'=>'14']);
$admin=PlatformAdmin::create(['name'=>'Platform owner','email'=>'platform@example.test','password'=>Hash::make('long-admin-password')]);
$context=app(TenantContext::class);
$main=Tenant::create(['uuid'=>(string) Illuminate\Support\Str::uuid(),'slug'=>'main','name'=>'Original','owner_email'=>'same@example.test','database_name'=>$temp.'/landlord.sqlite','database_driver'=>'sqlite','status'=>'active']);
(require $root.'/database/migrations/2026_12_03_000001_add_workspace_packages_to_saas_tenants.php')->up();
check($main->fresh()->package_tier===Tenant::DEFAULT_PACKAGE&&$main->fresh()->workspace_category===null,'Existing clients default to Professional without a presumed team type');
$context->activate($main);
check(config('mail.mailers.tenant.password')==='ORIGINAL-MAIL-SECRET'&&config('services.deepseek.key')==='PLATFORM-AI','Main ATS also uses saved client settings');
$context->reset();
$data=['company_name'=>'Client Alpha','slug'=>'alpha','name'=>'Alpha owner','email'=>'same@example.test','password'=>'long-owner-password'];
$alpha=app(TenantProvisioner::class)->create($data);
$beta=app(TenantProvisioner::class)->create(array_replace($data,['company_name'=>'Client Beta','slug'=>'beta']));
check($alpha->database_name!==$beta->database_name,'Every workspace receives a separate database');
check(!str_contains(tenant_html('<p onclick="evil()">Hiring</p><script>evil()</script><a href="javascript:evil()">X</a>'),'evil'),'Client rich text cannot inject scripts or event handlers');
check(tenant_external_url('javascript:evil()')===''&&tenant_external_url('https://company.test')==='https://company.test','External links exclude active URL schemes');
check($alpha->status==='active'&&$alpha->hasAccess(),'Signup creates accessible trial');
check($alpha->subscription->expires_at->eq(now()->addDays(30)) && $alpha->subscription->plan_id===null,'Standalone 30-day trial applied');
check($context->current()===null&&DB::getDefaultConnection()==='sqlite','Provisioning restores landlord context');
$app['router']->group([], $root.'/routes/saas.php');
$app['router']->getRoutes()->refreshNameLookups();
require __DIR__.'/saas-package-checks.php';
$context->activate($alpha);
check(DB::table('users')->count()===1&&DB::table('users')->value('email_verified_at')===null,'Only new unverified owner seeded');
check(DB::table('jobs')->count()===0&&DB::table('job_applications')->count()===0,'Source jobs and candidates never copied');
check(DB::table('companies')->value('company_name')==='Client Alpha','Only client employer seeded');
check(DB::table('currencies')->count()===1&&DB::table('currencies')->value('currency_code')==='CAD','New client starts with Canadian Dollar');
check(DB::table('company_settings')->value('currency_id')===DB::table('currencies')->value('id'),'New client defaults to Canadian Dollar');
check(DB::table('google_captcha_settings')->value('secret')===null,'Source integration secrets not copied');
check(DB::table('smtp_settings')->value('mail_password')==='','New client does not inherit SMTP password');
check(config('services.deepseek.key')==='PLATFORM-AI'&&config('mail.ai_search_smtp.password')==='','Company AI default available without platform email credentials');
App\AiApiKey::create(['name'=>'DeepSeek Alpha','provider'=>'deepseek','model'=>'alpha-model','api_key'=>'ALPHA-AI','is_active'=>true]);
PlatformSetting::where('key','smtp_mode.'.$alpha->id)->update(['value'=>'client']);
DB::table('smtp_settings')->update(['mail_username'=>'alpha@example.test','mail_password'=>'ALPHA-SMTP']);
$context->activate($alpha);
check(config('services.deepseek.key')==='ALPHA-AI'&&config('services.deepseek.model')==='alpha-model','Client AI key and model loaded together');
check(config('services.deepseek.source')==='client','Client override is identified without exposing company key');
check(config('mail.default')==='tenant'&&config('mail.mailers.tenant.password')==='ALPHA-SMTP'&&config('mail.ai_search_smtp.password')==='ALPHA-SMTP','All client mail transports use saved SMTP');
$message=call_user_func(Illuminate\Auth\Notifications\VerifyEmail::$toMailCallback, App\User::first(), 'https://ats.example.test/verify');
check($message->mailer==='platform'&&$message->from[0]==='platform@example.test','Signup verification retains platform SMTP and sender');
$context->activate($beta);
check(config('services.deepseek.key')==='PLATFORM-AI'&&config('mail.mailers.tenant.password')==='','Another client uses company AI default and its own SMTP');
$context->activate($alpha);
check(!DB::getSchemaBuilder()->hasTable('saas_platform_admins'),'Platform administrators never cloned into client database');
check(DB::table('permission_role')->count()===1,'Owner receives local ATS permissions');
check(Hash::check($data['password'],DB::table('users')->value('password')),'Owner password securely hashed');
DB::table('jobs')->insert(['company_id'=>1,'title'=>'Alpha secret']);
DB::table('job_applications')->insert(['full_name'=>'Alpha candidate']);
$alphaRoot=$context->root();file_put_contents($alphaRoot.'/uploads/resume.txt','ALPHA PRIVATE RESUME');
$context->activate($beta);
check(DB::table('jobs')->count()===0&&DB::table('job_applications')->count()===0,'Global legacy queries cannot see another client');
check(!file_exists($context->root().'/uploads/resume.txt'),'File storage separated by workspace');
DB::table('jobs')->insert(['company_id'=>1,'title'=>'Beta secret']);
check(PlatformAdmin::count()===1&&Tenant::count()===3,'Central models stay on landlord while client active');
check(Auth::guard('platform')->attempt(['email'=>'same@example.test','password'=>$data['password']])===false,'Client credentials cannot authenticate as platform administrator');
check(Auth::guard('platform')->attempt(['email'=>'platform@example.test','password'=>'long-admin-password']),'Separate platform guard authenticates');
$context->activate($alpha);
check(DB::table('jobs')->value('title')==='Alpha secret','Switch restores correct client data');
$alpha->subscription->update(['plan_id'=>$plan->id]);
$quota=app(QuotaService::class);$quota->assertCanCreate('jobs');
DB::table('jobs')->insert(['company_id'=>1,'title'=>'Second alpha job']);
rejected(fn()=>$quota->assertCanCreate('jobs'),'Job limit enforced');
App\User::create(['name'=>'Second','email'=>'second@example.test','password'=>Hash::make('password')]);
App\User::create(['name'=>'Third','email'=>'third@example.test','password'=>'x']);
check(DB::table('users')->count()===3,'Trial allows three users including the owner despite a two-user plan');
rejected(fn()=>App\User::create(['name'=>'Fourth','email'=>'fourth@example.test','password'=>'x']),'Trial rejects a fourth user');
$alpha->subscription->update(['status'=>'active']);
check($alpha->subscription->userLimit()===3,'Active subscription uses approved seats');
rejected(fn()=>$quota->assertCanCreate('users'),'Active account blocks unapproved extra seats');
$alpha->subscription->update(['seat_count'=>4]);
$quota->assertCanCreate('users');
App\User::create(['name'=>'Fourth','email'=>'fourth@example.test','password'=>'x']);
check(DB::table('users')->count()===4,'Approved fourth seat allows a fourth user');
App\User::where('email','fourth@example.test')->delete();
$alpha->subscription->update(['status'=>'trialing']);
DB::table('job_applications')->insert(['full_name'=>'Second candidate']);
rejected(fn()=>$quota->assertCanCreate('job_applications'),'Candidate limit enforced');
rejected(fn()=>$quota->assertUploadFits(1048576),'Upload storage quota enforced');
check($quota->usage()['jobs']===2&&$quota->usage()['users']===3,'Usage is tenant scoped');
file_put_contents($alphaRoot.'/uploads/temp/in-progress.tmp',str_repeat('x',1048576));
check($quota->storageBytes()<1048576,'Temporary files excluded from permanent usage');
file_put_contents($temp.'/incoming.txt','PRIVATE UPLOAD');
$uploaded=new Illuminate\Http\UploadedFile($temp.'/incoming.txt','resume.txt','text/plain',null,true);
$filename=App\Helper\Files::upload($uploaded,'documents',false,false,false);
check(file_get_contents($alphaRoot.'/uploads/documents/'.$filename)==='PRIVATE UPLOAD','Upload helper writes to private client directory');
check(!is_file($alphaRoot.'/uploads/temp/'.$filename),'Upload temporary file cleaned');
$app['router']->get('jobapply/{slug}/{location?}',fn()=>null)->name('jobs.jobApply');
$app['router']->get('login',fn()=>null)->name('login');
$app['router']->get('admin/dashboard',fn()=>null)->name('admin.dashboard');
$app['router']->post('telnyx-webhook',fn()=>null)->name('telnyx-webhook');
$app['router']->get('logout',fn()=>null)->name('logout');
$app['router']->get('admin/settings/smtp-settings',fn()=>null)->name('admin.smtp-settings.index');
$app['router']->get('admin/settings/ai-settings',fn()=>null)->name('admin.ai-settings.index');
$app['router']->group([], $root.'/routes/website.php');$app['router']->getRoutes()->refreshNameLookups();
$request=Request::create('https://ats.example.test/login');$request->setLaravelSession($session);$app->instance('request',$request);$app['url']->setRequest($request);
check(str_contains(tenant_route('jobs.jobApply',['engineer',1]),'workspace=alpha'),'External job apply URLs preserve workspace');
$signed=tenant_asset_url('resume.txt');$fileRequest=Request::create($signed);$fileRequest->setLaravelSession($session);$app->instance('request',$fileRequest);$app['url']->setRequest($fileRequest);
check(Illuminate\Support\Facades\URL::hasValidSignature($fileRequest),'Private file URL signed');
$fileController=new App\Http\Controllers\Saas\FileController;
check($fileController->show($fileRequest,'alpha','resume.txt')->getStatusCode()===200,'Valid signed file accessible');
try{$fileController->show($fileRequest,'beta','resume.txt');throw new RuntimeException('Wrong workspace accepted');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'Signed file bound to workspace');}
$context->reset();
check(config('services.deepseek.key')==='PLATFORM-AI'&&config('mail.ai_search_smtp.password')==='PLATFORM-SECRET','Reset restores platform configuration');
$svc=app(SubscriptionService::class);
$extended=$svc->extend($alpha,$admin,['days'=>30,'reason'=>'Paid offline']);
check($extended->expires_at->eq(now()->addDays(60)),'Manual extension adds days to current future expiry');
check(AuditLog::where('action','subscription.extended')->value('reason')==='Paid offline','Extension reason recorded');
rejected(fn()=>$svc->extend($alpha,$admin,['expires_at'=>now()->addDays(10)->toDateString(),'reason'=>'Invalid']),'Extensions cannot shorten access');
Subscription::where('tenant_id',$beta->id)->update(['expires_at'=>now()->subDay()]);
$extended=$svc->extend($beta,$admin,['plan_id'=>$plan->id,'days'=>7,'reason'=>'Renewal']);
check($extended->expires_at->eq(now()->addDays(7)),'Expired renewals begin today');
$svc->extend($beta,$admin,['expires_at'=>now()->addDays(20)->toDateString(),'reason'=>'Custom expiry']);
check($beta->fresh()->subscription->expires_at->format('Y-m-d H:i:s')===now()->addDays(20)->endOfDay()->format('Y-m-d H:i:s'),'Exact expiry date supported');
$beta->status='suspended';$beta->save();check(!$beta->fresh()->hasAccess(),'Suspension overrides subscription');
$middleware=new App\Http\Middleware\InitializeSaasTenant;
function middlewareRequest($url,$session){global $app;$r=Request::create('https://ats.example.test'.$url);$r->setLaravelSession($session);$r->setUserResolver(fn($guard=null)=>Auth::guard($guard)->user());$app->instance('request',$r);$app['url']->setRequest($r);return $r;}
$session->put('saas_tenant_id',$alpha->id);$session->put(Auth::guard('web')->getName(),1);$session->put('user','OLD CACHE');
$response=$middleware->handle(middlewareRequest('/login?workspace=beta',$session),function(){check(!Auth::guard('web')->check(),'Changing workspace clears client authentication');check(!session()->has('user'),'Changing workspace clears cached user');return response('Login');});
check($response->getStatusCode()===200&&$session->get('saas_tenant_id')===$beta->id,'Suspended clients can access login/billing');
check($context->current()===null,'HTTP middleware always restores database context');
$response=$middleware->handle(middlewareRequest('/admin/dashboard?workspace=beta',$session),fn()=>throw new RuntimeException('Suspended request reached ATS'));
check($response->isRedirect()&&str_ends_with($response->headers->get('Location'),'/account/subscription'),'Suspended ATS access blocked');
$beta->status='active';$beta->save();Subscription::where('tenant_id',$beta->id)->update(['expires_at'=>now()->subDay()]);
$response=$middleware->handle(middlewareRequest('/jobs?workspace=beta',$session),fn()=>throw new RuntimeException('Expired public jobs reached ATS'));
check($response->getStatusCode()===410,'Expired public jobs blocked');
$blocked=fn()=>throw new RuntimeException('Expired workspace request reached an ATS controller');
foreach (['/admin/dashboard', '/admin/job-applications/1', '/admin/jobs'] as $page) {
    $response=$middleware->handle(middlewareRequest($page.'?workspace=beta',$session),$blocked);
    check($response->isRedirect(route('saas.subscription', ['workspace'=>'beta'])) && !$context->current(),
        'Expired workspace pages preserve the selected workspace on redirect');
}
$ajax=middlewareRequest('/admin/job-applications/1?workspace=beta',$session);
$ajax->headers->set('Accept','application/json');
$response=$middleware->handle($ajax,$blocked);
check($response->getStatusCode()===403 && $response->getData(true)['code']==='plan_expired'
    && $response->getData(true)['renewal_url']==='/account/subscription','Expired workspace AJAX cannot read applicant profiles and can switch to the lock screen');
App\Saas\ApiKey::create(['tenant_id'=>$alpha->id,'integration_id'=>1,'token_hash'=>hash('sha256','ALPHA-KEY')]);
$r=middlewareRequest('/api/jobs',$session);$r->headers->set('Authorization','Bearer ALPHA-KEY');
$response=$middleware->handle($r,function(){check(app(TenantContext::class)->current()->slug==='alpha','API key selects correct client');check(DB::table('jobs')->count()===2,'API database isolated');return response()->json([]);});
check($response->getStatusCode()===200,'Valid active tenant API accessible');
$r=middlewareRequest('/api/jobs',$session);$r->headers->set('Authorization','Bearer BAD');
check($middleware->handle($r,fn()=>null)->getStatusCode()===401,'Unknown API key rejected before querying ATS');
check(DB::table('jobs')->value('title')==='Original private job','Original ATS data remains untouched');

// Exercise actual controller actions and render their complete Blade pages.
$platform=new App\Http\Controllers\Saas\PlatformController;
$request=middlewareRequest('/superadmin',$session);Auth::guard('platform')->login($admin);
require __DIR__.'/saas-zoho-senders.php';
$dashboard=$platform->dashboard();
$subscriptions=Subscription::all();
check($dashboard->getData()['activeSubscriptions']===$subscriptions->filter(fn($subscription)=>$subscription->status==='active' && $subscription->hasAccess())->count(),'Dashboard counts current active subscriptions');
check($dashboard->getData()['expired']===$subscriptions->filter(fn($subscription)=>$subscription->isExpired())->count(),'Dashboard counts expired subscriptions');
$dashboardHtml=$dashboard->render();
foreach (['active'=>'activeSubscriptions', 'expired'=>'expired', 'trialing'=>'activeTrials'] as $status=>$metric) {
    check(str_contains($dashboardHtml, route('superadmin.clients', ['subscription'=>$status])), 'Dashboard links to subscription filter '.$status);
    $filtered=$platform->clients(middlewareRequest('/superadmin/clients?subscription='.$status,$session));
    check($filtered->getData()['clients']->total()===$dashboard->getData()[$metric], 'Client filter agrees with dashboard metric '.$metric);
}
check(str_contains($dashboardHtml,'Super admin dashboard')&&str_contains($dashboardHtml,'Recently created clients')&&str_contains($dashboardHtml,route('superadmin.clients')),'Platform dashboard links to the dedicated client directory');
$directory=$platform->clients(middlewareRequest('/superadmin/clients?q='.$alpha->slug,$session));
check($directory->getData()['clients']->pluck('id')->all()===[$alpha->id],'Client directory searches workspaces on the server');
$directoryHtml=$directory->render();
check(str_contains($directoryHtml,'Access Client Account')&&str_contains($directoryHtml,route('superadmin.tenants.login-as',$alpha)),'Platform client directory includes direct account access');
$clientHtml=$platform->tenant($alpha)->render();
check(str_contains($clientHtml, 'Verify and save sender') && str_contains($clientHtml, 'a@example.test')
    && !str_contains($clientHtml, 'token-alpha') && str_contains($clientHtml, 'Save allowance'), 'Super Admin manages senders beside envelope allowances without exposing credentials');
check(str_contains($clientHtml,'Extend subscription manually')&&str_contains($clientHtml,'Access Client Account')&&str_contains($clientHtml,route('superadmin.tenants.login-as',$alpha)),'Client management page includes account access');
check(str_contains($platform->plans()->render(),'Create plan'),'Plan editor renders');
check(str_contains($platform->settings()->render(),'Signup and trial settings'),'Platform settings render');
check(str_contains($platform->profile()->render(),'Profile details'),'Super admin profile renders');
check(str_contains($platform->admins()->render(),'Add super admin'),'Super admin account management renders');
$adminRequest=Request::create('https://ats.example.test/superadmin/admins','POST',['name'=>'Second admin','email'=>'SECOND@example.test','password'=>'second-admin-password','password_confirmation'=>'second-admin-password','current_password'=>'incorrect']);
$adminRequest->setLaravelSession($session);
try{$platform->createAdmin($adminRequest);throw new RuntimeException('Admin creation accepted invalid current password');}catch(Illuminate\Validation\ValidationException $e){check(isset($e->errors()['current_password']),'Adding admin requires current password');}
$adminRequest->merge(['current_password'=>'long-admin-password']);$platform->createAdmin($adminRequest);
$secondAdmin=PlatformAdmin::where('email','second@example.test')->firstOrFail();
check(Hash::check('second-admin-password',$secondAdmin->password),'New super admin password hashed');
$creationLog=AuditLog::where('action','admin.created')->firstOrFail();
check((int) $creationLog->admin_id===(int) $admin->id && (int) $creationLog->after['id']===(int) $secondAdmin->id,'Admin creation identifies both actor and affected account');
check(array_keys($creationLog->after)===['id','name','email'],'Admin creation audit stores only account identity');
try{$platform->createAdmin($adminRequest);throw new RuntimeException('Duplicate administrator accepted');}catch(Illuminate\Validation\ValidationException $e){check(isset($e->errors()['email']),'Duplicate super admin email rejected');}
$profileRequest=Request::create('https://ats.example.test/superadmin/profile','PUT',['name'=>'Updated platform owner','email'=>'OWNER@example.test','current_password'=>'long-admin-password']);
$profileRequest->setLaravelSession($session);$platform->updateProfile($profileRequest);
check($admin->fresh()->email==='owner@example.test','Profile updates own normalized email');
$profileLog=AuditLog::where('action','admin.profile_updated')->firstOrFail();
check($profileLog->before['email']==='platform@example.test' && $profileLog->after['email']==='owner@example.test','Profile audit preserves the old and new account details');
$passwordRequest=Request::create('https://ats.example.test/superadmin/profile/password','PUT',['current_password'=>'long-admin-password','password'=>'replacement-admin-password','password_confirmation'=>'replacement-admin-password']);
$passwordRequest->setLaravelSession($session);$platform->updatePassword($passwordRequest);
check(Hash::check('replacement-admin-password',$admin->fresh()->password),'Own password changes securely');
check(!str_contains(json_encode(AuditLog::whereIn('action',['admin.created','admin.password_changed'])->get()),'replacement-admin-password'),'Audit logs exclude administrator passwords');
$request=Request::create('https://ats.example.test/superadmin/tenants/'.$alpha->id,'PUT',['status'=>'suspended','reason'=>'Test suspension']);$request->setLaravelSession($session);$app->instance('request',$request);
$platform->updateTenant($request,$alpha->fresh());
check($alpha->fresh()->status==='suspended'&&AuditLog::where('action','tenant.status_changed')->exists(),'Super admin status action audited');
$request->merge(['status'=>'active']);$platform->updateTenant($request,$alpha->fresh());
$supportRequest=middlewareRequest('/superadmin/tenants/'.$alpha->id.'/login-as',$session);
$platform->loginAsClient($supportRequest,$alpha->fresh());
check((int)$session->get('support_access.tenant_id')===(int)$alpha->id,'Support session is bound to selected client');
$supportResponse=$middleware->handle(middlewareRequest('/admin/dashboard?workspace=alpha',$session),function()use($alpha){check(Auth::guard('web')->user()->email===$alpha->owner_email,'Support logs in as correct client owner');return response('Support dashboard');});
check($supportResponse->getStatusCode()===200,'Super admin support reaches client dashboard');
$supportPlan = Subscription::where('tenant_id', $alpha->id)->firstOrFail();
$supportPlanExpiry = $supportPlan->expires_at;
$supportPlan->update(['expires_at' => now()->subSecond()]);
$supportResponse = $middleware->handle(middlewareRequest('/admin/dashboard?workspace=alpha', $session), $blocked);
check($supportResponse->isRedirect() && parse_url($supportResponse->headers->get('Location'), PHP_URL_PATH) === '/account/subscription',
    'Expired support sessions go straight to subscription');
$supportAjax = middlewareRequest('/admin/job-applications/1?workspace=alpha', $session);
$supportAjax->headers->set('X-Requested-With', 'XMLHttpRequest');
$supportResponse = $middleware->handle($supportAjax, $blocked);
check($supportResponse->getStatusCode() === 403 && $supportResponse->getData(true)['code'] === 'plan_expired',
    'Expired support sessions cannot open profiles behind the lock screen');
$supportPlan->update(['expires_at' => $supportPlanExpiry]);
$platform->exitClient($supportRequest);
check(!$session->has('support_access')&&!$session->has(Auth::guard('web')->getName()),'Exiting clears client authentication');
check(Auth::guard('platform')->check(),'Exit preserves super admin authentication');
$platform->loginAsClient($supportRequest,$alpha->fresh());
$crossResponse=$middleware->handle(middlewareRequest('/admin/dashboard?workspace=beta',$session),fn()=>throw new RuntimeException('Cross-workspace support access accepted'));
check($crossResponse->isRedirect()&&!$session->has('support_access'),'Changing support workspace revokes access');
$platform->loginAsClient($supportRequest,$alpha->fresh());
$session->put('support_access.expires_at',now()->subSecond()->timestamp);
$expiredSupport=$middleware->handle(middlewareRequest('/admin/dashboard?workspace=alpha',$session),fn()=>throw new RuntimeException('Expired support access accepted'));
check($expiredSupport->isRedirect()&&!$session->has('support_access'),'Expired support access revoked');
check(AuditLog::where('action','support.access_started')->exists()&&AuditLog::where('action','support.access_ended')->exists(),'Support entry and exit audited');
$request->merge(['reason'=>'Independently confirmed owner']);$platform->verifyOwner($request,$alpha->fresh());
$context->activate($alpha);check(App\User::find(1)->hasVerifiedEmail(),'Super admin can approve owner email in correct tenant');
Auth::guard('web')->login(App\User::find(1));
check(App\User::find(1)->cans('manage_settings'),'Seeded owner has settings permission');
$request=middlewareRequest('/account/subscription?workspace=alpha',$session);$request->setUserResolver(fn()=>Auth::guard('web')->user());
$account=new App\Http\Controllers\Saas\AccountController;
$staffingRate = Plan::create(['name'=>'Staffing Agencies Standard - Monthly','slug'=>'account-staffing-agencies-standard-monthly','max_users'=>3,'price'=>250,'currency'=>'CAD']);
$renewalView = $account->subscription();
$clientPlan = $renewalView->getData()['subscription'];
$originalStatus = $clientPlan->status;
$clientPlan->status = 'expired';
$renewalHtml = view('saas.subscription-content', $renewalView->getData())->render();
$session->put('saas_tenant_id', $alpha->id);
$previousBilling = config('helcim');
config(['helcim.api_token'=>'test', 'helcim.auto_renewal'=>true]);
$denied = $middleware->handle(middlewareRequest('/account/subscription?workspace=alpha', $session), fn () => response('Forbidden', 403));
check($denied->getStatusCode() === 403, 'Dashboard recovery preserves access denials');
// Render the full sidebar: a malformed Blade directive can produce valid PHP
// while leaving the unread count uninitialized at runtime.
$originalRoutes = $app['router']->getRoutes();
$sidebarRoutes = clone $originalRoutes;
$app['router']->setRoutes($sidebarRoutes);
try {
    $source = '';
    foreach (['sections/left-sidebar','layouts/app','sections/sticky-notes-sidebar','sections/right-sidebar','admin/partials/candidate-communications'] as $partial) {
        $source .= file_get_contents($root.'/resources/views/'.$partial.'.blade.php');
    }
    preg_match_all("/route\\('([^']+)'/", str_replace(chr(34), chr(39), $source), $matches);
    foreach (array_unique($matches[1]) as $name) {
        if (!$sidebarRoutes->getByName($name)) {
            $app['router']->get('/test-sidebar/'.$name, fn () => null)->name($name);
        }
    }
    $sidebarRoutes->refreshNameLookups();
    $context->activate($alpha);
    $viewer = Auth::guard('web')->user();
    $viewer->setRelation('unreadNotifications', collect());
    $dashboardData = ['user'=>$viewer, 'stickyNotes'=>collect(), 'companySetting'=>(object)['favicon_url'=>''], 'pageTitle'=>'Subscription'];
    $fullPage = view('saas.subscription', $renewalView->getData() + $dashboardData)->render();
    check(str_contains($fullPage, 'id="ra-sidebar"') && str_contains($fullPage, 'class="ra-topbar"')
        && str_contains($fullPage, 'id="subscription-pay"'), 'Subscription renders with the regular dashboard navigation and checkout');
    $app->instance(App\Saas\QuotaService::class, new class extends App\Saas\QuotaService {
        public function usage(): array { throw new RuntimeException('Unavailable metrics'); }
    });
    try {
        $activePage = $account->subscription()->with($dashboardData)->render();
        check(str_contains($activePage, 'id="ra-sidebar"') && str_contains($activePage, 'class="ra-topbar"')
            && str_contains($activePage, 'id="subscription-pay"') && !str_contains($activePage, 'id="usage-title"'),
            'Missing metrics preserve the dashboard layout and the payment form');
    } finally {
        $app->forgetInstance(App\Saas\QuotaService::class);
        $context->reset();
    }
    $sidebar = view('sections.left-sidebar', ['user'=>Auth::guard('web')->user()])->render();
    check(str_contains($sidebar, 'id="ra-sidebar"') && str_contains($sidebar, 'id="internal-messages-sidebar-count"')
        && !str_contains($sidebar, '@php') && !str_contains($sidebar, '@if('), 'Dashboard sidebar renders without raw Blade or missing unread count');
} finally {
    $app['router']->setRoutes($originalRoutes);
}
foreach (['admin/dashboard/index','layouts/app','sections/left-sidebar','sections/todo_items_list_dashboard'] as $template) {
    $compiled = $app['blade.compiler']->compileString(file_get_contents($root.'/resources/views/'.$template.'.blade.php'));
    token_get_all($compiled, TOKEN_PARSE);
}
$ownerSubscription = $alpha->fresh()->subscription;
$originalExpiry = $ownerSubscription->expires_at;
$ownerSubscription->update(['expires_at'=>now()->subMinute()]);
$expiredDashboard = $middleware->handle(middlewareRequest('/admin/dashboard?workspace=alpha',$session), $blocked);
check($expiredDashboard->isRedirect(route('saas.subscription',['workspace'=>'alpha'])), 'Verified owner is routed to their expired workspace billing page');
$billingPage = $middleware->handle(middlewareRequest(parse_url($expiredDashboard->getTargetUrl(), PHP_URL_PATH).'?'.parse_url($expiredDashboard->getTargetUrl(), PHP_URL_QUERY),$session), function () use ($account) {
    return response(view('saas.subscription-content', $account->subscription()->getData())->render());
});
check($billingPage->isOk() && str_contains($billingPage->getContent(), 'Your plan has expired.'), 'Verified owner can open renewal after redirect');
$ownerSubscription->update(['expires_at'=>$originalExpiry]);
$activeDashboard = $middleware->handle(middlewareRequest('/admin/dashboard?workspace=alpha',$session), function () {
    // An older tenant without optional tracking, marketing, trash or task columns.
    $schema = DB::connection()->getSchemaBuilder();
    $schema->table('jobs', fn (Blueprint $t) => $t->string('status')->default('open'));
    $schema->table('job_applications', fn (Blueprint $t) => $t->integer('status_id')->nullable());
    $schema->create('application_status', function (Blueprint $t) { $t->increments('id'); $t->string('status'); });
    $schema->create('interview_schedules', function (Blueprint $t) { $t->increments('id'); $t->dateTime('schedule_date'); });
    $dashboard = new class extends App\Http\Controllers\Admin\AdminDashboardController {
        public function __construct()
        {
            $this->user = Auth::guard('web')->user();
            $this->global = DB::table('company_settings')->first();
        }
    };
    $view = $dashboard->index();
    check($view->name() === 'admin.dashboard.index' && $view->getData()['onlineTeamMemberIds']->contains(1)
        && $view->getData()['todoItemsView'] === '', 'Dashboard loads in an older workspace after subscription validation');
    return response('Active dashboard');
});
check($activeDashboard->getContent() === 'Active dashboard', 'Active owner can open the dashboard after renewal');
$context->activate($alpha);
Auth::guard('web')->login(App\User::find(1));
$checkoutHtml = view('saas.subscription-content', $renewalView->getData())->render();
config(['helcim'=>$previousBilling]);
check(!str_contains($checkoutHtml, 'Subscription checkout') && !str_contains($checkoutHtml, 'Total user seats')
    && !str_contains($checkoutHtml, 'Automatically renew using this card')
    && str_contains($checkoutHtml, 'type="hidden" id="seat-count"')
    && str_contains($checkoutHtml, 'id="subscription-pay"') && str_contains($checkoutHtml, 'Total due today'),
    'Card checkout displays the total and payment button without seat or auto-renew controls');
$clientPlan->status = $originalStatus;
check(str_contains($renewalHtml, 'Your plan has expired.') && str_contains($renewalHtml, 'id="subscription-request"')
    && str_contains($renewalHtml, 'Workspace usage')
    && str_contains(file_get_contents($root.'/resources/views/saas/subscription.blade.php'), "@extends('layouts.app')"),
    'Expired clients see the regular dashboard subscription page with renewal controls');
$request->merge(['plan_id'=>$staffingRate->id,'seat_count'=>3,'reason'=>'Please renew our subscription']);
$sentResponse=$account->requestPlan($request);
check(App\Saas\AuditLog::where('tenant_id',$alpha->id)->where('action','subscription.change_requested')->where('reason','Please renew our subscription')->exists(),'Client request persists in platform database');
check(str_contains($sentResponse->getTargetUrl(),'/account/subscription'),'Client request returns to subscription page');
check(str_contains(view('saas.subscription-content',$account->subscription()->getData())->render(),'Please renew our subscription'),'Client sees submitted request history');
check(str_contains(view('saas.subscription-content', $account->subscription()->getData())->render(),'Request a renewal or plan change'),'Client billing page renders with renewal form');
check($app['router']->getRoutes()->getByName('saas.microsoft.index') === null, 'Client Outlook settings page is removed');
$request->merge(['imap_host'=>'imap.client.example.test','imap_port'=>993]);
Auth::guard('platform')->logout();
try { $platform->saveClientImap($request,$alpha); throw new RuntimeException('Client was allowed to change IMAP settings'); }
catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { check($e->getStatusCode()===403,'Client cannot update IMAP settings'); }
Auth::guard('platform')->login($admin);
$platform->saveClientImap($request,$alpha);
check($context->current()?->id===$alpha->id,'IMAP update restores the previous workspace context');
check(App\Saas\AuditLog::where('tenant_id',$alpha->id)->where('action','email.imap_updated')->exists(),'Super admin IMAP update is audited');
$context->activate($beta);check(config('services.candidate_email_imap.host')!=='imap.client.example.test','IMAP update does not affect another client');
$context->activate($alpha);check(config('services.candidate_email_imap.host')==='imap.client.example.test','Own IMAP setting loaded in own workspace');
$integration=new App\JobApiIntegration;$integration->token_hash=hash('sha256','ROTATED-KEY');$integration->save();
check(App\Saas\ApiKey::where('token_hash',hash('sha256','ROTATED-KEY'))->where('tenant_id',$alpha->id)->exists(),'Creating jobs key updates central lookup');
$integration=App\JobApiIntegration::first();$integration->token_hash=hash('sha256','NEW-KEY');$integration->save();
check(!App\Saas\ApiKey::where('token_hash',hash('sha256','ROTATED-KEY'))->exists(),'Rotation revokes previous central key');
$integration->delete();check(!App\Saas\ApiKey::where('token_hash',hash('sha256','NEW-KEY'))->exists(),'Deletion revokes central key');
$context->reset();
PlatformSetting::create(['key'=>'signup_enabled','value'=>'1']);
$request=middlewareRequest('/register?workspace_category=staffing-agencies',$session);$signup=new App\Http\Controllers\Saas\SignupController;
$form=$signup->form($request);
check($form->getData()['workspaceCategory']==='staffing-agencies'&&str_contains($form->render(),'Start your free trial'),'Signup renders with the team type selected in pricing');
check($signup->pricing()->name()==='saas.pricing','Pricing renders the current public pricing page');
$context->activate($beta);check(config('services.candidate_email_imap.host')===null,'Other client cannot inherit IMAP host');$context->reset();
Illuminate\Support\Facades\Notification::fake();
$signupRequest=Request::create('https://ats.example.test/register','POST',array_replace($data,['company_name'=>'Client Gamma','email'=>'gamma@example.test','password_confirmation'=>$data['password'],'privacy_policy'=>'1','workspace_category'=>'corporate-hr','package_tier'=>'standard']));
$signupRequest->setLaravelSession($session);$app->instance('request',$signupRequest);$app['url']->setRequest($signupRequest);
$response=$middleware->handle($signupRequest,fn($request)=>$signup->store($request));
check($response->isRedirect()&&str_contains($response->headers->get('Location'),'/email/verify?workspace='),'Signup requires email verification before the dashboard');
$gamma=Tenant::where('owner_email','gamma@example.test')->firstOrFail();
check($gamma->workspace_category==='corporate-hr'&&$gamma->package_tier===Tenant::DEFAULT_PACKAGE&&$gamma->subscription->plan_id===null,'Signup saves team type and applies Professional even if a different tier is submitted, while keeping the standalone trial');
check($session->get('saas_tenant_id')===$gamma->id&&$context->current()===null,'Signup persists correct workspace and resets global context');
check(str_starts_with($gamma->slug,'client-gamma-'),'Registration generates workspace automatically');
$session->put('saas_tenant_id', $alpha->id);
$session->regenerateToken();
$loginToken=$session->token();
$previousLoginSessionId=$session->getId();
$loginRequest=Request::create('https://ats.example.test/login','POST',['email'=>'GAMMA@example.test','password'=>$data['password']]);
$loginRequest->setLaravelSession($session);$app->instance('request',$loginRequest);
$response=$middleware->handle($loginRequest,function($request)use($gamma,$loginToken,$previousLoginSessionId){
    check($request->session()->token()===$loginToken,'Changing workspace preserves CSRF token until validation');
    check($request->session()->getId()!==$previousLoginSessionId,'Changing workspace still rotates session identifier');
    check(app(TenantContext::class)->current()->id===$gamma->id,'Email selects the owner workspace from the public sign-in page');
    check(Auth::guard('web')->attempt(['email'=>$request->input('email'),'password'=>$request->input('password')]),'Owner can authenticate with email and password');
    return response('Signed in');
});
check($response->isOk(),'Email-only workspace login succeeds');
touch($temp.'/unavailable-login.sqlite');
$unavailableLoginWorkspace=Tenant::create([
    'uuid'=>(string) Illuminate\Support\Str::uuid(),
    'slug'=>'unavailable-login',
    'name'=>'Unavailable login workspace',
    'owner_email'=>'unavailable@example.test',
    'database_name'=>$temp.'/unavailable-login.sqlite',
    'database_driver'=>'sqlite',
    'status'=>'active',
]);
$teamLogin=Request::create('https://ats.example.test/login','POST',['email'=>'second@example.test','password'=>'password']);
$teamLogin->setLaravelSession($session);$app->instance('request',$teamLogin);
$response=$middleware->handle($teamLogin,function($request)use($alpha){
    check(app(TenantContext::class)->current()->id===$alpha->id,'Public sign-in discovers a team member workspace');
    check(Auth::guard('web')->attempt($request->only('email','password')),'Team member can authenticate using the public login');
    return response('Signed in');
});
check($response->isOk(),'Team member public login succeeds when another workspace database is unavailable');
$unavailableLoginWorkspace->delete();
$sharedLogin=Request::create('https://ats.example.test/login','POST',['email'=>'same@example.test','password'=>'old-password']);
$sharedLogin->setLaravelSession($session);$app->instance('request',$sharedLogin);
$response=$middleware->handle($sharedLogin,function($request)use($main){
    check(app(TenantContext::class)->current()->id===$main->id,'Password identifies the workspace when email addresses overlap');
    check(Auth::guard('web')->attempt($request->only('email','password')),'The normal guard still authenticates the selected workspace account');
    return response('Signed in');
});
check($response->isOk(),'Public login succeeds when exactly one workspace password matches');
$ambiguousLogin=Request::create('https://ats.example.test/login','POST',['email'=>'same@example.test','password'=>$data['password']]);
$ambiguousLogin->setLaravelSession($session);$app->instance('request',$ambiguousLogin);
$response=$middleware->handle($ambiguousLogin,fn()=>throw new RuntimeException('Ambiguous login selected a workspace'));
check($response->isRedirect(),'Public login does not choose between identical credentials');
foreach(['missing-workspace','INVALID WORKSPACE'] as $badWorkspace){
    $badLogin=Request::create('https://ats.example.test/login','POST',['email'=>'unknown@example.test','password'=>'wrong-password','workspace'=>$badWorkspace]);
    $badLogin->setLaravelSession($session);$app->instance('request',$badLogin);$app['url']->setRequest($badLogin);
    $failedResponse=$middleware->handle($badLogin,fn()=>throw new RuntimeException('Invalid workspace reached login controller'));
    check($failedResponse->isRedirect()&&str_ends_with($failedResponse->headers->get('Location'),'/login'),'Invalid login workspace returns to login instead of 404');
    check($session->get('errors')->first('email')==='The email address or password is incorrect.','Failed login has readable credential message');
    check(!array_key_exists('password',$session->get('_old_input',[])),'Failed login never flashes password');
}
$duplicateRequest=Request::create('https://ats.example.test/register','POST',array_replace($data,['email'=>'gamma@example.test','password_confirmation'=>$data['password'],'privacy_policy'=>'1','workspace_category'=>'corporate-hr']));
$duplicateRequest->setLaravelSession($session);
try{$signup->store($duplicateRequest);throw new RuntimeException('Duplicate owner accepted');}catch(Illuminate\Validation\ValidationException $e){check(isset($e->errors()['email']),'Duplicate owner email rejected');}
check(!str_contains($signup->form(middlewareRequest('/register',$session))->render(),'name="slug"'),'Registration has no workspace input');
$context->activate($gamma);
check(Illuminate\Support\Facades\Notification::sent(App\User::find(1),Illuminate\Auth\Notifications\VerifyEmail::class)->count()===1,'Signup sends verification notification');
// The invalid login scenarios above cleared the browser session.
$session->put('saas_tenant_id', $gamma->id);
Auth::guard('web')->login(App\User::findOrFail(1));
require __DIR__.'/saas-email-verification-checks.php';
$app['router']->aliasMiddleware('auth',Illuminate\Auth\Middleware\Authenticate::class);
$deleteRequest=Request::create('https://ats.example.test/superadmin/tenants/'.$beta->id,'DELETE');
$deleteRequest->setLaravelSession($session);
$betaDatabase=$beta->database_name;
$platform->deleteTenant($deleteRequest,$beta);
check(!Tenant::find($beta->id)&&!Subscription::where('tenant_id',$beta->id)->exists(),'Deletion removes client and subscription');
check(is_file($betaDatabase),'Deletion retains tenant database for recovery');
check(AuditLog::where('action','tenant.deleted')->exists(),'Deletion audited');
try{$platform->deleteTenant($deleteRequest,Tenant::where('slug','main')->firstOrFail());throw new RuntimeException('Main workspace deletion accepted');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===403,'Main workspace cannot be deleted');}
Auth::guard('platform')->logout();
$platformRequest=middlewareRequest('/superadmin',$session);
try{$app['router']->dispatch($platformRequest);throw new RuntimeException('Unauthenticated platform access accepted');}catch(Illuminate\Auth\AuthenticationException $e){check(in_array('platform',$e->guards(),true),'Platform routes enforce separate authentication guard');}
config(['saas.enabled'=>false]);
try{$middleware->handle(middlewareRequest('/superadmin',$session),fn()=>null);throw new RuntimeException('Disabled feature accessible');}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){check($e->getStatusCode()===404,'Disabled SaaS hides platform routes');}
config(['saas.enabled'=>true]);
foreach(['signup','pricing','platform-login','platform-dashboard','platform-tenant','platform-plans','platform-settings','subscription','verify'] as $view){check(is_file($root.'/resources/views/saas/'.$view.'.blade.php'),'Required page exists: '.$view);}
foreach(glob($root.'/resources/views/saas/*.blade.php') as $view){$app['blade.compiler']->compileString(file_get_contents($view));check(true,'Blade compiles: '.basename($view));}
$app['blade.compiler']->compileString(file_get_contents($root.'/resources/views/admin/ai-settings/index.blade.php'));check(true,'AI settings model form compiles');
$app['blade.compiler']->compileString(file_get_contents($root.'/resources/views/admin/mail-setting/index.blade.php'));check(true,'SMTP provider form compiles');
$sharedKey=App\AiApiKey::on('saas_landlord')->create(['name'=>'Company default','provider'=>'deepseek','model'=>'company-model','api_key'=>'COMPANY-KEY','is_active'=>true]);
$context->activate($beta);
check(config('services.deepseek.key')==='COMPANY-KEY'&&config('services.deepseek.model')==='company-model','Company saved key supplies default key and model');
check(App\AiApiKey::count()===0,'Company key is never copied into client key table');
$context->activate($alpha);
check(config('services.deepseek.key')==='ALPHA-AI','Client override wins over company saved key');
$context->reset();$sharedKey->delete();
rejected(fn()=>$platform->saveTelephony(Request::create('/superadmin/settings/telephony','POST',['telnyx_api_key'=>'','telnyx_public_key'=>'PUBLIC-KEY'])),'Initial Telnyx provider setup requires an API key');
$platform->saveTelephony(Request::create('/superadmin/settings/telephony','POST',['telnyx_api_key'=>' PLATFORM-TELNYX-SECRET ','telnyx_public_key'=>'']));
check(PlatformSetting::valueFor('telnyx_api_key')!=='PLATFORM-TELNYX-SECRET','Platform Telnyx key encrypted at rest');
check(Illuminate\Support\Facades\Crypt::decryptString(PlatformSetting::valueFor('telnyx_api_key'))==='PLATFORM-TELNYX-SECRET','API key saves without the incoming SMS public key and trims pasted whitespace');
$platform->saveTelephony(Request::create('/superadmin/settings/telephony','POST',['telnyx_api_key'=>'','telnyx_public_key'=>'PUBLIC-KEY']));
$platform->saveTelephony(Request::create('/superadmin/settings/telephony','POST',['telnyx_api_key'=>'','telnyx_public_key'=>'']));
check(Illuminate\Support\Facades\Crypt::decryptString(PlatformSetting::valueFor('telnyx_api_key'))==='PLATFORM-TELNYX-SECRET'&&PlatformSetting::valueFor('telnyx_public_key')==='PUBLIC-KEY','Blank provider fields preserve both saved keys');
$platform->saveClientTelephony(Request::create('/superadmin/tenants/'.$alpha->id.'/telephony','POST',['sms_enabled'=>1,'calls_enabled'=>1,'sms_number'=>'+14165551234','voice_number'=>'+14165551234','connection_id'=>'alpha-connection']),$alpha);
$context->activate($alpha);
check(App\Services\PlatformTelephony::settings()->telnyx_api_key==='PLATFORM-TELNYX-SECRET','Client communication uses server-side platform key');
check(App\Services\CandidateCallService::voiceSettings()['credential_id']==='alpha-connection','Client voice uses super admin assignment');
Illuminate\Support\Facades\Http::swap(new Illuminate\Http\Client\Factory());
Illuminate\Support\Facades\Http::preventStrayRequests();
Illuminate\Support\Facades\Http::fake(['api.telnyx.com/v2/messages'=>Illuminate\Support\Facades\Http::response(['data'=>['id'=>'test-sms-id']],202)]);
check((new App\Services\TelnyxSmsService)->send('+14165550100','Client SMS test')==='test-sms-id','Client SMS reaches the provider using centrally saved configuration');
Illuminate\Support\Facades\Http::assertSent(fn($request)=>$request->hasHeader('Authorization','Bearer PLATFORM-TELNYX-SECRET')&&$request['from']==='+14165551234');
$context->activate($gamma);
check(App\Services\PlatformTelephony::settings()->nexmo_status==='deactive'&&!App\Services\CandidateCallService::voiceSettings()['enabled'],'Unconfigured client cannot call or send SMS');
try { (new App\Services\TelnyxSmsService)->send('+14165559999','Test'); throw new RuntimeException('Disabled client sent SMS'); } catch (RuntimeException $e) { check(str_contains($e->getMessage(),'not enabled'),'Disabled client SMS blocked before contacting provider'); }
PlatformSetting::updateOrCreate(['key'=>'telephony.'.$gamma->id],['value'=>json_encode(['sms_enabled'=>1])]);
try { (new App\Services\TelnyxSmsService)->send('+14165559999','Test'); throw new RuntimeException('Unassigned client used another sender'); } catch (RuntimeException $e) { check(str_contains($e->getMessage(),'assign an SMS sender number'),'Missing client sender is identified separately from API key'); }
$context->activate($alpha);
$savedProviderKey=PlatformSetting::valueFor('telnyx_api_key');PlatformSetting::where('key','telnyx_api_key')->delete();
try { (new App\Services\TelnyxSmsService)->send('+14165559999','Test'); throw new RuntimeException('SMS accepted without a provider key'); } catch (RuntimeException $e) { check(str_contains($e->getMessage(),'save the Telnyx API key'),'Missing platform API key has an actionable SMS error'); }
try { (new App\Services\CandidateCallService)->session(); throw new RuntimeException('Calling accepted without a provider key'); } catch (RuntimeException $e) { check(str_contains($e->getMessage(),'save the Telnyx API key'),'Missing platform API key has an actionable calling error'); }
Illuminate\Support\Facades\Http::assertSentCount(1);
PlatformSetting::create(['key'=>'telnyx_api_key','value'=>$savedProviderKey]);
$context->reset();
rejected(fn()=>$platform->saveClientTelephony(Request::create('/superadmin/tenants/'.$gamma->id.'/telephony','POST',['sms_enabled'=>1,'calls_enabled'=>0,'sms_number'=>'+14165551234']),$gamma),'SMS numbers cannot be assigned to two clients');
require __DIR__.'/saas-app-install-checks.php';
Carbon\Carbon::setTestNow();
echo "SaaS integration checks passed: $checks\n";
