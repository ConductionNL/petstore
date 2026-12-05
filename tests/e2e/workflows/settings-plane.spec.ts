/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Settings surface on the AppHost settings plane (openregister
 * apphost-settings-plane 4.3).
 *
 * petstore ships no SettingsService, SettingsController or
 * PreferencesController of its own: Application::register() binds
 * OpenRegister's generic ones under petstore's names. This proves the
 * surface still answers the way the settings-management spec says, for an
 * admin and for a signed-in non-admin, and that the app boots on it.
 *
 * @e2e openspec/specs/settings-management/spec.md
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request as pwRequest, test } from '@playwright/test'
import { BASE_URL } from '../_base-url'
import { appMounted, assertCleanChrome, attachConsoleGuard, go } from '../spec-coverage/_helpers'

const ADMIN = { username: process.env.NC_ADMIN_USER ?? 'admin', password: process.env.NC_ADMIN_PASS ?? 'admin' }
const MEMBER = { username: 'e2e-settings-member', password: 'Settings-Member-2026-x!' }
const API = '/index.php/apps/petstore/api'

/**
 * A basic-auth API context; with the OCS header Nextcloud skips the CSRF check.
 *
 * @param who The account to sign in as.
 */
async function apiAs(who: { username: string, password: string }): Promise<APIRequestContext> {
	return pwRequest.newContext({
		baseURL: BASE_URL,
		// Sent up front: Nextcloud answers an OCS request without a challenge, so httpCredentials never fire.
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: 'Basic ' + Buffer.from(`${who.username}:${who.password}`).toString('base64'),
		},
		storageState: { cookies: [], origins: [] },
	})
}

test.describe('petstore settings on the AppHost settings plane', () => {
	let admin: APIRequestContext
	let member: APIRequestContext
	let registerBefore = ''

	test.beforeAll(async () => {
		admin = await apiAs(ADMIN)
		// Make the non-admin account; a 102 (already exists) is fine on a re-run.
		await admin.post('/ocs/v2.php/cloud/users?format=json', {
			form: { userid: MEMBER.username, password: MEMBER.password },
			failOnStatusCode: false,
		})
		member = await apiAs(MEMBER)
		const settings = await (await admin.get(`${API}/settings`)).json()
		registerBefore = settings.register ?? ''
	})

	test.afterAll(async () => {
		await admin.post(`${API}/settings`, { form: { register: registerBefore || 'petstore' }, failOnStatusCode: false })
		await admin.delete(`/ocs/v2.php/cloud/users/${MEMBER.username}?format=json`, { failOnStatusCode: false })
		await admin.dispose()
		await member.dispose()
	})

	test('an admin reads every setting plus openregisters and isAdmin', async () => {
		const res = await admin.get(`${API}/settings`)
		expect(res.status()).toBe(200)
		const body = await res.json()
		expect(body).toHaveProperty('register')
		expect(body.openregisters).toBe(true)
		expect(body.isAdmin).toBe(true)
	})

	test('a non-admin reads the settings without the register binding', async () => {
		const res = await member.get(`${API}/settings`)
		expect(res.status()).toBe(200)
		const body = await res.json()
		expect(body).not.toHaveProperty('register')
		expect(body.openregisters).toBe(true)
		expect(body.isAdmin).toBe(false)
	})

	test('an admin writes a known key; an unknown key is ignored', async () => {
		const res = await admin.post(`${API}/settings`, { form: { register: 'petstore', unknownKey: 'x' } })
		expect(res.status()).toBe(200)
		const body = await res.json()
		expect(body.success).toBe(true)
		expect(body.config.register).toBe('petstore')
		expect(body.config).not.toHaveProperty('unknownKey')
	})

	test('a non-admin cannot write settings', async () => {
		const res = await member.post(`${API}/settings`, { form: { register: 'other' }, failOnStatusCode: false })
		expect(res.status()).toBe(403)
		const after = await (await admin.get(`${API}/settings`)).json()
		expect(after.register).toBe('petstore')
	})

	test('preferences are per user', async () => {
		const key = `e2e-theme-${Date.now()}`
		expect((await admin.put(`${API}/preferences/${key}`, { form: { value: 'dark' } })).status()).toBe(200)
		expect((await member.put(`${API}/preferences/${key}`, { form: { value: 'light' } })).status()).toBe(200)
		expect((await (await admin.get(`${API}/preferences/${key}`)).json()).value).toBe('dark')
		expect((await (await member.get(`${API}/preferences/${key}`)).json()).value).toBe('light')
	})

	test('an admin reloads the register configuration', async () => {
		const res = await admin.post(`${API}/settings/load`)
		expect(res.status()).toBe(200)
		const body = await res.json()
		expect(body.success).toBe(true)
	})

	test('the app boots and reads its walkthrough preference through the generic controller', async ({ page }) => {
		const guard = attachConsoleGuard(page)
		// The body is read as the response lands: once the page moves on it can no longer be fetched.
		const preferenceCall = page.waitForResponse((r) => r.url().includes('/apps/petstore/api/preferences/') && r.request().method() === 'GET')
			.then(async (r) => ({ status: r.status(), body: await r.json() }))
		await go(page)
		const res = await preferenceCall
		expect(res.status).toBe(200)
		expect(res.body).toHaveProperty('value')
		await expect.poll(() => appMounted(page)).toBe(true)
		await assertCleanChrome(page, guard)
	})
})
