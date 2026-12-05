<?php

/**
 * Makes OpenRegister's classes loadable during petstore's register().
 *
 * @category AppInfo
 * @package  OCA\PetStore\AppInfo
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

namespace OCA\PetStore\AppInfo;

use OCP\App\IAppManager;
use OCP\Server;

/**
 * The AppHost autoload prelude (OpenRegister `AppHost\Bootstrap` docblock, hydra gate-64).
 *
 * Nextcloud registers each app's autoloader just before that app's register(),
 * in sorted app-id order, so OpenRegister's classes are not always loadable
 * yet when a leaf registers. This adds a PSR-4 loader over OpenRegister's
 * `lib/` through public API only. It never throws, and a second call is a no-op.
 *
 * @spec openspec/specs/settings-management/spec.md#req-cfg-001-read-current-settings
 */
final class OpenRegisterAutoloader {
	/**
	 * Whether the loader was added in this process.
	 *
	 * @var boolean
	 */
	private static bool $registered = false;

	/**
	 * Add the loader when OpenRegister is enabled.
	 *
	 * @return void
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) Runs before the app container exists, so it reads the server container.
	 *
	 * @spec openspec/specs/settings-management/spec.md#req-cfg-001-read-current-settings
	 */
	public static function register(): void {
		if (self::$registered === true) {
			return;
		}

		try {
			$appManager = Server::get(IAppManager::class);
			if ($appManager->isEnabledForAnyone('openregister') !== true) {
				return;
			}

			$orLib = rtrim($appManager->getAppPath('openregister'), '/') . '/lib/';
			spl_autoload_register(
				static function (string $class) use ($orLib): void {
					if (str_starts_with($class, 'OCA\\OpenRegister\\') === true) {
						$file = $orLib . str_replace('\\', '/', substr($class, 17)) . '.php';
						if (is_file($file) === true) {
							require_once $file;
						}
					}
				}
			);
			self::$registered = true;
		} catch (\Throwable $e) {
			// OpenRegister absent or disabled: petstore runs without the AppHost planes.
			return;
		}
	}//end register()
}//end class
