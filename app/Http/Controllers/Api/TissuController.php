<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tissu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TissuController extends Controller
{
    public function index(Request $request)
    {
        $query = Tissu::query();

        if ($request->filled('nom')) {
            $query->where('nom', 'like', '%' . $request->nom . '%');
        }

        return response()->json($query->orderBy('nom')->paginate(20));
    }

    public function show(Tissu $tissu)
    {
        return response()->json($tissu);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nom' => 'required|string|max:255',
            'couleur' => 'nullable|string|max:100',
            'prix_metre' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $tissu = Tissu::create($validator->validated());

        return response()->json(['message' => 'Tissu créé.', 'tissu' => $tissu], 201);
    }

    public function update(Request $request, Tissu $tissu)
    {
        $validator = Validator::make($request->all(), [
            'nom' => 'sometimes|string|max:255',
            'couleur' => 'nullable|string|max:100',
            'prix_metre' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $tissu->update($validator->validated());

        return response()->json(['message' => 'Tissu mis à jour.', 'tissu' => $tissu]);
    }

    public function destroy(Tissu $tissu)
    {
        $tissu->delete();

        return response()->json(['message' => 'Tissu supprimé.']);
    }
}
