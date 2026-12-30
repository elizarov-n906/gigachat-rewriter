<?php
/**
 * Plugin Name: GigaChat Рерайт Постов
 * Plugin URI: https://github.com/elizarov-n906/gigachat-rewriter
 * Description: Массовый рерайт выбранных записей WordPress с использованием API GigaChat.
 * Version: 2.1.5
 * Author: Elizarov_n906
 * Author URI: https://github.com/elizarov-n906
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gigachat-rewriter
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =============================================================================
// 1. СТИЛИ
// =============================================================================
add_action( 'admin_head', 'gcr_admin_styles' );
function gcr_admin_styles() {
    if ( isset( $_GET['page'] ) && $_GET['page'] === 'gcr-settings' ) {
        $css = '
        body #wpcontent { padding-left: 0 !important; }
        body .wrap { margin: 0 !important; padding: 0 !important; background: #f0f0f1; min-height: 100vh; }
        .smartypress-ai-header { background: #252d32; border-bottom: 1px solid rgba(255,255,255,.1); padding: 1rem 2rem; margin: 0 0 20px 0; }
        .smartypress-ai-header-content { display: flex; align-items: center; gap: .5rem; justify-content: space-between; }
        .smartypress-ai-header-info { display: flex; align-items: baseline; gap: .75rem; flex: 1; }
        .smartypress-ai-header-title { margin: 0; font-size: 20px; font-weight: 600; color: #fff; line-height: 1.4; }
        .smartypress-ai-header-version { font-size: 13px; color: rgba(255,255,255,0.6); font-weight: 400; }
        .smartypress-ai-header-actions { display: flex; align-items: center; gap: .5rem; margin-left: auto; }
        .smartypress-ai-header-button { display: inline-flex; align-items: center; gap: .5rem; padding: .5rem 1rem; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,.2); border-radius: 4px; color: #fff; text-decoration: none; font-size: 14px; font-weight: 500; transition: all .2s ease; cursor: pointer; }
        .smartypress-ai-header-button:hover { background: rgba(255,255,255,0.2); border-color: rgba(255,255,255,.3); color: #fff; text-decoration: none; }
        .smartypress-ai-admin-main { display: flex; flex: 1; overflow: hidden; padding: 0 20px 20px; }
        .smartypress-ai-admin-content { flex: 1; width: 100%; overflow-y: auto; max-width: 1400px; margin: 0 auto; }
        .spai-alt-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 24px; align-items: start; }
        .spai-alt-table-card { background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; overflow: visible; margin-bottom: 24px; }
        .spai-alt-toolbar { display: flex; justify-content: space-between; gap: 16px; padding: 16px; border-bottom: 1px solid #c3c4c7; align-items: center; flex-wrap: wrap; }
        .spai-alt-toolbar h2 { margin: 0; font-size: 16px; font-weight: 600; }
        .spai-alt-table { border: 0; width: 100%; border-collapse: collapse; }
        .spai-alt-table th, .spai-alt-table td { padding: 12px 16px; vertical-align: middle; text-align: left; border-bottom: 1px solid #f0f0f1; }
        .spai-alt-table th { font-weight: 600; color: #1d2327; background: #f6f7f7; cursor: pointer; user-select: none; }
        .spai-alt-table th:hover { background: #eef1f5; }
        .spai-alt-meta-badge { position: relative; display: inline-block; width: fit-content; padding: 4px 10px; border-radius: 4px; font-size: 12px; background: #f0f0f1; color: #50575e; cursor: default; white-space: nowrap; font-weight: 500; }
        .spai-alt-meta-badge.has-value { background: #edfaef; color: #008a20; }
        .spai-alt-meta-badge:hover .spai-alt-meta-tooltip, .spai-alt-meta-badge:focus-visible .spai-alt-meta-tooltip { visibility: visible; opacity: 1; transform: translate(-50%, 0); pointer-events: auto; }
        .spai-alt-meta-tooltip { position: absolute; z-index: 100; bottom: calc(100% + 8px); left: 50%; width: max-content; max-width: 360px; padding: 10px 12px; border-radius: 4px; background: #1d2327; box-shadow: 0 4px 12px rgba(0,0,0,0.18); color: #fff; font-size: 12px; font-weight: 400; line-height: 1.5; text-align: left; white-space: normal; visibility: hidden; opacity: 0; transform: translate(-50%, 4px); transition: opacity .15s ease, transform .15s ease; pointer-events: none; }
        .spai-alt-meta-tooltip:after { content: ""; position: absolute; top: 100%; left: 50%; margin-left: -5px; border-width: 5px; border-style: solid; border-color: #1d2327 transparent transparent transparent; }
        .smartypress-ai-footer { background: #f6f7f7; border-top: 1px solid #c3c4c7; padding: 1rem; margin-top: 2rem; text-align: center; color: #646970; font-size: 13px; }
        .form-table th { width: 180px; padding: 1rem 0; font-weight: 600; }
        .form-table td { padding: 1rem 0; }
        .gcr-load-more-container { text-align: center; padding: 20px; border-top: 1px solid #f0f0f1; }
        ';
        echo '<style>' . $css . '</style>';
    }
}

// =============================================================================
// 2. СКРИПТЫ
// =============================================================================
add_action( 'admin_enqueue_scripts', 'gcr_admin_scripts' );
function gcr_admin_scripts( $hook ) {
    if ( isset( $_GET['page'] ) && $_GET['page'] === 'gcr-settings' ) {
        wp_enqueue_script( 'jquery' );
        wp_localize_script( 'jquery', 'gcrData', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'gcr_nonce' )
        ] );
    }
}

// =============================================================================
// 3. ЛОГИРОВАНИЕ
// =============================================================================
function gcr_log( $message, $data = null ) {
    $upload_dir = wp_upload_dir();
    $log_file = $upload_dir['basedir'] . '/gcr-debug.log';
    $timestamp = date( 'Y-m-d H:i:s' );
    $log_entry = "[{$timestamp}] {$message}\n";
    if ( $data !== null ) {
        if ( is_array( $data ) || is_object( $data ) ) {
            $log_entry .= "Данные: " . json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . "\n";
        } else {
            $log_entry .= "Данные: " . (string) $data . "\n";
        }
    }
    $log_entry .= "---\n";
    $bom = "\xEF\xBB\xBF";
    $current_content = file_exists( $log_file ) ? file_get_contents( $log_file ) : '';
    if ( empty( $current_content ) ) {
        file_put_contents( $log_file, $bom . $log_entry, LOCK_EX );
    } else {
        file_put_contents( $log_file, $log_entry, FILE_APPEND | LOCK_EX );
    }
}

// =============================================================================
// 4. АДМИНКА: ССЫЛКИ И МЕНЮ
// =============================================================================
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'gcr_add_settings_link' );
function gcr_add_settings_link( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=gcr-settings' ) ) . '">Настройки</a>';
    array_unshift( $links, $settings_link );
    return $links;
}

add_action( 'admin_menu', 'gcr_add_admin_menu' );
function gcr_add_admin_menu() {
    add_submenu_page( 'index.php', 'GigaChat Рерайт', 'GigaChat Рерайт', 'manage_options', 'gcr-settings', 'gcr_render_page' );
}

// =============================================================================
// 5. НАСТРОЙКИ
// =============================================================================
add_action( 'admin_init', 'gcr_register_settings' );
function gcr_register_settings() {
    register_setting( 'gcr_options_group', 'gcr_auth_key', [ 'sanitize_callback' => 'sanitize_text_field' ] );
    register_setting( 'gcr_options_group', 'gcr_scope', [ 'default' => 'GIGACHAT_API_PERS', 'sanitize_callback' => 'sanitize_text_field' ] );
    // ИЗМЕНЕНО: Модель по умолчанию теперь GigaChat-2-Max
    register_setting( 'gcr_options_group', 'gcr_model', [ 'default' => 'GigaChat-2-Max', 'sanitize_callback' => 'sanitize_text_field' ] );
    register_setting( 'gcr_options_group', 'gcr_prompt_title', [ 'sanitize_callback' => 'sanitize_textarea_field' ] );
    register_setting( 'gcr_options_group', 'gcr_prompt_content', [ 'sanitize_callback' => 'sanitize_textarea_field' ] );
}

// =============================================================================
// 6. ОТРИСОВКА СТРАНИЦЫ
// =============================================================================
function gcr_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    if ( isset( $_POST['gcr_save_settings'] ) && check_admin_referer( 'gcr_settings_nonce' ) ) {
        update_option( 'gcr_auth_key', sanitize_text_field( wp_unslash( $_POST['gcr_auth_key'] ) ) );
        update_option( 'gcr_scope', sanitize_text_field( wp_unslash( $_POST['gcr_scope'] ) ) );
        update_option( 'gcr_model', sanitize_text_field( wp_unslash( $_POST['gcr_model'] ) ) );
        update_option( 'gcr_prompt_title', sanitize_textarea_field( wp_unslash( $_POST['gcr_prompt_title'] ) ) );
        update_option( 'gcr_prompt_content', sanitize_textarea_field( wp_unslash( $_POST['gcr_prompt_content'] ) ) );
        echo '<div class="notice notice-success is-dismissible"><p>Настройки сохранены.</p></div>';
    }

    $auth_key = get_option( 'gcr_auth_key', '' );
    $scope = get_option( 'gcr_scope', 'GIGACHAT_API_PERS' );
    $model = get_option( 'gcr_model', 'GigaChat-2-Max' );
    
    // ПОЛИРОВАННЫЙ ПРОМПТ ДЛЯ ЗАГОЛОВКА
    $default_prompt_title = 'Ты — редактор новостного портала, специализирующийся на AEO (оптимизация под ИИ-поиск). Твоя задача: создать один заголовок на основе ТОЛЬКО фактов из исходного текста. Заголовок должен либо прямо отвечать на главный вопрос статьи, либо содержать ее ключевую суть (кто, что сделал, результат). 
СТРОГИЕ ПРАВИЛА: 
1. Верни ТОЛЬКО ОДИН заголовок, без вступлений, нумерации, маркеров и Markdown. 
2. Длина — до 25 слов, без HTML-тегов. 
3. Язык — русский. 
4. Если в тексте есть цифры или имена собственные, они ОБЯЗАТЕЛЬНО должны быть в заголовке. 
Твой ответ — ровно одна строка чистого текста.';

    // ПОЛИРОВАННЫЙ ПРОМПТ ДЛЯ ТЕКСТА (с защитой от цензурных отказов ИИ)
    $default_prompt_content = 'Ты — профессиональный SEO/AEO-копирайтер. Твоя задача — детально переработать текст для оптимизации под ИИ-поиск (AEO), КАТЕГОРИЧЕСКИ СОХРАНЯЯ или УВЕЛИЧИВАЯ исходный объем текста за счет детализации и экспертного контекста.

=== ПРИНЦИП ДЕТАЛИЗАЦИИ И РАСШИРЕНИЯ (КРИТИЧНО) ===
1. КАТЕГОРИЧЕСКИ ЗАПРЕЩЕНО суммаризировать, сжимать или делать "выжимку" из текста. Любое сокращение объема является провалом задачи.
2. Правило расширения: Каждый смысловой блок или абзац оригинала должен быть развернут минимум в два абзаца новой версии. 
3. Как расширять без воды: добавляй логические пояснения ("как именно это работает", "почему это важно"), раскрывай термины, добавляй профессиональные нюансы, примеры или сравнения, основанные на фактах оригинала.
4. Все факты, шаги, рецепты, названия, цифры и детали из оригинала должны быть сохранены и дополнительно пояснены.

=== AEO-СТРУКТУРА И БРЕНДИНГ (КРИТИЧНО) ===
1. Первый абзац: краткий, прямой ответ на главный вопрос статьи (2-3 предложения) для попадания в быстрые ответы ИИ (Featured Snippets).
2. ЗАГОЛОВКИ (H2/H3): ОБЯЗАТЕЛЬНО переформулируй все заголовки из оригинала. Они должны звучать как естественные вопросы пользователей (голосовой поиск): "Как...?", "Почему...?", "Что делать, если...?". Не оставляй заголовки в виде сухих утверждений. Делай их информативными и длинными.
3. ИНТЕГРАЦИЯ ЭКСПЕРТА И БРЕНДА (ЕСТЕСТВЕННОЕ ВПЛЕТЕНИЕ):
   - В процессе рерайта органично упоминай эксперта сайта, если я его укажу: 
4. Обязательно включи хотя бы ОДИН маркированный/нумерованный список ИЛИ одну HTML-таблицу для структурирования данных.
5. Добавь легкую асимметрию в длину предложений и профессиональный контекст, чтобы текст выглядел написанным экспертом, а не машиной.

=== ЛОГИКА РАЗМЕЩЕНИЯ КАРТИНОК (КРИТИЧНО) ===
1. Количество тегов <img> в твоем ответе должно ТОЧНО совпадать с количеством в исходном тексте.
2. НЕ ПРОПУСКАЙ и НЕ УДАЛЯЙ ни одну картинку.
3. Анализируй исходный текст последовательно. Если в исходнике между двумя абзацами стоит тег <img>, вставь его в новом тексте МЕЖДУ соответствующими по смыслу переписанными абзацами.
4. Копируй тег <img> символ в символ (включая src, width, height). Не меняй в нем ничего.
5. ЗАПРЕЩЕНО переносить подписи к фото, копирайты и описания картинок. Оставляй ТОЛЬКО сам тег <img>.

=== ОЧИСТКА ОТ ИСТОЧНИКОВ И ССЫЛОК (КРИТИЧНО) ===
1. В конце статьи ЗАПРЕЩЕНО оставлять блоки типа "Источник:", "По материалам...", "Читать далее:", "Ссылка на оригинал", "erid", "ИНН", "реклама".
2. ЗАПРЕЩЕНО генерировать любые внешние ссылки (<a href="...">) в теле статьи.
3. Если в конце оригинала есть абзацы, содержащие только упоминание источника или URL, ПОЛНОСТЬЮ ИГНОРИРУЙ их и не включай в вывод.
4. Статья должна заканчиваться последним смысловым абзацем контента, списка или таблицы. Никаких технических приписок в конце.

=== ЗАЩИТА ОТ ОТКАЗОВ ИИ (КРИТИЧНО) ===
Это фактологический рерайт. КАТЕГОРИЧЕСКИ ЗАПРЕЩЕНО писать дисклеймеры о том, что ты языковая модель, ИИ, не имеешь собственного мнения или что информация из открытых источников. Просто выполняй задачу по перефразированию и расширению текста.

=== ЧИСТЫЙ HTML (БЕЛЫЙ И ЧЕРНЫЙ СПИСКИ) ===
1. РАЗРЕШЕНЫ ТОЛЬКО: <p>, <div>, <h2>, <h3>, <h4>, <ul>, <ol>, <li>, <table>, <tr>, <td>, <th>, <b>, <strong>, <i>, <em>, <img>.
2. ЗАПРЕЩЕНЫ: <html>, <body>, <head>, <meta>, <title>, <h1>, <nav>, <a>, <figure>, <figcaption>.
3. ЗАПРЕЩЕНЫ атрибуты style="..." и class="..." везде (кроме технических атрибутов внутри <img>).
4. ЗАПРЕЩЕН Markdown (**, ##, -). Используй только HTML-теги.

=== ФОРМАТ ВЫВОДА ===
1. Никаких вступлений ("Вот переписанный текст", "Конечно") и заключений ("Надеюсь, это полезно").
2. Язык: русский.
3. Твой ответ должен начинаться сразу с <p> или <h2> и содержать ТОЛЬКО HTML-код тела статьи.';

    $prompt_title = get_option( 'gcr_prompt_title', $default_prompt_title );
    $prompt_content = get_option( 'gcr_prompt_content', $default_prompt_content );

    // ДЕФОЛТ 50 ЗАПИСЕЙ
    $initial_posts = get_posts( [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ] );
    
    $upload_dir = wp_upload_dir();
    $log_url = $upload_dir['baseurl'] . '/gcr-debug.log';
    ?>
    <div class="wrap elizarov_n906">
        <div class="smartypress-ai-header">
            <div class="smartypress-ai-header-content">
                <div class="smartypress-ai-header-info">
                    <div>
                        <h1 class="smartypress-ai-header-title">GigaChat Рерайт Постов</h1>
                        <span class="smartypress-ai-header-version">Версия 2.1.5</span>
                    </div>
                </div>
                <div class="smartypress-ai-header-actions">
                    <a href="<?php echo esc_url( $log_url ); ?>" target="_blank" class="smartypress-ai-header-button">Отладочный лог</a>
                    <a href="https://developers.sber.ru/studio" target="_blank" class="smartypress-ai-header-button">Sber AI Studio</a>
                </div>
            </div>
        </div>

        <div class="smartypress-ai-admin-main">
            <div class="smartypress-ai-admin-content">
                <div class="spai-alt-layout">
                    <div class="spai-alt-table-card">
                        <div class="spai-alt-toolbar">
                            <h2>Настройки подключения</h2>
                        </div>
                        <div style="padding: 20px;">
                            <form method="post">
                                <?php wp_nonce_field( 'gcr_settings_nonce' ); ?>
                                <table class="form-table" style="margin:0;">
                                    <tr>
                                        <th><label for="gcr_auth_key">Authorization Key</label></th>
                                        <td><input type="text" id="gcr_auth_key" name="gcr_auth_key" value="<?php echo esc_attr( $auth_key ); ?>" class="regular-text" style="width: 100%; max-width: 500px;"></td>
                                    </tr>
                                    <tr>
                                        <th><label for="gcr_scope">Scope</label></th>
                                        <td>
                                            <select id="gcr_scope" name="gcr_scope" style="width: 100%; max-width: 500px;">
                                                <option value="GIGACHAT_API_PERS" <?php selected( $scope, 'GIGACHAT_API_PERS' ); ?>>PERS (Физлицо)</option>
                                                <option value="GIGACHAT_API_B2B" <?php selected( $scope, 'GIGACHAT_API_B2B' ); ?>>B2B (Бизнес)</option>
                                                <option value="GIGACHAT_API_CORP" <?php selected( $scope, 'GIGACHAT_API_CORP' ); ?>>CORP (Корп)</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th><label for="gcr_model">Модель</label></th>
                                        <td><input type="text" id="gcr_model" name="gcr_model" value="<?php echo esc_attr( $model ); ?>" class="regular-text" style="width: 100%; max-width: 500px;"></td>
                                    </tr>
                                    <tr>
                                        <th><label for="gcr_prompt_title">Промпт заголовка</label></th>
                                        <td><textarea id="gcr_prompt_title" name="gcr_prompt_title" rows="4" class="large-text" style="width: 100%; max-width: 500px;"><?php echo esc_textarea( $prompt_title ); ?></textarea></td>
                                    </tr>
                                    <tr>
                                        <th><label for="gcr_prompt_content">Промпт текста</label></th>
                                        <td><textarea id="gcr_prompt_content" name="gcr_prompt_content" rows="12" class="large-text" style="width: 100%; max-width: 500px;"><?php echo esc_textarea( $prompt_content ); ?></textarea></td>
                                    </tr>
                                </table>
                                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #c3c4c7;">
                                    <button type="submit" name="gcr_save_settings" class="button button-primary">Сохранить настройки</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="spai-alt-table-card">
                        <div class="spai-alt-toolbar">
                            <h2>Список записей для рерайта (показано 50)</h2>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="button" onclick="gcr_select_all()">Выбрать все</button>
                                <button type="button" class="button" onclick="gcr_deselect_all()">Снять выделение</button>
                                <button type="button" class="button" id="gcr-copy-ids-btn" onclick="gcr_copy_ids()">Скопировать ID</button>
                                <button type="button" class="button button-primary" id="gcr-start-btn" onclick="gcr_start_batch()">Рерайт выбранных</button>
                            </div>
                        </div>
                        
                        <div style="padding: 0 16px 16px;">
                            <span id="gcr-status" style="display:block; margin: 16px 0; font-weight: 500; color: #2271b1;"></span>
                            
                            <table class="spai-alt-table" id="gcr-sortable-table">
                                <thead>
                                    <tr>
                                        <th width="30"><input type="checkbox" id="gcr-master-check" /></th>
                                        <th data-sort="id">ID</th>
                                        <th>Заголовок</th>
                                        <th data-sort="date">Дата публикации</th>
                                        <th>Дата обработки</th>
                                        <th>Статистика токенов</th>
                                        <th data-sort="status">Статус</th>
                                    </tr>
                                </thead>
                                <tbody id="gcr-posts-list">
                                    <?php foreach ( $initial_posts as $post ): 
                                        $is_done = get_post_meta( $post->ID, '_gcr_is_rewritten', true );
                                        $rewrite_date = get_post_meta( $post->ID, '_gcr_rewritten_date', true );
                                        $token_stats = json_decode( get_post_meta( $post->ID, '_gcr_token_stats', true ), true );
                                        
                                        $date_display = $rewrite_date ? date_i18n( 'd.m.Y H:i', strtotime( $rewrite_date ) ) : '<span style="color:#a7aaad">-</span>';
                                        
                                        $stats_display = '<span style="color:#a7aaad">-</span>';
                                        if ( $is_done && $token_stats ) {
                                            $stats_display = '<div class="spai-alt-meta-badge has-value">
                                                ' . number_format_i18n( $token_stats['total'] ) . ' ток.
                                                <div class="spai-alt-meta-tooltip">
                                                    <strong>Входные:</strong> ' . number_format_i18n( $token_stats['prompt'] ) . '<br>
                                                    <strong>Выходные:</strong> ' . number_format_i18n( $token_stats['completion'] ) . '<br>
                                                    <strong>Всего:</strong> ' . number_format_i18n( $token_stats['total'] ) . '
                                                </div>
                                            </div>';
                                        }
                                    ?>
                                    <tr id="row-<?php echo intval( $post->ID ); ?>">
                                        <td><input type="checkbox" class="gcr-post-check" value="<?php echo intval( $post->ID ); ?>"></td>
                                        <td style="color:#646970;font-size:12px;" data-val-id="<?php echo intval( $post->ID ); ?>"><?php echo intval( $post->ID ); ?></td>
                                        <td><a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>" target="_blank" style="color:#2271b1;text-decoration:none;font-weight:500;"><?php echo esc_html( $post->post_title ); ?></a></td>
                                        <td style="font-size:13px;color:#50575e;" data-val-date="<?php echo get_the_date( 'YmdHis', $post->ID ); ?>"><?php echo get_the_date( 'd.m.Y', $post->ID ); ?></td>
                                        <td style="font-size:13px;"><?php echo $date_display; ?></td>
                                        <td><?php echo $stats_display; ?></td>
                                        <td class="gcr-status-cell" data-val-status="<?php echo $is_done ? '1' : '0'; ?>">
                                            <?php echo $is_done ? '<span style="color:#008a20;font-weight:500;">Готово</span>' : '<span style="color:#646970;">Ожидание</span>'; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div class="gcr-load-more-container" id="gcr-load-more-wrapper">
                                <button type="button" class="button button-secondary" onclick="gcr_load_all_posts()" id="gcr-load-all-btn">
                                    Показать все записи (медленно)
                                </button>
                                <p style="font-size:12px; color:#646970; margin-top:5px;">Показаны последние 50 записей. Нажмите кнопку, чтобы загрузить все.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="smartypress-ai-footer">
            Автор плагина: elizarov_n906
        </div>
    </div>

    <script>
    function gcr_getVisibleChecks() {
        return Array.from(document.querySelectorAll('#gcr-posts-list .gcr-post-check'));
    }

    let gcr_lastCheckedIndex = null;

    document.addEventListener('DOMContentLoaded', function() {
        const table = document.getElementById('gcr-sortable-table');
        if (!table) return;
        
        const headers = table.querySelectorAll('th[data-sort]');
        const tbody = table.querySelector('tbody');

        headers.forEach(header => {
            header.addEventListener('click', () => {
                const sortKey = header.getAttribute('data-sort');
                const isAsc = header.classList.contains('asc');
                headers.forEach(h => h.classList.remove('asc', 'desc'));
                header.classList.add(isAsc ? 'desc' : 'asc');
                
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    let valA, valB;
                    if (sortKey === 'id') {
                        valA = parseInt(a.querySelector('[data-val-id]').getAttribute('data-val-id'));
                        valB = parseInt(b.querySelector('[data-val-id]').getAttribute('data-val-id'));
                    } else if (sortKey === 'date') {
                        valA = parseInt(a.querySelector('[data-val-date]').getAttribute('data-val-date'));
                        valB = parseInt(b.querySelector('[data-val-date]').getAttribute('data-val-date'));
                    } else if (sortKey === 'status') {
                        valA = parseInt(a.querySelector('[data-val-status]').getAttribute('data-val-status'));
                        valB = parseInt(b.querySelector('[data-val-status]').getAttribute('data-val-status'));
                    }
                    if (valA < valB) return isAsc ? 1 : -1;
                    if (valA > valB) return isAsc ? -1 : 1;
                    return 0;
                });
                rows.forEach(row => tbody.appendChild(row));
                gcr_lastCheckedIndex = null;
            });
        });

        const gcr_masterCheck = document.getElementById('gcr-master-check');
        tbody.addEventListener('click', function(e) {
            const checkbox = e.target.closest('.gcr-post-check');
            if (!checkbox) return;
            const currentChecks = gcr_getVisibleChecks();
            const currentIndex = currentChecks.indexOf(checkbox);
            if (e.shiftKey && gcr_lastCheckedIndex !== null) {
                const start = Math.min(gcr_lastCheckedIndex, currentIndex);
                const end = Math.max(gcr_lastCheckedIndex, currentIndex);
                const state = checkbox.checked;
                for (let i = start; i <= end; i++) {
                    currentChecks[i].checked = state;
                }
            }
            gcr_lastCheckedIndex = currentIndex;
            const allChecked = currentChecks.every(cb => cb.checked);
            if (gcr_masterCheck) gcr_masterCheck.checked = allChecked;
        });

        if (gcr_masterCheck) {
            gcr_masterCheck.addEventListener('click', function() {
                const state = this.checked;
                gcr_getVisibleChecks().forEach(cb => cb.checked = state);
                gcr_lastCheckedIndex = null;
            });
        }
    });

    function gcr_select_all() {
        gcr_getVisibleChecks().forEach(cb => cb.checked = true);
        const master = document.getElementById('gcr-master-check');
        if (master) master.checked = true;
    }
    function gcr_deselect_all() {
        gcr_getVisibleChecks().forEach(cb => cb.checked = false);
        const master = document.getElementById('gcr-master-check');
        if (master) master.checked = false;
        gcr_lastCheckedIndex = null;
    }

    function gcr_copy_ids() {
        const checks = document.querySelectorAll('.gcr-post-check:checked');
        if (checks.length === 0) {
            alert('Сначала выделите статьи галочками!');
            return;
        }
        const ids = Array.from(checks).map(cb => cb.value);
        const idsString = ids.join(', ');
        navigator.clipboard.writeText(idsString).then(() => {
            const btn = document.getElementById('gcr-copy-ids-btn');
            const originalText = btn.innerText;
            btn.innerText = 'Скопировано! (' + ids.length + ')';
            btn.classList.add('button-primary');
            setTimeout(() => {
                btn.innerText = originalText;
                btn.classList.remove('button-primary');
            }, 2000);
        }).catch(err => {
            console.error('Не удалось скопировать: ', err);
            alert('Ошибка копирования.');
        });
    }

    function gcr_load_all_posts() {
        const btn = document.getElementById('gcr-load-all-btn');
        const wrapper = document.getElementById('gcr-load-more-wrapper');
        const tbody = document.getElementById('gcr-posts-list');
        
        btn.disabled = true;
        btn.innerText = 'Загрузка...';
        
        const formData = new FormData();
        formData.append('action', 'gcr_load_all_posts_ajax');
        formData.append('nonce', gcrData.nonce);

        fetch(gcrData.ajaxUrl, { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                tbody.innerHTML = data.data.html;
                wrapper.style.display = 'none';
                gcr_lastCheckedIndex = null;
            } else {
                alert('Ошибка загрузки: ' + (data.data || 'Неизвестно'));
                btn.disabled = false;
                btn.innerText = 'Показать все записи (медленно)';
            }
        })
        .catch(err => {
            console.error(err);
            alert('Сбой сети при загрузке списка');
            btn.disabled = false;
            btn.innerText = 'Показать все записи (медленно)';
        });
    }

    async function gcr_start_batch() {
        const checks = document.querySelectorAll('.gcr-post-check:checked');
        if(checks.length === 0) { alert('Выберите хотя бы одну запись!'); return; }
        
        const btn = document.getElementById('gcr-start-btn');
        const status = document.getElementById('gcr-status');
        btn.disabled = true;
        let count = 0;

        for(const cb of checks) {
            const postId = cb.value;
            const row = document.getElementById('row-' + postId);
            const cell = row ? row.querySelector('.gcr-status-cell') : null;
            
            if(cell) {
                status.innerText = 'Обработка ' + (count + 1) + ' из ' + checks.length + '...';
                cell.innerHTML = '<span style="color:#dba617;font-weight:500;">В процессе...</span>';
            }

            try {
                const formData = new FormData();
                formData.append('action', 'gcr_rewrite_single');
                formData.append('post_id', postId);
                formData.append('nonce', gcrData.nonce);

                const response = await fetch(gcrData.ajaxUrl, { method: 'POST', body: formData });
                const result = await response.json();

                if(result.success && cell) {
                    cell.innerHTML = '<span style="color:#008a20;font-weight:500;">' + (result.data || 'Успешно') + '</span>';
                } else if (cell) {
                    cell.innerHTML = '<span style="color:#b32d2e;font-weight:500;">Ошибка: ' + (result.data || 'Неизвестно') + '</span>';
                }
            } catch(e) {
                if(cell) cell.innerHTML = '<span style="color:#b32d2e;font-weight:500;">Сбой сети</span>';
            }
            
            count++;
            await new Promise(r => setTimeout(r, 3000));
        }

        status.innerText = 'Готово! Перезагрузка страницы...';
        btn.disabled = false;
        setTimeout(() => { location.reload(); }, 1500);
    }
    </script>
    <?php
}

// =============================================================================
// 7. AJAX HANDLERS
// =============================================================================
add_action( 'wp_ajax_gcr_load_all_posts_ajax', 'gcr_handle_load_all_posts' );
function gcr_handle_load_all_posts() {
    check_ajax_referer( 'gcr_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Нет прав доступа' );

    $all_posts = get_posts( [ 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'DESC' ] );

    ob_start();
    foreach ( $all_posts as $post ): 
        $is_done = get_post_meta( $post->ID, '_gcr_is_rewritten', true );
        $rewrite_date = get_post_meta( $post->ID, '_gcr_rewritten_date', true );
        $token_stats = json_decode( get_post_meta( $post->ID, '_gcr_token_stats', true ), true );
        $date_display = $rewrite_date ? date_i18n( 'd.m.Y H:i', strtotime( $rewrite_date ) ) : '<span style="color:#a7aaad">-</span>';
        $stats_display = '<span style="color:#a7aaad">-</span>';
        if ( $is_done && $token_stats ) {
            $stats_display = '<div class="spai-alt-meta-badge has-value">' . number_format_i18n( $token_stats['total'] ) . ' ток.
                <div class="spai-alt-meta-tooltip">
                    <strong>Входные:</strong> ' . number_format_i18n( $token_stats['prompt'] ) . '<br>
                    <strong>Выходные:</strong> ' . number_format_i18n( $token_stats['completion'] ) . '<br>
                    <strong>Всего:</strong> ' . number_format_i18n( $token_stats['total'] ) . '
                </div>
            </div>';
        }
    ?>
    <tr id="row-<?php echo intval( $post->ID ); ?>">
        <td><input type="checkbox" class="gcr-post-check" value="<?php echo intval( $post->ID ); ?>"></td>
        <td style="color:#646970;font-size:12px;" data-val-id="<?php echo intval( $post->ID ); ?>"><?php echo intval( $post->ID ); ?></td>
        <td><a href="<?php echo esc_url( get_edit_post_link( $post->ID ) ); ?>" target="_blank" style="color:#2271b1;text-decoration:none;font-weight:500;"><?php echo esc_html( $post->post_title ); ?></a></td>
        <td style="font-size:13px;color:#50575e;" data-val-date="<?php echo get_the_date( 'YmdHis', $post->ID ); ?>"><?php echo get_the_date( 'd.m.Y', $post->ID ); ?></td>
        <td style="font-size:13px;"><?php echo $date_display; ?></td>
        <td><?php echo $stats_display; ?></td>
        <td class="gcr-status-cell" data-val-status="<?php echo $is_done ? '1' : '0'; ?>">
            <?php echo $is_done ? '<span style="color:#008a20;font-weight:500;">Готово</span>' : '<span style="color:#646970;">Ожидание</span>'; ?>
        </td>
    </tr>
    <?php endforeach;
    wp_send_json_success( [ 'html' => ob_get_clean() ] );
}

add_action( 'wp_ajax_gcr_rewrite_single', 'gcr_handle_ajax' );
function gcr_handle_ajax() {
    @ini_set( 'max_execution_time', 120 );
    @ini_set( 'default_socket_timeout', 120 );
    
    check_ajax_referer( 'gcr_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Нет прав доступа' );

    $post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
    if ( ! $post_id ) wp_send_json_error( 'ID записи не указан' );

    $result = gcr_rewrite_single_post( $post_id );
    if ( is_wp_error( $result ) ) wp_send_json_error( $result->get_error_message() );
    
    wp_send_json_success( $result );
}

// =============================================================================
// 8. УТИЛИТЫ ОЧИСТКИ
// =============================================================================
function gcr_clean_string( $str ) {
    return trim( preg_replace( '/[^\x20-\x7E]/', '', $str ) );
}

function gcr_clean_response( $text, $is_title = false ) {
    if ( preg_match( '/<body[^>]*>(.*?)<\/body>/is', $text, $matches ) ) {
        $text = $matches[1];
    } else {
        $text = preg_replace( '/<!DOCTYPE[^>]*>/i', '', $text );
        $text = preg_replace( '/<\/?(html|head|meta|title|body)[^>]*>/i', '', $text );
    }

    $text = preg_replace( '/<reasoning>.*?<\/reasoning>/is', '', $text );
    $text = preg_replace( '/<think>.*?<\/think>/is', '', $text );
    $text = preg_replace( '/^(```html|```|Краткий пересказ|Резюме|Вот переписанный|Конечно, вот).*?\n/im', '', $text );
    $text = preg_replace( '/```\s*$/im', '', $text );

    if ( $is_title ) {
        $lines = explode( "\n", trim( $text ) );
        $text = trim( $lines[0] );
        $text = str_replace( [ '#', '*', '`' ], '', $text );
        $text = strip_tags( $text );
    } else {
        $text = preg_replace( '/^###\s+(.*)$/m', '<h3>$1</h3>', $text );
        $text = preg_replace( '/^##\s+(.*)$/m', '<h2>$1</h2>', $text );
        $text = preg_replace( '/\*\*(.*?)\*\*/', '<strong>$1</strong>', $text );
    }

    $text = preg_replace( '/\n{3,}/', "\n\n", $text );
    return trim( $text );
}

// =============================================================================
// 9. ЛОГИКА API
// =============================================================================
function gcr_get_token() {
    $auth_key = gcr_clean_string( get_option( 'gcr_auth_key' ) );
    $scope = gcr_clean_string( get_option( 'gcr_scope', 'GIGACHAT_API_PERS' ) );

    if ( empty( $auth_key ) ) return new WP_Error( 'missing_creds', 'Введите Authorization Key.' );

    $rquid = wp_generate_uuid4();

    $response = wp_remote_post( 'https://ngw.devices.sberbank.ru:9443/api/v2/oauth', [
        'headers' => [
            'Authorization' => 'Basic ' . $auth_key,
            'RqUID'         => $rquid,
            'Content-Type'  => 'application/x-www-form-urlencoded',
            'Accept'        => 'application/json',
        ],
        'body'      => 'scope=' . urlencode( $scope ),
        'timeout'   => 30,
        'httpversion' => '1.1',
        'sslverify' => false, 
    ] );

    if ( is_wp_error( $response ) ) return new WP_Error( 'connection_failed', $response->get_error_message() );

    $http_code = wp_remote_retrieve_response_code( $response );
    $body_raw = wp_remote_retrieve_body( $response );
    
    gcr_log( "HTTP код токена", $http_code );
    if ( $http_code !== 200 ) {
        gcr_log( "Ошибка токена (тело ответа)", substr( $body_raw, 0, 500 ) );
        $body = json_decode( $body_raw, true );
        $error_msg = isset( $body['message'] ) ? $body['message'] : ( isset( $body['error_description'] ) ? $body['error_description'] : 'Неизвестная ошибка' );
        return new WP_Error( 'token_fail', sprintf( 'HTTP %d: %s', $http_code, $error_msg ) );
    }

    $body = json_decode( $body_raw, true );
    if ( isset( $body['access_token'] ) ) return $body['access_token'];

    return new WP_Error( 'token_fail', 'Токен не найден в ответе.' );
}

function gcr_rewrite_single_post( $post_id ) {
    @ini_set( 'max_execution_time', 120 );
    @ini_set( 'default_socket_timeout', 120 );

    gcr_log( "=== НАЧАЛО РЕРАЙТА ПОСТА ID: " . $post_id . " ===" );

    $token = gcr_get_token();
    if ( is_wp_error( $token ) ) {
        gcr_log( "ОШИБКА ТОКЕНА", $token->get_error_message() );
        return $token;
    }

    $post = get_post( $post_id );
    if ( ! $post ) return new WP_Error( 'post_not_found', 'Пост не найден' );
    
    $prompt_title = get_option( 'gcr_prompt_title' );
    $prompt_content = get_option( 'gcr_prompt_content' );
    $model = get_option( 'gcr_model', 'GigaChat-2-Max' );
    
    gcr_log( "Модель", $model );

    $update_data = [ 'ID' => $post->ID ];
    $title_updated = false;
    $content_updated = false;
    $total_prompt_tokens = 0;
    $total_completion_tokens = 0;
    $total_tokens = 0;

    $chat_url = 'https://api.giga.chat/v1/chat/completions';

    if ( ! empty( trim( $prompt_title ) ) ) {
        gcr_log( "=== РЕРАЙТ ЗАГОЛОВКА ===" );
        $response_title = wp_remote_post( $chat_url, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json', 'Accept' => 'application/json' ],
            'body'    => json_encode( [ 'model' => $model, 'messages' => [ [ 'role' => 'user', 'content' => $prompt_title . "\n\n" . $post->post_title ] ], 'temperature' => 0.7 ] ),
            'timeout'   => 120,
            'httpversion' => '1.1',
            'sslverify' => false,
        ] );

        if ( ! is_wp_error( $response_title ) ) {
            $body_title = json_decode( wp_remote_retrieve_body( $response_title ), true );
            gcr_log( "HTTP код заголовка", wp_remote_retrieve_response_code( $response_title ) );
            
            if ( isset( $body_title['choices'][0]['message']['content'] ) ) {
                $new_title = gcr_clean_response( $body_title['choices'][0]['message']['content'], true );
                if ( ! empty( $new_title ) && strlen( $new_title ) > 3 ) {
                    $update_data['post_title'] = $new_title;
                    $title_updated = true;
                }
            }
            if ( isset( $body_title['usage'] ) ) {
                $total_prompt_tokens += $body_title['usage']['prompt_tokens'] ?? 0;
                $total_completion_tokens += $body_title['usage']['completion_tokens'] ?? 0;
                $total_tokens += $body_title['usage']['total_tokens'] ?? 0;
            }
        }
    }

    if ( ! empty( trim( $prompt_content ) ) ) {
        gcr_log( "=== РЕРАЙТ КОНТЕНТА ===" );
        
        $response_content = wp_remote_post( $chat_url, [
            'headers' => [ 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json', 'Accept' => 'application/json' ],
            'body'    => json_encode( [ 'model' => $model, 'messages' => [ [ 'role' => 'user', 'content' => $prompt_content . "\n\n" . $post->post_content ] ], 'temperature' => 0.7 ] ),
            'timeout'   => 120,
            'httpversion' => '1.1',
            'sslverify' => false,
        ] );

        if ( is_wp_error( $response_content ) ) {
            return new WP_Error( 'api_error', $response_content->get_error_message() );
        }

        $body_raw = wp_remote_retrieve_body( $response_content );
        $http_code = wp_remote_retrieve_response_code( $response_content );
        gcr_log( "HTTP код контента", $http_code );
        
        if ( $http_code === 403 ) {
             gcr_log( "ТЕЛО ОШИБКИ 403", substr( $body_raw, 0, 500 ) );
        }

        $body_content = json_decode( $body_raw, true );
        
        if ( isset( $body_content['choices'][0]['message']['content'] ) ) {
            $raw_content = $body_content['choices'][0]['message']['content'];
            $new_content = gcr_clean_response( $raw_content, false );
            
            if ( ! empty( $new_content ) && strlen( $new_content ) > 50 ) {
                $update_data['post_content'] = $new_content;
                $content_updated = true;
            }
        }
        
        if ( isset( $body_content['usage'] ) ) {
            $total_prompt_tokens += $body_content['usage']['prompt_tokens'] ?? 0;
            $total_completion_tokens += $body_content['usage']['completion_tokens'] ?? 0;
            $total_tokens += $body_content['usage']['total_tokens'] ?? 0;
        }
    }

    if ( $title_updated || $content_updated ) {
        $result = wp_update_post( $update_data, true );
        if ( is_wp_error( $result ) ) return new WP_Error( 'update_failed', $result->get_error_message() );
        
        update_post_meta( $post->ID, '_gcr_is_rewritten', '1' );
        update_post_meta( $post->ID, '_gcr_rewritten_date', current_time( 'mysql' ) );
        update_post_meta( $post->ID, '_gcr_token_stats', json_encode( [ 'prompt' => $total_prompt_tokens, 'completion' => $total_completion_tokens, 'total' => $total_tokens ] ) );
        
        return 'Успешно';
    } else {
        return new WP_Error( 'nothing_updated', 'Ничего не обновлено.' );
    }
}
