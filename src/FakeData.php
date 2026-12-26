<?php

declare(strict_types=1);

namespace Capibr\FakeData;

use Capibr\Cep\Cep;
use Capibr\Cnh\Cnh;
use Capibr\Cnpj\Cnpj;
use Capibr\Cns\Cns;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Exceptions\ValidationException;
use Capibr\Core\Support\Random;
use Capibr\Core\Support\Uf;
use Capibr\Cpf\Cpf;
use Capibr\Ddd\Ddd;
use Capibr\Ie\Ie;
use Capibr\LicensePlate\LicensePlate;
use Capibr\PaymentCard\PaymentCard;
use Capibr\Phone\Phone;
use Capibr\Pis\Pis;
use Capibr\Pix\Pix;
use Capibr\Renavam\Renavam;
use Capibr\Rg\Rg;
use Capibr\TituloEleitor\TituloEleitor;

/**
 * Dados fictícios coerentes para testes: pessoas, empresas, veículos e cartões de pagamento
 * cujos documentos passam na validação do próprio pacote e concordam com o estado escolhido.
 *
 * Todo gerador aceita $seed (mesma semente, mesmos dados, em todas as linguagens),
 * $formatted (os documentos com máscara vêm com máscara) e $referenceDate (o dia a partir do
 * qual datas e idades são contadas, YYYY-MM-DD; hoje em UTC quando null).
 *
 * Equivalentes no TypeScript (pacote `@capibr/fake-data`):
 *
 * | PHP                          | TypeScript           |
 * | ---------------------------- | -------------------- |
 * | `FakeData::person(...)`      | `person({...})`      |
 * | `FakeData::company(...)`     | `company({...})`     |
 * | `FakeData::vehicle(...)`     | `vehicle({...})`     |
 * | `FakeData::paymentCard(...)` | `paymentCard({...})` |
 * | `FakeData::withSeed($s, $f)` | `withSeed(s, f)`     |
 *
 * @api
 */
final class FakeData
{
    private const PERSON_PIX_TYPES = ['cpf', 'email', 'phone', 'evp'];

    /**
     * Uma pessoa fictícia: nome, sexo, data de nascimento e idade, CPF, RG, CNH, título de
     * eleitor do estado, PIS, CNS, CEP dentro das faixas do estado, telefone fixo e celular com
     * DDD do estado, e-mail num domínio reservado e, quando pedida, uma chave PIX montada a
     * partir dos mesmos dados. Todo documento passa na validação do próprio pacote.
     *
     * @param string|null $uf Estado de residência (sigla da UF em qualquer caixa, com o que trim()
     *                        remove permitido nas pontas); sorteado quando null.
     * @param string|null $sex 'F' ou 'M'; sorteado quando null.
     * @param int $minAge Idade mínima (18 a 100).
     * @param int $maxAge Idade máxima (18 a 100, não menor que $minAge).
     * @param string|null $pix Tipo de chave PIX a incluir ('cpf', 'email', 'phone' ou 'evp');
     *                         nenhuma quando null.
     *
     * @throws ValidationException (motivo unknown_uf) Quando $uf não é um estado brasileiro.
     * @throws \InvalidArgumentException Quando outro argumento está fora do intervalo.
     */
    public static function person(
        ?string $uf = null,
        ?string $sex = null,
        int $minAge = 18,
        int $maxAge = 80,
        ?string $pix = null,
        ?int $seed = null,
        bool $formatted = false,
        ?string $referenceDate = null,
    ): Person {
        if ($sex !== null && $sex !== 'F' && $sex !== 'M') {
            throw new \InvalidArgumentException("fake-data: sex must be 'F' or 'M', got \"{$sex}\"");
        }
        self::checkAge($minAge);
        self::checkAge($maxAge);
        if ($minAge > $maxAge) {
            throw new \InvalidArgumentException("fake-data: minAge ({$minAge}) is above maxAge ({$maxAge})");
        }
        if ($pix !== null && !in_array($pix, self::PERSON_PIX_TYPES)) {
            throw new \InvalidArgumentException(
                "fake-data: pix must be 'cpf', 'email', 'phone' or 'evp', got \"{$pix}\"",
            );
        }
        $reference = self::referenceDay($referenceDate);

        return self::seeded($seed, static function () use ($uf, $sex, $minAge, $maxAge, $pix, $formatted, $reference): Person {
            $uf = self::resolveUf($uf);
            $sex ??= Random::randomInt(0, 1) === 0 ? 'F' : 'M';
            $firstName = self::pick(Tables::FIRST_NAMES[$sex]);
            $middle = Random::randomInt(0, count(Tables::SURNAMES) - 1);
            $last = Random::randomInt(0, count(Tables::SURNAMES) - 2);
            if ($last >= $middle) {
                $last++;
            }
            $lastName = Tables::SURNAMES[$last];

            $age = Random::randomInt($minAge, $maxAge);
            $latest = Dates::minusYears($reference, $age);
            $earliest = Dates::minusYears($reference, $age + 1) + 1;
            $birth = $earliest + Random::randomInt(0, $latest - $earliest);

            $cpf = Cpf::generate($formatted);
            $rg = Rg::generate();
            $cnh = Cnh::generate();
            $tituloEleitor = self::tituloEleitorFor($uf);
            $pis = Pis::generate($formatted);
            $cns = Cns::generate($formatted);
            $cep = self::cepFor($uf, $formatted);
            $ddd = self::pick(self::dddsOf($uf));
            $phone = Phone::generate('landline', $ddd, $formatted);
            $mobile = Phone::generate('mobile', $ddd, $formatted);
            $email = self::fold($firstName) . '.' . self::fold($lastName) . Random::randomInt(10, 99)
                . '@' . self::pick(Tables::EMAIL_DOMAINS);

            $pixKey = $pix === null ? null : new PixKey($pix, match ($pix) {
                'cpf' => Cpf::stripValue($cpf),
                'email' => $email,
                'phone' => '+55' . Phone::stripValue($mobile),
                default => Pix::generate('evp'),
            });

            return new Person(
                name: $firstName . ' ' . Tables::SURNAMES[$middle] . ' ' . $lastName,
                sex: $sex,
                birthDate: Dates::toIso($birth),
                age: $age,
                cpf: $cpf,
                rg: $rg,
                cnh: $cnh,
                tituloEleitor: $tituloEleitor,
                pis: $pis,
                cns: $cns,
                uf: $uf,
                cep: $cep,
                phone: $phone,
                mobile: $mobile,
                email: $email,
                pix: $pixKey,
            );
        });
    }

    /**
     * Uma empresa fictícia: razão social e nome fantasia, CNPJ (numérico ou alfanumérico),
     * Inscrição Estadual válida para o estado, data de abertura, CEP e telefone fixo do estado e
     * um e-mail num subdomínio de example.com.
     *
     * @param string|null $uf Estado da sede (sigla da UF em qualquer caixa, com o que trim()
     *                        remove permitido nas pontas); sorteado quando null.
     * @param bool $alphanumeric Quando true, o CNPJ é alfanumérico.
     *
     * @throws ValidationException (motivo unknown_uf) Quando $uf não é um estado brasileiro.
     * @throws \InvalidArgumentException Quando outro argumento está fora do intervalo.
     */
    public static function company(
        ?string $uf = null,
        bool $alphanumeric = false,
        ?int $seed = null,
        bool $formatted = false,
        ?string $referenceDate = null,
    ): Company {
        $reference = self::referenceDay($referenceDate);

        return self::seeded($seed, static function () use ($uf, $alphanumeric, $formatted, $reference): Company {
            $uf = self::resolveUf($uf);
            $surname = self::pick(Tables::SURNAMES);
            $activity = self::pick(Tables::ACTIVITIES);
            $legalName = $surname . ' ' . $activity['legal'] . ' ' . self::pick(Tables::COMPANY_SUFFIXES);
            $tradeName = $activity['trade'] . ' ' . $surname;
            $cnpj = Cnpj::generate($formatted, $alphanumeric);
            $ie = Ie::generate($uf);
            $openingDate = Dates::toIso($reference - Random::randomInt(30, 14600));
            $cep = self::cepFor($uf, $formatted);
            $phone = Phone::generate('landline', self::pick(self::dddsOf($uf)), $formatted);

            return new Company(
                legalName: $legalName,
                tradeName: $tradeName,
                cnpj: $cnpj,
                ie: $ie,
                uf: $uf,
                openingDate: $openingDate,
                cep: $cep,
                phone: $phone,
                email: 'contato@' . str_replace(' ', '-', self::fold($tradeName)) . '.example.com',
            );
        });
    }

    /**
     * Um veículo fictício: placa (layout Mercosul ou antigo), RENAVAM e ano do modelo.
     *
     * @param bool $oldPlate Quando true, a placa usa o layout antigo (ABC1234) em vez do
     *                       Mercosul (ABC1D23).
     *
     * @throws \InvalidArgumentException Quando um argumento está fora do intervalo.
     */
    public static function vehicle(
        bool $oldPlate = false,
        ?int $seed = null,
        bool $formatted = false,
        ?string $referenceDate = null,
    ): Vehicle {
        $year = Dates::yearOf(self::referenceDay($referenceDate));

        return self::seeded($seed, static fn (): Vehicle => new Vehicle(
            licensePlate: LicensePlate::generate($formatted, $oldPlate),
            renavam: Renavam::generate(),
            modelYear: Random::randomInt($year - 20, $year + 1),
        ));
    }

    /**
     * Um cartão de pagamento fictício para testes: um número da bandeira que passa no Luhn e uma
     * validade. Nenhum emissor o criou, então não paga nada; use-o só onde um teste precisa de um
     * número bem formado.
     *
     * @param 'visa'|'mastercard'|'amex'|'elo'|'hipercard' $brand
     *
     * @throws \InvalidArgumentException Quando $brand não é uma bandeira aceita ou outro
     *                                   argumento está fora do intervalo.
     */
    public static function paymentCard(
        string $brand = 'visa',
        ?int $seed = null,
        bool $formatted = false,
        ?string $referenceDate = null,
    ): TestPaymentCard {
        $year = Dates::yearOf(self::referenceDay($referenceDate));

        return self::seeded($seed, static function () use ($brand, $formatted, $year): TestPaymentCard {
            $number = PaymentCard::generate($brand, $formatted);
            $month = str_pad((string) Random::randomInt(1, 12), 2, '0', STR_PAD_LEFT);
            $expiryYear = str_pad((string) (($year + Random::randomInt(1, 8)) % 100), 2, '0', STR_PAD_LEFT);

            return new TestPaymentCard($number, $brand, $month . '/' . $expiryYear);
        });
    }

    /**
     * Roda $fn com todo sorteio dos geradores da Capibr tirado da sequência de $seed, para que a
     * mesma semente dê os mesmos dados em todas as linguagens. A fonte de números de
     * {@see Random} é trocada enquanto $fn roda e a que havia antes volta depois, mesmo quando
     * $fn lança exceção (inclusive a de `CapibrProvider::withFaker()` ou a que um teste
     * instalou com Random::useSource()).
     *
     * @template T
     *
     * @param \Closure(): T $fn
     * @return T
     *
     * @throws \InvalidArgumentException Quando $seed não está dentro de ±(2^53 - 1).
     */
    public static function withSeed(int $seed, \Closure $fn): mixed
    {
        return Seed::run($seed, $fn);
    }

    /**
     * Roda $fn com os sorteios de $seed, ou com sorteios novos quando não há semente.
     *
     * @template T
     *
     * @param \Closure(): T $fn
     * @return T
     */
    private static function seeded(?int $seed, \Closure $fn): mixed
    {
        return $seed === null ? $fn() : Seed::run($seed, $fn);
    }

    /**
     * Um item de $list, sorteado.
     *
     * @template T
     *
     * @param list<T> $list
     * @return T
     */
    private static function pick(array $list): mixed
    {
        return $list[Random::randomInt(0, count($list) - 1)];
    }

    /** O dia a partir do qual as datas são contadas: a data ISO informada, ou hoje. */
    private static function referenceDay(?string $value): int
    {
        return $value === null ? Dates::today() : Dates::parse($value);
    }

    /** O estado informado, já verificado, ou um sorteado. */
    private static function resolveUf(?string $uf): string
    {
        if ($uf === null) {
            return self::pick(Tables::UFS);
        }
        // A regra de UF de todos os pacotes; o erro traz o valor dado com as letras ASCII em
        // maiúscula (strtoupper() só muda essas), como o lado TypeScript.
        return Uf::normalize($uf)
            ?? throw new ValidationException('fake-data', ReasonCode::UnknownUf, strtoupper($uf));
    }

    /** Forma ASCII em minúsculas de um nome das tabelas, para endereços de e-mail. */
    private static function fold(string $value): string
    {
        return strtr(strtolower($value), Tables::FOLD);
    }

    /** Um CEP dentro das faixas de $uf: cada prefixo de cinco dígitos das faixas tem a mesma chance. */
    private static function cepFor(string $uf, bool $formatted): string
    {
        $ranges = Tables::CEP_RANGES[$uf];
        $total = 0;
        foreach ($ranges as [$low, $high]) {
            $total += $high - $low + 1;
        }
        $offset = Random::randomInt(0, $total - 1);
        foreach ($ranges as [$low, $high]) {
            if ($offset <= $high - $low) {
                break;
            }
            $offset -= $high - $low + 1;
        }
        $cep = str_pad((string) ($low + $offset), 5, '0', STR_PAD_LEFT) . Random::randomDigits(3);

        return $formatted ? Cep::formatValue($cep) : $cep;
    }

    /**
     * Os DDDs cujo estado próprio é $uf (o 61 pertence ao DF, embora alcance Goiás também).
     *
     * @return list<string>
     */
    private static function dddsOf(string $uf): array
    {
        $codes = [];
        foreach (Ddd::all() as $entry) {
            if ($entry->uf === $uf) {
                $codes[] = $entry->ddd;
            }
        }

        return $codes;
    }

    /** Um título de eleitor emitido em $uf: sorteia títulos até um trazer o código do estado. */
    private static function tituloEleitorFor(string $uf): string
    {
        $code = Tables::TITULO_UF_CODES[$uf];
        do {
            $tituloEleitor = TituloEleitor::generate();
        } while (substr($tituloEleitor, 8, 2) !== $code);

        return $tituloEleitor;
    }

    private static function checkAge(int $age): void
    {
        if ($age < 18 || $age > 100) {
            throw new \InvalidArgumentException("fake-data: ages must be integers from 18 to 100, got {$age}");
        }
    }
}
