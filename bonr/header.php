<?php
/**
 * Header V9 : identique sur les 33 pages de la maquette.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header>
    <a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
        <img alt="B ON R — Podcasts, Presse, TV" src="<?php echo esc_url( BONR_URI . '/assets/img/nav-logo.webp' ); ?>" loading="eager" />
    </a>
    <input class="nav-toggle" type="checkbox" id="nav-toggle" aria-label="Afficher le menu" />
    <label class="nav-burger" for="nav-toggle" aria-label="Menu"><span></span><span></span><span></span></label>
    <?php bonr_nav(); ?>
    <?php bonr_cart_link(); ?>
</header>

<div class="page-layout">
<div class="central-column">
