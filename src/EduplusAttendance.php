<?php

namespace Eduplus;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ConnectException;

/**
 * Eduplus Attendance SDK
 *
 * A PHP SDK for interacting with the Eduplus Attendance API.
 * Fetches attendance records, raw punches, and machine info.
 *
 * @package Eduplus\Attendance
 * @author Light Technologies
 * @version 1.0.0
 */
class EduplusAttendance
{
    /**
     * @var string
     */
    private static $apiKey;

    /**
     * @var string
     */
    private static $baseUrl = 'https://attendance.eduplus-bd.com';

    /**
     * @var Client
     */
    private $httpClient;

    public function __construct()
    {
        $this->httpClient = new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,
        ]);
    }

    /**
     * Set the API key for authentication.
     *
     * @param  string  $apiKey
     * @return EduplusAttendance
     */
    public static function setApiKey($apiKey)
    {
        self::$apiKey = $apiKey;
        return new self();
    }

    /**
     * Override the base URL (for staging/local environments).
     *
     * @param  string  $url
     * @return void
     */
    public static function setBaseUrl($url)
    {
        self::$baseUrl = rtrim($url, '/');
    }

    // =========================================================================
    // Attendance
    // =========================================================================

    /**
     * Get attendance records.
     *
     * @param  array  $filters  Optional: start, end, person_identifier, machine, tags
     * @return array  Array of attendance records, empty array on error
     */
    public function attendance($filters = [])
    {
        return $this->fetchData('/api/v1/attendance', $filters);
    }

    /**
     * Get attendance for a specific date with optional status rules.
     *
     * @param  string  $date     Date in Y-m-d format
     * @param  array   $filters  Optional: person_identifier, machine, tags, late_time, absent_time, rules
     * @return array
     *
     * Status override params:
     *   late_time    — "09:30" — checkin after this = late
     *   absent_time  — "10:00" — checkin after this = absent
     *   rules        — per-person overrides: ["REG001" => ["late_time" => "09:00", "absent_time" => "09:30"]]
     */
    public function attendanceForDate($date, $filters = [])
    {
        return $this->fetchData("/api/v1/attendance/{$date}", $filters);
    }

    /**
     * Get attendance for a specific person.
     *
     * @param  string  $personIdentifier
     * @param  array   $filters  Optional: start, end, machine, tags
     * @return array
     */
    public function personAttendance($personIdentifier, $filters = [])
    {
        return $this->fetchData("/api/v1/persons/{$personIdentifier}/attendance", $filters);
    }

    // =========================================================================
    // Punches
    // =========================================================================

    /**
     * Get raw punch records.
     *
     * @param  array  $filters  Optional: start, end, person_identifier, machine, tags
     * @return array
     */
    public function punches($filters = [])
    {
        return $this->fetchData('/api/v1/punches', $filters);
    }

    /**
     * Get punches for a specific person.
     *
     * @param  string  $personIdentifier
     * @param  array   $filters  Optional: start, end, machine, tags
     * @return array
     */
    public function personPunches($personIdentifier, $filters = [])
    {
        return $this->fetchData("/api/v1/persons/{$personIdentifier}/punches", $filters);
    }

    // =========================================================================
    // Machines
    // =========================================================================

    /**
     * Get all machines for the authenticated client.
     *
     * @return array
     */
    public function machines()
    {
        return $this->fetchData('/api/v1/machines');
    }

    // =========================================================================
    // Internal
    // =========================================================================

    /**
     * Fetch data from the API and return the data array.
     *
     * @param  string  $endpoint
     * @param  array   $params
     * @return array  Returns data array on success, empty array on error
     */
    private function fetchData($endpoint, $params = [])
    {
        // POST + JSON body when there are filters (avoids URL/query-string length limits for
        // large payloads like per-person `rules`); plain GET when there's nothing to send.
        $method = !empty($params) ? 'POST' : 'GET';
        $response = $this->request($method, $endpoint, $params);

        if (is_string($response)) {
            return [];
        }

        if (isset($response['status']) && $response['status'] === 'success') {
            return $response['data'] ?? [];
        }

        return [];
    }

    /**
     * Make an HTTP request to the API.
     *
     * @param  string  $method
     * @param  string  $endpoint
     * @param  array   $params
     * @return array|string  Decoded JSON on success, error string on failure
     */
    private function request($method, $endpoint, $params = [])
    {
        if (!self::$apiKey) {
            return 'API key is required. Use setApiKey() first.';
        }

        try {
            $options = [
                'headers' => [
                    'api-key' => self::$apiKey,
                    'Accept' => 'application/json',
                ],
            ];

            if (!empty($params)) {
                // Sent as a JSON body (not a query string) so large payloads — e.g. per-person
                // `rules` overrides for hundreds of people — don't hit URL/header length limits
                // (Apache LimitRequestLine, nginx large_client_header_buffers, PHP max_input_vars).
                $options['json'] = $params;
            }

            $response = $this->httpClient->request($method, self::$baseUrl . $endpoint, $options);

            $statusCode = $response->getStatusCode();
            if ($statusCode >= 400) {
                return 'HTTP Error: ' . $statusCode;
            }

            $body = $response->getBody()->getContents();
            $decoded = json_decode($body, true);

            return $decoded !== null ? $decoded : 'Invalid JSON response from server';

        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                return 'HTTP Error: ' . $e->getResponse()->getStatusCode();
            }
            return 'Request Error: ' . $e->getMessage();
        } catch (ConnectException $e) {
            return 'Connection Error: ' . $e->getMessage();
        } catch (\Exception $e) {
            return 'Request failed: ' . $e->getMessage();
        }
    }
}
