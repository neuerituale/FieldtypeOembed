<?php

/**
 * COPYRIGHT NOTICE
 * Copyright (c) 2023 Neue Rituale GbR
 * @author NR <code@neuerituale.com>
 */

namespace ProcessWire;

/**
 * Oembed value object (formatted value of FieldtypeOembed)
 *
 * Properties compatible with 1.x:
 * @property bool $empty true if no data was found for the URL
 * @property string|null $type oEmbed type: video, rich, photo or link
 * @property string|null $version oEmbed version
 * @property string|null $url Canonical URL
 * @property string|null $title
 * @property string|null $authorName
 * @property string|null $authorUrl
 * @property string|null $providerName
 * @property string|null $providerUrl
 * @property int|null $cacheAge Recommended cache time of the provider (seconds)
 * @property string|null $thumbnailUrl oEmbed thumbnail, otherwise the page image
 * @property int|null $thumbnailWidth
 * @property int|null $thumbnailHeight
 * @property string|null $html Embed code
 * @property int|null $width Width of the embed code
 * @property int|null $height Height of the embed code
 *
 * New in 2.0:
 * @property string|null $description
 * @property float|null $ratio Aspect ratio of the embed code in percent (height / width * 100)
 * @property string|null $image Main image of the page (e.g. og:image)
 * @property string|null $icon Large icon (e.g. apple-touch-icon)
 * @property string|null $favicon
 * @property string[]|null $keywords
 * @property string|null $publishedTime ISO 8601
 * @property string|null $language
 * @property string|null $license License URL
 */
class Oembed extends WireData {

	protected ?Field $field = null;

	protected ?Page $page = null;

	/**
	 * @param Page $page
	 * @param Field $field
	 */
	public function __construct(Page $page, Field $field) {
		parent::__construct();

		$page->wire($this);
		$this->page = $page;
		$this->field = $field;

		$this->set('empty', true);
	}

	/**
	 * Set an oembed property; any property other than "empty" marks the object as not empty
	 *
	 * @param string $key
	 * @param mixed $value
	 * @return WireData|self
	 *
	 */
	public function set($key, $value) {

		// declare as valid
		if($key !== 'empty') $this->set('empty', false);

		return parent::set($key, $value);
	}

	/**
	 * @return string
	 */
	public function render(): string {
		return $this->get('empty') ? '' : (string) $this->get('html');
	}

	/**
	 * Return the rendered output
	 * @return string
	 */
	public function __toString(): string {
		return $this->render();
	}
}

