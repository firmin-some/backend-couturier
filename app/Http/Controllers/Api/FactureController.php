<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Facture;
use Illuminate\Http\Request;

class FactureController extends Controller
{
    public function show(Request $request, Facture $facture)
    {
        $this->autoriserAcces($request, $facture);

        return response()->json($facture->load('commande.client', 'commande.atelier'));
    }

    private function autoriserAcces(Request $request, Facture $facture): void
    {
        $user = $request->user();
        $commande = $facture->commande;
        $atelier = $commande->atelier;

        $estConcerne = $user->id === $commande->client_id
            || $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estConcerne && $user->role !== 'admin') {
            abort(403, 'Vous n’êtes pas autorisé à consulter cette facture.');
        }
    }
}
