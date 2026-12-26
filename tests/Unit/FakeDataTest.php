<?php

declare(strict_types=1);

use Capibr\Cep\Cep;
use Capibr\Cnh\Cnh;
use Capibr\Cnpj\Cnpj;
use Capibr\Cns\Cns;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Exceptions\ValidationException;
use Capibr\Core\Support\Random;
use Capibr\Cpf\Cpf;
use Capibr\FakeData\FakeData;
use Capibr\FakeData\Person;
use Capibr\FakeData\Tables;
use Capibr\Ie\Ie;
use Capibr\LicensePlate\LicensePlate;
use Capibr\PaymentCard\PaymentCard;
use Capibr\Phone\Phone;
use Capibr\Pis\Pis;
use Capibr\Pix\Pix;
use Capibr\Renavam\Renavam;
use Capibr\Rg\Rg;
use Capibr\TituloEleitor\TituloEleitor;

const FAKE_DATA_REFERENCE = '2026-12-23';

/** @return list<int> */
function fakeDataSeeds(): array
{
    return array_map(static fn (int $i): int => $i * 7919 - 1000, range(0, 299));
}

/** Anos completos entre uma data de nascimento ISO e uma data de referência ISO. */
function fakeDataAgeOn(string $birth, string $reference): int
{
    return (int) (new DateTimeImmutable($birth))->diff(new DateTimeImmutable($reference))->format('%y');
}

/** True quando os cinco primeiros dígitos de $cep caem numa faixa de $uf. */
function fakeDataCepInState(string $cep, string $uf): bool
{
    $prefix = (int) substr(str_replace('-', '', $cep), 0, 5);
    foreach (Tables::CEP_RANGES[$uf] as [$low, $high]) {
        if ($prefix >= $low && $prefix <= $high) {
            return true;
        }
    }

    return false;
}

/** Forma ASCII de um nome, escrita sem depender do código testado. */
function fakeDataAscii(string $name): string
{
    return strtolower(strtr($name, ['á' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']));
}

function fakeDataCheckPerson(Person $p, string $reference): void
{
    $words = explode(' ', $p->name);
    expect($words)->toHaveCount(3);
    [$first, $middle, $last] = $words;
    expect(Tables::FIRST_NAMES[$p->sex])->toContain($first)
        ->and(Tables::SURNAMES)->toContain($middle)
        ->and(Tables::SURNAMES)->toContain($last)
        ->and($middle)->not->toBe($last)
        ->and(Tables::UFS)->toContain($p->uf)
        ->and(fakeDataAgeOn($p->birthDate, $reference))->toBe($p->age)
        ->and(Cpf::isValidValue($p->cpf))->toBeTrue()
        ->and(Rg::isValidValue($p->rg))->toBeTrue()
        ->and($p->rg)->toMatch('/^\d{9}$/')
        ->and(Cnh::isValidValue($p->cnh))->toBeTrue()
        ->and(TituloEleitor::isValidValue($p->tituloEleitor))->toBeTrue()
        ->and(substr($p->tituloEleitor, 8, 2))->toBe(Tables::TITULO_UF_CODES[$p->uf])
        ->and(Pis::isValidValue($p->pis))->toBeTrue()
        ->and(Cns::isValidValue($p->cns))->toBeTrue()
        ->and(Cep::isValidValue($p->cep))->toBeTrue()
        ->and(fakeDataCepInState($p->cep, $p->uf))->toBeTrue();

    $phone = Phone::infoValue($p->phone);
    $mobile = Phone::infoValue($p->mobile);
    expect($phone?->type)->toBe('landline')
        ->and($phone?->uf)->toBe($p->uf)
        ->and($mobile?->type)->toBe('mobile')
        ->and($mobile?->ddd)->toBe($phone?->ddd)
        ->and($p->email)->toMatch(
            '/^' . fakeDataAscii($first) . '\.' . fakeDataAscii($last) . '[1-9][0-9]@example\.(com|net|org)$/',
        );
}

afterEach(function () {
    Random::useSource(null);
});

describe('FakeData::person()', function () {
    it('gives documents that pass their validators and agree with the state', function () {
        foreach (fakeDataSeeds() as $seed) {
            fakeDataCheckPerson(FakeData::person(seed: $seed, referenceDate: FAKE_DATA_REFERENCE), FAKE_DATA_REFERENCE);
        }
    });

    it('draws without a seed too, and the draws differ', function () {
        $people = array_map(static fn (): Person => FakeData::person(referenceDate: FAKE_DATA_REFERENCE), range(1, 50));
        foreach ($people as $p) {
            fakeDataCheckPerson($p, FAKE_DATA_REFERENCE);
        }
        expect(count(array_unique(array_map(static fn (Person $p): string => $p->cpf, $people))))->toBeGreaterThan(45)
            ->and(count(array_unique(array_map(static fn (Person $p): string => $p->uf, $people))))->toBeGreaterThan(10)
            ->and(count(array_unique(array_map(static fn (Person $p): string => $p->sex, $people))))->toBe(2);
    });

    it('keeps every state, sex and age range asked for', function () {
        foreach (Tables::UFS as $i => $uf) {
            foreach (['F', 'M'] as $sex) {
                $p = FakeData::person(
                    uf: strtolower($uf),
                    sex: $sex,
                    minAge: 20 + $i,
                    maxAge: 22 + $i,
                    seed: $i,
                    referenceDate: FAKE_DATA_REFERENCE,
                );
                fakeDataCheckPerson($p, FAKE_DATA_REFERENCE);
                expect([$p->uf, $p->sex])->toBe([$uf, $sex])
                    ->and($p->age)->toBeGreaterThanOrEqual(20 + $i)
                    ->and($p->age)->toBeLessThanOrEqual(22 + $i);
            }
        }
    });

    it('reaches both ends of the age range and of the birth date window', function () {
        $ages = [];
        for ($seed = 0; $seed < 100; $seed++) {
            $ages[FakeData::person(minAge: 40, maxAge: 41, seed: $seed, referenceDate: FAKE_DATA_REFERENCE)->age] = true;
        }
        ksort($ages);
        expect(array_keys($ages))->toBe([40, 41]);

        $births = [];
        for ($seed = 0; $seed < 3000; $seed++) {
            $births[] = FakeData::person(minAge: 40, maxAge: 40, seed: $seed, referenceDate: '2025-03-01')->birthDate;
        }
        sort($births);
        // Em 2025-03-01, quem nasceu em 1984-03-02 tem 40 anos, e quem nasceu em 1985-03-01 também.
        expect($births[0])->toBe('1984-03-02')
            ->and($births[count($births) - 1])->toBe('1985-03-01');
    });

    it('counts ages across 29 February', function () {
        for ($seed = 0; $seed < 200; $seed++) {
            foreach (['2024-02-29', '2025-02-28', '2025-03-01'] as $reference) {
                $p = FakeData::person(minAge: 30, maxAge: 31, seed: $seed, referenceDate: $reference);
                expect(fakeDataAgeOn($p->birthDate, $reference))->toBe($p->age);
            }
        }
    });

    it('masks the documents that have a mask when formatted', function () {
        $p = FakeData::person(uf: 'SP', seed: 5, formatted: true, referenceDate: FAKE_DATA_REFERENCE);
        fakeDataCheckPerson($p, FAKE_DATA_REFERENCE);
        expect($p->cpf)->toMatch('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/')
            ->and($p->pis)->toMatch('/^\d{3}\.\d{5}\.\d{2}-\d$/')
            ->and($p->cns)->toMatch('/^\d{3} \d{4} \d{4} \d{4}$/')
            ->and($p->cep)->toMatch('/^\d{5}-\d{3}$/')
            ->and($p->phone)->toMatch('/^\(\d{2}\) \d{4}-\d{4}$/')
            ->and($p->mobile)->toMatch('/^\(\d{2}\) 9\d{4}-\d{4}$/');
        $plain = FakeData::person(uf: 'SP', seed: 5, referenceDate: FAKE_DATA_REFERENCE);
        expect($plain->cpf)->toBe(preg_replace('/\D/', '', $p->cpf))
            ->and($plain->cep)->toMatch('/^\d{8}$/')
            ->and($plain->mobile)->toMatch('/^\d{11}$/');
    });

    it('builds the PIX key from the person', function () {
        foreach ([false, true] as $formatted) {
            for ($seed = 0; $seed < 20; $seed++) {
                $byCpf = FakeData::person(pix: 'cpf', seed: $seed, formatted: $formatted, referenceDate: FAKE_DATA_REFERENCE);
                $byEmail = FakeData::person(pix: 'email', seed: $seed, formatted: $formatted, referenceDate: FAKE_DATA_REFERENCE);
                $byPhone = FakeData::person(pix: 'phone', seed: $seed, formatted: $formatted, referenceDate: FAKE_DATA_REFERENCE);
                $byEvp = FakeData::person(pix: 'evp', seed: $seed, formatted: $formatted, referenceDate: FAKE_DATA_REFERENCE);
                expect($byCpf->pix?->toArray())->toBe(['type' => 'cpf', 'key' => preg_replace('/\D/', '', $byCpf->cpf)])
                    ->and($byEmail->pix?->toArray())->toBe(['type' => 'email', 'key' => $byEmail->email])
                    ->and($byPhone->pix?->toArray())->toBe(['type' => 'phone', 'key' => '+55' . preg_replace('/\D/', '', $byPhone->mobile)])
                    ->and($byEvp->pix?->type)->toBe('evp');
                foreach ([$byCpf, $byEmail, $byPhone, $byEvp] as $p) {
                    $result = Pix::validateValue($p->pix->key ?? '');
                    expect($result->valid)->toBeTrue()
                        ->and($result->meta?->keyType)->toBe($p->pix?->type);
                }
                expect(FakeData::person(seed: $seed, formatted: $formatted, referenceDate: FAKE_DATA_REFERENCE)->pix)->toBeNull();
            }
        }
    });

    it('takes today (UTC) as the reference date by default', function () {
        $today = gmdate('Y-m-d');
        expect(FakeData::person(seed: 1)->toArray())->toBe(FakeData::person(seed: 1, referenceDate: $today)->toArray())
            ->and(FakeData::company(seed: 1)->toArray())->toBe(FakeData::company(seed: 1, referenceDate: $today)->toArray())
            ->and(FakeData::vehicle(seed: 1)->toArray())->toBe(FakeData::vehicle(seed: 1, referenceDate: $today)->toArray())
            ->and(FakeData::paymentCard(seed: 1)->toArray())->toBe(FakeData::paymentCard(seed: 1, referenceDate: $today)->toArray());
    });

    it('rejects an unknown state with unknown_uf', function () {
        foreach (['XX', 'ZZ', 'S P', '', "\fSP", "S\u{a0}P", "\u{17f}p"] as $uf) {
            expect(fn () => FakeData::person(uf: $uf))->toThrow(ValidationException::class);
        }
        try {
            FakeData::person(uf: 'xx');
            $this->fail('no exception');
        } catch (ValidationException $e) {
            expect($e->reason)->toBe(ReasonCode::UnknownUf)
                ->and($e->normalized)->toBe('XX')
                ->and($e->document)->toBe('fake-data');
        }
    });

    it('rejects arguments out of range with an InvalidArgumentException', function () {
        expect(fn () => FakeData::person(sex: 'X'))->toThrow(InvalidArgumentException::class, "fake-data: sex must be 'F' or 'M', got \"X\"")
            ->and(fn () => FakeData::person(sex: 'm'))->toThrow(InvalidArgumentException::class)
            ->and(fn () => FakeData::person(minAge: 17))->toThrow(InvalidArgumentException::class, 'fake-data: ages must be integers from 18 to 100, got 17')
            ->and(fn () => FakeData::person(minAge: 101, maxAge: 101))->toThrow(InvalidArgumentException::class, 'got 101')
            ->and(fn () => FakeData::person(maxAge: 17))->toThrow(InvalidArgumentException::class, 'got 17')
            ->and(fn () => FakeData::person(maxAge: 101))->toThrow(InvalidArgumentException::class, 'fake-data: ages must be integers from 18 to 100, got 101')
            ->and(fn () => FakeData::person(minAge: 41, maxAge: 40))->toThrow(InvalidArgumentException::class, 'fake-data: minAge (41) is above maxAge (40)')
            ->and(fn () => FakeData::person(pix: 'cnpj'))->toThrow(InvalidArgumentException::class, "fake-data: pix must be 'cpf', 'email', 'phone' or 'evp', got \"cnpj\"")
            ->and(fn () => FakeData::person(seed: 9007199254740992))->toThrow(InvalidArgumentException::class, 'fake-data: the seed must be an integer from -9007199254740991 to 9007199254740991')
            ->and(fn () => FakeData::person(seed: PHP_INT_MIN))->toThrow(InvalidArgumentException::class)
            ->and(fn () => FakeData::person(referenceDate: '2026-1-01'))->toThrow(InvalidArgumentException::class, 'fake-data: the reference date must be a YYYY-MM-DD date from 1900 on, got "2026-1-01"')
            ->and(fn () => FakeData::person(referenceDate: '2026/01/01'))->toThrow(InvalidArgumentException::class, 'got "2026/01/01"')
            ->and(fn () => FakeData::person(referenceDate: '2026-01-01-01'))->toThrow(InvalidArgumentException::class)
            ->and(fn () => FakeData::person(referenceDate: '2026-ab-01'))->toThrow(InvalidArgumentException::class);
    });

    it('accepts the age bounds 18 and 100 and the largest seeds', function () {
        expect(FakeData::person(minAge: 18, maxAge: 18, referenceDate: FAKE_DATA_REFERENCE)->age)->toBe(18)
            ->and(FakeData::person(minAge: 100, maxAge: 100, referenceDate: FAKE_DATA_REFERENCE)->age)->toBe(100)
            ->and(FakeData::person(referenceDate: '1900-01-01')->age)->toBeGreaterThanOrEqual(18);
        foreach ([9007199254740991, -9007199254740991] as $seed) {
            fakeDataCheckPerson(FakeData::person(seed: $seed, referenceDate: FAKE_DATA_REFERENCE), FAKE_DATA_REFERENCE);
        }
    });
});

describe('FakeData::company()', function () {
    it('gives documents that pass their validators and agree with the state', function () {
        foreach (fakeDataSeeds() as $seed) {
            $alphanumeric = $seed % 2 === 0;
            $e = FakeData::company(alphanumeric: $alphanumeric, seed: $seed, referenceDate: FAKE_DATA_REFERENCE);
            $words = explode(' ', $e->tradeName);
            $surname = $words[count($words) - 1];
            $activity = null;
            foreach (Tables::ACTIVITIES as $candidate) {
                if ($e->tradeName === $candidate['trade'] . ' ' . $surname) {
                    $activity = $candidate;
                }
            }
            expect(Tables::SURNAMES)->toContain($surname)
                ->and($activity)->not->toBeNull()
                ->and(array_map(static fn (string $s): string => $surname . ' ' . ($activity['legal'] ?? '') . ' ' . $s, Tables::COMPANY_SUFFIXES))->toContain($e->legalName)
                ->and(Cnpj::isValidValue($e->cnpj))->toBeTrue()
                ->and(preg_match('/[A-Z]/', $e->cnpj) === 1)->toBe($alphanumeric)
                ->and(Ie::isValidValue($e->ie, $e->uf))->toBeTrue()
                ->and(Cep::isValidValue($e->cep))->toBeTrue()
                ->and(fakeDataCepInState($e->cep, $e->uf))->toBeTrue()
                ->and(Phone::infoValue($e->phone)?->type)->toBe('landline')
                ->and(Phone::infoValue($e->phone)?->uf)->toBe($e->uf)
                ->and($e->email)->toBe('contato@' . str_replace(' ', '-', fakeDataAscii($e->tradeName)) . '.example.com')
                ->and($e->email)->toMatch('/^contato@[a-z]+-[a-z]+\.example\.com$/')
                ->and($e->openingDate >= '1986-12-29')->toBeTrue()
                ->and($e->openingDate <= '2026-11-23')->toBeTrue();
        }
    });

    it('reaches both ends of the opening date range', function () {
        $dates = [];
        for ($seed = 0; $seed < 3000; $seed++) {
            $dates[] = FakeData::withSeed($seed, static fn (): string => FakeData::company(uf: 'SP', referenceDate: FAKE_DATA_REFERENCE)->openingDate);
        }
        sort($dates);
        expect($dates[0] >= '1986-12-29')->toBeTrue()
            ->and($dates[count($dates) - 1] <= '2026-11-23')->toBeTrue();
    });

    it('keeps the state asked for, masks when formatted and draws without a seed', function () {
        foreach (Tables::UFS as $uf) {
            $e = FakeData::company(uf: $uf, formatted: true, referenceDate: FAKE_DATA_REFERENCE);
            expect($e->uf)->toBe($uf)
                ->and(Ie::isValidValue($e->ie, $uf))->toBeTrue()
                ->and($e->cnpj)->toMatch('/^\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}$/')
                ->and($e->cep)->toMatch('/^\d{5}-\d{3}$/')
                ->and($e->phone)->toMatch('/^\(\d{2}\) \d{4}-\d{4}$/');
        }
        expect(FakeData::company()->cnpj)->toMatch('/^\d{14}$/');
    });

    it('rejects an unknown state and a bad reference date', function () {
        expect(fn () => FakeData::company(uf: 'XX'))->toThrow(ValidationException::class)
            ->and(fn () => FakeData::company(referenceDate: '1899-12-31'))->toThrow(InvalidArgumentException::class);
    });
});

describe('FakeData::vehicle()', function () {
    it('gives a valid plate and RENAVAM and a model year around the reference year', function () {
        $years = [];
        foreach (fakeDataSeeds() as $seed) {
            $oldPlate = $seed % 3 === 0;
            $v = FakeData::vehicle(oldPlate: $oldPlate, seed: $seed, referenceDate: FAKE_DATA_REFERENCE);
            $licensePlate = LicensePlate::validateValue($v->licensePlate);
            expect($licensePlate->valid)->toBeTrue()
                ->and($licensePlate->meta?->pattern)->toBe($oldPlate ? 'old' : 'mercosul')
                ->and(Renavam::isValidValue($v->renavam))->toBeTrue()
                ->and($v->modelYear)->toBeGreaterThanOrEqual(2006)
                ->and($v->modelYear)->toBeLessThanOrEqual(2027);
            $years[] = $v->modelYear;
        }
        expect(min($years))->toBe(2006)
            ->and(max($years))->toBe(2027);
    });

    it('masks the plate when formatted and draws without a seed', function () {
        expect(FakeData::vehicle(oldPlate: true, seed: 1, formatted: true)->licensePlate)->toMatch('/^[A-Z]{3}-\d{4}$/')
            ->and(FakeData::vehicle()->licensePlate)->toMatch('/^[A-Z]{3}\d[A-Z]\d{2}$/');
    });
});

describe('FakeData::paymentCard()', function () {
    it('gives a number of the brand that passes Luhn and a future expiry', function () {
        $brands = ['visa', 'mastercard', 'amex', 'elo', 'hipercard'];
        $months = [];
        $years = [];
        foreach (fakeDataSeeds() as $seed) {
            $brand = $brands[abs($seed) % count($brands)];
            $c = FakeData::paymentCard(brand: $brand, seed: $seed, referenceDate: FAKE_DATA_REFERENCE);
            $result = PaymentCard::validateValue($c->number);
            expect($result->valid)->toBeTrue()
                ->and($result->meta?->brand)->toBe($brand)
                ->and($c->brand)->toBe($brand)
                ->and($c->expiry)->toMatch('/^(0[1-9]|1[0-2])\/(2[7-9]|3[0-4])$/');
            $months[substr($c->expiry, 0, 2)] = true;
            $years[substr($c->expiry, 3)] = true;
        }
        ksort($years);
        expect($months)->toHaveCount(12)
            ->and(array_map('strval', array_keys($years)))->toBe(['27', '28', '29', '30', '31', '32', '33', '34']);
    });

    it('defaults to Visa, masks when formatted, pads the year and rejects other brands', function () {
        expect(FakeData::paymentCard()->brand)->toBe('visa')
            ->and(FakeData::paymentCard(formatted: true)->number)->toMatch('/^4\d{3} \d{4} \d{4} \d{4}$/')
            ->and(FakeData::paymentCard(seed: 1, referenceDate: '2099-01-01')->expiry)->toMatch('/^\d{2}\/0\d$/')
            ->and(fn () => FakeData::paymentCard(brand: 'diners'))->toThrow(InvalidArgumentException::class);
    });
});

describe('FakeData::withSeed()', function () {
    it('gives the same data for the same seed and other data for another seed', function () {
        $draw = static fn (): array => [
            FakeData::person()->toArray(),
            FakeData::company()->toArray(),
            FakeData::vehicle()->toArray(),
            FakeData::paymentCard()->toArray(),
        ];
        $a = FakeData::withSeed(42, $draw);
        expect(FakeData::withSeed(42, $draw))->toBe($a)
            ->and(FakeData::withSeed(43, $draw))->not->toBe($a);
    });

    it('puts the source back afterwards, even when the callback throws', function () {
        $first = FakeData::withSeed(5, static fn (): int => Random::randomInt(0, 4294967295));
        $second = FakeData::withSeed(5, static fn (): array => [Random::randomInt(0, 4294967295), Random::randomInt(0, 4294967295)])[1];
        expect(fn () => FakeData::withSeed(5, static function (): never {
            throw new RuntimeException('boom');
        }))->toThrow(RuntimeException::class, 'boom');
        // Se a semente ficasse, o próximo sorteio seria o primeiro número da semente 5.
        expect(Random::randomInt(0, 4294967295))->not->toBe($first);
        FakeData::withSeed(5, static fn (): int => Random::randomInt(0, 4294967295));
        // Se a semente ficasse, o próximo sorteio seria o segundo número da semente 5.
        expect(Random::randomInt(0, 4294967295))->not->toBe($second);
    });

    it('puts back a source installed outside it, as TypeScript puts back Math.random', function () {
        Random::useSource(static fn (int $min, int $max): int => $max);
        FakeData::withSeed(5, static fn (): int => Random::randomInt(0, 9));
        expect(Random::randomInt(0, 9))->toBe(9);
        expect(fn () => FakeData::withSeed(5, static function (): never {
            throw new RuntimeException('boom');
        }))->toThrow(RuntimeException::class, 'boom');
        expect(Random::randomInt(0, 7))->toBe(7);
    });

    it('lets a seeded call inside go on with the outer sequence afterwards', function () {
        $outer = FakeData::withSeed(9, static fn (): array => [
            FakeData::paymentCard()->toArray(),
            FakeData::paymentCard(seed: 3)->toArray(),
            FakeData::paymentCard(seed: 4)->toArray(),
            FakeData::paymentCard()->toArray(),
        ]);
        $plain = FakeData::withSeed(9, static fn (): array => [FakeData::paymentCard()->toArray(), FakeData::paymentCard()->toArray()]);
        expect($outer[1])->toBe(FakeData::paymentCard(seed: 3)->toArray())
            ->and($outer[2])->toBe(FakeData::paymentCard(seed: 4)->toArray())
            ->and([$outer[0], $outer[3]])->toBe($plain);
    });

    it('turns a seed into numbers within the range asked for', function () {
        $values = FakeData::withSeed(7, static fn (): array => array_map(static fn (): int => Random::randomInt(-3, 3), range(1, 1000)));
        expect(min($values))->toBe(-3)
            ->and(max($values))->toBe(3);
    });

    it('checks the seed', function () {
        expect(fn () => FakeData::withSeed(-9007199254740992, static fn (): int => 1))->toThrow(InvalidArgumentException::class);
    });
});

describe('Tables', function () {
    it('fold every accented letter of the names into ASCII', function () {
        $names = [...Tables::FIRST_NAMES['F'], ...Tables::FIRST_NAMES['M'], ...Tables::SURNAMES, ...array_column(Tables::ACTIVITIES, 'trade')];
        foreach ($names as $name) {
            $folded = strtr(strtolower($name), Tables::FOLD);
            expect($folded)->toMatch('/^[a-z ]+$/')
                ->and($folded)->toBe(fakeDataAscii($name));
        }
    });

    it('cover every state', function () {
        $states = array_keys(Tables::CEP_RANGES);
        sort($states);
        $codes = array_keys(Tables::TITULO_UF_CODES);
        sort($codes);
        expect($states)->toBe(Tables::UFS)
            ->and($codes)->toBe(Tables::UFS)
            ->and(array_unique(Tables::TITULO_UF_CODES))->toHaveCount(27);
    });
});
