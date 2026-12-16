# Would inline chapter playback be useful in the catalog?

Hi LibriVox team,

I’ve been testing ways to help listeners choose and play books with fewer page loads. Would you be interested in a small pull request that keeps listeners on the current book page when they press Play?

The first screenshot shows the change on the existing catalog. It adds one native audio player, previous and next controls, and automatic chapter advance. The original MP3 links remain available if JavaScript is disabled. No audio is requested by the player until someone selects a chapter.

The second screenshot shows a separate design experiment. Readers can browse names and book counts, preview a description, download available ZIP files or start listening directly from the list. Staying on the page avoids another full document request and preserves the list position. Playing from the list still requests a playlist and streams audio. I haven't measured production bandwidth savings.

I also tried a device-local shelf, optional offline chapters, editable narrator profiles and a shared WordPress page layout. I’d keep these in separate proposals. Which changes would be useful to volunteers and listeners, and what accessibility or browser tests would you like to see?

Thank you for considering it.

