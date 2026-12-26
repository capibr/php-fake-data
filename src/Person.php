<?php

declare(strict_types=1);

namespace Capibr\FakeData;

/**
 * Uma pessoa fictícia cujos documentos concordam entre si e com o estado.
 *
 * Espelha o formato `Person` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class Person
{
    /**
     * @param string $sex 'F' ou 'M'.
     * @param string $birthDate YYYY-MM-DD.
     * @param int $age Idade em anos completos na data de referência.
     * @param string $rg Só o formato de um RG: nenhum estado publica dígito verificador que possa
     *                   ser confirmado.
     * @param string $tituloEleitor Traz o código de $uf nas posições 9 e 10.
     * @param string $cep Dentro das faixas de CEP de $uf.
     * @param string $phone Telefone fixo com DDD de $uf.
     * @param string $mobile Celular com o mesmo DDD.
     * @param string $email Montado a partir do nome, num domínio reservado para testes.
     */
    public function __construct(
        public string $name,
        public string $sex,
        public string $birthDate,
        public int $age,
        public string $cpf,
        public string $rg,
        public string $cnh,
        public string $tituloEleitor,
        public string $pis,
        public string $cns,
        public string $uf,
        public string $cep,
        public string $phone,
        public string $mobile,
        public string $email,
        public ?PixKey $pix,
    ) {
    }

    /**
     * Os campos na ordem do objeto TypeScript, com a chave PIX como array.
     *
     * @return array{name: string, sex: string, birthDate: string, age: int, cpf: string, rg: string, cnh: string, tituloEleitor: string, pis: string, cns: string, uf: string, cep: string, phone: string, mobile: string, email: string, pix: array{type: string, key: string}|null}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'sex' => $this->sex,
            'birthDate' => $this->birthDate,
            'age' => $this->age,
            'cpf' => $this->cpf,
            'rg' => $this->rg,
            'cnh' => $this->cnh,
            'tituloEleitor' => $this->tituloEleitor,
            'pis' => $this->pis,
            'cns' => $this->cns,
            'uf' => $this->uf,
            'cep' => $this->cep,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'pix' => $this->pix?->toArray(),
        ];
    }
}
