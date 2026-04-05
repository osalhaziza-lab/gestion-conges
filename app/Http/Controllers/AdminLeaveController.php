<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminLeaveController extends Controller
{
    // ═══════════════════════════════════════════════════════
    //  POST /api/admin/leave/{user}/credit
    //  Crédite des jours de congé à un employé
    //
    //  {user} = l'ID de l'employé dans l'URL
    //  Body   : { "jours": 5 }
    //
    //  Exemple : POST /api/admin/leave/3/credit
    //            → Ajoute des jours à l'employé avec l'ID 3
    // ═══════════════════════════════════════════════════════
    public function credit(Request $request, User $user)
    //                                       ↑
    //  Laravel fait automatiquement User::find($id) grâce au
    //  "Route Model Binding" — si l'ID n'existe pas → 404 auto
    {
        // ── Étape 1 : Valider les données ──
        $validator = Validator::make($request->all(), [
            'jours' => 'required|integer|min:1',
            // Pour le crédit, minimum 1 jour
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Données invalides',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // ── Étape 2 : Créditer le solde ──
        $joursAjoutes = $request->jours;
        $soldeAvant = $user->solde_conges;

        $user->solde_conges += $joursAjoutes;
        // Ex: 5 + 10 = 15 → le nouvel solde sera 15

        $user->save();

        // ── Étape 3 : Retourner la réponse ──
        return response()->json([
            'status'         => 'success',
            'message'        => "{$joursAjoutes} jour(s) crédité(s) à {$user->name}.",
            'employe'        => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
            'solde_avant'    => $soldeAvant,
            'jours_credites' => $joursAjoutes,
            'nouveau_solde'  => $user->solde_conges,
        ]);
    }

    // ═══════════════════════════════════════════════════════
    //  POST /api/admin/leave/{user}/debit
    //  Retire des jours de congé d'un employé
    //
    //  Règle métier : solde ne peut pas passer sous 0
    // ═══════════════════════════════════════════════════════
    public function debit(Request $request, User $user)
    {
        // ── Étape 1 : Valider les données ──
        $validator = Validator::make($request->all(), [
            'jours' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Données invalides',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // ── Étape 2 : Vérifier la règle métier ──
        $joursARetirer = $request->jours;

        if ($user->solde_conges < $joursARetirer) {
            return response()->json([
                'status'         => 'error',
                'message'        => 'Solde insuffisant pour ce débit',
                'employe'        => $user->name,
                'solde_actuel'   => $user->solde_conges,
                'jours_debites'  => $joursARetirer,
                'manque'         => $joursARetirer - $user->solde_conges,
            ], 422);
        }

        // ── Étape 3 : Débiter le solde ──
        $soldeAvant = $user->solde_conges;
        $user->solde_conges -= $joursARetirer;
        $user->save();

        // ── Étape 4 : Retourner la réponse ──
        return response()->json([
            'status'         => 'success',
            'message'        => "{$joursARetirer} jour(s) débité(s) du compte de {$user->name}.",
            'employe'        => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
            'solde_avant'    => $soldeAvant,
            'jours_debites'  => $joursARetirer,
            'nouveau_solde'  => $user->solde_conges,
        ]);
    }
}