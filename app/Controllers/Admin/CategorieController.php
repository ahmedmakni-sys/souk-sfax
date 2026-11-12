<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;

/** Page de gestion des catégories : le tableau et les formulaires utilisent l'API (admin-categories.js). */
final class CategorieController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $this->render('admin/categories', ['titre' => 'Catégories', 'scripts' => ['admin-categories.js']], 'layouts/admin');
    }
}
