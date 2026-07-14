<?php

declare(strict_types=1);

namespace ArpTest\Container\Registry;

use Arp\Container\Registry\Registry;
use Arp\Container\Registry\RegistryInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;

/**
 * @covers \Arp\Container\Registry\Registry
 */
final class RegistryTest extends MockeryTestCase
{
    public function testImplementsRegistryInterface(): void
    {
        $this->assertInstanceOf(RegistryInterface::class, new Registry());
    }

    public function testKeys(): void
    {
        $registry = new Registry();

        $this->assertEmpty($registry->keys());

        $registry->set('foo', 'bar');
        $registry->set('test', 'baz');
        $registry->set('hello', 'world');

        $this->assertSame(['foo', 'test', 'hello'], $registry->keys());
    }

    public function testAll(): void
    {
        $registry = new Registry();

        $this->assertSame([], $registry->all());

        $registry->set('foo', 'bar');
        $registry->set('test', 'baz');
        $registry->set('hello', 'world');

        $this->assertSame(
            ['foo' => 'bar', 'test' => 'baz', 'hello' => 'world'],
            $registry->all(),
        );
    }

    public function testHas(): void
    {
        $registry = new Registry();

        $this->assertFalse($registry->has('foo'));

        $registry->set('foo', 'bar');

        $this->assertTrue($registry->has('foo'));
    }

    public function testGet(): void
    {
        $registry = new Registry();

        $this->assertNull($registry->get('foo'));

        $registry->set('foo', 'bar');

        $this->assertSame('bar', $registry->get('foo'));
    }

    public function testSet(): void
    {
        $registry = new Registry();

        $this->assertEmpty($registry->all());

        $registry->set('foo', 'bar');

        $this->assertSame(['foo' => 'bar'], $registry->all());
    }

    public function testRemove(): void
    {
        $registry = new Registry();

        $this->assertEmpty($registry->all());

        $registry->set('foo', 'bar');
        $registry->set('test', 'baz');

        $this->assertSame(['foo' => 'bar', 'test' => 'baz'], $registry->all());

        $registry->remove('foo');

        $this->assertSame(['test' => 'baz'], $registry->all());
    }

    public function testClear(): void
    {
        $registry = new Registry();

        $this->assertEmpty($registry->all());

        $registry->set('foo', 'bar');
        $registry->set('test', 'baz');

        $this->assertSame(['foo' => 'bar', 'test' => 'baz'], $registry->all());

        $registry->clear();

        $this->assertEmpty($registry->all());
    }

    public function testIsEmpty(): void
    {
        $registry = new Registry();

        $this->assertTrue($registry->isEmpty());

        $registry->set('foo', 'bar');

        $this->assertFalse($registry->isEmpty());
    }

    /**
     * @throws \Exception
     */
    public function testGetIterator(): void
    {
        $registry = new Registry();

        $registry->set('foo', 'bar');
        $registry->set('test', 'baz');

        $this->assertSame(['foo' => 'bar', 'test' => 'baz'], iterator_to_array($registry->getIterator()));
    }

    public function testCount(): void
    {
        $registry = new Registry();

        $this->assertSame(0, $registry->count());

        $registry->set('foo', 'bar');
        $registry->set('test', 'baz');
        $registry->set('hello', 'world');

        $this->assertSame(3, $registry->count());
    }

    /**
     * @dataProvider nonNullValueProvider
     */
    public function testRetainsFalsyAndScalarValues(mixed $value): void
    {
        $registry = new Registry();

        $registry->set('value', $value);

        $this->assertTrue($registry->has('value'));
        $this->assertSame($value, $registry->get('value'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function nonNullValueProvider(): iterable
    {
        yield 'false' => [false];
        yield 'zero' => [0];
        yield 'empty string' => [''];
        yield 'integer' => [42];
        yield 'array' => [['key' => 'value']];
    }

    public function testRetainsNullValue(): void
    {
        $registry = new Registry();

        $registry->set('value', null);

        $this->assertTrue($registry->has('value'));
        $this->assertNull($registry->get('value'));
    }
}
