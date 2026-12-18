<?php

/**
 * The public-facing functionality of the plugin.
 *
 * @link       http://www.multidots.com/
 * @since      1.0.0
 *
 * @package    Woocommerce_Product_Attachment
 * @subpackage Woocommerce_Product_Attachment/public
 */
/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Woocommerce_Product_Attachment
 * @subpackage Woocommerce_Product_Attachment/public
 * @author     multidots <nirav.soni@multidots.com>
 */
use Automattic\WooCommerce\Utilities\OrderUtil;
class Woocommerce_Product_Attachment_Public {
    /**
     * The ID of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string $plugin_name The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     *
     * @since    1.0.0
     * @access   private
     * @var      string $version The current version of this plugin.
     */
    private $version;

    private static $admin_object = null;

    /**
     * Initialize the class and set its properties.
     *
     * @since      1.0.0
     * @param      string $plugin_name The name of the plugin.
     * @param      string $version The version of this plugin.
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        self::$admin_object = new Woocommerce_Product_Attachment_Admin('', '');
    }

    /**
     * Register the stylesheets for the public-facing side of the site.
     *
     * @since 1.0.0
     */
    public function wcpoa_enqueue_styles() {
        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Woocommerce_Product_Attachment_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Woocommerce_Product_Attachment_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url( __FILE__ ) . 'css/woocommerce-product-attachment-public.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the public-facing side of the site.
     *
     * @since 1.0.0
     */
    public function wcpoa_enqueue_scripts() {
        /**
         * This function is provided for demonstration purposes only.
         *
         * An instance of this class should be passed to the run() function
         * defined in Woocommerce_Product_Attachment_Loader as all of the hooks are defined
         * in that particular class.
         *
         * The Woocommerce_Product_Attachment_Loader will then create the relationship
         * between the defined hooks and the functions defined in this
         * class.
         */
        // Only load scripts on relevant pages: product pages, checkout, cart, order pages
        $load_script = false;
        if ( is_product() || is_shop() || is_product_category() || is_product_tag() ) {
            // Product pages
            $load_script = true;
        } elseif ( is_checkout() || is_cart() ) {
            // Checkout and cart pages
            $load_script = true;
        } elseif ( is_account_page() ) {
            // My account page (includes order pages)
            $load_script = true;
        } elseif ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'view-order' ) ) {
            // Order received and view order pages
            $load_script = true;
        }
        $load_script = apply_filters( 'wcpoa_should_load_public_scripts', $load_script );
        // Allow filter for custom pages
        if ( !$load_script ) {
            return;
        }
        wp_enqueue_script(
            $this->wcpoa_get_public_script_handle(),
            plugin_dir_url( __FILE__ ) . 'js/woocommerce-product-attachment-public.js',
            array('jquery'),
            $this->version,
            false
        );
    }

    /**
     * Public script handle (must differ from admin handle to avoid collisions).
     *
     * @since 2.3.4
     * @return string
     */
    public function wcpoa_get_public_script_handle() {
        return $this->plugin_name . '-public';
    }

    /**
     * Whether checkout user attachments are enabled.
     *
     * @since 2.3.4
     * @return bool
     */
    public function wcpoa_is_checkout_attachment_enabled() {
        $wcpoa_checkout_att_flag = get_option( 'wcpoa_show_checkout_user_att_flag' );
        return empty( $wcpoa_checkout_att_flag ) || 'yes' === $wcpoa_checkout_att_flag;
    }

    /**
     * Whether the store checkout page uses the Checkout block.
     *
     * @since 2.3.4
     * @return bool
     */
    public function wcpoa_is_block_checkout() {
        if ( class_exists( '\\Automattic\\WooCommerce\\Blocks\\Utils\\CartCheckoutUtils' ) && method_exists( '\\Automattic\\WooCommerce\\Blocks\\Utils\\CartCheckoutUtils', 'is_checkout_block_default' ) ) {
            return (bool) \Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_checkout_block_default();
        }
        $checkout_page_id = ( function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0 );
        return $checkout_page_id && has_block( 'woocommerce/checkout', $checkout_page_id );
    }

    /**
     * Register (and localize) the premium checkout attachment script.
     *
     * @since 2.3.4
     */
    public function wcpoa_register_checkout_attachment_script() {
        // Never register frontend checkout scripts during admin requests.
        // Doing so reuses the shared plugin handle and breaks admin button JS.
        if ( is_admin() && !wp_doing_ajax() ) {
            return;
        }
        $script_handle = $this->wcpoa_get_public_script_handle();
        if ( wp_script_is( $script_handle, 'registered' ) ) {
            return;
        }
        wp_register_script(
            $script_handle,
            plugin_dir_url( __FILE__ ) . 'js/woocommerce-checkout-attachment-public__premium_only.js',
            array('jquery'),
            $this->version,
            true
        );
        $max_upload_size = wp_max_upload_size();
        $button_label = apply_filters( 'wcpoa_checkout_attachment_button', __( 'Add Attachment', 'woocommerce-product-attachment' ) );
        $wcpoa_public_vars = array(
            'ajaxurl'                => admin_url( 'admin-ajax.php' ),
            'wcpoa_public_nonce'     => wp_create_nonce( 'public_ajax_verification' ),
            'is_block_checkout'      => $this->wcpoa_is_block_checkout(),
            'checkout_namespace'     => 'woocommerce-product-attachment',
            'checkout_button_label'  => $button_label,
            'clear_label'            => __( 'Clear', 'woocommerce-product-attachment' ),
            'supported_formats_text' => __( 'Supported formats:', 'woocommerce-product-attachment' ),
            'supported_formats'      => __( 'PDF, DOC, DOCX, JPG, JPEG, PNG, GIF, ZIP, TXT, XLS, XLSX, PPT, MOV', 'woocommerce-product-attachment' ),
            'max_file_size_text'     => sprintf( 
                /* translators: %s: maximum upload file size */
                __( 'Maximum file size: %s', 'woocommerce-product-attachment' ),
                size_format( $max_upload_size )
             ),
            'invalid_file_text'      => __( 'Invalid Import File.', 'woocommerce-product-attachment' ),
            'loading_text'           => __( 'Loading...', 'woocommerce-product-attachment' ),
        );
        wp_localize_script( $script_handle, 'wcpoa_public_vars', $wcpoa_public_vars );
    }

    /**
     * Register Store API extension schema for Checkout Block attachment IDs.
     *
     * @since 2.3.4
     */
    public function wcpoa_register_checkout_store_api_extension() {
        if ( !$this->wcpoa_is_checkout_attachment_enabled() ) {
            return;
        }
        if ( function_exists( 'woocommerce_store_api_register_endpoint_data' ) && class_exists( '\\Automattic\\WooCommerce\\StoreApi\\Schemas\\V1\\CheckoutSchema' ) ) {
            woocommerce_store_api_register_endpoint_data( array(
                'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema::IDENTIFIER,
                'namespace'       => 'woocommerce-product-attachment',
                'schema_callback' => array($this, 'wcpoa_checkout_block_extension_schema'),
                'schema_type'     => ARRAY_A,
            ) );
        }
    }

    /**
     * Register the checkout block integration instance.
     *
     * @since 2.3.4
     * @param object $integration_registry Integration registry.
     */
    public function wcpoa_register_checkout_block_integration_instance( $integration_registry ) {
        if ( !$this->wcpoa_is_checkout_attachment_enabled() ) {
            return;
        }
        // Ensure the shared upload script is registered before the block script depends on it.
        $this->wcpoa_register_checkout_attachment_script();
        if ( !class_exists( 'WCPOA_Checkout_Blocks_Integration' ) ) {
            require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-wcpoa-checkout-blocks-integration.php';
        }
        if ( class_exists( 'WCPOA_Checkout_Blocks_Integration' ) && $integration_registry ) {
            $integration_registry->register( new WCPOA_Checkout_Blocks_Integration($this->wcpoa_get_public_script_handle()) );
        }
    }

    /**
     * Store API schema for checkout attachment IDs.
     *
     * @since 2.3.4
     * @return array
     */
    public function wcpoa_checkout_block_extension_schema() {
        return array(
            'attachment_ids' => array(
                'description' => __( 'Checkout attachment media IDs uploaded by the customer.', 'woocommerce-product-attachment' ),
                'type'        => array('string', 'null'),
                'context'     => array(),
                'arg_options' => array(
                    'validate_callback' => function ( $value ) {
                        if ( !is_string( $value ) && null !== $value ) {
                            return new WP_Error('wcpoa_invalid_attachment_ids', __( 'Checkout attachment IDs must be a string.', 'woocommerce-product-attachment' ));
                        }
                        return true;
                    },
                    'sanitize_callback' => function ( $value ) {
                        if ( null === $value || '' === $value ) {
                            return '';
                        }
                        $ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
                        return implode( ',', $ids );
                    },
                ),
            ),
        );
    }

    /**
     * Start the download if there is a request for that.
     *
     * @since 1.0.0
     */
    /**
     * Whether a media ID is registered as a plugin product/bulk attachment for the given key.
     *
     * @param string $attachment_id Media library attachment ID.
     * @param string $download_file Plugin attachment key (wcpoa_attachments_id).
     * @return bool
     */
    private function wcpoa_attachment_matches_download_key( $attachment_id, $download_file ) {
        $attachment_id = (string) absint( $attachment_id );
        $download_file = (string) $download_file;
        if ( '' === $attachment_id || '0' === $attachment_id || '' === $download_file ) {
            return false;
        }
        // Bulk attachments.
        $bulk_data = get_option( 'wcpoa_bulk_attachment_data', array() );
        if ( is_array( $bulk_data ) ) {
            foreach ( $bulk_data as $bulk_key => $bulk_value ) {
                if ( !is_array( $bulk_value ) ) {
                    continue;
                }
                $bulk_att_id = ( !empty( $bulk_value['wcpoa_attachments_id'] ) ? (string) $bulk_value['wcpoa_attachments_id'] : (string) $bulk_key );
                if ( $bulk_att_id !== $download_file ) {
                    continue;
                }
                $bulk_file = ( isset( $bulk_value['wcpoa_attachment_file'] ) ? (string) absint( $bulk_value['wcpoa_attachment_file'] ) : '' );
                if ( $bulk_file === $attachment_id ) {
                    return true;
                }
            }
        }
        // Product-level attachments (match plugin key + media ID at the same index).
        // posts_per_page=-1: the same download_file key can exist on many products
        // (e.g. bulk assign / import); capping the result set can false-deny downloads.
        $product_query = new WP_Query(array(
            'post_type'              => array('product', 'product_variation'),
            'post_status'            => 'any',
            'posts_per_page'         => -1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'meta_query'             => array(
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                array(
                    'key'     => 'wcpoa_attachments_id',
                    'value'   => $download_file,
                    'compare' => 'LIKE',
                ),
            ),
        ));
        foreach ( (array) $product_query->posts as $product_id ) {
            $att_ids = get_post_meta( $product_id, 'wcpoa_attachments_id', true );
            $att_urls = get_post_meta( $product_id, 'wcpoa_attachment_url', true );
            if ( !is_array( $att_ids ) || !is_array( $att_urls ) ) {
                continue;
            }
            foreach ( $att_ids as $idx => $att_key ) {
                if ( (string) $att_key !== $download_file ) {
                    continue;
                }
                if ( isset( $att_urls[$idx] ) && (string) absint( $att_urls[$idx] ) === $attachment_id ) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Whether a media ID is stored on a WooCommerce order as a checkout/order attachment.
     *
     * @param string $attachment_id Media library attachment ID.
     * @param string $order_id      Order ID.
     * @return bool
     */
    private function wcpoa_attachment_belongs_to_order( $attachment_id, $order_id ) {
        $attachment_id = (string) absint( $attachment_id );
        $order_id = absint( $order_id );
        if ( '' === $attachment_id || '0' === $attachment_id || !$order_id ) {
            return false;
        }
        $lists = array();
        $order = wc_get_order( $order_id );
        if ( $order ) {
            $lists[] = (string) $order->get_meta( '_wcpoa_checkout_attachment_ids', true );
            $lists[] = (string) $order->get_meta( '_wcpoa_order_attachments', true );
            // Product attachments saved onto order line items.
            foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
                unset($item);
                $order_att = wc_get_order_item_meta( $item_id, 'wcpoa_order_attachment_order_arr', true );
                if ( empty( $order_att['wcpoa_attachment_ids'] ) || empty( $order_att['wcpoa_attachment_url'] ) || !is_array( $order_att['wcpoa_attachment_ids'] ) || !is_array( $order_att['wcpoa_attachment_url'] ) ) {
                    continue;
                }
                foreach ( $order_att['wcpoa_attachment_ids'] as $idx => $att_key ) {
                    unset($att_key);
                    if ( isset( $order_att['wcpoa_attachment_url'][$idx] ) && (string) absint( $order_att['wcpoa_attachment_url'][$idx] ) === $attachment_id ) {
                        return true;
                    }
                }
            }
        } else {
            $lists[] = (string) get_post_meta( $order_id, '_wcpoa_checkout_attachment_ids', true );
            $lists[] = (string) get_post_meta( $order_id, '_wcpoa_order_attachments', true );
        }
        foreach ( $lists as $list ) {
            if ( '' === $list ) {
                continue;
            }
            $ids = array_map( 'absint', array_map( 'trim', explode( ',', $list ) ) );
            if ( in_array( (int) $attachment_id, $ids, true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a plugin attachment key maps to this media ID on an order line item.
     *
     * Used so a public product-page download_file key cannot unlock a different
     * file stored on the same order (checkout/admin/other line-item media).
     *
     * @since 2.3.5
     * @param string $attachment_id Media library attachment ID.
     * @param string $download_file Plugin attachment key.
     * @param string $order_id      Order ID.
     * @return bool
     */
    private function wcpoa_order_key_matches_attachment( $attachment_id, $download_file, $order_id ) {
        $attachment_id = (string) absint( $attachment_id );
        $download_file = (string) $download_file;
        $order_id = absint( $order_id );
        if ( '' === $attachment_id || '0' === $attachment_id || '' === $download_file || !$order_id ) {
            return false;
        }
        $order = wc_get_order( $order_id );
        if ( !$order ) {
            return false;
        }
        foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
            unset($item);
            $order_att = wc_get_order_item_meta( $item_id, 'wcpoa_order_attachment_order_arr', true );
            if ( empty( $order_att['wcpoa_attachment_ids'] ) || empty( $order_att['wcpoa_attachment_url'] ) || !is_array( $order_att['wcpoa_attachment_ids'] ) || !is_array( $order_att['wcpoa_attachment_url'] ) ) {
                continue;
            }
            foreach ( $order_att['wcpoa_attachment_ids'] as $idx => $att_key ) {
                if ( (string) $att_key !== $download_file ) {
                    continue;
                }
                if ( isset( $order_att['wcpoa_attachment_url'][$idx] ) && (string) absint( $order_att['wcpoa_attachment_url'][$idx] ) === $attachment_id ) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Whether the current user may access files scoped to a WooCommerce order.
     * Matches WC_Download_Handler: shop manager, order customer, or valid order key.
     *
     * @since 2.3.5
     * @param WC_Order|false $order Order object.
     * @return bool
     */
    private function wcpoa_current_user_can_access_order( $order ) {
        if ( !$order instanceof WC_Order ) {
            return false;
        }
        if ( is_user_logged_in() && (current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' )) ) {
            return true;
        }
        if ( is_user_logged_in() && (int) $order->get_user_id() === get_current_user_id() ) {
            return true;
        }
        $provided_key = filter_input( INPUT_GET, 'key', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
        if ( empty( $provided_key ) ) {
            $provided_key = filter_input( INPUT_GET, 'order_key', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
        }
        $provided_key = ( is_string( $provided_key ) ? wc_clean( $provided_key ) : '' );
        if ( '' !== $provided_key && hash_equals( (string) $order->get_order_key(), (string) $provided_key ) ) {
            return true;
        }
        if ( !is_user_logged_in() && 0 === (int) $order->get_user_id() && function_exists( 'WC' ) && WC()->session ) {
            $session_order_id = absint( WC()->session->get( 'order_awaiting_payment' ) );
            if ( $session_order_id && $session_order_id === (int) $order->get_id() ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Order key query string for checkout/admin-order download URLs.
     *
     * @since 2.3.5
     * @param int|WC_Order $order_id Order ID or object.
     * @return string
     */
    private function wcpoa_get_order_key_query( $order_id ) {
        $order = ( $order_id instanceof WC_Order ? $order_id : wc_get_order( $order_id ) );
        if ( !$order instanceof WC_Order ) {
            return '';
        }
        return '&key=' . rawurlencode( $order->get_order_key() );
    }

    /**
     * Authorize a download request before streaming a media file.
     *
     * @param string $attachment_id Media library attachment ID.
     * @param string $download_file Plugin attachment key (optional).
     * @param string $order_id      Order ID (optional).
     * @return bool
     */
    public function wcpoa_is_authorized_download_request( $attachment_id, $download_file = '', $order_id = '' ) {
        $attachment_id = (string) absint( $attachment_id );
        $download_file = (string) $download_file;
        $order_id = (string) absint( $order_id );
        if ( '' === $attachment_id || '0' === $attachment_id ) {
            return false;
        }
        // Checkout/admin order media: must belong to the order AND the user must own it.
        if ( '' !== $order_id && '0' !== $order_id && '' === $download_file ) {
            if ( !$this->wcpoa_attachment_belongs_to_order( $attachment_id, $order_id ) ) {
                return false;
            }
            return $this->wcpoa_current_user_can_access_order( wc_get_order( $order_id ) );
        }
        // Product/bulk/order-item download requires matching plugin key → media ID.
        if ( '' !== $download_file ) {
            if ( $this->wcpoa_attachment_matches_download_key( $attachment_id, $download_file ) ) {
                return true;
            }
            // Historical order line-item copy: same key must map to this media on that order.
            if ( '' !== $order_id && '0' !== $order_id ) {
                return $this->wcpoa_order_key_matches_attachment( $attachment_id, $download_file, $order_id );
            }
        }
        return false;
    }

    public function wcpoa_download_file() {
        if ( is_admin() ) {
            return;
        }
        $attachment_id = filter_input( INPUT_GET, 'attachment_id', FILTER_SANITIZE_SPECIAL_CHARS );
        $download_file = filter_input( INPUT_GET, 'download_file', FILTER_SANITIZE_SPECIAL_CHARS );
        $wcpoa_attachment_order_id = filter_input( INPUT_GET, 'wcpoa_attachment_order_id', FILTER_SANITIZE_SPECIAL_CHARS );
        // No media ID — nothing to serve.
        if ( empty( $attachment_id ) ) {
            return;
        }
        /**
         * Block bare ?attachment_id=N requests.
         *
         * Legitimate plugin download URLs always include download_file and/or
         * wcpoa_attachment_order_id. Returning here is not enough: when WordPress
         * attachment pages are disabled (wp_attachment_pages_enabled), core
         * redirect_canonical() 301s ?attachment_id=N to the public uploads URL,
         * which still exposes the file. Deny the request instead.
         */
        if ( empty( $download_file ) && empty( $wcpoa_attachment_order_id ) ) {
            wp_die( esc_html__( 'You are not allowed to download this attachment.', 'woocommerce-product-attachment' ), esc_html__( 'Forbidden', 'woocommerce-product-attachment' ), array(
                'response' => 403,
            ) );
        }
        // Only stream media that is registered as a plugin attachment for these params.
        if ( !$this->wcpoa_is_authorized_download_request( $attachment_id, $download_file, $wcpoa_attachment_order_id ) ) {
            wp_die( esc_html__( 'You are not allowed to download this attachment.', 'woocommerce-product-attachment' ), esc_html__( 'Forbidden', 'woocommerce-product-attachment' ), array(
                'response' => 403,
            ) );
        }
        if ( !empty( $attachment_id ) && !empty( $download_file ) && !empty( $wcpoa_attachment_order_id ) ) {
            $wcpoa_attachment_order_id = $wcpoa_attachment_order_id;
            $order = wc_get_order( $wcpoa_attachment_order_id );
            if ( !is_a( $order, 'WC_Order' ) ) {
                return;
            }
            $items = $order->get_items( array('line_item') );
            //Bulk Attachement
            if ( isset( $items ) && is_array( $items ) ) {
                foreach ( array_keys( $items ) as $items_key ) {
                    $wcpoa_order_attachment_items = wc_get_order_item_meta( $items_key, 'wcpoa_order_attachment_order_arr', true );
                    $current_date = gmdate( "Y/m/d" );
                    $wcpoa_today_date = strtotime( $current_date );
                    $download_flag = 0;
                    $premium_flag = 0;
                    if ( !empty( $wcpoa_order_attachment_items ) ) {
                        $wcpoa_attachment_ids = $wcpoa_order_attachment_items['wcpoa_attachment_ids'];
                        $wcpoa_order_attachment_expired = $wcpoa_order_attachment_items['wcpoa_order_attachment_expired'];
                        $wcpoa_order_attachment_urls = ( isset( $wcpoa_order_attachment_items['wcpoa_attachment_url'] ) && is_array( $wcpoa_order_attachment_items['wcpoa_attachment_url'] ) ? $wcpoa_order_attachment_items['wcpoa_attachment_url'] : array() );
                        $download_file = filter_input( INPUT_GET, 'download_file', FILTER_SANITIZE_SPECIAL_CHARS );
                        if ( !empty( $wcpoa_attachment_ids ) && is_array( $wcpoa_attachment_ids ) ) {
                            foreach ( $wcpoa_attachment_ids as $attach_idx => $attach_key ) {
                                if ( $attach_key !== $download_file ) {
                                    continue;
                                }
                                if ( !isset( $wcpoa_order_attachment_urls[$attach_idx] ) || (string) absint( $wcpoa_order_attachment_urls[$attach_idx] ) !== (string) absint( $attachment_id ) ) {
                                    continue;
                                }
                                $attach_value = ( isset( $wcpoa_order_attachment_expired[$attach_idx] ) ? $wcpoa_order_attachment_expired[$attach_idx] : '' );
                                if ( strtotime( $attach_value ) >= $wcpoa_today_date || empty( $attach_value ) ) {
                                    $download_flag = 1;
                                }
                            }
                        }
                    }
                    $premium_flag = 1;
                    if ( $premium_flag === 1 ) {
                        $wcpoa_bulk_att_data = get_option( 'wcpoa_bulk_attachment_data' );
                        if ( !empty( $wcpoa_bulk_att_data ) ) {
                            foreach ( $wcpoa_bulk_att_data as $wcpoa_bulk_value ) {
                                $wcpoa_attachment_ids = ( !empty( $wcpoa_bulk_value['wcpoa_attachments_id'] ) ? $wcpoa_bulk_value['wcpoa_attachments_id'] : array() );
                                $wcpoa_bulk_file = ( isset( $wcpoa_bulk_value['wcpoa_attachment_file'] ) ? (string) absint( $wcpoa_bulk_value['wcpoa_attachment_file'] ) : '' );
                                $wcpoa_bulk_order_attachment_expired_new = $wcpoa_bulk_value['wcpoa_expired_date'];
                                if ( $wcpoa_attachment_ids === $download_file && $wcpoa_bulk_file === (string) absint( $attachment_id ) && (strtotime( $wcpoa_bulk_order_attachment_expired_new ) >= $wcpoa_today_date || empty( $wcpoa_bulk_order_attachment_expired_new )) ) {
                                    $download_flag = 1;
                                }
                            }
                        }
                    }
                    if ( $download_flag === 1 ) {
                        require_once plugin_dir_path( __FILE__ ) . 'partials/wcpoa-send-file.php';
                    }
                }
            }
            wp_die( wp_kses( sprintf( 
                /* translators: %s: bold expired heading */
                __( '%s You are no longer to download this attachement.', 'woocommerce-product-attachment' ),
                '<strong>' . esc_html__( 'This Attachement is Expired.', 'woocommerce-product-attachment' ) . '</strong>'
             ), array(
                'strong' => array(),
            ) ) );
        }
        // Product-page / bulk: attachment_id + download_file (already authorized).
        if ( !empty( $attachment_id ) && !empty( $download_file ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'partials/wcpoa-send-file.php';
            return;
        }
        // Checkout / admin-order media: attachment_id + order id (already authorized + ownership).
        if ( !empty( $attachment_id ) && !empty( $wcpoa_attachment_order_id ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'partials/wcpoa-send-file.php';
            return;
        }
        wp_die( esc_html__( 'You are not allowed to download this attachment.', 'woocommerce-product-attachment' ), esc_html__( 'Forbidden', 'woocommerce-product-attachment' ), array(
            'response' => 403,
        ) );
    }

    /**
     * Add new product tab for attachments
     *
     * @since 1.0.0
     * 
     * @param $tabs
     */
    public function wcpoa_new_product_tab( $tabs ) {
        global $post, $sitepress;
        $product_id = $post->ID;
        if ( has_filter( 'wcpoa_md_cs_filter' ) ) {
            $product = wc_get_product( $product_id );
            $item_sku = $product->get_sku();
            $ids = wc_get_product_id_by_sku( $item_sku );
            $product_id = $ids;
        }
        $product_tab = get_option( 'wcpoa_product_tab_name' );
        $wcpoa_default_tab_selected_flag = get_option( 'wcpoa_default_tab_selected_flag' );
        if ( isset( $wcpoa_default_tab_selected_flag ) && 'yes' === $wcpoa_default_tab_selected_flag ) {
            $tab_priority = 10;
        } else {
            $tab_priority = 50;
        }
        $tab_priority = apply_filters( 'attachment_tab_priority_no', $tab_priority );
        if ( !empty( $sitepress ) ) {
            $default_lang = self::$admin_object->wcpoa_get_default_langugae_with_sitpress();
            $product_tab_name = apply_filters(
                'wpml_translate_single_string',
                $product_tab,
                'woocommerce-product-attachment',
                $product_tab,
                $default_lang
            );
        } else {
            $product_tab_name = $product_tab;
        }
        $_product = wc_get_product( $product_id );
        $wcpoa_bulk_att_data = get_option( 'wcpoa_bulk_attachment_data' );
        $wcpoa_product_page_enable = get_post_meta( $product_id, 'wcpoa_product_page_enable', true );
        if ( !empty( $wcpoa_product_page_enable ) || !empty( $wcpoa_bulk_att_data ) || $_product->is_type( 'grouped' ) ) {
            $tabs['wcpoa_product_tab'] = array(
                'title'    => __( $product_tab_name, 'woocommerce-product-attachment' ),
                'priority' => $tab_priority,
                'callback' => array($this, 'wcpoa_product_tab_content'),
            );
        }
        return $tabs;
    }

    /**
     * Callback funtion for tab content
     *
     * @since 1.0.0
     * 
     * @param $product_ids
     * @param $parameters
     */
    public function wcpoa_product_tab_content( $product_ids, $parameters ) {
        global $post;
        do_action( 'before_wcpoa_product_tab_content' );
        $product_id = 0;
        if ( isset( $product_ids ) && !empty( $product_ids ) ) {
            if ( is_numeric( $product_ids ) ) {
                $product_id = $product_ids;
            } else {
                $product_id = $post->ID;
            }
        } else {
            $product_id = $post->ID;
        }
        $_product = wc_get_product( $product_id );
        if ( !is_a( $_product, 'WC_Product' ) ) {
            return;
        }
        $wcpoa_bulk_att_match = '';
        $youtube_video_only = '';
        $without_youtube_video_attachment = '';
        $showcase_video_tab = '';
        $wcpoa_youtube_default_showcase_flag = get_option( 'wcpoa_youtube_default_showcase_flag', 'no' );
        if ( !$_product->is_type( 'grouped' ) ) {
            /** Get all the main products attachments */
            if ( isset( $youtube_video_only ) && 'Yes' === $youtube_video_only ) {
                $showcase_video_tab = $this->wcpoa_get_attachments_from_id( $product_id, $parameters );
            } else {
                $wcpoa_bulk_att_match = $this->wcpoa_get_attachments_from_id( $product_id, $parameters );
            }
        }
        if ( $_product->is_type( 'grouped' ) ) {
            $grouped_products = $_product->get_children();
            if ( isset( $grouped_products ) && is_array( $grouped_products ) ) {
                foreach ( $grouped_products as $gp_id ) {
                    if ( 'yes' !== $wcpoa_bulk_att_match ) {
                        /**Get all the grouped product attachmetns */
                        $wcpoa_bulk_att_match = $this->wcpoa_get_attachments_from_id( $gp_id, $parameters );
                    } else {
                        /**Get all the grouped product attachmetns */
                        $this->wcpoa_get_attachments_from_id( $gp_id, $parameters );
                    }
                }
            }
        }
        // Get Bulk Attachment
        $current_date = gmdate( "Y/m/d" );
        $wcpoa_today_date = strtotime( $current_date );
        $wcpoa_expired_date_tlabel = get_option( 'wcpoa_expired_date_label' );
        $get_permalink_structure = get_permalink();
        $wcpoa_show_attachment_size_flag = get_option( 'wcpoa_show_attachment_size_flag' );
        if ( strpos( $get_permalink_structure, "?" ) ) {
            $wcpoa_attachment_url_arg = '&';
        } else {
            $wcpoa_attachment_url_arg = '?';
        }
        $user = wp_get_current_user();
        $wcpoa_att_download_restrict = get_option( 'wcpoa_att_download_restrict' );
        $wcpoa_att_download_restrict_flag = 0;
        if ( $wcpoa_att_download_restrict === 'wcpoa_att_download_loggedin' ) {
            if ( is_user_logged_in() ) {
                $wcpoa_att_download_restrict_flag = 1;
            }
        } elseif ( $wcpoa_att_download_restrict === 'wcpoa_att_download_guest' ) {
            $wcpoa_att_download_restrict_flag = 1;
        }
        $wcpoa_att_download_visible_user = $user->roles;
        $prefixed_wcpoa_att_download_visible_user = preg_filter( '/^/', 'wcpoa_att_download_', $wcpoa_att_download_visible_user );
        if ( empty( $wcpoa_att_download_restrict ) ) {
            $wcpoa_att_download_restrict_flag = 1;
            // apply for all users
        } elseif ( in_array( 'wcpoa_att_download_guest', $wcpoa_att_download_restrict, true ) && !is_user_logged_in() ) {
            $wcpoa_att_download_restrict_flag = 1;
            // apply for guest users
        } elseif ( array_intersect( $prefixed_wcpoa_att_download_visible_user, $wcpoa_att_download_restrict ) ) {
            $wcpoa_att_download_restrict_flag = 1;
            // apply for admin user roles which is set by admin side
        }
        $wcpoa_bulk_att_data = get_option( 'wcpoa_bulk_attachment_data' );
        // Initialize variables that might be used later
        $terms = array();
        $assigned_cat_list = array();
        $wcpoa_bulk_att_values = array();
        $wcpoa_bulk_att_values_key = array();
        if ( (int) $wcpoa_att_download_restrict_flag === 1 ) {
            if ( !empty( $wcpoa_bulk_att_data ) && is_array( $wcpoa_bulk_att_data ) ) {
                foreach ( $wcpoa_bulk_att_data as $att_new_key => $wcpoa_bulk_att_values ) {
                    if ( !array_key_exists( 'wcpoa_attach_view', $wcpoa_bulk_att_values ) || "enable" === $wcpoa_bulk_att_values['wcpoa_attach_view'] ) {
                        if ( !in_array( $att_new_key, convert_array_to_int( $wcpoa_bulk_att_values_key ), true ) ) {
                            $wcpoa_bulk_att_visibility = ( isset( $wcpoa_bulk_att_values['wcpoa_att_visibility'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_att_visibility'] ) ? $wcpoa_bulk_att_values['wcpoa_att_visibility'] : '' );
                            $wcpoa_product_logged_in_flag = ( isset( $wcpoa_bulk_att_values['wcpoa_product_logged_in_flag'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_product_logged_in_flag'] ) ? $wcpoa_bulk_att_values['wcpoa_product_logged_in_flag'] : '' );
                            $wcpoa_product_open_window_flag = ( isset( $wcpoa_bulk_att_values['wcpoa_product_open_window_flag'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_product_open_window_flag'] ) ? $wcpoa_bulk_att_values['wcpoa_product_open_window_flag'] : '' );
                            $download_target = ( $wcpoa_product_open_window_flag === 'yes' ? 'target="_blank"' : '' );
                            if ( 'yes' === $wcpoa_product_logged_in_flag && is_user_logged_in() || 'no' === $wcpoa_product_logged_in_flag || '' === $wcpoa_product_logged_in_flag ) {
                                $wcpoa_is_condition = ( isset( $wcpoa_bulk_att_values['wcpoa_is_condition'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_is_condition'] ) ? $wcpoa_bulk_att_values['wcpoa_is_condition'] : '' );
                                $wcpoa_attachments_bulk_id = ( !empty( $wcpoa_bulk_att_values['wcpoa_attachments_id'] ) ? $wcpoa_bulk_att_values['wcpoa_attachments_id'] : '' );
                                $wcpoa_bulk_attachments_name = ( isset( $wcpoa_bulk_att_values['wcpoa_attachment_name'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attachment_name'] ) ? $wcpoa_bulk_att_values['wcpoa_attachment_name'] : '' );
                                $wcpoa_bulk_attachment_type = ( isset( $wcpoa_bulk_att_values['wcpoa_attach_type'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attach_type'] ) ? $wcpoa_bulk_att_values['wcpoa_attach_type'] : '' );
                                $wcpoa_bulk_attachment_file = ( isset( $wcpoa_bulk_att_values['wcpoa_attachment_file'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attachment_file'] ) ? $wcpoa_bulk_att_values['wcpoa_attachment_file'] : '' );
                                $wcpoa_attachment_descriptions = ( isset( $wcpoa_bulk_att_values['wcpoa_attachment_description'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attachment_description'] ) ? $wcpoa_bulk_att_values['wcpoa_attachment_description'] : '' );
                                $wcpoa_expired_dates = ( isset( $wcpoa_bulk_att_values['wcpoa_expired_date'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_expired_date'] ) ? $wcpoa_bulk_att_values['wcpoa_expired_date'] : '' );
                                $attachment_id = '';
                                if ( isset( $wcpoa_bulk_attachment_file ) ) {
                                    $attachment_id = $wcpoa_bulk_attachment_file;
                                }
                                $wcpoa_att_btn = '';
                                $wcpoa_att_ex_btn = '';
                                $wcpoa_att_btn = $this->wcpoa_get_attachment_icons_or_button( $attachment_id );
                                if ( isset( $wcpoa_show_attachment_size_flag ) && 'yes' === $wcpoa_show_attachment_size_flag ) {
                                    $attachment_size = size_format( filesize( get_attached_file( $wcpoa_bulk_att_values['wcpoa_attachment_file'] ) ) );
                                    if ( isset( $attachment_size ) && '' !== $attachment_size && false !== $attachment_size ) {
                                        if ( isset( $parameters['hide_size_label'] ) && "true" === $parameters['hide_size_label'] ) {
                                            $wcpoa_att_btn = $wcpoa_att_btn;
                                        } else {
                                            $wcpoa_att_btn = $wcpoa_att_btn . '<span class="attachment_size">(' . $attachment_size . ')</span>';
                                        }
                                    }
                                }
                                if ( isset( $parameters['hide_title'] ) && !empty( $parameters['hide_title'] ) && "true" === $parameters['hide_title'] ) {
                                    $hide_me_cls = "wcpoa_hide_me";
                                } else {
                                    $hide_me_cls = "";
                                }
                                // get attachment download type
                                $wcpoa_product_download_type = get_option( 'wcpoa_product_download_type' );
                                $is_download = '';
                                if ( isset( $wcpoa_product_open_window_flag ) ) {
                                    $is_download = $download_target;
                                }
                                $video_box = false;
                                $hide_video = false;
                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_link' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                    $wcpoa_attachments_name = '<h4 class="wcpoa_attachment_name ' . esc_attr( $hide_me_cls ) . ' "><a class="wcpoa_title_with_link" href="' . get_permalink() . $wcpoa_attachment_url_arg . 'attachment_id=' . $wcpoa_bulk_attachment_file . '&download_file=' . $wcpoa_attachments_bulk_id . '" rel="nofollow" ' . $is_download . '> ' . esc_html__( $wcpoa_bulk_attachments_name, 'woocommerce-product-attachment' ) . ' </a></h4>';
                                } else {
                                    $wcpoa_attachments_name = '<h4 class="wcpoa_attachment_name ' . esc_attr( $hide_me_cls ) . ' ">' . esc_html__( $wcpoa_bulk_attachments_name, 'woocommerce-product-attachment' ) . '</h4>';
                                }
                                $wcpoa_bulk_file_url_btn = '<a class="wcpoa_attachmentbtn" href="' . get_permalink() . $wcpoa_attachment_url_arg . 'attachment_id=' . $wcpoa_bulk_attachment_file . '&download_file=' . $wcpoa_attachments_bulk_id . '" rel="nofollow" ' . $is_download . '> ' . $wcpoa_att_btn . ' </a>';
                                $wcpoa_att_ex_btn = $this->wcpoa_get_attachment_icons_or_button( $attachment_id, true );
                                $wcpoa_bulk_file_expired_url_btn = '<a class="wcpoa_order_attachment_expire" rel="nofollow">' . $wcpoa_att_ex_btn . '</a>';
                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_link' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                    $wcpoa_expired_attachments_name = '<h4 class="wcpoa_attachment_name ' . esc_attr( $hide_me_cls ) . ' "><a class="wcpoa_title_with_link wcpoa_expired_title_with_link"> ' . esc_html__( $wcpoa_bulk_attachments_name, 'woocommerce-product-attachment' ) . ' </a></h4>';
                                }
                                if ( isset( $parameters['hide_description'] ) && !empty( $parameters['hide_description'] ) && "true" === $parameters['hide_description'] ) {
                                    $hide_me_cls = "wcpoa_hide_me";
                                } else {
                                    $hide_me_cls = "";
                                }
                                if ( isset( $wcpoa_attachment_descriptions ) && !empty( $wcpoa_attachment_descriptions ) ) {
                                    $wcpoa_attachment_descriptions = '<p class="wcpoa_attachment_desc ' . esc_attr( $hide_me_cls ) . ' ">' . __( $wcpoa_attachment_descriptions, 'woocommerce-product-attachment' ) . '</p>';
                                }
                                if ( 'no' === $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] || 'no' === $wcpoa_expired_date_tlabel ) {
                                    $wcpoa_bulk_expired_date_text = '';
                                    $wcpoa_bulk_expire_date_text = '';
                                } else {
                                    $wcpoa_bulk_expired_date_text = '<p class="order_att_expire_date"><span>*</span>' . __( 'This Attachment Expired.', 'woocommerce-product-attachment' ) . '</p>';
                                    $wcpoa_bulk_expire_date_text = '<p class="order_att_expire_date"><span>*</span>' . __( 'This Attachment Expiry Date Is : ', 'woocommerce-product-attachment' ) . $wcpoa_expired_dates . '</p>';
                                }
                                $wcpoa_attachment_expired_date = strtotime( $wcpoa_expired_dates );
                                $wcpoa_bulk_att_values_key[] = $att_new_key;
                                if ( $wcpoa_bulk_att_visibility === 'product_details_page' || $wcpoa_bulk_att_visibility === 'wcpoa_all' ) {
                                    if ( $wcpoa_is_condition === 'no' ) {
                                        if ( !empty( $wcpoa_attachment_expired_date ) ) {
                                            if ( $wcpoa_today_date > $wcpoa_attachment_expired_date ) {
                                                echo '<div class="wcpoa_attachment">';
                                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_link' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                    echo wp_kses( $wcpoa_expired_attachments_name, $this->allowed_html_tags() );
                                                } else {
                                                    echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                }
                                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                    echo wp_kses( $wcpoa_bulk_file_expired_url_btn, $this->allowed_html_tags() );
                                                }
                                                echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                echo wp_kses( $wcpoa_bulk_expired_date_text, $this->allowed_html_tags() );
                                                $wcpoa_bulk_att_match = 'yes';
                                                echo '<div>';
                                            } else {
                                                echo '<div class="wcpoa_attachment">';
                                                echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                    echo wp_kses( $wcpoa_bulk_file_url_btn, $this->allowed_html_tags() );
                                                }
                                                echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                echo wp_kses( $wcpoa_bulk_expire_date_text, $this->allowed_html_tags() );
                                                $wcpoa_bulk_att_match = 'yes';
                                                echo '</div>';
                                            }
                                        } else {
                                            echo '<div class="wcpoa_attachment">';
                                            echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                            if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                echo wp_kses( $wcpoa_bulk_file_url_btn, $this->allowed_html_tags() );
                                            }
                                            echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                            $wcpoa_bulk_att_match = 'yes';
                                            echo '</div>';
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        /** Check Attachment tab want to display or not */
        if ( '' === $youtube_video_only && $wcpoa_bulk_att_match !== 'yes' ) {
            ?>
            <style type="text/css">
            #tab-title-wcpoa_product_tab, [id$="wcpoa_product_tab"], .wcpoa_product_tab_tab {
                display: none !important;
            }
            </style>
            <?php 
        }
        /** Check Attachment video tab want to display or not */
        if ( 'Yes' === $youtube_video_only && $showcase_video_tab !== 'yes' ) {
            ?>
            <style type="text/css">
            #tab-title-wcpoa_product_youtube_video_tab, [id$="wcpoa_product_youtube_video_tab"], .wcpoa_product_youtube_video_tab_tab {
                display: none !important;
            }
            </style>
            <?php 
        }
        /** Adding custom CSS for the attachment section */
        $attachment_custom_style = get_option( 'attachment_custom_style' );
        if ( isset( $attachment_custom_style ) && '' !== $attachment_custom_style ) {
            ?>
            <style type="text/css" class="custom_css_call_inline">
            <?php 
            echo esc_html( $attachment_custom_style );
            ?>
            </style>
            <?php 
        }
        do_action( 'after_wcpoa_product_tab_content' );
    }

    /**
     * Filter for plugin compatibility with wc subscription renewal
     *
     * @since 2.3.1
     * 
     */
    function wcpoa_subscription_renewal_compatibility( $other_data, $cart_item ) {
        // Check if 'wcpoa_order_attachment_order_arr' exists in subscription renewal meta
        if ( isset( $cart_item['subscription_renewal']['custom_line_item_meta']['wcpoa_order_attachment_order_arr'] ) || isset( $cart_item['subscription_resubscribe']['custom_line_item_meta']['wcpoa_order_attachment_order_arr'] ) ) {
            $tmp = array();
            // Iterate through other_data and filter out the custom meta
            foreach ( $other_data as $index => $array ) {
                if ( $array['key'] !== 'wcpoa_order_attachment_order_arr' ) {
                    $tmp[] = '';
                    // Add empty string to tmp
                }
            }
            $other_data = $tmp;
            // Update $other_data
        }
        return $other_data;
        // Return the modified data
    }

    /**
     * Get attachment icons or button
     *
     * @since 2.1.7
     * 
     * @param $attachment_id
     * @param $expired
     * @param $youtube_video
     */
    public function wcpoa_get_attachment_icons_or_button( $attachment_id, $expired = false, $youtube_video = 'no' ) {
        $wcpoa_attachments_type = get_post_mime_type( $attachment_id );
        $wcpoa_mime_type = explode( '/', $wcpoa_attachments_type );
        $wcpoa_att_type = ( isset( $wcpoa_mime_type['1'] ) ? $wcpoa_mime_type['1'] : $wcpoa_mime_type['0'] );
        $wcpoa_attachments_icons = WCPOA_PLUGIN_URL . 'public/images/default.png';
        $wcpoa_attachments_expired_icons = WCPOA_PLUGIN_URL . 'public/images/expired.png';
        $wcpoa_youtube_video_icons = WCPOA_PLUGIN_URL . 'public/images/video.png';
        if ( $wcpoa_att_type === 'png' || $wcpoa_att_type === 'jpeg' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/image.png';
        } elseif ( $wcpoa_att_type === 'pdf' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/pdf.png';
        } elseif ( $wcpoa_att_type === 'csv' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/csv.png';
        } elseif ( $wcpoa_att_type === 'video' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/video.png';
        } elseif ( $wcpoa_att_type === 'xml' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/xml.png';
        } elseif ( $wcpoa_att_type === 'msword' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/doc.png';
        } elseif ( $wcpoa_att_type === 'zip' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/zip.png';
        } elseif ( $wcpoa_att_type === 'vnd.openxmlformats-officedocument.spreadsheetml.sheet' ) {
            $wcpoa_attachments_icon = WCPOA_PLUGIN_URL . 'public/images/excel.png';
        } else {
            $wcpoa_attachments_icon = $wcpoa_attachments_icons;
        }
        $wcpoa_att_download_text = apply_filters( 'wcpoa_download_btn_text_filter', 'Download' );
        $wcpoa_att_view_text = apply_filters( 'wcpoa_view_btn_text_filter', 'View' );
        $wcpoa_download_btn = __( $wcpoa_att_download_text, 'woocommerce-product-attachment' );
        $wcpoa_view_btn = __( $wcpoa_att_view_text, 'woocommerce-product-attachment' );
        $wcpoa_video_btn = $wcpoa_view_btn;
        $wcpoa_att_btn = $wcpoa_download_btn;
        $wcpoa_att_ex_btn = $wcpoa_download_btn;
        if ( $expired ) {
            return $wcpoa_att_ex_btn;
        }
        if ( $youtube_video === 'yes' ) {
            return $wcpoa_video_btn;
        }
        return $wcpoa_att_btn;
    }

    /**
     * Get the product attachments
     *
     * @since 1.0.0
     * 
     * @param $product_id
     * @param $parameters
     */
    public function wcpoa_get_attachments_from_id( $product_id, $parameters = array() ) {
        if ( isset( $parameters['product_id'] ) && !empty( $parameters['product_id'] ) ) {
            $product_id = $parameters['product_id'];
        }
        if ( has_filter( 'wcpoa_md_cs_filter' ) ) {
            $product = wc_get_product( $product_id );
            $item_sku = $product->get_sku();
            $ids = wc_get_product_id_by_sku( $item_sku );
            $product_id = $ids;
        }
        $wcpoa_attachment_ids = get_post_meta( $product_id, 'wcpoa_attachments_id', true );
        $wcpoa_attachment_name = get_post_meta( $product_id, 'wcpoa_attachment_name', true );
        $wcpoa_attachment_description = get_post_meta( $product_id, 'wcpoa_attachment_description', true );
        $wcpoa_product_page_enable = get_post_meta( $product_id, 'wcpoa_product_page_enable', true );
        $wcpoa_product_logged_in_flag = get_post_meta( $product_id, 'wcpoa_product_logged_in_flag', true );
        $wcpoa_product_open_window_flag = get_post_meta( $product_id, 'wcpoa_product_open_window_flag', true );
        $wcpoa_attach_type = get_post_meta( $product_id, 'wcpoa_attach_type', true );
        $wcpoa_attachment_ext_url = get_post_meta( $product_id, 'wcpoa_attachment_ext_url', true );
        $wcpoa_attachment_url = get_post_meta( $product_id, 'wcpoa_attachment_url', true );
        $wcpoa_expired_date_enable = get_post_meta( $product_id, 'wcpoa_expired_date_enable', true );
        $wcpoa_expired_date = get_post_meta( $product_id, 'wcpoa_expired_date', true );
        $get_permalink_structure = get_permalink();
        $wcpoa_expired_date_tlabel = get_option( 'wcpoa_expired_date_label' );
        $user = wp_get_current_user();
        $wcpoa_att_download_restrict_flag = 0;
        $youtube_video_only = '';
        $wcpoa_att_download_restrict = get_option( 'wcpoa_att_download_restrict' );
        $wcpoa_show_attachment_size_flag = get_option( 'wcpoa_show_attachment_size_flag' );
        $wcpoa_restriction_msg = '';
        if ( $wcpoa_att_download_restrict === 'wcpoa_att_download_loggedin' ) {
            if ( is_user_logged_in() ) {
                $wcpoa_att_download_restrict_flag = 1;
            } else {
                $wcpoa_restriction_msg = __( 'Please Login To Download Attachment', 'woocommerce-product-attachment' );
            }
        } elseif ( $wcpoa_att_download_restrict === 'wcpoa_att_download_guest' ) {
            $wcpoa_att_download_restrict_flag = 1;
        }
        $wcpoa_att_download_visible_user = $user->roles;
        $prefixed_wcpoa_att_download_visible_user = preg_filter( '/^/', 'wcpoa_att_download_', $wcpoa_att_download_visible_user );
        if ( empty( $wcpoa_att_download_restrict ) ) {
            $wcpoa_att_download_restrict_flag = 1;
            // apply for all users
        } elseif ( in_array( 'wcpoa_att_download_guest', $wcpoa_att_download_restrict, true ) && !is_user_logged_in() ) {
            $wcpoa_att_download_restrict_flag = 1;
            // apply for guest users
        } elseif ( array_intersect( $prefixed_wcpoa_att_download_visible_user, $wcpoa_att_download_restrict ) ) {
            $wcpoa_att_download_restrict_flag = 1;
            // apply for admin user roles which is set by admin side
        } else {
            if ( is_user_logged_in() ) {
                $wcpoa_restriction_msg = __( 'Restrict To Download Attachment', 'woocommerce-product-attachment' );
            } else {
                $wcpoa_restriction_msg = __( 'Please Login To Download Attachment', 'woocommerce-product-attachment' );
            }
        }
        ?><p class="attachment-restriction-msg"><?php 
        esc_html_e( $wcpoa_restriction_msg, 'woocommerce-product-attachment' );
        ?></p><?php 
        if ( strpos( $get_permalink_structure, "?" ) ) {
            $wcpoa_attachment_url_arg = '&';
        } else {
            $wcpoa_attachment_url_arg = '?';
        }
        $current_date = gmdate( "Y/m/d" );
        $wcpoa_today_date = strtotime( $current_date );
        $wcpoa_bulk_att_match = 'no';
        if ( (int) $wcpoa_att_download_restrict_flag === 1 ) {
            if ( !empty( $wcpoa_attachment_ids ) ) {
                foreach ( (array) $wcpoa_attachment_ids as $key => $wcpoa_attachments_id ) {
                    $video_box = false;
                    $hide_video = false;
                    if ( !empty( $wcpoa_attachments_id ) ) {
                        $wcpoa_attachments_single_name = ( isset( $wcpoa_attachment_name[$key] ) && !empty( $wcpoa_attachment_name[$key] ) ? $wcpoa_attachment_name[$key] : '' );
                        $wcpoa_attach_type_single = ( isset( $wcpoa_attach_type[$key] ) && !empty( $wcpoa_attach_type[$key] ) ? $wcpoa_attach_type[$key] : 'file_upload' );
                        $wcpoa_attachment_file = ( isset( $wcpoa_attachment_url[$key] ) && !empty( $wcpoa_attachment_url[$key] ) ? $wcpoa_attachment_url[$key] : '' );
                        $wcpoa_attachment_ext_url_single = ( isset( $wcpoa_attachment_ext_url[$key] ) && !empty( $wcpoa_attachment_ext_url[$key] ) ? $wcpoa_attachment_ext_url[$key] : '' );
                        $wcpoa_product_pages_enable = ( isset( $wcpoa_product_page_enable[$key] ) && !empty( $wcpoa_product_page_enable[$key] ) ? $wcpoa_product_page_enable[$key] : '' );
                        $wcpoa_product_logged_in_flag_value = ( isset( $wcpoa_product_logged_in_flag[$key] ) && !empty( $wcpoa_product_logged_in_flag[$key] ) ? $wcpoa_product_logged_in_flag[$key] : '' );
                        $wcpoa_expired_dates_enable = ( isset( $wcpoa_expired_date_enable[$key] ) && !empty( $wcpoa_expired_date_enable[$key] ) ? $wcpoa_expired_date_enable[$key] : '' );
                        $wcpoa_expired_dates = ( isset( $wcpoa_expired_date[$key] ) && !empty( $wcpoa_expired_date[$key] ) ? $wcpoa_expired_date[$key] : '' );
                        $wcpoa_attachment_descriptions = ( isset( $wcpoa_attachment_description[$key] ) && !empty( $wcpoa_attachment_description[$key] ) ? $wcpoa_attachment_description[$key] : '' );
                        $attachment_id = $wcpoa_attachment_file;
                        // ID of attachment
                        $wcpoa_product_open_window_flag_val = ( isset( $wcpoa_product_open_window_flag[$key] ) && !empty( $wcpoa_product_open_window_flag[$key] ) ? $wcpoa_product_open_window_flag[$key] : '' );
                        $wcpoa_att_btn = '';
                        $wcpoa_att_ex_btn = '';
                        $wcpoa_attachments_name = '';
                        $wcpoa_file_url_btn = '';
                        $wcpoa_att_btn = $this->wcpoa_get_attachment_icons_or_button( $attachment_id );
                        if ( $wcpoa_product_pages_enable === "yes" ) {
                            if ( 'yes' === $wcpoa_product_logged_in_flag_value && is_user_logged_in() || 'no' === $wcpoa_product_logged_in_flag_value || '' === $wcpoa_product_logged_in_flag_value ) {
                                $wcpoa_attachment_expired_date = strtotime( $wcpoa_expired_dates );
                                if ( isset( $parameters['hide_title'] ) && !empty( $parameters['hide_title'] ) && "true" === $parameters['hide_title'] ) {
                                    $hide_me_cls = "wcpoa_hide_me";
                                } else {
                                    $hide_me_cls = "";
                                }
                                // get attachment download type
                                $wcpoa_product_download_type = get_option( 'wcpoa_product_download_type' );
                                if ( isset( $wcpoa_show_attachment_size_flag ) && 'yes' === $wcpoa_show_attachment_size_flag ) {
                                    $attachment_size = size_format( filesize( get_attached_file( $attachment_id ) ) );
                                    if ( isset( $attachment_size ) && '' !== $attachment_size && false !== $attachment_size ) {
                                        if ( isset( $parameters['hide_size_label'] ) && "true" === $parameters['hide_size_label'] ) {
                                            $wcpoa_att_btn = $wcpoa_att_btn;
                                        } else {
                                            $wcpoa_att_btn = $wcpoa_att_btn . '<span class="attachment_size">(' . $attachment_size . ')</span>';
                                        }
                                    }
                                }
                                $download_target = ( $wcpoa_product_open_window_flag_val === 'yes' ? 'target="_blank"' : '' );
                                $is_download = '';
                                if ( isset( $wcpoa_product_open_window_flag_val ) ) {
                                    $is_download = $download_target;
                                }
                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_link' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                    $wcpoa_attachments_name = '<h4 class="wcpoa_attachment_name ' . esc_attr( $hide_me_cls ) . ' "><a class="wcpoa_title_with_link" href="' . get_permalink() . $wcpoa_attachment_url_arg . 'attachment_id=' . $attachment_id . '&download_file=' . $wcpoa_attachments_id . '" rel="nofollow" ' . $is_download . '> ' . __( $wcpoa_attachments_single_name, 'woocommerce-product-attachment' ) . '</a></h4>';
                                } else {
                                    $wcpoa_attachments_name = '<h4 class="wcpoa_attachment_name ' . esc_attr( $hide_me_cls ) . ' ">' . __( $wcpoa_attachments_single_name, 'woocommerce-product-attachment' ) . '</h4>';
                                }
                                $wcpoa_file_url_btn = '<a class="wcpoa_attachmentbtn" href="' . get_permalink() . $wcpoa_attachment_url_arg . 'attachment_id=' . $attachment_id . '&download_file=' . $wcpoa_attachments_id . '" rel="nofollow" ' . $is_download . '> ' . $wcpoa_att_btn . '</a>';
                                $wcpoa_att_ex_btn = $this->wcpoa_get_attachment_icons_or_button( $attachment_id, true );
                                $wcpoa_file_expired_url_btn = '<a class="wcpoa_order_attachment_expire" rel="nofollow"> ' . $wcpoa_att_ex_btn . ' </a>';
                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_link' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                    $wcpoa_expired_attachments_name = '<h4 class="wcpoa_attachment_name ' . esc_attr( $hide_me_cls ) . ' "><a class="wcpoa_title_with_link wcpoa_expired_title_with_link"> ' . esc_html__( $wcpoa_attachments_single_name, 'woocommerce-product-attachment' ) . ' </a></h4>';
                                }
                                if ( isset( $parameters['hide_description'] ) && !empty( $parameters['hide_description'] ) && "true" === $parameters['hide_description'] ) {
                                    $hide_me_cls = "wcpoa_hide_me";
                                } else {
                                    $hide_me_cls = "";
                                }
                                if ( isset( $wcpoa_attachment_descriptions ) && !empty( $wcpoa_attachment_descriptions ) ) {
                                    $wcpoa_attachment_descriptions = '<p class="wcpoa_attachment_desc ' . esc_attr( $hide_me_cls ) . ' ">' . __( $wcpoa_attachment_descriptions, 'woocommerce-product-attachment' ) . '</p>';
                                }
                                if ( $wcpoa_expired_date_tlabel === 'no' ) {
                                    $wcpoa_expire_date_text = '';
                                    $wcpoa_expired_date_text = '';
                                } else {
                                    $wcpoa_expire_date_text = '<p class="order_att_expire_date"><span>*</span>' . __( 'This Attachment Expiry Date Is : ', 'woocommerce-product-attachment' ) . $wcpoa_expired_dates . '</p>';
                                    $wcpoa_expired_date_text = '<p class="order_att_expire_date"><span>*</span>' . __( 'This Attachment Expired.', 'woocommerce-product-attachment' ) . '</p>';
                                }
                                if ( 'no' === $wcpoa_expired_dates_enable ) {
                                    /** Custom video section start */
                                    if ( true === $video_box ) {
                                        echo '<div class="wcpoa_attachment">';
                                        echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                        echo $wcpoa_file_url_btn;
                                        //phpcs:ignore
                                        echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                        $wcpoa_bulk_att_match = 'yes';
                                        echo '</div>';
                                    } else {
                                        if ( false === $hide_video && 'Yes' !== $youtube_video_only ) {
                                            echo '<div class="wcpoa_attachment">';
                                            echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                            if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                echo wp_kses( $wcpoa_file_url_btn, $this->allowed_html_tags() );
                                            }
                                            echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                            $wcpoa_bulk_att_match = 'yes';
                                            echo '</div>';
                                        }
                                    }
                                    /** Custom video section end */
                                } else {
                                    if ( !empty( $wcpoa_attachment_expired_date ) ) {
                                        if ( $wcpoa_today_date > $wcpoa_attachment_expired_date ) {
                                            /** Custom video section start */
                                            if ( true === $video_box ) {
                                                echo '<div class="wcpoa_attachment">';
                                                echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                echo $wcpoa_file_url_btn;
                                                //phpcs:ignore
                                                echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                $wcpoa_bulk_att_match = 'yes';
                                                echo '</div>';
                                            } else {
                                                if ( false === $hide_video && 'Yes' !== $youtube_video_only ) {
                                                    echo '<div class="wcpoa_attachment">';
                                                    if ( !empty( $wcpoa_product_download_type ) && 'download_by_link' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                        echo wp_kses( $wcpoa_expired_attachments_name, $this->allowed_html_tags() );
                                                    } else {
                                                        echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                    }
                                                    if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                        echo wp_kses( $wcpoa_file_expired_url_btn, $this->allowed_html_tags() );
                                                    }
                                                    echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                    echo wp_kses( $wcpoa_expired_date_text, $this->allowed_html_tags() );
                                                    $wcpoa_bulk_att_match = 'yes';
                                                    echo '</div>';
                                                }
                                            }
                                            /** Custom video section end */
                                        } else {
                                            /** Custom video section start */
                                            if ( true === $video_box ) {
                                                echo '<div class="wcpoa_attachment">';
                                                echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                echo $wcpoa_file_url_btn;
                                                //phpcs:ignore
                                                echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                $wcpoa_bulk_att_match = 'yes';
                                                echo '</div>';
                                            } else {
                                                if ( false === $hide_video && 'Yes' !== $youtube_video_only ) {
                                                    echo '<div class="wcpoa_attachment">';
                                                    echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                    if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                        echo wp_kses( $wcpoa_file_url_btn, $this->allowed_html_tags() );
                                                    }
                                                    echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                    echo wp_kses( $wcpoa_expire_date_text, $this->allowed_html_tags() );
                                                    $wcpoa_bulk_att_match = 'yes';
                                                    echo '</div>';
                                                }
                                            }
                                            /** Custom video section end */
                                        }
                                    } else {
                                        /** Custom video section start */
                                        if ( true === $video_box ) {
                                            echo '<div class="wcpoa_attachment">';
                                            echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                            echo $wcpoa_file_url_btn;
                                            //phpcs:ignore
                                            echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                            $wcpoa_bulk_att_match = 'yes';
                                            echo '</div>';
                                        } else {
                                            if ( false === $hide_video && 'Yes' !== $youtube_video_only ) {
                                                echo '<div class="wcpoa_attachment">';
                                                echo wp_kses( $wcpoa_attachments_name, $this->allowed_html_tags() );
                                                if ( !empty( $wcpoa_product_download_type ) && 'download_by_btn' === $wcpoa_product_download_type || 'download_by_both' === $wcpoa_product_download_type ) {
                                                    echo wp_kses( $wcpoa_file_url_btn, $this->allowed_html_tags() );
                                                }
                                                echo wp_kses( $wcpoa_attachment_descriptions, $this->allowed_html_tags() );
                                                $wcpoa_bulk_att_match = 'yes';
                                                echo '</div>';
                                            }
                                        }
                                        /** Custom video section end */
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $wcpoa_bulk_att_match;
    }

    /**
     * Get the Checkout Page Attachments
     *
     * @since 2.1.7
     * 
     * @param $order_id
     */
    /**
     * Read checkout attachment IDs from an order (HPOS-safe).
     *
     * @since 2.3.6
     * @param int|WC_Order $order Order ID or object.
     * @return string Comma-separated attachment IDs.
     */
    private function wcpoa_get_checkout_attachment_ids( $order ) {
        if ( !$order instanceof WC_Order ) {
            $order = wc_get_order( $order );
        }
        if ( !$order instanceof WC_Order ) {
            return '';
        }
        return (string) $order->get_meta( '_wcpoa_checkout_attachment_ids', true );
    }

    /**
     * Get the Customer Orders Attachments
     *
     * @since 2.1.7
     * 
     * @param $order_id
     */
    public function wcpoa_get_customer_order_attachments( $order_id ) {
        require_once plugin_dir_path( __FILE__ ) . 'partials/wcpoa-get-order-attachments.php';
        /** Adding custom CSS for the attachment section */
        $attachment_custom_style = get_option( 'attachment_custom_style' );
        if ( isset( $attachment_custom_style ) && '' !== $attachment_custom_style ) {
            ?>
            <style type="text/css" class="custom_css_call_inline">
            <?php 
            echo esc_html( $attachment_custom_style );
            ?>
            </style>
            <?php 
        }
    }

    /**
     * Product attachments data save in order table.
     * 
     * @since 1.0.0
     *
     * @param $item_id
     * @param $item
     * @param $order_id
     */
    public function wcpoa_add_values_to_order_item_meta( $item_id, $item, $order_id ) {
        $item_product = new WC_Order_Item_Product($item);
        $product_id = $item_product->get_product_id();
        if ( has_filter( 'wcpoa_md_cs_filter' ) ) {
            $product = wc_get_product( $product_id );
            if ( !is_a( $product, 'WC_Product' ) ) {
                return;
            }
            $item_sku = $product->get_sku();
            $ids = wc_get_product_id_by_sku( $item_sku );
            $product_id = $ids;
        }
        $wcpoa_attachment_ids = get_post_meta( $product_id, 'wcpoa_attachments_id', true );
        $wcpoa_attachment_name = get_post_meta( $product_id, 'wcpoa_attachment_name', true );
        $wcpoa_attachment_description = get_post_meta( $product_id, 'wcpoa_attachment_description', true );
        $wcpoa_attachment_url = get_post_meta( $product_id, 'wcpoa_attachment_url', true );
        $wcpoa_product_open_window_flag = get_post_meta( $product_id, 'wcpoa_product_open_window_flag', true );
        $wcpoa_attach_type = get_post_meta( $product_id, 'wcpoa_attach_type', true );
        $wcpoa_order_status = get_post_meta( $product_id, 'wcpoa_order_status', true );
        $wcpoa_expired_date_enable = get_post_meta( $product_id, 'wcpoa_expired_date_enable', true );
        $wcpoa_expired_date = get_post_meta( $product_id, 'wcpoa_expired_date', true );
        if ( !empty( $wcpoa_attachment_ids ) ) {
            $wcpoa_order_attachment_order_arr = array(
                'wcpoa_attachment_ids'           => $wcpoa_attachment_ids,
                'wcpoa_attachment_name'          => $wcpoa_attachment_name,
                'wcpoa_att_order_description'    => $wcpoa_attachment_description,
                'wcpoa_attachment_url'           => $wcpoa_attachment_url,
                'wcpoa_product_open_window_flag' => $wcpoa_product_open_window_flag,
                'wcpoa_attach_type'              => $wcpoa_attach_type,
                'wcpoa_order_status'             => $wcpoa_order_status,
                'wcpoa_expired_date_enable'      => $wcpoa_expired_date_enable,
                'wcpoa_order_attachment_expired' => $wcpoa_expired_date,
            );
            wc_add_order_item_meta( $item_id, 'wcpoa_order_attachment_order_arr', $wcpoa_order_attachment_order_arr );
        }
    }

    /**
     * Product attachments data show on thankyou page.
     *
     * @since    1.0.0
     * 
     * @param    $order_id
     */
    public function wcpoa_order_data_show_on_thankyou( $order_id ) {
        $wc_order = wc_get_order( $order_id );
        if ( !is_a( $wc_order, 'WC_Order' ) ) {
            return;
        }
        $order_id = $wc_order->get_id();
        $this->wcpoa_get_customer_order_attachments( $order_id );
    }

    /**
     * Product attachments data show on my account page.
     *
     * @since 1.0.0
     * 
     * @param $order_id
     */
    public function wcpoa_order_data_show_my_account( $order_id ) {
        $wc_order = wc_get_order( $order_id );
        if ( !is_a( $wc_order, 'WC_Order' ) ) {
            return;
        }
        $order_id = $wc_order->get_id();
        $this->wcpoa_get_customer_order_attachments( $order_id );
    }

    /**
     * Product attachments data show on email.
     *
     * @since 1.0.0
     * 
     * @param $order_id
     */
    public function wcpoa_order_data_show_email( $order_id ) {
        $wc_order = wc_get_order( $order_id );
        if ( !is_a( $wc_order, 'WC_Order' ) ) {
            return;
        }
        $order_id = $wc_order->get_id();
        $this->wcpoa_get_customer_order_attachments( $order_id );
    }

    /**
     * Emails Real Attachments.
     *
     * @since 1.0.0
     * 
     * @param $attachments
     * @param $email_id
     * @param $order
     */
    public function wcpoa_emails_attach_downloadables( $attachments, $email_id, $order ) {
        if ( !is_array( $attachments ) ) {
            $attachments = array();
        }
        $order_id = null;
        if ( is_array( $order ) ) {
            if ( isset( $order['order_id'] ) ) {
                $order_id = $order['order_id'];
                $order = wc_get_order( $order_id );
            } else {
                return $attachments;
            }
        }
        if ( !is_a( $order, 'WC_Order' ) ) {
            return $attachments;
        }
        $order_id = $order->get_id();
        $wcpoa_email_order_status = get_option( 'wcpoa_email_order_status' );
        $wcpoa_flag = "false";
        if ( empty( $wcpoa_email_order_status ) ) {
            if ( $email_id === 'customer_completed_order' || $email_id === 'customer_on_hold_order' || $email_id === 'customer_processing_order' ) {
                $wcpoa_flag = "true";
            }
        } else {
            if ( in_array( $email_id, $wcpoa_email_order_status, true ) ) {
                $wcpoa_flag = "true";
            }
        }
        if ( "true" === $wcpoa_flag ) {
            // start
            $order_data = $order->get_data();
            $order_time = ( isset( $order_data['date_created'] ) && !empty( $order_data['date_created'] ) ? $order_data['date_created']->date( 'Y/m/d H:i:s' ) : '' );
            $items = $order->get_items( array('line_item') );
            $items_order_status = $order->get_status();
            $current_date = gmdate( "Y/m/d" );
            $wcpoa_today_date = strtotime( $current_date );
            $wcpoa_today_date_time = current_time( 'Y/m/d H:i:s' );
            $wcpoa_att_values_key = array();
            $wcpoa_bulk_att_data = get_option( 'wcpoa_bulk_attachment_data' );
            $wcpoa_bulk_att_values_key = array();
            $wcpoa_bulk_att_product_key = array();
            //Bulk Attachement
            $wcpoa_attachments_id_bulk = array();
            if ( !empty( $items ) && is_array( $items ) ) {
                foreach ( $items as $item_id => $item ) {
                    $_product = wc_get_product( $item['product_id'] );
                    if ( !is_a( $_product, 'WC_Product' ) ) {
                        continue;
                    }
                    $wcpoa_order_attachment_items = wc_get_order_item_meta( $item_id, 'wcpoa_order_attachment_order_arr', true );
                    $wcpoa_order_product_variation_id = $item['variation_id'];
                    if ( !empty( $wcpoa_order_attachment_items ) ) {
                        $wcpoa_attachment_ids = ( isset( $wcpoa_order_attachment_items['wcpoa_attachment_ids'] ) && !empty( $wcpoa_order_attachment_items['wcpoa_attachment_ids'] ) ? $wcpoa_order_attachment_items['wcpoa_attachment_ids'] : '' );
                        $wcpoa_attachment_url = ( isset( $wcpoa_order_attachment_items['wcpoa_attachment_url'] ) && !empty( $wcpoa_order_attachment_items['wcpoa_attachment_url'] ) ? $wcpoa_order_attachment_items['wcpoa_attachment_url'] : '' );
                        $wcpoa_attach_type = ( isset( $wcpoa_order_attachment_items['wcpoa_attach_type'] ) && !empty( $wcpoa_order_attachment_items['wcpoa_attach_type'] ) ? $wcpoa_order_attachment_items['wcpoa_attach_type'] : '' );
                        $wcpoa_order_attachment_expired = ( isset( $wcpoa_order_attachment_items['wcpoa_order_attachment_expired'] ) && !empty( $wcpoa_order_attachment_items['wcpoa_order_attachment_expired'] ) ? $wcpoa_order_attachment_items['wcpoa_order_attachment_expired'] : '' );
                        $wcpoa_order_product_variation_value = ( isset( $wcpoa_order_attachment_items['wcpoa_order_product_variation'] ) && !empty( $wcpoa_order_attachment_items['wcpoa_order_product_variation'] ) ? $wcpoa_order_attachment_items['wcpoa_order_product_variation'] : array() );
                        $wcpoa_order_status = $wcpoa_order_attachment_items['wcpoa_order_status'];
                        $attached_variations = array();
                        if ( !empty( $wcpoa_order_product_variation_value ) && is_array( $wcpoa_order_product_variation_value ) ) {
                            foreach ( $wcpoa_order_product_variation_value as $var_list ) {
                                if ( !empty( $var_list ) && is_array( $var_list ) ) {
                                    foreach ( $var_list as $var_id ) {
                                        $attached_variations[] = $var_id;
                                    }
                                }
                            }
                        }
                        $selected_variation_id = $item->get_variation_id();
                        if ( !empty( $selected_variation_id ) && is_array( $attached_variations ) && in_array( (int) $selected_variation_id, convert_array_to_int( $attached_variations ), true ) ) {
                            if ( !empty( $wcpoa_attachment_ids ) && is_array( $wcpoa_attachment_ids ) ) {
                                //End Woo Product Attachment Order Tab
                                foreach ( $wcpoa_attachment_ids as $key => $wcpoa_attachments_id ) {
                                    if ( !empty( $wcpoa_attachments_id ) || $wcpoa_attachments_id !== '' ) {
                                        if ( !in_array( $wcpoa_attachments_id, $wcpoa_att_values_key, true ) ) {
                                            $wcpoa_order_product_variation = ( isset( $wcpoa_order_product_variation_value[$wcpoa_attachments_id] ) && !empty( $wcpoa_order_product_variation_value[$wcpoa_attachments_id] ) ? $wcpoa_order_product_variation_value[$wcpoa_attachments_id] : array() );
                                            $wcpoa_attachment_file = ( isset( $wcpoa_attachment_url[$key] ) && !empty( $wcpoa_attachment_url[$key] ) ? $wcpoa_attachment_url[$key] : '' );
                                            if ( is_array( $wcpoa_order_product_variation ) && in_array( (int) $selected_variation_id, convert_array_to_int( $wcpoa_order_product_variation ), true ) ) {
                                                $wcpoa_att_values_key[] = $wcpoa_attachments_id;
                                                $wcpoa_attachment_type = ( isset( $wcpoa_attach_type[$key] ) && !empty( $wcpoa_attach_type[$key] ) ? $wcpoa_attach_type[$key] : 'file_upload' );
                                                $wcpoa_attachment_file = ( isset( $wcpoa_attachment_url[$key] ) && !empty( $wcpoa_attachment_url[$key] ) ? $wcpoa_attachment_url[$key] : '' );
                                                $wcpoa_order_attachment_expired_date = ( isset( $wcpoa_order_attachment_expired[$key] ) && !empty( $wcpoa_order_attachment_expired[$key] ) ? $wcpoa_order_attachment_expired[$key] : '' );
                                                $wcpoa_attachment_expired_date = strtotime( $wcpoa_order_attachment_expired_date );
                                                if ( $wcpoa_attachment_type === "file_upload" ) {
                                                    if ( !empty( $wcpoa_attachment_expired_date ) ) {
                                                        if ( $wcpoa_today_date > $wcpoa_attachment_expired_date ) {
                                                        } else {
                                                            $attachments[] = get_attached_file( $wcpoa_attachment_file );
                                                        }
                                                    } else {
                                                        $attachments[] = get_attached_file( $wcpoa_attachment_file );
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        } else {
                            if ( !empty( $wcpoa_attachment_ids ) && is_array( $wcpoa_attachment_ids ) ) {
                                //End Woo Product Attachment Order Tab
                                foreach ( $wcpoa_attachment_ids as $key => $wcpoa_attachments_id ) {
                                    if ( !empty( $wcpoa_attachments_id ) || $wcpoa_attachments_id !== '' ) {
                                        if ( !in_array( $wcpoa_attachments_id, $wcpoa_att_values_key, true ) ) {
                                            $wcpoa_att_values_key[] = $wcpoa_attachments_id;
                                            $wcpoa_attachment_type = ( isset( $wcpoa_attach_type[$key] ) && !empty( $wcpoa_attach_type[$key] ) ? $wcpoa_attach_type[$key] : 'file_upload' );
                                            $wcpoa_attachment_file = ( isset( $wcpoa_attachment_url[$key] ) && !empty( $wcpoa_attachment_url[$key] ) ? $wcpoa_attachment_url[$key] : '' );
                                            $wcpoa_expired_date_enable = ( isset( $wcpoa_expired_date_enable[$key] ) && !empty( $wcpoa_expired_date_enable[$key] ) ? $wcpoa_expired_date_enable[$key] : '' );
                                            $wcpoa_order_attachment_expired_date = ( isset( $wcpoa_order_attachment_expired[$key] ) && !empty( $wcpoa_order_attachment_expired[$key] ) ? $wcpoa_order_attachment_expired[$key] : '' );
                                            $wcpoa_attachment_time_amount_concate_single = "";
                                            $attachment_id = $wcpoa_attachment_file;
                                            // ID of attachment
                                            $wcpoa_attachment_expired_date = strtotime( $wcpoa_order_attachment_expired_date );
                                            if ( $wcpoa_attachment_type === "file_upload" ) {
                                                if ( !empty( $wcpoa_attachment_expired_date ) && $wcpoa_expired_date_enable === "yes" ) {
                                                    if ( $wcpoa_today_date > $wcpoa_attachment_expired_date ) {
                                                    } else {
                                                        $attachments[] = get_attached_file( $wcpoa_attachment_file );
                                                    }
                                                } elseif ( !empty( $wcpoa_attachment_time_amount_concate_single ) && $wcpoa_expired_date_enable === "time_amount" ) {
                                                } else {
                                                    $attachments[] = get_attached_file( $wcpoa_attachment_file );
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                    //Bulk Attachment
                    if ( !empty( $items ) ) {
                        $terms = get_the_terms( $item['product_id'], 'product_cat' );
                        //Product Category Get
                        if ( !empty( $wcpoa_bulk_att_data ) ) {
                            foreach ( $wcpoa_bulk_att_data as $att_new_key => $wcpoa_bulk_att_values ) {
                                if ( !array_key_exists( 'wcpoa_attach_view', $wcpoa_bulk_att_values ) || "enable" === $wcpoa_bulk_att_values['wcpoa_attach_view'] ) {
                                    if ( !in_array( $att_new_key, $wcpoa_bulk_att_product_key, true ) ) {
                                        $wcpoa_is_condition = ( isset( $wcpoa_bulk_att_values['wcpoa_is_condition'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_is_condition'] ) ? $wcpoa_bulk_att_values['wcpoa_is_condition'] : '' );
                                        $wcpoa_attachments_bulk_id = ( !empty( $wcpoa_bulk_att_values['wcpoa_attachments_id'] ) ? $wcpoa_bulk_att_values['wcpoa_attachments_id'] : '' );
                                        $wcpoa_bulk_attachment_type = ( isset( $wcpoa_bulk_att_values['wcpoa_attach_type'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attach_type'] ) ? $wcpoa_bulk_att_values['wcpoa_attach_type'] : '' );
                                        $wcpoa_expired_date_enable = ( isset( $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] ) ? $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] : '' );
                                        $wcpoa_expired_dates = ( isset( $wcpoa_bulk_att_values['wcpoa_expired_date'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_expired_date'] ) ? $wcpoa_bulk_att_values['wcpoa_expired_date'] : '' );
                                        $wcpoa_attachment_time_amount = ( isset( $wcpoa_bulk_att_values['wcpoa_attachment_time_amount'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attachment_time_amount'] ) ? $wcpoa_bulk_att_values['wcpoa_attachment_time_amount'] : '' );
                                        $wcpoa_attachment_time_type = ( isset( $wcpoa_bulk_att_values['wcpoa_attachment_time_type'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_attachment_time_type'] ) ? $wcpoa_bulk_att_values['wcpoa_attachment_time_type'] : '' );
                                        $wcpoa_time_amount_concate = $wcpoa_attachment_time_amount . " " . $wcpoa_attachment_time_type;
                                        $wcpoa_bulk_att_values_key[] = $att_new_key;
                                        $wcpoa_order_bulk_status = ( isset( $wcpoa_bulk_att_values['wcpoa_order_status'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_order_status'] ) ? $wcpoa_bulk_att_values['wcpoa_order_status'] : '' );
                                        $wcpoa_order_status_new = str_replace( 'wcpoa-wc-', '', $wcpoa_order_bulk_status );
                                    }
                                }
                            }
                        }
                    }
                }
            }
            // over
            /* Attachments from user checkout */
            $wcpoa_checkout_all_ids = $this->wcpoa_get_checkout_attachment_ids( $order_id );
            if ( !empty( $wcpoa_checkout_all_ids ) && "" !== $wcpoa_checkout_all_ids ) {
                $id_checkout_array = explode( ",", $wcpoa_checkout_all_ids );
                foreach ( $id_checkout_array as $wcpoa_checkout_id ) {
                    $attachment_file = get_attached_file( $wcpoa_checkout_id );
                    $attachments[] = $attachment_file;
                }
            }
            /* Attachments from admin order status */
            $wcpoa_all_ids = '';
            if ( class_exists( 'Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && OrderUtil::custom_orders_table_usage_is_enabled() ) {
                $_order = wc_get_order( $order_id );
                $wcpoa_all_ids = $_order->get_meta( '_wcpoa_order_attachments', true );
            } else {
                $wcpoa_all_ids = get_post_meta( $order_id, '_wcpoa_order_attachments', true );
            }
            if ( !empty( $wcpoa_all_ids ) && "" !== $wcpoa_all_ids ) {
                $id_array = explode( ",", $wcpoa_all_ids );
                foreach ( $id_array as $wcpoa_id ) {
                    $attachment_file = get_attached_file( $wcpoa_id );
                    $attachments[] = $attachment_file;
                }
            }
        }
        /**
         * Filter the list of physical file paths attached to WooCommerce order emails.
         * Return an empty array to attach no files, or a modified list of paths.
         *
         * @since 2.3.3
         *
         * @param array $attachments File paths to attach.
         * @example add_filter( 'wcpoa_email_attachments', '__return_false' );
         */
        $filtered_attachments = apply_filters( 'wcpoa_email_attachments', $attachments );
        return ( is_array( $filtered_attachments ) ? $filtered_attachments : array() );
    }

    /**
     * Emails Attachment
     *
     * @since 1.0.0
     * 
     * @param $order
     * @param $sent_to_admin
     * @param $plain_text
     * @param $email
     */
    public function wcpoa_woocommerce_email_order_attachment(
        $order,
        $sent_to_admin,
        $plain_text,
        $email
    ) {
        if ( is_customize_preview() ) {
            return;
        }
        $order_id = $order->get_id();
        $this->wcpoa_order_data_show_email( $order_id );
    }

    /**
     * Add order column in order listing page
     *
     * @since 1.0.0
     * 
     * @param $columns
     */
    public function wcpoa_woocommerce_add_account_orders_column( $columns ) {
        $wcpoa_product_tname = get_option( 'wcpoa_product_tab_name' );
        $columns['wcpoa-attachment'] = __( $wcpoa_product_tname, 'woocommerce-product-attachment' );
        return $columns;
    }

    /**
     * Add order column data in order listing page
     *
     * @since 1.0.0
     * 
     * @param $order
     */
    public function wcpoa_woocommerce_add_account_orders_column_rows( $order ) {
        $items = $order->get_items( array('line_item') );
        $wcpoa_attachmen_order_url = $order->get_view_order_url();
        $items_order_status = $order->get_status();
        $wcpoa_bulk_att_data = get_option( 'wcpoa_bulk_attachment_data' );
        $wcpoa_bulk_att_values_key = array();
        $wcpoa_bulk_att_product_key = array();
        $wcpoa_attachments_id_bulk = array();
        $current_date = gmdate( "Y/m/d" );
        $wcpoa_today_date = strtotime( $current_date );
        $wcpoa_today_date_time = current_time( 'Y/m/d H:i:s' );
        if ( !empty( $items ) && is_array( $items ) ) {
            foreach ( $items as $item_id => $item ) {
                $_product = wc_get_product( $item['product_id'] );
                if ( !is_a( $_product, 'WC_Product' ) ) {
                    return;
                }
                $wcpoa_order_attachment_items = wc_get_order_item_meta( $item_id, 'wcpoa_order_attachment_order_arr', true );
                if ( !empty( $wcpoa_order_attachment_items ) ) {
                    $wcpoa_attachment_ids = $wcpoa_order_attachment_items['wcpoa_attachment_ids'];
                    if ( $wcpoa_attachment_ids ) {
                        ?>
                        <a href="<?php 
                        echo esc_url( $wcpoa_attachmen_order_url );
                        ?>" class="woocommerce-button button view">
                            <?php 
                        esc_html_e( 'View', 'woocommerce-product-attachment' );
                        ?>
                        </a>
                        <?php 
                        break;
                    }
                }
                //Bulk Attachment
                $bulk_index = 1;
                if ( !empty( $wcpoa_bulk_att_data ) ) {
                    foreach ( $wcpoa_bulk_att_data as $att_new_key => $wcpoa_bulk_att_values ) {
                        if ( !array_key_exists( 'wcpoa_attach_view', $wcpoa_bulk_att_values ) || "enable" === $wcpoa_bulk_att_values['wcpoa_attach_view'] ) {
                            if ( !in_array( $att_new_key, $wcpoa_bulk_att_product_key, true ) ) {
                                $wcpoa_bulk_att_visibility = ( isset( $wcpoa_bulk_att_values['wcpoa_att_visibility'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_att_visibility'] ) ? $wcpoa_bulk_att_values['wcpoa_att_visibility'] : '' );
                                $wcpoa_is_condition = ( isset( $wcpoa_bulk_att_values['wcpoa_is_condition'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_is_condition'] ) ? $wcpoa_bulk_att_values['wcpoa_is_condition'] : '' );
                                $wcpoa_expired_date_enable = ( isset( $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] ) ? $wcpoa_bulk_att_values['wcpoa_expired_date_enable'] : '' );
                                $wcpoa_expired_dates = ( isset( $wcpoa_bulk_att_values['wcpoa_expired_date'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_expired_date'] ) ? $wcpoa_bulk_att_values['wcpoa_expired_date'] : '' );
                                $wcpoa_order_status = ( isset( $wcpoa_bulk_att_values['wcpoa_order_status'] ) && !empty( $wcpoa_bulk_att_values['wcpoa_order_status'] ) ? $wcpoa_bulk_att_values['wcpoa_order_status'] : '' );
                                $wcpoa_attachment_expired_date = strtotime( $wcpoa_expired_dates );
                                // Time amount check is done by checking if both amount and type are set
                                $wcpoa_order_status_val = str_replace( 'wcpoa-wc-', '', $wcpoa_order_status );
                                $wcpoa_order_status_new = ( !empty( $wcpoa_order_status_val ) ? $wcpoa_order_status_val : array() );
                                $wcpoa_bulk_att_values_key[] = $att_new_key;
                                if ( $wcpoa_bulk_att_visibility === 'order_details_page' || $wcpoa_bulk_att_visibility === 'wcpoa_all' ) {
                                    if ( empty( $wcpoa_order_status_new ) || in_array( $items_order_status, $wcpoa_order_status_new, true ) ) {
                                        if ( $wcpoa_is_condition === 'no' ) {
                                            $wcpoa_att_id = $wcpoa_bulk_att_values['wcpoa_attachments_id'];
                                            if ( empty( $wcpoa_attachments_id_bulk ) || !in_array( $wcpoa_att_id, $wcpoa_attachments_id_bulk, true ) ) {
                                                ?>
                                                    <a href="<?php 
                                                echo esc_url( $wcpoa_attachmen_order_url );
                                                ?>" class="woocommerce-button button view">
                                                        <?php 
                                                esc_html_e( 'View', 'woocommerce-product-attachment' );
                                                ?>
                                                    </a>
                                                    <?php 
                                                $bulk_index++;
                                                break;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                if ( $bulk_index > 1 ) {
                    break;
                }
            }
        }
    }

    /**
     * Emails Attachment custome style
     *
     * @since 1.0.0
     */
    public function wcpoa_woocommerce_email_add_css_to_email_attachment() {
        $wcpoa_att_download_btn = get_option( 'wcpoa_att_download_btn' );
        if ( $wcpoa_att_download_btn === 'wcpoa_att_icon' ) {
            echo '<style type="text/css">
                        .wcpoa_attachment{margin:16px 0;}
                        a.wcpoa_attachmentbtn{padding:10px;background:#ebe9eb;color:#000;display:inline-block;text-align:center;}
                        a.wcpoa_order_attachment_expire{padding:10px;background:#ebe9eb;color:#000;cursor:no-drop;box-shadow:none;display:inline-block;}
                        .wcpoa_attachment_desc{padding:8px 0px;margin:0;}
                        .order_att_expire_date{padding: 8px 0px;margin:0;}
                        a.wcpoa_attachmentbtn img{display:block;margin:0 auto 6px;width:auto;max-width:48px;}
                        a.wcpoa_order_attachment_expire img{display:block;margin:0 auto 6px;width:auto;max-width:48px;}
                        a.wcpoa_expired_title_with_link{color:#baa6b6;cursor:no-drop;}
                </style>';
        } else {
            echo '<style type="text/css">
                        .wcpoa_attachment{margin:16px 0;}
                        a.wcpoa_attachmentbtn{padding:10px;background:#35a87b;color:#fff;display:inline-block;text-align:center;text-decoration:none;}
                        a.wcpoa_order_attachment_expire{padding:10px;background:#ccc;color:#ffffff;cursor:no-drop;box-shadow:none;display:inline-block;text-decoration:none;}
                        .wcpoa_attachment_desc{padding:8px 0px;margin:0;}
                        .order_att_expire_date{padding:8px 0px;margin:0;}
                        a.wcpoa_attachmentbtn .attachment_size{display:block;}
                        a.wcpoa_expired_title_with_link{color:#baa6b6;cursor:no-drop;}
                </style>';
        }
    }

    /**
     * Checkout page files form.
     *
     * @since 1.0.0
     */
    public function wcpoa_order_checkout_attachment_form() {
        if ( $this->wcpoa_is_block_checkout() ) {
            return;
        }
        $this->wcpoa_render_checkout_attachment_file_form();
    }

    /**
     * Output the hidden file input form for Checkout Block pages.
     *
     * Classic checkout uses woocommerce_before_checkout_form; that hook does not run for blocks.
     *
     * @since 2.3.4
     */
    public function wcpoa_order_checkout_attachment_form_for_blocks() {
        if ( !is_checkout() || is_order_received_page() || !$this->wcpoa_is_block_checkout() ) {
            return;
        }
        if ( !$this->wcpoa_is_checkout_attachment_enabled() ) {
            return;
        }
        $this->wcpoa_render_checkout_attachment_file_form();
    }

    /**
     * Render the hidden multipart form used to pick checkout attachment files.
     *
     * @since 2.3.4
     */
    private function wcpoa_render_checkout_attachment_file_form() {
        ?>
        <form name="wcpoa_checkout_attachment" id="wcpoa_checkout_attachment" method="post" action="" enctype="multipart/form-data" style="visibility: hidden; display: none; opacity: 0;">
            <input type="file" name="wcpoa_order_file_attachment" id="wcpoa_order_file_attachment" style="display:none;" onchange="fileSelected(this)" />
        </form>
        <?php 
    }

    /**
     * Checkout page attachment data store proceed
     *
     * @since 1.0.0
     * 
     * @param $address_fields
     */
    public function wcpoa_order_checkout_shipping_fields( $address_fields ) {
        $address_fields['wcpoa_order_file_attachment_ids'] = array(
            'type'     => 'hidden',
            'required' => false,
            'class'    => array('wcpoa_order_file_ids'),
            'clear'    => true,
        );
        return $address_fields;
    }

    /**
     * Checkout page attachment data store proceed
     *
     * @since 1.0.0
     * 
     * @param $order_id
     * @param $posted_data
     * @param $order
     */
    public function wcpoa_order_checkout_attachment_save_processed( $order_id, $posted_data, $order ) {
        $wcpoa_all_ids = ( isset( $posted_data['wcpoa_order_file_attachment_ids'] ) ? $posted_data['wcpoa_order_file_attachment_ids'] : '' );
        $this->wcpoa_persist_checkout_attachment_ids( $order_id, $wcpoa_all_ids, $order );
    }

    /**
     * Persist checkout attachments submitted through the Checkout Block / Store API.
     *
     * @since 2.3.4
     *
     * @param \WC_Order        $order   Order object.
     * @param \WP_REST_Request $request Request object.
     */
    public function wcpoa_store_api_checkout_attachment_save( $order, $request ) {
        $extensions = $request->get_param( 'extensions' );
        if ( empty( $extensions ) || !is_array( $extensions ) ) {
            return;
        }
        $params = ( isset( $extensions['woocommerce-product-attachment'] ) ? $extensions['woocommerce-product-attachment'] : array() );
        if ( empty( $params ) || !is_array( $params ) ) {
            return;
        }
        $wcpoa_all_ids = ( isset( $params['attachment_ids'] ) ? $params['attachment_ids'] : '' );
        if ( empty( $wcpoa_all_ids ) ) {
            return;
        }
        $this->wcpoa_persist_checkout_attachment_ids( $order->get_id(), $wcpoa_all_ids, $order );
    }

    /**
     * Save checkout attachment IDs onto an order.
     *
     * @since 2.3.4
     *
     * @param int            $order_id Order ID.
     * @param string         $wcpoa_all_ids Comma-separated attachment IDs.
     * @param \WC_Order|null $order Order object when available.
     */
    private function wcpoa_persist_checkout_attachment_ids( $order_id, $wcpoa_all_ids, $order = null ) {
        if ( empty( $wcpoa_all_ids ) ) {
            return;
        }
        $ids = array_filter( array_map( 'absint', explode( ',', (string) $wcpoa_all_ids ) ) );
        if ( empty( $ids ) ) {
            return;
        }
        $wcpoa_all_ids = implode( ',', $ids );
        if ( $order instanceof WC_Order ) {
            $order->update_meta_data( '_wcpoa_checkout_attachment_ids', $wcpoa_all_ids );
            $order->save();
            return;
        }
        if ( class_exists( 'Automattic\\WooCommerce\\Utilities\\OrderUtil' ) ) {
            if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
                $order = wc_get_order( $order_id );
                if ( $order ) {
                    $order->update_meta_data( '_wcpoa_checkout_attachment_ids', $wcpoa_all_ids );
                    $order->save();
                }
                return;
            }
        }
        update_post_meta( $order_id, '_wcpoa_checkout_attachment_ids', $wcpoa_all_ids );
    }

    /**
     * Checkout page attachment.
     *
     * @since 1.0.0
     * 
     * @param $checkout
     */
    public function wcpoa_order_checkout_attachment( $checkout ) {
        // Checkout Block UI is rendered via Slot Fill in JS.
        if ( $this->wcpoa_is_block_checkout() ) {
            return;
        }
        if ( !$this->wcpoa_is_checkout_attachment_enabled() ) {
            return;
        }
        $wcpoa_checkout_att_btn = apply_filters( 'wcpoa_checkout_attachment_button', 'Add Attachment' );
        ?>
        <div class="wcpoa_order_attachments">
            <div class="wcpoa_order_attachments_btn">
                <input type="button" value="<?php 
        esc_attr_e( $wcpoa_checkout_att_btn, 'woocommerce-product-attachment' );
        ?>" onclick="openAttachment()" id="wcpoa-order-file-attachment-opn">
                <input type="hidden" name="wcpoa_order_file_attachment_ids" id="wcpoa_order_file_attachment_ids">
                
                <div class="wcpoa-checkout-attachment-info" style="margin-top: 5px;">
                    <div class="wcpoa-supported-formats">
                        <small class="wcpoa-format-info">
                            <?php 
        esc_html_e( 'Supported formats:', 'woocommerce-product-attachment' );
        ?>
                            <strong><?php 
        esc_html_e( 'PDF, DOC, DOCX, JPG, JPEG, PNG, GIF, ZIP, TXT, XLS, XLSX, PPT, MOV', 'woocommerce-product-attachment' );
        ?></strong>
                        </small>
                        <br>
                        <small class="wcpoa-size-limit">
                            <?php 
        $max_upload_size = wp_max_upload_size();
        printf( esc_html__( 'Maximum file size: %s', 'woocommerce-product-attachment' ), esc_html( size_format( $max_upload_size ) ) );
        ?>
                        </small>
                    </div>
                </div>
            </div>
            <div class="wcpoa_order_attachments_items">
                <a href="javascript:void(0)" style="display:none;" id="wcpoa-clear-aitem" onclick="wcpoa_reset_files(this)">Clear</a>
            </div>
        </div>
        <?php 
    }

    /**
     * Save checkout page attachments.
     *
     * @since 1.0.0
     */
    public function wcpoa_order_checkout_attachment_save() {
        // Security check
        check_ajax_referer( 'public_ajax_verification', 'security' );
        // Save checkout attachments
        require_once ABSPATH . "wp-load.php";
        require_once ABSPATH . "wp-admin/includes/image.php";
        require_once ABSPATH . "wp-admin/includes/file.php";
        require_once ABSPATH . "wp-admin/includes/media.php";
        if ( isset( $_FILES['file'] ) && !empty( $_FILES['file'] ) ) {
            $files = $_FILES['file'];
            //phpcs:ignore
            $tmp = $files['tmp_name'];
            $file_array = array();
            $file_array['name'] = $files['name'];
            $file_array['tmp_name'] = $tmp;
            // If error storing temporarily, unlink
            if ( is_wp_error( $tmp ) ) {
                $file_array['tmp_name'] = '';
            }
            // do the validation and storage stuff
            $id = media_handle_sideload( $file_array, 0 );
            // If error storing permanently, unlink
            if ( is_wp_error( $id ) ) {
                $id = "";
            }
        } else {
            $id = '';
        }
        echo esc_html( $id );
        die;
    }

    /**
     * Allow HTML tags
     *
     * @since 1.0.0
     * 
     * @param $tags
     */
    public function allowed_html_tags( $tags = array() ) {
        $allowed_tags = array(
            'a'        => array(
                'href'     => array(),
                'title'    => array(),
                'target'   => array(),
                'class'    => array(),
                'download' => array(),
            ),
            'ul'       => array(
                'class' => array(),
            ),
            'span'     => array(
                'class' => array(),
            ),
            'li'       => array(
                'class' => array(),
            ),
            'p'        => array(
                'class' => array(),
            ),
            'img'      => array(
                'href'  => array(),
                'title' => array(),
                'class' => array(),
                'src'   => array(),
            ),
            'h1'       => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'h2'       => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'h3'       => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'h4'       => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'div'      => array(
                'class'     => array(),
                'id'        => array(),
                "data-max"  => array(),
                "data-min"  => array(),
                "stlye"     => array(),
                "data-name" => array(),
                "data-type" => array(),
                "data-key"  => array(),
            ),
            'select'   => array(
                'id'       => array(),
                'name'     => array(),
                'class'    => array(),
                'multiple' => array(),
                'style'    => array(),
            ),
            'input'    => array(
                'id'    => array(),
                'value' => array(),
                'name'  => array(),
                'class' => array(),
                'type'  => array(),
            ),
            'textarea' => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'td'       => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'tr'       => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'tbody'    => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'table'    => array(
                'id'    => array(),
                'name'  => array(),
                'class' => array(),
            ),
            'option'   => array(
                'id'       => array(),
                'selected' => array(),
                'name'     => array(),
                'value'    => array(),
            ),
            'br'       => array(),
            'em'       => array(),
            'strong'   => array(),
            'label'    => array(
                'for' => array(),
            ),
        );
        if ( !empty( $tags ) ) {
            foreach ( $tags as $key => $value ) {
                $allowed_tags[$key] = $value;
            }
        }
        return $allowed_tags;
    }

}
