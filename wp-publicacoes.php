<?php
/**
 * Plugin Name: WP-Publicações
 * Plugin URI: https://www.uemasul.edu.br/
 * Description: Gerenciamento, aprovação e publicação de documentos institucionais (Editais, Portarias, Resoluções, Seletivos e Concursos) da UEMASUL.
 * Author: SEATI / UEMASUL
 * Version: 2.1.6
 * Author URI: https://www.uemasul.edu.br/
 * Text Domain: wp-publicacoes
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
global $wp_publicacoes_db_version;
global $publicacoes_table_name;
global $publicacoes_table_name_arquivos;
global $publicacoes_table_name_publicados;
global $publicacoes_table_name_setor;
global $publicacoes_table_name_tipodocumento;
global $publicacoes_table_name_clientes;
global $publicacoes_table_ultimas_publicacoes;

$wp_publicacoes_db_version = '2.0';

$publicacoes_table_name               = $wpdb->prefix . 'publicacoes';
$publicacoes_table_name_arquivos      = $publicacoes_table_name . "_arquivos";
$publicacoes_table_name_publicados    = $publicacoes_table_name . "_publicados";
$publicacoes_table_name_setor         = $publicacoes_table_name . "_setor";
$publicacoes_table_name_tipodocumento = $publicacoes_table_name . "_tipo_documento";
$publicacoes_table_name_clientes      = $publicacoes_table_name . "_clientes";
$publicacoes_table_options            = $wpdb->prefix . 'options';
$publicacoes_table_ultimas_publicacoes= $publicacoes_table_name . '_ultimas_publicacoes';

// Carrega classe de consultas e modelos
require_once plugin_dir_path(__FILE__) . 'Publicacoes.php';

// Registra perfis de usuário necessários para o módulo com capacidades completas
function wp_publicacoes_register_roles() {
    $role_pub = get_role('user-pub');
    if ($role_pub) {
        if (!$role_pub->has_cap('manage_publicacoes')) $role_pub->add_cap('manage_publicacoes');
        if (!$role_pub->has_cap('upload_files')) $role_pub->add_cap('upload_files');
        if (!$role_pub->has_cap('edit_posts')) $role_pub->add_cap('edit_posts');
    } else {
        add_role('user-pub', 'PUB Secretarias', array(
            'read' => true,
            'level_0' => true,
            'manage_publicacoes' => true,
            'upload_files' => true,
            'edit_posts' => true
        ));
    }

    $role_admpub = get_role('user-admpub');
    if ($role_admpub) {
        if (!$role_admpub->has_cap('manage_publicacoes')) $role_admpub->add_cap('manage_publicacoes');
        if (!$role_admpub->has_cap('approve_publicacoes')) $role_admpub->add_cap('approve_publicacoes');
        if (!$role_admpub->has_cap('upload_files')) $role_admpub->add_cap('upload_files');
        if (!$role_admpub->has_cap('edit_posts')) $role_admpub->add_cap('edit_posts');
    } else {
        add_role('user-admpub', 'ADMPUB Secretarias', array(
            'read' => true,
            'level_0' => true,
            'manage_publicacoes' => true,
            'approve_publicacoes' => true,
            'upload_files' => true,
            'edit_posts' => true
        ));
    }

    $admin = get_role('administrator');
    if ($admin) {
        if (!$admin->has_cap('manage_publicacoes')) $admin->add_cap('manage_publicacoes');
        if (!$admin->has_cap('approve_publicacoes')) $admin->add_cap('approve_publicacoes');
        if (!$admin->has_cap('upload_files')) $admin->add_cap('upload_files');
    }
}
add_action('init', 'wp_publicacoes_register_roles');

// Consulta para buscar publicações na pesquisa geral do WordPress
function incluir_publicacoes_na_pesquisa($query) {
    if ($query instanceof WP_Query && $query->is_search() && !is_admin() && $query->is_main_query()) {
        global $wpdb, $publicacoes_table_name;
        $termo = $query->get('s');
        if (empty($termo)) {
            return;
        }

        $table = !empty($publicacoes_table_name) ? $publicacoes_table_name : $wpdb->prefix . 'publicacoes';

        $resultados_customizados = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, titulo AS post_title, resumo AS post_content
                 FROM {$table}
                 WHERE _status = 1 AND (titulo LIKE %s OR resumo LIKE %s)",
                '%' . $wpdb->esc_like($termo) . '%',
                '%' . $wpdb->esc_like($termo) . '%'
            )
        );

        if (!empty($resultados_customizados) && is_array($resultados_customizados)) {
            if (!is_array($query->posts)) {
                $query->posts = array();
            }
            foreach ($resultados_customizados as $publicacao) {
                $post = new stdClass();
                $post->ID = 'custom_' . $publicacao->id;
                $post->post_title = $publicacao->post_title;
                $post->post_content = $publicacao->post_content;
                $post->post_type = 'publicacao_custom';
                $post->post_status = 'publish';
                $post->filter = 'raw';
                $query->posts[] = $post;
                $query->post_count++;
            }
        }
    }
}
add_action('pre_get_posts', 'incluir_publicacoes_na_pesquisa');

// Instalação do banco de dados
function wp_publicacoes_install() {
    global $wpdb;
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    $charset_collate = $wpdb->get_charset_collate();

    $table_tipo_documento = $wpdb->prefix . 'publicacoes_tipo_documento';
    $table_setor          = $wpdb->prefix . 'publicacoes_setor';
    $table_publicacao     = $wpdb->prefix . 'publicacoes';
    $table_arquivos       = $wpdb->prefix . 'publicacoes_arquivos';
    $table_publicados     = $wpdb->prefix . 'publicacoes_publicados';

    $sql1 = "CREATE TABLE IF NOT EXISTS {$table_tipo_documento} (
      id INT NOT NULL AUTO_INCREMENT,
      nome VARCHAR(45) NULL,
      _fluxo TINYINT(1) NULL DEFAULT 1,
      _status TINYINT(1) NULL DEFAULT 1,
      PRIMARY KEY (id)
    ) $charset_collate;";

    $sql2 = "CREATE TABLE IF NOT EXISTS {$table_setor} (
      id INT NOT NULL AUTO_INCREMENT,
      nome VARCHAR(45) NOT NULL,
      PRIMARY KEY (id)
    ) $charset_collate;";

    $sql3 = "CREATE TABLE IF NOT EXISTS {$table_publicacao} (
      id INT NOT NULL AUTO_INCREMENT,
      tipo_publicacao VARCHAR(50) DEFAULT 'EDITAL',
      titulo VARCHAR(255) NOT NULL,
      resumo TEXT NULL,
      data_inicio DATE NULL,
      data_termino DATE NULL,
      _datahora DATETIME NOT NULL,
      usuario_id INT NOT NULL,
      tipo_documento_id INT NOT NULL,
      setor_id INT NOT NULL,
      _status TINYINT NOT NULL DEFAULT 1,
      PRIMARY KEY (id)
    ) $charset_collate;";

    $sql4 = "CREATE TABLE IF NOT EXISTS {$table_arquivos} (
      id INT NOT NULL AUTO_INCREMENT,
      descricao VARCHAR(255) NULL,
      nome_arquivo VARCHAR(255) NULL,
      nome_fisico VARCHAR(255) NULL,
      extensao VARCHAR(10) NULL,
      tamanho BIGINT NULL,
      _datahora DATETIME NULL,
      usuario_id INT NULL,
      _publicacao DATE DEFAULT '0000-00-00' NOT NULL,
      _status TINYINT(1) NOT NULL DEFAULT 1,
      publicacao_id INT NOT NULL,
      PRIMARY KEY (id)
    ) $charset_collate;";

    $sql5 = "CREATE TABLE IF NOT EXISTS {$table_publicados} (
      id INT NOT NULL AUTO_INCREMENT,
      nome_arquivo VARCHAR(255) NULL,
      rotulo_arquivo VARCHAR(255) NULL,
      nome_fisico VARCHAR(255) NULL,
      extensao VARCHAR(10) NULL,
      tamanho BIGINT NULL,
      _data_publicacao DATE NOT NULL,
      _datahora DATETIME NULL,
      usuario_id INT NULL,
      arquivos_id INT NOT NULL,
      downloads_count INT(11) NOT NULL DEFAULT 0,
      PRIMARY KEY (id)
    ) $charset_collate;";

    dbDelta($sql1);
    dbDelta($sql2);
    dbDelta($sql3);
    dbDelta($sql4);
    dbDelta($sql5);
}
register_activation_hook(__FILE__, 'wp_publicacoes_install');

// Enfileiramento de scripts e estilos no frontend
function wp_publicacoes_enqueue_frontend_scripts() {
    $upload_dir = wp_upload_dir();

    wp_enqueue_style(
        'font-awesome-5',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css',
        array(),
        '5.15.4'
    );

    wp_enqueue_script(
        'wp-publicacoes-frontend',
        plugins_url('scripts/publicacoes-frontend.js', __FILE__),
        array('jquery'),
        '2.1.5',
        true
    );

    wp_localize_script('wp-publicacoes-frontend', 'wpPublicacoesFrontend', array(
        'ajaxUrl'     => admin_url('admin-ajax.php'),
        'uploadsBase' => $upload_dir['baseurl'],
        'nonce'       => wp_create_nonce('wp_publicacoes_frontend_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'wp_publicacoes_enqueue_frontend_scripts');

// Hooks AJAX do WordPress (Nativo)
function wp_publicacoes_ajax_buscar() {
    $filtros = array(
        'termo' => isset($_POST['termo']) ? sanitize_text_field($_POST['termo']) : '',
        'tipo'  => isset($_POST['tipo']) && is_numeric($_POST['tipo']) ? intval($_POST['tipo']) : '',
        'setor' => isset($_POST['setor']) && is_numeric($_POST['setor']) ? intval($_POST['setor']) : '',
        'ano'   => isset($_POST['ano']) && is_numeric($_POST['ano']) ? intval($_POST['ano']) : '',
        'page'  => isset($_POST['page']) && is_numeric($_POST['page']) ? intval($_POST['page']) : 1,
        'limit' => isset($_POST['limit']) && is_numeric($_POST['limit']) ? intval($_POST['limit']) : 10,
    );

    $resultado = \SEATI\Publicacoes\GetData::buscarPublicacoes($filtros);
    wp_send_json(array(
        'status' => true,
        'data'   => $resultado
    ));
}
add_action('wp_ajax_publicacoes_buscar', 'wp_publicacoes_ajax_buscar');
add_action('wp_ajax_nopriv_publicacoes_buscar', 'wp_publicacoes_ajax_buscar');

function wp_publicacoes_ajax_track_download() {
    $raw_id = $_POST['arquivo_id'] ?? ($_REQUEST['arquivo_id'] ?? 0);
    if ($raw_id) {
        global $wpdb;
        $id = intval($raw_id);
        \SEATI\Publicacoes\GetData::registrarDownload($id);
        $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
        $count = 0;
        if (\SEATI\Publicacoes\GetData::hasDownloadsCol()) {
            $count = intval($wpdb->get_var($wpdb->prepare("SELECT COALESCE(downloads_count, 0) FROM {$table_publicados} WHERE id = %d OR arquivos_id = %d LIMIT 1", $id, $id)));
        }
        wp_send_json_success(array('downloads_count' => $count));
    }
    wp_send_json_error();
}
add_action('wp_ajax_publicacoes_track_download', 'wp_publicacoes_ajax_track_download');
add_action('wp_ajax_nopriv_publicacoes_track_download', 'wp_publicacoes_ajax_track_download');

function wp_publicacoes_ajax_get_downloads_counts() {
    global $wpdb;
    $counts = array();
    if (\SEATI\Publicacoes\GetData::hasDownloadsCol()) {
        $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
        $ids_raw = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
        $ids = array_values(array_filter(array_map('intval', $ids_raw)));
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));
            $rows = $wpdb->get_results($wpdb->prepare("SELECT id, COALESCE(downloads_count, 0) as downloads_count FROM {$table_publicados} WHERE id IN ({$placeholders})", $ids));
        } else {
            $rows = $wpdb->get_results("SELECT id, COALESCE(downloads_count, 0) as downloads_count FROM {$table_publicados} ORDER BY id DESC LIMIT 200");
        }
        if (!empty($rows)) {
            foreach ($rows as $r) {
                $counts[(int) $r->id] = (int) $r->downloads_count;
            }
        }
    }
    wp_send_json_success(array('counts' => $counts));
}
add_action('wp_ajax_publicacoes_get_downloads_counts', 'wp_publicacoes_ajax_get_downloads_counts');

// Delegações das ações do admin para o processador seguro
function wp_publicacoes_ajax_admin_handler() {
    require_once plugin_dir_path(__FILE__) . 'process-publicacoes.php';
    exit;
}
add_action('wp_ajax_publicacoes_new', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_new_setor', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_delete_setor', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_config', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_aprovar', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_combo', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_save', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_edit', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_upload_arquivo', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_edicao_datapublicacao', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_delete', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_delete_arquivo', 'wp_publicacoes_ajax_admin_handler');
add_action('wp_ajax_publicacoes_process', 'wp_publicacoes_ajax_admin_handler');

// Registro do Menu Administrativo
function wp_publicacoes_admin_actions() {
    $cap = (current_user_can('manage_publicacoes') || current_user_can('approve_publicacoes')) ? 'manage_publicacoes' : 'read';
    add_menu_page(
        'Publicações',
        'Publicações',
        $cap,
        'wp-publicacoes.php',
        'wp_publicacoes_admin',
        'dashicons-media-document',
        30
    );
}
add_action('admin_menu', 'wp_publicacoes_admin_actions');

// Tela Administrativa do Plugin
function wp_publicacoes_admin() {
    global $wpdb;
    global $publicacoes_table_name;
    global $publicacoes_table_name_arquivos;
    global $publicacoes_table_name_publicados;
    global $publicacoes_table_name_setor;
    global $publicacoes_table_name_tipodocumento;

    $current_user = wp_get_current_user();
    $dt = new DateTime();

    // Enfileira Bootstrap e FontAwesome no admin
    wp_enqueue_style('bootstrap4-admin', 'https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css', array(), '4.1.3');
    wp_enqueue_style('font-awesome-5-admin', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css', array(), '5.15.4');
    wp_enqueue_script('bootstrap4-js', 'https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js', array('jquery'), '4.1.3', true);

    wp_enqueue_script('wp-publicacoes-admin-js', plugins_url('scripts/publicacoes-admin.js', __FILE__), array('jquery'), '2.1.6', true);
    wp_localize_script('wp-publicacoes-admin-js', 'wpPublicacoesAdmin', array(
        'ajaxUrl' => admin_url('admin-ajax.php', 'relative'),
        'nonce'   => wp_create_nonce('wp_publicacoes_admin_nonce')
    ));

    $setorID = get_user_meta($current_user->ID, 'setor_de_trabalho', true);
    $setor = null;
    if ($setorID && is_numeric($setorID) && intval($setorID) > 0) {
        $setor = $wpdb->get_row($wpdb->prepare("SELECT id, nome FROM {$publicacoes_table_name_setor} WHERE id = %d", intval($setorID)));
    }
    ?>

    <style type="text/css">
        /* Correções de compatibilidade WP Admin + Bootstrap 4 no painel de Publicações */
        .wrap .wp-pub-admin-filters select.form-control,
        .wrap .wp-pub-admin-filters input.form-control,
        .wrap select.custom-select,
        .wrap select.form-control {
            max-width: 100% !important;
            height: 38px !important;
            line-height: 1.4 !important;
            padding: 6px 28px 6px 10px !important;
            font-size: 13px !important;
            color: #2c3338 !important;
            background-color: #fff !important;
            box-sizing: border-box !important;
        }
        .wrap .wp-pub-admin-filters label {
            font-size: 11px;
            font-weight: 700;
            color: #495057;
            margin-bottom: 4px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        /* Lista interativa de Publicações Pendentes (sem cortar títulos longos) */
        .wp-pub-pendentes-picker {
            border: 1px solid #ced4da;
            border-radius: 6px;
            background: #fff;
            overflow: hidden;
        }
        .wp-pub-pendentes-search-wrap {
            padding: 8px;
            background: #f8f9fa;
            border-bottom: 1px solid #e2e8f0;
        }
        .wp-pub-pendentes-list {
            max-height: 280px;
            overflow-y: auto;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .wp-pub-pendente-item {
            padding: 10px 12px;
            border-bottom: 1px solid #edf2f7;
            cursor: pointer;
            transition: background-color 0.15s ease, border-left 0.15s ease;
            border-left: 4px solid transparent;
            white-space: normal !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
        }
        .wp-pub-pendente-item:last-child {
            border-bottom: none;
        }
        .wp-pub-pendente-item:hover {
            background-color: #f1f5f9;
        }
        .wp-pub-pendente-item.active {
            background-color: #ebf8ff;
            border-left-color: #007bff;
        }
        .wp-pub-pendente-item .pub-item-title {
            font-size: 13px;
            font-weight: 600;
            color: #1a202c;
            line-height: 1.35;
            display: block;
            margin-bottom: 4px;
            white-space: normal !important;
        }
        .wp-pub-pendente-item .pub-item-meta {
            font-size: 11px;
            color: #64748b;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
        }
        .wp-pub-selected-banner {
            background: #ebf8ff;
            border: 1px solid #bee3f8;
            border-radius: 6px;
            padding: 10px 12px;
            margin-top: 8px;
            font-size: 12.5px;
            color: #2b6cb0;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .wp-pub-arquivo-pendente-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            margin-top: 6px;
            font-size: 12px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
    </style>

    <script type="text/javascript">
        var wpPubAdminAjaxUrl = (typeof ajaxurl !== 'undefined' && ajaxurl)
            ? ajaxurl
            : '<?php echo esc_js(admin_url('admin-ajax.php', 'relative')); ?>';
        var wpPubAdminNonce = '<?php echo esc_js(wp_create_nonce('wp_publicacoes_admin_nonce')); ?>';

        function wpPubSafeDecode(str) {
            if (!str) return '';
            try {
                return decodeURIComponent(str);
            } catch (e) {
                return str;
            }
        }

        function wpPubExtractJsonFilter(rawData, type) {
            if (type === 'json' && typeof rawData === 'string') {
                var trimmed = rawData.trim();
                if (trimmed.charAt(0) !== '{' && trimmed.charAt(0) !== '[') {
                    var firstBrace = trimmed.indexOf('{');
                    var lastBrace = trimmed.lastIndexOf('}');
                    if (firstBrace !== -1 && lastBrace > firstBrace) {
                        return trimmed.substring(firstBrace, lastBrace + 1);
                    }
                }
            }
            return rawData;
        }

        function wpPubFormatAjaxError(xhr, defaultMsg) {
            if (xhr && xhr.responseText) {
                try {
                    var cleaned = wpPubExtractJsonFilter(xhr.responseText, 'json');
                    var parsed = JSON.parse(cleaned);
                    if (parsed) {
                        if (parsed.msg) return parsed.msg;
                        if (parsed.upload_arquivo && parsed.upload_arquivo.msg) return parsed.upload_arquivo.msg;
                        if (parsed.save && parsed.save.msg) return parsed.save.msg;
                    }
                } catch (e) {}
            }
            if (xhr && xhr.status === 413) {
                return "O arquivo enviado excede o tamanho máximo permitido pelo servidor.";
            }
            return defaultMsg;
        }

        jQuery(document).ready(function ($) {
            var ajaxUrl = wpPubAdminAjaxUrl;
            var nonce = wpPubAdminNonce;

            function aplicarFiltrosAdmin() {
                var url = new URL(window.location.href);
                url.searchParams.set('page', 'wp-publicacoes.php');
                url.searchParams.set('pg', '1');
                url.searchParams.set('tab', 'publicacoes');

                var ano = $('#fltAno').val() || '';
                var tipo = $('#fltTipo').val() || '';
                var setor = $('#fltSetor').val() || '';
                var status = $('#fltStatus').val() || '';
                var busca = $('#fltBusca').val() ? $('#fltBusca').val().trim() : '';

                if (ano !== '') url.searchParams.set('ano', ano); else url.searchParams.delete('ano');
                if (tipo !== '') url.searchParams.set('tipo', tipo); else url.searchParams.delete('tipo');
                if (setor !== '') url.searchParams.set('setor', setor); else url.searchParams.delete('setor');
                if (status !== '') url.searchParams.set('status_pub', status); else url.searchParams.delete('status_pub');
                if (busca !== '') url.searchParams.set('busca', busca); else url.searchParams.delete('busca');

                window.location.href = url.toString();
            }

            $('select#fltTipo, select#fltAno, select#fltSetor, select#fltStatus').on('change', function () {
                aplicarFiltrosAdmin();
            });

            $('#formFiltroPublicacoesAdmin').on('submit', function (e) {
                e.preventDefault();
                aplicarFiltrosAdmin();
            });

            $('#btnFiltrarBuscaAdmin').on('click', function (e) {
                e.preventDefault();
                aplicarFiltrosAdmin();
            });

            $('#btnLimparFiltrosAdmin').on('click', function (e) {
                e.preventDefault();
                var url = new URL(window.location.href);
                url.searchParams.delete('ano');
                url.searchParams.delete('tipo');
                url.searchParams.delete('setor');
                url.searchParams.delete('status_pub');
                url.searchParams.delete('busca');
                url.searchParams.set('pg', '1');
                window.location.href = url.toString();
            });

            <?php if (isset($_GET['tab']) && trim($_GET['tab']) !== '') { 
                $tab_slug = sanitize_text_field($_GET['tab']);
                if ($tab_slug === 'publicacao') $tab_slug = 'publicacoes';
            ?>
                $('#tab-<?php echo esc_attr($tab_slug); ?>').click();
            <?php } ?>

            // Sincronização automática da contagem de downloads no painel administrativo
            function atualizarDownloadsAdmin() {
                var spans = $('.wp-pub-admin-download-count[data-publicado-id]');
                if (spans.length === 0) return;

                var ids = [];
                spans.each(function () {
                    var pid = parseInt($(this).attr('data-publicado-id'), 10);
                    if (pid > 0 && ids.indexOf(pid) === -1) {
                        ids.push(pid);
                    }
                });
                if (ids.length === 0) return;

                $.post(ajaxUrl, {
                    action: 'publicacoes_get_downloads_counts',
                    ids: ids
                }, function (res) {
                    if (res && res.success && res.data && res.data.counts) {
                        $.each(res.data.counts, function (pubId, qtd) {
                            $('.wp-pub-admin-download-count[data-publicado-id="' + pubId + '"]').text(qtd);
                        });
                    }
                }, 'json');
            }

            $(window).on('focus', atualizarDownloadsAdmin);
            $(document).on('visibilitychange', function () {
                if (!document.hidden) {
                    atualizarDownloadsAdmin();
                }
            });
            $(document).on('shown.bs.collapse', '[id^="cardDetailPublicacao_"]', atualizarDownloadsAdmin);
            setInterval(function () {
                if (!document.hidden) {
                    atualizarDownloadsAdmin();
                }
            }, 5000);
        });

        // Handler de Edição de Publicação
        jQuery(document).on('click', '.btn-editar-publicacao', function (e) {
            e.preventDefault();
            var idPublicacao = jQuery(this).attr('data-publicacao');
            var modal = jQuery('#modEditaPublicacao');
            modal.modal('show');
            modal.find('input[name="_id"]').val(idPublicacao);

            jQuery.ajax({
                type: "POST",
                url: wpPubAdminAjaxUrl,
                data: {
                    action: 'publicacoes_edit',
                    _action: 'edit',
                    id: idPublicacao,
                    _wpnonce: wpPubAdminNonce
                },
                dataType: "json",
                dataFilter: wpPubExtractJsonFilter,
                success: function (resultado) {
                    if (resultado && resultado.status && resultado.edit && resultado.edit.publicacao) {
                        var dados = resultado.edit.publicacao;
                        var cleanTitulo = wpPubSafeDecode(dados._titulo);
                        var cleanResumo = wpPubSafeDecode(dados._resumo);

                        jQuery('#_id').val(dados._id);
                        jQuery('#_titulo').val(cleanTitulo);
                        jQuery('#_resumo').val(cleanResumo);
                        jQuery('#_inicio').val(dados._inicio);
                        jQuery('#_termino').val(dados._termino);
                        jQuery('#_tipoDocumento').val(dados._tipodocumento_id);
                        jQuery('#_action').val("save");
                    }
                }
            });
        });

        jQuery(document).on('click', '.btn-salvar-edicaopublicacao', function (e) {
            e.preventDefault();
            var modal = jQuery('#modEditaPublicacao');
            var idPub = modal.find('input[name="_id"]').val();
            var tipo = modal.find('#_tipoDocumento').val();
            var titulo = modal.find('#_titulo').val();
            var resumo = modal.find('#_resumo').val();
            var inicio = modal.find('#_inicio').val();
            var termino = modal.find('#_termino').val();

            if (!titulo || titulo.trim() === "") {
                alert("Por favor, preencha o título.");
                modal.find('#_titulo').focus();
                return false;
            }
            if (!resumo || resumo.trim() === "") {
                alert("Por favor, preencha o resumo.");
                modal.find('#_resumo').focus();
                return false;
            }

            var formData = new FormData();
            formData.append('action', 'publicacoes_save');
            formData.append('_action', 'save');
            formData.append('_wpnonce', wpPubAdminNonce);
            formData.append('_id', idPub);
            formData.append('_tipoDocumento', tipo);
            formData.append('_titulo', titulo);
            formData.append('_resumo', resumo);
            formData.append('_inicio', inicio || '');
            formData.append('_termino', termino || '');

            var btn = jQuery(this);
            var origText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');

            jQuery.ajax({
                type: "POST",
                url: wpPubAdminAjaxUrl,
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                dataFilter: wpPubExtractJsonFilter,
                success: function (resultado) {
                    btn.prop('disabled', false).html(origText);
                    if (resultado && resultado.status) {
                        alert("Publicação atualizada com sucesso!");
                        modal.modal('hide');
                        window.location.reload();
                    } else {
                        var msg = (resultado && resultado.save && resultado.save.msg) ? resultado.save.msg : "Erro ao salvar alterações.";
                        alert(msg);
                    }
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(origText);
                    alert(wpPubFormatAjaxError(xhr, "Erro na comunicação com o servidor ao salvar."));
                }
            });
        });

        // Handler de Edição da Data de Publicação
        jQuery(document).on('click', '.btn-editar-data-publicacao', function (e) {
            e.preventDefault();
            var idArquivo = jQuery(this).attr('data-arquivo');
            var modal = jQuery('#modAddEditaDataPublicacao');
            modal.find('input[name="_id"]').val(idArquivo);
            modal.modal('show');
        });

        jQuery(document).on('click', '.btn-salvar-data-publicacao', function (e) {
            e.preventDefault();
            var modal = jQuery('#modAddEditaDataPublicacao');
            var idArquivo = modal.find('input[name="_id"]').val();
            var dataPub = modal.find('#tfPublicacao').val();

            if (!dataPub || dataPub.trim() === "") {
                alert("Por favor, informe a data de publicação.");
                return false;
            }

            var formData = new FormData();
            formData.append('action', 'publicacoes_edicao_datapublicacao');
            formData.append('_action', 'edicao_datapublicacao');
            formData.append('_wpnonce', wpPubAdminNonce);
            formData.append('_id', idArquivo);
            formData.append('tfPublicacao', dataPub);

            var btn = jQuery(this);
            var origText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');

            jQuery.ajax({
                type: "POST",
                url: wpPubAdminAjaxUrl,
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                dataFilter: wpPubExtractJsonFilter,
                success: function (resultado) {
                    btn.prop('disabled', false).html(origText);
                    if (resultado && resultado.status) {
                        modal.modal('hide');
                        window.location.reload();
                    } else {
                        var msg = (resultado && resultado.edicao_datapublicacao && resultado.edicao_datapublicacao.msg) ? resultado.edicao_datapublicacao.msg : "Erro ao atualizar data.";
                        alert(msg);
                    }
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(origText);
                    alert(wpPubFormatAjaxError(xhr, "Erro na comunicação com o servidor ao salvar data."));
                }
            });
        });

        // Handlers de Remoção
        jQuery(document).on('click', '.btn-remover-publicacao', function (e) {
            e.preventDefault();
            if (confirm("Você deseja realmente remover essa Publicação?")) {
                jQuery.ajax({
                    type: "POST",
                    url: wpPubAdminAjaxUrl,
                    data: {
                        action: 'publicacoes_delete',
                        _action: 'delete',
                        _id: jQuery(this).attr('data-publicacao'),
                        _wpnonce: wpPubAdminNonce
                    },
                    dataType: "json",
                    dataFilter: wpPubExtractJsonFilter,
                    success: function (resultado) {
                        if (resultado && resultado.status) {
                            alert("Operação realizada com sucesso!");
                            window.location.reload();
                        } else {
                            alert((resultado && resultado.delete && resultado.delete.msg) ? resultado.delete.msg : (resultado.msg || "Erro ao remover publicação."));
                        }
                    },
                    error: function (xhr) {
                        alert(wpPubFormatAjaxError(xhr, "Erro na comunicação com o servidor ao remover publicação."));
                    }
                });
            }
        });

        jQuery(document).on('click', '.btn-remover-setor', function (e) {
            e.preventDefault();
            if (confirm("Você deseja realmente remover esse Setor?")) {
                jQuery.ajax({
                    type: "POST",
                    url: wpPubAdminAjaxUrl,
                    data: {
                        action: 'publicacoes_delete_setor',
                        _action: 'delete-setor',
                        _id: jQuery(this).attr('data-item'),
                        _wpnonce: wpPubAdminNonce
                    },
                    dataType: "json",
                    dataFilter: wpPubExtractJsonFilter,
                    success: function (resultado) {
                        if (resultado && resultado.status) {
                            alert("Setor removido com sucesso!");
                            window.location.reload();
                        } else {
                            alert((resultado && resultado['delete-setor'] && resultado['delete-setor'].msg) ? resultado['delete-setor'].msg : (resultado.msg || "Erro ao remover setor."));
                        }
                    },
                    error: function (xhr) {
                        alert(wpPubFormatAjaxError(xhr, "Erro na comunicação com o servidor ao remover setor."));
                    }
                });
            }
        });

        jQuery(document).on('click', '.btn-remover-arquivo', function (e) {
            e.preventDefault();
            if (confirm("Você deseja realmente remover esse arquivo?")) {
                jQuery.ajax({
                    type: "POST",
                    url: wpPubAdminAjaxUrl,
                    data: {
                        action: 'publicacoes_delete_arquivo',
                        _action: 'delete_arquivo',
                        _id: jQuery(this).attr('data-arquivo'),
                        _wpnonce: wpPubAdminNonce
                    },
                    dataType: "json",
                    dataFilter: wpPubExtractJsonFilter,
                    success: function (resultado) {
                        if (resultado && resultado.status) {
                            alert("Arquivo removido com sucesso!");
                            window.location.reload();
                        } else {
                            alert((resultado && resultado.delete_arquivo && resultado.delete_arquivo.msg) ? resultado.delete_arquivo.msg : (resultado.msg || "Erro ao remover arquivo."));
                        }
                    },
                    error: function (xhr) {
                        alert(wpPubFormatAjaxError(xhr, "Erro na comunicação com o servidor ao remover arquivo."));
                    }
                });
            }
        });

        // Handler de Upload de Arquivo Avulso
        jQuery(document).on('click', '.btn-upload-arquivo', function (e) {
            e.preventDefault();
            var idPub = jQuery(this).attr('data-publicacao');
            var nomePub = jQuery(this).attr('data-nome-publicacao');
            var modal = jQuery('#modAddArquivoAvulso');
            modal.find('input[name="_id"]').val(idPub);
            modal.find('#nome-publicacao-arquivo').html(nomePub);
            modal.find('#arquivo-avulso-descricao').val('');
            modal.find('#arquivo-avulso-file').val('');
            modal.modal('show');
        });

        jQuery(document).on('click', '.btn-send-arquivo-avulso', function (e) {
            e.preventDefault();
            var btn = jQuery(this);
            var modal = jQuery('#modAddArquivoAvulso');
            var idPub = modal.find('input[name="_id"]').val();
            var desc = modal.find('#arquivo-avulso-descricao').val();
            var fileInput = modal.find('#arquivo-avulso-file')[0];

            if (!idPub || idPub === "" || parseInt(idPub, 10) <= 0) {
                alert("Erro: Publicação não identificada.");
                return false;
            }
            if (!desc || desc.trim() === "") {
                alert("Por favor, preencha a descrição do arquivo.");
                modal.find('#arquivo-avulso-descricao').focus();
                return false;
            }
            if (!fileInput.files || fileInput.files.length === 0) {
                alert("Por favor, selecione um arquivo (DOC, DOCX, ODT ou PDF).");
                modal.find('#arquivo-avulso-file').focus();
                return false;
            }

            var formData = new FormData();
            formData.append('action', 'publicacoes_upload_arquivo');
            formData.append('_action', 'upload_arquivo');
            formData.append('_wpnonce', wpPubAdminNonce);
            formData.append('_id', idPub);
            formData.append('arquivo-avulso-descricao', desc);
            formData.append('arquivo-avulso-file', fileInput.files[0]);

            var originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');

            jQuery.ajax({
                type: "POST",
                url: wpPubAdminAjaxUrl,
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                dataFilter: wpPubExtractJsonFilter,
                success: function (resultado) {
                    btn.prop('disabled', false).html(originalText);
                    if (resultado && resultado.status) {
                        alert(resultado.upload_arquivo ? resultado.upload_arquivo.msg : "Arquivo adicionado com sucesso!");
                        modal.modal('hide');
                        window.location.reload();
                    } else {
                        var msg = (resultado && resultado.upload_arquivo && resultado.upload_arquivo.msg) 
                            ? resultado.upload_arquivo.msg 
                            : (resultado && resultado.msg ? resultado.msg : "Erro ao enviar arquivo.");
                        alert(msg);
                    }
                },
                error: function (xhr) {
                    btn.prop('disabled', false).html(originalText);
                    alert(wpPubFormatAjaxError(xhr, "Erro na comunicação com o servidor ao salvar o arquivo."));
                }
            });
        });
    </script>

    <div class="wrap">
        <ul class="nav nav-tabs">
            <li class="nav-item float-right">
                <div style="padding: .5rem 1rem;"><?php echo $dt->format('d/m/Y H:i:s'); ?></div>
            </li>
            <li class="nav-item">
                <a id="tab-publicacoes" class="nav-link active" href="#publicacao" aria-controls="home" role="tab" data-toggle="tab">PUBLICAÇÕES</a>
            </li>
            <?php 
            $user_roles_admin = (array) ($current_user->roles ?? array());
            $can_see_setor = in_array('administrator', $user_roles_admin) || in_array('user-admpub', $user_roles_admin) || current_user_can('manage_options');
            if ($can_see_setor) { ?>
                <li class="nav-item">
                    <a id="tab-setor" class="nav-link" href="#setor" aria-controls="home" role="tab" data-toggle="tab">SETORES</a>
                </li>
            <?php } ?>
        </ul>

        <!-- Tab panes -->
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="publicacao" style="background-color: #FFF; padding: 10px; border: 1px solid #dddddd; border-top: none;">
                <?php include('tab_publicacoes.php'); ?>
            </div>

            <?php if ($can_see_setor) { ?>
                <div role="tabpanel" class="tab-pane" id="setor" style="background-color: #FFF; padding: 10px; border: 1px solid #dddddd; border-top: none;">
                    <?php include('tab_setor.php'); ?>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php
}

// Shortcode Moderno: [wp_publicacoes]
function wp_publicacoes_shortcode($atts) {
    $atributos = shortcode_atts(array(
        'tipo'   => '',
        'setor'  => '',
        'limite' => 10,
        'busca'  => 'sim'
    ), $atts, 'wp_publicacoes');

    $is_shortcode_fixed_tipo = !empty($atts['tipo']);
    if (empty($atributos['tipo']) && isset($_GET['td']) && is_numeric($_GET['td'])) {
        $atributos['tipo'] = (string) intval($_GET['td']);
    }

    $upload_dir = wp_upload_dir();
    $dirUploads = $upload_dir['baseurl'] . "/publicacoes/publicados/";

    wp_enqueue_style(
        'font-awesome-5',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css',
        array(),
        '5.15.4'
    );

    wp_enqueue_script(
        'wp-publicacoes-frontend',
        plugins_url('scripts/publicacoes-frontend.js', __FILE__),
        array('jquery'),
        '2.1.5',
        true
    );

    wp_localize_script('wp-publicacoes-frontend', 'wpPublicacoesFrontend', array(
        'ajaxUrl'     => admin_url('admin-ajax.php'),
        'uploadsBase' => $upload_dir['baseurl'],
        'nonce'       => wp_create_nonce('wp_publicacoes_frontend_nonce')
    ));

    $id_param = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : null;

    ob_start();

    // 1. Exibição Detalhada de Publicação Individual (via ?id=XXXX)
    if ($id_param !== null && $id_param > 0) {
        $item = \SEATI\Publicacoes\GetData::getPublicacao($id_param);
        if ($item) {
            $titulo = esc_html(urldecode($item->titulo ?? ''));
            $resumo = nl2br(esc_html(urldecode($item->resumo ?? '')));
            $datapublicacao = esc_html($item->_datahora ?? '');
            $tipoDoc = esc_html(urldecode($item->tipo_documento ?? ''));
            $setor = esc_html(urldecode($item->setor ?? ''));
            $arquivos = \SEATI\Publicacoes\GetData::getArquivosPublicados($id_param);
            ?>
            <div class="wp-publicacao-detalhe my-3">
                <div class="mb-3">
                    <a href="<?php echo esc_url(remove_query_arg('id')); ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2">
                        <i class="fas fa-arrow-left"></i> Voltar para a lista
                    </a>
                </div>

                <div class="card border-0 shadow-sm p-4 bg-white rounded-3">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3 flex-wrap">
                        <h2 class="h4 fw-bold text-dark mb-0"><?php echo $titulo; ?></h2>
                        <span class="badge bg-primary px-3 py-2 fs-7"><?php echo $tipoDoc; ?></span>
                    </div>

                    <p class="text-muted small mb-3">
                        <i class="fas fa-building me-1"></i> <?php echo $setor; ?> &bull; <i class="far fa-clock ms-2 me-1"></i> Publicado em <?php echo $datapublicacao; ?>
                    </p>

                    <?php if ($item->tipo_documento === 'EDITAIS' && !empty($item->dataInicio) && !empty($item->dataTermino)) : ?>
                        <div class="alert alert-primary py-2 px-3 mb-3 small d-flex align-items-center gap-2">
                            <i class="far fa-calendar-alt text-primary fs-5"></i> 
                            <div><strong>Período de Inscrição:</strong> <?php echo esc_html($item->dataInicio); ?> a <?php echo esc_html($item->dataTermino); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="text-secondary mb-4" style="line-height: 1.7;">
                        <?php echo $resumo; ?>
                    </div>

                    <hr class="text-muted my-3">

                    <h4 class="h6 fw-bold text-dark mb-3"><i class="fas fa-paperclip text-primary me-2"></i>Arquivos Disponíveis:</h4>

                    <?php if (!empty($arquivos)) : ?>
                        <ul class="list-unstyled p-0 m-0">
                            <?php foreach ($arquivos as $arquivo) :
                                $nome_arq = !empty($arquivo->rotulo_arquivo) ? urldecode($arquivo->rotulo_arquivo) : urldecode($arquivo->nome_arquivo);
                                $nA = esc_html(strtoupper(str_replace(strrchr($nome_arq, '.'), '', $nome_arq)));
                                $data_pub = esc_html($arquivo->data_publicacao ?? '');
                                $fileUrl = $dirUploads . esc_attr($arquivo->arquivo_publicado ?? '');
                                $isPdf = (isset($arquivo->extensao) && strtolower($arquivo->extensao) === 'pdf')
                                    || (!empty($arquivo->arquivo_publicado) && strpos(strtolower($arquivo->arquivo_publicado), '.pdf') !== false);
                                $downloads = intval($arquivo->downloads_count ?? 0);
                            ?>
                                <li class="p-3 mb-2 bg-light rounded-3 border d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="fas fa-file-pdf text-danger fs-3"></i>
                                        <div>
                                            <strong class="text-dark d-block"><?php echo $nA; ?></strong>
                                            <small class="text-muted">Publicado em <?php echo $data_pub; ?> &bull; <span class="wp-pub-download-count" data-id="<?php echo esc_attr($arquivo->publicado_id); ?>"><?php echo $downloads; ?></span> downloads</small>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <?php if ($isPdf) : ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-preview-pdf" data-id="<?php echo esc_attr($arquivo->publicado_id); ?>" data-url="<?php echo esc_url($fileUrl); ?>" data-titulo="<?php echo esc_attr($nA); ?>">
                                                <i class="fas fa-eye me-1"></i> Visualizar
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?php echo esc_url($fileUrl); ?>" target="_blank" download class="btn btn-sm btn-primary btn-track-download d-inline-flex align-items-center gap-1" data-id="<?php echo esc_attr($arquivo->publicado_id); ?>">
                                            <i class="fas fa-download"></i> Baixar
                                        </a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <p class="text-muted fst-italic">Nenhum arquivo anexado a esta publicação.</p>
                    <?php endif; ?>
                </div>

                <!-- Modal de Visualização de PDF (Preview) -->
                <div id="pdfPreviewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 999999;">
                    <div class="wp-pub-pdf-backdrop" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1;"></div>
                    <div class="wp-pub-pdf-dialog" style="position: relative; z-index: 2; max-width: 960px; width: 94%; height: 88vh; margin: 4vh auto; background: #fff; border-radius: 8px; display: flex; flex-direction: column; box-shadow: 0 15px 35px rgba(0,0,0,0.4); overflow: hidden;">
                        <div style="padding: 12px 20px; background: #1a202c; color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                            <h5 id="pdfPreviewModalTitle" style="margin: 0; font-size: 16px; color: #fff; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Visualização do Documento</h5>
                            <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                                <a id="pdfPreviewExternalLink" href="#" target="_blank" rel="noopener" style="color: #90cdf4; font-size: 13px; text-decoration: none; padding: 4px 10px; border: 1px solid #4a5568; border-radius: 4px;"><i class="fas fa-external-link-alt"></i> Abrir em nova aba</a>
                                <button type="button" class="btn-fechar-pdf-modal" title="Fechar" style="background: none; border: none; color: #fff; font-size: 24px; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>
                            </div>
                        </div>
                        <div style="flex: 1; position: relative; background: #525659;">
                            <iframe id="pdfPreviewIframe" src="" style="width: 100%; height: 100%; border: none; display: block;" allowfullscreen></iframe>
                        </div>
                        <div style="padding: 10px 20px; background: #f8f9fa; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px;">
                            <a id="pdfPreviewDownloadLink" href="#" target="_blank" download class="btn btn-sm btn-primary btn-track-download" data-id="" style="padding: 6px 15px; border-radius: 4px; background: #3182ce; color: #fff; text-decoration: none; font-size: 13px;"><i class="fas fa-download"></i> Baixar PDF</a>
                            <button type="button" class="btn btn-secondary btn-fechar-pdf-modal" style="padding: 6px 15px; border-radius: 4px; border: 1px solid #cbd5e0; background: #e2e8f0; color: #333; cursor: pointer; font-size: 13px;">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            return ob_get_clean();
        }
    }

    // 2. Exibição da Lista Interativa com Filtros e Busca
    $tiposDocumentos = \SEATI\Publicacoes\GetData::getTipoDocumento();
    $setores = \SEATI\Publicacoes\GetData::getSetores();
    $anos = \SEATI\Publicacoes\GetData::getAnosDisponiveis();

    $tipoFixoAttr = $is_shortcode_fixed_tipo ? $atributos['tipo'] : '';
    ?>
    <script type="text/javascript">
        window.wpPublicacoesFrontend = window.wpPublicacoesFrontend || {
            ajaxUrl: "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
            uploadsBase: "<?php echo esc_url($upload_dir['baseurl']); ?>"
        };
    </script>
    <div id="wp-publicacoes-container" 
         class="wp-publicacoes-wrapper" 
         data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
         data-uploads-base="<?php echo esc_url($upload_dir['baseurl']); ?>"
         data-tipo-fixo="<?php echo esc_attr($tipoFixoAttr); ?>" 
         data-setor-fixo="<?php echo esc_attr($atributos['setor']); ?>" 
         data-limite="<?php echo esc_attr($atributos['limite']); ?>"
         style="margin: 20px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">

        <?php if ($atributos['busca'] === 'sim') : ?>
            <!-- Barra de Filtros Interativos em Tempo Real -->
            <div class="wp-pub-filtros-bar" style="background: #f8f9fa; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 25px;">
                <div class="row" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
                    <div style="flex: 2; min-width: 220px;">
                        <label for="fltBuscaPublicacoes" style="font-weight: 600; font-size: 13px; color: #4a5568; margin-bottom: 5px; display: block;">Buscar por palavra-chave:</label>
                        <input type="text" id="fltBuscaPublicacoes" class="form-control" placeholder="Digite termo, edital ou título..." style="width: 100%; height: 42px; border: 1px solid #cbd5e0; border-radius: 5px; padding: 0 12px; font-size: 14px;" />
                    </div>

                    <?php if (!$is_shortcode_fixed_tipo) : ?>
                        <div style="flex: 1; min-width: 160px;">
                            <label for="fltTipoPublicacao" style="font-weight: 600; font-size: 13px; color: #4a5568; margin-bottom: 5px; display: block;">Tipo:</label>
                            <select id="fltTipoPublicacao" class="form-control" style="width: 100%; height: 42px; border: 1px solid #cbd5e0; border-radius: 5px; padding: 0 10px; font-size: 14px;">
                                <option value="">Todos os Tipos</option>
                                <?php foreach ($tiposDocumentos as $tipo) : 
                                    $selected = ((string)$tipo->id === (string)$atributos['tipo']) ? ' selected="selected"' : '';
                                ?>
                                    <option value="<?php echo esc_attr($tipo->id); ?>"<?php echo $selected; ?>><?php echo esc_html($tipo->nome); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($atributos['setor'])) : ?>
                        <div style="flex: 1; min-width: 160px;">
                            <label for="fltSetorPublicacao" style="font-weight: 600; font-size: 13px; color: #4a5568; margin-bottom: 5px; display: block;">Setor:</label>
                            <select id="fltSetorPublicacao" class="form-control" style="width: 100%; height: 42px; border: 1px solid #cbd5e0; border-radius: 5px; padding: 0 10px; font-size: 14px;">
                                <option value="">Todos os Setores</option>
                                <?php foreach ($setores as $setor) : ?>
                                    <option value="<?php echo esc_attr($setor->id); ?>"><?php echo esc_html($setor->nome); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div style="flex: 1; min-width: 120px;">
                        <label for="fltAnoPublicacao" style="font-weight: 600; font-size: 13px; color: #4a5568; margin-bottom: 5px; display: block;">Ano:</label>
                        <select id="fltAnoPublicacao" class="form-control" style="width: 100%; height: 42px; border: 1px solid #cbd5e0; border-radius: 5px; padding: 0 10px; font-size: 14px;">
                            <option value="">Todos</option>
                            <?php foreach ($anos as $itemAno) : ?>
                                <option value="<?php echo esc_attr($itemAno->ano); ?>"><?php echo esc_html($itemAno->ano); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="min-width: 100px;">
                        <button type="button" id="btnLimparFiltrosPublicacoes" class="btn btn-outline-secondary" style="height: 42px; padding: 0 15px; border-radius: 5px; cursor: pointer; border: 1px solid #cbd5e0; background: #fff;">
                            <i class="fas fa-undo"></i> Limpar
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Indicador de Carregamento -->
        <div id="wp-publicacoes-loading" style="display: none; text-align: center; padding: 30px 0;">
            <i class="fas fa-spinner fa-spin fa-2x" style="color: #0056b3;"></i>
            <p style="margin-top: 10px; color: #666; font-size: 14px;">Buscando publicações...</p>
        </div>

        <!-- Lista de Publicações -->
        <div id="wp-publicacoes-lista"></div>

        <!-- Paginação AJAX -->
        <div id="wp-publicacoes-paginacao" style="margin-top: 25px;"></div>

        <!-- Modal de Visualização de PDF (Preview) -->
        <div id="pdfPreviewModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 999999;">
            <div class="wp-pub-pdf-backdrop" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1;"></div>
            <div class="wp-pub-pdf-dialog" style="position: relative; z-index: 2; max-width: 960px; width: 94%; height: 88vh; margin: 4vh auto; background: #fff; border-radius: 8px; display: flex; flex-direction: column; box-shadow: 0 15px 35px rgba(0,0,0,0.4); overflow: hidden;">
                <div style="padding: 12px 20px; background: #1a202c; color: #fff; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                    <h5 id="pdfPreviewModalTitle" style="margin: 0; font-size: 16px; color: #fff; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Visualização do Documento</h5>
                    <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                        <a id="pdfPreviewExternalLink" href="#" target="_blank" rel="noopener" style="color: #90cdf4; font-size: 13px; text-decoration: none; padding: 4px 10px; border: 1px solid #4a5568; border-radius: 4px;"><i class="fas fa-external-link-alt"></i> Abrir em nova aba</a>
                        <button type="button" class="btn-fechar-pdf-modal" title="Fechar" style="background: none; border: none; color: #fff; font-size: 24px; line-height: 1; cursor: pointer; padding: 0 4px;">&times;</button>
                    </div>
                </div>
                <div style="flex: 1; position: relative; background: #525659;">
                    <iframe id="pdfPreviewIframe" src="" style="width: 100%; height: 100%; border: none; display: block;" allowfullscreen></iframe>
                </div>
                <div style="padding: 10px 20px; background: #f8f9fa; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px;">
                    <a id="pdfPreviewDownloadLink" href="#" target="_blank" download class="btn btn-sm btn-primary btn-track-download" data-id="" style="padding: 6px 15px; border-radius: 4px; background: #3182ce; color: #fff; text-decoration: none; font-size: 13px;"><i class="fas fa-download"></i> Baixar PDF</a>
                    <button type="button" class="btn btn-secondary btn-fechar-pdf-modal" style="padding: 6px 15px; border-radius: 4px; border: 1px solid #cbd5e0; background: #e2e8f0; color: #333; cursor: pointer; font-size: 13px;">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('wp_publicacoes', 'wp_publicacoes_shortcode');
add_shortcode('wpublicacoes', 'wp_publicacoes_shortcode');

// Helper para obter a role do usuário
if (!function_exists('get_user_role')) {
    function get_user_role($uid) {
        $user = get_userdata(intval($uid));
        if (!$user || empty($user->roles)) {
            return 'non-user';
        }
        return reset($user->roles);
    }
}

// Filtro seguro para download de arquivos publicados com tracking de métricas
if (!function_exists('wp_publicacoes_download')) {
    function wp_publicacoes_download($request) {
        global $wpdb;
        $table_publicados = $wpdb->prefix . 'publicacoes_publicados';
        $table_arquivos   = $wpdb->prefix . 'publicacoes_arquivos';

        if (isset($_POST['pub_action']) && $_POST['pub_action'] === 'download' && !empty($_POST['arquivo'])) {
            $arquivo_id = intval($_POST['arquivo']);
            $query = $wpdb->prepare(
                "SELECT wpp.id, wpp.nome_arquivo, wpp.nome_fisico, wpp.rotulo_arquivo, wpp.extensao, wpp.tamanho 
                 FROM {$table_publicados} wpp 
                 JOIN {$table_arquivos} wpa ON wpa.id = wpp.arquivos_id 
                 WHERE wpp.arquivos_id = %d AND wpa._status = 1 
                 ORDER BY wpp._datahora ASC LIMIT 1",
                $arquivo_id
            );

            $myFiles = $wpdb->get_results($query);

            if (!empty($myFiles)) {
                $arquivo = $myFiles[0];
                $upload_dir = wp_upload_dir();
                $file = $upload_dir['basedir'] . '/publicacoes/publicados/' . $arquivo->nome_fisico;

                if (!file_exists($file)) {
                    $fallback_paths = array(
                        WP_CONTENT_DIR . '/uploads/publicacoes/publicados/' . $arquivo->nome_fisico,
                        ABSPATH . 'wp-content/uploads/publicacoes/publicados/' . $arquivo->nome_fisico,
                        '/var/www/html/uemasul.edu.br/portal/wp-content/uploads/publicacoes/publicados/' . $arquivo->nome_fisico
                    );
                    foreach ($fallback_paths as $fpath) {
                        if (file_exists($fpath)) {
                            $file = $fpath;
                            break;
                        }
                    }
                }

                if (file_exists($file)) {
                    // Contabiliza o download
                    \SEATI\Publicacoes\GetData::registrarDownload($arquivo->id);

                    $strArq = !empty($arquivo->rotulo_arquivo) ? $arquivo->rotulo_arquivo : $arquivo->nome_arquivo;
                    $ext = !empty($arquivo->extensao) ? strtolower($arquivo->extensao) : 'pdf';
                    if (!str_ends_with(strtolower($strArq), '.' . $ext)) {
                        $strArq .= '.' . $ext;
                    }

                    $mime = 'application/pdf';
                    if (function_exists('wp_check_filetype')) {
                        $ft = wp_check_filetype($file);
                        if (!empty($ft['type'])) {
                            $mime = $ft['type'];
                        }
                    }

                    nocache_headers();
                    header("Content-Description: File Transfer");
                    header("Content-Type: {$mime}");
                    header("Content-Disposition: attachment; filename=\"" . rawurlencode(basename($strArq)) . "\"; filename*=UTF-8''" . rawurlencode(basename($strArq)));
                    header("Content-Length: " . filesize($file));
                    header("Content-Transfer-Encoding: binary");

                    while (ob_get_level()) {
                        ob_end_clean();
                    }
                    readfile($file);
                    exit;
                }
            }
        }

        return $request;
    }
    add_filter('request', 'wp_publicacoes_download');
}

// Campo de setor no perfil do usuário
function show_setor_profile_field($user) {
    global $wpdb;
    $table_setor = $wpdb->prefix . 'publicacoes_setor';
    $setores = $wpdb->get_results("SELECT id, nome FROM {$table_setor} ORDER BY nome ASC");
    $setor = get_user_meta($user->ID, 'setor_de_trabalho', true);
    ?>
    <h3><?php esc_html_e('Setor', 'wp-publicacoes'); ?></h3>
    <table class="form-table">
        <tr>
            <th><label for="setor_de_trabalho"><?php esc_html_e('Setor de trabalho:', 'wp-publicacoes'); ?></label></th>
            <td>
                <?php wp_nonce_field('save_setor_profile_action', 'setor_profile_nonce'); ?>
                <select class="ms-choice" id="setor_de_trabalho" name="setor_de_trabalho">
                    <option value="">ESCOLHA -></option>
                    <?php
                    if (!empty($setores)) {
                        foreach ($setores as $item) {
                            $select = ($setor == $item->id) ? " selected='selected' " : "";
                            echo "<option value='" . esc_attr($item->id) . "'{$select}>" . esc_html($item->nome) . "</option>";
                        }
                    }
                    ?>
                </select>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'show_setor_profile_field');
add_action('edit_user_profile', 'show_setor_profile_field');

// Salva campo de setor no perfil do usuário
function save_setor_profile_field($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return false;
    }
    if (isset($_POST['setor_de_trabalho'])) {
        $val = intval($_POST['setor_de_trabalho']);
        if ($val > 0) {
            update_user_meta($user_id, 'setor_de_trabalho', $val);
        } else {
            delete_user_meta($user_id, 'setor_de_trabalho');
        }
    }
}
add_action('personal_options_update', 'save_setor_profile_field');
add_action('edit_user_profile_update', 'save_setor_profile_field');
