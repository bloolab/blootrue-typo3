# BlooTrue Reviews for TYPO3

Show your real reviews from Google, Facebook, Trustpilot and 30+ other platforms on your TYPO3 site, in a widget that stays up to date by itself.

Extension key `blootrue` · Composer package `bloolab/blootrue` · TYPO3 13.4 LTS and 14.3 LTS · PHP 8.2+

## What it adds

- A content element, **BlooTrue widget** (new content element wizard, under *Special*).
- A backend module, **Site Management → BlooTrue**, to connect your BlooTrue account.

Reviews widgets, Work Showcase and photo quote forms all work. No static template to include.

## Install

Composer mode:

```
composer require bloolab/blootrue
vendor/bin/typo3 extension:setup
```

Classic mode: upload the extension zip in **Admin Tools → Extensions**.

## Use it

1. Open **Site Management → BlooTrue** and click **Connect BlooTrue**. Sign in and approve. You need a BlooTrue account; the free plan works. No widget yet? Make one at [app.blootrue.com](https://app.blootrue.com).
2. Add the **BlooTrue widget** content element to a page and pick your widget under **Your widgets**.

You can also skip connecting and paste a widget ID or the whole embed code from your BlooTrue dashboard into the element.

The element prints a mount `<div>` and loads `https://api.blootrue.com/api/widgets/platform.js` once per page, in the footer, async, through TYPO3's AssetCollector. It works on cached pages. The connection token is kept in the Registry, never in exported settings. Disconnecting leaves widgets already on pages in place.

## Links

- Install guide: [blootrue.com/widgets/typo3](https://www.blootrue.com/widgets/typo3)
- Help: info@blootrue.com

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
