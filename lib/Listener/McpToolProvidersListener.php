<?php

/**
 * PetStore McpToolProvidersListener
 *
 * Announces PetStore's MCP tool provider to OpenRegister's tool catalogue.
 *
 * @category Listener
 * @package  OCA\PetStore\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\PetStore\Listener;

use OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent;
use OCA\PetStore\Mcp\ExampleToolProvider;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Registers ExampleToolProvider when OpenRegister builds its MCP tool catalogue.
 *
 * OpenRegister dispatches RegisterMcpToolProvidersEvent once, when the catalogue
 * is first read. Copy this listener to expose your own app's tools.
 *
 * @implements IEventListener<Event>
 */
class McpToolProvidersListener implements IEventListener {
	/**
	 * Constructor.
	 *
	 * @param ExampleToolProvider $provider The provider to announce.
	 */
	public function __construct(
		private readonly ExampleToolProvider $provider,
	) {
	}//end __construct()

	/**
	 * Handle the registration event.
	 *
	 * @param Event $event The event to handle
	 *
	 * @return void
	 */
	public function handle(Event $event): void {
		if ($event instanceof RegisterMcpToolProvidersEvent === false) {
			return;
		}

		$event->registerProvider($this->provider);

	}//end handle()
}//end class
