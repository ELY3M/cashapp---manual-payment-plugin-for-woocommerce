<?php
/*
Plugin Name: 0wn cashapp - manual payment
Description: 0wn Cashapp - manual payment
Author: ELY M.
Author URI: https://bmx3r.com


The cashapp plugin from the African boss is really BUGGY and BLOATED!!!!!!!  
This is why I made this fucking SIMPLE cashapp plugin.     

Not everyone can use QR or have cashapp app installed.    

*/


if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}


/**
 * Cashapp Manual Payment.
 *
 */
add_action('plugins_loaded', 'init_cashapp_class');
function init_cashapp_class(){
    class WC_Cashapp extends WC_Payment_Gateway {

        public $domain;

        /**
         * Constructor for the gateway.
         */
        public function __construct() {

            $this->domain = 'cashapp_payment';

            $this->id                 = 'cashapp_manual';
            $this->icon               = apply_filters('woocommerce_custom_gateway_icon', plugins_url( 'cashapp.svg', __FILE__ ));
            $this->has_fields         = false;
            $this->method_title       = __('CashApp - manual payment', $this->domain);
            $this->method_description = __('Allows Cashapp payments - manual payments.', $this->domain);

            // Load the settings.
            $this->init_form_fields();
            $this->init_settings();

            // Define user set variables
            $this->title        = $this->get_option( 'title' );
            $this->description  = $this->get_option( 'description' );
            $this->instructions = $this->get_option( 'instructions', $this->description);
            $this->order_status = $this->get_option( 'order_status', 'on-hold' ); //was completed

            // Actions
            add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
            add_action( 'woocommerce_thankyou_custom', array($this, 'thankyou_page'));

            // Customer Emails
            add_action('woocommerce_email_before_order_table', array($this, 'email_instructions'), 10, 3);
        }

        /**
         * Initialise Gateway Settings Form Fields.
         */
        public function init_form_fields() {

            $this->form_fields = array(
                'enabled' => array(
                    'title'   => __( 'Enable/Disable', $this->domain ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Enable Cashapp (Manual Payment)', $this->domain ),
                    'default' => 'yes'
                ),
                'title' => array(
                    'title'       => __( 'Title', $this->domain ),
                    'type'        => 'text',
                    'description' => __( 'This controls the title which the user sees during checkout.', $this->domain ),
                    'default'     => __( 'Cashapp - manual Payment', $this->domain ),
                    'desc_tip'    => true,
                ),
                'order_status' => array(
                    'title'       => __( 'Order Status', $this->domain ),
                    'type'        => 'select',
                    'class'       => 'wc-enhanced-select',
                    'description' => __( 'Choose whether status you wish after checkout.', $this->domain ),
                    'default'     => 'wc-onhold', //was wc-completed
                    'desc_tip'    => true,
                    'options'     => wc_get_order_statuses()
                ),
                'description' => array(
                    'title'       => __( 'Description', $this->domain ),
                    'type'        => 'textarea',
                    'description' => __( 'Payment method description that the customer will see on your checkout.', $this->domain ),
                    'default'     => __('Payment Instructions:  Please pay to $-your-id on your cashapp app or on cash.app  Thank you - text to your-number, if you have any issues or questions.', $this->domain),
                    'desc_tip'    => true,
                ),
                'instructions' => array(
                    'title'       => __( 'Instructions', $this->domain ),
                    'type'        => 'textarea',
                    'description' => __( 'Instructions that will be added to the thank you page and emails.', $this->domain ),
                    'default'     => 'Payment Instructions:  Please pay to $-your-id on your cashapp app or on cash.app  Thank you - text to your-number, if you have any issues or questions.',
                    'desc_tip'    => true,
                ),
            );
        }

        /**
         * Output for the order received page.
         */
        public function thankyou_page() {
            if ($this->instructions)
                echo wpautop(wptexturize($this->instructions));
        }


        /**
         * Add content to the WC emails.
         *
         * @access public
         * @param WC_Order $order
         * @param bool $sent_to_admin
         * @param bool $plain_text
         */
        public function email_instructions($order, $sent_to_admin, $plain_text = false) {

            echo wpautop(wptexturize($this->instructions)) . PHP_EOL;
            
        /*    
            if ($this->instructions && !$sent_to_admin && 'cashapp_manual' === $order->payment_method && $order->has_status('on-hold')) {
                echo wpautop(wptexturize($this->instructions)) . PHP_EOL;
            }
        */
        
        }
		
		

/* not used
        public function payment_fields(){

            if ( $description = $this->get_description() ) {
                echo wpautop( wptexturize( $description ) );
            }

            ?>
            <div id="custom_input">
                <p class="form-row form-row-wide">
                    <label for="mobile" class=""><?php _e('Mobile Number', $this->domain); ?></label>
                    <input type="text" class="" name="mobile" id="mobile" placeholder="" value="">
                </p>
                <p class="form-row form-row-wide">
                    <label for="transaction" class=""><?php _e('Transaction ID', $this->domain); ?></label>
                    <input type="text" class="" name="transaction" id="transaction" placeholder="" value="">
                </p>
            </div>
			
            <?php
        }
*/

        /**
         * Process the payment and return the result.
         *
         * @param int $order_id
         * @return array
         */
        public function process_payment($order_id) {

            $order = wc_get_order($order_id);

            $status = 'wc-' === substr($this->order_status, 0, 3) ? substr($this->order_status, 3) : $this->order_status;

            // Set order status
            $order->update_status($status, __('Checkout with Cashapp - manual payment. ', $this->domain));

            // Reduce stock levels
            $order->reduce_order_stock();

            // Remove cart
            WC()->cart->empty_cart();

            // Return thankyou redirect
            return array(
                'result'    => 'success',
                'redirect'  => $this->get_return_url($order)
            );
        }
    }
}

add_filter('woocommerce_payment_gateways', 'add_cashapp_class');
function add_cashapp_class($methods) {
    $methods[] = 'WC_Cashapp'; 
    return $methods;
}

add_action('woocommerce_checkout_process', 'process_cashapp_payment');
function process_cashapp_payment(){

    if($_POST['payment_method'] != 'cashapp_manual')
        return;

/*
    if( !isset($_POST['mobile']) || empty($_POST['mobile']) )
        wc_add_notice( __( 'Please add your mobile number', $this->domain ), 'error' );

    if( !isset($_POST['transaction']) || empty($_POST['transaction']) )
        wc_add_notice( __( 'Please add your transaction ID', $this->domain ), 'error' );
*/

}

/**
 * Update the order meta with field value
 */
add_action('woocommerce_checkout_update_order_meta', 'cashapp_payment_update_order_meta');
function cashapp_payment_update_order_meta($order_id) {

    if($_POST['payment_method'] != 'cashapp_manual')
        return;

    // echo "<pre>";
    // print_r($_POST);
    // echo "</pre>";
    // exit();

    //update_post_meta( $order_id, 'mobile', $_POST['mobile'] );
    //update_post_meta( $order_id, 'transaction', $_POST['transaction'] );
}

/**
 * Display field value on the order edit page
 */
add_action( 'woocommerce_admin_order_data_after_billing_address', 'custom_checkout_field_display_admin_order_meta', 10, 1 );
function custom_checkout_field_display_admin_order_meta($order){
    $method = get_post_meta( $order->id, '_payment_method', true );
    if($method != 'cashapp_manual')
        return;

    //$mobile = get_post_meta( $order->id, 'mobile', true );
    //$transaction = get_post_meta( $order->id, 'transaction', true );

    //echo '<p><strong>'.__( 'Mobile Number' ).':</strong> ' . $mobile . '</p>';
    //echo '<p><strong>'.__( 'Transaction ID').':</strong> ' . $transaction . '</p>';
}



?>


