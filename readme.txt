=== Melanie Mattsson Accessibility Check ===
Contributors: melaniemattsson
Tags: accessibility, wcag, accessibility statement, eaa, a11y
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find common accessibility problems in plain language, and write an accessibility statement in English, Swedish, Norwegian, Danish or Finnish.

== Description ==

The European Accessibility Act has applied since June 2025, and public bodies have had to publish accessibility statements for years. This plugin helps small businesses, authors, associations and public bodies get started, without an overlay widget and without sending your content anywhere.

= Check your content =

* Checks all published posts and pages the way visitors get them, and again each time you save.
* 18 checks of the content: missing alt text, alt text that is a file name, empty and unclear links ("click here", "läs mer", "lue lisää"), links that open new windows, skipped heading levels, empty headings, tables without headers, frames without titles, autoplaying media, videos without captions, form fields and buttons without labels, low colour contrast, moving text, changed keyboard order and links to PDF and Office files.
* Every problem comes with a plain-language explanation of who it affects and how to fix it.
* An "Accessibility" box on the edit screen shows the problems in the post you are working on.
* Ignore a problem that is fine as it is (for example a decorative image), and bring it back later if you change your mind.

= Check a whole page =

* Check any page on your site the way a visitor sees it, with 6 more checks for what comes from your theme: page language, page title, blocked zoom, main content area, "skip to content" link and duplicate ids.

= Accessibility statement =

* Fill in a short form and the plugin writes the statement in English, Swedish, Norwegian (bokmål), Danish or Finnish.
* For businesses (European Accessibility Act) and public bodies (Web Accessibility Directive), with the right law named for Sweden, Norway, Denmark and Finland.
* One click adds the problems found by the latest check to the list of known problems, in the language of the statement.
* Creates the statement page as a draft for you, or use the shortcode [mmacc_statement] anywhere.

= Honest about what it does =

Automatic checks find many common problems, but no tool can find all of them or make a site "compliant" by itself. The plugin does not change how your site looks to visitors and does not add an overlay. The statement text is help, not legal advice: read it through before you publish it.

= Pro (a separate plugin) =

The free plugin is complete and has no limits. A separate Pro plugin, sold on the author's website, adds an automatic weekly check with an email report, whole-page checks of every page (theme, menus, footer), a statement that keeps its list of known problems up to date by itself, a yearly review reminder and CSV export.

== Installation ==

1. Install and activate the plugin.
2. Go to Accessibility in the admin menu and click "Check all posts and pages".
3. Open a post with problems to see what to fix, or open the "Accessibility statement" tab to write your statement.

== Frequently Asked Questions ==

= Does it send my content anywhere? =

No. All checks run on your own server. The plugin does not contact any outside service.

= Will this make my site compliant? =

No tool can promise that. The plugin finds common problems and explains them, and helps you write the statement. Also test your site with only the keyboard and with zoom at 200%.

= Why are some colour contrast problems not found? =

The plugin can only measure contrast where both the text colour and the background colour are set on the same block in the editor. Theme colours are not measured.

= Which languages can the statement be written in? =

English, Swedish, Norwegian (bokmål), Danish and Finnish. The admin screens are in English and can be translated on translate.wordpress.org.

== Privacy ==

The plugin stores the results of the checks as post meta on your own site, and the statement settings (including the contact email and phone you enter) as an option. It does not collect data about visitors and does not contact any outside service.

== Changelog ==

= 1.0.1 =
* Packaging fix for the Pro version. No changes to features.

= 1.0.0 =
* First release.
