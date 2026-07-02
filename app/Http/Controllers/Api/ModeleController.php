<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\Modele;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ModeleController extends Controller
{
    /**
     * Catalogue public des modèles d'un atelier.
     */
    public function index(Request $request, Atelier $atelier)
    {
        $query = $atelier->modeles()->where('disponible', true);

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }

        return response()->json($query->orderBy('nom')->paginate(20));
    }

    public function show(Modele $modele)
    {
        return response()->json($modele->load('atelier'));
    }

    /**
     * Publication d'un modèle par le styliste (ou un employé autorisé).
     */
    public function store(Request $request, Atelier $atelier)
    {
        $this->autoriserGestion($request, $atelier);

        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'nullable|string|max:255',
            'prix_indicatif' => 'nullable|numeric|min:0',
            'image' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $modele = $atelier->modeles()->create($validator->validated());

        return response()->json(['message' => 'Modèle publié avec succès.', 'modele' => $modele], 201);
    }

    public function update(Request $request, Modele $modele)
    {
        $this->autoriserGestion($request, $modele->atelier);

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'nullable|string|max:255',
            'prix_indicatif' => 'nullable|numeric|min:0',
            'image' => 'nullable|string',
            'disponible' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $modele->update($validator->validated());

        return response()->json(['message' => 'Modèle mis à jour.', 'modele' => $modele]);
    }

    public function destroy(Request $request, Modele $modele)
    {
        $this->autoriserGestion($request, $modele->atelier);

        $modele->delete();

        return response()->json(['message' => 'Modèle supprimé.']);
    }

    private function autoriserGestion(Request $request, Atelier $atelier): void
    {
        $user = $request->user();
        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->where('actif', true)->exists()
            || $user->role === 'admin';

        if (! $estAutorise) {
            abort(403, "Vous n'êtes pas autorisé à gérer les modèles de cet atelier.");
        }
    }
}