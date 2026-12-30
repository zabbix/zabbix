<?php
/*
** Copyright (C) 2001-2026 Zabbix SIA
**
** This program is free software: you can redistribute it and/or modify it under the terms of
** the GNU Affero General Public License as published by the Free Software Foundation, version 3.
**
** This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
** without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
** See the GNU Affero General Public License for more details.
**
** You should have received a copy of the GNU Affero General Public License along with this program.
** If not, see <https://www.gnu.org/licenses/>.
**/


/**
 * @var CView $this
 */
?>

window.scriptexec_popup = new class {

	/** @type {{logs: {ms: number, level: number, message: string}[], ms: number}} */
	#debug;

	/** @type {HTMLButtonElement|null} */
	#execution_log_button;

	init({debug}) {
		this.#debug = debug;

		this.#execution_log_button = document.getElementById('script_execution_log');

		if (this.#execution_log_button !== null) {
			this.#execution_log_button.addEventListener('click', ({currentTarget}) =>
				this.#openLog(currentTarget)
			);
		}
	}

	#openLog(opener) {
		const content = document.createElement('div');
		const logitems = document.createElement('div');
		const footer = document.createElement('div');

		logitems.className = 'logitems';
		footer.className = 'logtotalms';

		for (const entry of this.#debug.logs) {
			const pre = document.createElement('pre');

			pre.textContent = `${entry.ms} ${entry.level} ${entry.message}`;
			logitems.append(pre);
		}

		content.append(logitems);
		footer.textContent = `${<?= json_encode(_('Time elapsed:')) ?>} ${this.#debug.ms}ms`;

		const overlay = overlayDialogue({
			title: <?= json_encode(_('Script execution log')) ?>,
			content: content,
			class: 'modal-popup modal-popup-generic debug-modal',
			footer: footer,
			buttons: [
				{
					title: <?= json_encode(_('Ok')) ?>,
					cancel: true,
					focused: true,
					action: () => {}
				}
			]
		}, {
			position: Overlay.prototype.POSITION_CENTER,
			trigger_element: opener
		});

		// Display the close button after the screen reader announces the dialog title.
		overlay.$dialogue.$head.$close_button[0].style.display = '';
	}
};
