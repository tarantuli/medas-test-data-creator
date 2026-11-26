<?php

declare(strict_types=1);

namespace Functional;

use Medas\TestDataCreator\{
    ContextReference,
    Exceptions\ContextReferencePassesNull,
    Exceptions\UnknownContextProperty,
    Exceptions\UnknownContextValue
};
use PHPUnit\Framework\TestCase;

class ContextReferenceTest extends TestCase
{
    public function testReturnsAContextValue(): void
    {
        $this->assertSame(7, new ContextReference()->resolve('quantity', ['quantity' => 7]));
    }

    public function testReturnsANullContextValue(): void
    {
        $this->assertNull(new ContextReference()->resolve('endDate', ['endDate' => null]));
    }

    public function testFollowsProperties(): void
    {
        $tenant = new \stdClass();
        $order = new \stdClass();

        $order->tenant = $tenant;
        $tenant->name = 'Acme';

        $this->assertSame(
            $tenant,
            new ContextReference()->resolve('parent.tenant', ['parent' => $order])
        );

        $this->assertSame(
            'Acme',
            new ContextReference()->resolve('parent.tenant.name', ['parent' => $order])
        );
    }

    public function testRefusesAnUnknownName(): void
    {
        $this->expectException(UnknownContextValue::class);

        new ContextReference()->resolve('parnet.tenant', ['parent' => new \stdClass()]);
    }

    public function testRefusesAnUnknownProperty(): void
    {
        $this->expectException(UnknownContextProperty::class);

        new ContextReference()->resolve('parent.tennant', ['parent' => new \stdClass()]);
    }

    public function testRefusesAPropertyOfAScalar(): void
    {
        $this->expectException(UnknownContextProperty::class);

        new ContextReference()->resolve('quantity.value', ['quantity' => 7]);
    }

    public function testRefusesToFollowANull(): void
    {
        $order = new \stdClass();

        $order->tenant = null;

        $this->expectException(ContextReferencePassesNull::class);

        new ContextReference()->resolve('parent.tenant.name', ['parent' => $order]);
    }
}
