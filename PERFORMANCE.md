# Performance and playback measurements

## Where the design saves work

- A card includes a short plain-text summary. Hover, keyboard focus and Info reuse that text without a second server request. This adds a little HTML up front.
- Play requests a small chapter playlist for a new selection, then the selected audio. A bounded in-memory cache holds up to 12 playlists for repeat visits. A book page already contains the chapter URLs. Browsing alone does not preload audio.
- Download opens the available ZIP directly at Internet Archive. Skipping a detail page saves a navigation, but the archive itself still transfers.
- Internal links fetch a server-rendered document and replace the header, main content, title and sharing metadata. The same audio element stays attached. This still transfers HTML. Repeated navigation could be made smaller with server-side fragments after profiling.
- The server caches fixed public queries for five minutes and refreshes public news and page feeds separately. Search terms, visitor checks, edits and personalized HTML are excluded from those caches. Book covers are lazy-loaded in lists. The service worker caches selected static interface files and the shelf. It does not automatically download a book.

## Original LibriVox vs. our redesign (local test)

Book 10389 was loaded in headless Chrome at 1440 × 1000 using two loopback PHP servers, the same machine and scrubbed MariaDB snapshot. Both versions ran locally. The original LibriVox layout included small local changes to links and the audio player. Neither public website was measured.

One warm-up per variant was followed by seven measured loads each, with alternating order, fresh browser contexts, service workers blocked and off-machine resources blocked for both. The differing templates and compression settings are part of each build. The absence of remote covers and third-party resources limits the comparison. We collected browser timing and resource entries 750 ms after load.

| Metric (median of 7 runs) | Original LibriVox layout | Our redesign |
|---|---:|---:|
| First byte from navigation start | 137.2 ms | 79.2 ms |
| Largest contentful paint | 308 ms | 288 ms |
| Load event end | 306.1 ms | 296.5 ms |
| Cumulative layout shift | 0 | 0 |
| Local page requests | 8 | 7 |
| Recorded transfer size | 92,182 bytes | 76,346 bytes |

The redesigned book page used one fewer local request and transferred 17.2% fewer bytes than the original layout. The median load event was only 9.6 ms earlier, a difference small enough to vary across runs. Both layouts recorded zero median layout shift. These measurements cover one book on localhost. They do not establish a production speed advantage or a GTmetrix score.

## What changed

- A single deferred script replaces five script requests. A tiny inline script applies the saved color mode before paint. The content security policy allows that exact script by hash. Reserved space for the theme toggle keeps the navigation still.
- The stylesheet and JavaScript are minified. Service worker registration waits for the load event. Installation still downloads offline assets separately, outside this benchmark.
- The book cover has explicit dimensions, the featured image gets priority, and the first result can load immediately. Lower covers use lazy loading.
- The player now requests only section numbers, titles and audio URLs plus a section ID to distinguish an empty book. One SQL statement checks publication status and returns the playlist. The previous path loaded book metadata and reader credits in two statements. The book page still requests full credits. The page benchmark above does not measure playlist query latency.

## Listening session

In a separate Chrome session, automation opened the homepage, inspected five cards, selected five different recordings, opened the author list and one author's results, visited a narrator, used Back and Forward, then returned to the catalog. It observed one full document navigation, five playlist requests and five audio requests. The five playlist response bodies totaled 2,454 bytes in the recorded run. Audio was replaced with a local 120-second WAV fixture to test real playback without downloading public MP3 files. Starting the five-book sequence through returning home took 2.11 s in one automated run. This is script timing, not a typical human listening time.

The extended run also visited search results, genres and subgenres, languages, new releases, a blog, a community page, the shelf and another book. Assertions checked object identity, a single audio element, a progressing clock and a playing state. The shelf then played a manually saved fixture offline.

No comparable original five-book session, end-to-end session byte totals, human interaction timings, database query counts, Total Blocking Time or production traffic savings were measured. Before adoption, collect repeat cold and warm samples with the same audio and network conditions. Measure query plans on the production-sized schema before adding indexes. No index migration was introduced.

[Reference book page](contributions/screenshots/baseline-book.png) · [Updated book page](contributions/screenshots/updated-book.png) · [Measurements](benchmark.json)

