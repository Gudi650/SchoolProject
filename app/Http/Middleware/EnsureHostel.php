<?php

namespace App\Http\Middleware;

use App\Services\AccountantContextService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureHostel
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->guest(route('showlogin'));
        }

        if (!in_array(Auth::user()->roles, ['warden', 'admin'], true)) {
            abort(403, 'This area is for hostel wardens and admins only.');
        }

        $this->accountantContext->syncSchoolSession(Auth::user());

        if (!$this->accountantContext->resolveSchoolId()) {
            return redirect()->route('showteacherregistration')
                ->with('info', 'Link your school profile to access the hostel panel.');
        }

        return $next($request);
    }
}
