# KaleiaSmith.com design system

A calm, warm memorial site for Kaleia Alyssa Smith, with a private community (the forum, which visitors see as Community).
The looping sky video (`public_html/videos/sky.mp4`) stays behind every page, including the forum.
Every value below lives as a CSS variable at the top of `public_html/css/home.css`. Pages use the
variable names, never raw values. The forum (`forum/assets/forum.css`) maps its own `--kf-*`
names onto these.

Direction: the site already had a magenta and cyan identity on a dark sky. We keep those two
colours but soften them, so they read as gentle rather than loud. Headings move to a soft serif,
so the memorial pages feel personal and the body text stays easy to read.

## Colour

| Token | Value | Role |
| --- | --- | --- |
| `--ink` | `#070b1d` | Page fallback behind the sky, darkest surface |
| `--panel` | `rgba(9, 14, 36, 0.78)` | Cards and panels that hold text |
| `--panel-soft` | `rgba(9, 14, 36, 0.5)` | Quiet surfaces: header, filter bar, chips |
| `--line` | `rgba(255, 255, 255, 0.14)` | Borders and dividers |
| `--text` | `#ffffff` | Headings and main text |
| `--text-soft` | `#dfe5f5` | Body copy in panels |
| `--text-muted` | `#aab3cc` | Captions, meta, hints (7.4:1 on a panel) |
| `--rose` | `#ff8fe8` | Primary buttons (dark text on top, 9.5:1), hearts, the active page |
| `--rose-hover` | `#ffb8f0` | Primary button hover |
| `--rose-deep` | `#ee00d7` | The original brand magenta: small accents only, never body text |
| `--sky` | `#7fdcff` | Links, kickers, focus rings (10:1 on a panel) |
| `--sky-hover` | `#b5ecff` | Link hover |
| `--success` | `#5ee6a8` | Confirmations |
| `--danger` | `#ff6b81` | Errors and destructive actions |

The sky is darkened by an overlay: lighter on the home hero so the clouds show, darker on content pages.

## Typography

- **Display:** Fraunces (variable, 300 to 600, self-hosted in `fonts/`). Headings and the wordmark.
- **Body:** Nunito Sans (variable, 400 to 700, self-hosted). Everything else.
- Both are SIL Open Font License; licences sit next to the files.

| Token | Size | Use |
| --- | --- | --- |
| `--step--1` | 0.875rem | Captions, meta, kickers |
| `--step-0` | 1.0625rem (17px), line height 1.65 | Body |
| `--step-1` | 1.25rem | Lead paragraphs |
| `--step-2` | 1.5rem | Card titles |
| `--step-3` | clamp(1.75rem, 3vw, 2.25rem) | Section headings |
| `--step-4` | clamp(2.5rem, 6vw, 4rem) | Page titles |
| `--step-5` | clamp(3rem, 9vw, 6.25rem) | Home hero name |

Headings use weight 350 to 400 with slight negative tracking. Kickers are 0.8rem, uppercase, 0.16em tracking, `--sky`.
Prose is capped at 66 characters a line.

## Spacing and layout

- 4px base: `--s-1` 4px, `--s-2` 8px, `--s-3` 12px, `--s-4` 16px, `--s-5` 24px, `--s-6` 32px, `--s-7` 48px, `--s-8` 64px, `--s-9` 96px.
- Content width `--wrap` 1120px with 20px side padding. Sections are separated by `--s-9` (`--s-8` on phones).
- Sections are left aligned. Only the home hero and short page heroes are centred.

## Shape and depth

- Radius: `--r-sm` 10px (inputs, small tiles), `--r` 18px (panels, cards, media), `--r-pill` 999px (buttons, chips, filters).
- One shadow, `--shadow`: `0 18px 50px rgba(0, 0, 0, 0.35)`. Blur is used only on the header and the filter bar.

## Components

- **Header:** wordmark left and page links right, with no button. Below 980px the links fold into a Menu panel whose links slide in one by one. The current page is marked with `aria-current="page"` and a rose underline. On computers a rose-to-sky pill glides to the link under the pointer and rests on the current page, the sparkle twinkles, and a thin rose-to-sky line under the header fills as the page scrolls (`js/site.js`).
- **Naming:** visitors see **Community** everywhere, never "forum". The folder and file names stay `forum/`, and links still point to `/forum/`. The community's name is `Kaleia's Community` (`kf_forum_name()` shows the old "Kaleia's Community Forum" setting as the new name).
- **Hover:** photo and video cards lift, tilt slightly toward the pointer and glow (rose for photos, sky for videos). Photos show a see-through rose open button (+) and a soft light; videos show a see-through rose play button with a white triangle and a ripple. The rose button gets a light sweep. All of it is for mouse pointers only, and none of it moves for people who ask for reduced motion.
- **Buttons:** `.btn` pill. `.btn-primary` is rose with dark text. `.btn-ghost` is a white outline. `.btn-quiet` is a text link with an arrow. Every button has a visible `--sky` focus ring. Disabled buttons fade to 55%.
- **Panel / card:** `--panel`, `--line` border, `--r`, `--shadow`. Link cards lift 2px on hover.
- **Filters:** a pill group (`.filters`) on photo and video pages. The active filter is filled rose.
- **Board list:** the forum's starting boards, shown publicly on Home and Community.
- **Steps, FAQ (`details`), notes:** for the Community page and the pages still being written.
- **Footer:** wordmark, three link groups, and the dedication line.

## Imagery and icons

- Media lives in Cloudflare R2. Photos are in `kaleiasmith-com-photos` (pub-fefa3a67…r2.dev) and videos, including the sky, are in `kaleiasmith-com-videos` (pub-65ac96ef…r2.dev).
- Photos are shown whole (masonry), never stretched. The grid loads small previews from `photos/thumbs/` on the site. Tapping one opens the full-size photo from R2.
- Photos and videos keep page order, read left to right: `js/masonry.js` places each one in the shortest column. Column count and width come from `--masonry-cols` and `--masonry-min` in `photos.css` and `videos.css`. A card with `data-span="2"` takes two columns.
- Photo categories are words in `data-category`, and a photo can have more than one (`data-category="parents sleep"`). The categories are Sweet Dreams (`sleep`), Wide Awake (`awake`), Bottle Time (`bottle`), Mom & Dad (`parents`), Grandparents Memories (`grand`) and Funny Kaleia Memories (`funny`). To add a photo, put it in R2, copy a `<figure>` in `photos.html`, point it at the new file, add a preview to `photos/thumbs/` and update the counts on the filter buttons.
- Videos come from R2 with a poster image in `img/posters/` (same name, `.jpg`), and `preload="none"`, so nothing downloads until someone presses play. Each card has its video's shape: `ar-16x9`, `ar-3x4`, `ar-9x16` or `ar-39x80`. `ar-9x20` is for phone clips saved inside a wide frame, and it hides the black side bars. Video categories work like photo ones: Tributes (`tribute`), Smiles & Giggles (`smiles`), Wide Awake (`awake`), Sweet Dreams (`sleep`), Bath & Bottle (`bath`), Shopping Trips (`shopping`), Mom & Dad (`parents`) and Funny (`funny`).
- **Search:** the photos and videos pages have a search box above the category buttons (`js/filters.js`). It matches the start of words in captions and descriptions, plus the words in each category button's `data-keywords` (so "nap" finds Sweet Dreams). The counts on the buttons follow the search.
- **Icons:** link the sprite with the cache version, `../img/icons.svg?v=5#name`, so browsers fetch new icons after an update (the server lets browsers keep it for a week).
- R2 names with spaces or brackets are URL-encoded in links: `kaleia_fat_3 (14).jpg` becomes `kaleia_fat_3%20%2814%29.jpg`. Its preview drops them: `kaleia_fat_3_14.jpg`.
- GIFs play as small looping MP4s from `photos/clips/` (the shining GIF goes from 12 MB to 113 KB).
- Each video has a poster in `img/posters/`, and nothing downloads until someone presses play. The sky shows `img/sky-poster.jpg` while its video loads.
- Icons: one line-icon set in `img/icons.svg` (24px grid, 1.75 stroke, round ends, `currentColor`). No emoji as icons.
