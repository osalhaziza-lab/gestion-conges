<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{

    public function register(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
           
            'email'    => 'required|string|email|max:255|unique:users',
            

            'password' => 'required|string|min:6',
           
        ]);

        
        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Données invalides',
                'errors'  => $validator->errors()
                
            ], 422); 
        }

        
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        
        return response()->json([
            'status'  => 'success',
            'message' => 'Compte employé créé avec succès',
            'user'    => $user
        ], 201); 
    }

  
    public function login(Request $request)
    {
        
        $validator = Validator::make($request->all(), [
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }
        $token = auth('api')->attempt([
            'email'    => $request->email,
            'password' => $request->password,
        ]);

        if (!$token) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Email ou mot de passe incorrect',
            ], 401); 
        }

       
        $user = auth('api')->user(); 

        return response()->json([
            'status'     => 'success',
            'message'    => 'Connexion réussie',
            'token'      => $token,
            'token_type' => 'bearer',
            
            'user'       => [
                'id'            => $user->id,
                'name'          => $user->name,
                'email'         => $user->email,
                'role'          => $user->role,
                'solde_conges'  => $user->solde_conges,
            ]
        ]);
    }

    
    public function me()
    {
        
        $user = auth()->user();

        return response()->json([
            'status' => 'success',
            'user'   => [
                'id'           => $user->id,
                'name'         => $user->name,
                'email'        => $user->email,
                'role'         => $user->role,
                'solde_conges' => $user->solde_conges,
                'created_at'   => $user->created_at,
            ]
        ]);
    }

    
    public function logout()
    {
        
        auth()->logout();

        return response()->json([
            'status'  => 'success',
            'message' => 'Déconnexion réussie. Token invalidé.',
        ]);
    }
}