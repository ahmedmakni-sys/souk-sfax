<?php
declare(strict_types=1);

namespace Tests\Models;

use App\Models\Admin;
use App\Models\Client;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private function data(string $email): array
    {
        return [
            'nom' => 'Gharbi', 'prenom' => 'Sami', 'email' => $email, 'mot_de_passe' => 'MotDePasse1',
            'telephone' => '+216 50 000 000', 'adresse' => '1 rue de Tunis', 'ville' => 'Sfax',
        ];
    }

    public function test_create_hashes_password(): void
    {
        $id = Client::create($this->data('sami.' . uniqid() . '@example.tn'));
        $client = Client::find($id);
        $this->assertNotNull($client);
        $this->assertNotSame('MotDePasse1', $client['mot_de_passe']);
        $this->assertTrue(password_verify('MotDePasse1', $client['mot_de_passe']));
    }

    public function test_email_lookup_is_case_insensitive(): void
    {
        $this->assertNotNull(Client::findByEmail('  Client@SoukSfax.TN '));
        $this->assertNull(Client::findByEmail('inconnu@souksfax.tn'));
    }

    public function test_create_normalises_email(): void
    {
        $id = Client::create($this->data('  Mixed.' . ($u = uniqid()) . '@Example.TN '));
        $this->assertSame('mixed.' . strtolower($u) . '@example.tn', Client::find($id)['email']);
    }

    public function test_admin_find_by_email(): void
    {
        $admin = Admin::findByEmail('ADMIN@souksfax.tn');
        $this->assertSame(1, (int) $admin['id']);
    }
}
