<?php

declare(strict_types=1);
/**
 * AI-NOTICE:Schema-Version=0.1
 * AI-NOTICE:License=AGPL-3.0-or-later
 * AI-NOTICE:Author=pi0n00r
 * AI-NOTICE:Scope=file
 */

namespace OCA\CalendarDashboard\Tests\Unit\Dashboard;

use DateTimeImmutable;
use DateTimeZone;
use OCA\CalendarDashboard\Dashboard\EventTimeNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventTimeNormalizerTest extends TestCase {
	private EventTimeNormalizer $normalizer;

	protected function setUp(): void {
		$this->normalizer = new EventTimeNormalizer();
	}

	#[DataProvider('fixedOffsetProvider')]
	public function testFixedOffsetsPreserveWallClock(string $tzid, string $expected): void {
		$parsed = new DateTimeImmutable('2026-07-28 11:15:00 UTC');
		$normalized = $this->normalizer->withFixedOffset([$parsed, ['TZID' => $tzid]]);

		self::assertSame($expected, $normalized->format('Y-m-d H:i:s P'));
		self::assertSame('2026-07-28 11:15:00 +00:00', $parsed->format('Y-m-d H:i:s P'));
	}

	public static function fixedOffsetProvider(): array {
		return [
			'colon' => ['UTC-04:00', '2026-07-28 11:15:00 -04:00'],
			'compact' => ['UTC+0530', '2026-07-28 11:15:00 +05:30'],
		];
	}

	public function testTimedEventConvertsToUserTimeZone(): void {
		$start = new DateTimeImmutable('2026-09-10 13:00:00 UTC');
		$display = $this->normalizer->forDisplay([$start], new DateTimeZone('America/Toronto'));

		self::assertSame('2026-09-10 09:00:00 America/Toronto', $display->format('Y-m-d H:i:s e'));
	}

	public function testAllDayEventKeepsCalendarDate(): void {
		$start = new DateTimeImmutable('2026-09-10 00:00:00 UTC');
		$display = $this->normalizer->forDisplay(
			[$start, ['VALUE' => 'DATE']],
			new DateTimeZone('America/Toronto'),
		);

		self::assertSame('2026-09-10 00:00:00 America/Toronto', $display->format('Y-m-d H:i:s e'));
	}

	public function testInvalidFixedOffsetIsNotReinterpreted(): void {
		$start = new DateTimeImmutable('2026-07-28 11:15:00 UTC');
		$normalized = $this->normalizer->withFixedOffset([$start, ['TZID' => 'UTC-25:00']]);

		self::assertSame($start, $normalized);
	}
}
