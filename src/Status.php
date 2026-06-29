<?php

namespace Webrek\Sat69b;

/**
 * The "situación del contribuyente" the SAT assigns in its 69-B listing.
 *
 * Presunto and Definitivo are the risky states (the SAT considers the taxpayer
 * to be issuing invoices for simulated operations). Desvirtuado and Sentencia
 * Favorable mean the taxpayer cleared their name.
 */
enum Status: string
{
    case Presunto = 'presunto';
    case Desvirtuado = 'desvirtuado';
    case Definitivo = 'definitivo';
    case SentenciaFavorable = 'sentencia_favorable';

    /**
     * Map the free-text "situación" from the SAT CSV to a case.
     */
    public static function fromSat(string $raw): ?self
    {
        $value = mb_strtoupper(trim($raw));

        return match (true) {
            str_contains($value, 'PRESUNTO') => self::Presunto,
            str_contains($value, 'DEFINITIVO') => self::Definitivo,
            str_contains($value, 'DESVIRTUADO') => self::Desvirtuado,
            str_contains($value, 'SENTENCIA') => self::SentenciaFavorable,
            default => null,
        };
    }

    /**
     * Whether this status puts the taxpayer on the active blacklist.
     */
    public function isRisk(): bool
    {
        return $this === self::Presunto || $this === self::Definitivo;
    }

    public function label(): string
    {
        return match ($this) {
            self::Presunto => 'Presunto',
            self::Desvirtuado => 'Desvirtuado',
            self::Definitivo => 'Definitivo',
            self::SentenciaFavorable => 'Sentencia favorable',
        };
    }
}
