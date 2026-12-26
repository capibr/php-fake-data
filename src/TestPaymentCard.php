<?php

declare(strict_types=1);

namespace Capibr\FakeData;

/**
 * Um cartão de pagamento fictício, só para testes: passa no Luhn, mas nenhum emissor o criou.
 *
 * Espelha o formato `TestPaymentCard` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class TestPaymentCard
{
    /**
     * @param string $brand Uma de 'visa', 'mastercard', 'amex', 'elo' e 'hipercard'.
     * @param string $expiry MM/AA, de um a oito anos depois da data de referência.
     */
    public function __construct(
        public string $number,
        public string $brand,
        public string $expiry,
    ) {
    }

    /** @return array{number: string, brand: string, expiry: string} */
    public function toArray(): array
    {
        return ['number' => $this->number, 'brand' => $this->brand, 'expiry' => $this->expiry];
    }
}
