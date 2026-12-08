# FieldtypeOembed

## What it does

Store, collect and update oembed data from external sources.
This module uses the great PHP Library [Essence](https://github.com/essence/essence) by Félix Girault and
adds some processwire magic. It is inspired by Ryan's example module FieldtypeEvents and the TextformatterOEmbed module by felixwahner. Thanks!

## Features
- Simple embedding of content via oembed endpoints and opengraph crawling
- Backend preview
- Searching in oembed data with $pages->find()
- Autoupdate with lazycron
- Support for [ProcessGraphQL](https://processwire.com/modules/process-graph-ql/) with the additional module *GraphQLFieldtypeOembed*
- Filter result with [hooks](#result-hooks)

## Breaking changes

### 1.2.0 (upgrading from 1.1.x)
- **Empty fields return an empty `Oembed` object instead of `null`.**
  Checks like `if($page->embed)`, `$page->embed ?: …` or `$page->embed ?? …` now always treat the field as filled.
  Use `$page->embed->empty` instead (see [Check emptiness](#check-emptiness)).
- **The unformatted blank value is an empty string.** `$page->getUnformatted('embed')` now always returns the URL
  string (`''` if empty), never an `Oembed` object.
- **The `date` property is no longer formatted.** Previously `date` was converted to ISO 8601 (`wireDate('c', …)`);
  now the raw value from the provider is returned. Format it yourself if needed, e.g. with a `filterProps` hook.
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

### Fixed in 1.2.0
- Oembed fields now work as [custom fields of file/image fields](https://processwire.com/blog/posts/pw-3.0.142/#custom-fields-for-files-images)
  (formatted value and admin preview were empty, [#5](https://github.com/neuerituale/FieldtypeOembed/issues/5)).
- No PHP 8.4 deprecation notice in `InputfieldOembed::___oembedPreview()` ([#9](https://github.com/neuerituale/FieldtypeOembed/issues/9)).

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

## Install via composer
1. Execute the following command in your website root directory.
   ```bash
   composer require nr/fieldtypeoembed
   ```

## Configuration

`Modules` > `Configure` > `FieldtypeOembed`

### Lazycron
Set up the Lazycron schedule. The cache expiration is configurable in the field settings.

![Lazycron](https://user-images.githubusercontent.com/11630948/116866358-8e7b6000-ac0b-11eb-8793-a5a06546ff09.png)

Expired entries are refreshed oldest first. To limit the number of pages refreshed per run (e.g. on sites with many oembed
fields), disable the Lazycron schedule and call the refresh yourself with a maximum (`0` = unlimited):

```php
// refresh at most 50 expired pages (across all oembed fields)
$modules->get('FieldtypeOembed')->refreshOembedData(null, 50);
```

### Custom Provider for Essence
You can configure your own `Oembed` or `OpenGraph` providers for Essence.  
[How to add custom providers (Essence Git)](https://github.com/essence/essence#configuration)

```json
{
   "getty": {
      "class": "OEmbed",
      "filter": "~gty\\.im/.+~i",
      "endpoint": "http://embed.gettyimages.com/oembed?url=:url"
   },
   "neuerituale": {
      "class": "OpenGraph",
      "filter": "~neuerituale\\.com.?~i"
   },
   "tiktok": {
      "class": "OEmbed",
      "filter": "~tiktok\\.com/.+~i",
      "endpoint": "https://www.tiktok.com/oembed?url=:url"
   },
   "InstagramOEmbed": {
      "class": "OEmbed",
      "filter": "~instagr(\\.am|am\\.com)/p/.+~i",
      "endpoint": "http://api.instagram.com/oembed?format=json&url=:url&hidecaption=true"
   },
}
```

#### You can disable all providers
```json
{
	"23hq": false,
	"500px": false,
	"Animoto": false,
	"Aol": false,
	"App.net": false,
	"Bambuser": false,
	"Bandcamp": false,
	"Blip.tv": false,
	"Cacoo": false,
	"CanalPlus": false,
	"Chirb.it": false,
	"CircuitLab": false,
	"Clikthrough": false,
	"CollegeHumorOEmbed": false,
	"CollegeHumorOpenGraph": false,
	"Coub": false,
	"CrowdRanking": false,
	"DailyMile": false,
	"Dailymotion": false,
	"Deviantart": false,
	"Dipity": false,
	"Documentcloud": false,
	"Dotsub": false,
	"EdocrOEmbed": false,
	"EdocrTwitterCards": false,
	"FacebookPost": false,
	"FlickrOEmbed": false,
	"FlickrOpenGraph": false,
	"FunnyOrDie": false,
	"Gist": false,
	"Gmep": false,
	"HowCast": false,
	"Huffduffer": false,
	"Hulu": false,
	"Ifixit": false,
	"Ifttt": false,
	"Imgur": false,
	"InstagramOEmbed": false,
	"InstagramOpenGraph": false,
	"Jest": false,
	"Justin": false,
	"Kickstarter": false,
	"Meetup": false,
	"Mixcloud": false,
	"Mobypicture": false,
	"Nfb": false,
	"Official.fm": false,
	"Polldaddy": false,
	"PollEverywhere": false,
	"Prezi": false,
	"Qik": false,
	"Rdio": false,
	"Revision3": false,
	"Roomshare": false,
	"Sapo": false,
	"Screenr": false,
	"Scribd": false,
	"Shoudio": false,
	"Sketchfab": false,
	"SlideShare": false,
	"SoundCloud": false,
	"SpeakerDeck": false,
	"Spotify": false,
	"TedOEmbed": false,
	"TedOpenGraph": false,
	"Twitter": false,
	"Ustream": false,
	"Vhx": false,
	"Viddler": false,
	"Videojug": false,
	"Vimeo": false,
	"Vine": false,
	"Wistia": false,
	"WordPress": false,
	"Yfrog": false,
	"Youtube": false,
	"FacebookVideo": false
}
```

### Field settings
`Fields` > `embed` > `Details`
The FieldtypeOembed extends the FieldtypeURL (core).
In addition to these settings, you can also set the cache time for the oembed data.
The lazycron will update the data.

![Fieldsettings](https://user-images.githubusercontent.com/11630948/116866356-8de2c980-ac0b-11eb-8d9f-dbcc9d751904.png)

### Field preview
![Fieldpreview](https://user-images.githubusercontent.com/11630948/116866352-8b806f80-ac0b-11eb-8842-d0f005b36354.png)

## API

### Returns the Oembed object (WireData)
```php
/** @var \ProcessWire\Oembed */
$page->embed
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

### Result Hooks
If you want to filter or change the results of the oembed provider, use the hookable methods e.g. `___filterProps()`.

In this example we want to get the high resolution version of the thumbnail of a YouTube video.
```php
// some where in your ready.php
// Replace hqdefault preview thumbnail with maxresdefault

$this->addHook('FieldtypeOembed::filterProps', function (HookEvent $event) {
   $propsArray = $event->arguments(0);
   if(is_array($propsArray) && $propsArray['providerName'] === 'YouTube') {
      $maxResultUrl = str_replace('/hqdefault.jpg', '/maxresdefault.jpg', $propsArray['thumbnailUrl']);
      // test max result url
      if((new WireHttp())->status($maxResultUrl) === 200) $propsArray['thumbnailUrl'] = $maxResultUrl;
      $event->return = $propsArray;
   }
});
```

## The Oembed object
```php
// print_r($page->embed);

ProcessWire\Oembed Object
(
    [data] => Array
        (
            [empty] => false
            [url] => http://www.youtube.com/watch?v=dQw4w9WgXcQ
            [html] => '...'
            [type] => video
            [title] => Rick Astley - Never Gonna Give You Up (Video)
            [width] => 200
            [height] => 113
            [version] => 1.0
            [authorUrl] => https://www.youtube.com/user/RickAstleyVEVO
            [authorName] => RickAstleyVEVO
            [providerUrl] => https://www.youtube.com/
            [providerName] => YouTube
            [thumbnailUrl] => https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg
            [thumbnailWidth] => 480
            [thumbnailHeight] => 360
        )
)
````

## Find pages
You can query the oembed result fields
```php
$pages->find('embed.providerName=YouTube');
$pages->find('embed.width>=200');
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
}
```
## Todos
- Remove extend urlfield!
