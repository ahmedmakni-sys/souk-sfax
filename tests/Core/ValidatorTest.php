<?php
declare(strict_types=1);

namespace Tests\Core;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function test_required_email_min_same(): void
    {
        $v = Validator::make(
            ['nom' => '  ', 'email' => 'pas-un-email', 'mot_de_passe' => 'court', 'confirmation' => 'autre'],
            ['nom' => 'required', 'email' => 'required|email', 'mot_de_passe' => 'required|min:8', 'confirmation' => 'same:mot_de_passe']
        );
        $this->assertTrue($v->fails());
        $this->assertSame([
            'nom'          => 'Ce champ est obligatoire.',
            'email'        => 'Adresse e-mail invalide.',
            'mot_de_passe' => '8 caractères minimum.',
            'confirmation' => 'Les deux valeurs ne correspondent pas.',
        ], $v->errors());
    }

    public function test_valid_data_passes(): void
    {
        $v = Validator::make(
            ['email' => 'amira@souksfax.tn', 'telephone' => '+216 22 345 678', 'qte' => '3', 'prix' => '12.5', 'statut' => 'validee'],
            ['email' => 'required|email|max:190', 'telephone' => 'required|regex:/^\+?[0-9 ]{8,20}$/', 'qte' => 'integer', 'prix' => 'numeric', 'statut' => 'in:validee,annulee']
        );
        $this->assertFalse($v->fails());
        $this->assertSame([], $v->errors());
    }

    public function test_optional_empty_field_skips_other_rules(): void
    {
        $v = Validator::make(['description' => ''], ['description' => 'max:10']);
        $this->assertFalse($v->fails());
    }

    public function test_only_first_error_per_field_and_max_counts_characters(): void
    {
        $v = Validator::make(['ville' => 'éééé', 'qte' => 'abc'], ['ville' => 'max:3', 'qte' => 'required|integer|min:1']);
        $this->assertSame('3 caractères maximum.', $v->errors()['ville']);
        $this->assertSame('Doit être un nombre entier.', $v->errors()['qte']);
    }

    public function test_array_value_is_rejected(): void
    {
        $v = Validator::make(['nom' => ['x']], ['nom' => 'required|max:100']);
        $this->assertSame('Valeur invalide.', $v->errors()['nom'] ?? null);
    }
}
