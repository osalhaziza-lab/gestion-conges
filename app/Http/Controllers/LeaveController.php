<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LeaveController extends Controller
{
    // ═══════════════════════════════════════════════════════
    //  GET /api/leave
    //  Retourne le solde de congés de l'employé connecté
    // ═══════════════════════════════════════════════════════
    public function index()
    {
        // auth()->user() retourne l'objet User de la personne connectée
        // Laravel le sait grâce au token JWT dans le header Authorization
        $user = auth()->user();

        return response()->json([
            'status'       => 'success',
            'employe'      => $user->name,
            'solde_conges' => $user->solde_conges,
            'message'      => "Vous avez {$user->solde_conges} jour(s) de congé disponible(s).",
        ]);
    }

    // ═══════════════════════════════════════════════════════
    //  POST /api/leave/request
    //  Soumet une demande de congé (dépense des jours)
    //
    //  Body attendu : { "jours": 3 }
    //
    //  Règles métier :
    //    1. jours doit être un entier >= 2 (minimum 2 jours par demande)
    //    2. solde_conges - jours >= 0 (pas de solde négatif)
    // ═══════════════════════════════════════════════════════
    public function request(Request $request)
    {
        // ── Étape 1 : Validation des données entrantes ──
        $validator = Validator::make($request->all(), [
            'jours' => 'required|integer|min:2',
            //          ↑         ↑       ↑
            //          obligatoire  entier  minimum 2 jours
            //
            // Si jours = 0, 1, ou -5 → erreur 422 automatique
            // Si jours = "abc"       → erreur 422 automatique
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Données invalides',
                'errors'  => $validator->errors(),
                // Ex: {"jours": ["Le champ jours doit être au minimum 2."]}
            ], 422);
        }

        // ── Étape 2 : Récupérer l'employé connecté ──
        $user = auth()->user();
        $joursdemandes = $request->jours;

        // ── Étape 3 : Vérifier la règle métier (solde suffisant) ──
        // Si l'employé a 5 jours et demande 8 jours → REFUS
        if ($user->solde_conges < $joursdemandes) {
            return response()->json([
                'status'          => 'error',
                'message'         => 'Solde de congés insuffisant',
                'solde_actuel'    => $user->solde_conges,
                'jours_demandes'  => $joursdemandes,
                'manque'          => $joursdemandes - $user->solde_conges,
            ], 422); // 422 = erreur métier (pas une erreur serveur)
        }

        // ── Étape 4 : Déduire les jours et sauvegarder ──
        $user->solde_conges -= $joursdemandes;
        // Ex: 10 - 3 = 7 → le nouveau solde sera 7

        $user->save(); // Sauvegarde en base de données

        // ── Étape 5 : Retourner la réponse de succès ──
        return response()->json([
            'status'            => 'success',
            'message'           => "Demande de {$joursdemandes} jour(s) approuvée.",
            'jours_deduits'     => $joursdemandes,
            'nouveau_solde'     => $user->solde_conges,
        ]);
    }
}
