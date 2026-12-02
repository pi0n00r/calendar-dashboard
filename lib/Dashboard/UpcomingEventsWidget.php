<?php

declare(strict_types=1);
/**
 * AI-NOTICE:Schema-Version=0.1
 * AI-NOTICE:License=AGPL-3.0-or-later
 * AI-NOTICE:Author=pi0n00r
 * AI-NOTICE:Scope=file
 *
 * SPDX-FileCopyrightText: 2020 Nextcloud GmbH and Nextcloud contributors
 * SPDX-FileCopyrightText: 2026 pi0n00r
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\CalendarDashboard\Dashboard;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use OCA\CalendarDashboard\AppInfo\Application;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\Calendar\IManager as ICalendarManager;
use OCP\Dashboard\IAPIWidget;
use OCP\Dashboard\IAPIWidgetV2;
use OCP\Dashboard\IButtonWidget;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IOptionWidget;
use OCP\Dashboard\IReloadableWidget;
use OCP\Dashboard\Model\WidgetButton;
use OCP\Dashboard\Model\WidgetItem;
use OCP\Dashboard\Model\WidgetItems;
use OCP\Dashboard\Model\WidgetOptions;
use OCP\IDateTimeFormatter;
use OCP\IDateTimeZone;
use OCP\IL10N;
use OCP\IURLGenerator;

final class UpcomingEventsWidget implements IAPIWidget, IAPIWidgetV2, IButtonWidget, IIconWidget, IOptionWidget, IReloadableWidget {
	/** @var array<string, string> */
	private array $calendarDotIconCache = [];

	public function __construct(
		private IL10N $l10n,
		private IDateTimeFormatter $dateTimeFormatter,
		private IURLGenerator $urlGenerator,
		private ICalendarManager $calendarManager,
		private ITimeFactory $timeFactory,
		private IDateTimeZone $dateTimeZone,
		private EventTimeNormalizer $normalizer,
	) {
	}

	#[\Override]
	public function getId(): string {
		return Application::APP_ID;
	}

	#[\Override]
	public function getTitle(): string {
		return $this->l10n->t('Upcoming events');
	}

	#[\Override]
	public function getOrder(): int {
		return 2;
	}

	#[\Override]
	public function getIconClass(): string {
		return 'app-icon-calendar';
	}

	#[\Override]
	public function getUrl(): ?string {
		return null;
	}

	#[\Override]
	public function getIconUrl(): string {
		return $this->urlGenerator->getAbsoluteURL(
			$this->urlGenerator->imagePath(Application::APP_ID, 'calendar-dark.svg'),
		);
	}

	#[\Override]
	public function load(): void {
	}

	#[\Override]
	public function getItems(string $userId, ?string $since = null, int $limit = 7): array {
		$calendars = $this->calendarManager->getCalendarsForPrincipal('principals/users/' . $userId);
		if ($calendars === []) {
			return [];
		}

		$timestamp = $this->timeFactory->getTime();
		$displayTimeZone = $this->dateTimeZone->getTimeZone($timestamp, $userId);
		$now = (new DateTimeImmutable('@' . $timestamp))->setTimezone($displayTimeZone);
		$options = [
			'timerange' => [
				'start' => $now,
				'end' => $now->add(new DateInterval('P14D')),
			],
		];
		$widgetItems = [];

		foreach ($calendars as $calendar) {
			if ((method_exists($calendar, 'isEnabled') && $calendar->isEnabled() === false)
				|| $calendar->isDeleted()) {
				continue;
			}

			foreach ($calendar->search('', [], $options) as $calendarEvent) {
				$recurrence = null;
				$startDate = null;
				$displayStartDate = null;

				foreach ($calendarEvent['objects'] as $object) {
					if ($this->isCancelled($object)) {
						continue;
					}

					$objectStartDate = $this->normalizer->withFixedOffset($object['DTSTART']);
					if ($objectStartDate->getTimestamp() >= $now->getTimestamp()) {
						$recurrence = $object;
						$startDate = $objectStartDate;
						$displayStartDate = $this->normalizer->forDisplay($object['DTSTART'], $displayTimeZone);
						break;
					}
				}

				if ($recurrence === null || $startDate === null || $displayStartDate === null) {
					continue;
				}

				$widgetItems[] = new WidgetItem(
					$recurrence['SUMMARY'][0] ?? $this->l10n->t('New event'),
					$this->dateTimeFormatter->formatTimeSpan(
						DateTime::createFromImmutable($displayStartDate),
						DateTime::createFromImmutable($now),
						$this->l10n,
					),
					$this->urlGenerator->getAbsoluteURL(
						$this->urlGenerator->linkToRoute('calendar.view.index', ['objectId' => $calendarEvent['uid']]),
					),
					$this->getCalendarDotIconUrl($calendar->getDisplayColor()),
					(string)$startDate->getTimestamp(),
				);
			}
		}

		usort($widgetItems, static fn (WidgetItem $a, WidgetItem $b): int =>
			(int)$a->getSinceId() <=> (int)$b->getSinceId());

		return array_slice($widgetItems, 0, $limit);
	}

	/** @param array<string, mixed> $object */
	private function isCancelled(array $object): bool {
		$status = $object['STATUS'][0] ?? null;
		return is_string($status) && strcasecmp($status, 'CANCELLED') === 0;
	}

	private function getCalendarDotIconUrl(?string $color): string {
		$sanitizedColor = ltrim(trim((string)$color), '#');
		$validColor = preg_match('/^([0-9a-f]{3}|[0-9a-f]{6})$/i', $sanitizedColor) === 1
			? '#' . $sanitizedColor
			: '#0082c9';

		if (!isset($this->calendarDotIconCache[$validColor])) {
			$svg = '<svg height="32" width="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="' . $validColor . '"/></svg>';
			$this->calendarDotIconCache[$validColor] = 'data:image/svg+xml,' . rawurlencode($svg);
		}

		return $this->calendarDotIconCache[$validColor];
	}

	#[\Override]
	public function getItemsV2(string $userId, ?string $since = null, int $limit = 7): WidgetItems {
		$widgetItems = $this->getItems($userId, $since, $limit);
		$halfEmptyContentMessage = '';

		if ($widgetItems !== []) {
			$displayTimeZone = $this->dateTimeZone->getTimeZone(false, $userId);
			$startOfTomorrow = $this->timeFactory->getDateTime('tomorrow', $displayTimeZone)->getTimestamp();
			if ($widgetItems[0]->getSinceId() >= $startOfTomorrow) {
				$halfEmptyContentMessage = $this->l10n->t('No more events today');
			}
		}

		return new WidgetItems(
			$widgetItems,
			$widgetItems === [] ? $this->l10n->t('No upcoming events') : '',
			$halfEmptyContentMessage,
		);
	}

	#[\Override]
	public function getWidgetButtons(string $userId): array {
		return [new WidgetButton(
			WidgetButton::TYPE_MORE,
			$this->urlGenerator->getAbsoluteURL($this->urlGenerator->linkToRoute('calendar.view.index')),
			$this->l10n->t('More events'),
		)];
	}

	#[\Override]
	public function getWidgetOptions(): WidgetOptions {
		return new WidgetOptions(true);
	}

	#[\Override]
	public function getReloadInterval(): int {
		return 600;
	}
}
