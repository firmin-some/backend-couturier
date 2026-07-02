<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Devis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DevisController extends Controller
{
    public function show(Request $request, Devis $devis)
    {
        $this->autoriserAcces($request, $devis->commande);

        return response()->json($devis->load('client', 'atelier', 'commande'));
    }

    public function store(Request $request, Commande $commande)
    {
        $this->autoriserGestion($request, $commande);

        $validator = Validator::make($request->all(), [
            'montant' => 'required|numeric|min:0',
            'delai' => 'nullable|integer|min:0',
            'statut' => 'required|in:en_attente,accepte,refuse',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $devis = $commande->devis()->updateOrCreate(
            ['commande_id' => $commande->id],
            array_merge($validator->validated(), [
                'client_id' => $commande->client_id,
                'atelier_id' => $commande->atelier_id,
                'date' => now()->toDateString(),
            ])
        );

        return response()->json(['message' => 'Devis enregistré.', 'devis' => $devis]);
    }

    private function autoriserAcces(Request $request, Commande $commande): void
    {
        $user = $request->user();
        $atelier = $commande->atelier;

        $estConcerne = $user->id === $commande->client_id
            || $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estConcerne && $user->role !== 'admin') {
            abort(403, 'Vous n’êtes pas autorisé à consulter ce devis.');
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
            abort(403, 'Vous n’êtes pas autorisé à gérer ce devis.');
        }
    }
}
