# Checks and remaining release work

## Local results

- PHP syntax and JavaScript syntax checked for the preview update. The upstream catalog checkout with proposed changes passed 75 PHPUnit tests and 452 assertions on PHP 8.1. These tests cover the catalog proposals, not every behavior in the independent preview.
- On a scrubbed catalog, checked 146 genres, parent paths, alphabetical order, active and completed counts, and the genre query without the optional sort column. Confirmed the 26 reader links and separate production credits for book 19316.
- Checked ten home release rows at 1440, 1080, 850, 720, 390 and 360 CSS pixels. Each action occupied one consistent horizontal position at each width. Also checked day and night preference, shelf persistence, card hover transitions, keyboard dismissal, wheel scrolling and scrollbar dragging.
- Tested a real browser audio element using a local WAV fixture, a one-document listening session, Back and Forward, online and offline shelf playback, player dismissal and space below the mobile footer. See [performance notes](PERFORMANCE.md).
- Chrome reported no manifest or installation errors in a normal desktop context in the earlier PWA check. Private browser contexts report an incognito restriction. Verified screenshot dimensions, the original five footer metrics and public-domain links, and Open Graph output on local routes. Real social-network crawler rendering depends on hosting and access rules.
- Optional visitor integrations default to off. No credentials, production accounts, live deployment, real payment or live CAPTCHA testing is needed for the included test data.

## Reproduce and extend

Use Node with playwright-core and Chrome on a development machine. The scripts in tests/ take the browser path from CHROME_PATH and the local preview URL from LV_TEST_URL. The comparison script also accepts LV_REFERENCE_URL for book 10389 on a separate reference server. Use only a disposable local test catalog. Scripts write screenshots to a local test output directory.

Before any deployment verify physical Android and iOS installation, lock-screen and Bluetooth events, restricted iOS volume behavior, installed-app update handling, low storage, cancel/retry, offline eviction, long listening sessions, keyboard-only and screen reader flows, phone landscape and real Archive audio redirects. Check browser history restoration on long lists and any pages with unsaved form changes. Try network failures and existing server access controls. Repeat the benchmarks on matched hardware.

The WordPress patches require separate testing against WordPress, live widgets and the site's plugin set. Verify the profile migration and access controls in an isolated authenticated installation. A complete security, accessibility or cross-device audit has not been performed.

