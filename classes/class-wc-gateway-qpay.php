<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Qpay Payment Gateway by Devomman
 *
 * Provides a Qpay Payment Gateway.
 *
 * @class 		woocommerce_qpay
 * @package		WooCommerce
 * @category	Payment Gateways
 * @author		QPAY Ecommerce
 *
 *
 * Table Of Contents
 *
 * __construct()
 * init_form_fields()
 * add_testmode_admin_settings_notice()
 * plugin_url()
 * add_currency()
 * add_currency_symbol()
 * is_valid_for_use()
 * admin_options()
 * payment_fields()
 * generate_qpay_form()
 * process_payment()
 * receipt_page()
 * check_itn_request_is_valid()
 * check_itn_response()
 * successful_request()
 * setup_constants()
 * log()
 * validate_signature()
 * validate_ip()
 * validate_response_data()
 * amounts_equal()
 */
class WC_Gateway_Qpay extends WC_Payment_Gateway {

	public $version = '1.2.9';

	public function __construct() {
        global $woocommerce;
        $this->id			= 'qpay';
        $this->method_title = __( 'Qpay', 'woocommerce-gateway-qpay' );
        // Added by Omman
        $this->method_description = __( 'Qatar Payment Gateway Plugin by devomman.', 'woocommerce-gateway-qpay' );
        $this->icon 		= $this->plugin_url() . '/assets/images/icon.png';
        $this->has_fields 	= true;

		// Setup available countries.
		$this->available_countries = array( 'QA' );

		// Setup available currency codes.
		$this->available_currencies = array( 'QAR' );

		// Load the form fields.
		$this->init_form_fields();

		// Load the settings.
		$this->init_settings();

		// Setup constants.
//		$this->setup_constants();

		// Setup default merchant data.
		$this->gateway_id = $this->settings['gateway_id'];
		$this->secret_key = $this->settings['secret_key'];
		$this->url = 'https://qpayi.com:9100/api/gateway/v1.0';
		$this->title = $this->settings['title'];
		

		// Setup the test data, if in test mode.
		if ( $this->settings['testmode'] == 'yes' ) {
			$this->url = 'https://demomerchant.qpayi.com:9100/api/gateway/v1.0';
		}

		$this->response_url	= add_query_arg( 'wc-api', 'WC_Gateway_Qpay', home_url( '/' ) );

		add_action( 'woocommerce_api_wc_gateway_qpay', array( $this, 'check_itn_response' ) );
		add_action( 'valid-qpay-standard-itn-request', array( $this, 'successful_request' ) );

		/* 1.6.6 */
		add_action( 'woocommerce_update_options_payment_gateways', array( $this, 'process_admin_options' ) );

		/* 2.0.0 */
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

		add_action( 'woocommerce_receipt_qpay', array( $this, 'receipt_page' ) );

		// Check if the base currency supports this gateway.
		if ( ! $this->is_valid_for_use() )
			$this->enabled = false;
    }

	/**
     * Initialise Gateway Settings Form Fields
     *
     * @since 1.0.0
     */
    function init_form_fields () {

    	$this->form_fields = array(
    						'enabled' => array(
											'title' => __( 'Enable/Disable', 'woocommerce-gateway-qpay' ),
											'label' => __( 'Enable Qpay', 'woocommerce-gateway-qpay' ),
											'type' => 'checkbox',
											'description' => __( 'This controls whether or not this gateway is enabled within WooCommerce.', 'woocommerce-gateway-qpay' ),
											'default' => 'yes'
										),
    						'title' => array(
    										'title' => __( 'Title', 'woocommerce-gateway-qpay' ),
    										'type' => 'text',
    										'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-gateway-qpay' ),
    										'default' => __( 'Qpay', 'woocommerce-gateway-qpay' ),
    										'desc_tip'    => true,
    									),
							'description' => array(
											'title' => __( 'Description', 'woocommerce-gateway-qpay' ),
											'type' => 'textarea',
											'description' => __( 'This controls the description which the user sees during checkout.', 'woocommerce-gateway-qpay' ),
											'default'     => '',
											'desc_tip'    => true,
										),
							'testmode' => array(
											'title' => __( 'Qpay Sandbox', 'woocommerce-gateway-qpay' ),
											'type' => 'checkbox',
											'description' => __( 'Place the payment gateway in development mode.', 'woocommerce-gateway-qpay' ),
											'default' => 'yes'
										),
							'gateway_id' => array(
											'title' => __( 'Gateway ID', 'woocommerce-gateway-qpay' ),
											'type' => 'text',
											'description' => __( 'This is the Gateway ID, received from Qpay.', 'woocommerce-gateway-qpay' ),
											'default' => ''
										),
							'secret_key' => array(
											'title' => __( 'Secret Key', 'woocommerce-gateway-qpay' ),
											'type' => 'password',
											'description' => __( 'Secret key from Qpay. The payment form posts this key to Qpay, so use HTTPS and limit access to wp-admin.', 'woocommerce-gateway-qpay' ),
											'default' => '',
											'custom_attributes' => array(
												'autocomplete' => 'off',
											),
										)

							);

    } // End init_form_fields()


    /**
	 * Get the plugin URL
	 *
	 * @since 1.0.0
	 */
	function plugin_url() {
		if( isset( $this->plugin_url ) )
			return $this->plugin_url;

		if ( is_ssl() ) {
			return $this->plugin_url = str_replace( 'http://', 'https://', WP_PLUGIN_URL ) . "/" . plugin_basename( dirname( dirname( __FILE__ ) ) );
		} else {
			return $this->plugin_url = WP_PLUGIN_URL . "/" . plugin_basename( dirname( dirname( __FILE__ ) ) );
		}
	} // End plugin_url()

    /**
     * is_valid_for_use()
     *
     * Check if this gateway is enabled and available in the base currency being traded with.
     *
     * @since 1.0.0
     */
	function is_valid_for_use() {
		global $woocommerce;

		$is_available = false;

        $user_currency = get_option( 'woocommerce_currency' );

        $is_available_currency = in_array( $user_currency, $this->available_currencies );

		if ( $this->enabled == 'yes' && $this->settings['gateway_id'] != '' && $this->settings['secret_key'] != '' )
			$is_available = true;

        return $is_available;

	} // End is_valid_for_use()

	/**
	 * Admin Panel Options
	 * - Options for bits like 'title' and availability on a country-by-country basis
	 *
	 * @since 1.0.0
	 */
	public function admin_options() {
		// Make sure to empty the log file if not in test mode.
		if ( 'yes' !== $this->get_option( 'testmode' ) ) {
			$this->log( '' );
			$this->log( '', true );
		}

		?>
		<h3><?php esc_html_e( 'Qpay', 'woocommerce-gateway-qpay' ); ?></h3>
		<p><?php
			echo wp_kses(
				sprintf(
					__( 'Qpay works by sending the user to %sQpay%s to enter their payment information.', 'woocommerce-gateway-qpay' ),
					'<a href="https://qpayi.com/">',
					'</a>'
				),
				array(
					'a' => array(
						'href' => array(),
					),
				)
			);
		?></p>
		<table class="form-table">
			<?php $this->generate_settings_html(); ?>
		</table>
		<?php
	} // End admin_options()

    /**
	 * There are no payment fields for Qpay, but we want to show the description if set.
	 *
	 * @since 1.0.0
	 */
	function payment_fields() {
		$description = $this->get_option( 'description' );
		if ( ! is_string( $description ) || '' === $description ) {
			return;
		}

		echo wp_kses_post( wpautop( wptexturize( $description ) ) );
	} // End payment_fields()

	/**
	 * Generate the Qpay button link.
	 *
	 * @since 1.0.0
	 */
	public function generate_qpay_form( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return '<p>' . esc_html__( 'Unable to prepare the Qpay payment form for this order.', 'woocommerce-gateway-qpay' ) . '</p>';
		}

		$customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$zone_no       = $order->get_meta( '_billing_zone_no' );
		if ( ! is_scalar( $zone_no ) || '' === (string) $zone_no ) {
			$zone_no = $order->get_meta( 'billing_zone_no' );
		}
		$building_no = $order->get_meta( '_billing_building_no' );
		if ( ! is_scalar( $building_no ) || '' === (string) $building_no ) {
			$building_no = $order->get_meta( 'billing_building_no' );
		}

		$address = ( is_scalar( $zone_no ) && '' !== (string) $zone_no ) ? (string) $zone_no : $order->get_billing_address_1();
		$city    = ( is_scalar( $building_no ) && '' !== (string) $building_no ) ? (string) $building_no : $order->get_billing_city();
		$amount  = function_exists( 'wc_format_decimal' ) ? wc_format_decimal( $order->get_total(), 2 ) : $order->get_total();

		// secretKey is part of the Qpay hosted-form request. Every value is escaped before it is printed.
		$this->data_to_send = array(
			'gatewayId'   => $this->get_option( 'gateway_id' ),
			'secretKey'   => $this->get_option( 'secret_key' ),
			'referenceId' => $order->get_order_key(),
			'returnUrl'   => add_query_arg( 'orderId', $order->get_id(), $this->response_url ),
			'action'      => 'capture',
			'name'        => $customer_name,
			'phone'       => $order->get_billing_phone(),
			'email'       => $order->get_billing_email(),
			'address'     => $address,
			'city'        => $city,
			'country'     => $order->get_billing_country(),
			'mode'        => 'LIVE',
			'currency'    => $order->get_currency(),
			'amount'      => $amount,
			'custom_str1' => $order->get_order_key(),
			'custom_str3' => $order->get_id(),
			'description' => sprintf(
				__( 'New order from %s', 'woocommerce-gateway-qpay' ),
				get_bloginfo( 'name' )
			),
		);

		$fields = '';
		foreach ( $this->data_to_send as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = '';
			}
			$value   = str_replace( array( "\r", "\n" ), ' ', (string) $value );
			$fields .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
		}

		$loader_url = plugins_url( 'assets/images/ajax-loader.gif', dirname( __DIR__ ) . '/gateway-qpay.php' );
		$overlay    = '<img src="' . esc_url( $loader_url ) . '" alt="' . esc_attr__( 'Redirecting...', 'woocommerce-gateway-qpay' ) . '" />' . esc_html__( 'Thank you for your order. We are now redirecting you to Qpay to make payment.', 'woocommerce-gateway-qpay' );
		$overlay_js = wp_json_encode( $overlay );
		if ( ! is_string( $overlay_js ) ) {
			$overlay_js = '""';
		}

		$html  = '<form action="' . esc_url( $this->url ) . '" method="post" id="qpay_payment_form">';
		$html .= $fields;
		$html .= '<input type="submit" class="button-alt" id="submit_qpay_payment_form" value="' . esc_attr__( 'Pay via Card', 'woocommerce-gateway-qpay' ) . '" /> <br />';
		$html .= '<a class="button cancel" id="cancel_qpay_payment_form" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . esc_html__( 'Cancel order & restore cart', 'woocommerce-gateway-qpay' ) . '</a>';
		$html .= '<script type="text/javascript">';
		$html .= 'jQuery(function(){jQuery("body").block({message:' . $overlay_js . ',overlayCSS:{background:"#fff",opacity:0.6},css:{padding:20,textAlign:"center",color:"#555",border:"3px solid #aaa",backgroundColor:"#fff",cursor:"wait"}});jQuery("#submit_qpay_payment_form").trigger("click");});';
		$html .= '</script></form>';

		return $html;
	} // End generate_qpay_form()

	/**
	 * Process the payment and return the result.
	 *
	 * @since 1.0.0
	 */
	function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( __( 'Unable to start the Qpay payment. Please try again.', 'woocommerce-gateway-qpay' ), 'error' );
			}
			return array(
				'result' => 'failure',
			);
		}

		return array(
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		);
	}

	/**
	 * Reciept page.
	 *
	 * Display text and a button to direct the user to Qpay.
	 *
	 * @since 1.0.0
	 */
	function receipt_page( $order ) {
		echo '<p id="thank-qpay-p">' . esc_html__( 'Thank you for your order, please click the button below to Pay via Card.', 'woocommerce-gateway-qpay' ) . '</p>';

		// generate_qpay_form() escapes its own markup.
		echo $this->generate_qpay_form( $order );
	} // End receipt_page()

	/**
	 * Check Qpay ITN validity.
	 *
	 * @param array $data
	 * @since 1.0.0
	 */
	function check_itn_request_is_valid( $data ) {
		global $woocommerce;

		$pfError = false;
		$pfDone = false;

		$sessionid = $data['custom_str1'];
        $transaction_id = $data['pf_payment_id'];
        $vendor_name = get_option( 'blogname' );
        $vendor_url = home_url( '/' );

		$order_id = (int) $data['custom_str3'];
		$order_key = esc_attr( $sessionid );
		$order = new WC_Order( $order_id );

		$data_string = '';
		$data_array = array();

		// Dump the submitted variables and calculate security signature
	    foreach( $data as $key => $val ) {
	    	if( $key != 'signature' ) {
	    		$data_string .= $key .'='. urlencode( $val ) .'&';
	    		$data_array[$key] = $val;
	    	}
	    }

	    // Remove the last '&' from the parameter string
	    $data_string = substr( $data_string, 0, -1 );
	    $signature = md5( $data_string );

		$this->log( "\n" . '----------' . "\n" . 'Qpay ITN call received' );

		// Notify Qpay that information has been received
        if( ! $pfError && ! $pfDone ) {
            header( 'HTTP/1.0 200 OK' );
            flush();
        }

        // Get data sent by Qpay
        if ( ! $pfError && ! $pfDone ) {
        	$this->log( 'Get posted data' );

            $this->log( 'Qpay Data: '. print_r( $data, true ) );

            if ( $data === false ) {
                $pfError = true;
                $pfErrMsg = PF_ERR_BAD_ACCESS;
            }
        }
        // Get internal order and verify it hasn't already been processed
        if( ! $pfError && ! $pfDone ) {

            $this->log( "Purchase:\n". print_r( $order, true )  );

            // Check if order has already been processed
            if( $order->status == 'completed' ) {
                $this->log( 'Order has already been processed' );
                $pfDone = true;
            }
        }

        // Verify data received
        if( ! $pfError ) {
            $this->log( 'Verify data received' );

            $pfValid = true;

            if( ! $pfValid ) {
                $pfError = true;
                $pfErrMsg = PF_ERR_BAD_ACCESS;
            }
        }

        // Check data against internal order
        if( ! $pfError && ! $pfDone ) {
            $this->log( 'Check data against internal order' );

            // Check order amount
            if( ! $this->amounts_equal( $data['amount_gross'], $order->order_total ) ) {
                $pfError = true;
                $pfErrMsg = PF_ERR_AMOUNT_MISMATCH;
            }
            // Check session ID
            elseif( strcasecmp( $data['custom_str1'], $order->order_key ) != 0 )
            {
                $pfError = true;
                $pfErrMsg = PF_ERR_SESSIONID_MISMATCH;
            }
        }

        // Check status and update order
        if( ! $pfError && ! $pfDone ) {
            $this->log( 'Check status and update order' );

		if ( $order->order_key !== $order_key ) { exit; }

    		switch( $data['payment_status'] ) {
                case 'COMPLETE':
                    $this->log( '- Complete' );

                   // Payment completed
					$order->add_order_note( __( 'Qpay ITN payment completed', 'woocommerce-gateway-qpay' ) );
					$order->payment_complete();
                    break;

    			case 'FAILED':
                    $this->log( '- Failed' );

                    $order->update_status( 'failed', sprintf(__('Payment %s via Qpay ITN.', 'woocommerce-gateway-qpay' ), strtolower( sanitize_text_field( $data['payment_status'] ) ) ) );

        			break;

    			case 'PENDING':
                    $this->log( '- Pending' );

                    // Need to wait for "Completed" before processing
        			$order->update_status( 'pending', sprintf(__('Payment %s via Qpay ITN.', 'woocommerce-gateway-qpay' ), strtolower( sanitize_text_field( $data['payment_status'] ) ) ) );
        			break;

    			default:
                    // If unknown status, do nothing (safest course of action)
    			break;
            }
        }

        // If an error occurred
        if( $pfError ) {
            $this->log( 'Error occurred: '. $pfErrMsg );
        }

        // Close log
        $this->log( '', true );

    	return $pfError;
    } // End check_itn_request_is_valid()

	/**
	 * Check Qpay ITN response.
	 *
	 * @since 1.0.0
	 */
	function check_itn_response() {
		$merged = array();

		// Qpay returns the customer here. An external gateway redirect has no WordPress nonce.
		if ( ! empty( $_GET ) && is_array( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$merged = $_GET;
		}

		// Keep $_POST intact. A posted notification has to be read as well as the query string.
		if ( ! empty( $_POST ) && is_array( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$merged = array_merge( $merged, $_POST );
		}

		$posted = array();

		foreach ( $merged as $key => $value ) {
			if ( ! is_string( $key ) || ! is_scalar( $value ) ) {
				continue;
			}

			$clean_value = wp_unslash( (string) $value );
			if ( function_exists( 'wc_clean' ) ) {
				$clean_value = wc_clean( $clean_value );
			} else {
				$clean_value = sanitize_text_field( $clean_value );
			}

			$posted[ wp_unslash( $key ) ] = $clean_value;
		}

		do_action( 'valid-qpay-standard-itn-request', $posted );
	} // End check_itn_response()

	/**
	 * Successful Payment!
	 *
	 * @since 1.0.0
	 */
	function successful_request( $posted ) {
		if ( ! is_array( $posted ) || ! isset( $posted['referenceId'], $posted['orderId'] ) || '' === (string) $posted['referenceId'] ) {
			return false;
		}

		$order_id  = absint( $posted['orderId'] );
		$reference = (string) $posted['referenceId'];
		$order     = wc_get_order( $order_id );

		if ( ! $order ) {
			return false;
		}

		$order_key = (string) $order->get_order_key();
		if ( '' === $order_key || ! hash_equals( $order_key, $reference ) ) {
			$order->add_order_note( __( 'Qpay return rejected because the order reference did not match.', 'woocommerce-gateway-qpay' ) );
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( __( 'Qpay could not verify this payment return.', 'woocommerce-gateway-qpay' ), 'error' );
			}
			$this->qpay_redirect( function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' ) );
		}

		if ( $order->get_payment_method() !== $this->id ) {
			$order->add_order_note( __( 'Qpay return ignored because this order does not use Qpay.', 'woocommerce-gateway-qpay' ) );
			$this->qpay_redirect( $this->get_return_url( $order ) );
		}

		// Do not take a paid, cancelled, or refunded order backwards from this browser return.
		if ( $order->has_status( array( 'processing', 'completed', 'cancelled', 'refunded', 'trash' ) ) ) {
			$this->qpay_redirect( $this->get_return_url( $order ) );
		}

		$status = '';
		if ( isset( $posted['status'] ) && is_scalar( $posted['status'] ) ) {
			$status = strtolower( (string) $posted['status'] );
		}
		$status = preg_replace( '/[^a-z0-9_-]/', '', $status );
		if ( ! is_string( $status ) ) {
			$status = '';
		}

		$amount_differs = false;
		if ( isset( $posted['amount'] ) && is_scalar( $posted['amount'] ) ) {
			$raw_amount = str_replace( ',', '', (string) $posted['amount'] );
			if ( is_numeric( $raw_amount ) ) {
				$amount_differs = abs( (float) $raw_amount - (float) $order->get_total() ) > 0.01;
			}
		}

		if ( 'success' === $status && $amount_differs ) {
			$order->update_status( 'on-hold', __( 'Qpay reported an amount that does not match this order. Payment was not completed.', 'woocommerce-gateway-qpay' ) );
			$this->qpay_redirect( $this->get_return_url( $order ) );
		}

		switch ( $status ) {
			case 'success':
				$order->add_order_note( __( 'Qpay ITN payment completed', 'woocommerce-gateway-qpay' ) );
				$transaction_id = $this->qpay_transaction_id( $posted );
				if ( '' === $transaction_id ) {
					$order->payment_complete();
				} else {
					$order->payment_complete( $transaction_id );
				}
				break;
			case 'denied':
			case 'expired':
			case 'failure':
			case 'voided':
				$order->update_status(
					'failed',
					sprintf(
						/* translators: %s: payment status returned by Qpay. */
						__( 'Payment %s via Qpay ITN.', 'woocommerce-gateway-qpay' ),
						$status
					)
				);
				break;
			default:
				if ( '' === $status ) {
					$order->add_order_note( __( 'Qpay returned without a payment status. The order was left unchanged.', 'woocommerce-gateway-qpay' ) );
				} else {
					$order->update_status(
						'on-hold',
						sprintf(
							/* translators: %s: payment status returned by Qpay. */
							__( 'Payment %s via Qpay ITN.', 'woocommerce-gateway-qpay' ),
							$status
						)
					);
				}
				break;
		}

		$this->qpay_redirect( $this->get_return_url( $order ) );
	}

	/**
	 * Send the customer somewhere on this site and stop the return request.
	 *
	 * @param string $url Destination.
	 * @return void
	 */
	public function qpay_redirect( $url ) {
		wp_safe_redirect( $url );
		echo '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Continue', 'woocommerce-gateway-qpay' ) . '</a></p>';
		exit;
	}

	/**
	 * Read a gateway transaction id from the return, when Qpay sent one.
	 *
	 * @param array $posted Sanitized return fields.
	 * @return string
	 */
	public function qpay_transaction_id( $posted ) {
		$keys = array( 'transactionId', 'transaction_id', 'paymentId', 'payment_id', 'pf_payment_id' );

		foreach ( $keys as $key ) {
			if ( empty( $posted[ $key ] ) || ! is_scalar( $posted[ $key ] ) ) {
				continue;
			}

			$transaction_id = sanitize_text_field( (string) $posted[ $key ] );
			if ( '' !== $transaction_id && strlen( $transaction_id ) <= 100 ) {
				return $transaction_id;
			}
		}

		return '';
	}

	/**
	 * Setup constants.
	 *
	 * Setup common values and messages used by the Qpay gateway.
	 *
	 * @since 1.0.0
	 */
	function setup_constants () {
		global $woocommerce;
		//// Create user agent string
		// User agent constituents (for cURL)
//		define( 'PF_SOFTWARE_NAME', 'WooCommerce' );
//		define( 'PF_SOFTWARE_VER', $woocommerce->version );
//		define( 'PF_MODULE_NAME', 'WooCommerce-Qpay-Free' );
//		define( 'PF_MODULE_VER', $this->version );

		// Features
		// - PHP
		$pfFeatures = 'PHP '. phpversion() .';';

		// - cURL
		if( in_array( 'curl', get_loaded_extensions() ) )
		{
		    define( 'PF_CURL', '' );
		    $pfVersion = curl_version();
		    $pfFeatures .= ' curl '. $pfVersion['version'] .';';
		}
		else
		    $pfFeatures .= ' nocurl;';

		// Create user agrent
//		define( 'PF_USER_AGENT', PF_SOFTWARE_NAME .'/'. PF_SOFTWARE_VER .' ('. trim( $pfFeatures ) .') '. PF_MODULE_NAME .'/'. PF_MODULE_VER );

		// General Defines
		define( 'PF_TIMEOUT', 15 );
		define( 'PF_EPSILON', 0.01 );

		// Messages
		    // Error
		define( 'PF_ERR_AMOUNT_MISMATCH', __( 'Amount mismatch', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_BAD_ACCESS', __( 'Bad access of page', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_BAD_SOURCE_IP', __( 'Bad source IP address', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_CONNECT_FAILED', __( 'Failed to connect to Qpay', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_INVALID_SIGNATURE', __( 'Security signature mismatch', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_MERCHANT_ID_MISMATCH', __( 'Merchant ID mismatch', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_NO_SESSION', __( 'No saved session found for ITN transaction', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_ORDER_ID_MISSING_URL', __( 'Order ID not present in URL', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_ORDER_ID_MISMATCH', __( 'Order ID mismatch', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_ORDER_INVALID', __( 'This order ID is invalid', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_ORDER_NUMBER_MISMATCH', __( 'Order Number mismatch', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_ORDER_PROCESSED', __( 'This order has already been processed', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_PDT_FAIL', __( 'PDT query failed', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_PDT_TOKEN_MISSING', __( 'PDT token not present in URL', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_SESSIONID_MISMATCH', __( 'Session ID mismatch', 'woocommerce-gateway-qpay' ) );
		define( 'PF_ERR_UNKNOWN', __( 'Unkown error occurred', 'woocommerce-gateway-qpay' ) );

		    // General
		define( 'PF_MSG_OK', __( 'Payment was successful', 'woocommerce-gateway-qpay' ) );
		define( 'PF_MSG_FAILED', __( 'Payment has failed', 'woocommerce-gateway-qpay' ) );
		define( 'PF_MSG_PENDING',
		    __( 'The payment is pending. Please note, you will receive another Instant', 'woocommerce-gateway-qpay' ).
		    __( ' Transaction Notification when the payment status changes to', 'woocommerce-gateway-qpay' ).
		    __( ' "Completed", or "Failed"', 'woocommerce-gateway-qpay' ) );
	} // End setup_constants()

	/**
	 * log()
	 *
	 * Log system processes.
	 *
	 * @since 1.0.0
	 */

	function log ( $message, $close = false ) {
	//	if ( ( $this->settings['testmode'] != 'yes' && ! is_admin() ) ) { return; }
        error_log( $message );
		static $fh = 0;
		if( $close ) {
            @fclose( $fh );
        } else {
            // If file doesn't exist, create it
            if( !$fh ) {
                $pathinfo = pathinfo( __FILE__ );
                $dir = str_replace( '/classes', '/logs', $pathinfo['dirname'] );
                $fh = @fopen( $dir .'/qpay.log', 'w' );
            }

            // If file was successfully created
            if( $fh ) {
                $line = $message ."\n";

                fwrite( $fh, $line );
            }
        }
	} // End log()

	/**
	/**
	 * amounts_equal()
	 *
	 * Checks to see whether the given amounts are equal using a proper floating
	 * point comparison with an Epsilon which ensures that insignificant decimal
	 * places are ignored in the comparison.
	 *
	 * eg. 100.00 is equal to 100.0001
	 *
	 * @author Jonathan Smit
	 * @param $amount1 Float 1st amount for comparison
	 * @param $amount2 Float 2nd amount for comparison
	 * @since 1.0.0
	 */
	function amounts_equal ( $amount1, $amount2 ) {
		if( abs( floatval( $amount1 ) - floatval( $amount2 ) ) > PF_EPSILON ) {
			return( false );
		} else {
			return( true );
		}
	} // End amounts_equal()

} // End Class
