<?php

namespace Tests\Unit;

use App\Models\Product;
use PHPUnit\Framework\TestCase;

class ProductPriceTest extends TestCase
{
    public function test_effective_price_uses_only_a_valid_sale_price(): void
    {
        $discountedProduct = new Product([
            'price' => 1000000,
            'sale_price' => 800000,
        ]);

        $this->assertTrue($discountedProduct->has_discount);
        $this->assertSame(800000.0, $discountedProduct->effective_price);

        foreach ([null, 0, 1000000, 1200000] as $salePrice) {
            $regularPriceProduct = new Product([
                'price' => 1000000,
                'sale_price' => $salePrice,
            ]);

            $this->assertFalse($regularPriceProduct->has_discount);
            $this->assertSame(1000000.0, $regularPriceProduct->effective_price);
        }
    }
}
