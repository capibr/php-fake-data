<p align="center">
  <a href="https://capibr.github.io/bibliotecas/fake-data"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="96" alt="Capi, a capivara da Capibr"></a>
</p>

<h1 align="center">capibr/fake-data</h1>

<p align="center">
  <strong>Dados de teste coerentes do Brasil para PHP.</strong><br>
  Offline, sem dependências de terceiros e com a mesma API em TypeScript, Python e Java.
</p>

<p align="center">
  <a href="https://packagist.org/packages/capibr/fake-data"><img src="https://img.shields.io/packagist/v/capibr/fake-data?style=flat-square&color=1F9D55&label=packagist" alt="Versão no Packagist"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/capibr/br/ci.yml?branch=main&style=flat-square&label=CI" alt="CI"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/cobertura-100%25-1F9D55?style=flat-square" alt="Cobertura 100%"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/packagist/dependency-v/capibr/fake-data/php?style=flat-square&color=15402A&label=php" alt="PHP"></a>
  <a href="https://github.com/capibr/br/blob/main/packages/php/fake-data/LICENSE"><img src="https://img.shields.io/badge/licen%C3%A7a-MIT-0E2A1B?style=flat-square" alt="Licença MIT"></a>
</p>

<p align="center">
  <a href="https://capibr.github.io/bibliotecas/fake-data"><b>Documentação</b></a> ·
  <a href="https://capibr.github.io/ferramentas/#fake-data">Testar no navegador</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/js/fake-data">TypeScript</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/python/fake-data">Python</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/java/fake-data">Java</a>
</p>

<br>

Gera pessoa, empresa, veículo e cartão com documentos que passam na validação dos próprios pacotes
Capibr e que combinam entre si (o título de eleitor, o CEP, o DDD e a Inscrição Estadual são da
mesma UF). Com uma semente, a mesma chamada devolve os mesmos dados em todas as linguagens.

> Os dados são fictícios e servem só para testes, exemplos e desenvolvimento. Um número gerado
> pode coincidir com o de uma pessoa ou empresa real: não use os dados para se passar por
> ninguém nem em cadastros reais.

## Instalação

```sh
composer require capibr/fake-data
```

PHP 8.3 ou mais recente. Depende de
[`capibr/core`](https://github.com/capibr/br/tree/main/packages/php/core) e dos pacotes dos
documentos que
gera (`cpf`, `cnpj`, `ie`, `rg`, `cnh`, `titulo-eleitor`, `pis`, `cns`, `cep`, `ddd`,
`phone`, `pix`, `license-plate`, `renavam` e `payment-card`).

## Uso

Os geradores são métodos estáticos de `FakeData`, com as opções como argumentos nomeados. Cada
um devolve um objeto somente leitura com propriedades públicas e um `toArray()`.

```php
use Capibr\FakeData\FakeData;

$person = FakeData::person(uf: 'MT', pix: 'email', seed: 42, formatted: true, referenceDate: '2026-12-23');
$person->name;          // 'Rodrigo Teixeira Marques'
$person->birthDate;     // '1997-07-04'
$person->age;           // 29
$person->cpf;           // '268.428.731-77'
$person->tituloEleitor; // '481722521813' (18, o código de MT, nas posições 9 e 10)
$person->cep;           // '78801-452' (dentro da faixa de CEP de MT)
$person->mobile;        // '(65) 99176-2416' (DDD de MT)
$person->email;         // 'rodrigo.marques40@example.com'
$person->pix?->key;     // 'rodrigo.marques40@example.com'
$person->toArray();     // os mesmos campos, na ordem do objeto TypeScript

FakeData::company(uf: 'SP', seed: 42, formatted: true, referenceDate: '2026-12-23')->cnpj; // '61.526.842/8731-70'
FakeData::company(uf: 'SP', alphanumeric: true)->cnpj;   // um CNPJ alfanumérico
FakeData::vehicle(seed: 42, referenceDate: '2026-12-23')->licensePlate; // 'PLW6E52'
FakeData::vehicle(oldPlate: true, formatted: true)->licensePlate;       // placa no padrão antigo, como 'PLW-6152'
FakeData::paymentCard(brand: 'mastercard', seed: 42, formatted: true, referenceDate: '2026-12-23')->number;
// '5348 6152 6842 8732'
```

Sem `seed`, cada chamada sorteia dados novos. Sem `referenceDate`, as idades e as datas contam
a partir de hoje (UTC).

### Mesma semente, mesmos dados

Com `seed`, o resultado não muda entre execuções nem entre linguagens: a mesma chamada com as
mesmas opções devolve os mesmos dados em todas as linguagens (`toArray()` é igual ao objeto
TypeScript). Para que ele também não mude com o passar dos dias, passe `referenceDate` junto.

Para gerar vários registros a partir de uma semente só, use `FakeData::withSeed()`:

```php
[$cliente, $outroCliente, $fornecedor] = FakeData::withSeed(7, fn () => [
    FakeData::person(referenceDate: '2026-12-23'),
    FakeData::person(referenceDate: '2026-12-23'),
    FakeData::company(referenceDate: '2026-12-23'),
]);
```

Dentro de `withSeed()` todo sorteio dos geradores Capibr segue a sequência da semente, inclusive
`generate()` dos outros pacotes (`FakeData::withSeed(1, fn () => Cpf::generate())` sempre dá o
mesmo CPF). Isso funciona trocando a fonte de números de `Capibr\Core\Support\Random` enquanto
a função roda; no fim ela volta a ser a de antes (a de um `withSeed()` de fora, ou a padrão),
mesmo se a função lançar exceção. Uma fonte que um teste instalou com `Random::useSource()` não
é restaurada. Uma chamada com `seed` dentro de `withSeed()` usa a própria semente e, depois
dela, a sequência de fora continua de onde parou.

A sequência é a Mulberry32, que não é criptográfica: serve para dados de teste, não para
segredos.

## API

| Gerador                   | Devolve           | Propriedades                                                                                                                         |
| ------------------------- | ----------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `FakeData::person()`      | `Person`          | `name`, `sex`, `birthDate`, `age`, `cpf`, `rg`, `cnh`, `tituloEleitor`, `pis`, `cns`, `uf`, `cep`, `phone`, `mobile`, `email`, `pix` |
| `FakeData::company()`     | `Company`         | `legalName` (razão social), `tradeName` (nome fantasia), `cnpj`, `ie`, `uf`, `openingDate`, `cep`, `phone`, `email`                  |
| `FakeData::vehicle()`     | `Vehicle`         | `licensePlate`, `renavam`, `modelYear`                                                                                               |
| `FakeData::paymentCard()` | `TestPaymentCard` | `number`, `brand`, `expiry`                                                                                                          |

`pix` é um `PixKey` (`type` e `key`) ou `null`.

O que combina com o quê:

- **UF**: o título de eleitor traz o código da UF nas posições 9 e 10; o CEP fica dentro das
  faixas que os Correios atribuem à UF; o fixo e o celular usam um DDD cuja UF é a pedida (o 61
  é do DF, embora alcance municípios de Goiás); a IE da empresa é válida para a UF.
- **Idade**: `age` é a idade completa em `referenceDate`, e `birthDate` cai num dia qualquer
  dessa faixa (29 de fevereiro incluído).
- **E-mail**: vem do nome, sem acentos, num domínio reservado para documentação e testes
  (`example.com`, `example.net` e `example.org`, RFC 2606), que nunca entrega mensagem a
  ninguém. O da empresa usa um subdomínio de `example.com`.
- **PIX**: com `pix`, a chave sai dos dados da própria pessoa: o CPF sem máscara, o e-mail, o
  celular com `+55` ou uma chave aleatória (EVP).

Cada documento passa no `isValidValue()` do seu pacote, e os testes conferem isso para centenas
de sementes. O RG tem só o formato de um RG (9 dígitos), porque nenhum estado publica a regra
do dígito verificador; o CEP está na faixa da UF, mas não é conferido no cadastro de
logradouros.

### Opções

Todas são opcionais.

| Argumento       | Geradores           | Padrão       | O que faz                                                                                    |
| --------------- | ------------------- | ------------ | -------------------------------------------------------------------------------------------- |
| `seed`          | todos               | sorteio novo | Inteiro de -(2^53 - 1) a 2^53 - 1: mesma semente, mesmos dados, em todas as linguagens       |
| `formatted`     | todos               | `false`      | Documentos com máscara saem mascarados (CPF, CNPJ, PIS, CNS, CEP, telefones, placa e cartão) |
| `referenceDate` | todos               | hoje (UTC)   | Dia (`YYYY-MM-DD`, de 1900 em diante) de onde contam idade, abertura, ano e validade         |
| `uf`            | `person`, `company` | sorteada     | Sigla da UF, maiúsculas ou minúsculas                                                        |
| `sex`           | `person`            | sorteado     | `'F'` ou `'M'`                                                                               |
| `minAge`        | `person`            | `18`         | Idade mínima, de 18 a 100                                                                    |
| `maxAge`        | `person`            | `80`         | Idade máxima, de 18 a 100 e não menor que `minAge`                                           |
| `pix`           | `person`            | sem chave    | `'cpf'`, `'email'`, `'phone'` ou `'evp'`                                                     |
| `alphanumeric`  | `company`           | `false`      | CNPJ alfanumérico                                                                            |
| `oldPlate`      | `vehicle`           | `false`      | Placa no padrão antigo (ABC1234) em vez do Mercosul (ABC1D23)                                |
| `brand`         | `paymentCard`       | `'visa'`     | `'visa'`, `'mastercard'`, `'amex'`, `'elo'` ou `'hipercard'`                                 |

Uma UF que não existe lança `Capibr\Core\Exceptions\ValidationException` com o motivo
`unknown_uf`; os outros argumentos fora do intervalo lançam `InvalidArgumentException`.

A UF segue a regra de todos os pacotes Capibr (`Uf::normalize()` do `capibr/core`): das pontas saem
só espaço, tabulação, quebra de linha, retorno de carro, NUL e tabulação vertical (o que o `trim()`
do PHP tira), só as letras ASCII mudam de caixa e o resultado precisa ser uma das 27 UFs. Assim
`' sp '` vale `'SP'`, mas `'S P'`, uma sigla com espaço sem quebra (U+00A0) e `'ＳＰ'` (letras de
largura total) não valem.

O RG, a CNH, o título de eleitor, o RENAVAM e a IE não têm máscara oficial e saem sempre só com
dígitos. A data de nascimento e a de abertura saem sempre em `YYYY-MM-DD`; a validade do cartão,
em `MM/AA`. O ano do modelo vai de 20 anos antes do ano de referência até o ano seguinte; a
abertura da empresa, de 30 dias a uns 40 anos antes da data de referência; a validade do
cartão, de 1 a 8 anos depois.

## Nomes e listas

Os nomes, sobrenomes, ramos de atividade e terminações da razão social vêm de listas curtas
escritas para este pacote, com nomes comuns no Brasil separados por sexo. São ilustrativos: não
são estatística, não seguem a frequência real dos nomes e não vêm de nenhuma base de terceiros.
Os veículos não têm marca nem modelo.

## Cartão

`FakeData::paymentCard()` serve só para testes: o número é de uma bandeira e passa no algoritmo de
Luhn, mas nenhum emissor o criou, então não paga nada. Use-o apenas onde um teste precisa de um
número bem formado. Não há nome do titular nem código de segurança.

## Fontes

- Faixas de CEP por UF: as faixas que os Correios atribuem a cada estado (os cinco primeiros
  dígitos), em `src/Tables.php`.
- Código da UF no título de eleitor: Resolução TSE nº 23.659/2021, art. 36 (01 SP a 27 TO; o 28,
  ZZ, é do eleitor no exterior e não é usado aqui).
- Domínios de e-mail: RFC 2606, seção 3 (`example.com`, `example.net`, `example.org`).
- As regras de cada documento estão nos READMEs dos pacotes de cada um.

## Licença

[MIT](https://github.com/capibr/br/blob/main/packages/php/fake-data/LICENSE) · Parte da
[Capibr](https://github.com/capibr), ferramentas abertas para o que só existe no Brasil.
