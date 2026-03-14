<?php

class SMS{

    public static function sendSMS($data){

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://sms.arkesel.com/api/v2/sms/send',
            CURLOPT_HTTPHEADER => ['api-key: OnM1MXU2RTNxWGlZT08zTWw='],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query([
                'sender' => 'MOUBJO',
                'message' => $data['message'],
                'recipients' => [$data['tel']]
            ]),
        ]);

        curl_exec($curl);
        curl_close($curl);
    }

    public static function getBalance(){
        $jsonData = file_get_contents('https://sms.arkesel.com/sms/api?action=check-balance&api_key=OnM1MXU2RTNxWGlZT08zTWw=&response=json');

        $array = json_decode($jsonData, true);

        if(array_key_exists('balance', $array)){
            echo $array['balance'];
        }else{
            echo 'error';
        }
    }

}

