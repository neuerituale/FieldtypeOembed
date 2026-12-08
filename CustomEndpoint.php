<?php

/**
 * COPYRIGHT NOTICE
 * Copyright (c) 2023 Neue Rituale GbR
 * @author NR <code@neuerituale.com>
 */

namespace ProcessWire\FieldtypeOembed;

use Embed\Extractor as BaseExtractor;
use Embed\OEmbed as BaseOEmbed;
use Psr\Http\Message\UriInterface;

/**
 * embed/embed adapter for oEmbed endpoints configured in the module settings ("Custom oEmbed endpoints")
 *
 * Registered by FieldtypeOembed::createEmbed() for each configured domain (subdomains included).
 * The endpoints are passed as setting `fieldtypeoembed:endpoints` (domain => endpoint).
 * Only loaded after the embed/embed autoloader.
 */
class CustomEndpointExtractor extends BaseExtractor {

	const settingName = 'fieldtypeoembed:endpoints';

	public function createCustomDetectors(): array {
		$this->oembed = new CustomEndpointOEmbed($this);
		return [];
	}
}

class CustomEndpointOEmbed extends BaseOEmbed {

	/**
	 * Use the configured endpoint for the domain, fall back to the default detection
	 * @return UriInterface|null
	 */
	protected function detectEndpoint(): ?UriInterface {

		$endpoint = $this->findEndpoint($this->extractor->getUri()->getHost());
		if($endpoint === null) return parent::detectEndpoint();

		$url = (string) $this->extractor->getUri();
		$crawler = $this->extractor->getCrawler();

		// placeholder: query parameters are not added automatically
		if(str_contains($endpoint, ':url')) {
			$uri = $crawler->createUri(str_replace(':url', rawurlencode($url), $endpoint));
			parse_str($uri->getQuery(), $query);
			$extra = $this->getOembedQueryParameters($url);
			unset($extra['url']);
			return $uri->withQuery(http_build_query($query + $extra));
		}

		$uri = $crawler->createUri($endpoint);
		parse_str($uri->getQuery(), $query);
		return $uri->withQuery(http_build_query($this->getOembedQueryParameters($url) + $query));
	}

	/**
	 * @param string $host
	 * @return string|null
	 */
	protected function findEndpoint(string $host): ?string {
		$endpoints = $this->extractor->getSetting(CustomEndpointExtractor::settingName);
		if(!is_array($endpoints)) return null;
		foreach($endpoints as $domain => $endpoint) {
			if($host === $domain || str_ends_with($host, ".$domain")) return (string) $endpoint;
		}
		return null;
	}
}
