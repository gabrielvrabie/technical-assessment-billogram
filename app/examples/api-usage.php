<?php

/**
 * Example usage of the Finance Transaction API
 * 
 * This script demonstrates how to use the API endpoints for creating
 * finance transactions and retrieving aggregated data.
 */

// Configuration
$baseUrl = 'http://app.local'; // Update this to match your setup
$apiKey = 'your-api-key'; // If you have authentication

// Helper function to make HTTP requests
function makeRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();
    
    $defaultHeaders = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    if ($apiKey) {
        $defaultHeaders[] = "Authorization: Bearer {$apiKey}";
    }
    
    $headers = array_merge($defaultHeaders, $headers);
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        throw new Exception("cURL Error: {$error}");
    }
    
    return [
        'status' => $httpCode,
        'body' => json_decode($response, true),
        'raw' => $response
    ];
}

// Example 1: Create a positive finance transaction
echo "=== Creating a positive finance transaction ===\n";

$positiveTransaction = [
    'recordId' => 'txn-001',
    'time' => '2024-01-15T10:30:00Z',
    'sourceId' => 'bank-account-123',
    'destinationId' => 'merchant-456',
    'type' => 'positive',
    'value' => '150.75',
    'unit' => 'USD',
    'reference' => 'salary-payment'
];

try {
    $response = makeRequest(
        "{$baseUrl}/api/records",
        'POST',
        $positiveTransaction
    );
    
    echo "Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Example 2: Create a negative finance transaction
echo "=== Creating a negative finance transaction ===\n";

$negativeTransaction = [
    'recordId' => 'txn-002',
    'time' => '2024-01-15T14:45:00Z',
    'sourceId' => 'bank-account-123',
    'destinationId' => 'grocery-store-789',
    'type' => 'negative',
    'value' => '85.20',
    'unit' => 'USD',
    'reference' => 'grocery-shopping'
];

try {
    $response = makeRequest(
        "{$baseUrl}/api/records",
        'POST',
        $negativeTransaction
    );
    
    echo "Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Example 3: Create a high-value transaction (will trigger alert)
echo "=== Creating a high-value transaction (will trigger alert) ===\n";

$highValueTransaction = [
    'recordId' => 'txn-003',
    'time' => '2024-01-15T16:20:00Z',
    'sourceId' => 'investment-account-456',
    'destinationId' => 'brokerage-789',
    'type' => 'positive',
    'value' => '50000.00',
    'unit' => 'USD',
    'reference' => 'investment-return'
];

try {
    $response = makeRequest(
        "{$baseUrl}/api/records",
        'POST',
        $highValueTransaction
    );
    
    echo "Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Example 4: Get aggregated data
echo "=== Getting aggregated finance transactions ===\n";

try {
    $response = makeRequest("{$baseUrl}/api/records/aggregated");
    
    echo "Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Example 5: Get aggregated data with filters
echo "=== Getting aggregated data with time and type filters ===\n";

try {
    $filters = [
        'startTime' => '2024-01-15T00:00:00Z',
        'endTime' => '2024-01-15T23:59:59Z',
        'type' => 'positive'
    ];
    
    $queryString = http_build_query($filters);
    $response = makeRequest("{$baseUrl}/api/records/aggregated?{$queryString}");
    
    echo "Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Example 6: Validation error examples
echo "=== Testing validation errors ===\n";

// Invalid type
$invalidTypeTransaction = [
    'recordId' => 'txn-004',
    'time' => '2024-01-15T18:00:00Z',
    'sourceId' => 'bank-account-123',
    'destinationId' => 'merchant-456',
    'type' => 'invalid-type', // Invalid type
    'value' => '100.00',
    'unit' => 'USD',
    'reference' => 'test-transaction'
];

try {
    $response = makeRequest(
        "{$baseUrl}/api/records",
        'POST',
        $invalidTypeTransaction
    );
    
    echo "Invalid Type - Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Negative value
$negativeValueTransaction = [
    'recordId' => 'txn-005',
    'time' => '2024-01-15T19:00:00Z',
    'sourceId' => 'bank-account-123',
    'destinationId' => 'merchant-456',
    'type' => 'positive',
    'value' => '-50.00', // Invalid negative value
    'unit' => 'USD',
    'reference' => 'test-transaction'
];

try {
    $response = makeRequest(
        "{$baseUrl}/api/records",
        'POST',
        $negativeValueTransaction
    );
    
    echo "Negative Value - Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

// Missing required field
$missingFieldTransaction = [
    'recordId' => 'txn-006',
    'time' => '2024-01-15T20:00:00Z',
    'sourceId' => 'bank-account-123',
    'destinationId' => 'merchant-456',
    'type' => 'positive',
    'value' => '100.00',
    'unit' => 'USD'
    // Missing 'reference' field
];

try {
    $response = makeRequest(
        "{$baseUrl}/api/records",
        'POST',
        $missingFieldTransaction
    );
    
    echo "Missing Field - Status: {$response['status']}\n";
    echo "Response: " . json_encode($response['body'], JSON_PRETTY_PRINT) . "\n\n";
    
} catch (Exception $e) {
    echo "Error: {$e->getMessage()}\n\n";
}

echo "=== API Usage Examples Complete ===\n";

/**
 * Notes about the API:
 * 
 * 1. **Alerting**: The system will automatically emit alert messages when a transaction's 
 *    value exceeds the configurable threshold (ALERT_THRESHOLD). The alert is based solely 
 *    on the numeric value, regardless of the currency unit.
 * 
 * 2. **Idempotency**: Each recordId + sourceId combination can only be processed once. 
 *    Duplicate submissions will return HTTP 200 with a message indicating the record already exists.
 * 
 * 3. **Validation**: The API validates all input fields and returns detailed error messages 
 *    for any validation failures.
 * 
 * 4. **Aggregation**: The aggregation endpoint groups transactions by destinationId and reference,
 *    providing both individual records and summarized totals for each group.
 * 
 * 5. **Filtering**: You can filter aggregated data by time range and transaction type.
 */
