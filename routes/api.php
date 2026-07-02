<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvisController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\DevisController;
use App\Http\Controllers\Api\DetailCommandeController;
use App\Http\Controllers\Api\FactureController;
use App\Http\Controllers\Api\FavoriController;
use App\Http\Controllers\Api\MensurationController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\AtelierController;
use App\Http\Controllers\Api\TissuController;
use App\Http\Controllers\Api\RendezVousController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DisponibiliteController;
use App\Http\Controllers\Api\ModeleController;
use App\Http\Controllers\Api\BoutiqueController;

/*
|--------------------------------------------------------------------------
| Routes d'authentification
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/mot-de-passe-oublie', [AuthController::class, 'motDePasseOublie']);
Route::post('/reinitialiser-mot-de-passe', [AuthController::class, 'reinitialiserMotDePasse']);

/*
|--------------------------------------------------------------------------
| Routes publiques (visiteurs, sans compte)
|--------------------------------------------------------------------------
*/
Route::get('/ateliers/{atelier}/avis', [AvisController::class, 'index']);
Route::get('/ateliers/{atelier}/modeles', [ModeleController::class, 'index']);
Route::get('/modeles/{modele}', [ModeleController::class, 'show']);
Route::get('/ateliers/{atelier}/boutique', [BoutiqueController::class, 'index']);
Route::get('/boutique/{produit}', [BoutiqueController::class, 'show']);
Route::get('/ateliers', [AtelierController::class, 'index']);
Route::get('/ateliers/{atelier}', [AtelierController::class, 'show']);
Route::get('/ateliers/{atelier}/disponibilites', [DisponibiliteController::class, 'index']);
// ---- Module Ateliers (gestion, réservé aux stylistes/admin) ----
    Route::post('/ateliers', [AtelierController::class, 'store'])->middleware('role:styliste');
    Route::put('/ateliers/{atelier}', [AtelierController::class, 'update']);
    Route::put('/ateliers/{atelier}/statut', [AtelierController::class, 'changerStatut'])->middleware('role:admin');
    Route::post('/ateliers/{atelier}/galerie', [AtelierController::class, 'ajouterPhotoGalerie']);
    Route::post('/ateliers/{atelier}/employes', [AtelierController::class, 'ajouterEmploye']);
    // ---- Module Avis ----
    Route::post('/commandes/{commande}/avis', [AvisController::class, 'store'])->middleware('role:client');
    Route::put('/avis/{avi}', [AvisController::class, 'update']);
    Route::delete('/avis/{avi}', [AvisController::class, 'destroy']);
/*
|--------------------------------------------------------------------------
| Routes protégées (nécessitent un token Sanctum valide)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ---- Module Clients ----
    Route::get('/clients', [ClientController::class, 'index'])->middleware('role:admin,receptionniste');
    Route::get('/clients/{client}', [ClientController::class, 'show']);
    Route::put('/clients/{client}', [ClientController::class, 'update']);

    // ---- Module Ateliers (gestion, réservé aux stylistes/admin) ----
    Route::post('/ateliers', [AtelierController::class, 'store'])->middleware('role:styliste');
    Route::put('/ateliers/{atelier}', [AtelierController::class, 'update']);
    Route::put('/ateliers/{atelier}/statut', [AtelierController::class, 'changerStatut'])->middleware('role:admin');
    Route::post('/ateliers/{atelier}/galerie', [AtelierController::class, 'ajouterPhotoGalerie']);
    Route::post('/ateliers/{atelier}/employes', [AtelierController::class, 'ajouterEmploye']);

    //// ---- Module Commandes ----
    Route::get('/commandes', [CommandeController::class, 'index']);
    Route::get('/commandes/{commande}', [CommandeController::class, 'show']);
    Route::post('/commandes', [CommandeController::class, 'store'])->middleware('role:client');
    Route::put('/commandes/{commande}/statut', [CommandeController::class, 'updateStatut']);
    Route::put('/commandes/{commande}/assigner', [CommandeController::class, 'assignerEmploye']);

    // ---- Module Devis ----
    Route::get('/commandes/{commande}/devis', [DevisController::class, 'show']);
    Route::post('/commandes/{commande}/devis', [DevisController::class, 'store']);

    // ---- Module DetailCommande ----
    Route::get('/commandes/{commande}/detail-commandes', [DetailCommandeController::class, 'index']);
    Route::post('/commandes/{commande}/detail-commandes', [DetailCommandeController::class, 'store']);
    Route::put('/detail-commandes/{detailCommande}', [DetailCommandeController::class, 'update']);
    Route::delete('/detail-commandes/{detailCommande}', [DetailCommandeController::class, 'destroy']);

    // ---- Module Factures ----
    Route::get('/factures/{facture}', [FactureController::class, 'show']);

    // ---- Module Favoris ----
    Route::get('/favoris', [FavoriController::class, 'index']);
    Route::post('/favoris', [FavoriController::class, 'store']);
    Route::delete('/favoris/{favori}', [FavoriController::class, 'destroy']);

    // ---- Module Tissus ----
    Route::get('/tissus', [TissuController::class, 'index']);
    Route::get('/tissus/{tissu}', [TissuController::class, 'show']);
    Route::post('/tissus', [TissuController::class, 'store']);
    Route::put('/tissus/{tissu}', [TissuController::class, 'update']);
    Route::delete('/tissus/{tissu}', [TissuController::class, 'destroy']);

    // ---- Module Disponibilités ----
    Route::post('/ateliers/{atelier}/disponibilites', [DisponibiliteController::class, 'store']);
    Route::delete('/disponibilites/{disponibilite}', [DisponibiliteController::class, 'destroy']);
    // ---- Module Modèles ----
    Route::post('/ateliers/{atelier}/modeles', [ModeleController::class, 'store']);
    Route::put('/modeles/{modele}', [ModeleController::class, 'update']);
    Route::delete('/modeles/{modele}', [ModeleController::class, 'destroy']);

    // ---- Module Boutique ----
    Route::post('/ateliers/{atelier}/boutique', [BoutiqueController::class, 'store']);
    Route::put('/boutique/{produit}', [BoutiqueController::class, 'update']);
    Route::delete('/boutique/{produit}', [BoutiqueController::class, 'destroy']);
    Route::post('/boutique/{produit}/acheter', [BoutiqueController::class, 'acheter'])->middleware('role:client');
    Route::get('/mes-achats', [BoutiqueController::class, 'mesAchats'])->middleware('role:client');

    // ---- Module Mensurations ----
    Route::get('/clients/{client}/mensurations', [MensurationController::class, 'index']);
    Route::post('/mensurations', [MensurationController::class, 'store']);
    Route::put('/mensurations/{mensuration}', [MensurationController::class, 'update']);

    // ---- Module Rendez-vous ----
    Route::get('/rendez-vous', [RendezVousController::class, 'index']);
    Route::post('/rendez-vous', [RendezVousController::class, 'store'])->middleware('role:client');
    Route::put('/rendez-vous/{rendezVou}/repondre', [RendezVousController::class, 'repondre']);
    Route::put('/rendez-vous/{rendezVou}/annuler', [RendezVousController::class, 'annuler']);

    // ---- Module Paiements ----
    Route::get('/commandes/{commande}/paiements', [PaiementController::class, 'index']);
    Route::post('/commandes/{commande}/paiements', [PaiementController::class, 'store']);

    // ---- Module Notifications ----
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/non-lues', [NotificationController::class, 'nonLues']);
    Route::put('/notifications/{notification}/lue', [NotificationController::class, 'marquerLue']);
    Route::put('/notifications/tout-marquer-lu', [NotificationController::class, 'toutMarquerLu']);

    // ---- Tableau de bord Admin ----
    Route::get('/admin/statistiques', [DashboardController::class, 'statistiques']);
    Route::get('/admin/utilisateurs', [DashboardController::class, 'utilisateurs']);
    Route::put('/admin/utilisateurs/{utilisateur}/toggle-actif', [DashboardController::class, 'toggleActif']);
    Route::get('/ateliers/{atelier}/statistiques', [DashboardController::class, 'statistiquesAtelier']);
});