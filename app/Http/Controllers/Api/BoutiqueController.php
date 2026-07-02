<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AchatBoutique;
use App\Models\Atelier;
use App\Models\ProduitBoutique;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BoutiqueController extends Controller
{
    /**
     * Catalogue public des produits (tissus, accessoires, matériels) d'un atelier.
     */
    public function index(Request $request, Atelier $atelier)
    {
        $query = $atelier->produitsBoutique()->where('disponible', true);

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }

        return response()->json($query->orderBy('nom')->paginate(20));
    }

    public function show(ProduitBoutique $produit)
    {
        return response()->json($produit->load('atelier'));
    }

    /**
     * Ajout d'un produit par le styliste (ou un employé autorisé).
     */
    public function store(Request $request, Atelier $atelier)
    {
        $this->autoriserGestion($request, $atelier);

        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'required|in:tissu,accessoire,materiel',
            'prix' => 'required|numeric|min:0',
            'unite' => 'nullable|string|max:50',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $produit = $atelier->produitsBoutique()->create($validator->validated());

        return response()->json(['message' => 'Produit ajouté avec succès.', 'produit' => $produit], 201);
    }

    public function update(Request $request, ProduitBoutique $produit)
    {
        $this->autoriserGestion($request, $produit->atelier);

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'categorie' => 'sometimes|in:tissu,accessoire,materiel',
            'prix' => 'sometimes|numeric|min:0',
            'unite' => 'nullable|string|max:50',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|string',
            'disponible' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $produit->update($validator->validated());

        return response()->json(['message' => 'Produit mis à jour.', 'produit' => $produit]);
    }

    public function destroy(Request $request, ProduitBoutique $produit)
    {
        $this->autoriserGestion($request, $produit->atelier);

        $produit->delete();

        return response()->json(['message' => 'Produit supprimé.']);
    }

    /**
     * Le client achète un produit de la boutique (tissu, accessoire...),
     * éventuellement rattaché à une commande de confection.
     */
    public function acheter(Request $request, ProduitBoutique $produit)
    {
        $user = $request->user();

        if ($user->role !== 'client') {
            return response()->json(['message' => 'Seul un client peut effectuer un achat.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'quantite' => 'required|integer|min:1',
            'commande_id' => 'nullable|exists:commandes,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (! $produit->disponible) {
            return response()->json(['message' => 'Ce produit n\'est plus disponible.'], 422);
        }

        if ($produit->stock < $request->quantite) {
            return response()->json(['message' => 'Stock insuffisant pour cette quantité.'], 422);
        }

        $achat = DB::transaction(function () use ($produit, $request, $user) {
            $produit->decrement('stock', $request->quantite);

            return AchatBoutique::create([
                'client_id' => $user->id,
                'produit_id' => $produit->id,
                'commande_id' => $request->commande_id,
                'quantite' => $request->quantite,
                'prix_unitaire' => $produit->prix,
                'montant_total' => $produit->prix * $request->quantite,
                'statut' => 'valide',
            ]);
        });

        return response()->json([
            'message' => 'Achat effectué avec succès.',
            'achat' => $achat,
        ], 201);
    }

    /**
     * Historique des achats du client connecté.
     */
    public function mesAchats(Request $request)
    {
        $achats = $request->user()
            ->achatsBoutique()
            ->with('produit.atelier')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($achats);
    }

    private function autoriserGestion(Request $request, Atelier $atelier): void
    {
        $user = $request->user();
        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->where('actif', true)->exists()
            || $user->role === 'admin';

        if (! $estAutorise) {
            abort(403, "Vous n'êtes pas autorisé à gérer la boutique de cet atelier.");
        }
    }
}