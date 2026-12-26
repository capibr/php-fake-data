<?php

declare(strict_types=1);

use Capibr\Core\Exceptions\ValidationException;
use Capibr\FakeData\FakeData;
use Capibr\FakeData\Seed;
use Capibr\FakeData\Tables;

/*
 * Paridade entre linguagens: spec/fake-data.json, na raiz do repositório, é lido por este
 * arquivo, por packages/js/fake-data/tests/parity.test.ts e pelos testes de paridade de Python
 * e Java. Inclua ou altere casos só nesse JSON.
 */

/**
 * Sobe a partir de $start até o spec/$file mais próximo, para o teste funcionar em
 * qualquer cópia do pacote (o Infection o roda a partir de um diretório temporário).
 */
function fakeDataSpecPath(string $start, string $file): string
{
    $dir = $start;
    while (!is_file($dir . '/spec/' . $file)) {
        $parent = dirname($dir);
        if ($parent === $dir) {
            throw new RuntimeException("spec/{$file} not found above {$start}");
        }
        $dir = $parent;
    }

    return $dir . '/spec/' . $file;
}

/**
 * Chama um gerador com as opções nomeadas do spec e devolve a saída como array.
 *
 * @param array<string, mixed> $options
 * @return array<string, mixed>
 */
function fakeDataCall(string $function, array $options): array
{
    /** @var \Capibr\FakeData\Person|\Capibr\FakeData\Company|\Capibr\FakeData\Vehicle|\Capibr\FakeData\TestPaymentCard $result */
    $result = FakeData::{$function}(...$options);

    return $result->toArray();
}

/**
 * O tipo de erro que o spec nomeia: um código de motivo, ou invalid_argument.
 *
 * @param array<string, mixed> $options
 */
function fakeDataError(string $function, array $options): string
{
    try {
        FakeData::{$function}(...$options);
    } catch (ValidationException $e) {
        return $e->reason->value;
    } catch (InvalidArgumentException) {
        return 'invalid_argument';
    }

    return 'no error';
}

/**
 * @var array{
 *     document: string,
 *     tables: array<string, mixed>,
 *     random: list<array{seed: int, values: list<int>}>,
 *     cases: list<array{function: string, options: array<string, mixed>, output: array<string, mixed>}>,
 *     sequences: list<array{seed: int, calls: list<array{function: string, options: array<string, mixed>}>, outputs: list<array<string, mixed>>}>,
 *     errors: list<array{function: string, options: array<string, mixed>, error: string}>,
 * } $spec
 */
$spec = json_decode((string) file_get_contents(fakeDataSpecPath(__DIR__, 'fake-data.json')), true, 512, JSON_THROW_ON_ERROR);

describe('Parity: spec/fake-data.json, same answers in PHP and TypeScript', function () use ($spec) {
    it('is the fake-data spec', function () use ($spec) {
        expect($spec['document'])->toBe('fake-data')
            ->and($spec['cases'])->not->toBeEmpty();
    });

    it('draws from the tables of the spec', function () use ($spec) {
        expect($spec['tables'])->toBe([
            'ufs' => Tables::UFS,
            'firstNames' => Tables::FIRST_NAMES,
            'surnames' => Tables::SURNAMES,
            'activities' => Tables::ACTIVITIES,
            'companySuffixes' => Tables::COMPANY_SUFFIXES,
            'cepRanges' => Tables::CEP_RANGES,
            'tituloUfCodes' => Tables::TITULO_UF_CODES,
            'emailDomains' => Tables::EMAIL_DOMAINS,
            'fold' => Tables::FOLD,
        ]);
    });

    foreach ($spec['random'] as $random) {
        it("gives the sequence of seed {$random['seed']}", function () use ($random) {
            $next = Seed::sequence($random['seed']);
            expect(array_map(static fn (): int => $next(), $random['values']))->toBe($random['values']);
        });
    }

    foreach ($spec['cases'] as $i => $case) {
        $name = sprintf('case %d: %s(%s)', $i, $case['function'], json_encode($case['options'], JSON_THROW_ON_ERROR));
        it($name, function () use ($case) {
            expect(fakeDataCall($case['function'], $case['options']))->toBe($case['output']);
        });
    }

    foreach ($spec['sequences'] as $i => $sequence) {
        it("sequence {$i}: withSeed({$sequence['seed']}, ...)", function () use ($sequence) {
            $outputs = FakeData::withSeed($sequence['seed'], static fn (): array => array_map(
                static fn (array $call): array => fakeDataCall($call['function'], $call['options']),
                $sequence['calls'],
            ));
            expect($outputs)->toBe($sequence['outputs']);
        });
    }

    foreach ($spec['errors'] as $i => $case) {
        $name = sprintf('error %d: %s(%s) is %s', $i, $case['function'], json_encode($case['options'], JSON_THROW_ON_ERROR), $case['error']);
        it($name, function () use ($case) {
            expect(fakeDataError($case['function'], $case['options']))->toBe($case['error']);
        });
    }
});
