/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

export const ALL_MAILBOXES_FILTER = 'mailboxes:all'

/**
 * @param {string|undefined} query the search query of an envelope list
 * @return {boolean} whether the list holds messages of all mailboxes of the account
 */
export function searchesAllMailboxes(query) {
	return (query ?? '').split(' ').includes(ALL_MAILBOXES_FILTER)
}

/**
 * @param {object} mailbox the mailbox of a message
 * @param {object|undefined} account the account of the mailbox
 * @return {boolean} whether the mailbox holds junk
 */
export function isJunkMailbox(mailbox, account) {
	return mailbox.specialRole === 'junk' || (account?.junkMailboxId ?? null) === mailbox.databaseId
}
