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


require_once 'vendor/autoload.php';
require_once __DIR__.'/../CElement.php';

use Facebook\WebDriver\Exception\ElementClickInterceptedException;
use Facebook\WebDriver\Exception\ElementNotInteractableException;

/**
 * Dashboard widget element.
 */
class CWidgetElement extends CElement {

	/**
	 * Get refresh interval of widget.
	 *
	 * @return integer
	 */
	public function getRefreshInterval() {
		$this->getHeader()->hoverMouse();
		$this->query('xpath:.//button[contains(@class, "js-widget-action")]')->waitUntilPresent()->one()->forceClick();
		$menu = CPopupMenuElement::find()->waitUntilVisible()->one();
		$aria_label = explode(', ', $menu->getSelected()->getAttribute('aria-label'), 3);

		return $aria_label[1];
	}

	/**
	 * Get time interval of widget.
	 *
	 * @return string
	 */
	public function getTimeInterval() {
		$this->getHeader()->hoverMouse();
		$this->query('xpath:.//li[@class="widget-info-button"]/button')->waitUntilPresent()->one()->click(true);
		$hintbox = $this->query('xpath://div[contains(@class, "overlay-dialogue hintbox wordbreak")]')->waitUntilVisible()->one();
		$hint_text = $hintbox->getText();

		return $hint_text;
	}

	/**
	 * Get header of widget.
	 *
	 * @return CElement
	 */
	public function getHeader() {
		return $this->query('xpath:.//div[contains(@class, "dashboard-grid-widget-header") or'.
				' contains(@class, "dashboard-grid-iterator-header")]/h4')->one();
	}

	/**
	 * Get header text of widget.
	 *
	 * @return string
	 */
	public function getHeaderText() {
		return $this->getHeader()->getText();
	}

	/**
	 * Get content of widget.
	 *
	 * @return CElement
	 */
	public function getContent() {
		return $this->query('xpath:.//div[contains(@class, "dashboard-grid-widget-contents") or'.
				' contains(@class, "dashboard-grid-iterator-contents")]')->one();
	}

	/**
	 * Check if widget is editable (widget edit button is present).
	 *
	 * @return boolean
	 */
	public function isEditable() {
		return $this->query('xpath:.//button[contains(@class, "js-widget-edit")]')->one()->isPresent();
	}

	/**
	 * Get widget configuration form.
	 *
	 * @return CFormElement
	 */
	public function edit() {
		/*
		 * Query the button first: it reloads the widget if the dashboard re-rendered (the mouse actions below would
		 * throw on a stale widget instead of reloading it).
		 * Hovering a widget in edit mode re-renders its header, so query the button again after the hover.
		 */
		$this->query('xpath:.//button[contains(@class, "js-widget-edit")]')->waitUntilPresent()->one();
		$this->hoverMouse();
		$button = $this->query('xpath:.//button[contains(@class, "js-widget-edit")]')->waitUntilPresent()->one();
		$button->hoverMouse();

		/*
		 * Hovering a widget in edit mode adds resize handles, and the top resize border (ui-resizable-border-n) can
		 * overlap the edit button and intercept the click, or the widget may re-render and the button is briefly not
		 * interactable. If that happens, re-query the button, scroll it into view, then click again.
		 */
		try {
			$button->click();
		}
		catch (ElementClickInterceptedException | ElementNotInteractableException $exception) {
			$button = $this->query('xpath:.//button[contains(@class, "js-widget-edit")]')->waitUntilPresent()->one();
			$button->scrollIntoView();
			// Scrolling can move the widget away from the mouse and hide the header, hover it again before the click.
			$this->hoverMouse();
			$button->hoverMouse()->click();
		}

		return $this->query('xpath://div[@data-dialogueid="widget_form"]//form')->waitUntilVisible()
				->asForm()->one();
	}

	/**
	 * @inheritDoc
	 */
	public function getReadyCondition() {
		$target = $this;

		return function () use ($target) {
			return ($target->query('xpath:.//div[contains(@class, "is-loading")]')->one(false)->isValid() === false);
		};
	}

	/**
	 * @inheritDoc
	 */
	public function isReady() {
		return call_user_func([$this, 'getReadyCondition']);
	}
}
