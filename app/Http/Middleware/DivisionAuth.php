<?php
namespace App\Http\Middleware;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
class DivisionAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! User::exists()) return redirect()->route('setup');
        $user = User::find(session('user_id'));
        if (! $user) return redirect()->route('login');
        $request->attributes->set('divisionUser', $user);
        view()->share('currentUser', $user);
        return $next($request);
    }
}
