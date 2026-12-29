<?php

declare(strict_types=1);

namespace ArpTest\Container\Provider;

use Arp\Container\Container;
use Arp\Container\Exception\ContainerException;
use Arp\Container\Provider\ConfigServiceProvider;
use Arp\Container\Provider\ServiceDefinitionValidator;
use Arp\Container\Provider\ServiceDefinitionViolation;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Arp\Container\Provider\ServiceDefinitionValidator
 * @covers \Arp\Container\Provider\ServiceDefinitionViolation
 */
final class ServiceDefinitionValidatorTest extends TestCase
{
    private const SECRET = 'made-up-secret';
    private const SECRET_NUMBER = 987654321;

    private ServiceDefinitionValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ServiceDefinitionValidator();
    }

    /**
     * @dataProvider validConfigProvider
     *
     * @param array<string, mixed> $config
     */
    public function testValidConfigurationHasNoFindingsAndCanBeRegistered(array $config): void
    {
        self::assertSame([], $this->validator->validateDefinitions($config));
        self::assertSame([], $this->validator->validateAliases($config));

        $container = new Container(new ConfigServiceProvider($config));

        foreach ($config as $definitions) {
            foreach (array_keys((array) $definitions) as $id) {
                self::assertTrue($container->has((string) $id));
            }
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function validConfigProvider(): iterable
    {
        $factory = new class () {
            public function __invoke(): string
            {
                return 'invoked';
            }

            public function create(): string
            {
                return 'created';
            }
        };

        yield 'nothing' => [[]];
        yield 'empty sections' => [['services' => [], 'factories' => [], 'aliases' => []]];
        yield 'any service value' => [['services' => ['null' => null, 'false' => false, 'text' => '', 'list' => []]]];
        yield 'factory class' => [['factories' => ['service' => 'Example\Factory']]];
        yield 'factory class in an array' => [['factories' => ['service' => ['Example\Factory']]]];
        yield 'factory class and method' => [['factories' => ['service' => ['Example\Factory', 'create']]]];
        yield 'closure' => [['factories' => ['service' => static fn (): string => 'created']]];
        yield 'invokable object' => [['factories' => ['service' => $factory]]];
        yield 'object and method' => [['factories' => ['service' => [$factory, 'create']]]];
        yield 'alias of a service and of a factory' => [
            [
                'aliases' => ['one' => 'service', 'two' => 'made'],
                'services' => ['service' => 1],
                'factories' => ['made' => 'Example\Factory'],
            ],
        ];
        yield 'alias of an earlier alias' => [
            ['services' => ['service' => 1], 'aliases' => ['first' => 'service', 'second' => 'first']],
        ];
        yield 'alias of a service that a later alias replaces' => [
            [
                'services' => ['service' => 1, 'replaced' => 2],
                'aliases' => ['first' => 'replaced', 'replaced' => 'service'],
            ],
        ];
    }

    public function testUnknownSectionIsReportedByItsPosition(): void
    {
        $violations = $this->validator->validateDefinitions(['services' => [], 'factorys' => [], 0 => []]);

        self::assertEquals(
            [
                new ServiceDefinitionViolation(
                    ServiceDefinitionViolation::UNKNOWN_SECTION,
                    null,
                    2,
                    'Section 2 is unknown; use "services", "factories" or "aliases"',
                ),
                new ServiceDefinitionViolation(
                    ServiceDefinitionViolation::UNKNOWN_SECTION,
                    null,
                    3,
                    'Section 3 is unknown; use "services", "factories" or "aliases"',
                ),
            ],
            $violations,
        );
    }

    /**
     * @dataProvider sectionProvider
     */
    public function testSectionThatIsNotAnArrayIsReported(string $section): void
    {
        self::assertEquals(
            [
                new ServiceDefinitionViolation(
                    ServiceDefinitionViolation::INVALID_SECTION,
                    $section,
                    null,
                    sprintf('Section "%s" must be an array', $section),
                ),
            ],
            $this->validator->validateDefinitions([$section => null]),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sectionProvider(): iterable
    {
        yield 'services' => [ConfigServiceProvider::SERVICES];
        yield 'factories' => [ConfigServiceProvider::FACTORIES];
        yield 'aliases' => [ConfigServiceProvider::ALIASES];
    }

    /**
     * @dataProvider invalidIdProvider
     */
    public function testInvalidIdIsReportedInEverySection(string $id): void
    {
        $violations = $this->validator->validateDefinitions([
            'services' => ['valid' => 1, $id => 1],
            'factories' => [$id => 'Example\Factory'],
            'aliases' => [$id => 'valid'],
        ]);

        self::assertSame(
            [
                'invalid_id: Entry 2 of "services" needs a non-blank string as its ID',
                'invalid_id: Entry 1 of "factories" needs a non-blank string as its ID',
                'invalid_id: Entry 1 of "aliases" needs a non-blank string as its ID',
            ],
            self::describe($violations),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIdProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'whitespace' => [" \t\n"];
        yield 'digits, which PHP turns into an integer' => ['123'];
    }

    /**
     * @dataProvider invalidFactoryProvider
     */
    public function testInvalidFactoryIsReported(mixed $factory): void
    {
        self::assertSame(
            ['invalid_factory: Entry 2 of "factories" must be a class name, a callable or [class, method]'],
            self::describe(
                $this->validator->validateDefinitions(
                    ['factories' => ['valid' => 'Example\Factory', 'service' => $factory]],
                ),
            ),
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidFactoryProvider(): iterable
    {
        $object = new class () {
            public function create(): string
            {
                return $this->hidden();
            }

            private function hidden(): string
            {
                return 'hidden';
            }
        };

        yield 'null' => [null];
        yield 'integer' => [123];
        yield 'object that is not callable' => [new \stdClass()];
        yield 'blank class' => [' '];
        yield 'empty array' => [[]];
        yield 'blank class in an array' => [['', 'create']];
        yield 'class of the wrong type' => [[123, 'create']];
        yield 'null method' => [['Example\Factory', null]];
        yield 'blank method' => [['Example\Factory', '']];
        yield 'method of another class' => [['Example\Factory', 'Example\Other::create']];
        yield 'extra item' => [['Example\Factory', 'create', 'extra']];
        yield 'named item' => [['Example\Factory', 'metod' => 'create']];
        yield 'items in the wrong order' => [[1 => 'create', 0 => 'Example\Factory']];
        yield 'object without a method' => [[$object]];
        yield 'object with an unknown method' => [[$object, 'unknown']];
        yield 'object with a private method' => [[$object, 'hidden']];
        yield 'object with a method of another class' => [[$object, 'Example\Other::create']];
    }

    /**
     * @dataProvider invalidTargetProvider
     */
    public function testInvalidAliasTargetIsReported(mixed $target): void
    {
        self::assertSame(
            ['invalid_alias_target: Entry 1 of "aliases" needs a non-blank string as its target'],
            self::describe($this->validator->validateDefinitions(['aliases' => ['alias' => $target]])),
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidTargetProvider(): iterable
    {
        yield 'null' => [null];
        yield 'integer' => [123];
        yield 'array' => [['service']];
        yield 'blank' => [' '];
    }

    public function testAliasOfItselfIsReported(): void
    {
        self::assertSame(
            ['self_alias: Entry 1 of "aliases" points to itself'],
            self::describe($this->validator->validateDefinitions(['aliases' => ['alias' => 'alias']])),
        );
    }

    public function testEveryFindingIsReportedInOneRun(): void
    {
        $violations = $this->validator->validateDefinitions([
            'aliases' => ['alias' => 'alias', '' => null],
            'factorys' => [],
            'factories' => ['first' => 1, 'second' => 'Example\Factory', 'third' => []],
            'services' => 'invalid',
        ]);

        self::assertSame(
            [
                'self_alias: Entry 1 of "aliases" points to itself',
                'invalid_id: Entry 2 of "aliases" needs a non-blank string as its ID',
                'invalid_alias_target: Entry 2 of "aliases" needs a non-blank string as its target',
                'unknown_section: Section 2 is unknown; use "services", "factories" or "aliases"',
                'invalid_factory: Entry 1 of "factories" must be a class name, a callable or [class, method]',
                'invalid_factory: Entry 3 of "factories" must be a class name, a callable or [class, method]',
                'invalid_section: Section "services" must be an array',
            ],
            self::describe($violations),
        );
    }

    /**
     * @dataProvider invalidAliasesProvider
     *
     * @param array<string, mixed> $services
     * @param array<string, mixed> $aliases
     * @param list<string>         $expected
     */
    public function testInvalidAliasesAreReportedAndCannotBeRegistered(
        array $services,
        array $aliases,
        array $expected,
    ): void {
        $config = ['services' => $services, 'aliases' => $aliases];

        self::assertSame([], $this->validator->validateDefinitions($config));
        self::assertSame($expected, self::describe($this->validator->validateAliases($config)));

        $this->expectException(ContainerException::class);

        new Container(new ConfigServiceProvider($config));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>, list<string>}>
     */
    public static function invalidAliasesProvider(): iterable
    {
        $circular = static fn (int $position): string => sprintf(
            'circular_alias: Entry %d of "aliases" is part of a circle of aliases',
            $position,
        );

        yield 'unknown target' => [
            ['service' => 1],
            ['valid' => 'service', 'alias' => 'missing'],
            ['unknown_alias_target: Entry 2 of "aliases" points to an unknown service'],
        ];
        yield 'only the alias with the mistake is reported' => [
            [],
            ['first' => 'missing', 'second' => 'first'],
            ['unknown_alias_target: Entry 1 of "aliases" points to an unknown service'],
        ];
        yield 'target listed later' => [
            ['service' => 1],
            ['first' => 'second', 'second' => 'service'],
            ['late_alias_target: Entry 1 of "aliases" points to an alias that is listed after it'],
        ];
        yield 'circle' => [
            ['service' => 1],
            ['valid' => 'service', 'a' => 'b', 'b' => 'c', 'c' => 'a'],
            [$circular(2), $circular(3), $circular(4)],
        ];
        yield 'circle over existing services' => [
            ['a' => 1, 'b' => 1],
            ['a' => 'b', 'b' => 'a'],
            [$circular(1), $circular(2)],
        ];
        yield 'only the circle is reported, not the aliases that lead into it' => [
            ['a' => 1],
            ['before' => 'a', 'a' => 'b', 'b' => 'a', 'after' => 'a'],
            [$circular(2), $circular(3)],
        ];
        yield 'two circles' => [
            [],
            ['a' => 'b', 'c' => 'd', 'b' => 'a', 'd' => 'c'],
            [$circular(1), $circular(2), $circular(3), $circular(4)],
        ];
    }

    public function testAliasOfARegisteredServiceIsValid(): void
    {
        $container = new Container();
        $container->set('existing', 1);
        $config = ['aliases' => ['alias' => 'existing', 'other' => 'missing']];

        self::assertCount(2, $this->validator->validateAliases($config));
        self::assertSame(
            ['unknown_alias_target: Entry 2 of "aliases" points to an unknown service'],
            self::describe($this->validator->validateAliases($config, $container->has(...))),
        );
    }

    public function testRegisteredServiceMayBeReplacedByALaterAlias(): void
    {
        $container = new Container();
        $container->set('replaced', 1);
        $config = ['services' => ['service' => 2], 'aliases' => ['alias' => 'replaced', 'replaced' => 'service']];

        self::assertSame([], $this->validator->validateAliases($config, $container->has(...)));

        $container->configure(new ConfigServiceProvider($config));

        self::assertSame(2, $container->get('alias'));
    }

    public function testCircleIsReportedAlsoWhenItsServicesAreRegistered(): void
    {
        self::assertSame(
            [
                'circular_alias: Entry 1 of "aliases" is part of a circle of aliases',
                'circular_alias: Entry 2 of "aliases" is part of a circle of aliases',
            ],
            self::describe(
                $this->validator->validateAliases(
                    ['aliases' => ['a' => 'b', 'b' => 'a']],
                    static fn (string $id): bool => true,
                ),
            ),
        );
    }

    public function testMalformedDefinitionsDoNotMoveThePositionOfAnAlias(): void
    {
        self::assertSame(
            ['unknown_alias_target: Entry 3 of "aliases" points to an unknown service'],
            self::describe(
                $this->validator->validateAliases([
                    'services' => 'invalid',
                    'factories' => null,
                    'aliases' => ['number' => 123, 'null' => null, 'alias' => 'missing'],
                ]),
            ),
        );
        self::assertSame([], $this->validator->validateAliases(['aliases' => 'invalid']));
    }

    public function testValidationLoadsNoClass(): void
    {
        $requested = [];
        $autoloader = static function (string $class) use (&$requested): void {
            $requested[] = $class;
        };
        $config = [
            'services' => ['Example\Service' => 'Example\Value'],
            'factories' => [
                'class' => 'Example\Factory',
                'static' => 'Example\Factory::create',
                'method' => ['Example\Factory', 'create'],
                'other' => ['Example\Factory', 'Example\Other::create'],
                'object' => [new \ArrayObject(), 'Example\Other::create'],
            ],
            'aliases' => ['Example\Alias' => 'Example\Service', 'Example\Lost' => 'Example\Missing'],
        ];
        $this->validator->validateAliases(['aliases' => ['alias' => 'missing']]);

        spl_autoload_register($autoloader, true, true);

        try {
            $definitions = $this->validator->validateDefinitions($config);
            $aliases = $this->validator->validateAliases($config);
        } finally {
            spl_autoload_unregister($autoloader);
        }

        self::assertSame([], $requested);
        self::assertCount(2, $definitions);
        self::assertCount(1, $aliases);
    }

    public function testFindingsContainNoPrivateText(): void
    {
        $secret = self::SECRET;
        $config = [
            $secret => $secret,
            'services' => ['' => $secret, self::SECRET_NUMBER => $secret],
            'factories' => [
                $secret . '1' => [$secret, $secret, $secret],
                $secret . '2' => self::SECRET_NUMBER,
                $secret . '3' => [new \ArrayObject([$secret]), $secret],
            ],
            'aliases' => [
                $secret => $secret,
                $secret . 'number' => self::SECRET_NUMBER,
                $secret . 'missing' => $secret . 'unknown',
                $secret . 'late' => $secret . 'a',
                $secret . 'a' => $secret . '1',
            ],
        ];

        $violations = [
            ...$this->validator->validateDefinitions($config),
            ...$this->validator->validateAliases($config),
        ];
        $output = print_r($violations, true) . var_export($violations, true) . serialize($violations)
            . json_encode($violations);

        self::assertCount(11, $violations);
        self::assertStringNotContainsString(self::SECRET, $output);
        self::assertStringNotContainsString((string) self::SECRET_NUMBER, $output);
    }

    public function testStackTraceContainsNoConfiguration(): void
    {
        $ignoreArguments = (string) ini_set('zend.exception_ignore_args', '0');

        try {
            $this->validator->validateAliases(
                ['aliases' => [self::SECRET => 'missing']],
                static fn (string $id): bool => throw new \RuntimeException('The question failed'),
            );
            self::fail('Expected the exception of the caller.');
        } catch (\RuntimeException $caught) {
            $frames = array_values(
                array_filter(
                    $caught->getTrace(),
                    static fn (array $frame): bool => ServiceDefinitionValidator::class === ($frame['class'] ?? null),
                ),
            );

            self::assertCount(1, $frames);
            self::assertCount(2, $frames[0]['args'] ?? []);
            self::assertContainsOnlyInstancesOf(\SensitiveParameterValue::class, $frames[0]['args'] ?? []);
        } finally {
            ini_set('zend.exception_ignore_args', $ignoreArguments);
        }
    }

    /**
     * @param list<ServiceDefinitionViolation> $violations
     *
     * @return list<string>
     */
    private static function describe(array $violations): array
    {
        return array_map(
            static fn (ServiceDefinitionViolation $violation): string
                => $violation->code . ': ' . $violation->message,
            $violations,
        );
    }
}
