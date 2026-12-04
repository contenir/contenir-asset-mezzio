# Template services

The four template services are plain invokable classes with no base class and
no template-engine dependency. The `ConfigProvider` registers each one under
`dependencies` (fetch it from the container) and under `view_helpers`.
laminas-view's `HelperPluginManager` accepts any callable, so with
`mezzio/mezzio-laminasviewrenderer` they work as helpers with nothing else to
install.

All of them return raw strings, so escape them for the output context.

| Service (helper name) | Signature | Returns |
| --- | --- | --- |
| `View\StorageSrcSet` (`storageSrcSet`) | `(?string $path, string $profile)` | `url 320w, url 640w…` over the profile's ladder, in the source format |
| `View\StorageSizes` (`storageSizes`) | `(string $profile)` | The profile's `sizes` value, or `''` when the profile is unknown |
| `View\StorageSources` (`storageSources`) | `(?string $path, string $profile, bool $lazy = false)` | One `<source type="image/…">` per profile format, with `sizes`. `$lazy` writes `data-lazysrc-srcset` instead of `srcset` |
| `View\StorageUrl` (`storageUrl`) | `(?string $path, ?string $variant = null, ?string $format = null)` | The original URL, or the URL of one variant (optionally in another format) |

An animated source (a GIF, APNG or WebP with more than one frame) gets `''`
from `storageSrcSet()` and `storageSources()`: resizing would keep one
frame, so the browser falls back to the `<img>`'s `src`, the original, at
every size. `Service\AnimatedSourceCheck` decides by reading the file's
header under the local backend's `root_path`, once per path per request,
and only for those three extensions. Sources on an object store are not
inspected yet and keep their variants.

Rungs too large for the source are left out of both, so the srcset never
offers a candidate the source cannot fill. A `contain` rung is too large when
its box is larger than the source on every side it sets (`960x540` on an
800x1200 portrait shrinks it to 360x540, so it stays, listed as `360w`); a
`cover` or `fill` rung when either side is larger. The first too-large rung
is kept and described at the source width, so a 755 px source on a
`640x, 960x` ladder lists `640w` and `755w`. When every rung is too large
the srcset is that one candidate. `Service\SourceSizeProvider` reads the
size with the primary backend's `imageMeta()`, once per path per request; if
it cannot be read (the image is missing or the path unsafe), every rung is
kept.

A null or empty `$path` renders `''`. An unknown profile (srcset/sources) or
variant (url) logs a warning to the container's `Psr\Log\LoggerInterface`, if
one is registered. `storageUrl()` still returns the URL it would have built.
The laminas-mvc adapter raised an `E_USER_WARNING` here. Mezzio's error
handler would turn that warning into a 500 for the whole page, so this
package logs instead.

## laminas-view

```php
<picture>
    <?= $this->storageSources($asset->path, 'card', true) ?>
    <img data-lazysrc-srcset="<?= $this->escapeHtmlAttr($this->storageSrcSet($asset->path, 'card')) ?>"
         sizes="<?= $this->storageSizes('card') ?>"
         src="<?= $this->escapeHtmlAttr($this->storageUrl($asset->path, 'card-320')) ?>"
         alt="">
</picture>
```

## Plates

```php
$engine->registerFunction('storageSrcSet', $container->get(StorageSrcSet::class));
$engine->registerFunction('storageSizes', $container->get(StorageSizes::class));
```

## Twig

```php
$twig->addFunction(new TwigFunction('storage_srcset', $container->get(StorageSrcSet::class)));
$twig->addFunction(new TwigFunction('storage_sources', $container->get(StorageSources::class), ['is_safe' => ['html']]));
```

## AssetUrlBuilder

`Service\AssetUrlBuilder` is the pure URL builder behind them:

```php
$urls = new AssetUrlBuilder('/media');                 // local scheme
$urls->originalUrl('/media/news/a b.jpg');             // "/media/news/a%20b.jpg"
$urls->variantUrl('news/a.jpg', 'card-320', 'webp');   // "/media/news/_variant/card-320/a.webp"

$cdn = new AssetUrlBuilder('https://cdn.test', 's3');  // sibling scheme
$cdn->variantUrl('news/a.jpg', 'card-320', 'avif');    // "https://cdn.test/news/a__card-320.avif"
$cdn->srcset('news/a.jpg', $profile->variants);
$cdn->srcset('news/a.jpg', $profile->variants, null, $imageMeta); // without rungs too large for the source
```

Path segments are percent-encoded, so a filename with spaces still gives a
parseable srcset. A local path that already starts with the public prefix
does not get the prefix twice.
