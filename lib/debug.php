<?php

add_action('admin_menu', function () {
    add_menu_page(
        'Debug Results',           // Page title
        'Debug Results',           // Menu title
        'manage_options',          // Capability
        'debug-results-page',      // Menu slug
        'render_debug_results_page', // Callback function
        'dashicons-welcome-view-site', // Icon
        100                        // Position
    );
}); 

function render_debug_results_page() {
    $sample_data = [
        "code" => "string", 
        "partner" => [
              "code" => "string" 
           ], 
        "recurrence" => [
                 "code" => 0 
              ], 
        "orderDate" => "2025-04-18T19:14:48.767411Z", 
        "subscriptionLines" => [
                    [
                       "product" => [
                          "code" => "string", 
                          "id" => 0 
                       ], 
                       "quantity" => 1 
                    ] 
                 ] 
    ]; 

    $rest = new Rest_Library(ASC_ODDO_API_DOMAIN, ASC_ODDO_API_KEY);

    $response = $rest->authenticate();
    // $response = $rest->get('subscriptions/quotemagic', [
    //     'limit' => 10,
    //     'offset' => 0,
    // ]);

    // $response = $rest->post('subscriptions/quotemagic', $sample_data);

    echo '<div class="wrap"><h1>Debug Results</h1>';
    
    // Your debugging output here
    echo '<pre style="background-color: #000; padding: 10px; border: 1px solid #ccc; height: 750px; overflow-y: auto; color: #4AF626;">';
    print_r($response); // Example
    echo '</pre>';
    
    echo '</div>';
}
