<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\DetailCommande;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DetailCommandeController extends Controller
{
    public function index(Request $request, Commande $commande)
    {
        $this->autoriserAcces($request, $commande);

        return response()->json($commande->detailCommandes()->with('modele')->get());
    }

    public function store(Request $request, Commande $commande)
    {
        $this->autoriserAcces($request, $commande);

        $validator = Validator::make($request->all(), [
            'modele_id' => 'required|exists:modeles,id',
            'quantite' => 'required|integer|min:1',
            'prix' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $detail = $commande->detailCommandes()->create($validator->validated());
        $this->recalculerTotal($commande);

        return response()->json(['message' => 'Ligne de commande ajoutée.', 'detail' => $detail], 201);
    }

    public function update(Request $request, DetailCommande $detailCommande)
    {
        $this->autoriserAcces($request, $detailCommande->commande);

        $validator = Validator::make($request->all(), [
            'quantite' => 'nullable|integer|min:1',
            'prix' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $detailCommande->update($validator->validated());
        $this->recalculerTotal($detailCommande->commande);

        return response()->json(['message' => 'Ligne de commande mise à jour.', 'detail' => $detailCommande]);
    }

    public function destroy(Request $request, DetailCommande $detailCommande)
    {
        $this->autoriserAcces($request, $detailCommande->commande);
        $commande = $detailCommande->commande;

        $detailCommande->delete();
        $this->recalculerTotal($commande);

        return response()->json(['message' => 'Ligne de commande supprimée.']);
    }

    private function autoriserAcces(Request $request, Commande $commande): void
    {
        $user = $request->user();
        $atelier = $commande->atelier;

        $estConcerne = $user->id === $commande->client_id
            || $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estConcerne && $user->role !== 'admin') {
            abort(403, 'Vous n’êtes pas autorisé à gérer ces détails de commande.');
        }
    }

    private function recalculerTotal(Commande $commande): void
    {
        $total = $commande->detailCommandes()->sum('prix');
        $commande->update(['prix_total' => $total]);
    }
}
