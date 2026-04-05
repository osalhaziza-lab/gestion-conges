<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $role  — Le rôle requis (ex: 'admin', 'employe')
     *                          Passé via la route : middleware('check.role:admin')
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // ── Vérification 1 : L'utilisateur est-il connecté ? ──
        // (Normalement garanti par auth:api, mais on double-vérifie)
        if (!auth()->check()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Non authentifié. Veuillez vous connecter.',
            ], 401);
        }

        // ── Vérification 2 : L'utilisateur a-t-il le bon rôle ? ──
        $user = auth()->user();

        if ($user->role !== $role) {
            // L'utilisateur est connecté MAIS n'a pas les droits suffisants
            return response()->json([
                'status'  => 'error',
                'message' => "Accès refusé. Rôle '{$role}' requis.",
                'votre_role' => $user->role,
                // Info utile pour le debugging (à retirer en production)
            ], 403);
            // 403 = Forbidden (interdit — tu es identifié mais pas autorisé)
            // Différence avec 401 :
            //   401 = "Je ne sais pas qui tu es" (non authentifié)
            //   403 = "Je sais qui tu es, mais tu n'as pas le droit" (non autorisé)
        }

        // ── Tout est OK : on laisse passer la requête ──
        return $next($request);
        // $next($request) = "passe au prochain middleware ou au controller"
    }
}