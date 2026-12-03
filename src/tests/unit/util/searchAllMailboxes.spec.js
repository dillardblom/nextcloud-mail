/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { isJunkMailbox, searchesAllMailboxes } from '../../../util/searchAllMailboxes.js'

describe('searchAllMailboxes', () => {
	it('recognizes a search in all folders', () => {
		expect(searchesAllMailboxes('subject:invoice mailboxes:all match:allof')).toBe(true)
	})

	it('treats other searches and no search as one folder', () => {
		expect(searchesAllMailboxes('subject:mailboxes:all')).toBe(false)
		expect(searchesAllMailboxes('subject:invoice')).toBe(false)
		expect(searchesAllMailboxes(undefined)).toBe(false)
	})

	it('recognizes the junk folder by its special use', () => {
		expect(isJunkMailbox({ databaseId: 3, specialRole: 'junk' }, { junkMailboxId: null })).toBe(true)
	})

	it('recognizes the junk folder set in the account', () => {
		expect(isJunkMailbox({ databaseId: 3, specialRole: undefined }, { junkMailboxId: 3 })).toBe(true)
		expect(isJunkMailbox({ databaseId: 4, specialRole: 'archive' }, { junkMailboxId: 3 })).toBe(false)
		expect(isJunkMailbox({ databaseId: 4, specialRole: 'archive' }, undefined)).toBe(false)
	})
})
