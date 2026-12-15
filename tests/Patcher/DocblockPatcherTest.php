<?php

declare(strict_types=1);

namespace Kestrel\Aviary\Tests\Patcher;

use Humbug\PhpScoper\Configuration\SymbolsConfiguration;
use Humbug\PhpScoper\Patcher\ScopingContext;
use Humbug\PhpScoper\Symbol\Reflector\ConfigurationSymbolReflector;
use Humbug\PhpScoper\Symbol\Reflector\InternalSymbolReflector;
use Kestrel\Aviary\Patcher\DocblockPatcher;
use PhpParser\PhpVersion;
use Psr\Log\NullLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DocblockPatcher::class)]
class DocblockPatcherTest extends TestCase
{
	#[DataProvider('provideFiles')]
	public function test_patch_docblocks(string $filePath, string $contents, string $expected): void
	{
		$config = [
			'exclude-classes' => ['ExcludedClass', 'AnotherExcludedClass'],
			'exclude-functions' => [],
			'exclude-constants' => [],
		];

		$result = (new DocblockPatcher($config))($filePath, 'Scoped', $contents, self::scoping_context());

		self::assertSame($expected, $result);
	}

	/**
	 * The patcher ignores the context, but the Patcher interface requires one. ScopingContext is final, so it is built rather than mocked.
	 */
	private static function scoping_context(): ScopingContext
	{
		$symbols = SymbolsConfiguration::create();

		return new ScopingContext(
			PhpVersion::getHostVersion(),
			true,
			$symbols,
			new ConfigurationSymbolReflector(InternalSymbolReflector::createEmpty(), $symbols),
			new NullLogger(),
		);
	}

	public static function provideFiles(): iterable
	{
		yield [
			'some/file/path.php',
			<<<'PHP'
				/**
				 * @param  \SomeClass $paramA
				 * @param  class-string<\SomeNamespace\SomeNamespacedClass> $paramB
				 * @param  string|class-string<\SomeNamespace\SomeNamespacedClass> $paramC
				 * @param  \ExcludedClass $paramD
				 * @param  \AnotherExcludedClass $paramE
				 * @return \AnotherClass
				 * @throws \Exception
				 */
				PHP,
			<<<'PHP'
				/**
				 * @param  \Scoped\SomeClass $paramA
				 * @param  class-string<\Scoped\SomeNamespace\SomeNamespacedClass> $paramB
				 * @param  string|class-string<\Scoped\SomeNamespace\SomeNamespacedClass> $paramC
				 * @param  \ExcludedClass $paramD
				 * @param  \AnotherExcludedClass $paramE
				 * @return \Scoped\AnotherClass
				 * @throws \Exception
				 */
				PHP,
		];

		yield [
			'some/other/path.php',
			<<<'PHP'
				/** @var \SomeClass $something */
				PHP,
			<<<'PHP'
				/** @var \Scoped\SomeClass $something */
				PHP,
		];

		yield [
			'yet/another/path.php',
			<<<'PHP'
				/** @see \AnotherClass */
				PHP,
			<<<'PHP'
				/** @see \Scoped\AnotherClass */
				PHP,
		];
	}
}