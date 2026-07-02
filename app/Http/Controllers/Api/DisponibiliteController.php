<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\Disponibilite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DisponibiliteController extends Controller
{
    /**
     * Liste des créneaux disponibles d'un atelier (public, pour que le client réserve).
     */
    public function index(Request $request, Atelier $atelier)
    {
        $query = $atelier->disponibilites()->where('date', '>=', now()->toDateString());

        if (! $request->boolean('avec_reserves')) {
            $query->where('est_reserve', false);
        }

        return response()->json($query->orderBy('date')->orderBy('heure_debut')->get());
    }

    /**
     * Le styliste (ou un employé de l'atelier) ajoute un créneau.
     */
    public function store(Request $request, Atelier $atelier)
    {
        $user = $request->user();
        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->where('actif', true)->exists();

        if (! $estAutorise) {
            return response()->json(['message' => "Vous n'êtes pas autorisé à gérer les disponibilités de cet atelier."], 403);
        }

        $validator = Validator::make($request->all(), [
            'employe_id' => 'nullable|exists:users,id',
            'date' => 'required|date|after_or_equal:today',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $disponibilite = $atelier->disponibilites()->create($validator->validated());

        return response()->json([
            'message' => 'Créneau ajouté avec succès.',
            'disponibilite' => $disponibilite,
        ], 201);
    }

    public function destroy(Request $request, Disponibilite $disponibilite)
    {
        $user = $request->user();
        $atelier = $disponibilite->atelier;
        $estAutorise = $user->id === $atelier->styliste_id || $user->role === 'admin';

        if (! $estAutorise) {
            return response()->json(['message' => "Vous n'êtes pas autorisé à supprimer ce créneau."], 403);
        }

        if ($disponibilite->est_reserve) {
            return response()->json(['message' => 'Impossible de supprimer un créneau déjà réservé.'], 422);
        }

        $disponibilite->delete();

        return response()->json(['message' => 'Créneau supprimé avec succès.']);
    }
}