## Running a new private preview

1. Start with the scrubbed catalog snapshot referenced in [LibriVox development instructions](https://github.com/LibriVox/librivox-catalog/blob/master/CONTRIBUTING.md). Use a separate database with a read-only account. No schema change is required for the preview.
2. Deploy the LibriVox directory alone at /LibriVox/ on a private HTTPS staging host with PHP 8.3, mysqli, mbstring, DOM, SimpleXML, cURL and zlib. Allow PHP to write application/cache. Deny HTTP access to application and system. The supplied Apache rules require mod_rewrite. Apply equivalent server rules on other hosts.
3. Set LV_DB_HOST, LV_DB_PORT, LV_DB_NAME, LV_DB_USER, LV_DB_PASSWORD, LV_KEY and LV_BASE_URL in the server environment. Use a fresh random LV_KEY and a base URL ending in /LibriVox/. Update the absolute shelf.html sharing URLs if changing hosts. Never commit the values. For an existing configured preview, use the update ZIP separately, preserving local settings.
4. Test the home page, ?browse=genre, ?book=19316, ?info=pages, ?blog=all and shelf.html. Outbound HTTPS enables public news and page refreshes. Internet Archive serves the recordings. The screenshot database has anonymous reader names and older counts. Statistics use the last two available catalog months.
5. Optional visitor integrations are disabled by default. LV_TURNSTILE=1 requires LV_TURNSTILE_SITE and LV_TURNSTILE_SECRET. LV_STOPFORUMSPAM=1 enables external IP lookups. Review privacy requirements first. Noindex and crawler filtering do not provide access control.


## Optional test profile editing

Keep the editor disabled on public anonymous data unless there is a trusted workflow for verifying profile ownership. Set LV_PROFILE_DIR to a private writable directory outside the web root in both PHP and the administrative shell. Enable GD and mbstring. After verifying ownership, run php tools/issue-profile-code.php followed by the numeric test reader ID from the repository root in a private terminal. Deliver the one-time display of the code privately. The reader reuses that code until revoked. Protect the directory, back up profile files separately and never upload them to GitHub. See [volunteer instructions](VOLUNTEERS.md).

For official accounts use the independent [reader self-service proposal](contributions/Reader-self-service.md) instead. It uses authenticated account identity and a separate database migration. Do not map anonymous test records to real people.

## Components and attribution

CodeIgniter and original catalog files retain their existing notices and [license](LibriVox/LICENSE). The WordPress theme identifies itself as GPL v2 or later. Its separate patch and footer badge retain their source attribution in the README. The browser app uses native APIs and no runtime frontend framework. Optional local quality checks use Node, Playwright Core (Apache 2.0) and an installed Chrome browser under its own terms. Test dependencies are not required by visitors. Review distribution rights for cover artwork and screenshots before reuse.

## Rebuilding the browser files

The two catalog-min files are included. A server installation needs no Node.js. After editing the studio JavaScript or library.css, run these commands from the repository root.

```sh
npm install --no-save --package-lock=false esbuild@0.25.12
node tools/build-assets.cjs
```

Deploy the generated files together. For a new asset release increment the asset version in the preview template, shelf.html and lv-worker.js and change the worker cache name. Keep the hash of the early color-mode script synchronized with the policies in index.php and shelf.html if you change that script.

## WebP book covers

This step is optional. The site uses existing covers until you generate local WebP copies. Uploading the files alone does not start the job.

1. Use PHP 8.3 CLI with mysqli, cURL, GD with WebP support, a working CA certificate store and the same read-only catalog configuration as the web app. Give the task user write access to public_html/studio/covers under the installation. Serve that directory as static files, with image/webp for .webp files. Disable directory listing and script execution there. Keep tools inaccessible from the web.
2. From the LibriVox installation directory, run `php tools/build-covers.php 1` to test one book. Check the job output and inspect the corresponding cover in the browser network panel. A generated folder contains sizes.json and one or more WebP files. Run `php tests/covers.php` from the repository root for an offline conversion test.
3. Schedule `php tools/build-covers.php 10` every 10 minutes. On Plesk choose Scheduled Tasks, then Run a PHP script. Select the installed LibriVox/tools/build-covers.php and pass 10 as the argument. Use Run Now first. The CLI needs its own environment variables if the web server supplies database settings through PHP-FPM. Do not put credentials in command arguments.
4. Completed books are processed newest first. Jobs skip generated sets, avoid overlapping runs and wait a day before retrying failed downloads. Use `php tools/build-covers.php 10 --retry` after resolving an error. A new source URL creates a new set. For a replacement under the same URL, remove only that book's generated directory and rerun. Monitor disk usage. The default 2048 MiB soft limit can be changed with LV_COVER_CACHE_MB. The job stops adding books at the limit and does not evict previous sets.

The converter fetches public Archive artwork outside visitor requests. It tries the original and then the thumbnail. Inputs are limited to 4 MiB and 8 megapixels. A book may have fewer than four variants because small covers are never enlarged. Search suggestions, listings and details select a suitable size from 96, 160, 320 and 600 pixels or the source width. The player uses the displayed cover. Social sharing keeps the original URL. Local SVGs and placeholder artwork need no conversion.

Set LV_WEBP=0 on the web app to stop serving the generated sources. Stop the task separately to pause conversion. The original database and artwork remain untouched.
