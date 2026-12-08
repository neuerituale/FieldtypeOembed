# FieldtypeOembed

## What it does

Store, collect and update oembed data from external sources.
This module uses the PHP library [embed/embed](https://github.com/php-embed/Embed) by Oscar Otero and
adds some processwire magic. It is inspired by Ryan's example module FieldtypeEvents and the TextformatterOEmbed module by felixwahner. Thanks!

## Features
- Simple embedding of content via oEmbed endpoints, OpenGraph/Twitter cards and HTML metadata
- Backend preview
- Searching in oembed data with `$pages->find()`
- Autoupdate with LazyCron
- Works in repeaters, repeater matrix and as [custom field of file/image fields](https://processwire.com/blog/posts/pw-3.0.142/#custom-fields-for-files-images)
- Support for [ProcessGraphQL](https://processwire.com/modules/process-graph-ql/) with the additional module *GraphQLFieldtypeOembed*
- Customize results with [hooks](#hooks)

## Requirements
- PHP 8.2 or newer with the extensions `curl`, `dom`, `json` and `mbstring`
- Recommended: PHP extension `intl`, so that internationalized domain names (e.g. `bücher.de`) can be checked
  against local/private addresses (see *Allow private networks*)
- ProcessWire 3
- MySQL 5.7.8+ or MariaDB 10.2.7+ (JSON column)

## Install

1. Copy the files for this module to /site/modules/FieldtypeOembed/
2. Execute the following command in the /site/modules/FieldtypeOembed/ directory.
   ```bash
   composer install
   ```
3. In admin: Modules > Refresh. Install Fieldtype > Oembed.
4. Create a new field of type Oembed, and name it whatever you would
   like. In our examples we named it simply "embed".
5. Add the field to a template and edit a page using that template. Enter a (embed)-url in the field and save the page.

**Run `composer install` in the module directory again after every update** that was not done with Composer (e.g. via
the modules directory or ProcessWireUpgrade): the update replaces the module directory including `vendor/`. Until then
no oembed data can be fetched; existing data is kept and shown. Superusers see a warning on every admin page
(incl. Modules > Refresh), and the field shows an error in the page editor.

## Translations
A German translation is included (`languages/de.csv`). To install it: `Modules` > `Configure` > `FieldtypeOembed` >
*Module Information* > *Languages* > *install translations*, then select the file for your German language.

## Install via composer
1. Execute the following command in your website root directory.
   ```bash
   composer require nr/fieldtypeoembed
   ```

## Upgrading from 1.x to 2.0

Version 2.0 replaces the unmaintained [Essence](https://github.com/essence/essence) library with
[embed/embed](https://github.com/php-embed/Embed) and no longer extends the core `FieldtypeURL`.

1. Make sure the server runs **PHP 8.2** or newer.
2. Update the module files and run `composer install` (or `composer update nr/fieldtypeoembed` in the website root).
3. In admin: Modules > Refresh. The upgrade
   - marks all stored oembed entries as expired, so LazyCron fetches them again with embed/embed
     (oldest first, limited by *Maximum pages per cron run*),
   - removes the Essence setting *Custom Providers*. Its old value is written to the `oembed-refresh` log.
4. Check the [module settings](#module-settings): add [access tokens](#access-tokens-and-twitch-parent-domain) (e.g. Instagram) in `/site/config.php`, re-create custom providers as
   [custom oEmbed endpoints](#custom-oembed-endpoints) or [adapters](#hooks) and disabled providers as
   [blocked domains](#allowed-domains).
5. Replace hooks on removed methods (see below).

Existing data keeps working until it is refreshed: the stored property names are the same as in 1.x.

### Breaking changes in 2.0
- **PHP 8.2** is required.
- **Essence is replaced by embed/embed.**
  - The module setting *Custom Providers* (Essence JSON) is removed, see [custom oEmbed endpoints](#custom-oembed-endpoints).
    Disabling providers (`false`) is replaced by [allowed domains](#allowed-domains).
  - Every URL returns data now, at least a link preview from OpenGraph/meta data (see [included providers](#included-providers)).
  - Hooks `getEssence()` and `validateEssenceResult()` are replaced by [`createEmbed()` and `validateResult()`](#hooks).
    `arrayMapKeys()` is removed; the mapping is done in the new hook `mapInfo()`.
  - `url` is the canonical URL of the provider (e.g. `https://` instead of `http://`).
  - Some providers deliver different values than with Essence (e.g. title or thumbnail size).
  - Requests to local/private addresses are blocked unless *Allow private networks* is enabled.
- **`FieldtypeOembed` no longer extends `FieldtypeURL`.**
  - `$field->type instanceof FieldtypeURL` (or `FieldtypeText`) is `false`.
  - The field settings of URL/text fields (relative URLs, add root, quotes, text formatters) are removed.
    The IDN setting is kept (see [field settings](#field-settings)).
  - Only absolute http(s) URLs are accepted; other values are saved as empty.
  - The database schema is unchanged; selectors on the URL (`embed%=youtube`, `embed=…`) work as before.
- **Default cache time is 60 days** (before: 100 days). Only affects fields without a saved cache time.

### Breaking changes in 1.2.0 (upgrading from 1.1.x)
- **Empty fields return an empty `Oembed` object instead of `null`.**
  Checks like `if($page->embed)`, `$page->embed ?: …` or `$page->embed ?? …` now always treat the field as filled.
  Use `$page->embed->empty` instead (see [Check emptiness](#check-emptiness)).
- **The unformatted blank value is an empty string.** `$page->getUnformatted('embed')` now always returns the URL
  string (`''` if empty), never an `Oembed` object.
- **The `date` property is no longer formatted.** Previously `date` was converted to ISO 8601 (`wireDate('c', …)`);
  now the raw value from the provider is returned.
- **Selectors on oembed properties compare real values.** `embed.width>=200`, `<`, `>`, `<=`, `!=` now compare
  as expected (before, they effectively only matched equality). Numeric values are compared as numbers, so e.g.
  `embed.title=2024` also matches titles starting with `2024`. Invalid operators throw a `WireException`
  (before: `mysqli_sql_exception`).
- **Fetch errors no longer abort saving.** Errors are logged to `oembed-refresh`; if the URL is unchanged, the
  previous oembed data is kept.
- **Default cache time.** Fields without a saved cache time now use the default (`8640000` s = 100 days) instead
  of expiring immediately.
- **Admin preview is escaped.** Values from the provider are HTML-escaped in the field preview.
- **Removed constant** `FieldtypeOembed::installEssenceMsg`.
- **Removed page helper properties** `_oembedObj<fieldname>`, `_oembedUrl<fieldname>` and `_oembedExpires<fieldname>`.
  Use the formatted field value instead.

## Configuration

### Module settings

`Modules` > `Configure` > `FieldtypeOembed`

| Setting | Description |
|---|---|
| Cron schedule | LazyCron interval for refreshing expired entries. |
| Maximum pages per cron run | Expired entries are refreshed oldest first; `0` = unlimited (default `50`). |
| Custom oEmbed endpoints | JSON, see [below](#custom-oembed-endpoints). |
| Additional oEmbed query parameters | JSON, added to every oEmbed request, e.g. `{"maxwidth": 800}`. |
| Allowed URLs / Domains | All domains, only the listed domains, or all except the listed domains, see [below](#allowed-domains). |
| Timeout | Request timeout in seconds (default `10`). |
| User agent | Custom user agent (default: embed/embed). |
| Allow private networks | Requests to loopback/private IP ranges are blocked by default (SSRF protection). Enable only for intranet or development hosts. |

### Access tokens and Twitch parent domain

These settings are not stored in the database, so they can differ per environment. Define them in `/site/config.php`:

```php
$config->FieldtypeOembed = [
   'facebookToken' => '…',  // Meta app access token, required for Facebook posts and videos
   'instagramToken' => '…', // Meta app access token, required for Instagram posts
   'twitterToken' => '…',   // optional, improves the data of X/Twitter posts
   'twitchParent' => 'www.example.com', // domain the Twitch player is embedded on
];
```

Omit what you don't need. To keep them out of version control, read them from the environment, e.g.
`'instagramToken' => getenv('OEMBED_INSTAGRAM_TOKEN')`. The module settings show which values are set (*Access tokens and Twitch parent domain*).

**Twitch parent domain**: the Twitch player only runs on the domain given as `parent` in the player URL. It is
written into the stored embed code when the data is fetched. Without the setting, the host of the current request
(`$config->httpHost`) is used – a page saved on a staging domain then only plays there until the next refresh.
Set it to the production domain. Without a parent domain, Twitch clips get no embed code.

### Included providers

Unlike Essence, embed/embed has no fixed provider list. For every URL it tries, in this order:

1. an **adapter** for the domain with special handling (YouTube, Vimeo, X/Twitter, Instagram, Facebook, Twitch, Flickr, GitHub, Wikipedia, …),
2. a [custom oEmbed endpoint](#custom-oembed-endpoints) or one of the ~390 **bundled oEmbed endpoints** (Spotify, SoundCloud, TikTok, Dailymotion, CodePen, Reddit, Bluesky, …),
3. **oEmbed discovery**: the page links its endpoint itself (`<link rel="alternate" type="application/json+oembed">`, e.g. WordPress, Mastodon),
4. **OpenGraph, Twitter cards and HTML meta data**: a link preview without embed code (`type` = `link`).

So nearly every URL returns data. You only need to add providers that support none of these, or that need an
access token (Facebook, Instagram). The module settings list all adapters and bundled endpoints of the installed
embed/embed version (*Included providers*).

### Allowed domains

Restrict the URLs with the module setting *Allowed URLs*:

- **All domains** (default)
- **Only the listed domains**, e.g. `youtube.com` and `vimeo.com` for a video field
- **All domains except the listed domains**

One domain per line; subdomains are included (`youtube.com` also matches `www.youtube.com`). URLs of other domains
are not fetched and saved without oembed data; the field shows an error. Existing entries are updated on the next
save or refresh. For other rules, hook `FieldtypeOembed::isAllowedUrl()`.

### Custom oEmbed endpoints

Use custom endpoints for providers that are not [included](#included-providers), or to replace the handling of an
included domain. You need the oEmbed endpoint of the provider (see its API documentation); it must return oEmbed JSON.

**1. Check whether you need it.** Save a URL of the provider in an oembed field. If the preview shows an embed code
(type `video`, `rich` or `photo`), the provider already works. Custom endpoints are also **not needed** if the page
source already contains `<link rel="alternate" type="application/json+oembed" href="…">` (e.g. WordPress, Mastodon):
the endpoint is then found automatically. Check: view the page source and search for `json+oembed`.

**2. Add the endpoint** in `Modules` > `Configure` > `FieldtypeOembed` > *Providers* > *Custom oEmbed endpoints*
as JSON object: key = domain, value = endpoint.

```json
{
   "example.com": "https://example.com/oembed?url=:url",
   "videos.example.org": "https://api.example.org/oembed.json"
}
```

- **Domain**: subdomains are included (`example.com` also matches `www.example.com` and `video.example.com`).
  Scheme, `www.` and path are ignored, so `https://www.example.com/` works as well. The most specific domain wins:
  `music.example.com` is used before `example.com`.
- **Endpoint with `:url`**: the placeholder is replaced by the URL-encoded page URL, other query parameters are kept.
  `https://example.com/oembed?url=:url` → `https://example.com/oembed?url=https%3A%2F%2Fexample.com%2Fvideo%2F1`
- **Endpoint without `:url`**: `url` and `format=json` are added.
  `https://api.example.org/oembed.json` → `https://api.example.org/oembed.json?url=…&format=json`
- *Additional oEmbed query parameters* (e.g. `{"maxwidth": 800}`) are added in both cases.

**3. Save the page again** (or wait for the refresh) – existing entries keep their data until then.

Notes:
- A custom endpoint replaces the adapter or bundled endpoint of the same domain, e.g. the special handling of
  YouTube or Vimeo (thumbnails, metadata).
- If the endpoint returns no data, the OpenGraph/meta data of the page are used (type `link`).
- The domain is still subject to [allowed domains](#allowed-domains).
- Providers that need more than an endpoint (authentication, other formats) can be added as embed/embed adapter,
  see [Hooks](#hooks).

### LazyCron

Entries expire after the cache time of the field (`Fields` > `embed` > `Details` > *Cache time*, default 60 days).
LazyCron refreshes expired entries in the interval of the module setting *Cron schedule*.

LazyCron only runs when the site has visitors. To refresh manually instead, leave *Cron schedule* empty and call the
refresh from a real cron job, e.g. with the module [ProcessCronJobs](https://processwire.com/modules/process-cron-jobs/)
or your own script:

```php
// refresh at most 50 expired pages (across all oembed fields), 0 = unlimited
$modules->get('FieldtypeOembed')->refreshOembedData(null, 50);
```

The refresh covers oembed fields of pages and repeaters. Oembed fields used as custom fields of file/image fields
are refreshed when the page is saved.

### Field settings
`Fields` > `embed` > `Details`

- **Cache time**: number of seconds the data is cached (default `5184000` = 60 days, `0` = no cache, not recommended).
- **Internationalized domain names (IDN)**: allow URLs like `https://bücher.de/` (needs the PHP extension `intl` to fetch them).
  The value of the URL field setting of 1.x fields is kept.

`Fields` > `embed` > `Input`

- **Skip errors**: hide the error message if no oembed data was found, e.g. if the field is also used for simple URLs.

### Field preview
![Fieldpreview](https://user-images.githubusercontent.com/11630948/116866352-8b806f80-ac0b-11eb-8842-d0f005b36354.png)

## API

### Returns the Oembed object (WireData)
```php
/** @var \ProcessWire\Oembed */
$page->embed

// unformatted value: the URL
$page->getUnformatted('embed');
```

### Check emptiness
With output formatting on, `$page->embed` is always an `Oembed` object, even if the field is empty.
Use the `empty` property instead of a truthy check.
````php
/** @var boolean **/
$page->embed->empty

// don't: an empty field still returns an object
if($page->embed) { … }
````

### Render
```php
/** @var string return the html from oembed result */
"$page->embed"
$page->embed->html
```

### Properties

Empty values are not stored, so not every property is available for every URL.

| Property | Type | Description |
|---|---|---|
| `empty` | bool | `true` if no data was found |
| `type` | string | `video`, `rich`, `photo` or `link` |
| `url` | string | Canonical URL |
| `title`, `description` | string | |
| `authorName`, `authorUrl` | string | |
| `providerName`, `providerUrl` | string | |
| `html` | string | Embed code |
| `width`, `height` | int | Size of the embed code |
| `ratio` | float | Aspect ratio in percent (height / width × 100), e.g. for responsive wrappers |
| `thumbnailUrl` | string | oEmbed thumbnail, otherwise the page image |
| `thumbnailWidth`, `thumbnailHeight` | int | Only for oEmbed thumbnails |
| `image` | string | Main image of the page (e.g. `og:image`) |
| `icon`, `favicon` | string | |
| `keywords` | string[] | |
| `publishedTime` | string | ISO 8601 |
| `language` | string | |
| `license` | string | License URL |
| `version`, `cacheAge` | string, int | From the oEmbed response |

`description`, `ratio`, `image`, `icon`, `favicon`, `keywords`, `publishedTime`, `language` and `license` are new in 2.0.

```php
// print_r($page->embed);

ProcessWire\Oembed Object
(
    [data] => Array
        (
            [empty] => false
            [type] => video
            [version] => 1.0
            [url] => https://www.youtube.com/watch?v=dQw4w9WgXcQ
            [title] => Rick Astley - Never Gonna Give You Up (Official Video) (4K Remaster)
            [authorName] => Rick Astley
            [authorUrl] => https://www.youtube.com/@RickAstleyYT
            [providerName] => YouTube
            [providerUrl] => https://www.youtube.com/
            [thumbnailUrl] => https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg
            [thumbnailWidth] => 480
            [thumbnailHeight] => 360
            [html] => <iframe width="200" height="113" src="https://www.youtube.com/embed/dQw4w9WgXcQ?feature=oembed" …></iframe>
            [width] => 200
            [height] => 113
            [ratio] => 56.5
            [image] => https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg
            [favicon] => https://www.youtube.com/favicon.ico
            [language] => en
        )
)
```

## Find pages
You can query the URL and the oembed properties
```php
$pages->find('embed%=youtube');               // URL contains "youtube"
$pages->find('embed.providerName=YouTube');
$pages->find('embed.width>=200');
$pages->find('embed.title!=');               // has a title
$pages->find('embed.expires<now');           // expired entries
```

Oembed properties support the operators `=`, `!=`, `<`, `>`, `<=` and `>=`.

## Hooks

| Hook | Description |
|---|---|
| `FieldtypeOembed::isAllowedUrl(string $url)` | May the URL be fetched? Default: module setting *Allowed URLs*. |
| `FieldtypeOembed::createEmbed()` | Creates the `Embed\Embed` instance (once per request); add adapters, detectors or HTTP headers. |
| `FieldtypeOembed::validateResult(Extractor $info)` | Is the result usable? Default: HTTP status < 400 and an embed code, oEmbed data or OpenGraph/Twitter title. |
| `FieldtypeOembed::mapInfo(Extractor $info)` | Maps the embed/embed result to the stored properties. |
| `FieldtypeOembed::filterProps(array $props)` | Filter or change the mapped properties before they are stored. |
| `FieldtypeOembed::isAllowedResult(array $props, Page $page, Field $field)` | May the result be stored in this field? Default: `true`. If `false`, no data is stored and previous data is not kept. |

Add your hooks in `/site/ready.php`. The data is fetched when a page is saved, so changes apply to newly saved or
refreshed entries.

### Add an adapter or HTTP header
```php
$wire->addHookAfter('FieldtypeOembed::createEmbed', function(HookEvent $event) {
   /** @var \Embed\Embed $embed */
   $embed = $event->return;
   $embed->getExtractorFactory()->addAdapter('mysite.com', \MySite\EmbedExtractor::class);
   $embed->getCrawler()->addDefaultHeaders(['Accept-Language' => 'de']);
});
```
See the [embed/embed documentation](https://github.com/php-embed/Embed#adapters) for adapters and detectors.

### Store an additional value
```php
// store the video duration of the oEmbed response (e.g. Vimeo) as $page->embed->duration
$wire->addHookAfter('FieldtypeOembed::mapInfo', function(HookEvent $event) {
   /** @var \Embed\Extractor $info */
   $info = $event->arguments(0);
   $props = $event->return;
   $duration = $info->getOEmbed()->int('duration');
   if($duration) $props['duration'] = $duration;
   $event->return = $props;
});
```

### Allow only certain types or providers in a field
```php
// field "video": only videos from YouTube or Vimeo
$wire->addHookAfter('FieldtypeOembed::isAllowedResult', function(HookEvent $event) {
   [$props, $page, $field] = $event->arguments();
   if($field->name !== 'video') return;
   $event->return = ($props['type'] ?? '') === 'video'
      && in_array($props['providerName'] ?? '', ['YouTube', 'Vimeo'], true);
});
```
A rejected URL is logged in the `oembed-refresh` log; the field shows the "no oembed data" error.

### Change a value
```php
// Replace hqdefault preview thumbnail with maxresdefault
$wire->addHookAfter('FieldtypeOembed::filterProps', function(HookEvent $event) {
   $props = $event->return;
   if(($props['providerName'] ?? '') === 'YouTube' && !empty($props['thumbnailUrl'])) {
      $maxResultUrl = str_replace('/hqdefault.jpg', '/maxresdefault.jpg', $props['thumbnailUrl']);
      if((new WireHttp())->status($maxResultUrl) === 200) $props['thumbnailUrl'] = $maxResultUrl;
      $event->return = $props;
   }
});
```

### Accept only embeddable results
```php
// treat pages without embed code (OpenGraph links) as "no data"
$wire->addHookAfter('FieldtypeOembed::validateResult', function(HookEvent $event) {
   /** @var \Embed\Extractor $info */
   $info = $event->arguments(0);
   if($event->return && $info->code === null) $event->return = false;
});
```

## GraphQLFieldtypeOembed
You can query this field over ProcessGraphQL.  
Please install the additional module `GraphQLFieldtypeOembed`.

### Field definitions

```
myfield {
   empty: Boolean
   title: String
   authorName: String
   authorUrl: String
   type: String
   height: Int
   width: Int
   providerName: String
   providerUrl: String
   thumbnailHeight: Int
   thumbnailWidth: Int
   thumbnailUrl: String
   html: String
   url: String

   # 2.0
   version: String
   cacheAge: Int
   description: String
   ratio: Float
   image: String
   icon: String
   favicon: String
   keywords: [String]
   publishedTime: String
   language: String
   license: String
}
```

Missing values are returned as `""`, `0` or `[]`.

## Changelog

### 2.0.0
- embed/embed instead of Essence, PHP 8.2 required
- No longer extends `FieldtypeURL`
- Access tokens and Twitch parent domain in `$config`; new module settings (custom endpoints, query parameters, allowed domains, HTTP, refresh limit), list of included providers
- New properties `description`, `ratio`, `image`, `icon`, `favicon`, `keywords`, `publishedTime`, `language`, `license`
- New hooks `createEmbed()`, `validateResult()`, `mapInfo()`, `isAllowedUrl()`, `isAllowedResult()`
- Fields changed to Oembed (e.g. from URL) are fetched by LazyCron
- Admin listings show the linked title instead of the embed code
- German translation

### 1.2.0
- Oembed fields work as custom fields of file/image fields ([#5](https://github.com/neuerituale/FieldtypeOembed/issues/5))
- No PHP 8.4 deprecation notice in `InputfieldOembed::___oembedPreview()` ([#9](https://github.com/neuerituale/FieldtypeOembed/issues/9))
- Refresh limit for `refreshOembedData()`, previous data is kept if a fetch fails
