<?php

/**
 * PetStore Dashboard Controller
 *
 * Controller for the main PetStore dashboard page.
 *
 * @category Controller
 * @package  OCA\PetStore\Controller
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

namespace OCA\PetStore\Controller;

use OCA\PetStore\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;
use Psr\Container\ContainerInterface;
use Throwable;

/**
 * Controller for the main PetStore dashboard page.
 */
class DashboardController extends Controller {
	/**
	 * The settings service OpenRegister binds for this app (LeafRegistration::registerSettingsServices()).
	 */
	private const SETTINGS_SERVICE = 'OCA\\PetStore\\Service\\SettingsService';

	/**
	 * Constructor for the DashboardController.
	 *
	 * @param IRequest           $request      The request object
	 * @param IInitialState      $initialState The initial state the SPA reads on boot
	 * @param ContainerInterface $container    The app container (resolves OpenRegister's settings service lazily)
	 *
	 * @return void
	 */
	public function __construct(
		IRequest $request,
		private readonly IInitialState $initialState,
		private readonly ContainerInterface $container,
	) {
		parent::__construct(appName: Application::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Render the main dashboard page.
	 *
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 *
	 * @return TemplateResponse
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 */
	public function page(): TemplateResponse {
		$this->initialState->provideLazyInitialState('features', fn () => $this->features());

		return new TemplateResponse(Application::APP_ID, 'index');
	}//end page()

	/**
	 * The merged feature toggles (declared defaults under the admin's overrides).
	 *
	 * The manifest runtime reads them as initial state `features`, so a page or
	 * menu entry with `visibleIf: {feature: key}` follows the admin's switch.
	 * Without OpenRegister there is no settings plane: an empty map, and every
	 * toggle keeps the default the manifest declares.
	 *
	 * @return array<string, bool>|object The toggles by key (an empty object when none).
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-001
	 */
	private function features(): array|object {
		try {
			$features = $this->container->get(self::SETTINGS_SERVICE)->getFeatures();
		} catch (Throwable) {
			$features = [];
		}

		if ($features === []) {
			return new \stdClass();
		}

		return $features;
	}//end features()

	/**
	 * Serve the SPA for deep links (Vue history mode). Delegates to {@see page()}.
	 *
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 *
	 * @return TemplateResponse
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-002
	 */
	public function catchAll(): TemplateResponse {
		return $this->page();
	}//end catchAll()
}//end class
