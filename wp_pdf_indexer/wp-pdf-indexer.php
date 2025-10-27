<?php
/*
Plugin Name: WP PDF Indexer
Description: Extrae texto de PDFs y lo agrega al buscador de WordPress.
Version: 1.0
Author: Tu Nombre
*/

use Smalot\PdfParser\Parser;

add_action('add_attachment', 'extraer_texto_pdf_al_subir');
function extraer_texto_pdf_al_subir($post_id) {
    $file = get_attached_file($post_id);
    $filetype = wp_check_filetype($file);

    if ($filetype['ext'] === 'pdf') {
        // Incluye la librería del parser
        require_once __DIR__ . '/vendor/autoload.php';

        $parser = new Parser();
        try {
            $pdf = $parser->parseFile($file);
            $text = $pdf->getText();
            update_post_meta($post_id, 'pdf_content', sanitize_text_field($text));
        } catch (Exception $e) {
            error_log('Error al extraer texto del PDF: ' . $e->getMessage());
        }
    }
}

// Agregar el contenido de PDF al buscador
add_filter('posts_join', function($join) {
    global $wpdb;
    if (is_search()) {
        $join .= " LEFT JOIN $wpdb->postmeta AS pdfmeta ON ($wpdb->posts.ID = pdfmeta.post_id AND pdfmeta.meta_key = 'pdf_content')";
    }
    return $join;
});

add_filter('posts_where', function($where) {
    global $wpdb;
    if (is_search()) {
        $like = '%' . $wpdb->esc_like(get_query_var('s')) . '%';
        $where .= $wpdb->prepare(" OR pdfmeta.meta_value LIKE %s ", $like);
    }
    return $where;
});
