<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class SecurityHeaders {
 public function handle(Request $request,Closure $next) {
  $response=$next($request);
  $response->headers->set('X-Content-Type-Options','nosniff');
  $response->headers->set('Referrer-Policy','strict-origin-when-cross-origin');
  $response->headers->set('X-Frame-Options','DENY');
  $response->headers->set('Permissions-Policy','camera=(), microphone=(), geolocation=()');
  if ($request->isSecure() && app()->environment('production')) $response->headers->set('Strict-Transport-Security','max-age=31536000');
  if ($request->is('api/*')) $response->headers->set('Cache-Control','no-store, private');
  // The Laravel-served static site has no inline scripts or styles.
  $response->headers->set('Content-Security-Policy',"default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'");
  return $response;
 }
}
