<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validation des données envoyées par l'utilisateur.
 *
 *   $v = Validator::make($data, ['email' => 'required|email', 'qte' => 'required|integer|min:1']);
 *   if ($v->fails()) { $erreurs = $v->errors(); }
 *
 * Règles : required, email, min:n, max:n, numeric, integer, same:champ, in:a,b,c, regex:/.../
 * min/max comptent des caractères, sauf si le champ a aussi numeric/integer (valeur numérique).
 * Si une règle contient "|" (regex), passer les règles sous forme de tableau.
 */
final class Validator
{
    private array $errors = [];

    private function __construct(private array $data, private array $rules)
    {
        $this->run();
    }

    public static function make(array $data, array $rules): self
    {
        return new self($data, $rules);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string,string> un message (le premier) par champ en erreur */
    public function errors(): array
    {
        return $this->errors;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $rules) {
            $rules = is_array($rules) ? $rules : explode('|', $rules);
            $value = $this->data[$field] ?? null;
            $isEmpty = $value === null || (is_string($value) && trim($value) === '');
            $isNumeric = in_array('numeric', $rules, true) || in_array('integer', $rules, true);

            if ($value !== null && !is_scalar($value)) {
                $this->errors[$field] = 'Valeur invalide.'; // ex. un tableau envoyé avec nom[]=...
                continue;
            }

            if ($isEmpty) {
                if (in_array('required', $rules, true)) {
                    $this->errors[$field] = 'Ce champ est obligatoire.';
                }
                continue; // champ facultatif vide : on ne teste pas les autres règles
            }

            foreach ($rules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $message = $this->check($name, $param, $value, $isNumeric);
                if ($message !== null) {
                    $this->errors[$field] = $message;
                    break; // une seule erreur par champ
                }
            }
        }
    }

    private function check(string $rule, ?string $param, mixed $value, bool $isNumeric): ?string
    {
        $string = is_scalar($value) ? trim((string) $value) : '';

        return match ($rule) {
            'required' => null,
            'email'    => filter_var($string, FILTER_VALIDATE_EMAIL) ? null : 'Adresse e-mail invalide.',
            'numeric'  => is_numeric($string) ? null : 'Doit être un nombre.',
            'integer'  => filter_var($string, FILTER_VALIDATE_INT) !== false ? null : 'Doit être un nombre entier.',
            'min'      => $isNumeric
                ? ((float) $string >= (float) $param ? null : "Doit être au moins {$param}.")
                : (mb_strlen($string) >= (int) $param ? null : "{$param} caractères minimum."),
            'max'      => $isNumeric
                ? ((float) $string <= (float) $param ? null : "Doit être au plus {$param}.")
                : (mb_strlen($string) <= (int) $param ? null : "{$param} caractères maximum."),
            'same'     => $value === ($this->data[$param] ?? null) ? null : 'Les deux valeurs ne correspondent pas.',
            'in'       => in_array($string, explode(',', (string) $param), true) ? null : 'Valeur non autorisée.',
            'regex'    => preg_match((string) $param, $string) ? null : 'Format invalide.',
            default    => throw new \InvalidArgumentException("Règle de validation inconnue : {$rule}"),
        };
    }
}
