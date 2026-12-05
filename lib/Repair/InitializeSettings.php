<?php

/**
 * PetStore Initialize Settings Repair Step
 *
 * Repair step that initializes PetStore register and schemas on install/upgrade.
 *
 * @category Repair
 * @package  OCA\PetStore\Repair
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

namespace OCA\PetStore\Repair;

use OCP\App\IAppManager;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Repair step that imports PetStore's register through OpenRegister's app-scoped settings service.
 *
 * The service is OpenRegister's AppHostSettingsService, bound to the name
 * `OCA\PetStore\Service\SettingsService` by Application::register(). It is
 * resolved by name only after OpenRegister is known to be there, so petstore
 * keeps no compile-time coupling.
 */
class InitializeSettings implements IRepairStep {
	/**
	 * The container name OpenRegister's app-scoped settings service is bound to.
	 */
	private const SETTINGS_SERVICE = 'OCA\\PetStore\\Service\\SettingsService';

	/**
	 * Constructor for InitializeSettings.
	 *
	 * @param IAppManager        $appManager Tells whether OpenRegister is there.
	 * @param ContainerInterface $container  Resolves OpenRegister's settings service by name.
	 * @param LoggerInterface $logger The logger interface
	 *
	 * @return void
	 */
	public function __construct(
		private IAppManager $appManager,
		private ContainerInterface $container,
		private LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Get the name of this repair step.
	 *
	 * @return string
	 */
	public function getName(): string {
		return 'Initialize PetStore register and schemas via ConfigurationService';
	}//end getName()

	/**
	 * Run the repair step to initialize PetStore configuration.
	 *
	 * @param IOutput $output The output interface for progress reporting
	 *
	 * @return void
	 *
	 * @spec openspec/specs/configuration-initialization/spec.md#REQ-INIT-002
	 */
	public function run(IOutput $output): void {
		$output->info('Initializing PetStore configuration...');

		if ($this->appManager->isInstalled('openregister') === false) {
			$output->warning(
				'OpenRegister is not installed or enabled. Skipping auto-configuration.'
			);
			$this->logger->warning(
				'PetStore: OpenRegister not available, skipping register initialization'
			);
			return;
		}

		try {
			$result = $this->container->get(self::SETTINGS_SERVICE)->loadConfiguration(force: false);

			if ($result['success'] === true) {
				$version = ($result['version'] ?? 'unknown');
				$output->info(
					'PetStore configuration imported successfully (version: ' . $version . ')'
				);
				return;
			}

			$message = ($result['message'] ?? 'unknown error');
			$output->warning(
				'PetStore configuration import issue: ' . $message
			);
		} catch (\Throwable $e) {
			$output->warning('Could not auto-configure PetStore: ' . $e->getMessage());
			$this->logger->error(
				'PetStore initialization failed',
				['exception' => $e->getMessage()]
			);
		}//end try
	}//end run()
}//end class
