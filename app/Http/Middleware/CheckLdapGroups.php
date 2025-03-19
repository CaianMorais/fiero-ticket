<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Adldap\Laravel\Facades\Adldap;

class CheckLdapGroups
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Adldap::search()->users()->where('samaccountname', Auth::user()->username)->first();
        $allowedGroups = [
            'CN=Coordenação Tecnologia da Informação,OU=Informatica,OU=CasaDaIndustria,DC=fiero,DC=org',
            'CN=Coordenação de gestão de Pessoas - Rh,OU=RH,OU=CasaDaIndustria,DC=fiero,DC=org',
        ];

        $groups = $user->getAttribute('memberOf');

        if (!$groups || !array_intersect($allowedGroups, (array) $groups)) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['username' => 'Acesso negado.']);
        }

        return $next($request);
    }
}
