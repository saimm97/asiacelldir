<!DOCTYPE html>
<html>

<head>
</head>

<body>
<?php
//phpinfo();exit;
$curl = curl_init();

curl_setopt_array($curl, array(
  CURLOPT_URL => 'https://sandbox.asiacell.com/v1/apigee/generatetoken',
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'GET',
  CURLOPT_HTTPHEADER => array(
    'Content-Type: application/json; charset=utf-8',
    'x-apikey: V9dAtAtREXyW5vy63z967eCOoqiT6oOG',
    'Authorization: Basic VjlkQXRBdFJFWHlXNXZ5NjN6OTY3ZUNPb3FpVDZvT0c6ZTJVRVV1RDJpcFdUVm5kdQ=='
  ),
));

$response = curl_exec($curl);
$response = json_decode($response);
echo $token = $response->accessToken;
curl_close($curl);
 // Defining variables
 $api_url = "";
 $api_request = "";

 // Checking for a POST request
 if ($_SERVER["REQUEST_METHOD"] == "POST") {
   $api_url = test_input($_POST["api_url"]);
   $api_request = test_input($_POST["api_request"]);
   if ($api_url != '' && $api_request != '') {
     $curl = curl_init();
     curl_setopt_array($curl, array(
       CURLOPT_URL => $api_url,
       CURLOPT_RETURNTRANSFER => true,
       CURLOPT_ENCODING => '',
       CURLOPT_MAXREDIRS => 10,
       CURLOPT_TIMEOUT => 0,
       CURLOPT_FOLLOWLOCATION => true,
       CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
       CURLOPT_CUSTOMREQUEST => 'POST',
       CURLOPT_POSTFIELDS => $api_request,
       CURLOPT_HTTPHEADER => array(
         'Content-Type: application/json; charset=utf-8',
         'x-apikey: V9dAtAtREXyW5vy63z967eCOoqiT6oOG',
         'Authorization: Bearer '.$token
       ),
     ));

     $response = curl_exec($curl);

     curl_close($curl);
     echo "<strong>API URL:</strong> " . $api_url;
     echo "</br><strong>Request: </strong>";
     echo "</br><pre>" . htmlentities($api_request) . "</pre>";
     echo "</br><strong>Response: </strong>";
     $response_new = "</br><pre>" . htmlentities($response) . "</pre>";
     echo $response_new;
     exit;
   } else {
     echo "Please enter api_url and api_request..";
   }
 }

 // Removing the redundant HTML characters if any exist.
 function test_input($data)
 {
   $data = trim($data);
   return $data;
 }
  ?>

<h2>Fill below fields to get API response:</h2> <br>
  <form method="post" id="apiform" action="<?php echo $_SERVER["PHP_SELF"]; ?>">
    API URL:
    <input type="text" name="api_url" style="width: 80%;">
    <br>
    <br>
    API Request:
    <textarea name="api_request" style="width: 80%;" rows="8"></textarea>
    <br>
    <br>
    <input type="submit" name="submit" value="Submit">
  </form>
</body>

</html>