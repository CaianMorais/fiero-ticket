<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Adldap\Laravel\Facades\Adldap;
use App\Models\User;


class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('home')->with('alert_error', 'Você já está logado.');
        }

        return view('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->only('username', 'password');

        if (!Adldap::auth()->attempt($credentials['username'], $credentials['password'])) {
            return back()->withErrors(['username' => 'Usuário ou senha inválidos.']);
        }

        // Busca usuário no AD
        $user = Adldap::search()->users()->where('samaccountname', $credentials['username'])->first();

        if (!$user) {
            return back()->withErrors(['username' => 'Usuário não encontrado no Active Directory.']);
        }

        // Verifica se o usuário pertence a um dos grupos permitidos
        $allowedGroups = [
            'CN=Coordenação Tecnologia da Informação,OU=Informatica,OU=CasaDaIndustria,DC=fiero,DC=org',
            'CN=Coordenação de gestão de Pessoas - Rh,OU=RH,OU=CasaDaIndustria,DC=fiero,DC=org',
        ];

        $groups = $user->getAttribute('memberOf');

        if (!$groups || !array_intersect($allowedGroups, (array) $groups)) {
            return back()->withErrors(['username' => 'Acesso negado. Você não pertence aos grupos autorizados.']);
        }

        // Registra o usuário no banco de dados local caso ainda não exista
        $localUser = User::firstOrCreate(
            ['username' => $credentials['username']],  // Critério de busca
            [
                'username' => $credentials['username'], // Garante que username seja salvo
                'name' => $user->getAttribute('cn')[0] ?? $credentials['username']
            ]
        );

        // Autentica o usuário no Laravel
        Auth::login($localUser);

        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect()->route('login');
    }
}
