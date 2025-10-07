<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use GuzzleHttp\Client;

class AccController extends Controller
{

    var $accessToken,$msgError;

    public function __construct() {

        $client = new Client();
        $client_id = 'izOdW1erIp1ZnuTqqfShSNEvJTZ7IlfADWgtLBt6mswP20Cq';
        $client_secret = 'sgMl4AJR8a6xI1ciQ8OLIsuzxJWY79r4mXDTmDGtGH66Pj4H04iYLIAK96mzXQ40'; 
        $credentials = base64_encode($client_id . ':' . $client_secret);

        try {
            $response = $client->post('https://developer.api.autodesk.com/authentication/v2/token', [
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Accept' => 'application/json',
                    'Authorization' => 'Basic ' . $credentials, // Add Base64 encoded credentials
                ],
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'scope' => 'data:read data:write bucket:read bucket:create account:read',
                ],
            ]);
            $response_data = json_decode($response->getBody(), true);
            $this->accessToken  = $response_data['access_token'];

        } catch (RequestException $e) {
            $msgError = $e->getMessage();
        }
    }

    public function getAccountIdFromHubs($accessToken, $client) {

        if(empty($$accessToken)){
            dd($this->msgError);
        }

        $response = $client->get('https://developer.api.autodesk.com/project/v1/hubs', [
            'headers' => [
                'Authorization' => "Bearer {$accessToken}",
                'Content-Type' => 'application/json'
            ]
        ]);

        $data = json_decode($response->getBody(), true);
        dd($data['data']);
        // foreach ($data['data'] as $hub) {
        //     echo "Hub Name: " . $hub['attributes']['name'] . "\n";
        //     echo "Account ID: " . str_replace('b.', '', $hub['id']) . "\n\n";
        // }
    } 
}
