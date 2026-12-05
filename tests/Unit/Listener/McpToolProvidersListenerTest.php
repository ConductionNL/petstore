<?php

/**
 * Unit tests for McpToolProvidersListener.
 *
 * @category Test
 * @package  OCA\PetStore\Tests\Unit\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\PetStore\Tests\Unit\Listener;

use OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent;
use OCA\PetStore\Listener\McpToolProvidersListener;
use OCA\PetStore\Mcp\ExampleToolProvider;
use OCP\App\IAppManager;
use OCP\EventDispatcher\Event;
use OCP\IGroupManager;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * Tests for McpToolProvidersListener.
 */
class McpToolProvidersListenerTest extends TestCase {

	/**
	 * Build the provider with mocked dependencies.
	 *
	 * @return ExampleToolProvider
	 */
	private function provider(): ExampleToolProvider {
		return new ExampleToolProvider(
			$this->createMock(IUserSession::class),
			$this->createMock(IGroupManager::class),
			$this->createMock(IAppManager::class)
		);
	}//end provider()

	/**
	 * The provider is announced on OpenRegister's registration event.
	 *
	 * @return void
	 */
	public function testAnnouncesTheProviderOnTheEvent(): void {
		$provider = $this->provider();
		$event = new RegisterMcpToolProvidersEvent();

		(new McpToolProvidersListener($provider))->handle($event);

		$this->assertSame([$provider], $event->getProviders());
	}//end testAnnouncesTheProviderOnTheEvent()

	/**
	 * Any other event is ignored.
	 *
	 * @return void
	 */
	public function testIgnoresOtherEvents(): void {
		$event = new Event();

		(new McpToolProvidersListener($this->provider()))->handle($event);

		$this->addToAssertionCount(1);
	}//end testIgnoresOtherEvents()
}//end class
