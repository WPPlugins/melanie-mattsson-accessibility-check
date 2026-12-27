<?php
/**
 * The checks. Reads HTML and returns a list of problems, each with a plain-language explanation.
 *
 * @package Melanie_Mattsson_Accessibility_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All check codes with their severity, a short title and a plain-language fix.
 *
 * Severity: error (blocks some people), warning (makes it hard), notice (check by hand).
 *
 * @return array<string, array{severity:string, title:string, fix:string}>
 */
function mmacc_check_types() {
	static $types = null;
	if ( null !== $types ) {
		return $types;
	}
	$types = array(
		'img_no_alt'        => array(
			'severity' => 'error',
			'title'    => __( 'Image without alt text', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Screen readers cannot describe this image. Add alt text that says what the image shows. If the image is only decoration, set an empty alt text (alt="").', 'melanie-mattsson-accessibility-check' ),
		),
		'img_alt_filename'  => array(
			'severity' => 'warning',
			'title'    => __( 'Alt text looks like a file name', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The alt text is a file name, which means nothing to someone who cannot see the image. Describe what the image shows instead.', 'melanie-mattsson-accessibility-check' ),
		),
		'link_empty'        => array(
			'severity' => 'error',
			'title'    => __( 'Link without text', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'This link has no text that a screen reader can read. Add link text, or alt text on the image inside the link, that says where the link goes.', 'melanie-mattsson-accessibility-check' ),
		),
		'link_vague'        => array(
			'severity' => 'warning',
			'title'    => __( 'Unclear link text', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Links like "click here" or "read more" make no sense when read on their own, which is how many screen reader users browse. Write where the link goes, for example "Read more about our opening hours".', 'melanie-mattsson-accessibility-check' ),
		),
		'link_new_window'   => array(
			'severity' => 'notice',
			'title'    => __( 'Link opens a new window without saying so', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Opening a new window can confuse people who use screen readers or magnification. Add "(opens in a new window)" to the link text, or let the link open in the same window.', 'melanie-mattsson-accessibility-check' ),
		),
		'link_document'     => array(
			'severity' => 'notice',
			'title'    => __( 'Link to a document', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'PDF and Office files are often hard to read with assistive technology. Check that the document is accessible, or offer the same content as a web page.', 'melanie-mattsson-accessibility-check' ),
		),
		'heading_skip'      => array(
			'severity' => 'warning',
			'title'    => __( 'Skipped heading level', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Headings should go in order, like chapters in a book: H2, then H3 under it. Jumping from H2 to H4 makes the page structure hard to follow for screen reader users.', 'melanie-mattsson-accessibility-check' ),
		),
		'heading_h1'        => array(
			'severity' => 'warning',
			'title'    => __( 'Extra H1 heading in the content', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The page title is already the H1 heading. Use H2 for the main headings in your text.', 'melanie-mattsson-accessibility-check' ),
		),
		'heading_empty'     => array(
			'severity' => 'error',
			'title'    => __( 'Empty heading', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'A heading without text is read out as an empty heading. Add text or remove the heading.', 'melanie-mattsson-accessibility-check' ),
		),
		'table_no_header'   => array(
			'severity' => 'warning',
			'title'    => __( 'Table without header cells', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Turn on the header row (or header column) for the table so screen readers can tell which column each value belongs to.', 'melanie-mattsson-accessibility-check' ),
		),
		'iframe_no_title'   => array(
			'severity' => 'error',
			'title'    => __( 'Embedded frame without title', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Embedded content such as videos and maps needs a title attribute that says what it is, for example title="Map of our office".', 'melanie-mattsson-accessibility-check' ),
		),
		'media_autoplay'    => array(
			'severity' => 'error',
			'title'    => __( 'Video or sound that starts by itself', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Sound that starts by itself drowns out screen readers. Turn off autoplay, or make sure the media is muted and can be paused.', 'melanie-mattsson-accessibility-check' ),
		),
		'video_no_captions' => array(
			'severity' => 'warning',
			'title'    => __( 'Video without captions', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'People who are deaf or hard of hearing need captions. Add a captions file (track) to the video, or link to a text version.', 'melanie-mattsson-accessibility-check' ),
		),
		'field_no_label'    => array(
			'severity' => 'error',
			'title'    => __( 'Form field without label', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Every form field needs a visible label connected to it, so people know what to fill in. A placeholder text alone is not enough.', 'melanie-mattsson-accessibility-check' ),
		),
		'button_empty'      => array(
			'severity' => 'error',
			'title'    => __( 'Button without text', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'This button has no text that a screen reader can read. Add text or an aria-label that says what the button does.', 'melanie-mattsson-accessibility-check' ),
		),
		'contrast_low'      => array(
			'severity' => 'error',
			'title'    => __( 'Low colour contrast', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The text colour and background colour are too similar, which makes the text hard to read for many people. Choose a darker text or a lighter background (at least 4.5:1, or 3:1 for large text).', 'melanie-mattsson-accessibility-check' ),
		),
		'moving_text'       => array(
			'severity' => 'error',
			'title'    => __( 'Moving or blinking text', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Marquee and blink elements are hard to read and can be distracting. Use plain text instead.', 'melanie-mattsson-accessibility-check' ),
		),
		'tabindex_positive' => array(
			'severity' => 'warning',
			'title'    => __( 'Changed keyboard order', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'A tabindex above 0 changes the order in which keyboard users move through the page. Remove it and let the order follow the page.', 'melanie-mattsson-accessibility-check' ),
		),
		'page_no_lang'      => array(
			'severity' => 'error',
			'title'    => __( 'Page language is missing', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The page does not say which language it is written in, so screen readers may read it with the wrong pronunciation. Most themes add this automatically: check Settings → General → Site Language and your theme.', 'melanie-mattsson-accessibility-check' ),
		),
		'page_no_title'     => array(
			'severity' => 'error',
			'title'    => __( 'Page title is missing', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The page has no title in the browser tab. Screen reader users hear the title first, so every page needs one. Check that your theme supports page titles.', 'melanie-mattsson-accessibility-check' ),
		),
		'zoom_blocked'      => array(
			'severity' => 'error',
			'title'    => __( 'Zooming is blocked', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The page stops visitors from zooming in on phones (user-scalable=no or maximum-scale). People with low vision need to zoom. Remove this from the viewport setting in your theme.', 'melanie-mattsson-accessibility-check' ),
		),
		'no_main'           => array(
			'severity' => 'warning',
			'title'    => __( 'No main content area', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'The page has no <main> element, so screen reader users cannot jump straight to the content. Most modern themes include one; ask your theme developer.', 'melanie-mattsson-accessibility-check' ),
		),
		'no_skip_link'      => array(
			'severity' => 'notice',
			'title'    => __( 'No "skip to content" link found', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Keyboard users have to tab through the whole menu on every page unless there is a "Skip to content" link first on the page. Check whether your theme has one.', 'melanie-mattsson-accessibility-check' ),
		),
		'duplicate_id'      => array(
			'severity' => 'notice',
			'title'    => __( 'The same id is used twice', 'melanie-mattsson-accessibility-check' ),
			'fix'      => __( 'Two elements share the same id. This can break labels and links within the page. It usually comes from a theme or a plugin that is added twice.', 'melanie-mattsson-accessibility-check' ),
		),
	);
	return $types;
}

/**
 * Check a piece of HTML.
 *
 * @param string $html    The HTML.
 * @param string $context 'content' for post content, 'page' for a whole front-end page.
 * @return array<int, array{code:string, severity:string, snippet:string}>
 */
function mmacc_check_html( $html, $context = 'content' ) {
	$issues = array();
	$html   = (string) $html;
	if ( '' === trim( $html ) ) {
		return $issues;
	}

	$doc = new DOMDocument();
	$old = libxml_use_internal_errors( true );
	if ( 'page' === $context ) {
		$doc->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NONET );
	} else {
		$doc->loadHTML( '<?xml encoding="utf-8"?><html><body><div id="mmacc-root">' . $html . '</div></body></html>', LIBXML_NONET );
	}
	libxml_clear_errors();
	libxml_use_internal_errors( $old );

	$xp  = new DOMXPath( $doc );
	$add = function ( $code, $node = null, $text = '' ) use ( &$issues ) {
		$types = mmacc_check_types();
		if ( ! isset( $types[ $code ] ) ) {
			return;
		}
		if ( '' === $text && $node instanceof DOMElement ) {
			$text = mmacc_snippet( $node );
		}
		$issues[] = array(
			'code'     => $code,
			'severity' => $types[ $code ]['severity'],
			'snippet'  => mb_substr( (string) $text, 0, 160 ),
		);
	};

	// Images.
	foreach ( $xp->query( '//img' ) as $img ) {
		if ( mmacc_hidden( $img ) ) {
			continue;
		}
		if ( ! $img->hasAttribute( 'alt' ) && ! $img->hasAttribute( 'aria-label' ) && 'presentation' !== $img->getAttribute( 'role' ) ) {
			$add( 'img_no_alt', $img );
			continue;
		}
		$alt = trim( $img->getAttribute( 'alt' ) );
		if ( '' !== $alt && preg_match( '/(\.(jpe?g|png|gif|webp|avif|svg|heic)$)|^(img|dsc|dscn|pxl|screenshot|image|bild)[-_ ]?\d+/i', $alt ) ) {
			$add( 'img_alt_filename', $img );
		}
	}

	// Links.
	$vague = mmacc_vague_link_texts();
	foreach ( $xp->query( '//a[@href]' ) as $a ) {
		if ( mmacc_hidden( $a ) ) {
			continue;
		}
		$name = mmacc_accessible_name( $a, $xp );
		if ( '' === $name ) {
			$add( 'link_empty', $a );
			continue;
		}
		$plain = mb_strtolower( trim( preg_replace( '/[\s\p{P}»›→]+/u', ' ', $name ) ) );
		if ( in_array( $plain, $vague, true ) ) {
			$add( 'link_vague', $a );
		}
		if ( '_blank' === strtolower( $a->getAttribute( 'target' ) ) && ! preg_match( mmacc_new_window_hint(), $name ) ) {
			$add( 'link_new_window', $a );
		}
		$href = strtolower( (string) wp_parse_url( $a->getAttribute( 'href' ), PHP_URL_PATH ) );
		if ( preg_match( '/\.(pdf|docx?|pptx?|xlsx?|odt|rtf)$/', $href ) ) {
			$add( 'link_document', $a );
		}
	}

	// Headings.
	$last = 'page' === $context ? 0 : 1;
	foreach ( $xp->query( '//h1|//h2|//h3|//h4|//h5|//h6' ) as $h ) {
		if ( mmacc_hidden( $h ) ) {
			continue;
		}
		$level = (int) substr( $h->nodeName, 1 );
		if ( '' === mmacc_accessible_name( $h, $xp ) ) {
			$add( 'heading_empty', $h );
		}
		if ( 'content' === $context && 1 === $level ) {
			$add( 'heading_h1', $h );
		}
		if ( $last > 0 && $level > $last + 1 ) {
			$add( 'heading_skip', $h, sprintf( 'H%1$d → H%2$d: %3$s', $last, $level, mmacc_snippet( $h ) ) );
		}
		$last = $level;
	}

	// Tables with data but no header cells.
	foreach ( $xp->query( '//table' ) as $table ) {
		if ( 'presentation' === $table->getAttribute( 'role' ) ) {
			continue;
		}
		$rows = $xp->query( './/tr', $table )->length;
		$ths  = $xp->query( './/th', $table )->length;
		if ( $rows > 1 && 0 === $ths ) {
			$add( 'table_no_header', $table );
		}
	}

	// Frames.
	foreach ( $xp->query( '//iframe' ) as $frame ) {
		if ( mmacc_hidden( $frame ) ) {
			continue;
		}
		if ( '' === trim( $frame->getAttribute( 'title' ) ) && '' === trim( $frame->getAttribute( 'aria-label' ) ) ) {
			$add( 'iframe_no_title', $frame, $frame->getAttribute( 'src' ) );
		}
	}

	// Media.
	foreach ( $xp->query( '//video|//audio' ) as $media ) {
		if ( $media->hasAttribute( 'autoplay' ) && ! $media->hasAttribute( 'muted' ) ) {
			$add( 'media_autoplay', $media, $media->getAttribute( 'src' ) );
		}
		if ( 'video' === $media->nodeName && 0 === $xp->query( './/track[@kind="captions" or @kind="subtitles"]', $media )->length ) {
			$src = $media->getAttribute( 'src' );
			if ( '' === $src ) {
				$source = $xp->query( './/source', $media )->item( 0 );
				$src    = $source instanceof DOMElement ? $source->getAttribute( 'src' ) : '';
			}
			$add( 'video_no_captions', $media, $src );
		}
	}

	// Form fields.
	foreach ( $xp->query( '//input|//select|//textarea' ) as $field ) {
		$type = strtolower( $field->getAttribute( 'type' ) );
		if ( in_array( $type, array( 'hidden', 'submit', 'button', 'reset', 'image' ), true ) || mmacc_hidden( $field ) ) {
			continue;
		}
		if ( ! mmacc_field_has_label( $field, $xp ) ) {
			$add( 'field_no_label', $field, $field->getAttribute( 'name' ) ? 'name="' . $field->getAttribute( 'name' ) . '"' : $field->nodeName );
		}
	}
	foreach ( $xp->query( '//button|//input[@type="submit" or @type="button" or @type="reset"]' ) as $btn ) {
		if ( mmacc_hidden( $btn ) ) {
			continue;
		}
		$name = 'input' === $btn->nodeName ? trim( $btn->getAttribute( 'value' ) . $btn->getAttribute( 'aria-label' ) . $btn->getAttribute( 'title' ) ) : mmacc_accessible_name( $btn, $xp );
		if ( '' === $name && ! ( 'input' === $btn->nodeName && 'submit' === strtolower( $btn->getAttribute( 'type' ) ) ) ) {
			$add( 'button_empty', $btn );
		}
	}

	// Colour contrast for inline colours (set in the editor).
	foreach ( $xp->query( '//*[@style]' ) as $el ) {
		$ratio = mmacc_inline_contrast( $el );
		if ( null === $ratio ) {
			continue;
		}
		$min = mmacc_is_large_text( $el ) ? 3.0 : 4.5;
		if ( $ratio < $min ) {
			$add( 'contrast_low', $el, sprintf( '%s:1 — %s', number_format_i18n( $ratio, 1 ), mmacc_snippet( $el ) ) );
		}
	}

	foreach ( $xp->query( '//marquee|//blink' ) as $el ) {
		$add( 'moving_text', $el );
	}
	foreach ( $xp->query( '//*[@tabindex]' ) as $el ) {
		if ( (int) $el->getAttribute( 'tabindex' ) > 0 ) {
			$add( 'tabindex_positive', $el );
		}
	}

	if ( 'page' === $context ) {
		$htmlel = $xp->query( '//html' )->item( 0 );
		if ( ! $htmlel instanceof DOMElement || '' === trim( $htmlel->getAttribute( 'lang' ) . $htmlel->getAttribute( 'xml:lang' ) ) ) {
			$add( 'page_no_lang', null, '<html>' );
		}
		$title = $xp->query( '//head/title' )->item( 0 );
		if ( ! $title || '' === trim( $title->textContent ) ) {
			$add( 'page_no_title', null, '<title>' );
		}
		foreach ( $xp->query( '//meta[@name="viewport"]' ) as $meta ) {
			$content = strtolower( str_replace( ' ', '', $meta->getAttribute( 'content' ) ) );
			if ( preg_match( '/user-scalable=(no|0)/', $content ) || ( preg_match( '/maximum-scale=([\d.]+)/', $content, $m ) && (float) $m[1] < 2 ) ) {
				$add( 'zoom_blocked', null, $meta->getAttribute( 'content' ) );
			}
		}
		if ( 0 === $xp->query( '//main|//*[@role="main"]' )->length ) {
			$add( 'no_main', null, '<main>' );
		}
		// Block themes add the skip link with a small script from WordPress core.
		$skip  = false !== strpos( $html, 'wp-block-template-skip-link' );
		$count = 0;
		foreach ( $skip ? array() : $xp->query( '//body//a[@href]' ) as $a ) {
			if ( ++$count > 5 ) {
				break;
			}
			if ( 0 === strpos( $a->getAttribute( 'href' ), '#' ) && strlen( $a->getAttribute( 'href' ) ) > 1 ) {
				$skip = true;
				break;
			}
		}
		if ( ! $skip ) {
			$add( 'no_skip_link', null, home_url( '/' ) );
		}
		$seen = array();
		foreach ( $xp->query( '//body//*[@id]' ) as $el ) {
			$id = $el->getAttribute( 'id' );
			if ( isset( $seen[ $id ] ) && 1 === $seen[ $id ] ) {
				$add( 'duplicate_id', null, 'id="' . $id . '"' );
			}
			$seen[ $id ] = isset( $seen[ $id ] ) ? $seen[ $id ] + 1 : 1;
		}
	}

	/**
	 * Filters the problems found in a piece of HTML.
	 *
	 * @param array  $issues  Problems found.
	 * @param string $html    The HTML that was checked.
	 * @param string $context 'content' or 'page'.
	 */
	return (array) apply_filters( 'mmacc_check_html', $issues, $html, $context );
}

/** Link texts that mean nothing on their own, in the languages the plugin speaks. */
function mmacc_vague_link_texts() {
	return (array) apply_filters(
		'mmacc_vague_link_texts',
		array(
			// English.
			'click here', 'click', 'here', 'read more', 'more', 'learn more', 'link', 'this', 'this link', 'continue', 'continue reading', 'details', 'more info', 'go', 'see more',
			// Swedish.
			'klicka här', 'klicka', 'här', 'läs mer', 'mer', 'länk', 'denna länk', 'mer info', 'fortsätt läsa', 'se mer',
			// Norwegian.
			'klikk her', 'her', 'les mer', 'lenke', 'mer info', 'se mer',
			// Danish.
			'klik her', 'læs mere', 'mere', 'link', 'se mere',
			// Finnish.
			'klikkaa tästä', 'tästä', 'lue lisää', 'lisää', 'linkki', 'katso lisää',
			// German.
			'hier klicken', 'hier', 'mehr', 'weiterlesen', 'mehr erfahren',
		)
	);
}

/** Words that tell the reader a link opens a new window. */
function mmacc_new_window_hint() {
	return '/new (window|tab)|nytt (fönster|vindu)|ny flik|ny fane|nyt vindue|uuteen (ikkunaan|välilehteen)|neue[nm]? (fenster|tab)|external|extern/i';
}

/** True when an element is hidden from everyone (aria-hidden or the hidden attribute). */
function mmacc_hidden( DOMElement $el ) {
	for ( $n = $el; $n instanceof DOMElement; $n = $n->parentNode ) {
		if ( 'true' === $n->getAttribute( 'aria-hidden' ) || $n->hasAttribute( 'hidden' ) ) {
			return true;
		}
	}
	return false;
}

/** The text a screen reader would read for an element (simplified). */
function mmacc_accessible_name( DOMElement $el, DOMXPath $xp ) {
	$label = trim( $el->getAttribute( 'aria-label' ) );
	if ( '' !== $label ) {
		return $label;
	}
	$by = trim( $el->getAttribute( 'aria-labelledby' ) );
	if ( '' !== $by ) {
		$text = '';
		foreach ( preg_split( '/\s+/', $by ) as $id ) {
			$ref = $el->ownerDocument->getElementById( $id );
			if ( ! $ref ) {
				$found = $xp->query( '//*[@id="' . str_replace( '"', '', $id ) . '"]' )->item( 0 );
				$ref   = $found instanceof DOMElement ? $found : null;
			}
			if ( $ref ) {
				$text .= ' ' . $ref->textContent;
			}
		}
		if ( '' !== trim( $text ) ) {
			return trim( $text );
		}
	}
	$text = mmacc_visible_text( $el );
	foreach ( $xp->query( './/img[@alt]|.//svg//title|.//*[@aria-label]', $el ) as $child ) {
		$text .= ' ' . ( 'title' === $child->nodeName ? $child->textContent : ( $child->hasAttribute( 'alt' ) ? $child->getAttribute( 'alt' ) : $child->getAttribute( 'aria-label' ) ) );
	}
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' === $text ) {
		$text = trim( $el->getAttribute( 'title' ) );
	}
	return $text;
}

/** Text content, without text inside aria-hidden parts, scripts or styles. */
function mmacc_visible_text( DOMNode $node ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		if ( $child instanceof DOMText ) {
			$out .= $child->nodeValue;
		} elseif ( $child instanceof DOMElement ) {
			if ( in_array( $child->nodeName, array( 'script', 'style', 'svg' ), true ) || 'true' === $child->getAttribute( 'aria-hidden' ) ) {
				continue;
			}
			$out .= ' ' . mmacc_visible_text( $child );
		}
	}
	return $out;
}

/** Whether a form field has a label. */
function mmacc_field_has_label( DOMElement $field, DOMXPath $xp ) {
	if ( '' !== trim( $field->getAttribute( 'aria-label' ) . $field->getAttribute( 'aria-labelledby' ) . $field->getAttribute( 'title' ) ) ) {
		return true;
	}
	$id = $field->getAttribute( 'id' );
	if ( '' !== $id && $xp->query( '//label[@for="' . str_replace( '"', '', $id ) . '"]' )->length > 0 ) {
		return true;
	}
	for ( $n = $field->parentNode; $n instanceof DOMElement; $n = $n->parentNode ) {
		if ( 'label' === $n->nodeName ) {
			return true;
		}
	}
	return false;
}

/** A short, readable piece of the element for the report. */
function mmacc_snippet( DOMElement $el ) {
	$text = trim( preg_replace( '/\s+/u', ' ', $el->textContent ) );
	if ( 'img' === $el->nodeName ) {
		$src  = $el->getAttribute( 'src' );
		$text = basename( (string) wp_parse_url( $src, PHP_URL_PATH ) );
		if ( $el->hasAttribute( 'alt' ) && '' !== $el->getAttribute( 'alt' ) ) {
			$text .= ' (alt="' . $el->getAttribute( 'alt' ) . '")';
		}
	} elseif ( 'a' === $el->nodeName ) {
		$text = ( '' !== $text ? '"' . $text . '" → ' : '' ) . $el->getAttribute( 'href' );
	} elseif ( '' === $text ) {
		$text = '<' . $el->nodeName . '>';
	}
	return mb_substr( $text, 0, 160 );
}

/**
 * Contrast ratio between an element's inline text colour and inline background colour.
 * Returns null when both colours are not set inline (we cannot know the theme colours here).
 */
function mmacc_inline_contrast( DOMElement $el ) {
	$style = strtolower( $el->getAttribute( 'style' ) );
	$fg    = preg_match( '/(?:^|;)\s*color\s*:\s*([^;!]+)/', $style, $m1 ) ? mmacc_parse_color( $m1[1] ) : null;
	$bg    = null;
	if ( preg_match( '/background(?:-color)?\s*:\s*([^;!]+)/', $style, $m2 ) ) {
		$bg = mmacc_parse_color( $m2[1] );
	}
	if ( null === $fg || null === $bg ) {
		return null;
	}
	$l1 = mmacc_luminance( $fg );
	$l2 = mmacc_luminance( $bg );
	return round( ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 ), 2 );
}

/** Parse #rgb, #rrggbb, rgb() and a few colour names into [r,g,b], or null. */
function mmacc_parse_color( $value ) {
	$value = trim( $value );
	$names = array(
		'white' => array( 255, 255, 255 ),
		'black' => array( 0, 0, 0 ),
		'red'   => array( 255, 0, 0 ),
		'gray'  => array( 128, 128, 128 ),
		'grey'  => array( 128, 128, 128 ),
		'yellow' => array( 255, 255, 0 ),
		'blue'  => array( 0, 0, 255 ),
		'green' => array( 0, 128, 0 ),
	);
	if ( isset( $names[ $value ] ) ) {
		return $names[ $value ];
	}
	if ( preg_match( '/^#([0-9a-f]{3})$/', $value, $m ) ) {
		return array( hexdec( str_repeat( $m[1][0], 2 ) ), hexdec( str_repeat( $m[1][1], 2 ) ), hexdec( str_repeat( $m[1][2], 2 ) ) );
	}
	if ( preg_match( '/^#([0-9a-f]{6})(?:[0-9a-f]{2})?$/', $value, $m ) ) {
		return array( hexdec( substr( $m[1], 0, 2 ) ), hexdec( substr( $m[1], 2, 2 ) ), hexdec( substr( $m[1], 4, 2 ) ) );
	}
	if ( preg_match( '/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+)\s*)?\)$/', $value, $m ) ) {
		if ( isset( $m[4] ) && '' !== $m[4] && (float) $m[4] < 1 ) {
			return null; // Transparent colours depend on what is behind them.
		}
		return array( min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
	}
	return null;
}

/** Relative luminance as defined by WCAG. */
function mmacc_luminance( array $rgb ) {
	$c = array();
	foreach ( $rgb as $v ) {
		$v   = $v / 255;
		$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}

/** Large text (24px, or 18.66px bold) needs only 3:1 contrast. Headings count as large. */
function mmacc_is_large_text( DOMElement $el ) {
	if ( preg_match( '/^h[1-3]$/', $el->nodeName ) ) {
		return true;
	}
	$style = strtolower( $el->getAttribute( 'style' ) );
	if ( preg_match( '/font-size\s*:\s*([\d.]+)(px|rem|em|pt)/', $style, $m ) ) {
		$px   = (float) $m[1] * ( 'px' === $m[2] ? 1 : ( 'pt' === $m[2] ? 1.333 : 16 ) );
		$bold = (bool) preg_match( '/font-weight\s*:\s*(bold|[6-9]00)/', $style );
		return $px >= 24 || ( $bold && $px >= 18.66 );
	}
	return false;
}
