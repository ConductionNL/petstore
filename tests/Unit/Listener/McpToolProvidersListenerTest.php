<?php

/**
 * McpToolProvidersListener: the provider reaches OpenRegister's collector.
 *
 * @category Test
 * @package  OCA\PetStore\Tests\Unit\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\PetStore\Tests\Unit\Listener;

use OCA\PetStore\Listener\McpToolProvidersListener;
use OCA\PetStore\Mcp\ExampleToolProvider;
use OCA\OpenRegister\Mcp\RegisterMcpToolProvidersEvent;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;

class McpToolProvidersListenerTest extends TestCase {

	public function testTheProviderIsRegisteredOnTheEvent(): void {
		$provider = $this->createMock(ExampleToolProvider::class);
		$event    = new RegisterMcpToolProvidersEvent();

		(new McpToolProvidersListener($provider))->handle($event);

		$this->assertSame([$provider], $event->getProviders());
	}

	public function testAnotherEventIsIgnored(): void {
		$provider = $this->createMock(ExampleToolProvider::class);

		(new McpToolProvidersListener($provider))->handle(new Event());

		$this->addToAssertionCount(1);
	}
}
