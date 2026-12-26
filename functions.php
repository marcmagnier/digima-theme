<?php
/**
 * Digima — fonctions du thème.
 *
 * Les couleurs, la typographie et les espacements sont définis dans theme.json.
 * Ce fichier ne fait que le strict nécessaire.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Réalisations = articles de la catégorie « Réalisations » (boucles, exclusion des listes d'actus).
require_once __DIR__ . '/inc/realisations.php';

/**
 * Réglages du thème : feuille de style dans l'éditeur.
 */
add_action( 'after_setup_theme', function () {
	add_editor_style( 'style.css' );

	// Menus WordPress classiques (Apparence > Menus) : l'emplacement « Menu principal »
	// alimente la navigation de l'en-tête (voir le filtre ci-dessous).
	register_nav_menus(
		array(
			'principal' => __( 'Menu principal (en-tête)', 'digima' ),
		)
	);
} );

/**
 * La navigation de l'en-tête (bloc Navigation sans menu choisi) affiche le menu
 * attribué à l'emplacement « Menu principal » dans Apparence > Menus.
 * Sans menu attribué, le comportement par défaut de WordPress s'applique.
 */
add_filter( 'block_core_navigation_render_fallback', function ( $blocs ) {
	$emplacements = get_nav_menu_locations();
	if ( empty( $emplacements['principal'] ) || ! class_exists( 'WP_Classic_To_Block_Menu_Converter' ) ) {
		return $blocs;
	}
	$menu = wp_get_nav_menu_object( $emplacements['principal'] );
	if ( ! $menu ) {
		return $blocs;
	}
	$balisage = WP_Classic_To_Block_Menu_Converter::convert( $menu );
	if ( is_wp_error( $balisage ) || empty( $balisage ) ) {
		return $blocs;
	}
	return array_values(
		array_filter(
			parse_blocks( $balisage ),
			function ( $bloc ) {
				return ! empty( $bloc['blockName'] );
			}
		)
	);
} );

/**
 * Feuille de style complémentaire sur le site.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'digima', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );

	// Lueur qui suit le pointeur sur les couvertures « Verre » (chargé seulement si besoin, voir plus bas).
	wp_register_script(
		'digima-verre',
		get_theme_file_uri( 'assets/js/verre.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Ombre de l’en-tête collant et pastille « Retour en haut » (toutes les pages).
	wp_enqueue_script(
		'digima-defilement',
		get_theme_file_uri( 'assets/js/defilement.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Logos cliquables des groupes « Références » (chargé seulement si besoin, voir plus bas).
	wp_register_script(
		'digima-references',
		get_theme_file_uri( 'assets/js/references.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
} );

/**
 * Charge le script des groupes « Références » uniquement sur les pages qui en affichent un.
 */
add_filter( 'render_block_core/group', function ( $html, $block ) {
	if ( str_contains( $block['attrs']['className'] ?? '', 'is-style-references' ) ) {
		wp_enqueue_script( 'digima-references' );
	}
	return $html;
}, 10, 2 );

/**
 * Charge le script de la couverture « Verre » uniquement sur les pages qui en affichent une.
 */
add_filter( 'render_block_core/cover', function ( $html, $block ) {
	$classes = $block['attrs']['className'] ?? '';
	if ( str_contains( $classes, 'is-style-verre' ) ) {
		wp_enqueue_script( 'digima-verre' );
	}
	return $html;
}, 10, 2 );

/**
 * Catégorie de patterns « Digima » : les patterns du dossier patterns/
 * (en-tête « Categories: digima ») y sont rangés dans l'éditeur.
 */
add_action( 'init', function () {
	register_block_pattern_category(
		'digima',
		array(
			'label'       => __( 'Digima', 'digima' ),
			'description' => __( 'Sections prêtes à l’emploi aux couleurs de Digima.', 'digima' ),
		)
	);

	// Couverture « Verre » (hero) et paragraphe « Étiquette ». Les styles sont dans style.css.
	register_block_style(
		'core/cover',
		array(
			'name'  => 'verre',
			'label' => __( 'Verre', 'digima' ),
		)
	);
	register_block_style(
		'core/paragraph',
		array(
			'name'  => 'etiquette',
			'label' => __( 'Étiquette', 'digima' ),
		)
	);

	// Icône dans une pastille ronde (cartes d'activité) et groupe sous filet à trait vert (arguments).
	register_block_style(
		'core/image',
		array(
			'name'  => 'pastille',
			'label' => __( 'Pastille', 'digima' ),
		)
	);
	register_block_style(
		'core/group',
		array(
			'name'  => 'filet-vert',
			'label' => __( 'Filet à trait vert', 'digima' ),
		)
	);

	// Liste à coches vertes (points forts d'une offre) et citation « Témoignage ».
	register_block_style(
		'core/list',
		array(
			'name'  => 'coches',
			'label' => __( 'Coches', 'digima' ),
		)
	);
	register_block_style(
		'core/quote',
		array(
			'name'  => 'temoignage',
			'label' => __( 'Témoignage', 'digima' ),
		)
	);

	// Références clients : logos cliquables qui affichent le nom et une explication. Script : assets/js/references.js.
	register_block_style(
		'core/group',
		array(
			'name'  => 'references',
			'label' => __( 'Références (logos cliquables)', 'digima' ),
		)
	);

	// Liste sans puces (pied de page, listes de liens). Le style est dans style.css.
	register_block_style(
		'core/list',
		array(
			'name'  => 'sans-puces',
			'label' => __( 'Sans puces', 'digima' ),
		)
	);

	// Catégories en pastilles (page Blog, pages de catégorie). Filtrage des réalisations : inc/realisations.php.
	register_block_style(
		'core/categories',
		array(
			'name'  => 'pastilles',
			'label' => __( 'Pastilles', 'digima' ),
		)
	);
} );

/**
 * Favicon de repli (symbole « d ») tant qu'aucune icône de site
 * n'est définie dans Réglages > Général.
 */
add_action( 'wp_head', function () {
	if ( has_site_icon() ) {
		return;
	}
	printf(
		'<link rel="icon" href="%s" type="image/svg+xml" />' . "\n",
		esc_url( get_theme_file_uri( 'assets/images/logo/digima-symbole.svg' ) )
	);
} );

/**
 * Image de partage par défaut sur les réseaux sociaux (Yoast SEO).
 * Sans elle, Yoast reprend la première image du contenu, souvent un pictogramme SVG
 * que Facebook et LinkedIn n'affichent pas. Les contenus qui ont une image à la une gardent la leur.
 */
add_filter( 'wpseo_add_opengraph_images', function ( $images ) {
	if ( ( is_singular() && has_post_thumbnail() ) || ! is_object( $images ) || ! method_exists( $images, 'add_image' ) ) {
		return $images;
	}
	$images->add_image(
		array(
			'url'    => get_theme_file_uri( 'assets/images/partage/digima-partage.png' ),
			'width'  => 1200,
			'height' => 630,
			'type'   => 'image/png',
		)
	);
	return $images;
} );

/**
 * Désactive sizes="auto" sur les images en chargement différé.
 * Avec cet attribut, Chrome redemande en boucle une image introuvable (404) en alternant entre
 * deux tailles : des dizaines de requêtes par seconde, jusqu'au blocage par l'hébergeur (12/2026).
 */
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

/**
 * Pages qui commencent par un hero ou un en-tête de page (patterns digima/hero, digima/en-tete-page) :
 * modèle « Page pleine largeur » automatiquement, sans titre en double.
 * Un modèle choisi à la main dans l'éditeur reste prioritaire.
 */
add_filter( 'page_template_hierarchy', function ( $templates ) {
	$page = get_queried_object();
	if ( $page instanceof WP_Post && ! get_page_template_slug( $page ) && str_contains( $page->post_content, 'digima-hero' ) ) {
		array_unshift( $templates, 'page-pleine-largeur.php' );
	}
	return $templates;
} );
