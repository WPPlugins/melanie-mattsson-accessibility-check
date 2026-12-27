<?php
/**
 * Accessibility statement: settings, texts in five languages and the [mmacc_statement] shortcode.
 *
 * The statement texts are written in the language the site owner chooses for the statement,
 * not in the admin language, so they are kept here as data and not run through translation.
 *
 * @package Melanie_Mattsson_Accessibility_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Languages a statement can be written in. */
function mmacc_statement_languages() {
	return array(
		'en' => 'English',
		'sv' => 'Svenska',
		'nb' => 'Norsk bokmål',
		'da' => 'Dansk',
		'fi' => 'Suomi',
	);
}

/** Default statement settings. */
function mmacc_statement_defaults() {
	$locale = substr( get_locale(), 0, 2 );
	$map    = array(
		'sv' => 'sv',
		'nb' => 'nb',
		'nn' => 'nb',
		'no' => 'nb',
		'da' => 'da',
		'fi' => 'fi',
	);
	return array(
		'lang'      => isset( $map[ $locale ] ) ? $map[ $locale ] : 'en',
		'sector'    => 'business',
		'org'       => get_bloginfo( 'name' ),
		'site_name' => wp_parse_url( home_url(), PHP_URL_HOST ),
		'status'    => 'partial',
		'law'       => '',
		'issues'    => '',
		'method'    => 'self',
		'assessor'  => '',
		'assessed'  => gmdate( 'Y-m-d' ),
		'email'     => get_option( 'admin_email' ),
		'phone'     => '',
		'days'      => 5,
		'body_name' => '',
		'body_url'  => '',
		'extra'     => '',
		'updated'   => '',
		'page_id'   => 0,
	);
}

/** Saved statement settings merged with defaults. */
function mmacc_statement_settings() {
	return wp_parse_args( (array) get_option( 'mmacc_statement', array() ), mmacc_statement_defaults() );
}

/** Clean statement settings from the form. */
function mmacc_sanitize_statement( $in ) {
	$in  = is_array( $in ) ? $in : array();
	$old = mmacc_statement_settings();
	$out = $old;
	$out['lang']      = isset( $in['lang'] ) && array_key_exists( $in['lang'], mmacc_statement_languages() ) ? $in['lang'] : 'en';
	$out['sector']    = isset( $in['sector'] ) && 'public' === $in['sector'] ? 'public' : 'business';
	$out['status']    = isset( $in['status'] ) && in_array( $in['status'], array( 'full', 'partial', 'none' ), true ) ? $in['status'] : 'partial';
	$out['method']    = isset( $in['method'] ) && 'external' === $in['method'] ? 'external' : 'self';
	foreach ( array( 'org', 'site_name', 'assessor', 'phone', 'body_name' ) as $key ) {
		$out[ $key ] = isset( $in[ $key ] ) ? sanitize_text_field( wp_unslash( $in[ $key ] ) ) : '';
	}
	foreach ( array( 'law', 'issues', 'extra' ) as $key ) {
		$out[ $key ] = isset( $in[ $key ] ) ? sanitize_textarea_field( wp_unslash( $in[ $key ] ) ) : '';
	}
	$out['email']    = isset( $in['email'] ) ? sanitize_email( wp_unslash( $in['email'] ) ) : '';
	$out['body_url'] = isset( $in['body_url'] ) ? esc_url_raw( wp_unslash( $in['body_url'] ) ) : '';
	$out['days']     = isset( $in['days'] ) ? max( 1, min( 90, absint( $in['days'] ) ) ) : 5;
	$date            = isset( $in['assessed'] ) ? sanitize_text_field( wp_unslash( $in['assessed'] ) ) : '';
	$out['assessed'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : gmdate( 'Y-m-d' );
	$out['updated']  = gmdate( 'Y-m-d' );
	$out['page_id']  = isset( $in['page_id'] ) ? absint( $in['page_id'] ) : (int) $old['page_id'];
	return $out;
}

/**
 * The fixed texts of a statement in one language.
 *
 * @param string $lang Language code.
 * @return array<string,string>
 */
function mmacc_statement_texts( $lang ) {
	$t = array(
		'en' => array(
			'title'        => 'Accessibility statement',
			'intro'        => '%1$s wants as many people as possible to be able to use %2$s. This statement describes how the website meets the accessibility requirements, which known problems there are, and how you can report problems to us so that we can fix them.',
			'law_public'   => 'The website is covered by the EU Web Accessibility Directive (Directive (EU) 2016/2102), as implemented in national law.',
			'law_business' => 'We work to meet the requirements of the European Accessibility Act (Directive (EU) 2019/882), as implemented in national law.',
			'h_status'     => 'How accessible is the website?',
			'full'         => 'We consider that the website fully meets the Web Content Accessibility Guidelines (WCAG) 2.1 level AA.',
			'partial'      => 'We consider that the website partly meets the Web Content Accessibility Guidelines (WCAG) 2.1 level AA, because of the problems described below.',
			'none'         => 'We are aware that the website does not yet meet the Web Content Accessibility Guidelines (WCAG) 2.1 level AA. The known problems are described below.',
			'h_issues'     => 'Content that is not accessible',
			'no_issues'    => 'We do not know of any accessibility problems at the moment. If you find one, please tell us.',
			'h_feedback'   => 'Report a problem or ask for content in another format',
			'feedback'     => 'If you need content from the website in another format, or if you find a problem that is not described here, please contact us:',
			'email'        => 'Email',
			'phone'        => 'Phone',
			'response'     => 'We aim to reply within %d working days.',
			'h_enf'        => 'Supervision',
			'enf_public'   => '%1$s supervises the law. If you are not satisfied with how we handle your comments, you can contact %1$s.',
			'enf_business' => 'The supervisory authority is %s. You can contact them if you are not satisfied with how we handle your comments.',
			'h_method'     => 'How we tested the website',
			'self'         => 'We have assessed the website ourselves, using automated checks and manual review.',
			'external'     => 'The website has been assessed by %s.',
			'dates'        => 'The assessment was made on %1$s. This statement was last updated on %2$s.',
		),
		'sv' => array(
			'title'        => 'Tillgänglighetsredogörelse',
			'intro'        => '%1$s vill att så många som möjligt ska kunna använda %2$s. Den här redogörelsen beskriver hur webbplatsen uppfyller kraven på tillgänglighet, vilka kända brister som finns och hur du kan rapportera problem till oss så att vi kan åtgärda dem.',
			'law_public'   => 'Webbplatsen omfattas av lagen (2018:1937) om tillgänglighet till digital offentlig service.',
			'law_business' => 'Vi arbetar för att uppfylla kraven i lagen (2023:254) om vissa produkters och tjänsters tillgänglighet.',
			'h_status'     => 'Hur tillgänglig är webbplatsen?',
			'full'         => 'Vi bedömer att webbplatsen helt uppfyller riktlinjerna för tillgängligt webbinnehåll (WCAG) 2.1 nivå AA.',
			'partial'      => 'Vi bedömer att webbplatsen delvis uppfyller riktlinjerna för tillgängligt webbinnehåll (WCAG) 2.1 nivå AA, på grund av de brister som beskrivs nedan.',
			'none'         => 'Vi vet att webbplatsen ännu inte uppfyller riktlinjerna för tillgängligt webbinnehåll (WCAG) 2.1 nivå AA. De kända bristerna beskrivs nedan.',
			'h_issues'     => 'Innehåll som inte är tillgängligt',
			'no_issues'    => 'Vi känner inte till några tillgänglighetsbrister just nu. Om du hittar något får du gärna berätta det för oss.',
			'h_feedback'   => 'Rapportera brister eller be om innehåll i annat format',
			'feedback'     => 'Om du behöver innehåll från webbplatsen i ett annat format, eller om du upptäcker brister som inte beskrivs här, kontakta oss:',
			'email'        => 'E-post',
			'phone'        => 'Telefon',
			'response'     => 'Vi försöker svara inom %d arbetsdagar.',
			'h_enf'        => 'Tillsyn',
			'enf_public'   => '%1$s har tillsyn över lagen. Om du inte är nöjd med hur vi hanterar dina synpunkter kan du kontakta %1$s.',
			'enf_business' => 'Tillsynsmyndighet är %s. Du kan kontakta dem om du inte är nöjd med hur vi hanterar dina synpunkter.',
			'h_method'     => 'Hur vi har testat webbplatsen',
			'self'         => 'Vi har själva granskat webbplatsen med automatiska kontroller och manuell genomgång.',
			'external'     => 'Webbplatsen har granskats av %s.',
			'dates'        => 'Granskningen gjordes %1$s. Redogörelsen uppdaterades senast %2$s.',
		),
		'nb' => array(
			'title'        => 'Tilgjengelighetserklæring',
			'intro'        => '%1$s ønsker at så mange som mulig skal kunne bruke %2$s. Denne erklæringen beskriver hvordan nettstedet oppfyller kravene til tilgjengelighet, hvilke kjente mangler som finnes, og hvordan du kan melde fra om problemer slik at vi kan rette dem.',
			'law_public'   => 'Nettstedet er omfattet av forskrift om universell utforming av informasjons- og kommunikasjonsteknologiske (IKT)-løsninger.',
			'law_business' => 'Vi arbeider for å oppfylle kravene i EUs tilgjengelighetsdirektiv (European Accessibility Act, direktiv (EU) 2019/882).',
			'h_status'     => 'Hvor tilgjengelig er nettstedet?',
			'full'         => 'Vi vurderer at nettstedet oppfyller retningslinjene for tilgjengelig webinnhold (WCAG) 2.1 nivå AA fullt ut.',
			'partial'      => 'Vi vurderer at nettstedet delvis oppfyller retningslinjene for tilgjengelig webinnhold (WCAG) 2.1 nivå AA, på grunn av manglene som er beskrevet nedenfor.',
			'none'         => 'Vi vet at nettstedet ennå ikke oppfyller retningslinjene for tilgjengelig webinnhold (WCAG) 2.1 nivå AA. De kjente manglene er beskrevet nedenfor.',
			'h_issues'     => 'Innhold som ikke er tilgjengelig',
			'no_issues'    => 'Vi kjenner ikke til noen mangler akkurat nå. Hvis du finner noe, vil vi gjerne høre fra deg.',
			'h_feedback'   => 'Meld fra om mangler eller be om innhold i et annet format',
			'feedback'     => 'Hvis du trenger innhold fra nettstedet i et annet format, eller finner mangler som ikke er beskrevet her, kan du kontakte oss:',
			'email'        => 'E-post',
			'phone'        => 'Telefon',
			'response'     => 'Vi prøver å svare innen %d virkedager.',
			'h_enf'        => 'Tilsyn',
			'enf_public'   => '%1$s fører tilsyn med regelverket. Hvis du ikke er fornøyd med hvordan vi behandler henvendelsen din, kan du kontakte %1$s.',
			'enf_business' => 'Tilsynsmyndigheten er %s. Du kan kontakte dem hvis du ikke er fornøyd med hvordan vi behandler henvendelsen din.',
			'h_method'     => 'Slik har vi testet nettstedet',
			'self'         => 'Vi har selv vurdert nettstedet med automatiske kontroller og manuell gjennomgang.',
			'external'     => 'Nettstedet er vurdert av %s.',
			'dates'        => 'Vurderingen ble gjort %1$s. Erklæringen ble sist oppdatert %2$s.',
		),
		'da' => array(
			'title'        => 'Tilgængelighedserklæring',
			'intro'        => '%1$s ønsker, at så mange som muligt kan bruge %2$s. Denne erklæring beskriver, hvordan hjemmesiden lever op til kravene om tilgængelighed, hvilke kendte fejl der findes, og hvordan du kan give os besked om problemer, så vi kan rette dem.',
			'law_public'   => 'Hjemmesiden er omfattet af lov om tilgængelighed af offentlige organers websteder og mobilapplikationer.',
			'law_business' => 'Vi arbejder for at leve op til kravene i EU\'s tilgængelighedsdirektiv (European Accessibility Act, direktiv (EU) 2019/882).',
			'h_status'     => 'Hvor tilgængelig er hjemmesiden?',
			'full'         => 'Vi vurderer, at hjemmesiden fuldt ud lever op til retningslinjerne for tilgængeligt webindhold (WCAG) 2.1 niveau AA.',
			'partial'      => 'Vi vurderer, at hjemmesiden delvist lever op til retningslinjerne for tilgængeligt webindhold (WCAG) 2.1 niveau AA på grund af de fejl, der er beskrevet nedenfor.',
			'none'         => 'Vi ved, at hjemmesiden endnu ikke lever op til retningslinjerne for tilgængeligt webindhold (WCAG) 2.1 niveau AA. De kendte fejl er beskrevet nedenfor.',
			'h_issues'     => 'Indhold, der ikke er tilgængeligt',
			'no_issues'    => 'Vi kender ikke til nogen fejl lige nu. Hvis du finder noget, hører vi gerne fra dig.',
			'h_feedback'   => 'Giv besked om fejl eller bed om indhold i et andet format',
			'feedback'     => 'Hvis du har brug for indhold fra hjemmesiden i et andet format, eller hvis du finder fejl, som ikke er beskrevet her, kan du kontakte os:',
			'email'        => 'E-mail',
			'phone'        => 'Telefon',
			'response'     => 'Vi bestræber os på at svare inden for %d arbejdsdage.',
			'h_enf'        => 'Tilsyn',
			'enf_public'   => '%1$s fører tilsyn med loven. Hvis du ikke er tilfreds med, hvordan vi behandler din henvendelse, kan du kontakte %1$s.',
			'enf_business' => 'Tilsynsmyndigheden er %s. Du kan kontakte dem, hvis du ikke er tilfreds med, hvordan vi behandler din henvendelse.',
			'h_method'     => 'Sådan har vi testet hjemmesiden',
			'self'         => 'Vi har selv vurderet hjemmesiden med automatiske kontroller og manuel gennemgang.',
			'external'     => 'Hjemmesiden er vurderet af %s.',
			'dates'        => 'Vurderingen blev foretaget %1$s. Erklæringen blev senest opdateret %2$s.',
		),
		'fi' => array(
			'title'        => 'Saavutettavuusseloste',
			'intro'        => '%1$s haluaa, että mahdollisimman moni voi käyttää sivustoa %2$s. Tässä selosteessa kerrotaan, miten sivusto täyttää saavutettavuusvaatimukset, mitä tunnettuja puutteita siinä on ja miten voit ilmoittaa meille ongelmista, jotta voimme korjata ne.',
			'law_public'   => 'Sivustoa koskee laki digitaalisten palvelujen tarjoamisesta (306/2019).',
			'law_business' => 'Pyrimme täyttämään EU:n esteettömyysdirektiivin (European Accessibility Act, direktiivi (EU) 2019/882) vaatimukset.',
			'h_status'     => 'Kuinka saavutettava sivusto on?',
			'full'         => 'Arvioimme, että sivusto täyttää verkkosisällön saavutettavuusohjeiden (WCAG) 2.1 AA-tason vaatimukset kokonaan.',
			'partial'      => 'Arvioimme, että sivusto täyttää verkkosisällön saavutettavuusohjeiden (WCAG) 2.1 AA-tason vaatimukset osittain alla kuvattujen puutteiden vuoksi.',
			'none'         => 'Tiedämme, että sivusto ei vielä täytä verkkosisällön saavutettavuusohjeiden (WCAG) 2.1 AA-tason vaatimuksia. Tunnetut puutteet on kuvattu alla.',
			'h_issues'     => 'Sisältö, joka ei ole saavutettavaa',
			'no_issues'    => 'Emme tällä hetkellä tiedä saavutettavuuspuutteista. Jos löydät jonkin, kerro siitä meille.',
			'h_feedback'   => 'Ilmoita puutteesta tai pyydä sisältöä toisessa muodossa',
			'feedback'     => 'Jos tarvitset sivuston sisältöä toisessa muodossa tai huomaat puutteen, jota ei ole kuvattu tässä, ota meihin yhteyttä:',
			'email'        => 'Sähköposti',
			'phone'        => 'Puhelin',
			'response'     => 'Pyrimme vastaamaan %d arkipäivän kuluessa.',
			'h_enf'        => 'Valvonta',
			'enf_public'   => 'Lain noudattamista valvoo %1$s. Jos et ole tyytyväinen siihen, miten käsittelemme palautteesi, voit ottaa yhteyttä valvontaviranomaiseen (%1$s).',
			'enf_business' => 'Valvontaviranomainen on %s. Voit ottaa siihen yhteyttä, jos et ole tyytyväinen siihen, miten käsittelemme palautteesi.',
			'h_method'     => 'Miten sivusto on arvioitu',
			'self'         => 'Olemme arvioineet sivuston itse automaattisten tarkistusten ja manuaalisen läpikäynnin avulla.',
			'external'     => 'Sivuston on arvioinut %s.',
			'dates'        => 'Arviointi tehtiin %1$s. Selostetta päivitettiin viimeksi %2$s.',
		),
	);
	return isset( $t[ $lang ] ) ? $t[ $lang ] : $t['en'];
}

/** Which statement sentence each check code belongs to. */
function mmacc_issue_groups() {
	return array(
		'img_no_alt'        => 'images',
		'img_alt_filename'  => 'images',
		'link_empty'        => 'links',
		'link_vague'        => 'links',
		'link_new_window'   => 'links',
		'link_document'     => 'documents',
		'heading_skip'      => 'headings',
		'heading_h1'        => 'headings',
		'heading_empty'     => 'headings',
		'table_no_header'   => 'tables',
		'iframe_no_title'   => 'frames',
		'media_autoplay'    => 'media',
		'video_no_captions' => 'media',
		'field_no_label'    => 'forms',
		'button_empty'      => 'forms',
		'contrast_low'      => 'contrast',
		'moving_text'       => 'moving',
		'tabindex_positive' => 'keyboard',
		'no_skip_link'      => 'keyboard',
		'page_no_lang'      => 'structure',
		'page_no_title'     => 'structure',
		'zoom_blocked'      => 'structure',
		'no_main'           => 'structure',
		'duplicate_id'      => 'structure',
	);
}

/** Plain sentences for each group of problems, for the "known problems" list in the statement. */
function mmacc_issue_sentences( $lang ) {
	$s = array(
		'en' => array(
			'images'    => 'Some images lack a text alternative, or the text alternative does not describe the image.',
			'links'     => 'Some links have no text or unclear text, such as "read more", and some open a new window without warning.',
			'documents' => 'Some documents, such as PDF files, may not be fully accessible.',
			'headings'  => 'On some pages the headings are not in a logical order, which makes the structure harder to follow.',
			'tables'    => 'Some tables lack header cells.',
			'frames'    => 'Some embedded content, such as videos or maps, lacks a descriptive title.',
			'media'     => 'Some videos lack captions, or media starts playing automatically.',
			'forms'     => 'Some form fields or buttons lack a label that describes them.',
			'contrast'  => 'Some text has too low contrast against its background.',
			'moving'    => 'Some text moves or blinks.',
			'keyboard'  => 'Moving through the website with a keyboard can be harder than it should be, for example because there is no "skip to content" link.',
			'structure' => 'Some pages have technical problems in their structure, for example missing page language or blocked zooming.',
		),
		'sv' => array(
			'images'    => 'Vissa bilder saknar textalternativ, eller så beskriver textalternativet inte bilden.',
			'links'     => 'Vissa länkar saknar text eller har otydlig text, till exempel ”läs mer”, och vissa öppnas i ett nytt fönster utan förvarning.',
			'documents' => 'Vissa dokument, till exempel PDF-filer, är kanske inte helt tillgängliga.',
			'headings'  => 'På vissa sidor kommer rubrikerna inte i logisk ordning, vilket gör strukturen svårare att följa.',
			'tables'    => 'Vissa tabeller saknar rubrikceller.',
			'frames'    => 'Visst inbäddat innehåll, till exempel videor eller kartor, saknar en beskrivande titel.',
			'media'     => 'Vissa videor saknar undertexter, eller så startar ljud eller video automatiskt.',
			'forms'     => 'Vissa formulärfält eller knappar saknar en etikett som beskriver dem.',
			'contrast'  => 'Viss text har för låg kontrast mot bakgrunden.',
			'moving'    => 'Viss text rör sig eller blinkar.',
			'keyboard'  => 'Det kan vara svårare än det borde att navigera på webbplatsen med tangentbord, till exempel för att det saknas en länk för att hoppa direkt till innehållet.',
			'structure' => 'Vissa sidor har tekniska brister i sin struktur, till exempel saknat sidspråk eller blockerad zoomning.',
		),
		'nb' => array(
			'images'    => 'Noen bilder mangler tekstalternativ, eller tekstalternativet beskriver ikke bildet.',
			'links'     => 'Noen lenker mangler tekst eller har uklar tekst, for eksempel «les mer», og noen åpnes i et nytt vindu uten varsel.',
			'documents' => 'Noen dokumenter, for eksempel PDF-filer, er kanskje ikke fullt ut tilgjengelige.',
			'headings'  => 'På noen sider kommer overskriftene ikke i logisk rekkefølge, noe som gjør strukturen vanskeligere å følge.',
			'tables'    => 'Noen tabeller mangler overskriftsceller.',
			'frames'    => 'Noe innebygd innhold, for eksempel videoer eller kart, mangler en beskrivende tittel.',
			'media'     => 'Noen videoer mangler teksting, eller lyd eller video starter automatisk.',
			'forms'     => 'Noen skjemafelt eller knapper mangler en ledetekst som beskriver dem.',
			'contrast'  => 'Noe tekst har for lav kontrast mot bakgrunnen.',
			'moving'    => 'Noe tekst beveger seg eller blinker.',
			'keyboard'  => 'Det kan være vanskeligere enn det burde å navigere på nettstedet med tastatur, for eksempel fordi det mangler en lenke for å hoppe direkte til innholdet.',
			'structure' => 'Noen sider har tekniske mangler i strukturen, for eksempel manglende sidespråk eller blokkert zooming.',
		),
		'da' => array(
			'images'    => 'Nogle billeder mangler et tekstalternativ, eller tekstalternativet beskriver ikke billedet.',
			'links'     => 'Nogle links mangler tekst eller har uklar tekst, for eksempel »læs mere«, og nogle åbner i et nyt vindue uden varsel.',
			'documents' => 'Nogle dokumenter, for eksempel PDF-filer, er muligvis ikke fuldt tilgængelige.',
			'headings'  => 'På nogle sider kommer overskrifterne ikke i en logisk rækkefølge, hvilket gør strukturen sværere at følge.',
			'tables'    => 'Nogle tabeller mangler overskriftsceller.',
			'frames'    => 'Noget indlejret indhold, for eksempel videoer eller kort, mangler en beskrivende titel.',
			'media'     => 'Nogle videoer mangler undertekster, eller lyd eller video starter automatisk.',
			'forms'     => 'Nogle formularfelter eller knapper mangler en etiket, der beskriver dem.',
			'contrast'  => 'Noget tekst har for lav kontrast i forhold til baggrunden.',
			'moving'    => 'Noget tekst bevæger sig eller blinker.',
			'keyboard'  => 'Det kan være sværere, end det burde være, at navigere på hjemmesiden med tastatur, for eksempel fordi der mangler et link til at springe direkte til indholdet.',
			'structure' => 'Nogle sider har tekniske fejl i deres struktur, for eksempel manglende sidesprog eller blokeret zoom.',
		),
		'fi' => array(
			'images'    => 'Joistakin kuvista puuttuu tekstivastine, tai tekstivastine ei kerro, mitä kuvassa on.',
			'links'     => 'Joistakin linkeistä puuttuu teksti tai teksti on epäselvä, kuten ”lue lisää”, ja osa linkeistä avautuu uuteen ikkunaan ilman ilmoitusta.',
			'documents' => 'Jotkin asiakirjat, kuten PDF-tiedostot, eivät välttämättä ole täysin saavutettavia.',
			'headings'  => 'Joillakin sivuilla otsikot eivät ole loogisessa järjestyksessä, mikä vaikeuttaa rakenteen hahmottamista.',
			'tables'    => 'Joistakin taulukoista puuttuvat otsikkosolut.',
			'frames'    => 'Osasta upotetusta sisällöstä, kuten videoista tai kartoista, puuttuu kuvaava otsikko.',
			'media'     => 'Joistakin videoista puuttuu tekstitys, tai ääni tai video alkaa toistua automaattisesti.',
			'forms'     => 'Joistakin lomakekentistä tai painikkeista puuttuu niitä kuvaava nimi.',
			'contrast'  => 'Osassa tekstiä kontrasti taustaan nähden on liian heikko.',
			'moving'    => 'Osa tekstistä liikkuu tai vilkkuu.',
			'keyboard'  => 'Sivustolla liikkuminen näppäimistöllä voi olla tarpeettoman hankalaa, esimerkiksi koska sivulta puuttuu linkki suoraan sisältöön.',
			'structure' => 'Joillakin sivuilla on teknisiä puutteita rakenteessa, esimerkiksi sivun kieli puuttuu tai zoomaus on estetty.',
		),
	);
	return isset( $s[ $lang ] ) ? $s[ $lang ] : $s['en'];
}

/**
 * Known-problem sentences for the codes found by the latest scan.
 *
 * @param string $lang  Language code.
 * @param array  $codes Code => count, as in mmacc_summary().
 * @return string[]
 */
function mmacc_issue_lines_from_codes( $lang, array $codes ) {
	$groups    = mmacc_issue_groups();
	$sentences = mmacc_issue_sentences( $lang );
	$lines     = array();
	foreach ( array_keys( $codes ) as $code ) {
		if ( isset( $groups[ $code ], $sentences[ $groups[ $code ] ] ) ) {
			$lines[ $groups[ $code ] ] = $sentences[ $groups[ $code ] ];
		}
	}
	return array_values( $lines );
}

/** The statement as HTML. */
function mmacc_statement_html( $settings = null ) {
	$s = is_array( $settings ) ? $settings : mmacc_statement_settings();
	$t = mmacc_statement_texts( $s['lang'] );

	$issues = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $s['issues'] ) ) ) );
	/**
	 * Filters the list of known problems shown in the statement.
	 *
	 * @param string[] $issues   One problem per item.
	 * @param array    $settings Statement settings.
	 */
	$issues = (array) apply_filters( 'mmacc_statement_issues', $issues, $s );

	$law = '' !== trim( $s['law'] ) ? $s['law'] : ( 'public' === $s['sector'] ? $t['law_public'] : $t['law_business'] );
	$org = '' !== $s['org'] ? $s['org'] : get_bloginfo( 'name' );

	$out  = '<div class="mmacc-statement" lang="' . esc_attr( $s['lang'] ) . '">';
	$out .= '<p>' . esc_html( sprintf( $t['intro'], $org, $s['site_name'] ) ) . '</p>';
	$out .= '<p>' . esc_html( $law ) . '</p>';

	$out .= '<h2>' . esc_html( $t['h_status'] ) . '</h2>';
	$out .= '<p>' . esc_html( $t[ $s['status'] ] ) . '</p>';

	if ( 'full' !== $s['status'] || ! empty( $issues ) ) {
		$out .= '<h2>' . esc_html( $t['h_issues'] ) . '</h2>';
		if ( empty( $issues ) ) {
			$out .= '<p>' . esc_html( $t['no_issues'] ) . '</p>';
		} else {
			$out .= '<ul>';
			foreach ( $issues as $line ) {
				$out .= '<li>' . esc_html( $line ) . '</li>';
			}
			$out .= '</ul>';
		}
	}

	$out .= '<h2>' . esc_html( $t['h_feedback'] ) . '</h2>';
	$out .= '<p>' . esc_html( $t['feedback'] ) . '</p><ul>';
	if ( is_email( $s['email'] ) ) {
		$out .= '<li>' . esc_html( $t['email'] ) . ': <a href="mailto:' . esc_attr( antispambot( $s['email'] ) ) . '">' . esc_html( antispambot( $s['email'] ) ) . '</a></li>';
	}
	if ( '' !== $s['phone'] ) {
		$out .= '<li>' . esc_html( $t['phone'] ) . ': <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $s['phone'] ) ) . '">' . esc_html( $s['phone'] ) . '</a></li>';
	}
	$out .= '</ul><p>' . esc_html( sprintf( $t['response'], (int) $s['days'] ) ) . '</p>';

	if ( '' !== $s['body_name'] ) {
		$body = '' !== $s['body_url'] ? '<a href="' . esc_url( $s['body_url'] ) . '">' . esc_html( $s['body_name'] ) . '</a>' : esc_html( $s['body_name'] );
		$tpl  = 'public' === $s['sector'] ? $t['enf_public'] : $t['enf_business'];
		$out .= '<h2>' . esc_html( $t['h_enf'] ) . '</h2>';
		$out .= '<p>' . str_replace( array( '%1$s', '%s' ), $body, esc_html( $tpl ) ) . '</p>';
	}

	$out .= '<h2>' . esc_html( $t['h_method'] ) . '</h2>';
	$out .= '<p>' . esc_html( 'external' === $s['method'] && '' !== $s['assessor'] ? sprintf( $t['external'], $s['assessor'] ) : $t['self'] ) . '</p>';
	if ( '' !== trim( $s['extra'] ) ) {
		$out .= wpautop( esc_html( $s['extra'] ) );
	}
	$updated = '' !== $s['updated'] ? $s['updated'] : gmdate( 'Y-m-d' );
	$out    .= '<p>' . esc_html( sprintf( $t['dates'], $s['assessed'], $updated ) ) . '</p>';
	$out    .= '</div>';

	return (string) apply_filters( 'mmacc_statement_html', $out, $s );
}

add_shortcode( 'mmacc_statement', function () {
	return mmacc_statement_html();
} );

/** Create the statement page as a draft (or return the one already made). */
function mmacc_statement_create_page() {
	$s  = mmacc_statement_settings();
	$id = (int) $s['page_id'];
	if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}
	$t  = mmacc_statement_texts( $s['lang'] );
	$id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'draft',
			'post_title'     => $t['title'],
			'post_content'   => "<!-- wp:shortcode -->\n[mmacc_statement]\n<!-- /wp:shortcode -->",
			'comment_status' => 'closed',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		$s['page_id'] = (int) $id;
		update_option( 'mmacc_statement', $s );
		return (int) $id;
	}
	return 0;
}
