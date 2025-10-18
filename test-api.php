<?php
/**
 * API Test Script
 * Run this file directly to test the API without web server routing
 */

// Simulate API request
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/api/health';
$_SERVER['SCRIPT_NAME'] = '/index.php';

// Include the main API entry point
require_once __DIR__ . '/public/index.php';
