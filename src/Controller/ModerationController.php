<?php

namespace App\Controller;

use App\Controller\Concerns\AuthAwareTrait;
use App\Entity\Astronomie;
use App\Entity\Meteorologie;
use Doctrine\ORM\EntityManagerInterface;

/**
 * ⚠️ Correction de sécurité par rapport à l'ancien code : dans
 * divers/contenu.php, la validation d'un contenu ("verified = 'y'") se
 * faisait sur un simple GET ?id=..&table=.. SANS AUCUNE vérification
 * d'authentification/autorisation. N'importe qui connaissant l'URL du mail
 * de modération pouvait valider n'importe quel contenu.
 *
 * Ici, l'action est réservée à un administrateur connecté (requireAdmin()).
 */
class ModerationController extends AbstractController
{
    use AuthAwareTrait;

    private const TYPES = [
        'astronomie' => Astronomie::class,
        'meteorologie' => Meteorologie::class,
    ];

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** GET /moderation/valider — remplace le bloc de validation en tête de divers/contenu.php */
    public function valider(): void
    {
        $this->requireAdmin();

        $id = (int) ($_GET['id'] ?? 0);
        $table = $_GET['table'] ?? '';

        if ($id <= 0 || !isset(self::TYPES[$table])) {
            $this->render('moderation/valider', ['message' => '❌ Requête de validation invalide.']);
            return;
        }

        $item = $this->em->getRepository(self::TYPES[$table])->find($id);
        if (!$item) {
            $this->render('moderation/valider', ['message' => '❌ Contenu introuvable.']);
            return;
        }

        $item->setVerified('y');
        $this->em->flush();

        $this->render('moderation/valider', ['message' => '✅ Contenu validé avec succès !']);
    }
}