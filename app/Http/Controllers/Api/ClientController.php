<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ClientController extends Controller
{
    /**
     * Liste de tous les clients (réservé à l'admin et au réceptionniste).
     */
    public function index(Request $request)
    {
        $clients = User::where('role', 'client')
            ->orderBy('nom')
            ->paginate(20);

        return response()->json($clients);
    }

    /**
     * Affiche le profil d'un client précis.
     * Un client ne peut voir que son propre profil ; admin/réceptionniste voient tout.
     */
    public function show(Request $request, User $client)
    {
        $this->autoriserAccesProfil($request, $client);

        return response()->json($client);
    }

    /**
     * Met à jour le profil du client connecté (ou d'un client précis si admin).
     */
    public function update(Request $request, User $client)
    {
        $this->autoriserAccesProfil($request, $client);

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:255',
            'prenom' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'email' => 'sometimes|email|unique:users,email,' . $client->id,
            'photo' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $client->update($validator->validated());

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user' => $client,
        ]);
    }

    /**
     * Un client ne peut agir que sur son propre profil,
     * sauf s'il est admin ou réceptionniste.
     */
    private function autoriserAccesProfil(Request $request, User $client): void
    {
        $user = $request->user();

        if ($user->id !== $client->id && ! in_array($user->role, ['admin', 'receptionniste'], true)) {
            abort(403, "Vous n'êtes pas autorisé à accéder à ce profil.");
        }
    }
}