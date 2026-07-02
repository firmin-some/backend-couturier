<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\Commande;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommandeController extends Controller
{
    /**
     * Liste des commandes.
     * - Client : les siennes.
     * - Styliste/employé : celles de son atelier.
     * - Admin : toutes.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Commande::with(['client', 'atelier', 'employe']);

        if ($user->role === 'client') {
            $query->where('client_id', $user->id);
        } elseif (in_array($user->role, ['styliste', 'employe'], true)) {
            $query->whereHas('atelier', function ($q) use ($user) {
                $q->where('styliste_id', $user->id)
                  ->orWhereHas('employes', fn ($eq) => $eq->where('user_id', $user->id));
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        return response()->json($query->orderByDesc('date_commande')->paginate(20));
    }

    public function show(Request $request, Commande $commande)
    {
        $this->autoriserAcces($request, $commande);

        return response()->json($commande->load([
            'client',
            'atelier',
            'employe',
            'tissu',
            'detailCommandes.modele',
            'devis',
            'facture',
            'mensurations',
            'paiements',
        ]));
    }

    /**
     * Le client crée une commande : choix d'un modèle existant OU proposition de son propre modèle,
     * et choix d'utiliser son propre tissu OU celui de l'atelier.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'client') {
            return response()->json(['message' => 'Seul un client peut passer une commande.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'atelier_id' => 'required|exists:ateliers,id',
            'modele_id' => 'nullable|integer|exists:modeles,id',
            'modele' => 'required|string|max:255',
            'modele_propose_client' => 'boolean',
            'tissu_id' => 'nullable|exists:tissus,id',
            'tissu' => 'nullable|string|max:255',
            'tissu_fourni_client' => 'boolean',
            'description' => 'nullable|string',
            'date_livraison_prevue' => 'nullable|date|after_or_equal:today',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $atelier = Atelier::findOrFail($request->atelier_id);

        if ($atelier->statut !== 'valide') {
            return response()->json(['message' => 'Cet atelier n\'est pas disponible actuellement.'], 422);
        }

        $commande = Commande::create([
            ...$validator->validated(),
            'client_id' => $user->id,
            'statut' => 'en_attente_devis',
            'date_commande' => now()->toDateString(),
        ]);

        // Notification au styliste propriétaire de l'atelier
        $atelier->styliste->notifications()->create([
            'titre' => 'Nouvelle commande reçue',
            'message' => "Un client a passé une commande : \"{$commande->modele}\".",
            'type' => 'commande',
        ]);

        return response()->json([
            'message' => 'Commande créée avec succès. En attente du devis de l\'atelier.',
            'commande' => $commande,
        ], 201);
    }

    /**
     * L'atelier propose un devis (prix) au client.
     */
    public function proposerDevis(Request $request, Commande $commande)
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

        $commande->update([
            'prix_devis' => $devis->montant,
            'statut' => 'devis_propose',
        ]);

        $commande->client->notifications()->create([
            'titre' => 'Devis proposé',
            'message' => "L'atelier vous propose un devis de {$devis->montant} pour \"{$commande->modele}\".",
            'type' => 'commande',
        ]);

        return response()->json(['message' => 'Devis enregistré.', 'devis' => $devis]);
    }

    /**
     * Le client valide le devis, ce qui fixe le prix final et fait avancer la commande.
     */
    public function validerDevis(Request $request, Commande $commande)
    {
        $user = $request->user();

        if ($user->id !== $commande->client_id) {
            return response()->json(['message' => 'Seul le client peut valider ce devis.'], 403);
        }

        if ($commande->statut !== 'devis_propose') {
            return response()->json(['message' => 'Aucun devis en attente de validation pour cette commande.'], 422);
        }

        $devis = $commande->devis;
        if (! $devis) {
            return response()->json(['message' => 'Aucun devis trouvé pour cette commande.'], 404);
        }

        $commande->update([
            'prix_total' => $devis->montant,
            'statut' => 'validee',
        ]);

        $commande->facture()->updateOrCreate(
            ['commande_id' => $commande->id],
            [
                'numero' => 'FAC-' . strtoupper(uniqid()),
                'date_emission' => now()->toDateString(),
                'montant_total' => $devis->montant,
            ]
        );

        return response()->json(['message' => 'Devis validé, la commande peut démarrer.', 'commande' => $commande->load('facture')]);
    }

    /**
     * Mise à jour du statut de confection/livraison par l'atelier.
     */
    public function updateStatut(Request $request, Commande $commande)
    {
        $this->autoriserGestion($request, $commande);

        $validator = Validator::make($request->all(), [
            'statut' => 'required|in:en_confection,pret,livre,annule',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $commande->update(['statut' => $request->statut]);

        $commande->client->notifications()->create([
            'titre' => 'Mise à jour de votre commande',
            'message' => "Votre commande \"{$commande->modele}\" est maintenant : {$request->statut}.",
            'type' => 'commande',
        ]);

        return response()->json(['message' => 'Statut mis à jour.', 'commande' => $commande]);
    }

    /**
     * Assignation d'un employé de l'atelier à la commande.
     */
    public function assignerEmploye(Request $request, Commande $commande)
    {
        $this->autoriserGestion($request, $commande);

        $validator = Validator::make($request->all(), [
            'employe_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $commande->update(['employe_id' => $request->employe_id]);

        return response()->json([
            'message' => 'Employé assigné à la commande.',
            'commande' => $commande->load('employe'),
        ]);
    }

    private function autoriserAcces(Request $request, Commande $commande): void
    {
        $user = $request->user();
        $atelier = $commande->atelier;

        $estConcerne = $user->id === $commande->client_id
            || $user->id === $atelier->styliste_id
            || $user->id === $commande->employe_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estConcerne && $user->role !== 'admin') {
            abort(403, "Vous n'êtes pas autorisé à accéder à cette commande.");
        }
    }

    /**
     * Autorise uniquement le styliste propriétaire, un employé de l'atelier, ou l'admin.
     */
    private function autoriserGestion(Request $request, Commande $commande): void
    {
        $user = $request->user();
        $atelier = $commande->atelier;

        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->where('actif', true)->exists()
            || $user->role === 'admin';

        if (! $estAutorise) {
            abort(403, "Vous n'êtes pas autorisé à gérer cette commande.");
        }
    }
}