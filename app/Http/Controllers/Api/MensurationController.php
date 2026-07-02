<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mensuration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MensurationController extends Controller
{
    /**
     * Liste des mensurations d'un client.
     * Le client voit les siennes ; couturier/admin peuvent consulter celles de n'importe quel client.
     */
    public function index(Request $request, User $client)
    {
        $user = $request->user();

        if ($user->id !== $client->id && ! in_array($user->role, ['admin', 'couturier', 'receptionniste'], true)) {
            return response()->json(['message' => "Vous n'êtes pas autorisé à consulter ces mensurations."], 403);
        }

        return response()->json(
            $client->mensurations()->orderByDesc('date_prise')->get()
        );
    }

    /**
     * Enregistrement d'une mensuration par un couturier (ou l'admin).
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (! in_array($user->role, ['couturier', 'admin'], true)) {
            return response()->json(['message' => 'Seul un couturier peut enregistrer des mensurations.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:users,id',
            'commande_id' => 'nullable|exists:commandes,id',
            'tour_poitrine' => 'nullable|numeric|min:0',
            'tour_taille' => 'nullable|numeric|min:0',
            'tour_hanches' => 'nullable|numeric|min:0',
            'longueur' => 'nullable|numeric|min:0',
            'longueur_manches' => 'nullable|numeric|min:0',
            'epaule' => 'nullable|numeric|min:0',
            'autres_mesures' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $mensuration = Mensuration::create([
            ...$validator->validated(),
            'date_prise' => now()->toDateString(),
        ]);

        return response()->json([
            'message' => 'Mensurations enregistrées avec succès.',
            'mensuration' => $mensuration,
        ], 201);
    }

    /**
     * Modification d'une mensuration existante.
     */
    public function update(Request $request, Mensuration $mensuration)
    {
        $user = $request->user();

        if (! in_array($user->role, ['couturier', 'admin'], true)) {
            return response()->json(['message' => "Vous n'êtes pas autorisé à modifier ces mensurations."], 403);
        }

        $validator = Validator::make($request->all(), [
            'tour_poitrine' => 'nullable|numeric|min:0',
            'tour_taille' => 'nullable|numeric|min:0',
            'tour_hanches' => 'nullable|numeric|min:0',
            'longueur' => 'nullable|numeric|min:0',
            'longueur_manches' => 'nullable|numeric|min:0',
            'epaule' => 'nullable|numeric|min:0',
            'autres_mesures' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $mensuration->update($validator->validated());

        return response()->json([
            'message' => 'Mensurations mises à jour.',
            'mensuration' => $mensuration,
        ]);
    }
}