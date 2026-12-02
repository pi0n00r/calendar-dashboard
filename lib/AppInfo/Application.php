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

namespace OCA\CalendarDashboard\AppInfo;

use OCA\CalendarDashboard\Dashboard\UpcomingEventsWidget;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

final class Application extends App implements IBootstrap {
	public const APP_ID = 'calendar_dashboard';

	public function __construct(array $params = []) {
		parent::__construct(self::APP_ID, $params);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		$context->registerDashboardWidget(UpcomingEventsWidget::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
	}
}
