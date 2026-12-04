# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- `storageSrcSet()` and `storageSources()` leave out ladder rungs too large for the source, so a srcset no longer
  offers candidates the source cannot fill. A `contain` box is too large when it exceeds the source on every side it
  sets; a `cover` or `fill` box when it exceeds it on either. The first oversized rung stays, described at the source
  width, so a source between two rungs keeps its full resolution, and a ladder of oversized rungs still yields one
  candidate. A `contain` rung is described by the width it really produces.
- `Service\SourceSizeProvider` reads the source size through `imageMeta()`, once per path per request. When the size
  cannot be read, every rung is kept.
- `AssetUrlBuilder::srcset()` takes an optional `ImageMeta` source size, and `StorageSrcSet` and `StorageSources` an
  optional trailing `SourceSizeProvider`. Existing calls are unchanged.

## [2.3.2] - 2026-10-31

### Fixed

- A vector variant is served as `image/svg+xml`. 2.3.1 served the SVG itself as
  `application/octet-stream`, which with `nosniff` the CMS's previews would not draw.

## [2.3.1] - 2026-10-31

### Fixed

- A variant of an SVG is the SVG itself, as an animation's is: the variant route resized it
  with ImageMagick, which wrote a broken SVG, so the CMS's previews of vectors showed blank.

## [2.3.0] - 2026-10-30

### Added

- `siteAssets()`: the site's own stylesheets, scripts, font preloads, icons, theme colour, inline CSS and "js" class,
  from a `site_assets` config block, as markup for `<head>` (`head($theme, $nonce)`) and the end of `<body>`
  (`bodyEnd($nonce)`), with a version in the stylesheets' and scripts' paths.

## [2.2.0] - 2026-10-29

### Added

- `storageSources()` takes an optional `$sizes`, given to every `<source>` in
  place of the profile's, for a template whose `<img>` sits in a different slot
  than the profile assumes (half a gallery row, say). The browser reads a
  `<source>`'s own `sizes`, so without it the avif/webp sources were fetched for
  the profile's width. An empty string leaves the attribute out.

### Changed

- `storageSources()` escapes its `sizes` value.

## [2.1.0] - 2026-10-23

### Added

- `ImageResizeHandler`, serving contenir-asset's deprecated `.WxH` scheme
  (`/asset/<folder>/.480x/<file>`, as its `assetSrcSet()` emits) through
  its `LegacyResizer`, so a Mezzio site gets the same legacy resize route
  the laminas-mvc adapter has. Route it in `config/routes.php` like the
  variant handler.
- `Service\AnimatedSourceCheck` tells whether a stored image is animated, by
  reading the file's header under the local backend's `root_path` with
  contenir-storage's `AnimationDetector`. Only `.gif`, `.png` and `.webp`
  files are read, and each answer is kept for the request. Sources on an
  object store are reported as still for now.

### Changed

- Requires `contenir/contenir-asset` ^2.0@RC (RC2 or later), which no
  longer depends on laminas-mvc.
- `storageSrcSet()` and `storageSources()` render `''` for an animated
  source, so the `<img>`'s `src`, the original, is shown at every size
  rather than a resized still of one frame. Both take an optional
  `AnimatedSourceCheck` as a last constructor argument, which their
  factories supply.
- `VariantGenerator`, and so `AssetVariantHandler`, answers a variant request
  for an animated source with the original file instead of resizing it.
- Requires `contenir/contenir-storage` 2.4, for `AnimationDetector`.

## [2.0.0] - 2026-10-05

First release. This package brings `contenir/contenir-asset-laminas-mvc` 2.2
to Mezzio. See "Coming from contenir-asset-laminas-mvc" in the README.

### Added

- `Handler\AssetVariantHandler`, a PSR-15 handler that serves
  `/asset/<folder>/_variant/<name>/<filename>`. It generates a missing local
  variant on demand and returns it as a PSR-7 stream with `Content-Type`,
  `Content-Length` and long-lived `Cache-Control`, or an empty 404.
- `Handler\AssetVariantGenerateHandler`, the secret-guarded origin endpoint
  for the S3/R2 edge miss-proxy. Its responses are JSON with
  `Cache-Control: no-store`.
- `Security\PathGuard`. It refuses `..` segments, null bytes, backslashes and
  encoded dots or separators left after decoding in the folder, variant name,
  filename and generate `key`, before any filesystem access.
- `Service\ProfileProviderService`, `VariantGenerator` (typed against
  `ImageResizerInterface`), `OnDemandVariantResolver` and `AssetUrlBuilder`,
  ported unchanged apart from the guard.
- Template services `View\StorageSrcSet`, `StorageSizes`, `StorageSources` and
  `StorageUrl`. They are plain invokables that work with any template engine,
  and are registered as laminas-view helpers. Unknown profiles and variants
  log a PSR-3 warning.
- The `storage:variants` command, registered for laminas-cli.
- CI on PHP 8.3, 8.4 and 8.5 with Codecov, ImageMagick and Infection at 100%
  MSI.
