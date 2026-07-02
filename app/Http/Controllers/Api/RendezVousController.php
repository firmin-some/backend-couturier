<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Disponibilite;
use App\Models\RendezVous;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RendezVousController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = RendezVous::with(['client', 'atelier', 'employe']);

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

        return response()->json($query->orderBy('date')->orderBy('heure')->paginate(20));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'client') {
            return response()->json(['message' => 'Seul un client peut réserver un rendez-vous.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'atelier_id' => 'required|exists:ateliers,id',
            'disponibilite_id' => 'required|exists:disponibilites,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $rendezVous = DB::transaction(function () use ($request, $user) {
            $disponibilite = Disponibilite::where('id', $request->disponibilite_id)
                ->where('atelier_id', $request->atelier_id)
                ->where('est_reserve', false)
                ->lockForUpdate()
                ->first();

            if (! $disponibilite) {
                return null;
            }

            $disponibilite->update(['est_reserve' => true]);

            return RendezVous::create([
                'client_id' => $user->id,
                'atelier_id' => $request->atelier_id,
                'employe_id' => $disponibilite->employe_id,
                'disponibilite_id' => $disponibilite->id,
                'date' => $disponibilite->date,
                'heure' => $disponibilite->heure_debut,
                'statut' => 'en_attente',
                'notes' => $request->notes,
            ]);
        });

        if (! $rendezVous) {
            return response()->json(['message' => 'Ce créneau vient d\'être réservé par quelqu\'un d\'autre.'], 409);
        }

        $atelier = $rendezVous->atelier;
        $atelier->styliste->notifications()->create([
            'titre' => 'Nouvelle demande de rendez-vous',
            'message' => "Un client a demandé un rendez-vous le {$rendezVous->date->format('d/m/Y')} à {$rendezVous->heure}.",
            'type' => 'rendez_vous',
        ]);

        return response()->json([
            'message' => 'Rendez-vous réservé avec succès, en attente de confirmation.',
            'rendez_vous' => $rendezVous,
        ], 201);
    }

    public function repondre(Request $request, RendezVous $rendezVou)
    {
        $user = $request->user();
        $atelier = $rendezVou->atelier;
        $estAutorise = $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estAutorise) {
            return response()->json(['message' => "Ce rendez-vous ne concerne pas votre atelier."], 403);
        }

        $validator = Validator::make($request->all(), [
            'statut' => 'required|in:confirme,refuse',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $rendezVou->update(['statut' => $request->statut]);

        if ($request->statut === 'refuse' && $rendezVou->disponibilite) {
            $rendezVou->disponibilite->update(['est_reserve' => false]);
        }

        $rendezVou->client->notifications()->create([
            'titre' => 'Rendez-vous ' . ($request->statut === 'confirme' ? 'confirmé' : 'refusé'),
            'message' => "Votre rendez-vous du {$rendezVou->date->format('d/m/Y')} à {$rendezVou->heure} a été {$request->statut}.",
            'type' => 'rendez_vous',
        ]);

        return response()->json(['message' => 'Réponse enregistrée.', 'rendez_vous' => $rendezVou]);
    }

    public function annuler(Request $request, RendezVous $rendezVou)
    {
        $user = $request->user();
        $atelier = $rendezVou->atelier;
        $estConcerne = $user->id === $rendezVou->client_id
            || $user->id === $atelier->styliste_id
            || $atelier->employes()->where('user_id', $user->id)->exists();

        if (! $estConcerne && $user->role !== 'admin') {
            return response()->json(['message' => "Vous n'êtes pas autorisé à annuler ce rendez-vous."], 403);
        }

        $rendezVou->update(['statut' => 'annule']);

        if ($rendezVou->disponibilite) {
            $rendezVou->disponibilite->update(['est_reserve' => false]);
        }

        return response()->json(['message' => 'Rendez-vous annulé.']);
    }
}