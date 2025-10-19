<?php
/**
 * Peakerr API Client
 */

class PeakerrClient {
    private $apiUrl;
    private $apiKey;
    
    public function __construct() {
        $this->apiUrl = defined('PEAKERR_API_URL') ? PEAKERR_API_URL : getenv('PEAKERR_API_URL');
        $this->apiKey = defined('PEAKERR_API_KEY') ? PEAKERR_API_KEY : getenv('PEAKERR_API_KEY');
        
        if (empty($this->apiUrl) || empty($this->apiKey)) {
            throw new Exception('Peakerr API credentials not configured');
        }
    }
    
    /**
     * Get all services from API
     */
    public function getServices() {
        try {
            $url = $this->apiUrl . '?key=' . $this->apiKey . '&action=services';
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                throw new Exception('cURL Error: ' . curl_error($ch));
            }
            
            curl_close($ch);
            
            if ($httpCode !== 200) {
                throw new Exception('API returned HTTP ' . $httpCode);
            }
            
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response');
            }
            
            return $data ?? [];
            
        } catch (Exception $e) {
            error_log('PeakerrClient Error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Create order
     */
    public function createOrder($serviceId, $link, $quantity) {
        try {
            $url = $this->apiUrl;
            
            $postData = [
                'key' => $this->apiKey,
                'action' => 'add',
                'service' => $serviceId,
                'link' => $link,
                'quantity' => $quantity
            ];
            
            // إضافة تفاصيل للتصحيح
            error_log("PeakerrClient createOrder - Service: $serviceId, Link: $link, Quantity: $quantity");
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            
            if (curl_errno($ch)) {
                $error = curl_error($ch);
                error_log("PeakerrClient cURL Error: $error");
                curl_close($ch);
                throw new Exception('cURL Error: ' . $error);
            }
            
            curl_close($ch);
            
            // تسجيل الاستجابة للتصحيح
            error_log("PeakerrClient API Response (HTTP $httpCode): " . substr($response, 0, 500));
            
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("PeakerrClient JSON Error: " . json_last_error_msg() . " - Response: " . substr($response, 0, 200));
                throw new Exception('Invalid JSON response from API');
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log('PeakerrClient Order Error: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get order status
     */
    public function getOrderStatus($orderId) {
        try {
            $url = $this->apiUrl . '?key=' . $this->apiKey . '&action=status&order=' . $orderId;
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($ch);
            
            if (curl_errno($ch)) {
                throw new Exception('cURL Error: ' . curl_error($ch));
            }
            
            curl_close($ch);
            
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response');
            }
            
            return $data;
            
        } catch (Exception $e) {
            error_log('PeakerrClient Status Error: ' . $e->getMessage());
            throw $e;
        }
    }
}
