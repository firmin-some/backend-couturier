<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaiementController extends Controller
{
    public function index(Request $request, Commande $commande)
    {
        $this->autoriserAcces($request, $commande);

        return response()->json([
            'paiements' => $commande->paiements()->orderByDesc('date_paiement')->get(),
            'prix_total' => $commande->prix_total,
            'montant_paye' => $commande->montantPaye(),
            'solde_restant' => $commande->soldeRestant(),
        ]);
    }

    public function store(Request $request, Commande $commande)
    {
        $this->autoriserGestion($request, $commande);

        $validator = Validator::make($request->all(), [
            'montant' => 'required|numeric|min:0.01',
            'type' => 'required|in:acompte,solde',
            'mode_paiement' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($commande->statut === 'en_attente_devis' || $commande->statut === 'devis_propose') {
            return response()->json(['message' => 'Le devis doit d\'abord être validé avant tout paiement.'], 422);
        }

        if ($request->montant > $commande->soldeRestant()) {
            return response()->json(['message' => 'Le montant dépasse le solde restant dû sur cette commande.'], 422);
        }

        $paiement = $commande->paiements()->create([
            'montant' => $request->montant,
            'type' => $request->type,
            'mode_paiement' => $request->mode_paiement,
            'statut' => 'valide',
            'date_paiement' => now()->toDateString(),
        ]);

        $commande->client->notifications()->create([
            'titre' => 'Paiement enregistré',
            'message' => "Un paiement de {$request->montant} a été enregistré pour votre commande \"{$commande->modele}\". Reçu : {$paiement->reference_recu}.",
            'type' => 'paiement',
        ]);

        return response()->json([
            'message' => 'Paiement enregistré avec succès.',
            'paiement' => $paiement,
            'solde_restant' => $commande->fresh()->soldeRestant(),
        ], 201);
    }

    private function autoriserAcces(Request $request, Commande $commande): void
    {
        $user = $request->user();
        $atelier = $commande->atelier;

        $estConcerne = $user->id === $commande->client_id
            || $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estConcerne && $user->role !== 'admin') {
            abort(403, "Vous n'êtes pas autorisé à consulter ces paiements.");
        }
    }

    private function autoriserGestion(Request $request, Commande $commande): void
    {
        $user = $request->user();
        $atelier = $commande->atelier;

        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->where('actif', true)->exists()
            || $user->role === 'admin';

        if (! $estAutorise) {
            abort(403, "Vous n'êtes pas autorisé à enregistrer un paiement pour cette commande.");
        }
    }
}