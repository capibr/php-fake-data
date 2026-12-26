<?php

declare(strict_types=1);

namespace Capibr\FakeData;

/**
 * Datas de calendário como dias inteiros desde 1970-01-01 (UTC), a forma sobre a qual os
 * geradores sorteiam.
 *
 * @internal
 */
final class Dates
{
    private const DAY_SECONDS = 86400;

    /** Hoje, em UTC. */
    public static function today(): int
    {
        return intdiv(time(), self::DAY_SECONDS);
    }

    /**
     * Lê uma data ISO (YYYY-MM-DD) de um dia real do calendário, do ano 1900 em diante.
     *
     * @throws \InvalidArgumentException Quando $value não é uma data assim.
     */
    public static function parse(string $value): int
    {
        $parts = explode('-', $value);
        if (count($parts) === 3) {
            [$year, $month, $day] = array_map('intval', $parts);
            $days = self::fromCivil($year, $month, $day);
            // A forma ISO do dia lido precisa devolver a entrada: isso rejeita outros formatos
            // ('2026-1-01') e dias que não existem ('2026-02-30').
            if ($year >= 1900 && self::toIso($days) === $value) {
                return $days;
            }
        }

        throw new \InvalidArgumentException(
            'fake-data: the reference date must be a YYYY-MM-DD date from 1900 on, got "' . $value . '"',
        );
    }

    /** A forma ISO (YYYY-MM-DD) de um dia. */
    public static function toIso(int $days): string
    {
        return self::at($days)->format('Y-m-d');
    }

    /** O ano de um dia. */
    public static function yearOf(int $days): int
    {
        return (int) self::at($days)->format('Y');
    }

    /** O mesmo mês e dia $years anos antes; 29 de fevereiro vira 28 quando preciso. */
    public static function minusYears(int $days, int $years): int
    {
        $date = self::at($days);
        $year = (int) $date->format('Y') - $years;
        $month = (int) $date->format('n');
        $lastDay = (int) (new \DateTimeImmutable('@0'))->setDate($year, $month, 1)->format('t');

        return self::fromCivil($year, $month, min((int) $date->format('j'), $lastDay));
    }

    /** O dia de um ano, mês e dia; meses e dias fora do intervalo passam para o seguinte. */
    private static function fromCivil(int $year, int $month, int $day): int
    {
        return intdiv((new \DateTimeImmutable('@0'))->setDate($year, $month, $day)->getTimestamp(), self::DAY_SECONDS);
    }

    private static function at(int $days): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . ($days * self::DAY_SECONDS));
    }
}
