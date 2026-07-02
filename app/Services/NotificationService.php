<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /**
     * Envoie une notification à un utilisateur sur un ou plusieurs canaux.
     *
     * @param  array<string>  $canaux  ex: ['app', 'email']
     */
    public static function envoyer(User $user, string $titre, string $message, string $type = 'systeme', array $canaux = ['app']): void
    {
        foreach ($canaux as $canal) {
            $user->notifications()->create([
                'titre' => $titre,
                'message' => $message,
                'type' => $type,
                'canal' => $canal,
                'envoye_le' => now(),
            ]);

            match ($canal) {
                'email' => self::envoyerEmail($user, $titre, $message),
                'whatsapp' => self::envoyerWhatsApp($user, $message),
                'sms' => self::envoyerSms($user, $message),
                default => null, // 'app' : déjà enregistré ci-dessus, rien de plus à faire
            };
        }
    }

    private static function envoyerEmail(User $user, string $titre, string $message): void
    {
        if (! $user->email) {
            return;
        }

        try {
            Mail::raw($message, function ($mail) use ($user, $titre) {
                $mail->to($user->email)->subject($titre);
            });
        } catch (\Throwable $e) {
            Log::warning("Échec envoi email à {$user->email} : {$e->getMessage()}");
        }
    }

    private static function envoyerWhatsApp(User $user, string $message): void
    {
        // Intégration réelle à brancher plus tard (API WhatsApp Business / Twilio).
        // Pour l'instant on journalise simplement l'intention d'envoi.
        Log::info("[SIMULATION WHATSAPP] à {$user->telephone} : {$message}");
    }

    private static function envoyerSms(User $user, string $message): void
    {
        // Intégration réelle à brancher plus tard (Twilio, Orange SMS API, etc.)
        Log::info("[SIMULATION SMS] à {$user->telephone} : {$message}");
    }
}