<?php

namespace App\Domain;

/**
 * Catálogo fechado de avatares do app.
 *
 * O usuário não envia imagens: escolhe uma das chaves abaixo, que apontam
 * para arquivos versionados em `public/avatares`. A chave fica gravada em
 * `users.avatar` e é o único dado exposto nos rankings.
 */
enum Avatar: string
{
    case A1 = '1';
    case A2 = '2';
    case A3 = '3';
    case A4 = '4';
    case A5 = '5';
    case A6 = '6';
    case A7 = '7';
    case A8 = '8';
    case A9 = '9';
    case A10 = '10';
    case A11 = '11';
    case A12 = '12';
    case A13 = '13';
    case A14 = '14';
    case A15 = '15';
    case A16 = '16';
    case A17 = '17';
    case A18 = '18';
    case A19 = '19';
    case A20 = '20';
    case A21 = '21';

    public static function default(): self
    {
        return self::A1;
    }

    public static function random(): self
    {
        $cases = self::cases();

        return $cases[array_rand($cases)];
    }

    public function label(): string
    {
        return 'Avatar '.$this->value;
    }

    public function path(): string
    {
        return 'avatares/'.$this->value.'.jpg';
    }

    public function url(): string
    {
        return asset($this->path());
    }
}
