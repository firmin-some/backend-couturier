<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CouturierProfil;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CouturierController extends Controller
{
    /**
     * Liste publique de tous les couturiers (visible par les clients pour choisir un styliste).
     */
    public function index(Request $request)
    {
        $couturiers = User::where('role', 'couturier')
            ->where('actif', true)
            ->with('couturierProfil')
            ->orderBy('nom')
            ->paginate(20);

        return response()->json($couturiers);
    }

    /**
     * Détail d'un couturier (profil, spécialité, bio).
     */
    public function show(User $couturier)
    {
        if ($couturier->role !== 'couturier') {
            return response()->json(['message' => 'Cet utilisateur n\'est pas un couturier.'], 404);
        }

        $couturier->load('couturierProfil');

        return response()->json($couturier);
    }

    /**
     * Création d'un compte couturier par un administrateur.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users,email',
            'telephone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8',
            'specialite' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'annees_experience' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $couturier = User::create([
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'email' => $request->email,
            'telephone' => $request->telephone,
            'password' => Hash::make($request->password),
            'role' => 'couturier',
        ]);

        $couturier->couturierProfil()->create([
            'specialite' => $request->specialite,
            'bio' => $request->bio,
            'annees_experience' => $request->annees_experience ?? 0,
        ]);

        return response()->json([
            'message' => 'Compte couturier créé avec succès.',
            'user' => $couturier->load('couturierProfil'),
        ], 201);
    }

    /**
     * Mise à jour du profil couturier (spécialité, bio, expérience).
     * Le couturier ne peut modifier que son propre profil ; l'admin peut modifier n'importe lequel.
     */
    public function updateProfil(Request $request, User $couturier)
    {
        $user = $request->user();

        if ($user->id !== $couturier->id && $user->role !== 'admin') {
            return response()->json(['message' => "Vous n'êtes pas autorisé à modifier ce profil."], 403);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'specialite' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'annees_experience' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $couturier->update($request->only(['nom', 'prenom', 'telephone']));

        $couturier->couturierProfil()->updateOrCreate(
            ['user_id' => $couturier->id],
            $request->only(['specialite', 'bio', 'annees_experience'])
        );

        return response()->json([
            'message' => 'Profil couturier mis à jour.',
            'user' => $couturier->load('couturierProfil'),
        ]);
    }
}