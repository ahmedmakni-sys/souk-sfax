<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

/** Espace client. La liste des commandes est construite en phase 6. */
final class CompteController extends Controller
{
    public function commandes(): void
    {
        $client = $this->requireClient();
        $this->render('front/mes-commandes', ['titre' => 'Mes commandes', 'client' => $client]);
    }
}
