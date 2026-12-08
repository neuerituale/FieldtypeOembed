<?php

/**
 * COPYRIGHT NOTICE
 * Copyright (c) 2023 Neue Rituale GbR
 * @author NR <code@neuerituale.com>
 */

namespace ProcessWire;

class FieldtypeOembedConfig extends ModuleConfig
{
	/**
	 * @return array
	 * @throws WireException
	 */
	public function getDefaults(): array {

		// get schedules from Lazy Cron
		/** @var LazyCron $lazyCronInstance */
		$lazyCronInstance = $this->modules->get('LazyCron');
		$getTimeFuncsFunction = function() { return $this->timeFuncs; };

		return [
			// refresh
			'cronSchedule' => 604800,
			'timeFuncs' => $getTimeFuncsFunction->call($lazyCronInstance),
			'refreshMax' => 50,

			// providers
			'facebookToken' => '',
			'instagramToken' => '',
			'twitterToken' => '',
			'twitchParent' => '',
			'customEndpoints' => '',
			'oembedQueryParameters' => '',

			// http
			'timeout' => 10,
			'userAgent' => '',
			'allowPrivateNetworks' => 0,
		];
	}

	/**
	 * @return InputfieldWrapper
	 */
	public function getInputfields(): InputfieldWrapper {

		$inputfields = parent::getInputfields();

		// Refresh
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetRefresh', $this->_('Refresh'));
		$fieldset->add([
			'type' => 'Select',
			'name' => 'cronSchedule',
			'label' => $this->_('Cron schedule'),
			'description' => $this->_('If selected, LazyCron refreshes the expired oembed data of all oembed fields.'),
			'options' => $this->get('timeFuncs'),
			'columnWidth' => 50,
		]);
		$fieldset->add([
			'type' => 'Integer',
			'name' => 'refreshMax',
			'label' => $this->_('Maximum pages per cron run'),
			'description' => $this->_('Expired entries are refreshed oldest first. `0` = unlimited.'),
			'min' => 0,
			'columnWidth' => 50,
		]);

		// Providers
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetProviders', $this->_('Providers'));
		$fieldset->add([
			'type' => 'Text',
			'name' => 'facebookToken',
			'label' => $this->_('Facebook token'),
			'description' => $this->_('Required for Facebook posts and videos (Meta app access token).'),
			'columnWidth' => 34,
		]);
		$fieldset->add([
			'type' => 'Text',
			'name' => 'instagramToken',
			'label' => $this->_('Instagram token'),
			'description' => $this->_('Required for Instagram posts (Meta app access token).'),
			'columnWidth' => 33,
		]);
		$fieldset->add([
			'type' => 'Text',
			'name' => 'twitterToken',
			'label' => $this->_('X/Twitter token'),
			'description' => $this->_('Optional, improves the data of X/Twitter posts.'),
			'columnWidth' => 33,
		]);
		$fieldset->add([
			'type' => 'Text',
			'name' => 'twitchParent',
			'label' => $this->_('Twitch parent domain'),
			'description' => $this->_('Domain the Twitch player is embedded on.'),
			'notes' => sprintf($this->_('Empty = %s'), $this->config->httpHost),
		]);
		$fieldset->add([
			'type' => 'Textarea',
			'name' => 'customEndpoints',
			'label' => $this->_('Custom oEmbed endpoints (JSON)'),
			'description' => $this->_('Domain (incl. subdomains) → oEmbed endpoint. `:url` is replaced by the URL, otherwise `url` and `format=json` are added as query parameters.'),
			'notes' => '`{"example.com": "https://example.com/oembed?url=:url"}`',
			'rows' => 5,
			'columnWidth' => 50,
		]);
		$fieldset->add([
			'type' => 'Textarea',
			'name' => 'oembedQueryParameters',
			'label' => $this->_('Additional oEmbed query parameters (JSON)'),
			'description' => $this->_('Added to every oEmbed request.'),
			'notes' => '`{"maxwidth": 800}`',
			'rows' => 5,
			'columnWidth' => 50,
		]);

		// HTTP
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetHttp', $this->_('HTTP'));
		$fieldset->collapsed = Inputfield::collapsedYes;
		$fieldset->add([
			'type' => 'Integer',
			'name' => 'timeout',
			'label' => $this->_('Timeout (seconds)'),
			'min' => 1,
			'columnWidth' => 34,
		]);
		$fieldset->add([
			'type' => 'Text',
			'name' => 'userAgent',
			'label' => $this->_('User agent'),
			'notes' => $this->_('Empty = default of embed/embed'),
			'columnWidth' => 33,
		]);
		$fieldset->add([
			'type' => 'Checkbox',
			'name' => 'allowPrivateNetworks',
			'label' => $this->_('Allow private networks'),
			'checkboxLabel' => $this->_('Allow URLs on local/private addresses'),
			'description' => $this->_('By default, requests to loopback and private IP ranges are blocked (SSRF protection). Enable only for intranet or development hosts.'),
			'columnWidth' => 33,
		]);

		// validate JSON fields
		foreach(['customEndpoints', 'oembedQueryParameters'] as $name) {
			$value = (string) $this->modules->getConfig('FieldtypeOembed', $name);
			if(strlen(trim($value)) && !is_array(json_decode($value, true))) {
				$inputfields->getChildByName($name)->error($this->_('Invalid JSON'));
			}
		}

		return $inputfields;
	}
}
