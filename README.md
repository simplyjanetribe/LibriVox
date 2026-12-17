# LibriVox modernization preview

An independent development demonstration for LibriVox volunteers and maintainers. The goal is to make public-domain audiobooks easier to discover and listen to while retaining the existing PHP catalog. For official recordings, volunteering and donations, visit [LibriVox](https://librivox.org/).

**[Try the live demo](https://bulkworksuite.com/LibriVox/)** · [Browse genres](https://bulkworksuite.com/LibriVox/?browse=genre) · [Open a dramatic reading](https://bulkworksuite.com/LibriVox/?book=19316)

The demo uses an older, anonymized development database. Reader names and counts differ from the official site. Deployment is manual, so the demo may lag behind this repository. Try **Info** on a card, press **Play**, and browse another page while listening. Feedback on the player, accessibility and mobile layout is welcome in [Issues](https://github.com/simplyjanetribe/LibriVox/issues).

## Why this matters

A listener deciding between several books can read a short description, sample a chapter and download an available ZIP directly from a card. The page stays in place. Info uses text already on the page. Play requests the playlist and selected recording without a full navigation. The audio or ZIP still consumes bandwidth.

The compact player keeps the current chapter running while a listener searches, follows a narrator or author, reads a post or opens another book. Previous, next, seek, volume and speed controls share one audio element. Back and Forward keep the same listening session. Progress is stored locally, and resuming requires a user action.

[Optional WebP cover generation](INSTALLATION.md#webp-book-covers) gives phones and desktops a choice of image sizes. The catalog keeps the original thumbnail as a fallback.

The installable web app adds shortcuts, a device-local shelf and optional offline chapters. Day and night modes follow the device until the listener chooses a theme. No mandatory account, analytics, tracking or advertising is added.

In a local five-book test we saw one full document navigation and five playlist requests. The local book test used seven requests for the redesign and eight for the original layout. [Read the measurements and limitations](PERFORMANCE.md).

**[How to listen, save chapters and edit a volunteer bio](VOLUNTEERS.md)** · [Installation](INSTALLATION.md) · [Testing](TESTING.md) · [Changes](CHANGELOG.md) · [Contributing](CONTRIBUTING.md)

![Latest releases with aligned controls](contributions/screenshots/aligned-actions.png)

![Player while browsing](contributions/screenshots/inline-catalog.png)

[Original layout](contributions/screenshots/baseline-book.png) · [Redesigned book](contributions/screenshots/updated-book.png) · [Phone](contributions/screenshots/phone-home.png) · [More screenshots](contributions/screenshots)

![Day mode](contributions/screenshots/wide-home.png)
![Night mode](contributions/screenshots/night-home.png)

## What is included

- Two-column alphabetical genre browser with expandable subgenres, direct counts for completed and active projects, search, reader profiles and recent releases.
- Inline audio, direct downloads where available, hover previews, cast and production credits, and a device-local shelf with optional offline chapter storage.
- Community pages, recent blog articles, API documentation, homepage statistics, public-domain notice, Web App Manifest, app shortcuts, screenshots and social previews.
- An isolated preview entry point using the original CodeIgniter 3 framework. Public queries are separate from the upstream administrative workflow. No WordPress core, forum installation, private volunteer data or database dump is included.
- The live preview is intended for testing. See [testing and security notes](contributions/Testing-and-security.md). No framework upgrade or independent security audit is claimed.

## Upstream review

The preview includes the runtime and selected bootstrap files from [librivox-catalog at fd33a43](https://github.com/LibriVox/librivox-catalog/tree/fd33a431e6fd58cb3c92f076e1a120794d3877e0). See [catalog license](LibriVox/LICENSE) and original file notices. The footer badge comes from the [WordPress theme at 0e37ded](https://github.com/LibriVox/librivox-wordpress-theme/tree/0e37dedb89d7fc37451ef88dca02a06115922043). Retain project notices and review assets before redistribution.

The preview and the proposed upstream patches are separate implementations. Review the catalog and theme changes with each project before production deployment. The narrator self-service patch uses the existing catalog login and requires its own migration. The preview does not expose real account administration. The website API documentation links to the official feeds.

