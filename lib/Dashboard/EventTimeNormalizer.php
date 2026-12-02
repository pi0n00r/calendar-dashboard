<?php

declare(strict_types=1);
/**
 * AI-NOTICE:Schema-Version=0.1
 * AI-NOTICE:License=AGPL-3.0-or-later
 * AI-NOTICE:Author=pi0n00r
 * AI-NOTICE:Scope=file
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CalendarDashboard\Dashboard;

use DateTimeImmutable;
use DateTimeZone;

final class EventTimeNormalizer {
	/**
	 * @param array{0: DateTimeImmutable, 1?: array<string, mixed>} $dateTimeProperty
	 */
	public function forDisplay(array $dateTimeProperty, DateTimeZone $displayTimeZone): DateTimeImmutable {
		$dateTime = $this->withFixedOffset($dateTimeProperty);
		$parameters = $dateTimeProperty[1] ?? [];
		$valueType = isset($parameters['VALUE']) ? (string)$parameters['VALUE'] : '';

		if (strcasecmp($valueType, 'DATE') !== 0) {
			return $dateTime->setTimezone($displayTimeZone);
		}

		$normalized = DateTimeImmutable::createFromFormat(
			'!Y-m-d',
			$dateTime->format('Y-m-d'),
			$displayTimeZone,
		);

		return $normalized ?: $dateTime;
	}

	/**
	 * @param array{0: DateTimeImmutable, 1?: array<string, mixed>} $dateTimeProperty
	 */
	public function withFixedOffset(array $dateTimeProperty): DateTimeImmutable {
		$dateTime = $dateTimeProperty[0];
		$parameters = $dateTimeProperty[1] ?? [];
		$tzid = isset($parameters['TZID']) ? (string)$parameters['TZID'] : '';
		$valueType = isset($parameters['VALUE']) ? (string)$parameters['VALUE'] : '';

		if (strcasecmp($valueType, 'DATE') === 0
			|| preg_match('/^UTC([+-])(\d{2}):?(\d{2})$/i', $tzid, $matches) !== 1) {
			return $dateTime;
		}

		$hours = (int)$matches[2];
		$minutes = (int)$matches[3];
		if ($hours > 23 || $minutes > 59) {
			return $dateTime;
		}

		$timeZone = new DateTimeZone(sprintf('%s%02d:%02d', $matches[1], $hours, $minutes));
		$normalized = DateTimeImmutable::createFromFormat(
			'!Y-m-d H:i:s.u',
			$dateTime->format('Y-m-d H:i:s.u'),
			$timeZone,
		);

		return $normalized ?: $dateTime;
	}
}
