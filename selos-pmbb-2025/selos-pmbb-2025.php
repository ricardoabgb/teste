<?php
/**
 * Plugin Name: Selos PMBB 2025
 * Description: Formulário inteligente para categorias de Sustentabilidade, Responsabilidade Social e Governança e Inovação.
 * Version: 1.0.0
 * Author: ChatGPT Codex
 * Text Domain: selos-pmbb-2025
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Selos_PMBB_2025_Plugin')) {
    class Selos_PMBB_2025_Plugin
    {
        public const VERSION = '1.0.0';
        public const SLUG = 'selos-pmbb-2025';
        public const SHORTCODE = 'selos_pmbb_form';
        public const OPTION_KEY = 'selos_pmbb_questions';
        public const POST_TYPE = 'selos_pmbb_entry';

        /**
         * Singleton instance.
         *
         * @var Selos_PMBB_2025_Plugin|null
         */
        private static $instance = null;

        /**
         * Stores submission feedback to show after posting the form.
         *
         * @var array|null
         */
        private $submission_feedback = null;

        /**
         * Retrieve the singleton instance.
         */
        public static function get_instance()
        {
            if (null === self::$instance) {
                self::$instance = new self();
            }

            return self::$instance;
        }

        private function __construct()
        {
            add_action('init', [$this, 'register_entry_post_type']);
            add_action('init', [$this, 'handle_public_form'], 20);
            add_action('admin_menu', [$this, 'register_admin_page']);
            add_action('admin_init', [$this, 'handle_admin_form']);
            add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
            add_action('wp_enqueue_scripts', [$this, 'enqueue_front_assets']);
            add_shortcode(self::SHORTCODE, [$this, 'render_form']);
        }

        /**
         * Returns the questionnaire categories.
         *
         * @return array<string, string>
         */
        public function get_categories()
        {
            return [
                'sustentabilidade' => __('Sustentabilidade', 'selos-pmbb-2025'),
                'responsabilidade_social' => __('Responsabilidade Social', 'selos-pmbb-2025'),
                'governanca_inovacao' => __('Governança e Inovação', 'selos-pmbb-2025'),
            ];
        }

        /**
         * Return the business categories for the select field.
         *
         * @return string[]
         */
        public function get_business_categories()
        {
            return ['Posto Urbano', 'Posto de Rodovia', 'Posto Temático', 'Loja de Conveniência'];
        }

        /**
         * Retrieve stored questions from options.
         *
         * @return array<string, array<int, array<string, string>>>
         */
        public function get_questions()
        {
            $questions = get_option(self::OPTION_KEY, []);

            $defaults = [];
            foreach ($this->get_categories() as $key => $label) {
                $defaults[$key] = [];
            }

            if (!is_array($questions)) {
                $questions = [];
            }

            $questions = wp_parse_args($questions, $defaults);

            foreach ($questions as $category => &$items) {
                if (!is_array($items)) {
                    $items = [];
                    continue;
                }

                foreach ($items as $index => &$data) {
                    if (!is_array($data)) {
                        $data = [];
                    }

                    $data = wp_parse_args(
                        $data,
                        [
                            'question' => '',
                            'document' => '',
                        ]
                    );

                    $data['question'] = wp_kses_post($data['question']);
                    $data['document'] = wp_kses_post($data['document']);
                }
            }

            return $questions;
        }

        /**
         * Register the custom post type used to store submissions.
         */
        public function register_entry_post_type()
        {
            $labels = [
                'name' => __('Respostas do Formulário', 'selos-pmbb-2025'),
                'singular_name' => __('Resposta do Formulário', 'selos-pmbb-2025'),
                'menu_name' => __('Respostas do Formulário', 'selos-pmbb-2025'),
                'add_new_item' => __('Adicionar nova resposta', 'selos-pmbb-2025'),
                'edit_item' => __('Editar resposta', 'selos-pmbb-2025'),
                'view_item' => __('Ver resposta', 'selos-pmbb-2025'),
                'search_items' => __('Buscar respostas', 'selos-pmbb-2025'),
                'not_found' => __('Nenhuma resposta encontrada', 'selos-pmbb-2025'),
            ];

            $args = [
                'labels' => $labels,
                'public' => false,
                'publicly_queryable' => false,
                'show_ui' => true,
                'show_in_menu' => false,
                'supports' => ['title'],
                'capability_type' => 'post',
                'capabilities' => [
                    'create_posts' => 'manage_options',
                ],
                'map_meta_cap' => true,
            ];

            register_post_type(self::POST_TYPE, $args);
        }

        /**
         * Register the admin menu entry for configuring the form.
         */
        public function register_admin_page()
        {
            add_menu_page(
                __('Formulário Inteligente', 'selos-pmbb-2025'),
                __('Formulário Inteligente', 'selos-pmbb-2025'),
                'manage_options',
                self::SLUG,
                [$this, 'render_admin_page'],
                'dashicons-feedback',
                30
            );

            add_submenu_page(
                self::SLUG,
                __('Respostas', 'selos-pmbb-2025'),
                __('Respostas', 'selos-pmbb-2025'),
                'manage_options',
                'edit.php?post_type=' . self::POST_TYPE
            );
        }

        /**
         * Handle admin question saving.
         */
        public function handle_admin_form()
        {
            if (!isset($_POST['selos_pmbb_questions_nonce'])) {
                return;
            }

            if (!current_user_can('manage_options')) {
                return;
            }

            check_admin_referer('selos_pmbb_questions_save', 'selos_pmbb_questions_nonce');

            $raw_questions = isset($_POST['questions']) ? wp_unslash($_POST['questions']) : [];
            $sanitized = [];

            foreach ($this->get_categories() as $category_key => $category_label) {
                $sanitized[$category_key] = [];
                if (!isset($raw_questions[$category_key]) || !is_array($raw_questions[$category_key])) {
                    continue;
                }

                foreach ($raw_questions[$category_key] as $index => $data) {
                    if (!is_array($data)) {
                        continue;
                    }

                    $question_text = isset($data['question']) ? sanitize_textarea_field($data['question']) : '';
                    $document_text = isset($data['document']) ? sanitize_textarea_field($data['document']) : '';

                    if ('' === $question_text && '' === $document_text) {
                        continue;
                    }

                    $sanitized[$category_key][] = [
                        'question' => $question_text,
                        'document' => $document_text,
                    ];
                }
            }

            update_option(self::OPTION_KEY, $sanitized);

            $redirect_url = add_query_arg(
                ['page' => self::SLUG, 'selos_pmbb_saved' => '1'],
                admin_url('admin.php')
            );

            wp_safe_redirect($redirect_url);
            exit;
        }

        /**
         * Enqueue admin styles and scripts.
         */
        public function enqueue_admin_assets($hook)
        {
            if ('toplevel_page_' . self::SLUG !== $hook) {
                return;
            }

            wp_enqueue_style(
                'selos-pmbb-admin',
                plugins_url('assets/admin.css', __FILE__),
                [],
                self::VERSION
            );

            wp_enqueue_script(
                'selos-pmbb-admin',
                plugins_url('assets/admin.js', __FILE__),
                ['jquery'],
                self::VERSION,
                true
            );

            wp_localize_script(
                'selos-pmbb-admin',
                'SelosPMBBFormData',
                [
                    'addLabel' => __('Adicionar pergunta', 'selos-pmbb-2025'),
                    'removeLabel' => __('Remover', 'selos-pmbb-2025'),
                ]
            );
        }

        /**
         * Enqueue frontend assets.
         */
        public function enqueue_front_assets()
        {
            wp_enqueue_style(
                'selos-pmbb-frontend',
                plugins_url('assets/frontend.css', __FILE__),
                [],
                self::VERSION
            );
        }

        /**
         * Render admin configuration page.
         */
        public function render_admin_page()
        {
            if (!current_user_can('manage_options')) {
                return;
            }

            $questions = $this->get_questions();
            $categories = $this->get_categories();
            ?>
            <div class="wrap smart-awards-admin">
                <h1><?php esc_html_e('Formulário Inteligente', 'selos-pmbb-2025'); ?></h1>
                <?php if (isset($_GET['selos_pmbb_saved'])) : ?>
                    <div class="notice notice-success is-dismissible">
                        <p><?php esc_html_e('Perguntas atualizadas com sucesso.', 'selos-pmbb-2025'); ?></p>
                    </div>
                <?php endif; ?>
                <form method="post" action="">
                    <?php wp_nonce_field('selos_pmbb_questions_save', 'selos_pmbb_questions_nonce'); ?>
                    <p><?php esc_html_e('Configure as perguntas para cada categoria. Cada pergunta terá um campo para upload de documentos e um campo de resposta SIM ou NÃO.', 'selos-pmbb-2025'); ?></p>
                    <div class="smart-awards-categories">
                        <?php foreach ($categories as $category_key => $category_label) : ?>
                            <div class="smart-awards-category" data-category="<?php echo esc_attr($category_key); ?>">
                                <h2><?php echo esc_html($category_label); ?></h2>
                                <div class="smart-awards-questions" data-category="<?php echo esc_attr($category_key); ?>">
                                    <?php if (!empty($questions[$category_key])) : ?>
                                        <?php foreach ($questions[$category_key] as $index => $question) : ?>
                                            <?php $this->render_admin_question_row($category_key, $index, $question); ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="button add-question" data-category="<?php echo esc_attr($category_key); ?>">
                                    <?php esc_html_e('Adicionar pergunta', 'selos-pmbb-2025'); ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php submit_button(__('Salvar perguntas', 'selos-pmbb-2025')); ?>
                </form>
            </div>
            <script type="text/template" id="smart-awards-question-template">
                <?php $this->render_admin_question_row('__category__', '__index__', ['question' => '', 'document' => '']); ?>
            </script>
            <?php
        }

        /**
         * Render a single admin question row.
         *
         * @param string     $category_key Category identifier.
         * @param int|string $index        Array index.
         * @param array      $question     Question data.
         */
        private function render_admin_question_row($category_key, $index, $question)
        {
            $question_text = isset($question['question']) ? $question['question'] : '';
            $document_text = isset($question['document']) ? $question['document'] : '';
            ?>
            <div class="smart-awards-question-row" data-index="<?php echo esc_attr($index); ?>">
                <div class="field">
                    <label><?php esc_html_e('Questão', 'selos-pmbb-2025'); ?></label>
                    <textarea name="questions[<?php echo esc_attr($category_key); ?>][<?php echo esc_attr($index); ?>][question]" rows="2" required><?php echo esc_textarea($question_text); ?></textarea>
                </div>
                <div class="field">
                    <label><?php esc_html_e('Documentos solicitados', 'selos-pmbb-2025'); ?></label>
                    <textarea name="questions[<?php echo esc_attr($category_key); ?>][<?php echo esc_attr($index); ?>][document]" rows="2" required><?php echo esc_textarea($document_text); ?></textarea>
                </div>
                <div class="field actions">
                    <button type="button" class="button button-link-delete remove-question">
                        <?php esc_html_e('Remover', 'selos-pmbb-2025'); ?>
                    </button>
                </div>
            </div>
            <?php
        }

        /**
         * Handle frontend form submissions.
         */
        public function handle_public_form()
        {
            if (!isset($_POST['selos_pmbb_form_nonce'])) {
                return;
            }

            if (!wp_verify_nonce($_POST['selos_pmbb_form_nonce'], 'selos_pmbb_submit')) {
                return;
            }

            $data = [];
            $errors = [];

            $data['establishment_name'] = isset($_POST['establishment_name']) ? sanitize_text_field(wp_unslash($_POST['establishment_name'])) : '';
            $data['recipient_name'] = isset($_POST['recipient_name']) ? sanitize_text_field(wp_unslash($_POST['recipient_name'])) : '';
            $data['category'] = isset($_POST['business_category']) ? sanitize_text_field(wp_unslash($_POST['business_category'])) : '';

            if ('' === $data['establishment_name']) {
                $errors[] = __('Informe o nome do estabelecimento.', 'selos-pmbb-2025');
            }

            if ('' === $data['recipient_name']) {
                $errors[] = __('Informe o nome da pessoa que receberá o prêmio.', 'selos-pmbb-2025');
            }

            if (!in_array($data['category'], $this->get_business_categories(), true)) {
                $errors[] = __('Selecione uma categoria válida.', 'selos-pmbb-2025');
            }

            $questions = $this->get_questions();
            $responses = [];
            $submitted_answers = [];

            foreach ($this->get_categories() as $category_key => $category_label) {
                $responses[$category_key] = [];
                $submitted_answers[$category_key] = [];
                $posted_responses = isset($_POST['responses'][$category_key]) && is_array($_POST['responses'][$category_key])
                    ? wp_unslash($_POST['responses'][$category_key])
                    : [];

                if (empty($questions[$category_key])) {
                    continue;
                }

                foreach ($questions[$category_key] as $index => $question) {
                    $answer = isset($posted_responses[$index]) ? sanitize_text_field($posted_responses[$index]) : '';
                    $submitted_answers[$category_key][$index] = $answer;

                    if (!in_array($answer, ['sim', 'nao'], true)) {
                        $errors[] = sprintf(
                            /* translators: %s: question text */
                            __('Selecione uma resposta para a pergunta: %s', 'selos-pmbb-2025'),
                            $question['question']
                        );
                    }

                    $responses[$category_key][$index] = [
                        'question' => $question['question'],
                        'document' => $question['document'],
                        'answer' => $answer,
                        'attachment_id' => null,
                    ];
                }
            }

            if (!empty($errors)) {
                $this->submission_feedback = [
                    'success' => false,
                    'messages' => $errors,
                    'data' => $data,
                    'responses' => $submitted_answers,
                ];
                return;
            }

            $entry_id = wp_insert_post([
                'post_type' => self::POST_TYPE,
                'post_title' => sprintf(
                    __('%1$s - %2$s', 'selos-pmbb-2025'),
                    $data['establishment_name'],
                    $data['recipient_name']
                ),
                'post_status' => 'publish',
            ]);

            if (is_wp_error($entry_id)) {
                $this->submission_feedback = [
                    'success' => false,
                    'messages' => [
                        __('Não foi possível enviar o formulário. Tente novamente mais tarde.', 'selos-pmbb-2025'),
                    ],
                    'data' => $data,
                    'responses' => $submitted_answers,
                ];
                return;
            }

            foreach ($responses as $category_key => $category_responses) {
                foreach ($category_responses as $index => &$response) {
                    $field_name = 'document_upload_' . $category_key . '_' . $index;

                    if (!isset($_FILES[$field_name])) {
                        continue;
                    }

                    $file = $_FILES[$field_name];
                    if (empty($file['name'])) {
                        continue;
                    }

                    if (!function_exists('media_handle_upload')) {
                        require_once ABSPATH . 'wp-admin/includes/file.php';
                        require_once ABSPATH . 'wp-admin/includes/media.php';
                        require_once ABSPATH . 'wp-admin/includes/image.php';
                    }

                    $attachment_id = media_handle_upload($field_name, $entry_id);

                    if (is_wp_error($attachment_id)) {
                        $response['upload_error'] = $attachment_id->get_error_message();
                        continue;
                    }

                    $response['attachment_id'] = $attachment_id;
                }
                unset($response);
            }

            $meta = [
                'establishment_name' => $data['establishment_name'],
                'recipient_name' => $data['recipient_name'],
                'business_category' => $data['category'],
                'responses' => $responses,
            ];

            foreach ($meta as $key => $value) {
                update_post_meta($entry_id, $key, $value);
            }

            $messages = [__('Formulário enviado com sucesso!', 'selos-pmbb-2025')];

            foreach ($responses as $category_key => $category_responses) {
                foreach ($category_responses as $response) {
                    if (!empty($response['upload_error'])) {
                        $messages[] = sprintf(
                            /* translators: %s: question text */
                            __('O arquivo da pergunta "%s" não pôde ser enviado. Você pode tentar novamente.', 'selos-pmbb-2025'),
                            $response['question']
                        );
                    }
                }
            }

            $this->submission_feedback = [
                'success' => true,
                'messages' => $messages,
                'data' => [],
                'responses' => [],
            ];
        }

        /**
         * Render the public form shortcode.
         */
        public function render_form()
        {
            $questions = $this->get_questions();
            $categories = $this->get_categories();

            $data = [
                'establishment_name' => '',
                'recipient_name' => '',
                'category' => '',
            ];

            $feedback = $this->submission_feedback;
            $messages_html = '';
            $responses_data = [];

            if (is_array($feedback)) {
                $data = array_merge($data, isset($feedback['data']) ? $feedback['data'] : []);
                $responses_data = isset($feedback['responses']) && is_array($feedback['responses']) ? $feedback['responses'] : [];
                $classes = $feedback['success'] ? 'smart-awards-message success' : 'smart-awards-message error';
                $messages_html .= '<div class="' . esc_attr($classes) . '"><ul>';
                foreach ($feedback['messages'] as $message) {
                    $messages_html .= '<li>' . esc_html($message) . '</li>';
                }
                $messages_html .= '</ul></div>';
            }

            ob_start();
            ?>
            <div class="smart-awards-form-wrapper">
                <?php echo $messages_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <form method="post" enctype="multipart/form-data" class="smart-awards-form">
                    <?php wp_nonce_field('selos_pmbb_submit', 'selos_pmbb_form_nonce'); ?>
                    <div class="smart-awards-top-fields">
                        <div class="field">
                            <label for="smart-awards-establishment"><?php esc_html_e('Nome do estabelecimento', 'selos-pmbb-2025'); ?></label>
                            <input type="text" id="smart-awards-establishment" name="establishment_name" value="<?php echo esc_attr($data['establishment_name']); ?>" required />
                        </div>
                        <div class="field">
                            <label for="smart-awards-recipient"><?php esc_html_e('Nome da pessoa que irá receber o prêmio', 'selos-pmbb-2025'); ?></label>
                            <input type="text" id="smart-awards-recipient" name="recipient_name" value="<?php echo esc_attr($data['recipient_name']); ?>" required />
                        </div>
                        <div class="field">
                            <label for="smart-awards-category"><?php esc_html_e('Categoria', 'selos-pmbb-2025'); ?></label>
                            <select id="smart-awards-category" name="business_category" required>
                                <option value=""><?php esc_html_e('Selecione uma categoria', 'selos-pmbb-2025'); ?></option>
                                <?php foreach ($this->get_business_categories() as $option) : ?>
                                    <option value="<?php echo esc_attr($option); ?>" <?php selected($data['category'], $option); ?>>
                                        <?php echo esc_html($option); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php foreach ($categories as $category_key => $category_label) : ?>
                        <?php if (empty($questions[$category_key])) : ?>
                            <?php continue; ?>
                        <?php endif; ?>
                        <fieldset class="smart-awards-category-group">
                            <legend><?php echo esc_html($category_label); ?></legend>
                            <?php foreach ($questions[$category_key] as $index => $question) : ?>
                                <?php
                                $field_suffix = $category_key . '_' . $index;
                                $response_value = isset($responses_data[$category_key][$index]) ? $responses_data[$category_key][$index] : '';
                                ?>
                                <div class="smart-awards-question">
                                    <div class="question-text">
                                        <label><?php echo esc_html($question['question']); ?></label>
                                    </div>
                                    <div class="question-answer">
                                        <span class="answer-label"><?php esc_html_e('Resposta', 'selos-pmbb-2025'); ?></span>
                                        <label>
                                            <input type="radio" name="responses[<?php echo esc_attr($category_key); ?>][<?php echo esc_attr($index); ?>]" value="sim" <?php checked('sim', $response_value); ?> required />
                                            <?php esc_html_e('Sim', 'selos-pmbb-2025'); ?>
                                        </label>
                                        <label>
                                            <input type="radio" name="responses[<?php echo esc_attr($category_key); ?>][<?php echo esc_attr($index); ?>]" value="nao" <?php checked('nao', $response_value); ?> />
                                            <?php esc_html_e('Não', 'selos-pmbb-2025'); ?>
                                        </label>
                                    </div>
                                    <div class="question-documents">
                                        <p class="document-instructions">
                                            <strong><?php esc_html_e('Documentos necessários:', 'selos-pmbb-2025'); ?></strong>
                                            <?php echo esc_html($question['document']); ?>
                                        </p>
                                        <label for="upload-<?php echo esc_attr($field_suffix); ?>" class="upload-label"><?php esc_html_e('Enviar documento', 'selos-pmbb-2025'); ?></label>
                                        <input type="file" id="upload-<?php echo esc_attr($field_suffix); ?>" name="document_upload_<?php echo esc_attr($field_suffix); ?>" />
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                    <div class="smart-awards-submit">
                        <button type="submit" class="smart-awards-button"><?php esc_html_e('Enviar formulário', 'selos-pmbb-2025'); ?></button>
                    </div>
                </form>
            </div>
            <?php
            return ob_get_clean();
        }
    }
}

Selos_PMBB_2025_Plugin::get_instance();
