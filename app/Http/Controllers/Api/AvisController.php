<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\Avis;
use App\Models\Commande;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AvisController extends Controller
{
    /**
     * Liste publique des avis d'un atelier.
     */
    public function index(Atelier $atelier)
    {
        return response()->json(
            $atelier->avis()->with('client')->orderByDesc('created_at')->paginate(20)
        );
    }

    /**
     * Le client évalue une commande terminée (livrée) auprès de l'atelier concerné.
     */
    public function store(Request $request, Commande $commande)
    {
        $user = $request->user();

        if ($user->id !== $commande->client_id) {
            return response()->json(['message' => 'Seul le client de cette commande peut la noter.'], 403);
        }

        if ($commande->statut !== 'livre') {
            return response()->json(['message' => 'Vous ne pouvez évaluer qu\'une commande déjà livrée.'], 422);
        }

        if ($commande->avis()->exists()) {
            return response()->json(['message' => 'Vous avez déjà évalué cette commande.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'note' => 'required|integer|min:1|max:5',
            'commentaire' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $avis = Avis::create([
            'atelier_id' => $commande->atelier_id,
            'client_id' => $user->id,
            'commande_id' => $commande->id,
            'note' => $request->note,
            'commentaire' => $request->commentaire,
        ]);

        return response()->json(['message' => 'Merci pour votre évaluation !', 'avis' => $avis], 201);
    }

    /**
     * Le client peut modifier son propre avis.
     */
    public function update(Request $request, Avis $avi)
    {
        if ($request->user()->id !== $avi->client_id) {
            return response()->json(['message' => "Vous ne pouvez modifier que votre propre avis."], 403);
        }

        $validator = Validator::make($request->all(), [
            'note' => 'sometimes|integer|min:1|max:5',
            'commentaire' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $avi->update($validator->validated());

        return response()->json(['message' => 'Avis mis à jour.', 'avis' => $avi]);
    }

    public function destroy(Request $request, Avis $avi)
    {
        $user = $request->user();

        if ($user->id !== $avi->client_id && $user->role !== 'admin') {
            return response()->json(['message' => "Vous n'êtes pas autorisé à supprimer cet avis."], 403);
        }

        $avi->delete();

        return response()->json(['message' => 'Avis supprimé.']);
    }
}