<?php

declare(strict_types=1);

namespace Capibr\FakeData;

/**
 * Uma empresa fictícia cujos documentos concordam entre si e com o estado.
 *
 * Espelha o formato `Company` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class Company
{
    /**
     * @param string $legalName Razão social.
     * @param string $tradeName Nome fantasia.
     * @param string $ie Inscrição Estadual válida para $uf, sem máscara.
     * @param string $openingDate YYYY-MM-DD, de 30 dias a cerca de 40 anos antes da data de
     *                            referência.
     * @param string $email Num subdomínio de example.com, reservado para testes.
     */
    public function __construct(
        public string $legalName,
        public string $tradeName,
        public string $cnpj,
        public string $ie,
        public string $uf,
        public string $openingDate,
        public string $cep,
        public string $phone,
        public string $email,
    ) {
    }

    /**
     * Os campos na ordem do objeto TypeScript.
     *
     * @return array{legalName: string, tradeName: string, cnpj: string, ie: string, uf: string, openingDate: string, cep: string, phone: string, email: string}
     */
    public function toArray(): array
    {
        return [
            'legalName' => $this->legalName,
            'tradeName' => $this->tradeName,
            'cnpj' => $this->cnpj,
            'ie' => $this->ie,
            'uf' => $this->uf,
            'openingDate' => $this->openingDate,
            'cep' => $this->cep,
            'phone' => $this->phone,
            'email' => $this->email,
        ];
    }
}
