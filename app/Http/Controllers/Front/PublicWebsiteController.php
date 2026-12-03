<?php

namespace App\Http\Controllers\Front;

use Illuminate\Routing\Controller;

class PublicWebsiteController extends Controller
{
    public function sitemap()
    {
        return response()->file(public_path('sitemap.xml'), ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function privacyPolicy()
    {
        return response()->file(resource_path('frontend/privacy-policy.html'), [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function index()
    {
        return $this->marketingPage('index');
    }

    public function whyChooseUs()
    {
        return $this->marketingPage('why-choose-us');
    }

    public function requestDemo()
    {
        return $this->marketingPage('request-demo');
    }

    private function marketingPage(string $page)
    {
        $html = file_get_contents(resource_path('frontend/'.$page.'.html'));
        if (config('saas.enabled')) {
            $html = str_replace('href="#contact">Let&#8217;s talk', 'href="/register">Create account', $html);
        }
        $html = str_replace('</head>', '<meta name="csrf-token" content="'.e(csrf_token()).'"></head>', $html);
        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
