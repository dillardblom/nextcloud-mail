/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

import { showError } from '@nextcloud/dialogs'
import { createLocalVue, shallowMount } from '@vue/test-utils'
import { readFileSync } from 'node:fs'
import { createPinia, setActivePinia } from 'pinia'
import EnvelopeList from '../../../components/EnvelopeList.vue'
import Nextcloud from '../../../mixins/Nextcloud.js'
import useMainStore from '../../../store/mainStore.js'

const localVue = createLocalVue()

localVue.mixin(Nextcloud)

const flushPromises = () => new Promise((resolve) => setTimeout(resolve))

vi.mock('@nextcloud/dialogs', async (importOriginal) => ({
	...await importOriginal(),
	showError: vi.fn(),
}))

function createContext(deleteThread) {
	const envelopes = [
		{ databaseId: 1, threadRootId: 'a' },
		{ databaseId: 2, threadRootId: 'b' },
		{ databaseId: 3, threadRootId: 'c' },
	]
	return {
		selectedEnvelopes: envelopes.slice(0, 2),
		sortedEnvelops: envelopes,
		$route: { params: { mailboxId: 10, threadId: 99 } },
		$router: { push: vi.fn() },
		mainStore: { deleteThread },
		unselectAll: vi.fn(),
	}
}

describe('EnvelopeList', () => {
	beforeEach(() => {
		vi.clearAllMocks()
	})

	it('deletes the selected threads one after another', async () => {
		const pending = []
		const deleteThread = vi.fn(() => new Promise((resolve) => pending.push(resolve)))
		const context = createContext(deleteThread)

		const done = EnvelopeList.methods.deleteAllSelected.call(context)
		await flushPromises()
		const callsBeforeFirstFinished = deleteThread.mock.calls.length
		pending[0]()
		await flushPromises()
		pending[1]()
		await done

		expect(callsBeforeFirstFinished).toBe(1)
		expect(deleteThread).toHaveBeenCalledTimes(2)
		expect(deleteThread).toHaveBeenNthCalledWith(2, { envelope: context.selectedEnvelopes[1] })
		expect(context.unselectAll).toHaveBeenCalled()
	})

	it('stops at the first failed thread', async () => {
		const deleteThread = vi.fn().mockRejectedValue(new Error('denied'))
		const context = createContext(deleteThread)

		await EnvelopeList.methods.deleteAllSelected.call(context)

		expect(deleteThread).toHaveBeenCalledTimes(1)
		expect(showError).toHaveBeenCalledTimes(1)
		expect(context.unselectAll).toHaveBeenCalled()
	})
})

describe('EnvelopeList junk selection', () => {
	let store
	let ctx

	beforeEach(() => {
		setActivePinia(createPinia())
		store = useMainStore()
		store.accountsUnmapped[42] = { junkMailboxId: 10 }
		store.mailboxes[1] = { databaseId: 1, specialRole: 'inbox' }
		store.mailboxes[5] = { databaseId: 5, specialRole: 'junk' }
		store.toggleEnvelopeJunk = vi.fn()
		store.moveEnvelopeToJunk = vi.fn().mockResolvedValue(true)
		ctx = {
			mainStore: store,
			selectedEnvelopes: [],
			unselectAll: vi.fn(),
		}
	})

	it('offers not spam for an unflagged message in the junk mailbox', () => {
		const envelope = { accountId: 42, mailboxId: 5, flags: {} }
		ctx.selectedEnvelopes = [envelope]

		expect(EnvelopeList.computed.isAtLeastOneSelectedJunk.call(ctx)).toBe(true)
		expect(EnvelopeList.computed.isAtLeastOneSelectedNotJunk.call(ctx)).toBe(false)
	})

	it('marks unflagged messages in the junk mailbox as not junk', async () => {
		const envelope = { accountId: 42, mailboxId: 5, flags: {} }
		ctx.selectedEnvelopes = [envelope]

		await EnvelopeList.methods.markSelectionNotJunk.call(ctx)

		expect(store.toggleEnvelopeJunk).toHaveBeenCalledTimes(1)
		expect(store.toggleEnvelopeJunk).toHaveBeenCalledWith({ envelope, removeEnvelope: true })
	})

	it('does not mark an unflagged inbox message as not junk', async () => {
		const envelope = { accountId: 42, mailboxId: 1, flags: {} }
		ctx.selectedEnvelopes = [envelope]

		await EnvelopeList.methods.markSelectionNotJunk.call(ctx)

		expect(store.toggleEnvelopeJunk).not.toHaveBeenCalled()
	})

	describe('read and unread actions of the selection', () => {
		const unreadThread = { databaseId: 1, threadRootId: 'a', flags: { seen: true }, threadHasUnread: true }
		const readMessage = { databaseId: 2, threadRootId: 'b', flags: { seen: true }, threadHasUnread: false }

		beforeEach(() => {
			showError.mockClear()
		})

		const contextFor = (...selected) => {
			setActivePinia(createPinia())
			const store = useMainStore()
			store.preferences['layout-message-view'] = 'threaded'
			store.setThreadSeen = vi.fn()
			return { selectedEnvelopes: selected, mainStore: store, unselectAll: vi.fn(), markSelectedSeen: EnvelopeList.methods.markSelectedSeen }
		}

		it('offers to mark a thread with an unread message read, not unread', () => {
			const context = contextFor(unreadThread)

			expect(EnvelopeList.computed.isAtLeastOneSelectedUnread.call(context)).toBe(true)
			expect(EnvelopeList.computed.isAtLeastOneSelectedRead.call(context)).toBe(false)
		})

		it('offers both actions for a mixed selection', () => {
			const context = contextFor(unreadThread, readMessage)

			expect(EnvelopeList.computed.isAtLeastOneSelectedUnread.call(context)).toBe(true)
			expect(EnvelopeList.computed.isAtLeastOneSelectedRead.call(context)).toBe(true)
		})

		it('marks the selected threads read through the store', async () => {
			const context = contextFor(unreadThread, readMessage)

			await EnvelopeList.methods.markSelectedSeen.call(context, true)

			expect(context.mainStore.setThreadSeen).toHaveBeenCalledWith({ envelope: unreadThread, seen: true })
			expect(context.mainStore.setThreadSeen).toHaveBeenCalledWith({ envelope: readMessage, seen: true })
			expect(context.unselectAll).toHaveBeenCalled()
		})

		it('marks the selected threads unread through the store', async () => {
			const context = contextFor(readMessage)

			await EnvelopeList.methods.markSelectedSeen.call(context, false)

			expect(context.mainStore.setThreadSeen).toHaveBeenCalledWith({ envelope: readMessage, seen: false })
		})
		it('starts marking all selected threads at once', async () => {
			const context = contextFor(unreadThread, readMessage)
			context.mainStore.setThreadSeen = vi.fn(() => new Promise(() => {}))

			EnvelopeList.methods.markSelectedSeen.call(context, true)
			await flushPromises()

			expect(context.mainStore.setThreadSeen).toHaveBeenCalledTimes(2)
		})

		it('continues with the remaining threads and reports the failures once', async () => {
			const context = contextFor(unreadThread, readMessage)
			context.mainStore.setThreadSeen = vi.fn().mockRejectedValue(new Error('offline'))

			await EnvelopeList.methods.markSelectedSeen.call(context, true)

			expect(context.mainStore.setThreadSeen).toHaveBeenCalledTimes(2)
			expect(showError).toHaveBeenCalledTimes(1)
		})

		it('marks all selected threads although the selection is cleared meanwhile', async () => {
			const context = contextFor(unreadThread, readMessage)
			context.unselectAll = vi.fn(() => {
				context.selectedEnvelopes.length = 0
			})

			await EnvelopeList.methods.markSelectedSeen.call(context, true)

			expect(context.mainStore.setThreadSeen).toHaveBeenCalledTimes(2)
		})

		it('uses the right button for each action', () => {
			const source = readFileSync(`${process.cwd()}/src/components/EnvelopeList.vue`, 'utf8')

			expect(source).toMatch(/v-if="isAtLeastOneSelectedUnread"[^>]*?:title="n\('mail', 'Mark \{number\} read'[^>]*?@click\.prevent="markSelectedSeen\(true\)"/s)
			expect(source).toMatch(/v-if="isAtLeastOneSelectedRead"[^>]*?:title="n\('mail', 'Mark \{number\} unread'[^>]*?@click\.prevent="markSelectedSeen\(false\)"/s)
		})
	})
})

function envelope(databaseId, accountId, mailboxId) {
	return {
		databaseId,
		accountId,
		mailboxId,
		flags: { seen: true, flagged: false, $junk: false, important: false },
		tags: [],
	}
}

describe('EnvelopeList archive and range selection', () => {
	let store
	let view

	beforeEach(() => {
		setActivePinia(createPinia())
		store = useMainStore()
		store.accountsUnmapped[1] = { archiveMailboxId: 12 }
		store.accountsUnmapped[2] = { archiveMailboxId: null }
		store.mailboxes[11] = { databaseId: 11 }
		store.mailboxes[12] = { databaseId: 12 }
		store.mailboxes[13] = { databaseId: 13, myAcls: 'lr' }
		store.mailboxes[21] = { databaseId: 21 }
		store.moveThread = vi.fn().mockResolvedValue(undefined)

		view = shallowMount(EnvelopeList, {
			propsData: {
				account: { isUnified: true },
				mailbox: { databaseId: 11 },
				envelopes: [
					envelope(101, 1, 11),
					envelope(102, 1, 12),
					envelope(103, 2, 21),
					envelope(104, 1, 13),
					envelope(105, 1, 11),
				],
			},
			mocks: { $route: { params: {} } },
			localVue,
		})
	})

	it('archives only the selected threads that can go to their account archive', async () => {
		view.vm.selectAll()

		expect(view.vm.archivableSelection.map((env) => env.databaseId)).toEqual([101, 105])

		await view.vm.archiveAllSelected()

		expect(store.moveThread).toHaveBeenCalledTimes(2)
		expect(store.moveThread).toHaveBeenCalledWith({ envelope: expect.objectContaining({ databaseId: 101 }), destMailboxId: 12 })
		expect(store.moveThread).toHaveBeenCalledWith({ envelope: expect.objectContaining({ databaseId: 105 }), destMailboxId: 12 })
		expect(view.vm.selection).toEqual([])
	})

	it('offers no archive when nothing selected can be archived', () => {
		view.vm.setEnvelopeSelected(view.vm.sortedEnvelops[2], true)

		expect(view.vm.archivableSelection).toEqual([])
	})

	it('selects a range from the last clicked message after new messages arrived above it', async () => {
		view.vm.onEnvelopeSelectToggle(view.vm.sortedEnvelops[1], true)
		await view.setProps({ envelopes: [envelope(106, 1, 11), envelope(107, 1, 11), ...view.props('envelopes')] })

		view.vm.onEnvelopeSelectMultiple(view.vm.sortedEnvelops[5])

		expect(view.vm.selection.slice().sort()).toEqual([102, 103, 104])
	})

	it('selects a range from the open message when the last clicked message is gone', async () => {
		view.vm.$route.params.threadId = '103'
		view.vm.onEnvelopeSelectToggle(view.vm.sortedEnvelops[4], true)
		await view.setProps({ envelopes: view.props('envelopes').slice(0, 4) })

		view.vm.onEnvelopeSelectMultiple(view.vm.sortedEnvelops[0])

		expect(view.vm.selection.slice().sort()).toEqual([101, 102, 103])
	})
})
