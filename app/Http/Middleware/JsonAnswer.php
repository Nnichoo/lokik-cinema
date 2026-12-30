<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\{RedirectResponse,Request};
use Symfony\Component\HttpFoundation\Response;
/** Lets the API use the website's own actions: their "redirect with a message" becomes that message as JSON. */
class JsonAnswer {
    public function handle(Request $request, Closure $next): Response {
        $response=$next($request);
        return $response instanceof RedirectResponse?response()->json(['pesan'=>$response->getSession()?->get('success')??'Berhasil.']):$response;
    }
}
