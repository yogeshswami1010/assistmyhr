<?php

use App\CandidateSigningDocument;
use App\Saas\ZohoSignSender;
use App\Services\ZohoSign;
use App\Services\ZohoSignCredits;
use App\Services\ZohoSignException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

(function () use ($root, $temp, $context, $alpha, $beta, $platform, $session) {
    foreach (['2026_11_11_000002_create_saas_zoho_sign_requests', '2026_12_14_000001_create_zoho_sign_credit_tables',
        '2026_12_28_000002_add_workspace_zoho_sign_senders'] as $migration) {
        (require $root.'/database/migrations/'.$migration.'.php')->up();
    }
    $db = DB::connection('saas_landlord');
    $db->table('saas_zoho_sign_requests')->insert(['tenant_id'=>$alpha->id, 'request_id'=>'777']);
    config(['zoho-sign'=>['domain'=>'com', 'client_id'=>'test', 'client_secret'=>'secret',
        'refresh_token'=>'legacy', 'testing'=>false]]);
    Http::swap(new Illuminate\Http\Client\Factory());
    Http::preventStrayRequests();
    $seq = 1000;
    $sent = [];
    Http::fake(function ($request) use (&$seq, &$sent) {
        $path = parse_url($request->url(), PHP_URL_PATH);
        if ($path === '/oauth/v2/token') {
            if ($request['refresh_token'] === 'revoked') {
                return Http::response(['error'=>'invalid_grant'], 400);
            }
            return Http::response(['access_token'=>'access-'.$request['refresh_token']]);
        }
        $auth = $request->header('Authorization')[0];
        if ($path === '/oauth/user/info') {
            $a = str_contains($auth, 'token-alpha');
            return Http::response(['Email'=>($a ? 'a' : 'b').'@example.test', 'ZUID'=>$a ? '42' : '87']);
        }
        if ($path === '/api/v1/requests' && $request->method()==='POST') {
            $sent[] = [$auth, $request->body()];
            return Http::response(['code'=>0,'requests'=>['request_id'=>(string) ++$seq]]);
        }
        if (str_ends_with($path, '/embedsendtoken')) {
            return Http::response(['code'=>0,'send_url'=>'https://sign.zoho.com/embedsend?token=test']);
        }
        if (str_ends_with($path, '/pdf')) {
            check($auth === 'Zoho-oauthtoken access-token-alpha-new', 'Existing PDF uses the renewed token of its original sender');
            return Http::response('%PDF-test');
        }
        if ($path === '/api/v1/requests/777') {
            check($auth === 'Zoho-oauthtoken access-legacy', 'Old envelope stays with original platform sender');
        }
        return Http::response(['code'=>0, 'requests'=>['request_status'=>'inprogress']]);
    });
    $service = app(ZohoSign::class);
    $credits = app(ZohoSignCredits::class);
    $pdf = $temp.'/test-envelope.pdf';
    file_put_contents($pdf, '%PDF-1.4');
    $connect = function ($tenant, $email, $token) use ($platform, $service, $session) {
        $req = Request::create('/superadmin/tenants/'.$tenant->id.'/signing-sender','POST', [
            'zoho_sender_email'=>$email, 'zoho_refresh_token'=>$token,
        ]);
        $req->setLaravelSession($session);
        return $platform->updateSigningSender($req, $tenant, $service);
    };
    foreach ([[$alpha,'a'],[$beta,'b']] as [$tenant,$letter]) {
        $credits->configure($tenant->id, 2, 1);
        $connect($tenant, $letter.'@example.test', 'token-'.$tenant->slug);
        $sender = ZohoSignSender::forTenant($tenant->id);
        check($sender && $sender->email === $letter.'@example.test', 'Verified workspace sender');
        check(!str_contains($sender->getRawOriginal('credentials'), 'token-') && !isset($sender->toArray()['credentials']), 'Encrypted and hidden Zoho secrets');
        $context->activate($tenant);
        try {
            $id = $service->createRecipientDraft('Test', 'test@example.test', $pdf, 'contract.pdf');
            [$auth, $body] = end($sent);
            check($auth === 'Zoho-oauthtoken access-token-'.$tenant->slug && str_contains($body, $tenant->name.' - contract.pdf'), 'Draft uses workspace identity and company title');
            $document = new CandidateSigningDocument(['zoho_sign_request_id'=>$id]);
            $service->editorUrl($document);
            check($credits->summary($tenant->id)['reserved'] === 1, 'Opening editor reserves one allocated envelope');
            $service->status($document);
            $service->status($document);
            check($credits->summary($tenant->id)['used'] === 1, 'Repeated sync consumes exactly one envelope');
            try {
                $credits->reserve('999'.$id);
                throw new RuntimeException('Exceeded allocated credits');
            } catch (ZohoSignException $e) {
                check(str_contains($e->getMessage(), 'no signing envelopes'), 'Super Admin limits still enforced');
            }
            if ($tenant->is($alpha)) {
                $service->status(new CandidateSigningDocument(['zoho_sign_request_id'=>'777']));
            }
        } finally {
            $context->reset();
        }
    }
    $connect($alpha, 'a@example.test', 'token-beta');
    check(ZohoSignSender::forTenant($alpha->id)->credentials['refresh_token'] === 'token-alpha', 'Wrong Zoho identity cannot replace sender');
    $connect($alpha, 'a@example.test', 'token-alpha-new');
    $context->activate($alpha);
    try {
        $service->signedPdf(new CandidateSigningDocument(['zoho_sign_request_id'=>'1001']));
        try {
            $service->signedPdf(new CandidateSigningDocument(['zoho_sign_request_id'=>'1002']));
            throw new RuntimeException('Cross-workspace PDF access accepted');
        } catch (ZohoSignException $e) {
            check(str_contains($e->getMessage(), 'does not belong'), 'Cannot use another workspace’s sender');
        }
        $sender = ZohoSignSender::forTenant($alpha->id);
        $original = $sender->credentials;
        $sender->update(['credentials'=>array_replace($original, ['refresh_token'=>'revoked'])]);
        try {
            $service->createRecipientDraft('Test', 'test@example.test', $pdf, 'contract.pdf');
            throw new RuntimeException('Fell back to shared token');
        } catch (ZohoSignException $e) {
            check(count($sent) === 2 && str_contains($e->getMessage(),'verify the sender'), 'Failed client authorization never falls back to shared sender');
        } finally {
            $sender->update(['credentials'=>$original]);
        }
    } finally {
        $context->reset();
    }
    $session->forget(['errors', 'client_tab', 'status']);
})();
