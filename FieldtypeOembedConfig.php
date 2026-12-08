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
			'customEndpoints' => '',
			'oembedQueryParameters' => '',

			// domains
			'domainMode' => 'all',
			'domains' => '',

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
			'description' => $this->_('LazyCron refreshes the expired oembed data of all oembed fields in this interval. Leave empty to refresh manually instead, e.g. with a real cron job or the module ProcessCronJobs:'),
			'notes' =>
				"`\$modules->get('FieldtypeOembed')->refreshOembedData(null, 50);`\n" .
				$this->_('When an entry expires is defined by the cache time of each field: Setup > Fields > (oembed field) > Details > Cache time.'),
			'options' => $this->get('timeFuncs'),
			'columnWidth' => 60,
		]);
		$fieldset->add([
			'type' => 'Integer',
			'name' => 'refreshMax',
			'label' => $this->_('Maximum pages per cron run'),
			'description' => $this->_('Expired entries are refreshed oldest first.'),
			'notes' => $this->_('`0` is unlimited.'),
			'size' => 0, // full width
			'min' => 0,
			'columnWidth' => 40,
		]);

		// Providers
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetProviders', $this->_('Providers'));
		$fieldset->add([
			'type' => 'Textarea',
			'name' => 'customEndpoints',
			'label' => $this->_('Custom oEmbed endpoints (JSON)'),
			'description' => $this->_('For providers that are not included (see "Included providers"), or to replace the handling of an included domain. Enter a JSON object: key = domain, value = oEmbed endpoint of the provider (from its API documentation, must return oEmbed JSON).'),
			'notes' =>
				$this->_('**Domain**: subdomains are included (`example.com` also matches `www.example.com` and `video.example.com`), scheme, `www.` and path are ignored. The most specific domain wins (`music.example.com` before `example.com`).') . "\n" .
				$this->_('**Endpoint with `:url`**: the placeholder is replaced by the URL-encoded page URL, e.g. `https://example.com/oembed?url=:url`.') . "\n" .
				$this->_('**Endpoint without `:url`**: `url` and `format=json` are added as query parameters, e.g. `https://example.com/oembed`.') . "\n" .
				$this->_('"Additional oEmbed query parameters" are added in both cases.') . ' ' .
				$this->_('An adapter or bundled endpoint of the same domain is replaced (e.g. the special handling of YouTube). If the endpoint returns no data, OpenGraph/meta data of the page are used.') . "\n" .
				$this->_('**Not needed** if the page source already contains `<link rel="alternate" type="application/json+oembed" href="…">` (e.g. WordPress, Mastodon): the endpoint is then found automatically. Check: view the page source and search for `json+oembed`.'),
			'placeholder' => "{\n  \"example.com\": \"https://example.com/oembed?url=:url\",\n  \"videos.example.org\": \"https://api.example.org/oembed.json\"\n}",
			'rows' => 5,
		]);
		$fieldset->add([
			'type' => 'Textarea',
			'name' => 'oembedQueryParameters',
			'label' => $this->_('Additional oEmbed query parameters (JSON)'),
			'description' => $this->_('Added to every oEmbed request.'),
			'notes' => '`{"maxwidth": 800}`',
			'rows' => 3,
			'collapsed' => Inputfield::collapsedBlank,
		]);

		// Domains
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetDomains', $this->_('Domains'));
		$fieldset->add([
			'type' => 'Radios',
			'name' => 'domainMode',
			'label' => $this->_('Allowed URLs'),
			'options' => [
				'all' => $this->_('All domains'),
				'allow' => $this->_('Only the listed domains'),
				'block' => $this->_('All domains except the listed domains'),
			],
			'columnWidth' => 34,
		]);
		$fieldset->add([
			'type' => 'Textarea',
			'name' => 'domains',
			'label' => $this->_('Domains'),
			'description' => $this->_('One domain per line, subdomains included (`youtube.com` also matches `www.youtube.com` and `m.youtube.com`). URLs of other domains are not fetched and saved without oembed data.'),
			'notes' => $this->_('Existing entries are updated on the next save or refresh.'),
			'rows' => 6,
			'showIf' => 'domainMode!=all',
			'columnWidth' => 66,
		]);

		// Settings from $config (site/config.php)
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetConfigSettings', $this->_('Access tokens and Twitch parent domain'));
		$fieldset->collapsed = Inputfield::collapsedYes;
		$fieldset->add([
			'type' => 'Markup',
			'name' => 'configSettings',
			'label' => $this->_('Settings in /site/config.php'),
			'description' => $this->_('These settings are not stored in the database, so they can differ per environment (e.g. development, staging, production). Define them in /site/config.php:'),
			'value' => $this->renderConfigSettings(),
		]);

		// Known providers
		$fieldset = $inputfields->new('fieldset', 'fieldsetKnownProviders', $this->_('Included providers'));
		$fieldset->collapsed = Inputfield::collapsedYes;
		$fieldset->add([
			'type' => 'Markup',
			'name' => 'knownProviders',
			'label' => $this->_('How URLs are resolved'),
			'value' => $this->renderKnownProviders(),
		]);

		// HTTP
		/** @var InputfieldFieldset $fieldset */
		$fieldset = $inputfields->new('fieldset', 'fieldsetHttp', $this->_('HTTP'));
		$fieldset->collapsed = Inputfield::collapsedYes;
		$fieldset->add([
			'type' => 'Integer',
			'name' => 'timeout',
			'label' => $this->_('Timeout (seconds)'),
			'size' => 0, // full width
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

	/**
	 * config.php example and status of the settings from $config
	 * @return string
	 */
	protected function renderConfigSettings(): string {

		/** @var FieldtypeOembed $fieldtype */
		$fieldtype = $this->modules->get('FieldtypeOembed');
		$settings = [
			'facebookToken' => $this->_('Meta app access token, required for Facebook posts and videos'),
			'instagramToken' => $this->_('Meta app access token, required for Instagram posts'),
			'twitterToken' => $this->_('optional, improves the data of X/Twitter posts'),
			'twitchParent' => $this->_('domain the Twitch player is embedded on, default: current host'),
		];

		$code = "\$config->" . FieldtypeOembed::configName . " = [\n";
		foreach($settings as $name => $label) $code .= "\t'$name' => '', // $label\n";
		$code .= "];";

		$status = [];
		foreach(array_keys($settings) as $name) {
			$value = $fieldtype->getConfigSetting($name);
			$set = strlen($value) > 0;
			$icon = "<i class='fa fa-fw fa-" . ($set ? 'check-circle' : 'circle-o') . "'></i>";
			if($name === 'twitchParent') {
				// not secret: show the value
				$text = $set
					? sprintf($this->_('is %s'), '<code>' . $this->sanitizer->entities($value) . '</code>')
					: sprintf($this->_('is not set, the current host is used (now: %s). Set it to the production domain, the Twitch player only runs on this domain.'), '<code>' . $this->sanitizer->entities((string) $this->config->httpHost) . '</code>');
			} else {
				$text = $set
					? $this->_('is set')
					: $this->_('is not set');
			}
			$status[] = "$icon <code>$name</code> $text";
		}

		return '<pre style="white-space: pre-wrap">' . $this->sanitizer->entities($code) . '</pre><p>' . implode('<br>', $status) . '</p>';
	}

	/**
	 * List of the providers included in embed/embed
	 * @return string
	 */
	protected function renderKnownProviders(): string {

		/** @var FieldtypeOembed $fieldtype */
		$fieldtype = $this->modules->get('FieldtypeOembed');
		try {
			$providers = $fieldtype->getKnownProviders();
		} catch(\Throwable $exception) {
			return '<p>' . $this->sanitizer->entities($exception->getMessage()) . '</p>';
		}

		$list = fn(array $domains) => '<p style="columns: 14em; font-size: .9em">' . implode('<br>', array_map([$this->sanitizer, 'entities'], $domains)) . '</p>';
		$custom = array_keys($fieldtype->getCustomEndpoints());
		sort($custom);

		$out = '<p>' . $this->_('embed/embed does not need a provider list. For every URL it tries, in this order:') . '</p><ol>' .
			'<li>' . $this->_('an adapter for the domain (special handling, see below)') . '</li>' .
			'<li>' . $this->_('a custom oEmbed endpoint (setting above) or one of the bundled oEmbed endpoints (see below)') . '</li>' .
			'<li>' . $this->_('oEmbed discovery: the page links its oEmbed endpoint itself (e.g. WordPress, Mastodon)') . '</li>' .
			'<li>' . $this->_('OpenGraph, Twitter cards and HTML meta data: a link preview without embed code (type "link")') . '</li>' .
			'</ol><p>' . $this->_('You only need to add providers that support none of these, or that need an access token (Facebook, Instagram). Use the setting "Domains" to restrict the allowed URLs.') . '</p>';

		if(count($custom)) $out .= '<h3>' . $this->_('Custom oEmbed endpoints') . ' (' . count($custom) . ')</h3>' . $list($custom);
		$out .= '<h3>' . $this->_('Adapters') . ' (' . count($providers['adapters']) . ')</h3>' . $list($providers['adapters']);
		$out .= '<h3>' . $this->_('Bundled oEmbed endpoints') . ' (' . count($providers['oembed']) . ')</h3>' . $list($providers['oembed']);

		return $out;
	}
}
