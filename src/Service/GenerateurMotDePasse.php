<?php

namespace App\Service;

/**
 * Génère un mot de passe aléatoire pour un nouveau chef de projet (cahier des charges 7.12).
 *
 * Un "service" est une classe réutilisable : Symfony la fournit automatiquement
 * à tout contrôleur qui la demande en paramètre.
 */
class GenerateurMotDePasse
{
    // Sans les caractères faciles à confondre (0/O, 1/l/I)
    private const CARACTERES = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generer(int $longueur = 12): string
    {
        $motDePasse = '';
        $dernier = strlen(self::CARACTERES) - 1;

        for ($i = 0; $i < $longueur; ++$i) {
            // random_int : aléatoire sûr, adapté aux mots de passe (contrairement à rand())
            $motDePasse .= self::CARACTERES[random_int(0, $dernier)];
        }

        return $motDePasse;
    }
}
