<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Favori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FavoriController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($request->user()->favoris()->with('modele.atelier')->paginate(20));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'modele_id' => 'required|exists:modeles,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $favori = Favori::firstOrCreate([
            'client_id' => $request->user()->id,
            'modele_id' => $request->modele_id,
        ], ['date_ajout' => now()->toDateString()]);

        return response()->json(['message' => 'Modèle ajouté aux favoris.', 'favori' => $favori], 201);
    }

    public function destroy(Request $request, Favori $favori)
    {
        if ($favori->client_id !== $request->user()->id) {
            return response()->json(['message' => 'Cette ressource ne vous appartient pas.'], 403);
        }

        $favori->delete();

        return response()->json(['message' => 'Favori supprimé.']);
    }
}
