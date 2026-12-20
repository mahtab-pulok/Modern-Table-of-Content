# Modern Table of Content

Requires at least: 6.3
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later

A Gutenberg Table of Contents block that builds itself from the headings on the page, plus a sticky Table of Contents sidebar widget.

## Description

**Gutenberg block** - "Modern Table of Content" (Widgets category). Insert it once per post.
* Auto-detects Heading blocks (and Rank Math FAQ / HowTo blocks). Rename, hide or re-link any entry from the editor.
* Front-end design: sticky pill button that opens a scrollable panel; top-level items with sub-headings get a chevron.

**Sidebar widget** - Appearance > Widgets > "Modern Table of Content".
* Outline of the H2 / H3 headings of the current post, built in the browser. First rows are shown, the rest scrolls inside the box.
* The heading you are reading is highlighted, and the widget stays pinned while the article scrolls.

**Settings > Modern TOC** has five tabs:
1. Gutenberg Block Settings - default title, list style (None / Numbered / Unordered), sticky on/off with top margin, excluded heading levels.
2. Gutenberg Block Responsive Condition - show the block on mobile, tablet and/or desktop, with editable breakpoints.
3. Sidebar Widget Settings - widget title, content selector, maximum height, sticky on/off with top gap, bottom gap and minimum screen width, active heading offset, skipped headings, "Hide table of contents" link.
4. Sidebar Widget Responsive Condition - show the widget on mobile, tablet and/or desktop, with editable breakpoints. Also holds "Switch by Sidebar Breakpoint": one width at which the Gutenberg block and the sidebar widget swap (block while the theme's sidebar is collapsed under the content, widget while it sits beside it).
5. Info - the plugin's core features and important notes (cache, Rank Math, heading anchors, screen sizes and more).

## Changelog

### = 1.5.2 =
* Fixed: the description texts on the Responsive Condition tabs were cut off at 640px and left the right side empty. They now use the full width of the settings box.

### = 1.5.1 =
* Fixed: the five settings tabs now always stay on one row. The settings container is wider (1100px), and on screens too narrow for all tabs the row scrolls sideways instead of wrapping.

### = 1.5.0 =
* New: "Info" tab with the plugin's core features and important notes. It has no settings, so the Reset / Save buttons are hidden there.

### = 1.4.0 =
* New: "Switch by Sidebar Breakpoint" (Sidebar Widget Responsive Condition tab). At the Sidebar Collapse Width and below the Gutenberg block is shown and the sidebar widget hidden; above it the widget is shown and the block hidden. Off by default. While on, the Mobile / Tablet / Desktop switches of both Responsive Condition tabs are ignored.

### = 1.3.1 =
* Changed: Gutenberg Block Responsive Condition now defaults to Mobile Only + Tablet Only on, Desktop Only off.
* Changed: Sidebar Widget Responsive Condition now defaults to Desktop Only on, Mobile Only + Tablet Only off.
* Existing sites keep the values they already saved; use "Reset Options" to apply the new defaults.

### = 1.3.0 =
* New: "Modern Table of Content" sidebar widget (sticky outline, scrollspy, collapsible H3 groups).
* New: settings tabs "Sidebar Widget Settings" and "Sidebar Widget Responsive Condition".
* Changed: tabs renamed to "Gutenberg Block Settings" (was General) and "Gutenberg Block Responsive Condition" (was Responsive Condition).
* The widget design no longer hides itself below 922px; use the Sidebar Widget Responsive Condition tab instead.

### = 1.2.2 =
* Changed: Responsive Condition layout - one row per device (Mobile, Tablet, Desktop) stacked top to bottom; each row shows the label, the switch and the width box(es) on one line and wraps on small screens.

### = 1.2.1 =
* Changed: Responsive Condition - Mobile, Tablet and Desktop are now laid out side by side and wrap on small screens.
* Changed: Mobile Only, Tablet Only and Desktop Only are all on by default (block shown on every screen size).
* Changed: with all three switched off the block is now hidden on every screen size (previously it was shown everywhere).

### = 1.2.0 =
* New: Settings tab "Responsive Condition" with Mobile Only, Tablet Only and Desktop Only switches (any combination; all off = shown everywhere).
* New: editable breakpoints - mobile maximum width (767), tablet minimum/maximum width (768 / 1024), desktop minimum width (1025).
* Removed: the fixed rule that hid the block at 922px and wider.
* Settings page is now split into "General" and "Responsive Condition" tabs.

### = 1.1.1 =
* Fixed: TOC links still showed an underline (normal, tap/focus and hover states) on themes that style links with higher specificity.

### = 1.1.0 =
* New: "Sticky Table of Content" on/off setting (default on).
* New: "Sticky Top Margin" setting, shown when sticky is on (default 70px).
* Changed: TOC links no longer show an underline on hover.
* Changed: Exclude Headings now defaults to H4, H5 and H6.
* Added plugin author.

### = 1.0.0 =
* First release.
