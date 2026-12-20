<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoNotice
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('demo.enabled')) {
            return $next($request);
        }

        $response = $next($request);
        $response->headers->set('X-EcoCycle-Demo', 'local-sqlite');

        $content = $response->getContent();
        $contentType = (string) $response->headers->get('Content-Type');
        $isHtml = str_contains($contentType, 'text/html')
            || ($contentType === '' && is_string($content) && preg_match('/^\s*<!doctype html/i', $content) === 1);

        if ($isHtml) {
            $notice = '<div role="note" style="padding:9px 16px;background:#e5eda7;color:#193c2a;text-align:center;font:600 12px/1.5 sans-serif;border-bottom:1px solid #b7c675">LOCAL DEMO · All payments and receipts are simulated. No Stripe charges or external emails.</div>';
            $content = preg_replace('/(<body\b[^>]*>)/i', '$1'.$notice, $content, 1);
            $response->setContent($content);
        }

        return $response;
    }
}
