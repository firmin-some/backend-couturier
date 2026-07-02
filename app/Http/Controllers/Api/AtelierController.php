<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Atelier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AtelierController extends Controller
{
    /**
     * Liste publique des ateliers, avec recherche par ville, spécialité, catégorie.
     * Accessible aux visiteurs (pas besoin d'être connecté).
     */
    public function index(Request $request)
    {
        $query = Atelier::where('statut', 'valide')->withCount('avis');

        if ($request->filled('ville')) {
            $query->where('ville', 'like', '%' . $request->ville . '%');
        }

        if ($request->filled('specialite')) {
            $query->where('specialite', 'like', '%' . $request->specialite . '%');
        }

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }

        if ($request->filled('recherche')) {
            $terme = $request->recherche;
            $query->where(function ($q) use ($terme) {
                $q->where('nom', 'like', "%{$terme}%")
                  ->orWhere('description', 'like', "%{$terme}%");
            });
        }

        // Tri : les mieux notés d'abord par défaut
        $query->orderByDesc('note_moyenne');

        return response()->json($query->paginate(12));
    }

    /**
     * Profil détaillé d'un atelier (page de promotion), consultable par tous.
     */
    public function show(Atelier $atelier)
    {
        $atelier->load(['galerie', 'avis.client', 'styliste']);

        return response()->json($atelier);
    }

    /**
     * Création de l'atelier par un styliste (un seul atelier par styliste).
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'styliste') {
            return response()->json(['message' => 'Seul un styliste peut créer un atelier.'], 403);
        }

        if ($user->atelier()->exists()) {
            return response()->json(['message' => 'Vous possédez déjà un atelier.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'specialite' => 'nullable|string|max:255',
            'categorie' => 'nullable|string|max:255',
            'ville' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'horaires' => 'nullable|array',
            'facebook' => 'nullable|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'whatsapp' => 'nullable|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $atelier = Atelier::create([
            ...$validator->validated(),
            'styliste_id' => $user->id,
            'statut' => 'en_attente', // validé ensuite par l'admin
        ]);

        return response()->json([
            'message' => 'Atelier créé avec succès. Il sera visible publiquement après validation par un administrateur.',
            'atelier' => $atelier,
        ], 201);
    }

    /**
     * Mise à jour du profil de l'atelier (par son styliste, ou l'admin).
     */
    public function update(Request $request, Atelier $atelier)
    {
        $user = $request->user();

        if ($user->id !== $atelier->styliste_id && $user->role !== 'admin') {
            return response()->json(['message' => "Vous n'êtes pas autorisé à modifier cet atelier."], 403);
        }

        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'specialite' => 'nullable|string|max:255',
            'categorie' => 'nullable|string|max:255',
            'ville' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'horaires' => 'nullable|array',
            'facebook' => 'nullable|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'whatsapp' => 'nullable|string|max:30',
            'logo' => 'nullable|string',
            'image_couverture' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $atelier->update($validator->validated());

        return response()->json([
            'message' => 'Atelier mis à jour avec succès.',
            'atelier' => $atelier,
        ]);
    }

    /**
     * Validation/suspension d'un atelier par l'admin (modération).
     */
    public function changerStatut(Request $request, Atelier $atelier)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Accès réservé à l\'administrateur.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'statut' => 'required|in:en_attente,valide,suspendu',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $atelier->update(['statut' => $request->statut]);

        return response()->json(['message' => 'Statut mis à jour.', 'atelier' => $atelier]);
    }

    /**
     * Ajout d'une photo à la galerie de l'atelier.
     * (le champ "image" attend ici une URL/chemin ; l'upload de fichier sera géré plus tard)
     */
    public function ajouterPhotoGalerie(Request $request, Atelier $atelier)
    {
        $user = $request->user();

        if ($user->id !== $atelier->styliste_id && $user->role !== 'admin') {
            return response()->json(['message' => "Vous n'êtes pas autorisé."], 403);
        }

        $validator = Validator::make($request->all(), [
            'image' => 'required|string',
            'legende' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $photo = $atelier->galerie()->create($validator->validated());

        return response()->json(['message' => 'Photo ajoutée.', 'photo' => $photo], 201);
    }

    /**
     * Ajout d'un employé à l'atelier (par le styliste propriétaire).
     */
    public function ajouterEmploye(Request $request, Atelier $atelier)
    {
        $user = $request->user();

        if ($user->id !== $atelier->styliste_id) {
            return response()->json(['message' => "Seul le propriétaire de l'atelier peut ajouter un employé."], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'poste' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $employe = $atelier->employes()->create([
            'user_id' => $request->user_id,
            'poste' => $request->poste,
            'date_embauche' => now()->toDateString(),
        ]);

        return response()->json(['message' => 'Employé ajouté à l\'atelier.', 'employe' => $employe], 201);
    }
}