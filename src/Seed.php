<?php

declare(strict_types=1);

namespace Capibr\FakeData;

use Capibr\Core\Support\Random;

/**
 * Sorteios com semente. Todo gerador dos pacotes da Capibr sorteia por
 * {@see Random::randomInt()}, que lê a fonte definida por {@see Random::useSource()}; o
 * `randomInt()` do TypeScript lê `Math.random()`. Os dois são alimentados pela mesma
 * sequência Mulberry32, transformada em número do mesmo jeito, então uma semente dá os
 * mesmos sorteios, e os mesmos dados, em todas as linguagens.
 *
 * @internal
 */
final class Seed
{
    /** O maior inteiro que uma semente pode ser: além dele, um número JavaScript perde dígitos. */
    public const MAX = 9007199254740991;

    /**
     * Mulberry32: devolve a closure que produz o próximo número de 32 bits sem sinal da
     * sequência iniciada por $seed (tomada módulo 2^32).
     *
     * @return \Closure(): int
     */
    public static function sequence(int $seed): \Closure
    {
        $state = $seed & 0xFFFFFFFF;

        return static function () use (&$state): int {
            $state = ($state + 0x6D2B79F5) & 0xFFFFFFFF;
            $t = self::mul32($state ^ ($state >> 15), $state | 1);
            $t = (($t + self::mul32($t ^ ($t >> 7), $t | 61)) & 0xFFFFFFFF) ^ $t;

            return $t ^ ($t >> 14);
        };
    }

    /**
     * Roda $fn com todo sorteio de {@see Random::randomInt()} tirado da sequência de $seed e
     * restaura a fonte que havia antes (a de uma execução externa, a de
     * `CapibrProvider::withFaker()`, a que um teste instalou, ou nenhuma), como o TypeScript
     * restaura o `Math.random` que encontrou.
     *
     * @template T
     *
     * @param \Closure(): T $fn
     * @return T
     *
     * @throws \InvalidArgumentException Quando $seed não está dentro de ±(2^53 - 1).
     */
    public static function run(int $seed, \Closure $fn): mixed
    {
        if (abs($seed) > self::MAX) {
            throw new \InvalidArgumentException(
                'fake-data: the seed must be an integer from -' . self::MAX . ' to ' . self::MAX,
            );
        }

        $next = self::sequence($seed);
        // Os mesmos passos do randomInt() do TypeScript: min + floor(Math.random() * (max - min + 1)),
        // com Math.random() sendo o próximo número dividido por 2^32.
        $source = static fn (int $min, int $max): int => $min + (int) floor($next() / 4294967296 * ($max - $min + 1));

        $previous = self::installedSource();
        Random::useSource($source);
        try {
            return $fn();
        } finally {
            Random::useSource($previous);
        }
    }

    /**
     * A fonte que {@see Random::useSource()} instalou por último, ou null quando os sorteios vêm
     * de random_int(). O core não a expõe, então ela é lida por reflexão, como o
     * capibr/faker-provider faz.
     *
     * @return (\Closure(int, int): int)|null
     */
    private static function installedSource(): ?\Closure
    {
        /** @var (\Closure(int, int): int)|null $source */
        $source = (new \ReflectionProperty(Random::class, 'source'))->getValue();

        return $source;
    }

    /** Multiplicação de 32 bits módulo 2^32, sem estourar um inteiro de 64 bits. */
    private static function mul32(int $a, int $b): int
    {
        return ((((($a >> 16) * $b) & 0xFFFF) << 16) + ($a & 0xFFFF) * $b) & 0xFFFFFFFF;
    }
}
