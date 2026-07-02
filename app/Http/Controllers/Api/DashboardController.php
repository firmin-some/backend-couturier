<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use App\Models\Commande;
use App\Models\Paiement;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Statistiques globales de la plateforme (admin uniquement).
     */
    public function statistiques(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Accès réservé à l\'administrateur.'], 403);
        }

        return response()->json([
            'nombre_clients' => User::where('role', 'client')->count(),
            'nombre_stylistes' => User::where('role', 'styliste')->count(),
            'nombre_ateliers' => Atelier::count(),
            'ateliers_en_attente_validation' => Atelier::where('statut', 'en_attente')->count(),
            'nombre_commandes' => Commande::count(),
            'commandes_par_statut' => Commande::selectRaw('statut, count(*) as total')
                ->groupBy('statut')
                ->pluck('total', 'statut'),
            'rendez_vous_a_venir' => RendezVous::where('date', '>=', now()->toDateString())
                ->whereIn('statut', ['en_attente', 'confirme'])
                ->count(),
            'chiffre_affaires_total' => Paiement::where('statut', 'valide')->sum('montant'),
            'paiements_ce_mois' => Paiement::where('statut', 'valide')
                ->whereMonth('date_paiement', now()->month)
                ->whereYear('date_paiement', now()->year)
                ->sum('montant'),
        ]);
    }

    /**
     * Tableau de bord d'un atelier (styliste propriétaire, ou ses employés).
     */
    public function statistiquesAtelier(Request $request, Atelier $atelier)
    {
        $user = $request->user();
        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists()
            || $user->role === 'admin';

        if (! $estAutorise) {
            return response()->json(['message' => "Vous n'êtes pas autorisé à consulter ce tableau de bord."], 403);
        }

        $commandes = $atelier->commandes();

        return response()->json([
            'nombre_commandes' => (clone $commandes)->count(),
            'commandes_en_cours' => (clone $commandes)->whereIn('statut', ['validee', 'en_confection'])->count(),
            'commandes_par_statut' => (clone $commandes)->selectRaw('statut, count(*) as total')
                ->groupBy('statut')->pluck('total', 'statut'),
            'clients_actifs' => (clone $commandes)->distinct('client_id')->count('client_id'),
            'chiffre_affaires' => Paiement::whereIn('commande_id', (clone $commandes)->pluck('id'))
                ->where('statut', 'valide')->sum('montant'),
            'note_moyenne' => $atelier->note_moyenne,
            'nombre_avis' => $atelier->nombre_avis,
            'rendez_vous_a_venir' => $atelier->rendezVous()
                ->where('date', '>=', now()->toDateString())
                ->whereIn('statut', ['en_attente', 'confirme'])
                ->count(),
        ]);
    }

    public function utilisateurs(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Accès réservé à l\'administrateur.'], 403);
        }

        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        return response()->json($query->orderBy('nom')->paginate(20));
    }

    public function toggleActif(Request $request, User $utilisateur)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Accès réservé à l\'administrateur.'], 403);
        }

        $utilisateur->update(['actif' => ! $utilisateur->actif]);

        return response()->json([
            'message' => $utilisateur->actif ? 'Compte activé.' : 'Compte désactivé.',
            'utilisateur' => $utilisateur,
        ]);
    }
}