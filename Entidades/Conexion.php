<?php
class Conexion
{
    private $UserName = "manager";
    private $Password = "Ruta#205#";
    private $CompanyDB = "ZDISTRI2";

    public function __construct() {}



    public function obtenerDatosConexion()
    {
        global $headers;
        global $array2;
        global $sessionId;
        global $routeId;

        //Obtencion SessionId
        $port = 50000;
        $host = "https://10.0.0.2";
        $params = [
            "UserName" => $this->UserName,
            "Password" =>  $this->Password,
            "CompanyDB" => $this->CompanyDB,
        ];
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $host . ":" . $port . "/b1s/v1/Login");
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_VERBOSE, 1);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));

        $response = curl_exec($curl);
        $array = json_decode($response, true);


        $sessionId = $array['SessionId'];
        //echo $sessionId;
        //Fin obtencion SessionID



        //Obtencion routeId
        $routeId = "";

        curl_setopt($curl, CURLOPT_HEADERFUNCTION, function ($curl, $string) use (&$routeId) {
            $len = strlen($string);

            if (substr($string, 0, 10) == "Set-Cookie") {
                preg_match("/ROUTEID=(.+);/", $string, $match);

                if (count($match) == 2) {
                    $routeId = $match[1];
                }
            }
            return $len;
        });

        curl_exec($curl);
        //Nombre de ruta
        //$routeId;
        //Fin obtencion routeID



        $headers[] = "Cookie: B1SESSION=" . $sessionId . "; ROUTEID=" . $routeId . ";";

        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);


        $port2 = 50000;


        $headers[] = "Cookie: B1SESSION=" . $sessionId . "; ROUTEID=" . $routeId . ";";



        return array($sessionId, $routeId, $headers);
        /*
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_URL, $host . ":" . $port2 . "/b1s/v1/PurchaseInvoices(111759)");
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response2 = curl_exec($curl);
        $array2 = json_decode($response2, true);*/
        //$this->ObtenerListadoDePicking($array2);
        // for ($i = 0; $i < count($array2['value']); $i++) {
        //     echo $array2['value'][$i]['Absoluteentry'];
        //     echo "<br>";
        // }


    }
}
